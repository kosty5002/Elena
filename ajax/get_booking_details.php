<?php
require_once '../config.php';
require_once '../includes/auth_check.php';

if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Неверный ID записи']);
    exit();
}

$booking_id = intval($_GET['id']);
$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Проверяем права доступа
$sql = "SELECT b.*, u.name as master_name, s.name as service_name, s.price 
        FROM bookings b 
        LEFT JOIN users u ON b.master_id = u.id 
        LEFT JOIN services s ON b.service_id = s.id 
        WHERE b.id = ?";

if ($user_role === 'master') {
    $sql .= " AND b.master_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$booking_id, $user_id]);
} else {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$booking_id]);
}

$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Запись не найдена']);
    exit();
}

header('Content-Type: application/json');
echo json_encode(['success' => true, 'booking' => $booking]);
?>