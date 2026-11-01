<?php
declare(strict_types=1);

// Общий каркас страниц оператора: доступ, CSRF, flash, шапка/меню/подвал (макет main_operator).
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Logger.php';

if (!Auth::check()) {
    header('Location: ../index.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'operator') {
    http_response_code(403);
    exit('Доступ разрешён только оператору.');
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

const APP_STATUS     = ['draft' => 'Черновик', 'submitted' => 'Подано', 'verified' => 'Проверено', 'rejected' => 'Отклонено', 'enrolled' => 'Зачислен', 'withdrawn' => 'Отозвано'];
const DOC_STATUS     = ['pending' => 'На проверке', 'verified' => 'Проверен', 'rejected' => 'Отклонён'];
const DOC_TYPES      = ['passport' => 'Паспорт', 'snils' => 'СНИЛС', 'attestat' => 'Аттестат', 'diploma' => 'Диплом', 'medical' => 'Медсправка', 'photo' => 'Фото', 'other' => 'Другое'];
const CONSENT_STATUS = ['pending' => 'Ожидает', 'submitted' => 'Подано', 'withdrawn' => 'Отозвано'];
const ENROLL_STATUS  = ['recommended' => 'Рекомендован', 'enrolled' => 'Зачислен', 'not_enrolled' => 'Не зачислен', 'reserve' => 'Резерв'];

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

/** Бейдж статуса: тон по значению. */
function badge(string $status, array $labels): string
{
    $tone = match ($status) {
        'verified', 'enrolled', 'recommended' => 'ok',
        'rejected', 'withdrawn', 'not_enrolled'               => 'off',
        default                                                => 'warn',
    };
    return '<span class="admin-badge admin-badge--' . $tone . '">' . h($labels[$status] ?? $status) . '</span>';
}

/** Постраничная навигация. $query — текущие GET-параметры без p. */
function op_pager(int $total, int $perPage, int $page, array $query = []): void
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) return;
    echo '<nav class="admin-pager" aria-label="Страницы">';
    for ($i = 1; $i <= $pages; $i++) {
        $url = '?' . http_build_query($query + ['p' => $i]);
        echo '<a class="admin-pager__item' . ($i === $page ? ' is-current' : '') . '" href="' . h($url) . '">' . $i . '</a>';
    }
    echo '</nav>';
}

/** «Фамилия Имя» для шапки (как «Ф.И» на макете). */
function op_short_name(array $user): string
{
    $parts = preg_split('/\s+/u', trim((string)($user['full_name'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($parts) >= 2) return $parts[0] . ' ' . $parts[1];
    return $parts[0] ?? (string)($user['login'] ?? 'Оператор');
}

/**
 * Шапка страницы. $active: 'cabinet' | 'applications' | 'lists'.
 * $wide = false — главная страница с узкой центральной панелью (как на макете).
 */
function op_head(string $title, string $active, bool $wide = true): void
{
    $user = Auth::user() ?? [];
    $menu = [
        'cabinet'      => ['index.php', 'Личный кабинет'],
        'applications' => ['applications.php', 'Заявления'],
        'lists'        => ['lists.php', 'Списки'],
    ];
    ?><!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?> — ИС Абитуриент</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/operator.css">
</head>
<body>
<main class="admin-stage op-stage">
    <header class="admin-header">
        <a class="brand" href="index.php"><img src="../assets/img/logo.png" alt=""> <span>ИС Абитуриент</span></a>
        <div class="role-control">
            <span class="avatar" aria-hidden="true">●</span>
            <span><?= h(op_short_name($user)) ?><small>Оператор</small></span>
        </div>
    </header>

    <nav class="op-menu" aria-label="Меню оператора">
        <?php foreach ($menu as $key => [$href, $label]): ?>
            <a class="admin-button<?= $key === $active ? ' admin-button--active' : '' ?>" href="<?= h($href) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="op-panel<?= $wide ? ' op-panel--wide' : '' ?>" aria-label="<?= h($title) ?>">
        <h1><?= h($title) ?></h1>
<?php
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="admin-flash admin-flash--' . ($f['type'] === 'ok' ? 'ok' : 'error') . '" role="status">' . h($f['msg']) . '</div>';
    }
}

function op_foot(): void
{
    ?>
    </section>

    <footer class="admin-footer op-footer">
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
