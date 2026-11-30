<?php
declare(strict_types=1);

// ===== Параметры подключения к БД =====
define('DB_HOST',     'localhost');
define('DB_NAME',     'abiturient_db');
define('DB_USER',     'root');           // замените на своего пользователя
define('DB_PASS',     '');               // для XAMPP обычно пустой
define('DB_CHARSET',  'utf8mb4');

// ===== Ключ шифрования AES-256-GCM для паспорта и СНИЛС =====
// Сгенерируйте ОДИН РАЗ: bin2hex(random_bytes(32))
// и сохраните сюда (или в .env)
define('CRYPTO_KEY',  'PUT_YOUR_64_HEX_CHARS_KEY_HERE_REPLACE_ME_PLEASE');

// ===== Параметры безопасности =====
define('MAX_LOGIN_ATTEMPTS',    3);
define('LOCKOUT_DURATION_MIN',  60);
define('PASSWORD_MAX_AGE_DAYS', 90);

// ===== API =====
// true — разрешает тесту коллекции вызвать ошибку 500 (заголовок X-Test-Error). В бою поставить false.
define('API_TEST_MODE', true);

// ===== Запуск сессии =====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}