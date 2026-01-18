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

$required_fields = ['id', 'client_name', 'client_phone', 'service_id', 'booking_date', 'booking_time', 'status'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || empty($_POST[$field])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Заполните все обязательные поля']);
        exit();
    }
}

$booking_id = intval($_POST['id']);
$client_name = trim($_POST['client_name']);
$client_phone = trim($_POST['client_phone']);
$service_id = intval($_POST['service_id']);
$master_id = isset($_POST['master_id']) ? intval($_POST['master_id']) : $_SESSION['user_id'];
$booking_date = $_POST['booking_date'];
$booking_time = $_POST['booking_time'];
$status = $_POST['status'];
$comments = isset($_POST['comments']) ? trim($_POST['comments']) : null;
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : null;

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

if (!$check_stmt->fetch()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Нет прав для редактирования этой записи']);
    exit();
}

// Проверяем существование услуги
$service_stmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
$service_stmt->execute([$service_id]);
$service = $service_stmt->fetch();

if (!$service) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Услуга не найдена']);
    exit();
}

// Проверяем существование мастера
$master_stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'master'");
$master_stmt->execute([$master_id]);
if (!$master_stmt->fetch() && $user_role === 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Мастер не найден']);
    exit();
}

// Обновляем запись
$sql = "UPDATE bookings SET 
        client_name = ?, 
        client_phone = ?, 
        service_id = ?, 
        master_id = ?, 
        booking_date = ?, 
        booking_time = ?, 
        status = ?, 
        comments = ?, 
        notes = ?,
        updated_at = NOW()
        WHERE id = ?";

$stmt = $pdo->prepare($sql);
$success = $stmt->execute([
    $client_name,
    $client_phone,
    $service_id,
    $master_id,
    $booking_date,
    $booking_time,
    $status,
    $comments,
    $notes,
    $booking_id
]);

if ($success) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Запись успешно обновлена']);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка при обновлении записи']);
}
?>