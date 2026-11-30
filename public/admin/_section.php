<?php
require_once dirname(__DIR__, 2) . '/src/Auth.php';
if (!Auth::check() || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../index.php');
    exit;
}
function admin_section(string $title, string $message): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    ?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $safeTitle ?> — ИС Абитуриент</title><link rel="stylesheet" href="../assets/css/admin.css"></head><body><main class="admin-stage"><header class="admin-header"><a class="brand" href="index.php"><img src="../assets/img/logo.png" alt=""> <span>ИС Абитуриент</span></a><a class="admin-button" href="index.php">Назад</a></header><section class="admin-workspace" style="margin-top:26px"><h1><?= $safeTitle ?></h1><p><?= $safeMessage ?></p></section></main></body></html><?php
}
