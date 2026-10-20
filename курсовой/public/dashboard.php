<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Auth.php';

if (!Auth::check()) {
    header('Location: index.php');
    exit;
}

$role = (string)($_SESSION['user_role'] ?? '');
$destinations = [
    'admin' => 'admin/index.php',
    'applicant' => 'lk/index.php',
    'abiturient' => 'lk/index.php',
    'operator' => 'op/index.php',
    'secretary' => 'sec/rating.php',
];

// Показываем только те страницы, которые реально существуют
$destinations = array_filter($destinations, fn(string $p): bool => is_file(__DIR__ . '/' . $p));

if (!isset($destinations[$role])) {
    http_response_code(403);
    exit('Для вашей роли пока не настроена главная страница.');
}

header('Location: ' . $destinations[$role]);
exit;
