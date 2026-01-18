<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID не указан']);
    exit();
}

$pdo = getDBConnection();
$booking_id = $_GET['id'];

// Получаем данные записи
$stmt = $pdo->prepare("
    SELECT b.*, 
           u.name as master_name, 
           s.name as service_name,
           s.price,
           DATE_FORMAT(b.booking_date, '%d.%m.%Y') as date_formatted,
           DATE_FORMAT(b.booking_time, '%H:%i') as time_formatted,
           DATE_FORMAT(b.created_at, '%d.%m.%Y %H:%i') as created_at_formatted
    FROM bookings b
    LEFT JOIN users u ON b.master_id = u.id
    LEFT JOIN services s ON b.service_id = s.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Запись не найдена']);
    exit();
}

// Получаем историю статусов (если есть таблица booking_history)
$history = [];
try {
    $history_stmt = $pdo->prepare("
        SELECT status, created_at, changed_by 
        FROM booking_history 
        WHERE booking_id = ? 
        ORDER BY created_at DESC
    ");
    $history_stmt->execute([$booking_id]);
    $history = $history_stmt->fetchAll();
    
    foreach ($history as &$item) {
        $item['date_formatted'] = date('d.m.Y H:i', strtotime($item['created_at']));
        $item['status_text'] = getStatusText($item['status']);
    }
} catch (Exception $e) {
    // Таблица истории может не существовать
}

$booking['id_padded'] = str_pad($booking['id'], 6, '0', STR_PAD_LEFT);
$booking['price_formatted'] = number_format($booking['price'], 0, ',', ' ');

$statuses = [
    'pending' => 'Ожидает',
    'confirmed' => 'Подтверждена',
    'completed' => 'Выполнена',
    'cancelled' => 'Отменена'
];
$booking['status_text'] = $statuses[$booking['status']] ?? $booking['status'];

echo json_encode([
    'success' => true,
    'booking' => $booking,
    'history' => $history,
    'isAdmin' => isAdmin()
]);

function getStatusText($status) {
    $statuses = [
        'pending' => 'Ожидает',
        'confirmed' => 'Подтверждена',
        'completed' => 'Выполнена',
        'cancelled' => 'Отменена'
    ];
    return $statuses[$status] ?? $status;
}
?>