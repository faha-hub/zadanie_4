<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientName = trim($_POST['clientName']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $problemText = trim($_POST['problemText']);
    
    $errors = [];
    if (empty($clientName)) $errors[] = "Имя обязательно";
    if (empty($phone)) $errors[] = "Телефон обязателен";
    if (empty($address)) $errors[] = "Адрес обязателен";
    if (empty($problemText)) $errors[] = "Описание проблемы обязательно";
    
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO requests (clientName, phone, address, problemText, status) VALUES (?, ?, ?, ?, 'new')");
        $stmt->bind_param("ssss", $clientName, $phone, $address, $problemText);
        $stmt->execute();
        $success = "Заявка успешно создана!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Создать заявку</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <h1>Создание заявки в ремонтную службу</h1>
        
        <?php if (!empty($errors)): ?>
            <div style="color: red;">
                <?php foreach($errors as $error) echo "<p>$error</p>"; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div style="color: green;">
                <p><?= $success ?></p>
                <a href="create_request.php">Создать еще</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div>
                    <label>Имя клиента:</label>
                    <input type="text" name="clientName" required>
                </div>
                <div>
                    <label>Телефон:</label>
                    <input type="text" name="phone" required>
                </div>
                <div>
                    <label>Адрес:</label>
                    <textarea name="address" required></textarea>
                </div>
                <div>
                    <label>Описание проблемы:</label>
                    <textarea name="problemText" required></textarea>
                </div>
                <button type="submit">Отправить заявку</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>