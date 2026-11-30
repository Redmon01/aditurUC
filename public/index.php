<?php
declare(strict_types=1);
session_start();

require_once dirname(__DIR__) . '/src/Auth.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$roles = [
    'applicant' => ['title' => 'Абитуриент',               'hint' => 'подача заявления',   'icon' => '🎓'],
    'operator'  => ['title' => 'Оператор',                 'hint' => 'приёмная комиссия',  'icon' => '🖊'],
    'secretary' => ['title' => 'Ответственный секретарь',  'hint' => 'конкурсные списки',  'icon' => '📋'],
    'admin'     => ['title' => 'Администратор',            'hint' => 'управление системой','icon' => '⚙'],
];
$selectedRole = (string)($_POST['role'] ?? '');
if (!isset($roles[$selectedRole])) $selectedRole = '';

// Уведомление пользователю: тип (error/warning/success), заголовок, пиктограмма и полезный текст (требование ТЗ)
$notice       = null;
$loginSuccess = false;
$captcha_required = true;   // ТЗ: интерактивная капча на странице авторизации всегда

function make_notice(string $type, string $text): array
{
    $meta = [
        'error'   => ['title' => 'Ошибка',         'icon' => '⛔'],
        'warning' => ['title' => 'Предупреждение', 'icon' => '⚠️'],
        'success' => ['title' => 'Информация',     'icon' => '✅'],
    ][$type];
    return ['type' => $type, 'title' => $meta['title'], 'icon' => $meta['icon'], 'text' => $text];
}

// ===== Обработка формы «login_form» =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'login_form') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $notice = make_notice('error', 'Сессия устарела. Обновите страницу (F5) и повторите вход.');
    } else {
        $password = (string)($_POST['password'] ?? '');
        $login    = trim((string)($_POST['login'] ?? ''));

        // Роль обязательна: без выбора роли войти нельзя
        $problem = '';
        if ($selectedRole === '') $problem = 'Выберите роль: нажмите на шляпу справа от формы.';
        if ($problem === '' && $login === '')    $problem = 'Заполните поле «Логин».';
        if ($problem === '' && $password === '') $problem = 'Заполните поле «Пароль».';

        if ($problem !== '') {
            $notice = make_notice('warning', $problem);
        } else {
            $acc = db_fetch_one(
                'SELECT * FROM users WHERE login = ? AND is_deleted = 0 AND is_active = 1 LIMIT 1',
                [$login]
            );
            if ($acc && Auth::isBlocked($acc)) {
                // Учётная запись уже заблокирована (в том числе только что неверным пазлом)
                unset($_SESSION['captcha_passed']);
                $notice = make_notice('error', Auth::MSG_BLOCKED);
            } elseif (empty($_SESSION['captcha_passed'])) {
                $notice = make_notice('warning', 'Сначала соберите картинку из фрагментов, затем нажмите «Войти».');
            } else {
                unset($_SESSION['captcha_passed']);       // одна капча — одна попытка входа
                $result = Auth::attempt($login, $password, $selectedRole);
                if ($result['ok']) {
                    $loginSuccess = true;
                    $notice = make_notice('success', Auth::MSG_SUCCESS);
                } else {
                    $notice = make_notice('error', $result['error']);
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Авторизация — ИС «Абитуриент»</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<link rel="stylesheet" href="assets/css/captcha.css">

<style>
.o10{cursor:pointer;transition:transform .25s ease,filter .2s ease}
.o10:hover{transform:translateY(-2px) scale(1.03);filter:drop-shadow(0 4px 6px rgba(188,53,49,.4))}

.role-dropdown{
    position:absolute;left:76%;top:34%;z-index:100;width:20cqw;
    background:#F1DAB4;border:max(1px,.15cqw) solid #BC3531;border-radius:.6cqw;
    box-shadow:0 6px 20px rgba(0,0,0,.25);padding:.6cqw;font-family:'Inter',sans-serif;
    opacity:0;visibility:hidden;transform:translateY(-.5cqw) scale(.97);transform-origin:top right;
    transition:opacity .22s ease,transform .22s ease,visibility .22s;
}
.role-dropdown.open{opacity:1;visibility:visible;transform:translateY(0) scale(1)}
.role-dropdown__title{
    text-align:center;font-size:1.1cqw;font-weight:700;color:#BC3531;
    padding-bottom:.4cqw;margin-bottom:.4cqw;border-bottom:max(1px,.1cqw) dashed #BC3531;
}
.role-dropdown__item{
    display:block;padding:.5cqw .7cqw;font-size:1cqw;font-weight:500;color:#5a3a2a;
    text-decoration:none;border-radius:.4cqw;margin:.2cqw 0;
    transition:background .18s,color .18s,transform .18s;
}
.o12{white-space:nowrap!important}
.role-dropdown__item{width:100%;border:0;background:none;text-align:left;font-family:inherit;cursor:pointer}
.role-dropdown__item.is-selected{background:rgba(188,53,49,.18);box-shadow:inset 0 0 0 max(1px,.1cqw) #BC3531}
.role-dropdown__item:hover{
    background:linear-gradient(86deg,#A9201F 32%,#F62E2D 86%);color:#fff;
    transform:translateX(2px);
}
.role-dropdown__item small{display:block;font-size:.75em;opacity:.75;font-weight:400}

.msg-box{
    position:fixed;top:12px;left:50%;transform:translateX(-50%);z-index:1100;
    display:flex;gap:12px;align-items:flex-start;
    background:#F1DAB4;border:2px solid #BC3531;border-radius:8px;
    color:#BC3531;font-family:'Inter',sans-serif;font-size:14px;font-weight:600;
    padding:10px 20px;box-shadow:0 6px 18px rgba(0,0,0,.25);max-width:90%;text-align:left;
}
.msg-box__icon{font-size:26px;line-height:1}
.msg-box__title{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;opacity:.8;margin-bottom:2px}
.msg-box--warning{border-color:#C98A00;color:#7a5200}
.msg-box--success{border-color:#2E7D32;color:#1B5E20}

@media (max-aspect-ratio:1/1){
    .role-dropdown{left:55%;top:46%;width:40cqw;padding:1.2cqw}
    .role-dropdown__title{font-size:3.6cqw}
    .role-dropdown__item{font-size:3cqw;padding:1.2cqw 1.6cqw}
    .role-dropdown__item small{font-size:.7em}
}
</style>
</head>
<body>

<?php if ($notice !== null): ?>
    <div class="msg-box msg-box--<?= e($notice['type']) ?>" role="alert">
        <span class="msg-box__icon" aria-hidden="true"><?= $notice['icon'] ?></span>
        <div>
            <div class="msg-box__title"><?= e($notice['title']) ?></div>
            <div><?= e($notice['text']) ?></div>
        </div>
    </div>
<?php endif; ?>
<?php if ($loginSuccess): ?>
<script>setTimeout(function () { window.location.href = 'dashboard.php'; }, 1500);</script>
<?php endif; ?>

<main class="stage">
    <div class="stage-inner">
        <div class="o o1"></div>
        <div class="o o4">Логин</div>
        <div class="o o5">Пароль</div>
        <a class="o o7" href="register.php">Вы ещё не зарегистрированы?</a>
        <a class="o o8" href="forgot.php">Я забыл пароль</a>
        <div class="o o9"></div>

        <button class="o o10" type="button" id="roleToggle" aria-label="Выбор роли"></button>

        <div class="o o11"></div>
        <a class="o o12" href="#" id="roleLink"><?= $selectedRole !== '' ? 'Роль: ' . e($roles[$selectedRole]['title']) . '' : 'Выберите роль' ?></a>
        <div class="o o13"></div>

        <div class="role-dropdown" id="roleDropdown" aria-hidden="true">
            <div class="role-dropdown__title">Выберите роль</div>
<?php foreach ($roles as $key => $r): ?>
            <button type="button" class="role-dropdown__item<?= $key === $selectedRole ? ' is-selected' : '' ?>"
                    data-role="<?= e($key) ?>" data-title="<?= e($r['title']) ?>">
                <?= $r['icon'] ?> <?= e($r['title']) ?><small><?= e($r['hint']) ?></small>
            </button>
<?php endforeach; ?>
        </div>

        <form class="frm" method="post" action="" id="loginForm">
            <input type="hidden" name="_form" value="login_form">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="role" id="roleInput" value="<?= e($selectedRole) ?>">
            <input class="o o2" type="password" name="password" id="password"
                   aria-label="Пароль" required
                   autocomplete="current-password" placeholder="Введите значение">
            <input class="o o3" type="text" name="login" id="login"
                   aria-label="Логин" required
                   autocomplete="username" placeholder="Введите значение"
                   value="<?= e((string)($_POST['login'] ?? '')) ?>">
            <button class="o o6" type="submit">Войти</button>
        </form>
    </div>
</main>

<div class="captcha-overlay" id="captchaOverlay" hidden>
    <div class="captcha-modal" role="dialog" aria-modal="true" aria-labelledby="captchaTitle">
        <div class="captcha-title" id="captchaTitle">🎪 Соберите картинку</div>
        <div class="captcha-hint">Нажмите на два фрагмента, чтобы поменять их местами</div>
        <div class="captcha-grid" id="captchaGrid"></div>
        <div class="captcha-status" id="captchaStatus"></div>
        <div class="captcha-buttons">
            <button type="button" class="captcha-btn" id="captchaConfirm" disabled>Подтвердить</button>
            <button type="button" class="captcha-btn captcha-btn--secondary" id="captchaRefresh">Обновить</button>
            <button type="button" class="captcha-btn captcha-btn--secondary" id="captchaCancel">Отмена</button>
        </div>
    </div>
</div>

<input type="hidden" id="captchaRequired" value="<?= $captcha_required ? '1' : '0' ?>">

<script src="assets/js/captcha.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var toggle   = document.getElementById('roleToggle');
    var link     = document.getElementById('roleLink');
    var dropdown = document.getElementById('roleDropdown');

    if (!toggle || !dropdown) {
        console.warn('Шляпа: не найдены roleToggle/roleDropdown');
        return;
    }

    var roleInput = document.getElementById('roleInput');
    var form = document.getElementById('loginForm');

    function showToast(text) {
        var old = document.querySelector('.msg-box');
        if (old) old.remove();
        var m = document.createElement('div');
        m.className = 'msg-box';
        m.textContent = text;
        document.body.appendChild(m);
        setTimeout(function () { m.style.transition = 'opacity .4s'; m.style.opacity = '0'; setTimeout(function () { m.remove(); }, 400); }, 4000);
    }

    // Выбор роли
    dropdown.querySelectorAll('[data-role]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            roleInput.value = btn.getAttribute('data-role');
            dropdown.querySelectorAll('[data-role]').forEach(function (b) { b.classList.toggle('is-selected', b === btn); });
            if (link) link.textContent = 'Роль: ' + btn.getAttribute('data-title');
            setOpen(false);
        });
    });

    // Без роли форма не отправляется (в т.ч. не открывается капча)
    document.addEventListener('submit', function (e) {
        if (e.target === form && !roleInput.value) {
            e.preventDefault();
            e.stopImmediatePropagation();
            setOpen(true);
            showToast('Сначала выберите роль');
        }
    }, true);

    function setOpen(open) {
        dropdown.classList.toggle('open', open);
        dropdown.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        setOpen(!dropdown.classList.contains('open'));
    });

    if (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            setOpen(!dropdown.classList.contains('open'));
        });
    }

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target)) setOpen(false);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setOpen(false);
    });

    var msg = document.querySelector('.msg-box');
    if (msg) {
        setTimeout(function () {
            msg.style.transition = 'opacity .4s';
            msg.style.opacity = '0';
            setTimeout(function () { msg.remove(); }, 400);
        }, 5000);
    }
});
</script>
</body>
</html>