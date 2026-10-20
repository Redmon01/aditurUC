<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/Auth.php';
Auth::logout();
header('Location: index.php');
exit;
