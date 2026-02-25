<?php
$servername = "MySQL-8.0";
$username = "root";
$password = "";
$dbname = "repair_db";

// подключение к MySQL
$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// создание БД если нет
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
$conn->query($sql);

// подключение к созданной БД
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Таблица users
$sql = "DESCRIBE users";
if ($conn->query($sql) !== false) {
    // таблица уже создана
} else {
    $sql = "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('dispatcher', 'master') NOT NULL,
        full_name VARCHAR(100) NOT NULL
    )";
    $conn->query($sql);
}

// Таблица requests
$sql = "DESCRIBE requests";
if ($conn->query($sql) !== false) {
    // таблица уже создана
} else {
    $sql = "CREATE TABLE requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clientName VARCHAR(255) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        address TEXT NOT NULL,
        problemText TEXT NOT NULL,
        status ENUM('new', 'assigned', 'in_progress', 'done', 'canceled') DEFAULT 'new',
        assignedTo INT DEFAULT NULL,
        createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
        updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (assignedTo) REFERENCES users(id) ON DELETE SET NULL
    )";
    $conn->query($sql);
}

// Проверка и добавление пользователей
$sql = "SELECT id FROM users WHERE id = 1";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "INSERT INTO users (username, password, role, full_name) VALUES 
        ('disp', '1', 'dispatcher', 'Иванов Иван (Диспетчер)'),
        ('master1', '1', 'master', 'Петров Петр (Мастер)'),
        ('master2', '1', 'master', 'Сидоров Сидор (Мастер)')";
    $conn->query($sql);
}

// Проверка и добавление тестовых заявок
$sql = "SELECT id FROM requests WHERE id = 1";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "INSERT INTO requests (clientName, phone, address, problemText, status) VALUES 
        ('Клиент А', '111', 'Ул. Ленина 1', 'Не включается', 'new'),
        ('Клиент Б', '222', 'Ул. Ленина 2', 'Течет вода', 'new')";
    $conn->query($sql);
}

// Стартуем сессию
session_start();
?>