<?php
declare(strict_types=1);
// Макет secretary_order: распределение, рейтинговый список по направлению, выбор шаблона списка.
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/_distribution.php';

$selfId = (int)$_SESSION['user_id'];

$directions = db_fetch('SELECT id, code, name FROM directions WHERE is_deleted = 0 ORDER BY code, id');
$dirIds     = array_map(static fn($d) => (int)$d['id'], $directions);
$dirF       = (int)($_GET['direction'] ?? 0);
if (!in_array($dirF, $dirIds, true)) $dirF = 0;
$basisF     = in_array($_GET['basis'] ?? '', BASES, true) ? (string)$_GET['basis'] : '';
$self       = 'distribution.php' . ($dirF ? '?direction=' . $dirF : '');

// ===== Запуск распределения =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Сессия устарела, обновите страницу');
        redirect($self);
    }
    if (($_POST['_action'] ?? '') === 'distribute') {
        try {
            $s = sec_run_distribution($selfId);
            flash('ok', "Распределение выполнено. Участвует заявлений: {$s['participants']}; рекомендовано: {$s['recommended']}, "
                . "зачислено: {$s['enrolled']}, резерв: {$s['reserve']}, не прошли по баллам: {$s['excluded']}."
                . ($s['waiting'] > 0 ? " Ещё не проверено оператором: {$s['waiting']}." : ''));
        } catch (Throwable $e) {
            error_log('[secretary/distribution] ' . $e->getMessage());
            flash('error', 'Не удалось выполнить распределение');
        }
    }
    redirect($self);
}

// ===== Список абитуриентов =====
$where  = ['ap.is_deleted = 0'];
$params = [];
if ($dirF) { $where[] = 'rl.direction_id = ?'; $params[] = $dirF; }
if ($basisF !== '') { $where[] = 'rl.education_basis = ?'; $params[] = $basisF; }
$rows = db_fetch(
    "SELECT rl.rank_position, rl.total_score, rl.education_basis, rl.enrollment_status, d.code,
            a.registration_number, ap.last_name, ap.first_name, ap.patronymic,
            (SELECT COUNT(*) FROM consents c WHERE c.application_id = rl.application_id AND c.direction_id = rl.direction_id
                AND c.is_deleted = 0 AND c.status = 'submitted') AS consent
     FROM rating_lists rl
     JOIN applicants ap ON ap.id = rl.applicant_id
     JOIN applications a ON a.id = rl.application_id
     JOIN directions d ON d.id = rl.direction_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY d.code, rl.education_basis, rl.rank_position, rl.id LIMIT 300",
    $params
);
$calc      = db_fetch_one('SELECT MAX(calculated_at) AS t, COUNT(*) AS n FROM rating_lists') ?? ['t' => null, 'n' => 0];
$templates = db_fetch("SELECT id, name FROM templates WHERE type = 'rating_list' AND is_active = 1 AND is_deleted = 0 ORDER BY id");

// Левая колонка: назад + выбор направления
$left = sec_back() . '<div class="sec-box"><div class="sec-box__title">Сортировать по направлению</div><ul class="sec-pick">'
      . '<li><a class="' . ($dirF === 0 ? 'is-current' : '') . '" href="distribution.php">Все направления</a></li>';
foreach ($directions as $d) {
    $left .= '<li><a class="' . ((int)$d['id'] === $dirF ? 'is-current' : '') . '" href="?direction=' . (int)$d['id'] . '">'
           . h($d['code']) . '<small>' . h($d['name']) . '</small></a></li>';
}
$left .= '</ul></div>';

// Правая колонка: сформировать документ по шаблону
$right  = '<form method="get" action="list_doc.php" class="sec-side-form">';
$right .= '<input type="hidden" name="direction" value="' . $dirF . '">';
if ($basisF !== '') $right .= '<input type="hidden" name="basis" value="' . h($basisF) . '">';
$right .= '<button class="admin-button sec-btn sec-btn--big" type="submit"' . ($dirF ? '' : ' disabled title="Выберите направление слева"') . '>Сформировать<br>список</button>';
$right .= '<div class="sec-box"><div class="sec-box__title">Выбрать список</div><ul class="sec-pick sec-pick--radio">';
foreach ($templates as $i => $t) {
    $right .= '<li><label><input type="radio" name="template" value="' . (int)$t['id'] . '"' . ($i === 0 ? ' checked' : '') . '> ' . h($t['name']) . '</label></li>';
}
if (!$templates) $right .= '<li class="sec-muted">Шаблонов нет</li>';
$right .= '</ul></div>';
if (!$dirF) $right .= '<p class="sec-muted">Выберите направление, чтобы сформировать документ.</p>';
$right .= '</form>';

sec_head('Рейтинговый список', $left);
?>
        <form method="get" class="sec-filter">
            <?php if ($dirF): ?><input type="hidden" name="direction" value="<?= $dirF ?>"><?php endif; ?>
            <select name="basis" aria-label="Основа обучения" onchange="this.form.submit()">
                <option value="">Любая основа</option>
                <?php foreach (BASES as $b): ?><option<?= $b === $basisF ? ' selected' : '' ?>><?= h($b) ?></option><?php endforeach; ?>
            </select>
            <span class="sec-muted"><?= $calc['t'] ? 'Последний расчёт: ' . h($calc['t']) : 'Распределение ещё не запускалось' ?></span>
        </form>

        <?php if (!$rows): ?>
            <p class="sec-muted">Список пуст. Нажмите «Начать», чтобы выполнить распределение.</p>
        <?php else: ?>
        <ul class="sec-rows">
            <?php foreach ($rows as $r): ?>
                <li>
                    <span class="sec-rows__rank"><?= (int)$r['rank_position'] ?: '—' ?></span>
                    <span class="sec-rows__name"><?= h(fio($r)) ?>
                        <small><?= $dirF ? '' : h($r['code']) . ' · ' ?><?= h($r['registration_number']) ?> · <?= h(score_fmt($r['total_score'])) ?> б. · <?= h($r['education_basis']) ?> · согласие: <?= (int)$r['consent'] > 0 ? 'да' : 'нет' ?></small></span>
                    <?= badge($r['enrollment_status'], ENROLL_STATUS) ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <form method="post" class="sec-start">
            <?= csrf_field() ?><input type="hidden" name="_action" value="distribute">
            <span class="sec-start__hint"><img src="../assets/img/arrow.png" alt=""><span>Запустить распределение</span></span>
            <button class="admin-button sec-btn sec-btn--big" type="submit"
                    data-confirm="Пересчитать рейтинг и заново распределить места? Текущие рекомендации будут заменены, зачисленные сохранятся.">Начать</button>
        </form>
<?php sec_foot($right);
