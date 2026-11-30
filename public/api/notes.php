<?php
declare(strict_types=1);

// GET /api/notes.php[?user_id=N] — список заметок (Прил. 2 КИМ БУ, задание 5)
require_once dirname(__DIR__, 2) . '/config/config.php';

function respond(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    respond(405, ['error' => 'Допустим только метод GET']);
}

// 400: неверный параметр
$userId = null;
if (isset($_GET['user_id'])) {
    if (!ctype_digit((string)$_GET['user_id']) || (int)$_GET['user_id'] < 1) {
        respond(400, ['error' => 'Параметр user_id должен быть положительным целым числом']);
    }
    $userId = (int)$_GET['user_id'];
}

try {
    // Только для тестов коллекции (проверка кода 500): заголовок X-Test-Error: 1
    if (API_TEST_MODE && ($_SERVER['HTTP_X_TEST_ERROR'] ?? '') === '1') {
        throw new RuntimeException('test error');
    }

    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET),
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $sql = 'SELECT n.id, n.title, n.content, n.created_at, u.login
            FROM notes n JOIN users u ON u.id = n.id_user'
         . ($userId !== null ? ' WHERE n.id_user = ?' : '')
         . ' ORDER BY n.id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($userId !== null ? [$userId] : []);

    $result = [];
    foreach ($stmt as $row) {
        $result[] = [
            'id'             => (int)$row['id'],
            'title_user'     => $row['title'] . ' - ' . $row['login'],
            'content'        => $row['content'],
            'formatted_date' => (new DateTime($row['created_at']))->format('d.m.Y'),
        ];
    }
    respond(200, $result);   // пустая таблица -> []
} catch (Throwable $e) {
    error_log('[API notes] ' . $e->getMessage());
    respond(500, ['error' => 'Ошибка подключения к базе данных']);
}
