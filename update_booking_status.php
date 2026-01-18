<?php
    session_start();
    require_once 'config.php';
    require_once 'includes/auth_check.php';
    
    if (!isMaster()) {
        die(json_encode(['success' => false, 'message' => 'Доступ запрещен']));
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        die(json_encode(['success' => false, 'message' => 'Неверный метод запроса']));
    }
    
    $booking_id = $_POST['booking_id'] ?? null;
    $status = $_POST['status'] ?? null;
    
    if (!$booking_id || !$status) {
        die(json_encode(['success' => false, 'message' => 'Неверные параметры']));
    }
    
    $allowed_statuses = ['pending', 'confirmed', 'completed', 'cancelled'];
    if (!in_array($status, $allowed_statuses)) {
        die(json_encode(['success' => false, 'message' => 'Неверный статус']));
    }
    
    $pdo = getDBConnection();
    $user_id = $_SESSION['user_id'];
    
    try {
        // Проверяем, принадлежит ли запись мастеру
        $stmt = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND master_id = ?");
        $stmt->execute([$booking_id, $user_id]);
        
        if (!$stmt->fetch()) {
            die(json_encode(['success' => false, 'message' => 'Запись не найдена или нет доступа']));
        }
        
        // Обновляем статус
        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->execute([$status, $booking_id]);
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log("Update status error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
    }
    ?>