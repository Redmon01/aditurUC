<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once __DIR__ . '/response.php';

function api_require_auth(array $roles = []): int
{
    if (empty($_SESSION['user_id'])) api_json(401, ['error' => 'Требуется авторизация']);
    $role = (string)($_SESSION['user_role'] ?? '');
    if ($roles && !in_array($role, $roles, true)) api_json(403, ['error' => 'Недостаточно прав']);
    return (int)$_SESSION['user_id'];
}

function api_require_csrf(): void
{
    $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string)($_SESSION['csrf'] ?? '');
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        api_json(419, ['error' => 'CSRF-токен недействителен']);
    }
}
