<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
ab_need_applicant();

// Отдаёт файл только его владельцу.
$doc = db_fetch_one(
    'SELECT file_name, file_path, mime_type FROM documents WHERE id = ? AND applicant_id = ? AND is_deleted = 0',
    [(int)($_GET['id'] ?? 0), (int)$applicant['id']]
);
$root = realpath(dirname(__DIR__, 2) . '/uploads');
$path = $doc ? realpath(dirname(__DIR__, 2) . '/' . $doc['file_path']) : false;
if (!$doc || !$root || !$path || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404);
    exit('Файл не найден');
}
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . rawurlencode((string)$doc['file_name']) . '"');
readfile($path);
