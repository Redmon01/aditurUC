<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

class Logger
{
    /**
     * Записать событие в журнал.
     */
    public static function write(
        int $userId,
        string $action,
        string $entity,
        ?int $entityId = null,
        ?array $dataBefore = null,
        ?array $dataAfter = null
    ): void {
        try {
            db_execute(
                'INSERT INTO logs (user_id, action, entity, entity_id, data_before, data_after, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $action,
                    $entity,
                    $entityId,
                    $dataBefore !== null ? json_encode($dataBefore, JSON_UNESCAPED_UNICODE) : null,
                    $dataAfter  !== null ? json_encode($dataAfter,  JSON_UNESCAPED_UNICODE) : null,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250),
                ]
            );
        } catch (Throwable $e) {
            error_log('[Logger] ' . $e->getMessage());
        }
    }
}