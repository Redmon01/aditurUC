<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

// Подключаем базу данных
require_once __DIR__ . '/config/database.php';

// Получаем метод запроса
$method = $_SERVER['REQUEST_METHOD'];

// Проверяем только метод GET
if ($method === 'GET') {
    
    try {
        // SQL запрос с JOIN
        $sql = "SELECT n.id, n.title, n.content, n.created_at, u.login 
                FROM notes n 
                INNER JOIN users u ON n.id_user = u.id";
        
        $result = $mysqli->query($sql);
        
        if (!$result) {
            throw new Exception("Ошибка выполнения SQL запроса");
        }

        $response = [];
        while ($row = $result->fetch_assoc()) {
            // Форматирование даты: ДД.ММ.ГГГГ
            $dateObj = DateTime::createFromFormat('Y-m-d', $row['created_at']);
            $formatted_date = $dateObj ? $dateObj->format('d.m.Y') : '';

            // Конкатенация: "{title} - {login}"
            $title_user = $row['title'] . " - " . $row['login'];

            $response[] = [
                "id"             => (int)$row['id'],
                "title_user"     => $title_user,
                "content"        => $row['content'],
                "formatted_date" => $formatted_date
            ];
        }

        // Сохраняем результат в JSON-файл
        $json_data = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $file_path = __DIR__ . '/../notes.json'; // Сохраняем в корневую папку проекта
        
        if (file_put_contents($file_path, $json_data) === false) {
            throw new Exception("Ошибка записи в файл");
        }

        // Возвращаем 200 OK
        http_response_code(200);
        echo $json_data;

    } catch (Exception $e) {
        // Внутренняя ошибка сервера
        http_response_code(500);
        echo json_encode(["error" => "Ошибка подключения к базе данных"]);
    }

} else {
    // Если метод не GET
    http_response_code(400);
    echo json_encode(["error" => "Некорректный запрос"]);
}

// Закрываем соединение
$mysqli->close();

?>