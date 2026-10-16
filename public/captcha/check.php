<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

$data  = json_decode(file_get_contents('php://input'), true);
$order = $data['order'] ?? [];   // позиции фрагментов в текущем порядке слотов

$cap = $_SESSION['captcha'] ?? null;
if (!$cap) {
    echo json_encode(['ok' => false, 'error' => 'Капча не инициирована'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (time() - ($cap['issued'] ?? 0) > 300) {   // капча живёт 5 минут
    unset($_SESSION['captcha']);
    echo json_encode(['ok' => false, 'error' => 'Капча устарела, обновите'], JSON_UNESCAPED_UNICODE);
    exit;
}

$expected = range(0, count($cap['correct']) - 1);

if (is_array($order) && $order === $expected) {
    $_SESSION['captcha_passed'] = true;      // форма входа проверит этот флаг
    unset($_SESSION['captcha']);
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['ok' => false, 'error' => 'Картинка собрана неверно'], JSON_UNESCAPED_UNICODE);
}