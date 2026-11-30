<?php
declare(strict_types=1);

/**
 * Задание 2: импорт образовательных организаций из education_organizations.json
 * в таблицу education_organizations (аналог импорта «Заказчики.json» из КИМ).
 *
 * Запуск из корня проекта:  php db/import_education_organizations.php [путь_к_json]
 * Повторный запуск безопасен: записи обновляются по external_code, дубли не создаются.
 */
require_once dirname(__DIR__) . '/src/db.php';   // подключает config.php и функцию db()

$jsonPath = $argv[1] ?? __DIR__ . '/education_organizations.json';

try {
    if (!is_file($jsonPath)) {
        throw new RuntimeException("Файл не найден: {$jsonPath}");
    }
    // убираем возможный BOM, иначе json_decode вернёт синтаксическую ошибку
    $raw   = (string)file_get_contents($jsonPath);
    $items = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $raw), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($items)) {
        throw new RuntimeException('Ожидался JSON-массив организаций');
    }

    $pdo = db();

    // Справочник типов: «Школа» / «Колледж» … -> id
    $typeIds = $pdo->query('SELECT name, id FROM education_organization_types')->fetchAll(PDO::FETCH_KEY_PAIR);

    $upsert = $pdo->prepare(
        'INSERT INTO education_organizations (external_code, name, inn, address, phone, type_id)
         VALUES (:code, :name, :inn, :address, :phone, :type_id)
         ON DUPLICATE KEY UPDATE name = VALUES(name), inn = VALUES(inn), address = VALUES(address),
                                 phone = VALUES(phone), type_id = VALUES(type_id)'
    );

    $pdo->beginTransaction();
    $importedCount = 0;
    foreach ($items as $position => $row) {
        $typeName = trim((string)($row['type'] ?? ''));
        if (!isset($typeIds[$typeName])) {
            throw new RuntimeException('Запись №' . ($position + 1) . ": неизвестный тип «{$typeName}»");
        }
        $inn     = trim((string)($row['inn'] ?? ''));
        $address = trim((string)($row['addres'] ?? ''));   // в файле ключ «addres»
        $phone   = trim((string)($row['phone'] ?? ''));
        $upsert->execute([
            ':code'    => str_pad((string)$row['id'], 9, '0', STR_PAD_LEFT),   // id в файле — строка с ведущими нулями
            ':name'    => trim((string)$row['name']),
            ':inn'     => $inn !== '' ? $inn : null,                           // пустой ИНН -> NULL
            ':address' => $address !== '' ? $address : null,
            ':phone'   => $phone !== '' ? $phone : null,
            ':type_id' => $typeIds[$typeName],
        ]);
        $importedCount++;
    }
    $pdo->commit();
    echo "Импортировано организаций: {$importedCount}\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Ошибка импорта: ' . $e->getMessage() . "\n");
    exit(1);
}
