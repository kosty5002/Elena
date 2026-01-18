<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit();
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

$id = $_POST['id'] ?? '';
$client_name = $_POST['client_name'] ?? '';
$client_phone = $_POST['client_phone'] ?? '';
$client_email = $_POST['client_email'] ?? '';
$service_id = $_POST['service_id'] ?? '';
$price = $_POST['price'] ?? '';
$booking_date = $_POST['booking_date'] ?? '';
$booking_time = $_POST['booking_time'] ?? '';
$status = $_POST['status'] ?? '';
$notes = $_POST['notes'] ?? '';

// Проверяем обязательные поля
if (empty($id) || empty($client_name) || empty($client_phone) || empty($service_id) || 
    empty($price) || empty($booking_date) || empty($booking_time) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Заполните все обязательные поля']);
    exit();
}

// Проверяем доступ
if ($user_role === 'master') {
    $check_stmt = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND master_id = ?");
    $check_stmt->execute([$id, $user_id]);
    if (!$check_stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Нет доступа к этой записи']);
        exit();
    }
}

// Определяем master_id
if (isAdmin() && isset($_POST['master_id'])) {
    $master_id = $_POST['master_id'];
} else {
    // Для мастера используем его собственный ID
    $stmt = $pdo->prepare("SELECT master_id FROM bookings WHERE id = ?");
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    $master_id = $booking['master_id'];
}

// Обновляем запись
$sql = "UPDATE bookings SET 
        client_name = ?,
        client_phone = ?,
        client_email = ?,
        " . (isAdmin() ? "master_id = ?," : "") . "
        service_id = ?,
        price = ?,
        booking_date = ?,
        booking_time = ?,
        status = ?,
        notes = ?,
        updated_at = NOW()
        WHERE id = ?";

$params = [
    $client_name,
    $client_phone,
    $client_email
];

if (isAdmin()) {
    $params[] = $master_id;
}

$params = array_merge($params, [
    $service_id,
    $price,
    $booking_date,
    $booking_time,
    $status,
    $notes,
    $id
]);

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Записываем в историю (если таблица существует)
    try {
        $history_sql = "INSERT INTO booking_history (booking_id, status, changed_by, created_at) 
                       VALUES (?, ?, ?, NOW())";
        $history_stmt = $pdo->prepare($history_sql);
        $history_stmt->execute([$id, $status, $_SESSION['user_name'] ?? 'Система']);
    } catch (Exception $e) {
        // Игнорируем ошибку истории
    }
    
    echo json_encode(['success' => true, 'message' => 'Запись обновлена']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>