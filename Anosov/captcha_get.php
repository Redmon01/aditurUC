<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

$captchaDir = __DIR__ . '/captcha';

// 1. Список папок-наборов
$sets = array_values(array_filter(scandir($captchaDir) ?: [], function ($d) use ($captchaDir) {
    return is_dir($captchaDir . '/' . $d) && $d !== '.' && $d !== '..';
}));
if (!$sets) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Нет наборов капчи'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Случайный набор
$set    = $sets[array_rand($sets)];
$setDir = $captchaDir . '/' . $set;

// 3. Картинки набора; правильный порядок = сортировка имён (1,2,3...)
$files = array_values(array_filter(scandir($setDir) ?: [], function ($f) {
    return (bool)preg_match('/\.(png|jpe?g|webp|gif)$/i', $f);
}));
sort($files, SORT_NATURAL);
if (count($files) < 2) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'В наборе мало картинок'], JSON_UNESCAPED_UNICODE);
    exit;
}

$correct  = $files;
$shuffled = $files;
do { shuffle($shuffled); } while ($shuffled === $correct);

// 4. Запоминаем в сессии (серверная проверка!)
$_SESSION['captcha'] = [
    'set'     => $set,
    'correct' => $correct,
    'issued'  => time(),
];
$_SESSION['captcha_passed'] = false;

// 5. Отдаём клиенту перемешанные фрагменты + их правильную позицию
$pieces = [];
foreach ($shuffled as $name) {
    $pieces[] = [
        'url' => 'captcha/' . $set . '/' . $name,
        'pos' => (int)array_search($name, $correct, true), // 0..N-1
    ];
}
echo json_encode(['ok' => true, 'pieces' => $pieces], JSON_UNESCAPED_UNICODE);