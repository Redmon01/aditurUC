<?php
declare(strict_types=1);
session_start();

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$sent = $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['email']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Восстановление пароля — ИС «Абитуриент»</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
<style>
.forgot-card{
    position:absolute;left:30%;top:30%;width:40%;z-index:5;
    background:rgba(253,246,227,.96);
    border:max(2px,.18cqw) solid #BC3531;border-radius:1cqw;
    padding:2cqw;text-align:center;font-family:'Inter',sans-serif;
    box-shadow:0 10px 30px rgba(0,0,0,.25);
}
.forgot-title{font-size:1.8cqw;font-weight:700;color:#BC3531;margin-bottom:1cqw}
.forgot-card input{
    width:100%;padding:.7cqw;font-size:1.1cqw;
    border:max(1px,.12cqw) solid #BC3531;border-radius:.4cqw;margin-bottom:1cqw;
}
.forgot-card button{
    background:linear-gradient(86deg,#A9201F 32%,#F62E2D 86%);
    border:0;border-radius:.5cqw;color:#fff;font-weight:700;font-style:italic;
    font-size:1.1cqw;padding:.7cqw 2cqw;cursor:pointer;
}
.forgot-ok{color:#1e6b3a;font-weight:600;margin-bottom:1cqw}
.forgot-link{display:inline-block;margin-top:1cqw;color:#BC3531;font-weight:600}
@media (max-aspect-ratio:1/1){
    .forgot-card{left:6%;top:40%;width:88%;padding:5cqw}
    .forgot-title{font-size:5cqw}
    .forgot-card input,.forgot-card button{font-size:3.4cqw;padding:2cqw}
}
</style>
</head>
<body>
<main class="stage">
    <div class="stage-inner">
        <div class="o o1"></div>
        <div class="o o9"></div>
        <div class="o o10"></div>
        <div class="o o13"></div>

        <div class="forgot-card">
            <div class="forgot-title">🎩 Восстановление пароля</div>
            <?php if ($sent): ?>
                <div class="forgot-ok">✅ Если e-mail существует, письмо со ссылкой отправлено.</div>
            <?php else: ?>
                <form method="post" action="">
                    <input type="email" name="email" placeholder="Введите ваш e-mail" required>
                    <button type="submit">Отправить ссылку</button>
                </form>
            <?php endif; ?>
            <a href="index.php" class="forgot-link">← Вернуться ко входу</a>
        </div>
    </div>
</main>
</body>
</html>