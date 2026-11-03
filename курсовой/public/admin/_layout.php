<?php
declare(strict_types=1);

// Общий каркас админ-страниц: проверка доступа, CSRF, flash-сообщения, шапка/подвал.
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Logger.php';

if (!Auth::check()) {
    header('Location: ../index.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Доступ разрешён только администратору.');
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function csrf_check(): bool
{
    return hash_equals((string)$_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/** Постраничная навигация. $query — текущие GET-параметры без p. */
function admin_pager(int $total, int $perPage, int $page, array $query = []): void
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return;
    echo '<nav class="admin-pager" aria-label="Страницы">';
    for ($i = 1; $i <= $pages; $i++) {
        $url = '?' . http_build_query($query + ['p' => $i]);
        echo '<a class="admin-pager__item' . ($i === $page ? ' is-current' : '') . '" href="' . h($url) . '">' . $i . '</a>';
    }
    echo '</nav>';
}

function admin_head(string $title): void
{
    ?><!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?> — ИС Абитуриент</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<main class="admin-stage">
    <header class="admin-header">
        <a class="brand" href="index.php"><img src="../assets/img/logo.png" alt=""> <span>ИС Абитуриент</span></a>
        <div class="admin-header__actions" style="display:flex;gap:10px">
            <a class="admin-button admin-button--inline" href="index.php">Назад</a>
            <a class="admin-button admin-button--inline" href="../logout.php">Выйти</a>
        </div>
    </header>
    <section class="admin-workspace admin-workspace--page admin-section">
        <h1><?= h($title) ?></h1>
<?php
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="admin-flash admin-flash--' . ($f['type'] === 'ok' ? 'ok' : 'error') . '" role="status">' . h($f['msg']) . '</div>';
    }
}

function admin_foot(): void
{
    ?>
    </section>
</main>
<script src="../assets/js/admin.js"></script>
</body>
</html>
<?php
}
