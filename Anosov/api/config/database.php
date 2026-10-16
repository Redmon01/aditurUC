<?php

$host = 'localhost';
$user = 'root';
$pass = 'password';
$db   = 'abiturient';

$mysqli = new mysqli($host, $user, $pass, $db);

if ($mysqli->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["error" => "Ошибка подключения к базе данных"]);
    exit();
}

$mysqli->set_charset("utf8mb4");

?>