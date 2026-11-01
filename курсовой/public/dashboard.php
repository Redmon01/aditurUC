<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/Auth.php';

if (!Auth::check()) {
    header('Location: index.php');
    exit;
}

$role = (string)($_SESSION['user_role'] ?? '');
$user = Auth::user();

// Редирект на главную страницу роли
$destinations = [
    'admin'    => 'admin/index.php',
    'operator' => 'operator/index.php',
    'secretary' => 'secretary/index.php',
    'applicant' => 'applicant/index.php',
];

// Админ, оператор, секретарь и абитуриент — в свои разделы, остальные роли — в профиль
if (isset($destinations[$role]) && is_file(__DIR__ . '/' . $destinations[$role])) {
    header('Location: ' . $destinations[$role]);
    exit;
}

// Иначе — показываем единый личный кабинет
header('Location: profile.php');
exit;