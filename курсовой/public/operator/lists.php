<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

const PER_PAGE = 30;

$directions = db_fetch('SELECT id, code, name, budget_places, contract_places FROM directions WHERE is_deleted = 0 ORDER BY code, id');
$dirIds     = array_map(static fn($d) => (int)$d['id'], $directions);

$dirF    = (int)($_GET['direction'] ?? 0);
$basisF  = (string)($_GET['basis'] ?? '');
$statusF = (string)($_GET['status'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));

$where  = ['ap.is_deleted = 0'];
$params = [];
if ($dirF > 0 && in_array($dirF, $dirIds, true)) {
    $where[]  = 'rl.direction_id = ?';
    $params[] = $dirF;
} else {
    $dirF = 0;
}
if (in_array($basisF, ['Бюджет', 'Контракт'], true)) {
    $where[]  = 'rl.education_basis = ?';
    $params[] = $basisF;
} else {
    $basisF = '';
}
if (isset(ENROLL_STATUS[$statusF])) {
    $where[]  = 'rl.enrollment_status = ?';
    $params[] = $statusF;
} else {
    $statusF = '';
}
$whereSql = implode(' AND ', $where);
$from = 'FROM rating_lists rl
         JOIN applicants ap ON ap.id = rl.applicant_id
         JOIN directions d ON d.id = rl.direction_id
         JOIN applications a ON a.id = rl.application_id';
$order = 'ORDER BY d.code, rl.education_basis, rl.rank_position, rl.id';
$select = "SELECT d.code, d.name AS direction, rl.rank_position, rl.total_score, rl.education_basis, rl.enrollment_status,
                  rl.calculated_at, a.registration_number, ap.last_name, ap.first_name, ap.patronymic";

// ===== Экспорт в CSV (с учётом фильтров) =====
if (isset($_GET['export'])) {
    $all = db_fetch("$select $from WHERE $whereSql $order", $params);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rating_lists_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Код', 'Направление', 'Место', 'Рег. номер', 'ФИО', 'Сумма баллов', 'Основа', 'Статус', 'Рассчитано'], ';');
    foreach ($all as $r) {
        fputcsv($out, [
            $r['code'], $r['direction'], $r['rank_position'], $r['registration_number'],
            trim($r['last_name'] . ' ' . $r['first_name'] . ' ' . ($r['patronymic'] ?? '')),
            $r['total_score'], $r['education_basis'], ENROLL_STATUS[$r['enrollment_status']] ?? $r['enrollment_status'], $r['calculated_at'],
        ], ';');
    }
    fclose($out);
    Logger::write((int)$_SESSION['user_id'], 'export_lists', 'rating_lists', null, null, ['rows' => count($all)]);
    exit;
}

$total  = (int)db_fetch_one("SELECT COUNT(*) AS c $from WHERE $whereSql", $params)['c'];
$offset = ($page - 1) * PER_PAGE;
$rows   = db_fetch("$select $from WHERE $whereSql $order LIMIT " . PER_PAGE . " OFFSET $offset", $params);

$query = array_filter(['direction' => $dirF ?: '', 'basis' => $basisF, 'status' => $statusF], static fn($v) => $v !== '');

op_head('Списки', 'lists');
?>
        <form method="get" class="op-filter">
            <select name="direction" aria-label="Направление">
                <option value="">Все направления</option>
                <?php foreach ($directions as $d): ?>
                    <option value="<?= (int)$d['id'] ?>"<?= (int)$d['id'] === $dirF ? ' selected' : '' ?>><?= h($d['code'] . ' ' . $d['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="basis" aria-label="Основа обучения">
                <option value="">Любая основа</option>
                <?php foreach (['Бюджет', 'Контракт'] as $b): ?>
                    <option<?= $b === $basisF ? ' selected' : '' ?>><?= h($b) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" aria-label="Статус зачисления">
                <option value="">Любой статус</option>
                <?php foreach (ENROLL_STATUS as $k => $label): ?>
                    <option value="<?= h($k) ?>"<?= $k === $statusF ? ' selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="admin-button admin-button--inline" type="submit">Показать</button>
            <a class="admin-button admin-button--inline" href="?<?= h(http_build_query($query + ['export' => 1])) ?>">Скачать CSV</a>
            <button class="admin-button admin-button--inline" type="button" onclick="window.print()">Печать</button>
        </form>

        <?php if ($dirF > 0):
            foreach ($directions as $d) if ((int)$d['id'] === $dirF): ?>
                <p class="admin-note">Мест: бюджет — <?= (int)$d['budget_places'] ?>, контракт — <?= (int)$d['contract_places'] ?></p>
            <?php endif;
        endif; ?>

        <div class="admin-table-wrap"><table class="admin-table op-table">
            <thead><tr><th>Направление</th><th class="num">Место</th><th>Рег. №</th><th>Абитуриент</th><th class="num">Баллы</th><th>Основа</th><th>Статус</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="7" class="admin-table__empty">Списки пусты</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['code']) ?></td>
                    <td class="admin-num"><?= (int)$r['rank_position'] ?></td>
                    <td><?= h($r['registration_number']) ?></td>
                    <td><?= h(trim($r['last_name'] . ' ' . $r['first_name'] . ' ' . ($r['patronymic'] ?? ''))) ?></td>
                    <td class="admin-num"><?= h(rtrim(rtrim(number_format((float)$r['total_score'], 2, '.', ''), '0'), '.')) ?></td>
                    <td><?= h($r['education_basis']) ?></td>
                    <td><?= badge($r['enrollment_status'], ENROLL_STATUS) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="admin-note">Записей: <?= $total ?>. Списки только для просмотра.</p>
        <?php op_pager($total, PER_PAGE, $page, $query); ?>
<?php op_foot();
