<?php
declare(strict_types=1);

require_once __DIR__ . '/middleware.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = trim((string)($_GET['path'] ?? ''), '/');
$segments = $path === '' ? [] : explode('/', $path);
if (isset($segments[0]) && $segments[0] === 'api') array_shift($segments);
$path = implode('/', $segments);

if ($method === 'OPTIONS') {
    header('Allow: GET, POST, PUT, DELETE, OPTIONS');
    http_response_code(204);
    exit;
}

// Deliberately does not issue queries until the campaign schema is installed.
if ($path === 'auth/csrf' && $method === 'GET') {
    api_require_auth();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    api_json(200, ['csrf' => $_SESSION['csrf']]);
}

api_require_auth();
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) api_require_csrf();
api_json(501, [
    'error' => 'API-маршрут пока не подключён к схеме БД',
    'path' => $path,
    'method' => $method,
    'hint' => 'Сначала проверьте и примените docs/admissions-schema.sql',
]);
