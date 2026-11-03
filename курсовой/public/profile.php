<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/db.php';

if (!Auth::check()) {
    header('Location: index.php');
    exit;
}

$user = Auth::user();
$role = $user['role'];

$roleTitles = [
    'admin'     => 'Администратор',
    'applicant' => 'Абитуриент',
    'operator'  => 'Оператор',
    'secretary' => 'Секретарь',
];
$roleTitle = $roleTitles[$role] ?? 'Пользователь';

// ===== Обработка форм =====
$message = '';
$messageType = ''; // 'success' или 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['_action'] ?? '';
    
    try {
        if ($action === 'change_name') {
            $newName = trim($_POST['full_name'] ?? '');
            if ($newName === '') {
                throw new Exception('ФИО не может быть пустым');
            }
            db_execute(
                'UPDATE users SET full_name = ? WHERE id = ?',
                [$newName, $user['id']]
            );
            // Обновляем сессию
            $_SESSION['user_full_name'] = $newName;
            $message = 'Имя успешно изменено';
            $messageType = 'success';
        }
        
        elseif ($action === 'change_email') {
            $newEmail = trim($_POST['email'] ?? '');
            if ($newEmail !== '' && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Некорректный email');
            }
            // Проверка уникальности
            $exists = db_fetch_one(
                'SELECT id FROM users WHERE email = ? AND id != ?',
                [$newEmail ?: null, $user['id']]
            );
            if ($exists) {
                throw new Exception('Этот email уже занят');
            }
            db_execute(
                'UPDATE users SET email = ? WHERE id = ?',
                [$newEmail ?: null, $user['id']]
            );
            $message = 'Email успешно изменён';
            $messageType = 'success';
        }
        
        elseif ($action === 'change_password') {
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';
            
            if ($newPass === '' || $confirmPass === '') {
                throw new Exception('Заполните оба поля пароля');
            }
            if ($newPass !== $confirmPass) {
                throw new Exception('Пароли не совпадают');
            }
            // Валидация по ТЗ: >=6, латиница, 1 цифра, 1 заглавная, 1 строчная
            if (strlen($newPass) < 6) {
                throw new Exception('Пароль должен быть не короче 6 символов');
            }
            if (!preg_match('/[A-Z]/', $newPass)) {
                throw new Exception('В пароле должна быть хотя бы одна заглавная латинская буква');
            }
            if (!preg_match('/[a-z]/', $newPass)) {
                throw new Exception('В пароле должна быть хотя бы одна строчная латинская буква');
            }
            if (!preg_match('/[0-9]/', $newPass)) {
                throw new Exception('В пароле должна быть хотя бы одна цифра');
            }
            
            $hash = Auth::hash($newPass);
            db_execute(
                'UPDATE users SET password_hash = ?, password_changed_at = NOW() WHERE id = ?',
                [$hash, $user['id']]
            );
            $message = 'Пароль успешно изменён';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
    
    // Перечитываем пользователя из БД
    $user = Auth::user();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Личный кабинет — ИС «Абитуриент»</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/profile.css">
<style>
/* ===== Сообщение об успехе/ошибке ===== */
.profile-message {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1000;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    max-width: 90%;
    text-align: center;
}
.profile-message.success {
    background: #d4edda;
    color: #155724;
    border: 2px solid #28a745;
}
.profile-message.error {
    background: #f8d7da;
    color: #721c24;
    border: 2px solid #dc3545;
}
</style>
</head>
<body>

<?php if ($message !== ''): ?>
    <div class="profile-message <?= $messageType ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <script>
        // Автоскрытие через 4 секунды
        setTimeout(function() {
            var msg = document.querySelector('.profile-message');
            if (msg) {
                msg.style.transition = 'opacity 0.4s';
                msg.style.opacity = '0';
                setTimeout(function() { msg.remove(); }, 400);
            }
        }, 4000);
    </script>
<?php endif; ?>

<main class="stage">
    <div class="stage-inner">
        <!-- Шапка -->
        <div class="o profile-header">
            <div class="profile-header__left">
                <div class="profile-header__avatar">🎪</div>
                <div class="profile-header__title">ИС Абитуриент</div>
            </div>
            <div class="profile-header__right">
                <div class="profile-header__avatar">👤</div>
                <div>
                    <?= htmlspecialchars($user['full_name'] ?: $user['login']) ?><br>
                    <small><?= htmlspecialchars($roleTitle) ?></small>
                </div>
            </div>
        </div>

        <!-- Левая колонка -->
        <a href="dashboard.php" class="o profile-btn-back">Вернуться</a>
        <button type="button" class="o profile-btn-anim" onclick="alert('Анимации отключены (заглушка)')">Отключить анимации</button>

        <!-- Центральная колонка -->
        <div class="o profile-greeting">
            Здравствуйте, <?= htmlspecialchars(explode(' ', $user['full_name'] ?: $user['login'])[0]) ?>!
        </div>

        <!-- Форма смены имени -->
        <form method="post" action="">
            <input type="hidden" name="_action" value="change_name">
            <input type="text" class="o profile-field-name" name="full_name" placeholder="ФИО" value="<?= htmlspecialchars($user['full_name'] ?: '') ?>" required>
            <button type="submit" class="o profile-btn-name">Сменить имя</button>
        </form>

        <!-- Форма смены email -->
        <form method="post" action="">
            <input type="hidden" name="_action" value="change_email">
            <input type="email" class="o profile-field-email" name="email" placeholder="Email" value="<?= htmlspecialchars($user['email'] ?: '') ?>">
            <button type="submit" class="o profile-btn-email">Изменить почту</button>
        </form>

        <!-- Форма смены пароля -->
        <form method="post" action="">
            <input type="hidden" name="_action" value="change_password">
            <input type="password" class="o profile-field-pass1" name="new_password" placeholder="Новый пароль" required minlength="6">
            <button type="submit" class="o profile-btn-pass1">Изменить пароль</button>
            
            <input type="password" class="o profile-field-pass2" name="confirm_password" placeholder="Подтвердите пароль" required minlength="6">
            <button type="submit" class="o profile-btn-pass2">Подтвердить пароль</button>
        </form>

        <!-- Правая колонка -->
        <div class="o profile-photo-area">Фото</div>
        <button type="button" class="o profile-btn-photo" onclick="alert('Загрузка фото (заглушка)')">Сменить фото</button>
    </div>
</main>
</body>
</html>