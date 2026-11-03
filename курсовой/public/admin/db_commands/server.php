<?php
declare(strict_types=1);

/*
 * Плагин консоли администратора: характеристики сервера.
 *
 * Команды:
 *   server  — сводка: ОС, PHP, CPU, ОЗУ, диск, БД       (алиасы: sysinfo, sys)
 *   mem     — оперативная память и своп                   (алиас: ram)
 *   cpu     — процессор и загрузка                        
 *   disk    — диски: всего / занято / свободно            (алиас: df)
 *   php     — версия PHP, лимиты и расширения
 *
 * Работает на Linux (/proc) и Windows (XAMPP: wmic / PowerShell).
 * Если shell_exec отключён в php.ini, часть данных на Windows будет недоступна — это будет написано в выводе.
 */

const SRV_NA = 'недоступно';

function srv_is_windows(): bool { return PHP_OS_FAMILY === 'Windows'; }

/** Выполнить системную команду (если разрешено), вернуть вывод или null. */
function srv_exec(string $cmd): ?string
{
    static $cache = [];
    if (array_key_exists($cmd, $cache)) return $cache[$cmd];
    $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    if (!function_exists('shell_exec') || in_array('shell_exec', $disabled, true)) return $cache[$cmd] = null;
    $out = @shell_exec($cmd . (srv_is_windows() ? ' 2>NUL' : ' 2>/dev/null'));
    return $cache[$cmd] = ($out === null || trim($out) === '') ? null : trim($out);
}

function srv_powershell(string $script): ?string
{
    return srv_exec('powershell -NoProfile -NonInteractive -Command "' . $script . '"');
}

/** Разбор вывода wmic /Value → [ключ => значение]. */
function srv_wmic(string $args): array
{
    $out = srv_exec('wmic ' . $args . ' /Value');
    $res = [];
    foreach (preg_split('/\R/', (string)$out) as $line) {
        if (strpos($line, '=') !== false) {
            [$k, $v] = explode('=', $line, 2);
            $res[trim($k)] = trim($v);
        }
    }
    return $res;
}

function srv_fmt(?float $bytes): string
{
    if ($bytes === null) return SRV_NA;
    $u = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($u) - 1) { $bytes /= 1024; $i++; }
    return number_format($bytes, $i === 0 ? 0 : 1, ',', ' ') . ' ' . $u[$i];
}

function srv_bar(float $pct): string
{
    $pct = max(0, min(100, $pct));
    $n = (int)round($pct / 10);
    return sprintf('%5.1f%%  [%s%s]', $pct, str_repeat('█', $n), str_repeat('░', 10 - $n));
}

function srv_duration(?int $sec): string
{
    if ($sec === null) return SRV_NA;
    $d = intdiv($sec, 86400); $h = intdiv($sec % 86400, 3600); $m = intdiv($sec % 3600, 60);
    return ($d ? "$d д " : '') . "$h ч $m мин";
}

/** Память в байтах: total, free, used, swap_total, swap_free или null. */
function srv_memory(): ?array
{
    if (!srv_is_windows()) {
        $raw = @file_get_contents('/proc/meminfo');
        if ($raw === false) return null;
        $m = [];
        foreach (explode("\n", $raw) as $l) {
            if (preg_match('/^(\w+):\s+(\d+)\s*kB/', $l, $x)) $m[$x[1]] = (float)$x[2] * 1024;
        }
        if (!isset($m['MemTotal'])) return null;
        $free = $m['MemAvailable'] ?? (($m['MemFree'] ?? 0) + ($m['Buffers'] ?? 0) + ($m['Cached'] ?? 0));
        return [
            'total' => $m['MemTotal'], 'free' => $free, 'used' => $m['MemTotal'] - $free,
            'swap_total' => $m['SwapTotal'] ?? 0.0, 'swap_free' => $m['SwapFree'] ?? 0.0,
        ];
    }

    // Windows: значения приходят в КБ
    $w = srv_wmic('OS get FreePhysicalMemory,TotalVisibleMemorySize,FreeVirtualMemory,TotalVirtualMemorySize');
    if (!isset($w['TotalVisibleMemorySize'])) {
        $s = srv_powershell('$o=Get-CimInstance Win32_OperatingSystem; ($o.TotalVisibleMemorySize,$o.FreePhysicalMemory,$o.TotalVirtualMemorySize,$o.FreeVirtualMemory) -join \';\'');
        if ($s === null) return null;
        $p = explode(';', $s);
        if (count($p) < 4) return null;
        $w = ['TotalVisibleMemorySize' => $p[0], 'FreePhysicalMemory' => $p[1], 'TotalVirtualMemorySize' => $p[2], 'FreeVirtualMemory' => $p[3]];
    }
    $total = (float)$w['TotalVisibleMemorySize'] * 1024;
    $free  = (float)($w['FreePhysicalMemory'] ?? 0) * 1024;
    $vt    = (float)($w['TotalVirtualMemorySize'] ?? 0) * 1024;
    $vf    = (float)($w['FreeVirtualMemory'] ?? 0) * 1024;
    return [
        'total' => $total, 'free' => $free, 'used' => $total - $free,
        'swap_total' => max(0.0, $vt - $total), 'swap_free' => max(0.0, $vf - $free),
    ];
}

function srv_cores(): ?int
{
    if (srv_is_windows()) {
        $n = (int)getenv('NUMBER_OF_PROCESSORS');
        return $n > 0 ? $n : null;
    }
    $raw = @file_get_contents('/proc/cpuinfo');
    if ($raw !== false && ($n = preg_match_all('/^processor\s*:/m', $raw)) > 0) return $n;
    $n = (int)srv_exec('nproc');
    return $n > 0 ? $n : null;
}

function srv_cpu_model(): string
{
    if (srv_is_windows()) {
        $w = srv_wmic('cpu get Name');
        return $w['Name'] ?? (srv_powershell('(Get-CimInstance Win32_Processor | Select-Object -First 1).Name') ?? SRV_NA);
    }
    $raw = @file_get_contents('/proc/cpuinfo');
    if ($raw !== false && preg_match('/^model name\s*:\s*(.+)$/m', $raw, $m)) return trim($m[1]);
    return SRV_NA;
}

/** Загрузка CPU в процентах (0–100) или null. */
function srv_cpu_load_pct(): ?float
{
    if (srv_is_windows()) {
        $w = srv_wmic('cpu get LoadPercentage');
        if (isset($w['LoadPercentage']) && $w['LoadPercentage'] !== '') return (float)$w['LoadPercentage'];
        $s = srv_powershell('(Get-CimInstance Win32_Processor | Measure-Object -Property LoadPercentage -Average).Average');
        return $s !== null ? (float)$s : null;
    }
    $l = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
    $c = srv_cores();
    return ($l && $c) ? min(100.0, $l[0] / $c * 100) : null;
}

function srv_uptime(): ?int
{
    if (srv_is_windows()) {
        $s = srv_powershell('[int]((Get-Date) - (Get-CimInstance Win32_OperatingSystem).LastBootUpTime).TotalSeconds');
        return $s !== null ? (int)$s : null;
    }
    $raw = @file_get_contents('/proc/uptime');
    return $raw !== false ? (int)floatval($raw) : null;
}

/** Диски: [[точка, всего, свободно], …]. */
function srv_disks(): array
{
    $list = [];
    if (srv_is_windows()) {
        foreach (range('A', 'Z') as $L) {
            $p = $L . ':\\';
            if (@is_dir($p)) {
                $t = @disk_total_space($p); $f = @disk_free_space($p);
                if ($t) $list[] = [$L . ':', (float)$t, (float)$f];
            }
        }
    } else {
        $real = ['ext2', 'ext3', 'ext4', 'xfs', 'btrfs', 'zfs', 'f2fs', 'ntfs', 'ntfs3', 'fuseblk', 'vfat', 'exfat', 'overlay'];
        $seen = [];
        foreach ((array)@file('/proc/mounts', FILE_IGNORE_NEW_LINES) as $l) {
            $p = preg_split('/\s+/', $l);
            if (count($p) < 3 || !in_array($p[2], $real, true)) continue;
            if (isset($seen[$p[0]])) continue;
            $mp = str_replace('\040', ' ', $p[1]);
            $t = @disk_total_space($mp); $f = @disk_free_space($mp);
            if ($t) { $seen[$p[0]] = true; $list[] = [$mp, (float)$t, (float)$f]; }
        }
    }
    if (!$list) {
        $root = srv_is_windows() ? (substr(__DIR__, 0, 2) . '\\') : '/';
        $t = @disk_total_space($root); $f = @disk_free_space($root);
        if ($t) $list[] = [$root, (float)$t, (float)$f];
    }
    return array_slice($list, 0, 12);
}

/* ---------- Таблицы ---------- */

function srv_t_mem(): array
{
    $m = srv_memory();
    if (!$m) return dbc_msg('Не удалось получить данные об ОЗУ (на Windows нужен доступ к wmic/PowerShell через shell_exec).', false);
    $rows = [[
        'Показатель' => 'ОЗУ', 'Всего' => srv_fmt($m['total']), 'Занято' => srv_fmt($m['used']), 'Свободно' => srv_fmt($m['free']),
        'Загрузка' => srv_bar($m['total'] > 0 ? $m['used'] / $m['total'] * 100 : 0),
    ]];
    if ($m['swap_total'] > 0) {
        $su = $m['swap_total'] - $m['swap_free'];
        $rows[] = [
            'Показатель' => 'Своп / файл подкачки', 'Всего' => srv_fmt($m['swap_total']), 'Занято' => srv_fmt($su), 'Свободно' => srv_fmt($m['swap_free']),
            'Загрузка' => srv_bar($su / $m['swap_total'] * 100),
        ];
    }
    return dbc_table(['Показатель', 'Всего', 'Занято', 'Свободно', 'Загрузка'], $rows, 'Оперативная память');
}

function srv_t_disk(): array
{
    $rows = [];
    foreach (srv_disks() as [$mp, $t, $f]) {
        $rows[] = ['Диск' => $mp, 'Всего' => srv_fmt($t), 'Занято' => srv_fmt($t - $f), 'Свободно' => srv_fmt($f), 'Загрузка' => srv_bar(($t - $f) / $t * 100)];
    }
    return dbc_table(['Диск', 'Всего', 'Занято', 'Свободно', 'Загрузка'], $rows, 'Диски');
}

function srv_t_cpu(): array
{
    $load = srv_cpu_load_pct();
    $rows = [
        ['Параметр' => 'Процессор', 'Значение' => srv_cpu_model()],
        ['Параметр' => 'Логических ядер', 'Значение' => srv_cores() ?? SRV_NA],
        ['Параметр' => 'Загрузка сейчас', 'Значение' => $load !== null ? srv_bar($load) : SRV_NA],
    ];
    if (!srv_is_windows() && function_exists('sys_getloadavg') && ($l = sys_getloadavg())) {
        $rows[] = ['Параметр' => 'Load average (1/5/15 мин)', 'Значение' => implode(' / ', array_map(static fn($v) => number_format($v, 2), $l))];
    }
    return dbc_table(['Параметр', 'Значение'], $rows, 'Процессор');
}

function srv_t_php(): array
{
    $ini = static fn(string $k) => (string)ini_get($k) ?: '—';
    $rows = [
        ['Параметр' => 'Версия PHP', 'Значение' => PHP_VERSION . ' (' . PHP_SAPI . ', ' . (PHP_INT_SIZE * 8) . ' бит)'],
        ['Параметр' => 'memory_limit', 'Значение' => $ini('memory_limit')],
        ['Параметр' => 'Память скрипта (сейчас / пик)', 'Значение' => srv_fmt((float)memory_get_usage(true)) . ' / ' . srv_fmt((float)memory_get_peak_usage(true))],
        ['Параметр' => 'max_execution_time', 'Значение' => $ini('max_execution_time') . ' с'],
        ['Параметр' => 'upload_max_filesize / post_max_size', 'Значение' => $ini('upload_max_filesize') . ' / ' . $ini('post_max_size')],
        ['Параметр' => 'Часовой пояс PHP', 'Значение' => date_default_timezone_get()],
        ['Параметр' => 'OPcache', 'Значение' => (function_exists('opcache_get_status') && @opcache_get_status(false)) ? 'включён' : 'выключен'],
        ['Параметр' => 'Расширения', 'Значение' => implode(', ', array_slice(array_map('strtolower', get_loaded_extensions()), 0, 60))],
    ];
    return dbc_table(['Параметр', 'Значение'], $rows, 'PHP');
}

function srv_t_summary(): array
{
    $m    = srv_memory();
    $load = srv_cpu_load_pct();
    $d    = srv_disks();
    $disk = $d ? $d[0] : null;
    $ver = null; $dbSize = null; $threads = null; $dbUp = null;
    try {
        $ver    = dbc_query('SELECT VERSION() AS v', 1)[0]['v'] ?? null;
        $dbSize = dbc_query('SELECT COALESCE(SUM(DATA_LENGTH+INDEX_LENGTH),0) AS s FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()', 1)[0]['s'] ?? null;
        $threads = dbc_query("SHOW GLOBAL STATUS LIKE 'Threads_connected'", 1)[0]['Value'] ?? null;
        $dbUp    = dbc_query("SHOW GLOBAL STATUS LIKE 'Uptime'", 1)[0]['Value'] ?? null;
    } catch (Throwable $e) { /* БД недоступна — пропускаем */ }

    $rows = [
        ['Раздел' => 'Система',     'Параметр' => 'ОС',            'Значение' => php_uname('s') . ' ' . php_uname('r') . ' (' . php_uname('m') . ')'],
        ['Раздел' => 'Система',     'Параметр' => 'Имя хоста',     'Значение' => php_uname('n')],
        ['Раздел' => 'Система',     'Параметр' => 'Время сервера', 'Значение' => date('d.m.Y H:i:s') . ' (' . date_default_timezone_get() . ')'],
        ['Раздел' => 'Система',     'Параметр' => 'Аптайм',        'Значение' => srv_duration(srv_uptime())],
        ['Раздел' => 'Процессор',   'Параметр' => 'Модель',        'Значение' => srv_cpu_model()],
        ['Раздел' => 'Процессор',   'Параметр' => 'Ядер',          'Значение' => srv_cores() ?? SRV_NA],
        ['Раздел' => 'Процессор',   'Параметр' => 'Загрузка',      'Значение' => $load !== null ? srv_bar($load) : SRV_NA],
        ['Раздел' => 'ОЗУ',         'Параметр' => 'Всего',         'Значение' => $m ? srv_fmt($m['total']) : SRV_NA],
        ['Раздел' => 'ОЗУ',         'Параметр' => 'Занято',        'Значение' => $m ? srv_fmt($m['used']) . '  ' . srv_bar($m['used'] / $m['total'] * 100) : SRV_NA],
        ['Раздел' => 'ОЗУ',         'Параметр' => 'Свободно',      'Значение' => $m ? srv_fmt($m['free']) : SRV_NA],
        ['Раздел' => 'Диск',        'Параметр' => $disk ? $disk[0] : 'Диск', 'Значение' => $disk
            ? srv_fmt($disk[1] - $disk[2]) . ' из ' . srv_fmt($disk[1]) . ', свободно ' . srv_fmt($disk[2]) : SRV_NA],
        ['Раздел' => 'Веб-сервер',  'Параметр' => 'ПО',            'Значение' => (string)($_SERVER['SERVER_SOFTWARE'] ?? SRV_NA)],
        ['Раздел' => 'Веб-сервер',  'Параметр' => 'PHP',           'Значение' => PHP_VERSION . ' (' . PHP_SAPI . ')'],
        ['Раздел' => 'Веб-сервер',  'Параметр' => 'Память PHP',    'Значение' => 'лимит ' . (ini_get('memory_limit') ?: '—') . ', пик скрипта ' . srv_fmt((float)memory_get_peak_usage(true))],
        ['Раздел' => 'База данных', 'Параметр' => 'Версия',        'Значение' => $ver ?? SRV_NA],
        ['Раздел' => 'База данных', 'Параметр' => 'Размер базы',   'Значение' => $dbSize !== null ? srv_fmt((float)$dbSize) : SRV_NA],
        ['Раздел' => 'База данных', 'Параметр' => 'Соединений',    'Значение' => $threads ?? SRV_NA],
        ['Раздел' => 'База данных', 'Параметр' => 'Аптайм СУБД',   'Значение' => $dbUp !== null ? srv_duration((int)$dbUp) : SRV_NA],
    ];
    return dbc_table(['Раздел', 'Параметр', 'Значение'], $rows, 'Сервер');
}

dbc_register('server', 'Характеристики сервера: ОС, CPU, ОЗУ, диск, PHP, БД', 'server', function (): array {
    return srv_t_summary();
}, ['aliases' => ['sysinfo', 'sys']]);

dbc_register('mem', 'Оперативная память: всего, занято, свободно, своп', 'mem', function (): array {
    return srv_t_mem();
}, ['aliases' => ['ram', 'free']]);

dbc_register('cpu', 'Процессор: модель, ядра, загрузка', 'cpu', function (): array {
    return srv_t_cpu();
});

dbc_register('disk', 'Диски: всего, занято, свободно', 'disk', function (): array {
    return srv_t_disk();
}, ['aliases' => ['df']]);

dbc_register('php', 'Версия PHP, лимиты, расширения', 'php', function (): array {
    return srv_t_php();
});
