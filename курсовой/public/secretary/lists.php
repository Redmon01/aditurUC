<?php
declare(strict_types=1);
// Макет sec_list: список абитуриентов, документы выбранного, статус проверки, правка статусов документов.
require_once __DIR__ . '/_layout.php';

const PER_PAGE = 12;
$selfId = (int)$_SESSION['user_id'];

$q      = trim((string)($_GET['q'] ?? ''));
$selId  = (int)($_GET['applicant'] ?? $_POST['applicant'] ?? 0);
$edit   = isset($_GET['edit']);
$page   = max(1, (int)($_GET['p'] ?? 1));

function back_url(int $sel, string $q, int $page, bool $edit = false): string
{
    return 'lists.php?' . http_build_query(array_filter(
        ['q' => $q, 'p' => $page > 1 ? $page : '', 'applicant' => $sel ?: '', 'edit' => $edit ? 1 : ''],
        static fn($v) => $v !== ''
    ));
}

// ===== Сохранение статусов документов =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q    = trim((string)($_POST['q'] ?? ''));
    $page = max(1, (int)($_POST['p'] ?? 1));
    $back = back_url($selId, $q, $page);
    if (!csrf_check()) {
        flash('error', 'Сессия устарела, обновите страницу');
        redirect($back);
    }
    try {
        $docs = db_fetch('SELECT id, status, comment FROM documents WHERE applicant_id = ? AND is_deleted = 0', [$selId]);
        $statuses = (array)($_POST['status'] ?? []);
        $comments = (array)($_POST['comment'] ?? []);
        $changes = [];
        $errors = [];
        foreach ($docs as $d) {
            $did = (int)$d['id'];
            $st  = (string)($statuses[$did] ?? $d['status']);
            $cm  = trim((string)($comments[$did] ?? ($d['comment'] ?? '')));
            if (!isset(DOC_STATUS[$st])) { $errors[] = 'Недопустимый статус документа'; break; }
            if (mb_strlen($cm) > 500) { $errors[] = 'Комментарий: не более 500 символов'; break; }
            if ($st === 'rejected' && $cm === '') { $errors[] = 'Для отклонённого документа укажите комментарий'; break; }
            if ($st !== $d['status'] || $cm !== (string)($d['comment'] ?? '')) {
                $changes[] = [$did, $st, $cm !== '' ? $cm : null, $d];
            }
        }
        if ($errors) {
            flash('error', $errors[0]);
            redirect(back_url($selId, $q, $page, true));
        }
        foreach ($changes as [$did, $st, $cm, $old]) {
            db_execute('UPDATE documents SET status = ?, comment = ?, verified_by = ?, verified_at = NOW() WHERE id = ?', [$st, $cm, $selfId, $did]);
            Logger::write($selfId, 'doc_update', 'documents', $did,
                ['status' => $old['status'], 'comment' => $old['comment']], ['status' => $st, 'comment' => $cm]);
        }
        flash('ok', $changes ? 'Изменения сохранены: ' . count($changes) : 'Изменений нет');
    } catch (Throwable $e) {
        error_log('[secretary/lists] ' . $e->getMessage());
        flash('error', 'Не удалось сохранить изменения');
    }
    redirect($back);
}

// ===== Список абитуриентов =====
$where  = ['ap.is_deleted = 0'];
$params = [];
if ($q !== '') {
    $where[] = "(CONCAT_WS(' ', ap.last_name, ap.first_name, ap.patronymic) LIKE ? OR a.registration_number LIKE ?)";
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
$from  = 'FROM applicants ap LEFT JOIN applications a ON a.applicant_id = ap.id AND a.is_deleted = 0';
$total = (int)db_fetch_one("SELECT COUNT(*) AS c $from WHERE " . implode(' AND ', $where), $params)['c'];
$people = db_fetch(
    "SELECT ap.id, ap.last_name, ap.first_name, ap.patronymic, a.registration_number, a.status,
            (SELECT COUNT(*) FROM documents d WHERE d.applicant_id = ap.id AND d.is_deleted = 0) AS docs,
            (SELECT COUNT(*) FROM documents d WHERE d.applicant_id = ap.id AND d.is_deleted = 0 AND d.status = 'rejected') AS bad,
            (SELECT COUNT(*) FROM documents d WHERE d.applicant_id = ap.id AND d.is_deleted = 0 AND d.status = 'pending') AS pend
     $from WHERE " . implode(' AND ', $where) . ' ORDER BY ap.last_name, ap.first_name, ap.id LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE),
    $params
);

$sel = $selId ? db_fetch_one('SELECT id, last_name, first_name, patronymic FROM applicants WHERE id = ? AND is_deleted = 0', [$selId]) : null;
$docs = $sel ? db_fetch('SELECT id, type, file_name, status, comment FROM documents WHERE applicant_id = ? AND is_deleted = 0 ORDER BY id', [(int)$sel['id']]) : [];

// Общий статус проверки выбранного: green V / amber ? / red ✕ / серый
$state = 'none';
if ($sel && $docs) {
    $st = array_column($docs, 'status');
    $state = in_array('rejected', $st, true) ? 'bad' : (in_array('pending', $st, true) ? 'pend' : 'ok');
}
$stateText = ['none' => 'Документы не загружены', 'ok' => 'Все документы проверены', 'pend' => 'Есть документы на проверке', 'bad' => 'Есть отклонённые документы'];

// Левая колонка
$left  = sec_back();
$left .= '<form method="get" action="lists.php" class="sec-box sec-search">' . ($selId ? '<input type="hidden" name="applicant" value="' . $selId . '">' : '')
       . '<input type="search" name="q" value="' . h($q) . '" placeholder="ФИО или номер" aria-label="Поиск">'
       . '<button class="admin-button sec-btn" type="submit">Поиск</button></form>';
$left .= '<div class="sec-box sec-state sec-state--' . $state . '" role="img" aria-label="' . h($stateText[$state]) . '">';
$left .= match ($state) {
    'ok'   => '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="48" fill="#2f9a2f"/><path d="M26 52l16 16 32-38" fill="none" stroke="#fff" stroke-width="13" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    'pend' => '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="48" fill="#d99a1b"/><text x="50" y="72" font-size="62" font-weight="700" text-anchor="middle" fill="#fff">?</text></svg>',
    'bad'  => '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="48" fill="#c7312b"/><path d="M32 32l36 36M68 32L32 68" stroke="#fff" stroke-width="12" stroke-linecap="round"/></svg>',
    default => '<svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="48" fill="#bbb"/><path d="M30 50h40" stroke="#fff" stroke-width="12" stroke-linecap="round"/></svg>',
};
$left .= '<span>' . h($sel ? $stateText[$state] : 'Выберите абитуриента') . '</span></div>';

// Правая колонка: документы выбранного
ob_start();
echo '<div class="sec-box sec-docs"><div class="sec-box__title">' . h($sel ? 'Документы' : 'Документы абитуриента') . '</div>';
if (!$sel) {
    echo '<p class="sec-muted">Выберите абитуриента в списке.</p></div>';
} elseif (!$docs) {
    echo '<p class="sec-muted">Документов нет.</p></div>';
} elseif ($edit) {
    echo '<form method="post" action="lists.php" class="sec-docs-form">' . csrf_field()
       . '<input type="hidden" name="applicant" value="' . (int)$sel['id'] . '"><input type="hidden" name="q" value="' . h($q) . '"><input type="hidden" name="p" value="' . $page . '">';
    foreach ($docs as $d) {
        echo '<div class="sec-doc-edit"><b>' . h(DOC_TYPES[$d['type']] ?? $d['type']) . '</b><small>' . h($d['file_name']) . '</small>'
           . '<select name="status[' . (int)$d['id'] . ']" aria-label="Статус">';
        foreach (DOC_STATUS as $k => $label) echo '<option value="' . h($k) . '"' . ($k === $d['status'] ? ' selected' : '') . '>' . h($label) . '</option>';
        echo '</select><input type="text" name="comment[' . (int)$d['id'] . ']" maxlength="500" placeholder="Комментарий" value="' . h($d['comment'] ?? '') . '"></div>';
    }
    echo '<div class="sec-docs-actions"><button class="admin-button sec-btn admin-button--primary" type="submit">Сохранить</button>'
       . '<a class="admin-button sec-btn" href="' . h(back_url((int)$sel['id'], $q, $page)) . '">Отмена</a></div></form></div>';
} else {
    foreach ($docs as $d) {
        echo '<div class="sec-doc-row"><b>' . h(DOC_TYPES[$d['type']] ?? $d['type']) . '</b>' . badge($d['status'], DOC_STATUS)
           . '<small>' . h($d['file_name']) . '</small>' . ($d['comment'] ? '<small class="sec-note">' . h($d['comment']) . '</small>' : '') . '</div>';
    }
    echo '</div>';
}
if ($sel && $docs && !$edit) {
    echo '<a class="admin-button sec-btn sec-btn--big" href="' . h(back_url((int)$sel['id'], $q, $page, true)) . '">Изменить</a>';
}
$right = (string)ob_get_clean();

sec_head('Списки абитуриентов', $left);
?>
        <ul class="sec-names">
            <?php if (!$people): ?><li class="sec-muted">Абитуриенты не найдены</li><?php endif; ?>
            <?php foreach ($people as $p):
                $mark = (int)$p['docs'] === 0 ? ['—', 'none'] : ((int)$p['bad'] > 0 ? ['✕', 'bad'] : ((int)$p['pend'] > 0 ? ['?', 'pend'] : ['✓', 'ok'])); ?>
                <li><a class="admin-button sec-name<?= (int)$p['id'] === $selId ? ' admin-button--active' : '' ?>"
                       href="<?= h(back_url((int)$p['id'], $q, $page)) ?>">
                    <span><?= h(fio($p)) ?><small><?= h($p['registration_number'] ?? 'без заявления') ?><?= $p['status'] ? ' · ' . h(APP_STATUS_LABELS[$p['status']] ?? $p['status']) : '' ?></small></span>
                    <span class="sec-mark sec-mark--<?= $mark[1] ?>"><?= $mark[0] ?></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
        <p class="admin-note">Найдено: <?= $total ?></p>
        <?php sec_pager($total, PER_PAGE, $page, array_filter(['q' => $q, 'applicant' => $selId ?: ''], static fn($v) => $v !== '')); ?>
<?php sec_foot($right);
