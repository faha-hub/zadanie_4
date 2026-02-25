<?php
require_once 'config/db.php';

// Проверка прав
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'dispatcher') {
    header('Location: login.php');
    exit;
}

// Обработка отмены (только диспетчер может)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    $requestId = (int)$_POST['request_id'];
    
    $stmt = $conn->prepare("UPDATE requests SET status = 'canceled' WHERE id = ? AND status IN ('new', 'assigned', 'in_progress')");
    $stmt->bind_param("i", $requestId);
    $stmt->execute();
}

// Фильтр по статусу
$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT r.*, u.full_name as master_name FROM requests r LEFT JOIN users u ON r.assignedTo = u.id";
if ($statusFilter) {
    $sql .= " WHERE r.status = '" . $conn->real_escape_string($statusFilter) . "'";
}
$sql .= " ORDER BY r.createdAt DESC";
$result = $conn->query($sql);
$requests = [];
while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Панель диспетчера</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <h1>Панель диспетчера</h1>
        <a href="logout.php"><button class="logout">Выйти</button></a>
        
        <h2>Фильтр по статусу</h2>
        <form method="GET">
            <select name="status" onchange="this.form.submit()">
                <option value="">Все</option>
                <option value="new" <?= $statusFilter == 'new' ? 'selected' : '' ?>>Новые</option>
                <option value="assigned" <?= $statusFilter == 'assigned' ? 'selected' : '' ?>>Взятые</option>
                <option value="in_progress" <?= $statusFilter == 'in_progress' ? 'selected' : '' ?>>В работе</option>
                <option value="done" <?= $statusFilter == 'done' ? 'selected' : '' ?>>Выполненные</option>
                <option value="canceled" <?= $statusFilter == 'canceled' ? 'selected' : '' ?>>Отмененные</option>
            </select>
        </form>
        
        <h2>Список заявок</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Клиент</th>
                <th>Телефон</th>
                <th>Адрес</th>
                <th>Проблема</th>
                <th>Статус</th>
                <th>Мастер</th>
                <th>Дата</th>
                <th>Действия</th>
            </tr>
            <?php foreach ($requests as $req): ?>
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
                <td><?= htmlspecialchars($req['master_name'] ?? '—') ?></td>
                <td><?= $req['createdAt'] ?></td>
                <td>
                    <?php if ($req['status'] != 'canceled' && $req['status'] != 'done'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                            <button type="submit" name="cancel" class="btn-small" style="background:#dc3545;">Отменить</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>