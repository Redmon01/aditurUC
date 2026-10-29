<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Logger.php';

class Auth
{
    /**
     * Попытка входа. Возвращает ['ok'=>bool, 'error'=>?string, 'user'=>?array].
     */
    public static function attempt(string $login, string $password): array
    {
        $user = db_fetch_one(
            'SELECT * FROM users WHERE login = ? AND is_deleted = 0 AND is_active = 1 LIMIT 1',
            [$login]
        );

        if (!$user) {
            return ['ok' => false, 'error' => 'Неверный логин или пароль', 'user' => null];
        }

        // Проверка блокировки
        if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
            $mins = (int)ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['ok' => false, 'error' => "Учётная запись заблокирована ещё на {$mins} мин.", 'user' => null];
        }

        // Проверка пароля (Argon2id)
        if (!password_verify($password, $user['password_hash'])) {
            // Инкрементируем счётчик неудач
            $newAttempts = (int)$user['failed_attempts'] + 1;
            $lockedUntil = $newAttempts >= MAX_LOGIN_ATTEMPTS
                ? date('Y-m-d H:i:s', time() + LOCKOUT_DURATION_MIN * 60)
                : null;

            db_execute(
                'UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?',
                [$newAttempts, $lockedUntil, $user['id']]
            );

            Logger::write((int)$user['id'], 'login_failed', 'users', (int)$user['id'], [
                'login' => $login, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]);

            $left = MAX_LOGIN_ATTEMPTS - $newAttempts;
            $msg  = $left > 0
                ? "Неверный логин или пароль. Осталось попыток: {$left}"
                : 'Превышено число попыток. Учётная запись заблокирована на ' . LOCKOUT_DURATION_MIN . ' мин.';
            return ['ok' => false, 'error' => $msg, 'user' => null];
        }

        // Успех — сбрасываем счётчик
        db_execute(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?',
            [$user['id']]
        );

        // Проверка срока действия пароля
        $age = (time() - strtotime($user['password_changed_at'])) / 86400;
        $needPasswordChange = $age > PASSWORD_MAX_AGE_DAYS;

        $_SESSION['user_id']        = (int)$user['id'];
        $_SESSION['user_role']      = $user['role'];
        $_SESSION['user_login']     = $user['login'];
        $_SESSION['need_pwd_change'] = $needPasswordChange;

        Logger::write((int)$user['id'], 'login_success', 'users', (int)$user['id'], [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);

        unset($user['password_hash'], $user['totp_secret']);
        return ['ok' => true, 'error' => null, 'user' => $user];
    }

    /** Выход */
    public static function logout(): void
    {
        if (!empty($_SESSION['user_id'])) {
            Logger::write((int)$_SESSION['user_id'], 'logout', 'users', (int)$_SESSION['user_id']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Пользователь авторизован? */
    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /** Текущий пользователь */
    public static function user(): ?array
    {
        if (!self::check()) return null;
        return db_fetch_one(
            'SELECT id, login, role, full_name, email, phone, password_changed_at FROM users WHERE id = ?',
            [$_SESSION['user_id']]
        );
    }

    /** Генерация корректного Argon2id-хэша (для скрипта инициализации БД) */
    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost'   => 4,
            'threads'     => 1,
        ]);
    }
}