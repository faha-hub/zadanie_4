<?php
require_once 'config/db.php';

// Если уже залогинен - редирект
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'dispatcher') {
        header('Location: dispatcher.php');
    } else {
        header('Location: master.php');
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Используем MySQLi как в твоем DB.php
    $sql = "SELECT * FROM users WHERE username = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        
        if ($user['role'] === 'dispatcher') {
            header('Location: dispatcher.php');
        } else {
            header('Location: master.php');
        }
        exit;
    } else {
        $error = "Неверный логин или пароль";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Вход в систему</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container" style="max-width: 400px;">
        <h1>Ремонтная служба</h1>
        <h2>Вход в систему</h2>
        
        <?php if ($error): ?>
            <div style="color: red; margin-bottom: 15px;"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div>
                <label>Логин:</label>
                <input type="text" name="username" required>
                <small>disp / master1 / master2</small>
            </div>
            <div>
                <label>Пароль:</label>
                <input type="password" name="password" required>
                <small>для всех 1</small>
            </div>
            <button type="submit">Войти</button>
        </form>
        
        <p style="margin-top: 20px;">
            <a href="create_request.php">Создать заявку (без входа)</a>
        </p>
    </div>
</body>
</html>