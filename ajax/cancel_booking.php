<?php
require_once '../config.php';
require_once '../includes/auth_check.php';

if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit();
}

if (!isset($_POST['booking_id']) || !is_numeric($_POST['booking_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Неверный ID записи']);
    exit();
}

$booking_id = intval($_POST['booking_id']);
$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Проверяем права доступа
$check_sql = "SELECT * FROM bookings WHERE id = ?";
if ($user_role === 'master') {
    $check_sql .= " AND master_id = ?";
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$booking_id, $user_id]);
} else {
    $check_stmt = $pdo->prepare($check_sql);
    $check_stmt->execute([$booking_id]);
}

$booking = $check_stmt->fetch();

if (!$booking) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Запись не найдена']);
    exit();
}

if ($booking['status'] === 'cancelled' || $booking['status'] === 'completed') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Невозможно отменить запись с текущим статусом']);
    exit();
}

// Отменяем запись
$stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
$success = $stmt->execute([$booking_id]);

if ($success) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Запись успешно отменена']);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка при отмене записи']);
}
?>