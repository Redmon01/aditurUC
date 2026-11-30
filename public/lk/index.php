<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/Auth.php';
if (!Auth::check()) { header('Location: ../index.php'); exit; }
$role = (string)($_SESSION['user_role'] ?? '');
if ($role !== 'applicant') { http_response_code(403); exit('Доступ только для абитуриентов'); }
$page = (string)($_GET['page'] ?? 'profile');
$pages = ['profile'=>'Профиль','application'=>'Заявление','documents'=>'Документы','results'=>'Результаты','consent'=>'Согласие','status'=>'Статус'];
if (!isset($pages[$page])) { http_response_code(404); $page = 'profile'; }
$user = Auth::user() ?? [];
function lk_e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Личный кабинет — Абитуриент</title><link rel="stylesheet" href="../assets/css/lk.css"></head><body>
<header class="site-header"><a href="index.php">ИС «Абитуриент»</a><span><?= lk_e((string)($user['full_name'] ?? $_SESSION['user_login'] ?? '')) ?></span><a href="../logout.php">Выйти</a></header>
<div class="layout"><nav class="nav"><?php foreach ($pages as $key=>$label): ?><a class="<?= $key === $page ? 'active' : '' ?>" href="?page=<?= lk_e($key) ?>"><?= lk_e($label) ?></a><?php endforeach; ?></nav><main class="panel"><h1><?= lk_e($pages[$page]) ?></h1><?php require __DIR__ . '/pages/' . $page . '.php'; ?></main></div>
<footer class="footer">Приёмная комиссия · Личный кабинет абитуриента</footer><script src="../assets/js/api.js"></script><script src="../assets/js/lk.js"></script></body></html>
