<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

/**
 * Получение PDO-подключения (singleton).
 * Включает подготовленные выражения, строгий режим, utf8mb4.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('[DB] ' . $e->getMessage());
            http_response_code(500);
            die('Ошибка подключения к базе данных');
        }
    }
    return $pdo;
}

/**
 * Удобный хелпер: SELECT с подготовленными параметрами.
 * @return array<int, array<string, mixed>>
 */
function db_fetch(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Хелпер: получить одну строку или null.
 */
function db_fetch_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/**
 * Хелпер: INSERT/UPDATE/DELETE, возвращает lastInsertId или количество строк.
 */
function db_execute(string $sql, array $params = []): string|int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $isInsert = stripos(ltrim($sql), 'INSERT') === 0;
    return $isInsert ? db()->lastInsertId() : $stmt->rowCount();
}