<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Logger.php';

class Auth
{
    /** Тексты сообщений по ТЗ (Приложение 1 КИМ, задание 4) */
    public const MSG_BAD_CREDENTIALS = 'Вы ввели неверный логин или пароль. Пожалуйста проверьте ещё раз введенные данные';
    public const MSG_BLOCKED         = 'Вы заблокированы. Обратитесь к администратору';
    public const MSG_SUCCESS         = 'Вы успешно авторизовались';

    /** Бессрочная блокировка: снимает только администратор (кнопка «Разблокировать») */
    public const BLOCK_FOREVER = '9999-12-31 23:59:59';

    /** Учётная запись заблокирована? */
    public static function isBlocked(array $user): bool
    {
        return $user['locked_until'] !== null && strtotime((string)$user['locked_until']) > time();
    }

    /**
     * Фиксирует неудачную попытку (неверный пароль, неверно собранный пазл, неверная роль).
     * После MAX_LOGIN_ATTEMPTS неудач ПОДРЯД учётная запись блокируется бессрочно.
     * Возвращает true, если запись заблокирована этой попыткой или уже была заблокирована.
     */
    public static function registerFailure(string $login, string $reason): bool
    {
        $user = db_fetch_one(
            'SELECT * FROM users WHERE login = ? AND is_deleted = 0 AND is_active = 1 LIMIT 1',
            [$login]
        );
        if (!$user) return false;                       // несуществующий логин блокировать нечего
        if (self::isBlocked($user)) return true;

        $newAttempts = (int)$user['failed_attempts'] + 1;
        $blockNow    = $newAttempts >= MAX_LOGIN_ATTEMPTS;

        db_execute(
            'UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?',
            [$newAttempts, $blockNow ? self::BLOCK_FOREVER : null, $user['id']]
        );
        Logger::write((int)$user['id'], $blockNow ? 'account_blocked' : 'login_failed', 'users', (int)$user['id'], [
            'login' => $login, 'reason' => $reason, 'attempt' => $newAttempts,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
        return $blockNow;
    }

    /**
     * Попытка входа. Возвращает ['ok'=>bool, 'error'=>?string, 'blocked'=>bool, 'user'=>?array].
     * $expectedRole — роль, выбранная на форме (null — не проверять).
     */
    public static function attempt(string $login, string $password, ?string $expectedRole = null): array
    {
        $user = db_fetch_one(
            'SELECT * FROM users WHERE login = ? AND is_deleted = 0 AND is_active = 1 LIMIT 1',
            [$login]
        );

        if (!$user) {
            return ['ok' => false, 'error' => self::MSG_BAD_CREDENTIALS, 'blocked' => false, 'user' => null];
        }

        if (self::isBlocked($user)) {
            return ['ok' => false, 'error' => self::MSG_BLOCKED, 'blocked' => true, 'user' => null];
        }

        // Пароль (Argon2id) и совпадение выбранной роли с ролью учётной записи
        $passwordOk = password_verify($password, $user['password_hash']);
        $roleOk     = $expectedRole === null || $user['role'] === $expectedRole;

        if (!$passwordOk || !$roleOk) {
            $blocked = self::registerFailure($login, $passwordOk ? 'wrong_role' : 'wrong_password');
            return [
                'ok' => false,
                'error' => $blocked ? self::MSG_BLOCKED : self::MSG_BAD_CREDENTIALS,
                'blocked' => $blocked,
                'user' => null,
            ];
        }

        // Успех — «подряд» прервано, сбрасываем счётчик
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
        return ['ok' => true, 'error' => null, 'blocked' => false, 'user' => $user];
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