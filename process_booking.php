<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDBConnection();
        
        // Получаем данные из формы
        $client_name = htmlspecialchars(trim($_POST['name'] ?? ''));
        $client_phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
        $client_email = !empty($_POST['email']) ? htmlspecialchars(trim($_POST['email'])) : null;
        $master_id = (int)($_POST['master_id'] ?? 0);
        $service_id = (int)($_POST['service_id'] ?? 0);
        $date = $_POST['date'] ?? '';
        $selected_time = $_POST['selected_time'] ?? '';
        $notes = !empty($_POST['notes']) ? htmlspecialchars(trim($_POST['notes'])) : null;
        
        // Валидация обязательных полей
        $errors = [];
        
        if (empty($client_name)) {
            $errors['name'] = 'Введите ваше имя';
        }
        
        if (empty($client_phone)) {
            $errors['phone'] = 'Введите номер телефона';
        } elseif (!preg_match('/^(\+7|8)[\s\-]?\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{2}[\s\-]?\d{2}$/', $client_phone)) {
            $errors['phone'] = 'Введите корректный номер телефона';
        }
        
        if (empty($master_id)) {
            $errors['master_id'] = 'Выберите мастера';
        }
        
        if (empty($service_id)) {
            $errors['service_id'] = 'Выберите услугу';
        }
        
        if (empty($date)) {
            $errors['date'] = 'Выберите дату';
        }
        
        if (empty($selected_time)) {
            $errors['selected_time'] = 'Выберите время';
        }
        
        if (!empty($errors)) {
            echo json_encode([
                'success' => false,
                'message' => 'Заполните все обязательные поля',
                'errors' => $errors,
                'field' => array_key_first($errors)
            ]);
            exit;
        }
        
        // Проверяем, что дата не в прошлом
        $booking_date = new DateTime($date);
        $today = new DateTime('today');
        
        if ($booking_date < $today) {
            throw new Exception("Нельзя записаться на прошедшую дату");
        }
        
        // Проверяем доступность времени
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM bookings 
            WHERE master_id = ? 
            AND booking_date = ? 
            AND TIME_FORMAT(booking_time, '%H:%i') = ?
            AND status IN ('pending', 'confirmed')
        ");
        $stmt->execute([$master_id, $date, $selected_time]);
        $existing = $stmt->fetch();
        
        if ($existing['count'] > 0) {
            throw new Exception("Это время уже занято. Пожалуйста, выберите другое время.");
        }
        
        // Получаем информацию об услуге
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$service_id]);
        $service = $stmt->fetch();
        
        if (!$service) {
            throw new Exception("Услуга не найдена");
        }
        
        // Рассчитываем время окончания
        $end_time = date('H:i:s', strtotime($selected_time) + ($service['duration'] * 60));
        
        // Генерируем код бронирования
        $booking_code = 'BK' . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        
        // Сохраняем запись в БД
        $stmt = $pdo->prepare("
            INSERT INTO bookings (
                booking_code,
                client_name, 
                client_phone, 
                client_email, 
                master_id, 
                service_id, 
                booking_date, 
                booking_time, 
                end_time,
                notes,
                status,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $success = $stmt->execute([
            $booking_code,
            $client_name,
            $client_phone,
            $client_email,
            $master_id,
            $service_id,
            $date,
            $selected_time . ':00',
            $end_time,
            $notes
        ]);
        
        if ($success) {
            $booking_id = $pdo->lastInsertId();
            
            echo json_encode([
                'success' => true,
                'message' => 'Запись успешно оформлена!',
                'booking' => [
                    'id' => $booking_id,
                    'code' => $booking_code,
                    'name' => $client_name,
                    'phone' => $client_phone,
                    'email' => $client_email,
                    'date' => $date,
                    'time' => $selected_time,
                    'service' => $service['name'],
                    'price' => $service['price'],
                    'notes' => $notes
                ]
            ]);
        } else {
            throw new Exception("Ошибка при сохранении записи");
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Некорректный метод запроса'
    ]);
}
?>