<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

/*
 * Консоль БД в виде терминала: SQL-запросы + команды.
 *
 * Как добавить команду (без правки этого файла):
 *   положите PHP-файл в папку  db_commands/  (файлы, начинающиеся с "_", игнорируются)
 *   и вызовите в нём:
 *
 *   dbc_register('hello', 'Описание команды', 'hello [имя]', function (array $args, array $ctx): array {
 *       return dbc_text('Привет, ' . ($args[0] ?? 'мир'));
 *   }, ['aliases' => ['hi']]);
 *
 * Результат обработчика — dbc_table($columns, $rows, $title), dbc_text($text), dbc_msg($text, $ok)
 * или массив таких результатов. Ошибки пользователя — throw new RuntimeException('текст').
 * Новая команда автоматически попадает в help и в автодополнение по Tab.
 */

const ROWS_PER_PAGE    = 20;    // строк на странице в режиме обзора
const CONSOLE_MAX_ROWS = 500;   // максимум строк в выводе консоли
const PLUGINS_DIR      = __DIR__ . '/db_commands';
// Столбцы с секретами не показываем
const HIDDEN_COLUMNS = '/(password|secret|_enc$|passport|snils)/i';

/* ====================== Реестр команд ====================== */

function &dbc_registry(): array
{
    static $reg = ['commands' => [], 'aliases' => []];
    return $reg;
}

/**
 * opts: aliases => [..], write => true (нужен режим записи), download => true (команда отдаёт файл)
 */
function dbc_register(string $name, string $description, string $usage, callable $handler, array $opts = []): void
{
    $reg  = &dbc_registry();
    $name = strtolower($name);
    $reg['commands'][$name] = [
        'name' => $name, 'description' => $description, 'usage' => $usage, 'handler' => $handler,
        'write' => (bool)($opts['write'] ?? false), 'download' => (bool)($opts['download'] ?? false),
    ];
    foreach (($opts['aliases'] ?? []) as $a) {
        $reg['aliases'][strtolower((string)$a)] = $name;
    }
}

function dbc_find(string $name): ?array
{
    $reg  = dbc_registry();
    $name = strtolower($name);
    $name = $reg['aliases'][$name] ?? $name;
    return $reg['commands'][$name] ?? null;
}

/* Конструкторы результатов */
function dbc_table(array $columns, array $rows, string $title = '', string $note = ''): array
{
    return ['type' => 'table', 'columns' => $columns, 'rows' => $rows, 'title' => $title, 'note' => $note];
}
function dbc_text(string $text, string $title = ''): array
{
    return ['type' => 'text', 'text' => $text, 'title' => $title];
}
function dbc_msg(string $text, bool $ok = true): array
{
    return ['type' => 'message', 'text' => $text, 'ok' => $ok];
}

/* ====================== Помощники ====================== */

function dbc_tables(): array
{
    static $t = null;
    if ($t === null) {
        $t = db()->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    }
    return $t;
}

/** Проверяет имя таблицы по SHOW TABLES и возвращает его в обратных кавычках. */
function dbc_ident(?string $name): string
{
    if ($name === null || $name === '') {
        throw new RuntimeException('Укажите имя таблицы.');
    }
    if (!in_array($name, dbc_tables(), true)) {
        throw new RuntimeException("Таблица «{$name}» не найдена.");
    }
    return '`' . str_replace('`', '``', $name) . '`';
}

function dbc_query(string $sql, int $limit = CONSOLE_MAX_ROWS): array
{
    $pdo = db();
    $st  = $pdo->query($sql);
    if ($st === false) {
        throw new RuntimeException(implode(' ', array_slice($pdo->errorInfo(), 1)));
    }
    $rows = [];
    while (($r = $st->fetch(PDO::FETCH_ASSOC)) !== false) {
        $rows[] = $r;
        if (count($rows) >= $limit) break;
    }
    $st->closeCursor();
    return $rows;
}

function dbc_args(string $line): array
{
    preg_match_all('/"([^"]*)"|\'([^\']*)\'|(\S+)/u', $line, $m, PREG_SET_ORDER);
    return array_map(static fn($x) => $x[3] ?? ($x[2] ?? $x[1]), $m);
}

function dbc_is_hidden(string $column): bool
{
    return (bool)preg_match(HIDDEN_COLUMNS, $column);
}

function cell(string $column, $value, int $max = 90): string
{
    if ($value === null) return '<em class="admin-null">NULL</em>';
    if (dbc_is_hidden($column)) return '<span class="admin-masked">••••••</span>';
    $s = (string)$value;
    if (!mb_check_encoding($s, 'UTF-8')) return '<span class="admin-masked">[binary]</span>';
    return h(mb_strimwidth($s, 0, $max, '…', 'UTF-8'));
}

/* ====================== Анализ и выполнение SQL ====================== */

/** Убирает строки, идентификаторы и комментарии — для безопасного анализа. */
function dbc_skeleton(string $sql): string
{
    $re = '/(\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.|"")*"|`[^`]*`|--[^\n]*|#[^\n]*|\/\*.*?\*\/)/s';
    return (string)preg_replace($re, ' ', $sql);
}

function dbc_run_sql(string $sql, bool $allowWrite): array
{
    if (strpos($sql, '/*!') !== false) {
        throw new RuntimeException('Исполняемые комментарии /*! ... */ запрещены.');
    }
    $skel = trim(dbc_skeleton($sql));
    $skel = rtrim($skel, "; \t\r\n");
    if (strpos($skel, ';') !== false) {
        throw new RuntimeException('Допускается один запрос за раз (разделитель «;» внутри запроса запрещён).');
    }
    if ($skel === '') {
        throw new RuntimeException('Пустой запрос.');
    }
    $sql = rtrim(trim($sql), ';');

    if (preg_match('/\b(into\s+(outfile|dumpfile)|load_file|load\s+data|grant|revoke|shutdown|sleep|benchmark|get_lock)\b/i', $skel)) {
        throw new RuntimeException('Запрос содержит запрещённую конструкцию.');
    }
    if (!preg_match('/^([a-z]+)/i', $skel, $m)) {
        throw new RuntimeException('Не удалось определить тип запроса.');
    }
    $kw    = strtolower($m[1]);
    $read  = ['select', 'show', 'describe', 'desc', 'explain'];
    $write = ['insert', 'update', 'delete', 'replace', 'create', 'alter', 'drop', 'truncate', 'rename'];
    if ($kw === 'with') {
        $kw = preg_match('/\b(insert|update|delete|replace)\b/i', $skel) ? 'update' : 'select';
    }
    if (!in_array($kw, $read, true) && !in_array($kw, $write, true)) {
        throw new RuntimeException("Команда SQL «{$kw}» не поддерживается.");
    }
    $isWrite = in_array($kw, $write, true);
    if ($isWrite && !$allowWrite) {
        throw new RuntimeException('Запрос изменяет данные. Включите режим записи: «write on» (или «sudo <запрос>» для одного запроса).');
    }
    if (in_array($kw, ['update', 'delete'], true) && !preg_match('/\bwhere\b/i', $skel)) {
        throw new RuntimeException('UPDATE/DELETE без WHERE запрещены. Добавьте условие (например, WHERE 1=1, если это осознанно).');
    }
    if ($kw === 'drop' && preg_match('/^drop\s+(database|schema)\b/i', $skel)) {
        throw new RuntimeException('DROP DATABASE запрещён.');
    }

    $pdo = db();
    $t0  = microtime(true);

    if ($isWrite) {
        $n = $pdo->exec($sql);
        if ($n === false) {
            throw new RuntimeException(implode(' ', array_slice($pdo->errorInfo(), 1)));
        }
        $ms = round((microtime(true) - $t0) * 1000, 1);
        return dbc_msg("Выполнено. Затронуто строк: {$n}. Время: {$ms} мс.");
    }

    try { $pdo->exec('SET SESSION MAX_EXECUTION_TIME=10000'); } catch (Throwable $e) { /* не MySQL/старая версия */ }

    $unbuf = null;
    try { $unbuf = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY); $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false); } catch (Throwable $e) {}
    try {
        $rows = dbc_query($sql, CONSOLE_MAX_ROWS + 1);
    } finally {
        if ($unbuf !== null) { try { $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $unbuf); } catch (Throwable $e) {} }
    }
    $ms   = round((microtime(true) - $t0) * 1000, 1);
    $more = count($rows) > CONSOLE_MAX_ROWS;
    if ($more) array_pop($rows);
    $cols = $rows ? array_keys($rows[0]) : [];
    $note = 'Строк: ' . count($rows) . ($more ? '+ (показаны первые ' . CONSOLE_MAX_ROWS . ')' : '') . ". Время: {$ms} мс.";
    return dbc_table($cols, $rows, '', $note);
}

/** Разбор строки: команда из реестра или SQL. Возвращает список результатов. */
function dbc_execute(string $raw, bool $allowWrite): array
{
    $line = trim($raw);
    if ($line === '') {
        throw new RuntimeException('Введите команду или SQL-запрос.');
    }
    $args  = dbc_args(ltrim($line, '\\/'));
    $cmd   = $args ? dbc_find((string)$args[0]) : null;
    $slash = $line[0] === '\\' || $line[0] === '/';

    if ($cmd === null && $slash) {
        throw new RuntimeException('Неизвестная команда «' . ($args[0] ?? '') . '». Введите help.');
    }
    if ($cmd !== null) {
        if ($cmd['write'] && !$allowWrite) {
            throw new RuntimeException("Команда «{$cmd['name']}» изменяет данные. Включите режим записи: «write on» или «sudo {$cmd['name']} …».");
        }
        array_shift($args);
        $res = ($cmd['handler'])($args, ['raw' => $line, 'allowWrite' => $allowWrite]);
    } else {
        $res = dbc_run_sql($line, $allowWrite);
    }
    return isset($res['type']) ? [$res] : (array)$res;
}

/** Потоковая отдача таблицы в CSV (вызывается до любого вывода). */
function dbc_stream_csv(array $r): never
{
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.-]/', '_', (string)$r['table']) . '_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $first = true;
    $st = db()->query('SELECT * FROM ' . $r['quoted']);
    while (($row = $st->fetch(PDO::FETCH_ASSOC)) !== false) {
        if ($first) { fputcsv($out, array_keys($row), ';'); $first = false; }
        $line = [];
        foreach ($row as $c => $v) {
            $line[] = dbc_is_hidden((string)$c) ? '••••••' : $v;
        }
        fputcsv($out, $line, ';');
    }
    fclose($out);
    exit;
}

/* ====================== Встроенные команды ====================== */

function dbc_register_builtin(): void
{
    dbc_register('help', 'Список команд или справка по одной', 'help [команда]', function (array $a): array {
        $reg = dbc_registry();
        if (!empty($a[0])) {
            $c = dbc_find($a[0]);
            if (!$c) throw new RuntimeException("Команда «{$a[0]}» не найдена.");
            return dbc_text("{$c['usage']}\n{$c['description']}" . ($c['write'] ? "\n(требует режима записи)" : ''), $c['name']);
        }
        $names = array_keys($reg['commands']);
        sort($names);
        $rows = [];
        foreach ($names as $n) {
            $c  = $reg['commands'][$n];
            $al = array_keys(array_filter($reg['aliases'], static fn($t) => $t === $n));
            $rows[] = ['Команда' => $c['usage'], 'Описание' => $c['description'] . ($c['write'] ? ' [запись]' : ''), 'Алиасы' => implode(', ', $al)];
        }
        return [
            dbc_table(['Команда', 'Описание', 'Алиасы'], $rows, 'Команды'),
            dbc_text(
                "Всё, что не является командой, выполняется как SQL (один запрос за раз).\n\n" .
                "Терминал:\n" .
                "  ↑ / ↓            история команд\n" .
                "  Tab              автодополнение команд и таблиц\n" .
                "  Shift+Enter      перенос строки (многострочный SQL)\n" .
                "  Ctrl+L / clear   очистить экран\n" .
                "  Ctrl+C           отменить ввод\n" .
                "  Ctrl+U           стереть строку\n" .
                "  history          показать историю\n" .
                "  write on|off     режим записи (приглашение меняется с \$ на #)\n" .
                "  sudo <запрос>    выполнить один запрос с правом записи\n" .
                "  exit             выйти из режима записи"
            ),
        ];
    }, ['aliases' => ['?', 'h']]);

    dbc_register('tables', 'Таблицы с числом строк и размером', 'tables', function (): array {
        $rows = dbc_query("SELECT TABLE_NAME AS `Таблица`, ENGINE AS `Движок`, TABLE_ROWS AS `Строк (≈)`,
            ROUND((DATA_LENGTH+INDEX_LENGTH)/1024,1) AS `Размер, КБ`, TABLE_COLLATION AS `Кодировка`
            FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, 'Таблицы');
    }, ['aliases' => ['ls', 'dt']]);

    dbc_register('desc', 'Структура таблицы', 'desc <таблица>', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        $rows = dbc_query("SHOW FULL COLUMNS FROM $q");
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, 'Структура ' . $a[0]);
    }, ['aliases' => ['describe', 'structure']]);

    dbc_register('ddl', 'SHOW CREATE TABLE', 'ddl <таблица>', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        $r = dbc_query("SHOW CREATE TABLE $q", 1);
        return dbc_text((string)($r[0]['Create Table'] ?? ''), 'DDL ' . $a[0]);
    });

    dbc_register('indexes', 'Индексы таблицы', 'indexes <таблица>', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        $rows = dbc_query("SHOW INDEX FROM $q");
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, 'Индексы ' . $a[0]);
    }, ['aliases' => ['idx']]);

    dbc_register('fk', 'Внешние ключи таблицы (входящие и исходящие)', 'fk <таблица>', function (array $a): array {
        dbc_ident($a[0] ?? null);
        $t = db()->quote($a[0]);
        $rows = dbc_query("SELECT CONSTRAINT_NAME AS `Ключ`, TABLE_NAME AS `Таблица`, COLUMN_NAME AS `Столбец`,
            REFERENCED_TABLE_NAME AS `Ссылается на`, REFERENCED_COLUMN_NAME AS `Столбец ссылки`
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
              AND (TABLE_NAME = $t OR REFERENCED_TABLE_NAME = $t) ORDER BY CONSTRAINT_NAME");
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, 'Внешние ключи ' . $a[0]);
    });

    dbc_register('count', 'Точное число строк (одной таблицы или всех)', 'count [таблица]', function (array $a): array {
        $list = isset($a[0]) ? [$a[0]] : dbc_tables();
        $rows = [];
        foreach ($list as $t) {
            $q = dbc_ident($t);
            $rows[] = ['Таблица' => $t, 'Строк' => (int)db()->query("SELECT COUNT(*) FROM $q")->fetchColumn()];
        }
        return dbc_table(['Таблица', 'Строк'], $rows, 'Количество записей');
    });

    dbc_register('head', 'Первые N строк таблицы (по умолчанию 10)', 'head <таблица> [N]', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        $n = max(1, min(CONSOLE_MAX_ROWS, (int)($a[1] ?? 10)));
        $rows = dbc_query("SELECT * FROM $q LIMIT $n");
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, "{$a[0]} — первые {$n}");
    }, ['aliases' => ['peek']]);

    dbc_register('tail', 'Последние N строк таблицы по первичному ключу (по умолчанию 10)', 'tail <таблица> [N]', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        $n = max(1, min(CONSOLE_MAX_ROWS, (int)($a[1] ?? 10)));
        $pk = dbc_query("SHOW KEYS FROM $q WHERE Key_name = 'PRIMARY'", 1);
        if (!$pk) throw new RuntimeException('У таблицы нет первичного ключа.');
        $col = '`' . str_replace('`', '``', (string)$pk[0]['Column_name']) . '`';
        $rows = dbc_query("SELECT * FROM $q ORDER BY $col DESC LIMIT $n");
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, "{$a[0]} — последние {$n}");
    });

    dbc_register('find', 'Поиск текста по всем столбцам таблицы', 'find <таблица> <текст>', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        $needle = implode(' ', array_slice($a, 1));
        if ($needle === '') throw new RuntimeException('Укажите текст для поиска.');
        $cols = array_filter(dbc_query("SHOW COLUMNS FROM $q"), static fn($c) => !dbc_is_hidden((string)$c['Field']));
        if (!$cols) throw new RuntimeException('Нет доступных для поиска столбцов.');
        $like = db()->quote('%' . addcslashes($needle, '%_\\') . '%');
        $conds = array_map(static fn($c) => 'CAST(`' . str_replace('`', '``', (string)$c['Field']) . "` AS CHAR) LIKE $like", $cols);
        $rows = dbc_query("SELECT * FROM $q WHERE " . implode(' OR ', $conds) . ' LIMIT 50');
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, "Поиск «{$needle}» в {$a[0]}");
    }, ['aliases' => ['grep']]);

    dbc_register('export', 'Скачать таблицу в CSV', 'export <таблица>', function (array $a): array {
        $q = dbc_ident($a[0] ?? null);
        return ['type' => 'download', 'table' => $a[0], 'quoted' => $q];
    }, ['download' => true]);

    dbc_register('dbinfo', 'Версия сервера, база, кодировка', 'dbinfo', function (): array {
        $r = dbc_query('SELECT VERSION() AS `Версия`, DATABASE() AS `База`, @@character_set_database AS `Charset`,
            @@collation_database AS `Collation`, @@time_zone AS `Часовой пояс`, @@max_allowed_packet AS `max_allowed_packet`', 1);
        $out = [];
        foreach ($r[0] ?? [] as $k => $v) $out[] = ['Параметр' => $k, 'Значение' => $v];
        return dbc_table(['Параметр', 'Значение'], $out, 'Информация о БД');
    }, ['aliases' => ['info', 'version']]);

    dbc_register('vars', 'Переменные сервера (по маске LIKE)', 'vars [маска, напр. max%]', function (array $a): array {
        $like = db()->quote($a[0] ?? '%');
        return dbc_table(['Variable_name', 'Value'], dbc_query("SHOW VARIABLES LIKE $like"), 'Переменные');
    });

    dbc_register('status', 'Статус сервера (по маске LIKE)', 'status [маска, напр. Threads%]', function (array $a): array {
        $like = db()->quote($a[0] ?? 'Threads%');
        return dbc_table(['Variable_name', 'Value'], dbc_query("SHOW GLOBAL STATUS LIKE $like"), 'Статус сервера');
    });

    dbc_register('processes', 'Активные соединения (PROCESSLIST)', 'processes', function (): array {
        $rows = dbc_query('SHOW FULL PROCESSLIST');
        return dbc_table($rows ? array_keys($rows[0]) : [], $rows, 'Процессы');
    }, ['aliases' => ['ps']]);
}

/** Подключение плагинов: любой db_commands/*.php (кроме начинающихся с «_»). */
function dbc_load_plugins(): array
{
    $errors = [];
    if (!is_dir(PLUGINS_DIR)) return $errors;
    $files = glob(PLUGINS_DIR . '/*.php') ?: [];
    sort($files);
    foreach ($files as $f) {
        if (str_starts_with(basename($f), '_')) continue;
        try {
            require_once $f;
        } catch (Throwable $e) {
            $errors[] = basename($f) . ': ' . $e->getMessage();
        }
    }
    return $errors;
}

function dbc_render(array $r): void
{
    $title = (string)($r['title'] ?? '');
    switch ($r['type'] ?? '') {
        case 'message':
            echo '<p class="dbc-msg ' . (($r['ok'] ?? true) ? 'dbc-msg--ok' : 'dbc-msg--err') . '">' . h((string)$r['text']) . '</p>';
            break;
        case 'text':
            if ($title !== '') echo '<div class="dbc-title">' . h($title) . '</div>';
            echo '<pre class="dbc-pre">' . h((string)$r['text']) . '</pre>';
            break;
        case 'table':
            if ($title !== '') echo '<div class="dbc-title">' . h($title) . '</div>';
            if (!$r['rows']) {
                echo '<p class="dbc-note">Нет данных.</p>';
            } else {
                echo '<div class="admin-table-wrap"><table class="admin-table"><thead><tr>';
                foreach ($r['columns'] as $c) echo '<th>' . h((string)$c) . '</th>';
                echo '</tr></thead><tbody>';
                foreach ($r['rows'] as $row) {
                    echo '<tr>';
                    foreach ($r['columns'] as $c) echo '<td>' . cell((string)$c, $row[$c] ?? null, 200) . '</td>';
                    echo '</tr>';
                }
                echo '</tbody></table></div>';
            }
            if (!empty($r['note'])) echo '<p class="dbc-note">' . h((string)$r['note']) . '</p>';
            break;
    }
}

dbc_register_builtin();
$pluginErrors = dbc_load_plugins();

/* ====================== Обработка запросов терминала ====================== */

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $rawCmd     = trim((string)($_POST['cmd'] ?? ''));
    $allowWrite = !empty($_POST['write']);
    $isAjax     = !empty($_POST['ajax']);

    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        $payload = ['html' => '', 'download' => false];
        $emit = static function (array $p): never {
            echo json_encode($p, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        };
        if (!csrf_check()) {
            $payload['html'] = '<p class="dbc-msg dbc-msg--err">Сессия устарела. Обновите страницу (F5).</p>';
            $emit($payload);
        }
        ob_start();
        try {
            foreach (dbc_execute($rawCmd, $allowWrite) as $r) {
                if (($r['type'] ?? '') === 'download') {
                    $payload['download'] = true;
                    continue;
                }
                dbc_render($r);
            }
        } catch (Throwable $e) {
            dbc_render(dbc_msg($e->getMessage(), false));
        }
        $payload['html'] = (string)ob_get_clean();
        $emit($payload);
    }

    // Не-AJAX POST: только скачивание файла (из скрытой формы терминала)
    if (csrf_check()) {
        $args = dbc_args(ltrim($rawCmd, '\\/'));
        $cmd  = $args ? dbc_find((string)$args[0]) : null;
        if ($cmd !== null && $cmd['download']) {
            try {
                foreach (dbc_execute($rawCmd, $allowWrite) as $r) {
                    if (($r['type'] ?? '') === 'download') dbc_stream_csv($r);
                }
            } catch (Throwable $e) {
                flash('error', $e->getMessage());
            }
        }
    }
    redirect(basename(__FILE__));
}

/* ====================== Страница ====================== */

$tables = dbc_tables();
$table  = (string)($_GET['table'] ?? '');
if (!in_array($table, $tables, true)) {
    $table = $tables[0] ?? '';
}
$view = (($_GET['view'] ?? '') === 'structure') ? 'structure' : 'data';
$page = max(1, (int)($_GET['p'] ?? 1));

$dbName = (string)db()->query('SELECT DATABASE()')->fetchColumn();
$reg    = dbc_registry();
$cmdNames = array_values(array_unique(array_merge(array_keys($reg['commands']), array_keys($reg['aliases']))));
$cmdNames = array_values(array_filter($cmdNames, static fn($n) => preg_match('/^\w+$/', $n)));
sort($cmdNames);

admin_head('Консоль БД');
?>
<style>
    .dbc-term { background: #0c0f12; color: #d8e1e8; border: 1px solid #28323b; border-radius: 6px; padding: 12px 14px;
        font: 14px/1.5 ui-monospace, "SFMono-Regular", Consolas, "Liberation Mono", monospace; height: 68vh; min-height: 320px; overflow-y: auto; cursor: text; }
    .dbc-term * { box-sizing: border-box; }
    .dbc-block { margin: 0 0 6px; }
    .dbc-echo { white-space: pre-wrap; word-break: break-word; }
    .dbc-user { color: #5fd38d; font-weight: 600; } .dbc-path { color: #6cb6ff; }
    .dbc-root { color: #ff6b6b; font-weight: 700; }
    .dbc-line { display: flex; align-items: flex-start; }
    .dbc-prompt { white-space: pre; flex: none; }
    .dbc-term textarea { flex: 1; min-width: 0; background: transparent; border: 0; outline: 0; resize: none; color: inherit; font: inherit;
        padding: 0; margin: 0; overflow: hidden; caret-color: #d8e1e8; box-shadow: none; }
    .dbc-term .admin-table-wrap { overflow-x: auto; margin: 2px 0; }
    .dbc-term table { border-collapse: collapse; font-size: 13px; width: auto; background: transparent; color: inherit; }
    .dbc-term th, .dbc-term td { border: 1px solid #28323b; padding: 2px 10px; text-align: left; vertical-align: top; background: transparent; color: inherit; white-space: pre-wrap; }
    .dbc-term th { color: #7fd1ff; background: #131a20; position: sticky; top: 0; }
    .dbc-term .admin-null { color: #7b8794; } .dbc-term .admin-masked { color: #c9a227; }
    .dbc-title { color: #e5c07b; margin: 4px 0 2px; font-weight: 600; }
    .dbc-pre { margin: 0; padding: 0; background: transparent; color: inherit; white-space: pre-wrap; word-break: break-word; font: inherit; }
    .dbc-note { color: #7b8794; margin: 2px 0 0; font-size: 12.5px; }
    .dbc-msg { margin: 2px 0; white-space: pre-wrap; } .dbc-msg--ok { color: #5fd38d; } .dbc-msg--err { color: #ff7b72; }
    .dbc-dim { color: #7b8794; }
    .dbc-section { margin-top: 28px; }
</style>

<div class="dbc-term" id="dbc-term" role="application" aria-label="Консоль БД"
     data-csrf="<?= h($_SESSION['csrf']) ?>" data-db="<?= h($dbName) ?>"
     data-commands="<?= h(json_encode($cmdNames, JSON_UNESCAPED_UNICODE)) ?>"
     data-tables="<?= h(json_encode(array_values($tables), JSON_UNESCAPED_UNICODE)) ?>">
    <div id="dbc-out"></div>
    <div class="dbc-line">
        <span class="dbc-prompt" id="dbc-prompt"></span>
        <textarea id="dbc-in" rows="1" spellcheck="false" autocomplete="off" autocapitalize="off" autocorrect="off" aria-label="Командная строка"></textarea>
    </div>
</div>
<iframe name="dbc-dl" id="dbc-dl" style="display:none" title="download"></iframe>

<?php foreach ($pluginErrors as $pe): ?>
    <p class="dbc-msg dbc-msg--err">Плагин не загружен — <?= h($pe) ?></p>
<?php endforeach; ?>

<div class="dbc-section" id="dbc-section">
<nav class="admin-tabs" aria-label="Таблицы">
    <?php foreach ($tables as $t): ?>
        <a class="admin-tabs__item<?= $t === $table ? ' is-current' : '' ?>" href="?table=<?= h(urlencode($t)) ?>"><?= h($t) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($table === ''): ?>
    <p>В базе данных нет таблиц.</p>
<?php else:
    $quoted = '`' . str_replace('`', '``', $table) . '`';
    $total  = (int)db()->query("SELECT COUNT(*) FROM $quoted")->fetchColumn();
    ?>
    <div class="admin-toolbar">
        <strong><?= h($table) ?></strong> — записей: <?= $total ?>
        <a class="admin-button admin-button--inline<?= $view === 'data' ? ' admin-button--active' : '' ?>" href="?table=<?= h(urlencode($table)) ?>">Данные</a>
        <a class="admin-button admin-button--inline<?= $view === 'structure' ? ' admin-button--active' : '' ?>" href="?table=<?= h(urlencode($table)) ?>&amp;view=structure">Структура</a>
    </div>

    <?php if ($view === 'structure'):
        $cols = db()->query("SHOW COLUMNS FROM $quoted")->fetchAll(PDO::FETCH_ASSOC); ?>
        <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Поле</th><th>Тип</th><th>NULL</th><th>Ключ</th><th>По умолчанию</th><th>Доп.</th></tr></thead>
            <tbody>
            <?php foreach ($cols as $c): ?>
                <tr>
                    <td><?= h($c['Field']) ?></td><td><?= h($c['Type']) ?></td><td><?= h($c['Null']) ?></td>
                    <td><?= h($c['Key']) ?></td><td><?= h($c['Default'] ?? 'NULL') ?></td><td><?= h($c['Extra']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php else:
        $offset = ($page - 1) * ROWS_PER_PAGE;
        $rows   = db()->query("SELECT * FROM $quoted LIMIT " . ROWS_PER_PAGE . " OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <div class="admin-table-wrap">
        <table class="admin-table">
            <?php if ($rows): ?>
            <thead><tr><?php foreach (array_keys($rows[0]) as $col): ?><th><?= h($col) ?></th><?php endforeach; ?></tr></thead>
            <?php endif; ?>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td class="admin-table__empty">Таблица пуста</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr><?php foreach ($row as $col => $val): ?><td><?= cell((string)$col, $val) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php admin_pager($total, ROWS_PER_PAGE, $page, ['table' => $table]); ?>
    <?php endif; ?>
<?php endif; ?>
</div>

<script>
(function () {
    var term = document.getElementById('dbc-term');
    if (!term) return;
    var out = document.getElementById('dbc-out'),
        input = document.getElementById('dbc-in'),
        promptEl = document.getElementById('dbc-prompt');
    var CSRF = term.dataset.csrf, DB = term.dataset.db || 'db';
    var TABLES = [], COMMANDS = [];
    try { TABLES = JSON.parse(term.dataset.tables || '[]'); COMMANDS = JSON.parse(term.dataset.commands || '[]'); } catch (e) {}
    var CLIENT = ['clear', 'cls', 'history', 'write', 'sudo', 'exit', 'logout'];
    COMMANDS = COMMANDS.concat(CLIENT).filter(function (v, i, a) { return a.indexOf(v) === i; }).sort();

    // Вывод консоли переживает перезагрузку страницы и переходы по админке (в пределах вкладки)
    var OUT_KEY = 'dbc_out';
    function saveOut() {
        try {
            while (out.innerHTML.length > 400000 && out.children.length > 1) out.removeChild(out.children[0]);
            sessionStorage.setItem(OUT_KEY, out.innerHTML);
        } catch (e) {}
    }
    new MutationObserver(saveOut).observe(out, { childList: true });

    var write = false, busy = false, hist = [], hIdx = 0, draft = '';
    try { hist = JSON.parse(localStorage.getItem('dbc_hist') || '[]'); if (!Array.isArray(hist)) hist = []; } catch (e) { hist = []; }
    hIdx = hist.length;

    function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function promptHtml() {
        return '<span class="dbc-user">admin@' + esc(DB) + '</span>:<span class="dbc-path">~</span>' +
               '<span class="' + (write ? 'dbc-root' : '') + '">' + (write ? '#' : '$') + '</span> ';
    }
    function setPrompt() { promptEl.innerHTML = promptHtml(); }
    function toBottom() { term.scrollTop = term.scrollHeight; }
    function print(html, cls) {
        var d = document.createElement('div');
        d.className = 'dbc-block' + (cls ? ' ' + cls : '');
        d.innerHTML = html;
        out.appendChild(d);
        toBottom();
        return d;
    }
    function printText(text, cls) { return print('<pre class="dbc-pre">' + esc(text) + '</pre>', cls); }
    function resize() { input.style.height = 'auto'; input.style.height = input.scrollHeight + 'px'; }
    function setVal(v) {
        input.value = v; resize();
        input.setSelectionRange(v.length, v.length);
    }
    function saveHist() { try { localStorage.setItem('dbc_hist', JSON.stringify(hist.slice(-200))); } catch (e) {} }

    function histMove(dir) {
        if (dir < 0) {
            if (hIdx === hist.length) draft = input.value;
            if (hIdx > 0) { hIdx--; setVal(hist[hIdx]); }
        } else if (hIdx < hist.length) {
            hIdx++;
            setVal(hIdx === hist.length ? draft : hist[hIdx]);
        }
    }

    function download(cmd) {
        var f = document.createElement('form');
        f.method = 'post'; f.action = window.location.pathname; f.target = 'dbc-dl'; f.style.display = 'none';
        [['csrf', CSRF], ['cmd', cmd], ['write', write ? '1' : '']].forEach(function (p) {
            var i = document.createElement('input'); i.type = 'hidden'; i.name = p[0]; i.value = p[1]; f.appendChild(i);
        });
        document.body.appendChild(f); f.submit();
        setTimeout(function () { document.body.removeChild(f); }, 2000);
    }

    function run(cmd, forceWrite) {
        busy = true;
        var spin = print('<span class="dbc-dim">…</span>');
        var fd = new FormData();
        fd.append('csrf', CSRF); fd.append('cmd', cmd); fd.append('ajax', '1');
        if (write || forceWrite) fd.append('write', '1');
        fetch(window.location.pathname, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
            .then(function (r) { return r.text(); })
            .then(function (t) {
                var data;
                try { data = JSON.parse(t); } catch (e) { throw new Error('Сервер вернул не JSON (возможно, сессия истекла — обновите страницу).'); }
                out.removeChild(spin);
                if (data.html) print(data.html);
                if (data.download) download(cmd);
            })
            .catch(function (e) {
                if (spin.parentNode) out.removeChild(spin);
                print('<p class="dbc-msg dbc-msg--err">' + esc(e.message) + '</p>');
            })
            .then(function () { busy = false; input.focus(); toBottom(); });
    }

    function submit() {
        if (busy) return;
        var cmd = input.value.trim();
        print('<div class="dbc-echo">' + promptHtml() + esc(cmd) + '</div>');
        input.value = ''; resize();
        if (!cmd) return;
        if (hist[hist.length - 1] !== cmd) { hist.push(cmd); if (hist.length > 200) hist = hist.slice(-200); saveHist(); }
        hIdx = hist.length; draft = '';

        var tokens = cmd.replace(/^[\\\/]/, '').split(/\s+/), name = tokens[0].toLowerCase();
        if (name === 'clear' || name === 'cls') { out.innerHTML = ''; return; }
        if (name === 'history') {
            printText(hist.map(function (c, i) { return (' ' + (i + 1)).slice(-4) + '  ' + c.replace(/\n/g, ' '); }).join('\n') || 'История пуста.');
            return;
        }
        if (name === 'write') {
            var arg = (tokens[1] || '').toLowerCase();
            if (arg === 'on') write = true; else if (arg === 'off') write = false;
            else { printText('Режим записи: ' + (write ? 'включён' : 'выключен') + '. Использование: write on|off'); return; }
            setPrompt();
            printText(write ? 'Режим записи ВКЛЮЧЁН. Будьте осторожны. Выход: write off или exit.' : 'Режим записи выключен.');
            return;
        }
        if (name === 'exit' || name === 'logout') {
            write = false; setPrompt(); printText('Режим записи выключен.'); return;
        }
        if (name === 'sudo') {
            var rest = cmd.replace(/^[\\\/]?sudo\s*/i, '');
            if (!rest) { write = true; setPrompt(); printText('Режим записи ВКЛЮЧЁН. Выход: exit.'); return; }
            run(rest, true); return;
        }
        run(cmd, false);
    }

    function complete() {
        var v = input.value, pos = input.selectionStart, before = v.slice(0, pos);
        var m = before.match(/(\S*)$/), word = m[1], start = pos - word.length;
        var isFirst = before.slice(0, start).trim() === '';
        var pre = '';
        if (isFirst && /^[\\\/]/.test(word)) { pre = word.charAt(0); word = word.slice(1); start += 1; }
        var pool = isFirst ? COMMANDS : TABLES, lw = word.toLowerCase();
        var hits = pool.filter(function (x) { return x.toLowerCase().indexOf(lw) === 0; });
        if (!hits.length) return;
        function put(text) {
            input.value = v.slice(0, start) + text + v.slice(pos);
            var p = start + text.length; resize(); input.setSelectionRange(p, p);
        }
        if (hits.length === 1) { put(hits[0] + ' '); return; }
        var common = hits[0];
        hits.forEach(function (h) { while (h.toLowerCase().indexOf(common.toLowerCase()) !== 0) common = common.slice(0, -1); });
        if (common.length > word.length) { put(common); return; }
        print('<div class="dbc-echo">' + promptHtml() + esc(v) + '</div>');
        printText(hits.join('   '));
    }

    input.addEventListener('keydown', function (e) {
        var collapsed = input.selectionStart === input.selectionEnd;
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); submit(); return; }
        if (e.key === 'ArrowUp' && collapsed && input.value.slice(0, input.selectionStart).indexOf('\n') === -1) { e.preventDefault(); histMove(-1); return; }
        if (e.key === 'ArrowDown' && collapsed && input.value.slice(input.selectionEnd).indexOf('\n') === -1) { e.preventDefault(); histMove(1); return; }
        if (e.key === 'Tab' && !e.shiftKey) { e.preventDefault(); complete(); return; }
        if (e.ctrlKey && !e.shiftKey && !e.altKey) {
            var k = e.key.toLowerCase();
            if (k === 'l') { e.preventDefault(); out.innerHTML = ''; return; }
            if (k === 'u') { e.preventDefault(); input.value = ''; resize(); return; }
            if (k === 'c' && collapsed) {
                e.preventDefault();
                print('<div class="dbc-echo">' + promptHtml() + esc(input.value) + '^C</div>');
                input.value = ''; resize(); hIdx = hist.length; draft = ''; return;
            }
        }
    });
    input.addEventListener('input', resize);
    term.addEventListener('click', function () {
        var sel = window.getSelection();
        if (!sel || sel.toString() === '') input.focus();
    });

    setPrompt();
    var saved = null;
    try { saved = sessionStorage.getItem(OUT_KEY); } catch (e) {}
    if (saved) { out.innerHTML = saved; toBottom(); }
    else printText('Консоль БД «' + DB + '». Введите help — список команд, Tab — автодополнение, ↑/↓ — история.', 'dbc-dim');
    resize();
    input.focus();
})();
</script>

<script>
// Бесшовное переключение таблиц / «Данные» / «Структура» / страниц: заменяем только нижний блок,
// страница не перезагружается, поэтому консоль, её вывод, режим записи и фокус остаются как были.
(function () {
    var sec = document.getElementById('dbc-section');
    if (!sec || !window.fetch || !window.history || !history.pushState) return;
    var token = 0;

    function load(url, push) {
        var my = ++token;
        sec.style.opacity = '.5';
        sec.style.transition = 'opacity .15s';
        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
            .then(function (r) { if (!r.ok) throw new Error('http'); return r.text(); })
            .then(function (t) {
                if (my !== token) return;                       // пришёл устаревший ответ
                var doc = new DOMParser().parseFromString(t, 'text/html');
                var fresh = doc.getElementById('dbc-section');
                if (!fresh) throw new Error('no section');      // например, сессия истекла
                sec.innerHTML = fresh.innerHTML;
                if (push) history.pushState({ dbc: 1 }, '', url);
            })
            .catch(function () { if (my === token) window.location.href = url; })   // запасной вариант: обычный переход
            .then(function () { if (my === token) sec.style.opacity = ''; });
    }

    sec.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest ? e.target.closest('a') : null;
        if (!a || !sec.contains(a)) return;
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) !== '?') return;           // только внутренние переключатели
        e.preventDefault();
        load(window.location.pathname + href, true);
    });

    window.addEventListener('popstate', function () {          // кнопки «назад/вперёд» браузера
        load(window.location.pathname + window.location.search, false);
    });
})();
</script>
<?php admin_foot();