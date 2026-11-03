<?php
declare(strict_types=1);
session_start();

require_once dirname(__DIR__) . '/src/db.php';
require_once dirname(__DIR__) . '/src/Auth.php';
require_once dirname(__DIR__) . '/src/Logger.php';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$errors   = [];
$old      = [];
$success  = false;

// ===== Обработка формы регистрации =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_form'] ?? '') === 'register_form') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        $errors[] = 'Сессия устарела, обновите страницу';
    } else {
        $last_name   = trim((string)($_POST['last_name']  ?? ''));
        $first_name  = trim((string)($_POST['first_name'] ?? ''));
        $patronymic  = trim((string)($_POST['patronymic'] ?? ''));
        $email       = trim((string)($_POST['email']      ?? ''));
        $phone       = trim((string)($_POST['phone']      ?? ''));
        $login       = trim((string)($_POST['login']      ?? ''));
        $password    = (string)($_POST['password']         ?? '');
        $password2   = (string)($_POST['password_confirm'] ?? '');

        $old = compact('last_name', 'first_name', 'patronymic', 'email', 'phone', 'login');

        // Валидация
        if ($last_name  === '') $errors[] = 'Заполните фамилию';
        if ($first_name === '') $errors[] = 'Заполните имя';
        if ($login      === '') $errors[] = 'Заполните логин';
        if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $login)) {
            $errors[] = 'Логин: 3–50 символов, только латиница, цифры и _';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный e-mail';
        }
        if ($phone !== '' && !preg_match('/^[\+0-9\s\-\(\)]{6,20}$/', $phone)) {
            $errors[] = 'Некорректный номер телефона';
        }

        // Парольная политика по ТЗ: >=6, латиница, 1 цифра, 1 заглавная, 1 строчная
        if (strlen($password) < 6) {
            $errors[] = 'Пароль должен быть не короче 6 символов';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'В пароле должна быть хотя бы одна заглавная латинская буква';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'В пароле должна быть хотя бы одна строчная латинская буква';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'В пароле должна быть хотя бы одна цифра';
        }
        if ($password !== $password2) {
            $errors[] = 'Пароли не совпадают';
        }

        // Проверка уникальности логина и e-mail
        if (empty($errors)) {
            $exists = db_fetch_one(
                'SELECT id FROM users WHERE login = ? OR (? <> "" AND email = ?) LIMIT 1',
                [$login, $email, $email]
            );
            if ($exists) {
                $errors[] = 'Пользователь с таким логином или e-mail уже существует';
            }
        }

        // Создание записей
        if (empty($errors)) {
            try {
                db()->beginTransaction();

                $hash = Auth::hash($password);
                $userId = db_execute(
                    'INSERT INTO users (login, password_hash, role, full_name, email, phone)
                     VALUES (?, ?, "applicant", ?, ?, ?)',
                    [$login, $hash, trim("$last_name $first_name $patronymic"), $email ?: null, $phone ?: null]
                );

                $applicantId = db_execute(
                    'INSERT INTO applicants (last_name, first_name, patronymic, phone, email, user_id, birth_date)
                     VALUES (?, ?, ?, ?, ?, ?, "2000-01-01")',
                    [$last_name, $first_name, $patronymic ?: null, $phone ?: null, $email ?: null, (int)$userId]
                );

                Logger::write((int)$userId, 'register', 'users', (int)$userId);
                Logger::write((int)$userId, 'create',   'applicants', (int)$applicantId);

                db()->commit();

                // Автоматический вход
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int)$userId;
                $_SESSION['user_role'] = 'applicant';
                $_SESSION['user_login'] = $login;

                $success = true;
                header('Location: dashboard.php?role=applicant');
                exit;
            } catch (Throwable $ex) {
                db()->rollBack();
                $errors[] = 'Ошибка при регистрации: ' . $ex->getMessage();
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
<title>Регистрация абитуриента — ИС «Абитуриент»</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">

<style>
/* Подвал с контактами — под карточкой и не перехватывает клики */
.o13{z-index:1;pointer-events:none}

/* ===== Карточка регистрации поверх билета ===== */
.reg-card{
    position:absolute;left:22%;top:16%;width:56%;height:70%;z-index:5;
    background:rgba(253,246,227,.96);
    border:max(2px,.18cqw) solid #BC3531;border-radius:1cqw;
    padding:1.6cqw 2cqw;
    box-shadow:0 10px 30px rgba(0,0,0,.25);
    display:flex;flex-direction:column;gap:.8cqw;
    font-family:'Inter',sans-serif;
}
.reg-title{
    text-align:center;font-size:1.9cqw;font-weight:700;color:#BC3531;
    padding-bottom:.6cqw;border-bottom:max(1px,.1cqw) dashed #BC3531;
    margin-bottom:.4cqw;
}
.reg-grid{display:grid;grid-template-columns:1fr 1fr;gap:.7cqw 1.2cqw}
.reg-field{display:flex;flex-direction:column;gap:.2cqw}
.reg-field.full{grid-column:1 / -1}
.reg-field label{font-size:.95cqw;font-weight:600;color:#5a3a2a}
.reg-field input{
    padding:.5cqw .7cqw;font-size:1cqw;
    background:#fff;border:max(1px,.12cqw) solid #BC3531;border-radius:.4cqw;
    color:#000;font-family:inherit;
}
.reg-field input:focus{outline:2px solid rgba(246,46,45,.7);outline-offset:1px}
.reg-field small{font-size:.75cqw;color:#7a5a4a}

.reg-actions{margin-top:auto;display:flex;gap:1cqw;justify-content:center;align-items:center;flex-wrap:wrap}
.reg-btn{
    background:linear-gradient(86deg,#A9201F 32%,#F62E2D 86%);
    border:max(1px,.08cqw) solid #000;border-radius:.5cqw;
    box-shadow:inset 0 4px 4px rgba(0,0,0,.25);
    color:#fff;font-size:1.2cqw;font-weight:700;font-style:italic;
    padding:.7cqw 2cqw;cursor:pointer;text-decoration:none;
}
.reg-btn:hover{filter:brightness(1.08)}
.reg-link{color:#BC3531;font-weight:600;font-size:1cqw;text-decoration:underline}

.reg-errors{
    background:#fadbd8;border:2px solid #e74c3c;border-radius:.5cqw;
    padding:.6cqw 1cqw;color:#8b1a1a;font-size:.9cqw;
}
.reg-errors li{margin-left:1.2cqw}

/* ===== Адаптив ===== */
@media (max-aspect-ratio:1/1){
    .reg-card{left:6%;top:42%;width:88%;height:52%;padding:3cqw}
    .reg-title{font-size:5cqw}
    .reg-grid{grid-template-columns:1fr;gap:2cqw}
    .reg-field label{font-size:3cqw}
    .reg-field input{font-size:3.2cqw;padding:1.6cqw 2cqw}
    .reg-field small{font-size:2.4cqw}
    .reg-btn{font-size:3.6cqw;padding:2cqw 5cqw}
    .reg-link{font-size:3cqw}
}
</style>
</head>
<body>
<main class="stage">
    <div class="stage-inner">
        <!-- Фон и подвал. Шляпа, стрелка и волнистая линия на регистрации не нужны -->
        <div class="o o1"></div>
        <div class="o o13"></div>

        <!-- Карточка регистрации -->
        <form class="reg-card" method="post" action="" id="registerForm">
            <input type="hidden" name="_form" value="register_form">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

            <div class="reg-title">🎪 Регистрация абитуриента</div>

            <?php if (!empty($errors)): ?>
                <ul class="reg-errors">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="reg-grid">
                <div class="reg-field">
                    <label for="last_name">Фамилия *</label>
                    <input id="last_name" name="last_name" required
                           value="<?= e($old['last_name'] ?? '') ?>">
                </div>
                <div class="reg-field">
                    <label for="first_name">Имя *</label>
                    <input id="first_name" name="first_name" required
                           value="<?= e($old['first_name'] ?? '') ?>">
                </div>
                <div class="reg-field">
                    <label for="patronymic">Отчество</label>
                    <input id="patronymic" name="patronymic"
                           value="<?= e($old['patronymic'] ?? '') ?>">
                </div>
                <div class="reg-field">
                    <label for="phone">Телефон</label>
                    <input id="phone" name="phone" type="tel"
                           placeholder="+7 (___) ___-__-__"
                           value="<?= e($old['phone'] ?? '') ?>">
                </div>
                <div class="reg-field full">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email"
                           value="<?= e($old['email'] ?? '') ?>">
                </div>
                <div class="reg-field full">
                    <label for="login">Логин * <small>(3–50 символов, латиница, цифры, _)</small></label>
                    <input id="login" name="login" required autocomplete="username"
                           value="<?= e($old['login'] ?? '') ?>">
                </div>
                <div class="reg-field">
                    <label for="password">Пароль *</label>
                    <input id="password" name="password" type="password" required
                           autocomplete="new-password" minlength="6">
                    <small>≥ 6 симв., A-Z, a-z, 0-9</small>
                </div>
                <div class="reg-field">
                    <label for="password_confirm">Повторите пароль *</label>
                    <input id="password_confirm" name="password_confirm" type="password"
                           required autocomplete="new-password" minlength="6">
                </div>
            </div>

            <div class="reg-actions">
                <button type="submit" class="reg-btn">Зарегистрироваться</button>
                <a href="index.php" class="reg-link">Уже есть аккаунт? Войти</a>
            </div>
        </form>
    </div>
</main>

<script>
// Клиентская валидация пароля (дублируем серверную по ТЗ)
document.getElementById('registerForm').addEventListener('submit', function (e) {
    var p1 = document.getElementById('password').value;
    var p2 = document.getElementById('password_confirm').value;
    var errors = [];
    if (p1.length < 6)                  errors.push('Пароль короче 6 символов');
    if (!/[A-Z]/.test(p1))              errors.push('Нет заглавной латинской буквы');
    if (!/[a-z]/.test(p1))              errors.push('Нет строчной латинской буквы');
    if (!/[0-9]/.test(p1))              errors.push('Нет цифры');
    if (p1 !== p2)                      errors.push('Пароли не совпадают');
    if (errors.length) {
        e.preventDefault();
        alert('Ошибки в пароле:\n• ' + errors.join('\n• '));
    }
});
</script>
</body>
</html>