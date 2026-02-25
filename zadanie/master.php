<?php
require_once 'config/db.php';

// Проверка прав
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'master') {
    header('Location: login.php');
    exit;
}

$master_id = $_SESSION['user_id'];
$message = '';

// Защита от гонки: "Взять заявку"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['take_request'])) {
    $requestId = (int)$_POST['request_id'];
    
    // Начинаем транзакцию
    $conn->begin_transaction();
    
    try {
        // Блокируем строку и проверяем статус
        $sql = "SELECT status FROM requests WHERE id = ? FOR UPDATE";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $result = $stmt->get_result();
        $request = $result->fetch_assoc();
        
        // Если заявка еще new - забираем
        if ($request && $request['status'] === 'new') {
            $update = "UPDATE requests SET assignedTo = ?, status = 'assigned' WHERE id = ? AND status = 'new'";
            $stmt2 = $conn->prepare($update);
            $stmt2->bind_param("ii", $master_id, $requestId);
            $stmt2->execute();
            
            if ($stmt2->affected_rows > 0) {
                $conn->commit();
                $message = "Заявка успешно взята!";
            } else {
                throw new Exception("Не удалось взять заявку");
            }
        } else {
            throw new Exception("Заявка уже кем-то взята");
        }
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Ошибка: " . $e->getMessage();
    }
}

// Начать работу (assigned -> in_progress)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_work'])) {
    $requestId = (int)$_POST['request_id'];
    
    $sql = "UPDATE requests SET status = 'in_progress' WHERE id = ? AND assignedTo = ? AND status = 'assigned'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $requestId, $master_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        $message = "Работа начата!";
    }
}

// Завершить работу
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete'])) {
    $requestId = (int)$_POST['request_id'];
    
    $sql = "UPDATE requests SET status = 'done' WHERE id = ? AND assignedTo = ? AND status = 'in_progress'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $requestId, $master_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        $message = "Заявка завершена!";
    }
}

// Получаем свободные заявки (new)
$free_requests = $conn->query("SELECT * FROM requests WHERE status = 'new' ORDER BY createdAt DESC");

// Получаем мои заявки
$my_requests_sql = "SELECT * FROM requests WHERE assignedTo = ? AND status IN ('assigned', 'in_progress') ORDER BY 
        CASE status 
            WHEN 'assigned' THEN 1
            WHEN 'in_progress' THEN 2
        END, createdAt DESC";
$stmt = $conn->prepare($my_requests_sql);
$stmt->bind_param("i", $master_id);
$stmt->execute();
$my_requests = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Панель мастера</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <h1>Панель мастера</h1>
        <p>Здравствуйте, <?= htmlspecialchars($_SESSION['user_name']) ?></p>
        <a href="logout.php"><button class="logout">Выйти</button></a>
        
        <?php if ($message): ?>
            <div style="padding: 10px; margin: 10px 0; background: #e7f3e7; border: 1px solid #28a745;">
                <?= $message ?>
            </div>
        <?php endif; ?>
        
        <h2>Свободные заявки</h2>
        <?php if ($free_requests->num_rows == 0): ?>
            <p>Нет свободных заявок</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Клиент</th>
                    <th>Телефон</th>
                    <th>Адрес</th>
                    <th>Проблема</th>
                    <th>Дата</th>
                    <th>Действия</th>
                </tr>
                <?php while ($req = $free_requests->fetch_assoc()): ?>
                <tr>
                    <td><?= $req['id'] ?></td>
                    <td><?= htmlspecialchars($req['clientName']) ?></td>
                    <td><?= htmlspecialchars($req['phone']) ?></td>
                    <td><?= htmlspecialchars($req['address']) ?></td>
                    <td><?= htmlspecialchars($req['problemText']) ?></td>
                    <td><?= $req['createdAt'] ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                            <button type="submit" name="take_request" class="btn-small" style="background:#28a745;">Взять</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
        
        <h2>Мои заявки</h2>
        <?php if ($my_requests->num_rows == 0): ?>
            <p>У вас нет взятых заявок</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Клиент</th>
                    <th>Телефон</th>
                    <th>Адрес</th>
                    <th>Проблема</th>
                    <th>Статус</th>
                    <th>Дата</th>
                    <th>Действия</th>
                </tr>
                <?php while ($req = $my_requests->fetch_assoc()): ?>
                <tr>
                    <td><?= $req['id'] ?></td>
                    <td><?= htmlspecialchars($req['clientName']) ?></td>
                    <td><?= htmlspecialchars($req['phone']) ?></td>
                    <td><?= htmlspecialchars($req['address']) ?></td>
                    <td><?= htmlspecialchars($req['problemText']) ?></td>
                    <td>
                        <span class="status-<?= str_replace('_', '-', $req['status']) ?>">
                            <?= $req['status'] ?>
                        </span>
                    </td>
                    <td><?= $req['createdAt'] ?></td>
                    <td>
                        <?php if ($req['status'] == 'assigned'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <button type="submit" name="start_work" class="btn-small" style="background:#ffc107;">Начать работу</button>
                            </form>
                        <?php elseif ($req['status'] == 'in_progress'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <button type="submit" name="complete" class="btn-small" style="background:#28a745;">Завершить</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>