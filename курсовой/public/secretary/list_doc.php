<?php
declare(strict_types=1);
// Документ «Конкурсный список» по шаблону (templates.type = rating_list) для направления.
require_once __DIR__ . '/_layout.php';

$dirId   = (int)($_GET['direction'] ?? 0);
$basis   = in_array($_GET['basis'] ?? '', BASES, true) ? (string)$_GET['basis'] : '';
$tplId   = (int)($_GET['template'] ?? 0);

$dir = db_fetch_one('SELECT id, code, name FROM directions WHERE id = ? AND is_deleted = 0', [$dirId]);
$tpl = db_fetch_one(
    "SELECT id, name, content FROM templates WHERE id = ? AND type = 'rating_list' AND is_active = 1 AND is_deleted = 0",
    [$tplId]
);
if (!$dir || !$tpl) {
    flash('error', !$dir ? 'Выберите направление' : 'Выберите шаблон списка');
    redirect('distribution.php' . ($dir ? '?direction=' . (int)$dir['id'] : ''));
}

$params = [(int)$dir['id']];
$sql = "SELECT rl.rank_position, rl.total_score, rl.education_basis, rl.enrollment_status, ap.last_name, ap.first_name, ap.patronymic,
               (SELECT COUNT(*) FROM consents c WHERE c.application_id = rl.application_id AND c.direction_id = rl.direction_id
                  AND c.is_deleted = 0 AND c.status = 'submitted') AS consent
        FROM rating_lists rl JOIN applicants ap ON ap.id = rl.applicant_id
        WHERE rl.direction_id = ? AND rl.rank_position > 0";
if ($basis !== '') { $sql .= ' AND rl.education_basis = ?'; $params[] = $basis; }
$sql .= ' ORDER BY rl.education_basis, rl.rank_position, rl.id';

$applicants = [];
foreach (db_fetch($sql, $params) as $r) {
    $applicants[] = [
        'rank' => (int)$r['rank_position'], 'full_name' => fio($r), 'total_score' => score_fmt($r['total_score']),
        'consent' => (int)$r['consent'] > 0 ? 'Да' : 'Нет', 'basis' => $r['education_basis'],
        'status' => ENROLL_STATUS[$r['enrollment_status']] ?? $r['enrollment_status'],
    ];
}
$html = Template::render((string)$tpl['content'], [
    'direction_code' => $dir['code'], 'direction_name' => $dir['name'], 'education_basis' => $basis !== '' ? $basis : 'Бюджет и контракт',
    'date' => date('d.m.Y'), 'applicants' => $applicants,
]);

// Сырой документ: просмотр/печать/скачивание (изолирован CSP sandbox, скрипты не выполняются)
if (isset($_GET['raw'])) {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:");
    header('X-Content-Type-Options: nosniff');
    if (isset($_GET['download'])) {
        header('Content-Disposition: attachment; filename="list_' . preg_replace('/[^\w.-]/', '_', (string)$dir['code']) . '.html"');
    }
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>' . h($tpl['name']) . '</title></head>', $html, '</html>';
    exit;
}

$q    = http_build_query(['direction' => $dirId, 'basis' => $basis, 'template' => $tplId]);
$left = sec_back('distribution.php?direction=' . $dirId);
$right = '<a class="admin-button sec-btn sec-btn--big" href="?' . h($q) . '&amp;raw=1&amp;download=1">Скачать</a>'
       . '<a class="admin-button sec-btn sec-btn--big" href="?' . h($q) . '&amp;raw=1" target="_blank" rel="noopener">Печать</a>';

sec_head($tpl['name'] . ' · ' . $dir['code'], $left);
?>
        <iframe class="sec-doc" sandbox srcdoc="<?= h($html) ?>" title="<?= h($tpl['name']) ?>"></iframe>
        <p class="sec-muted">Документ собран из текущего рейтинга. Если список устарел — вернитесь и запустите распределение.</p>
<?php sec_foot($right);
