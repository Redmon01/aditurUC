<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/Auth.php';

if (!Auth::check()) {
    header('Location: ../index.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Доступ разрешён только администратору.');
}

$user = Auth::user() ?? [];
$fullName = trim((string)($user['full_name'] ?? ''));
$displayName = $fullName !== '' ? $fullName : (string)($_SESSION['user_login'] ?? 'Администратор');
function admin_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Панель администратора — ИС Абитуриент</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<main class="admin-stage">
    <header class="admin-header">
        <a class="brand" href="index.php">
            <img src="../assets/img/logo.png" alt="">
            <span>ИС Абитуриент</span>
        </a>
        <div class="role-control">
            <span class="avatar" aria-hidden="true">●</span>
            <span><?= admin_e($displayName) ?><small>Администратор</small></span>
        </div>
    </header>

    <div class="admin-content">
        <nav class="admin-menu" aria-label="Меню администратора">
            <a class="admin-button admin-button--active" href="../profile.php">Личный кабинет</a>
            <a class="admin-button" href="backup.php">Создать бэкап</a>
            <a class="admin-button" href="users.php">Пользователи</a>
            <a class="admin-button" href="database.php">Работа с БД</a>
        </nav>

        <section class="admin-workspace" aria-label="Рабочая область">
            <h1>Панель администратора</h1>
            <p>Выберите раздел в меню для работы с системой.</p>
        </section>

        <nav class="admin-menu admin-menu--right" aria-label="Дополнительное меню">
            <a class="admin-button admin-button--primary" href="users.php?add=1">Добавить<br>пользователя</a>
            <a class="admin-button" href="analytics.php">Аналитика</a>
        </nav>
    </div>

    <footer class="admin-footer">
        <div>Телефон горячей линии: 8-800-3-5-3-5-3-5</div>
        <div>Email для абитуриентов: pk@guti-circus.ru</div>
        <a href="../logout.php">Выйти из системы</a>
    </footer>
</main>
</body>
</html>
