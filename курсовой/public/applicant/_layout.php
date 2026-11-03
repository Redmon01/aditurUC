<?php
declare(strict_types=1);

// Общий каркас страниц абитуриента: доступ, CSRF, flash, шапка/подвал.
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Logger.php';

if (!Auth::check()) {
    header('Location: ../index.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'applicant') {
    http_response_code(403);
    exit('Доступ разрешён только абитуриентам.');
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

const AB_MAX_DIRECTIONS = 5;
const AB_MAX_FILE_SIZE  = 5 * 1024 * 1024;

$user = Auth::user() ?? [];
$applicant = db_fetch_one(
    'SELECT * FROM applicants WHERE user_id = ? AND is_deleted = 0 LIMIT 1',
    [(int)($user['id'] ?? 0)]
);
$application = $applicant ? db_fetch_one(
    'SELECT * FROM applications WHERE applicant_id = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 1',
    [(int)$applicant['id']]
) : null;

function ab_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function ab_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . ab_h($_SESSION['csrf']) . '">'; }
function ab_csrf_ok(): bool { return hash_equals((string)$_SESSION['csrf'], (string)($_POST['csrf'] ?? '')); }
function ab_flash(string $type, string $msg): void { $_SESSION['ab_flash'] = ['type' => $type, 'msg' => $msg]; }
function ab_redirect(string $to): never { header('Location: ' . $to); exit; }

const AB_DOC_TYPES = [
    'passport' => 'Паспорт',
    'snils'    => 'СНИЛС',
    'attestat' => 'Аттестат',
    'diploma'  => 'Диплом',
    'medical'  => 'Медицинская справка',
    'photo'    => 'Фотография',
    'other'    => 'Другое',
];
const AB_DOC_STATUS = ['pending' => 'на проверке', 'verified' => 'принят', 'rejected' => 'отклонён'];
const AB_APP_STATUS = [
    'draft' => 'Черновик', 'submitted' => 'Подано', 'verified' => 'Проверено',
    'rejected' => 'Отклонено', 'enrolled' => 'Зачислен', 'withdrawn' => 'Отозвано',
];

/** Абитуриент без анкеты в БД (не должно случаться после регистрации). */
function ab_need_applicant(): void
{
    global $applicant;
    if ($applicant) return;
    ab_head('Анкета не найдена');
    echo '<div class="ab-panel ab-panel--main"><div class="ab-panel__body ab-empty">Анкета абитуриента не найдена.<br>Обратитесь в приёмную комиссию.</div></div>';
    ab_foot();
    exit;
}

/** Начало страницы: <head>, сцена, шапка, flash. */
function ab_head(string $title, string $bodyClass = ''): void
{
    global $user;
    $full = (string)($user['full_name'] ?? '') !== '' ? $user['full_name'] : ($user['login'] ?? '');
    $flash = $_SESSION['ab_flash'] ?? null;
    unset($_SESSION['ab_flash']);
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= ab_h($title) ?> — ИС «Абитуриент»</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/profile.css">
<link rel="stylesheet" href="../assets/css/applicant.css">
<script>
    try { if (localStorage.getItem('animOff') === '1') document.documentElement.classList.add('ab-no-anim'); } catch (e) {}
</script>
</head>
<body class="<?= ab_h($bodyClass) ?>">
<?php if ($flash): ?>
    <div class="ab-flash <?= ab_h($flash['type']) ?>" id="abFlash"><?= ab_h($flash['msg']) ?></div>
    <script>setTimeout(function(){var m=document.getElementById('abFlash');if(m){m.style.opacity='0';setTimeout(function(){m.remove()},400)}},4000);</script>
<?php endif; ?>
<main class="stage">
    <div class="stage-inner">
        <div class="o ab-header">
            <a class="ab-header__left" href="index.php">
                <span class="profile-header__avatar">🎪</span>
                <span class="ab-header__title">ИС Абитуриент</span>
            </a>
            <div class="ab-header__right">
                <div class="profile-header__right">
                    <div class="profile-header__avatar">👤</div>
                    <div><?= ab_h($full) ?><br><small>Абитуриент</small></div>
                </div>
                <a class="ab-logout" href="../logout.php" title="Выйти из системы">Выйти</a>
            </div>
        </div>
<?php
}

/** Конец страницы: подвал с контактами. */
function ab_foot(): void
{
    ?>
        <div class="o ab-footer">
            Телефон горячей линии: 8-800-3-5-3-5-3-5<br>
            Email для абитуриентов: pk@guti-circus.ru
        </div>
    </div>
</main>
</body>
</html>
<?php
}

/** Кнопка «Вернуться». */
function ab_back(string $href = 'index.php'): string
{
    return '<a href="' . ab_h($href) . '" class="o ab-btn ab-btn--red ab-back">Вернуться</a>';
}

/** Рейтинг абитуриента: «место N из M» по направлению. */
function ab_rank(int $directionId, int $applicantId): ?array
{
    $row = db_fetch_one(
        'SELECT rank_position, total_score FROM rating_lists WHERE direction_id = ? AND applicant_id = ? LIMIT 1',
        [$directionId, $applicantId]
    );
    if (!$row) return null;
    $m = db_fetch_one('SELECT COUNT(*) AS c FROM rating_lists WHERE direction_id = ? AND rank_position > 0', [$directionId]);
    return ['rank' => (int)$row['rank_position'], 'score' => (float)$row['total_score'], 'total' => (int)($m['c'] ?? 0)];
}
