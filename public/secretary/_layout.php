<?php
declare(strict_types=1);

// Общий каркас страниц секретаря: доступ, CSRF, flash, шапка/боковые колонки/подвал (макеты main_secretary и др.).
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Logger.php';
require_once dirname(__DIR__, 2) . '/src/Template.php';

if (!Auth::check()) {
    header('Location: ../index.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'secretary') {
    http_response_code(403);
    exit('Доступ разрешён только секретарю.');
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

const BASES        = ['Бюджет', 'Контракт'];
const ORDER_STATUS = ['draft' => 'Черновик', 'signed' => 'Подписан', 'published' => 'Опубликован', 'cancelled' => 'Отменён'];
const ENROLL_STATUS = ['recommended' => 'Рекомендован', 'enrolled' => 'Зачислен', 'not_enrolled' => 'Не зачислен', 'reserve' => 'Резерв'];
const APP_STATUS_LABELS = ['draft' => 'Черновик', 'submitted' => 'Подано', 'verified' => 'Проверено', 'rejected' => 'Отклонено', 'enrolled' => 'Зачислен', 'withdrawn' => 'Отозвано'];
const DOC_STATUS   = ['pending' => 'На проверке', 'verified' => 'Проверен', 'rejected' => 'Отклонён'];
const DOC_TYPES    = ['passport' => 'Паспорт', 'snils' => 'СНИЛС', 'attestat' => 'Аттестат', 'diploma' => 'Диплом', 'medical' => 'Медсправка', 'photo' => 'Фото', 'other' => 'Другое'];

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function csrf_check(): bool
{
    return hash_equals((string)$_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function badge(string $status, array $labels): string
{
    $tone = match ($status) {
        'verified', 'enrolled', 'recommended', 'signed', 'published' => 'ok',
        'rejected', 'withdrawn', 'not_enrolled', 'cancelled'         => 'off',
        default                                                      => 'warn',
    };
    return '<span class="admin-badge admin-badge--' . $tone . '">' . h($labels[$status] ?? $status) . '</span>';
}

function fio(array $r): string
{
    return trim(($r['last_name'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['patronymic'] ?? ''));
}

function score_fmt($v): string
{
    return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');
}

/** «Фамилия Имя» для шапки (как «Ф.И» на макете). */
function sec_short_name(array $user): string
{
    $parts = preg_split('/\s+/u', trim((string)($user['full_name'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($parts) >= 2) return $parts[0] . ' ' . $parts[1];
    return $parts[0] ?? (string)($user['login'] ?? 'Секретарь');
}

/** Кнопка «Вернуться» (левая колонка внутренних страниц). */
function sec_back(string $href = 'index.php'): string
{
    return '<a class="admin-button sec-btn sec-btn--primary" href="' . h($href) . '">Вернуться</a>';
}

function sec_pager(int $total, int $perPage, int $page, array $query = []): void
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return;
    echo '<nav class="admin-pager" aria-label="Страницы">';
    for ($i = 1; $i <= $pages; $i++) {
        echo '<a class="admin-pager__item' . ($i === $page ? ' is-current' : '') . '" href="' . h('?' . http_build_query($query + ['p' => $i])) . '">' . $i . '</a>';
    }
    echo '</nav>';
}

/**
 * Шапка страницы: заголовок-плашка, левая колонка ($left), открытие центральной панели.
 * Закрывается sec_foot($right).
 */
function sec_head(string $title, string $left = '', bool $showTitle = true): void
{
    $user = Auth::user() ?? [];
    ?><!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?> — ИС Абитуриент</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/secretary.css">
</head>
<body>
<main class="admin-stage sec-stage">
    <header class="admin-header">
        <a class="brand" href="index.php"><img src="../assets/img/logo.png" alt=""> <span>ИС Абитуриент</span></a>
        <div class="role-control">
            <span class="avatar" aria-hidden="true">●</span>
            <span><?= h(sec_short_name($user)) ?><small>Секретарь</small></span>
        </div>
    </header>

    <div class="sec-grid">
        <aside class="sec-side sec-side--left"><?= $left ?></aside>
        <section class="sec-panel" aria-label="<?= h($title) ?>">
            <?php if ($showTitle): ?><h1><?= h($title) ?></h1><?php endif; ?>
<?php
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="admin-flash admin-flash--' . ($f['type'] === 'ok' ? 'ok' : 'error') . '" role="status">' . h($f['msg']) . '</div>';
    }
}

function sec_foot(string $right = ''): void
{
    ?>
        </section>
        <aside class="sec-side sec-side--right"><?= $right ?></aside>
    </div>

    <footer class="admin-footer sec-footer">
        <div>Телефон горячей линии: 8-800-3-5-3-5-3-5</div>
        <div>Email для абитуриентов: pk@guti-circus.ru</div>
        <a href="../logout.php">Выйти из системы</a>
    </footer>
</main>
<script src="../assets/js/admin.js"></script>
</body>
</html>
<?php
}

/** Данные для документа «приказ» из заявок (по application_id) в порядке рейтинга. */
function order_applicants(int $directionId, string $basis, array $appIds): array
{
    if (!$appIds) return [];
    $in = implode(',', array_fill(0, count($appIds), '?'));
    $rows = db_fetch(
        "SELECT rl.rank_position, rl.total_score, ap.last_name, ap.first_name, ap.patronymic
         FROM rating_lists rl JOIN applicants ap ON ap.id = rl.applicant_id
         WHERE rl.direction_id = ? AND rl.education_basis = ? AND rl.application_id IN ($in)
         ORDER BY (rl.rank_position = 0), rl.rank_position, rl.id",
        array_merge([$directionId, $basis], array_map('intval', $appIds))
    );
    $out = [];
    foreach ($rows as $r) {
        $out[] = ['rank' => (int)$r['rank_position'], 'full_name' => fio($r), 'total_score' => score_fmt($r['total_score'])];
    }
    return $out;
}
