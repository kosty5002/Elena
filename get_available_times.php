<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit();
}

$pdo = getDBConnection();

// Получаем параметры
$date = $_POST['date'] ?? '';
$master_id = intval($_POST['master_id'] ?? 0);
$duration = intval($_POST['duration'] ?? 60); // Длительность услуги в минутах

// Валидация
if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'Неверная дата']);
    exit();
}

if ($master_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверный ID мастера']);
    exit();
}

// Настройки рабочего времени
$work_hours = [
    'start' => '09:00',
    'end' => '21:00',
    'interval' => 15 // Интервал в минутах
];

// Получаем занятые времена на выбранную дату
$sql = "SELECT booking_time, duration FROM bookings 
        WHERE master_id = ? 
        AND booking_date = ? 
        AND status NOT IN ('cancelled')
        ORDER BY booking_time";

$stmt = $pdo->prepare($sql);
$stmt->execute([$master_id, $date]);
$bookings = $stmt->fetchAll();

// Создаем массив занятых временных интервалов
$busy_slots = [];
foreach ($bookings as $booking) {
    $start_time = $booking['booking_time'];
    $booking_duration = $booking['duration'] ?? 60;
    
    // Рассчитываем конечное время записи
    $start_timestamp = strtotime($date . ' ' . $start_time);
    $end_timestamp = $start_timestamp + ($booking_duration * 60);
    
    // Добавляем все слоты, занятые этой записью
    $current = $start_timestamp;
    while ($current < $end_timestamp) {
        $slot_time = date('H:i', $current);
        $busy_slots[$slot_time] = true;
        $current += ($work_hours['interval'] * 60);
    }
}

// Генерируем все возможные слоты в рабочее время
$start_timestamp = strtotime($date . ' ' . $work_hours['start']);
$end_timestamp = strtotime($date . ' ' . $work_hours['end']);

$available_times = [];
$current = $start_timestamp;

while ($current < $end_timestamp) {
    $slot_time = date('H:i', $current);
    
    // Проверяем, свободен ли этот слот и последующие слоты для длительности услуги
    $is_available = true;
    $check_timestamp = $current;
    
    // Проверяем все слоты, которые займет новая запись
    for ($i = 0; $i < $duration; $i += $work_hours['interval']) {
        $check_time = date('H:i', $check_timestamp);
        
        // Если слот занят или выходит за рабочие часы
        if (isset($busy_slots[$check_time]) || $check_timestamp >= $end_timestamp) {
            $is_available = false;
            break;
        }
        
        $check_timestamp += ($work_hours['interval'] * 60);
    }
    
    if ($is_available) {
        $available_times[] = $slot_time;
    }
    
    $current += ($work_hours['interval'] * 60);
}

// Фильтруем слоты, которые слишком близко к концу рабочего дня
$available_times = array_filter($available_times, function($time) use ($date, $work_hours, $duration) {
    $slot_timestamp = strtotime($date . ' ' . $time);
    $service_end_timestamp = $slot_timestamp + ($duration * 60);
    $work_end_timestamp = strtotime($date . ' ' . $work_hours['end']);
    
    return $service_end_timestamp <= $work_end_timestamp;
});

// Сортируем времена
sort($available_times);

echo json_encode([
    'success' => true,
    'available_times' => array_values($available_times),
    'work_hours' => $work_hours,
    'date' => $date
]);