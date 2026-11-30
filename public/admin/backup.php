<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

// Резервные копии лежат ВНЕ public/ — в папке backups/ в корне проекта.
const BACKUP_RE = '/^backup_\d{8}_\d{6}\.sql$/';
$dir    = dirname(__DIR__, 2) . '/backups';
$selfId = (int)$_SESSION['user_id'];

if (!is_dir($dir)) {
    @mkdir($dir, 0750, true);
}
if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
    @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
}

function sql_value($v): string
{
    if ($v === null) return 'NULL';
    $s = (string)$v;
    if (!mb_check_encoding($s, 'UTF-8') || strpos($s, "\0") !== false) {
        return $s === '' ? "''" : '0x' . bin2hex($s);
    }
    return "'" . strtr($s, ["\\" => "\\\\", "'" => "\\'", "\n" => "\\n", "\r" => "\\r", "\x1a" => "\\Z"]) . "'";
}

/** Дамп всех таблиц: одна команда — одна строка (так проще восстанавливать). */
function make_dump(PDO $pdo, string $path): void
{
    $fh = fopen($path, 'wb');
    if (!$fh) throw new RuntimeException('Не удалось создать файл');
    fwrite($fh, "-- Backup " . DB_NAME . ' ' . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $q = '`' . str_replace('`', '``', $t) . '`';
        $create = $pdo->query("SHOW CREATE TABLE $q")->fetch(PDO::FETCH_NUM)[1];
        fwrite($fh, "DROP TABLE IF EXISTS $q;\n" . preg_replace('/\s*\R\s*/', ' ', $create) . ";\n");
        $stmt = $pdo->query("SELECT * FROM $q");
        $head = null;
        foreach ($stmt as $row) {
            $head ??= 'INSERT INTO ' . $q . ' (`' . implode('`, `', array_keys($row)) . '`) VALUES ';
            fwrite($fh, $head . '(' . implode(', ', array_map('sql_value', $row)) . ");\n");
        }
    }
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
}

function restore_dump(PDO $pdo, string $path): int
{
    $fh = fopen($path, 'rb');
    if (!$fh) throw new RuntimeException('Не удалось открыть файл');
    $count = 0;
    try {
        while (($line = fgets($fh)) !== false) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '--')) continue;
            $pdo->exec(rtrim($line, ';'));
            $count++;
        }
    } finally {
        fclose($fh);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    return $count;
}

// ===== Скачивание (GET) =====
if (isset($_GET['download'])) {
    $name = (string)$_GET['download'];
    if (preg_match(BACKUP_RE, $name) && is_file("$dir/$name")) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize("$dir/$name"));
        readfile("$dir/$name");
        exit;
    }
    flash('error', 'Файл не найден');
    redirect('backup.php');
}

// ===== Действия (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Сессия устарела, обновите страницу');
        redirect('backup.php');
    }
    $action = (string)($_POST['_action'] ?? '');
    $name   = (string)($_POST['file'] ?? '');
    try {
        if (!is_dir($dir) || !is_writable($dir)) {
            throw new RuntimeException('Папка backups недоступна для записи');
        }
        if ($action === 'create') {
            $name = 'backup_' . date('Ymd_His') . '.sql';
            make_dump(db(), "$dir/$name");
            Logger::write($selfId, 'backup_create', 'backup', null, null, ['file' => $name]);
            flash('ok', "Резервная копия создана: $name");
        } elseif ($action === 'delete' && preg_match(BACKUP_RE, $name) && is_file("$dir/$name")) {
            unlink("$dir/$name");
            Logger::write($selfId, 'backup_delete', 'backup', null, ['file' => $name]);
            flash('ok', 'Копия удалена');
        } elseif ($action === 'restore' && preg_match(BACKUP_RE, $name) && is_file("$dir/$name")) {
            if (empty($_POST['confirm'])) {
                flash('error', 'Подтвердите восстановление флажком');
            } else {
                set_time_limit(0);
                $n = restore_dump(db(), "$dir/$name");
                Logger::write($selfId, 'backup_restore', 'backup', null, null, ['file' => $name]);
                flash('ok', "База восстановлена из $name (выполнено команд: $n)");
            }
        } else {
            flash('error', 'Недопустимое действие');
        }
    } catch (Throwable $e) {
        error_log('[admin/backup] ' . $e->getMessage());
        flash('error', 'Операция не выполнена: ' . $e->getMessage());
    }
    redirect('backup.php');
}

// ===== Список копий =====
$files = [];
foreach (glob($dir . '/backup_*.sql') ?: [] as $f) {
    if (preg_match(BACKUP_RE, basename($f))) {
        $files[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
    }
}
usort($files, fn($a, $b) => $b['time'] <=> $a['time']);

admin_head('Резервное копирование');
?>
<form class="admin-toolbar" method="post" action="backup.php">
    <?= csrf_field() ?><input type="hidden" name="_action" value="create">
    <button class="admin-button admin-button--inline admin-button--primary" type="submit">Создать резервную копию</button>
    <span>База: <strong><?= h(DB_NAME) ?></strong></span>
</form>

<div class="admin-table-wrap">
<table class="admin-table">
    <thead><tr><th>Файл</th><th>Дата</th><th>Размер</th><th>Действия</th></tr></thead>
    <tbody>
    <?php if (!$files): ?>
        <tr><td colspan="4" class="admin-table__empty">Резервных копий пока нет</td></tr>
    <?php endif; ?>
    <?php foreach ($files as $f): ?>
        <tr>
            <td><?= h($f['name']) ?></td>
            <td><?= h(date('d.m.Y H:i:s', $f['time'])) ?></td>
            <td><?= h(number_format($f['size'] / 1024, 1, ',', ' ')) ?> КБ</td>
            <td class="admin-table__actions">
                <a class="admin-button admin-button--small" href="?download=<?= h(urlencode($f['name'])) ?>">Скачать</a>
                <form method="post" action="backup.php" class="admin-inline-form">
                    <?= csrf_field() ?><input type="hidden" name="_action" value="restore"><input type="hidden" name="file" value="<?= h($f['name']) ?>">
                    <label class="admin-check"><input type="checkbox" name="confirm" value="1" required> заменить данные</label>
                    <button class="admin-button admin-button--small" type="submit">Восстановить</button>
                </form>
                <form method="post" action="backup.php">
                    <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="file" value="<?= h($f['name']) ?>">
                    <button class="admin-button admin-button--small" type="submit" data-confirm="Удалить копию <?= h($f['name']) ?>?">Удалить</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="admin-note">Копии хранятся в папке <code>backups/</code> вне публичной части сайта. Восстановление полностью заменяет текущие данные таблиц.</p>
<?php admin_foot();
