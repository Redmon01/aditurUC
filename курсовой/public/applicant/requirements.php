<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
ab_need_applicant();

// Список требований: какие документы нужны и что уже загружено.
$required = ['passport', 'snils', 'attestat', 'photo'];
$have = [];
foreach (db_fetch(
    'SELECT type, status FROM documents WHERE applicant_id = ? AND is_deleted = 0 ORDER BY id',
    [(int)$applicant['id']]
) as $d) $have[$d['type']] = $d['status'];

$lines = [
    'ИС «Абитуриент» — список требований',
    'Дата: ' . date('d.m.Y'),
    '',
    'Для рассмотрения заявления необходимо загрузить документы (PDF, JPG или PNG, до 5 МБ):',
];
$i = 1;
foreach ($required as $t) {
    $state = isset($have[$t]) ? (AB_DOC_STATUS[$have[$t]] ?? $have[$t]) : 'не загружен';
    $lines[] = sprintf('%d. %s — %s', $i++, AB_DOC_TYPES[$t], $state);
}
$lines[] = '';
$lines[] = 'После рекомендации к зачислению подтвердите согласие на зачисление в разделе «Результаты».';
$lines[] = 'Согласие подаётся только по одному направлению.';
$lines[] = '';
$lines[] = 'Телефон горячей линии: 8-800-3-5-3-5-3-5';
$lines[] = 'Email для абитуриентов: pk@guti-circus.ru';

while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: text/plain; charset=UTF-8');
header('Content-Disposition: attachment; filename="requirements.txt"');
header('X-Content-Type-Options: nosniff');
echo "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
