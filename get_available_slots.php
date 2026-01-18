<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDBConnection();
        
        $master_id = (int)$_POST['master_id'];
        $date = $_POST['date'];
        
        if (!$master_id || !$date) {
            throw new Exception('Не указаны необходимые параметры');
        }
        
        // Проверяем, что дата не в прошлом
        $booking_date = new DateTime($date);
        $today = new DateTime('today');
        
        if ($booking_date < $today) {
            echo json_encode([
                'success' => false,
                'message' => 'Нельзя записаться на прошедшую дату'
            ]);
            exit;
        }
        
        // Получаем день недели (0=воскресенье, 1=понедельник и т.д.)
        $day_of_week = $booking_date->format('w'); // 0-6
        
        // Получаем рабочие часы мастера на этот день недели
        $stmt = $pdo->prepare("
            SELECT * FROM working_hours 
            WHERE master_id = ? 
            AND day_of_week = ? 
            AND is_working = TRUE
        ");
        $stmt->execute([$master_id, $day_of_week]);
        $working_hours = $stmt->fetch();
        
        if (!$working_hours) {
            echo json_encode([
                'success' => true,
                'slots' => [],
                'message' => 'Мастер не работает в этот день'
            ]);
            exit;
        }
        
        // Генерируем стандартные временные слоты (каждые 30 минут)
        $start_time = strtotime($working_hours['start_time']);
        $end_time = strtotime($working_hours['end_time']);
        
        // Если есть перерыв, исключаем это время
        $break_start = $working_hours['break_start'] ? strtotime($working_hours['break_start']) : null;
        $break_end = $working_hours['break_end'] ? strtotime($working_hours['break_end']) : null;
        
        // Получаем занятые слоты
        $stmt = $pdo->prepare("
            SELECT TIME_FORMAT(booking_time, '%H:%i') as booking_time 
            FROM bookings 
            WHERE master_id = ? 
            AND booking_date = ? 
            AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$master_id, $date]);
        $booked_slots = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Генерируем доступные слоты
        $available_slots = [];
        $current_time = $start_time;
        
        while ($current_time <= $end_time) {
            // Пропускаем перерыв
            if ($break_start && $break_end && 
                $current_time >= $break_start && 
                $current_time < $break_end) {
                $current_time += 1800; // +30 минут
                continue;
            }
            
            $time_formatted = date('H:i', $current_time);
            
            // Проверяем, не занято ли время
            if (!in_array($time_formatted, $booked_slots)) {
                $available_slots[] = [
                    'time' => $time_formatted
                ];
            }
            
            $current_time += 1800; // +30 минут
        }
        
        echo json_encode([
            'success' => true,
            'slots' => $available_slots,
            'count' => count($available_slots)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Ошибка: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Некорректный метод запроса'
    ]);
}
?>