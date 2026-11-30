<?php
declare(strict_types=1);
session_start();
require_once dirname(__DIR__, 2) . '/src/Auth.php';
header('Content-Type: application/json; charset=utf-8');

$data  = json_decode(file_get_contents('php://input'), true);
$order = $data['order'] ?? [];   // позиции фрагментов в текущем порядке слотов
$login = trim((string)($data['login'] ?? ''));   // логин из формы: неверный пазл засчитывается как неудачная попытка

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
    // Неверно собранный пазл — такая же неудача «подряд», как и неверный пароль (ТЗ)
    $blocked = $login !== '' && Auth::registerFailure($login, 'captcha_failed');
    echo json_encode([
        'ok' => false,
        'blocked' => $blocked,
        'error' => $blocked ? Auth::MSG_BLOCKED : 'Картинка собрана неверно',
    ], JSON_UNESCAPED_UNICODE);
}