<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Неверный ID записи']);
    exit();
}

$pdo = getDBConnection();
$booking_id = intval($_GET['id']);

// Получаем данные записи
$sql = "SELECT * FROM bookings WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Запись не найдена']);
    exit();
}

// Проверяем права доступа
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

if ($user_role === 'master' && $booking['master_id'] != $user_id) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit();
}

echo json_encode(['success' => true, 'booking' => $booking]);