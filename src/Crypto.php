<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

/**
 * Шифрование персональных данных (паспорт, СНИЛС) по ГОСТ/ТЗ.
 * Алгоритм: AES-256-GCM (аутентифицированное шифрование).
 */
class Crypto
{
    /**
     * @param string $plaintext Исходные данные
     * @return string|null Двоичная строка: iv + auth_tag + ciphertext
     */
    public static function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null || $plaintext === '') return null;

        $key = hex2bin(CRYPTO_KEY);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('Некорректный CRYPTO_KEY (должно быть 64 hex-символа)');
        }

        $iv = random_bytes(12); // GCM рекомендует 12 байт
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );
        if ($ciphertext === false) {
            throw new RuntimeException('Ошибка шифрования: ' . openssl_error_string());
        }
        return $iv . $tag . $ciphertext;
    }

    /**
     * @param string|null $encrypted Результат encrypt()
     * @return string|null Расшифрованный текст
     */
    public static function decrypt(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') return null;

        $key = hex2bin(CRYPTO_KEY);
        $iv  = substr($encrypted, 0, 12);
        $tag = substr($encrypted, 12, 16);
        $ct  = substr($encrypted, 28);

        $plaintext = openssl_decrypt(
            $ct,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        if ($plaintext === false) {
            throw new RuntimeException('Ошибка расшифровки (возможно, неверный ключ или повреждены данные)');
        }
        return $plaintext;
    }
}