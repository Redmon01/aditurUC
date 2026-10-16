<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Crypto.php';

header('Content-Type: text/plain; charset=utf-8');

echo "=== Проверка подключения к БД ===\n";

try {
    // 1. Пинг
    $pdo = db();
    echo "[OK] Подключение установлено\n";

    // 2. Версия MariaDB
    $ver = db_fetch_one('SELECT VERSION() AS v');
    echo "[OK] СУБД: " . $ver['v'] . "\n";

    // 3. Количество пользователей
    $n = db_fetch_one('SELECT COUNT(*) AS c FROM users');
    echo "[OK] Пользователей в users: " . $n['c'] . "\n";

    // 4. Направлений
    $n = db_fetch_one('SELECT COUNT(*) AS c FROM directions');
    echo "[OK] Направлений в directions: " . $n['c'] . "\n";

    // 5. Тест Argon2id-хэша
    $hash = Auth::hash('Admin123!');
    echo "[OK] Argon2id хэш сгенерирован (" . strlen($hash) . " байт)\n";
    echo "     Используйте его в SQL для admin:\n";
    echo "     UPDATE users SET password_hash = '$hash' WHERE login = 'admin';\n\n";

    // 6. Тест шифрования
    if (CRYPTO_KEY !== 'PUT_YOUR_64_HEX_CHARS_KEY_HERE_REPLACE_ME_PLEASE') {
        $plain = '4512 345678';
        $enc   = Crypto::encrypt($plain);
        $dec   = Crypto::decrypt($enc);
        echo "[OK] AES-256-GCM: '$plain' → зашифровано → '$dec'\n";
        echo ($plain === $dec) ? "[OK] Расшифровка корректна\n" : "[FAIL] Расшифровка неверна!\n";
    } else {
        echo "[WARN] Укажите CRYPTO_KEY в config.php для теста шифрования\n";
    }
} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";
}