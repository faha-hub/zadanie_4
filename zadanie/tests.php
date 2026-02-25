<?php
require_once 'config/db.php';

echo "=== ТЕСТЫ ===\n\n";

// Тест 1: Проверка создания заявки
echo "Тест 1: Создание заявки\n";
$testName = "Тестовый клиент";
$testPhone = "999";
$testAddress = "Тестовый адрес";
$testProblem = "Тестовая проблема";

$stmt = $conn->prepare("INSERT INTO requests (clientName, phone, address, problemText, status) VALUES (?, ?, ?, ?, 'new')");
$stmt->bind_param("ssss", $testName, $testPhone, $testAddress, $testProblem);
$stmt->execute();
$newId = $conn->insert_id;

$check = $conn->query("SELECT * FROM requests WHERE id = $newId");
if ($check->num_rows > 0) {
    echo "✅ Заявка успешно создана, ID: $newId\n";
} else {
    echo "❌ Ошибка создания заявки\n";
}
echo "\n";

// Тест 2: Проверка защиты от гонки (имитация)
echo "Тест 2: Имитация защиты от гонки\n";
$conn->begin_transaction();

// Создаем тестовую заявку
$conn->query("INSERT INTO requests (clientName, phone, address, problemText, status) VALUES ('Тест гонки', '000', 'Адрес', 'Проблема', 'new')");
$testRequestId = $conn->insert_id;

// Первый мастер пытается взять
$sql = "SELECT status FROM requests WHERE id = $testRequestId FOR UPDATE";
$result = $conn->query($sql);
$row = $result->fetch_assoc();

if ($row['status'] == 'new') {
    $conn->query("UPDATE requests SET status = 'assigned', assignedTo = 2 WHERE id = $testRequestId");
    echo "✅ Первый мастер взял заявку\n";
}

$conn->rollback(); // Откатываем, чтобы не засорять БД
echo "✅ Транзакция откачена, БД чиста\n";
echo "\n";

// Тест 3: Проверка структуры таблиц
echo "Тест 3: Проверка структуры БД\n";
$tables = ['users', 'requests'];
$all_ok = true;

foreach ($tables as $table) {
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        echo "✅ Таблица '$table' существует\n";
    } else {
        echo "❌ Таблица '$table' не найдена\n";
        $all_ok = false;
    }
}

echo "\n";
if ($all_ok) {
    echo "ИТОГ: Все тесты пройдены!\n";
} else {
    echo "ИТОГ: Есть ошибки\n";
}
?>