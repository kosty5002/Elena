<?php
// get_master_info.php
require_once 'config.php';

$pdo = getDBConnection();

if (isset($_GET['id'])) {
    $masterId = intval($_GET['id']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'master'");
    $stmt->execute([$masterId]);
    $master = $stmt->fetch();
    
    if ($master) {
        // Определяем путь к аватару
        $avatarUrl = 'avatar/1.jpg'; // Аватар по умолчанию
        
        // Если в БД есть путь к аватару
        if (!empty($master['avatar_path'])) {
            $avatarPath = $master['avatar_path'];
            
            // Проверяем, является ли путь URL
            if (filter_var($avatarPath, FILTER_VALIDATE_URL)) {
                // Если это полный URL
                $avatarUrl = $avatarPath;
            } else {
                // Если это имя файла или относительный путь
                $avatarFile = 'avatar/' . basename($avatarPath);
                
                // Проверяем существование файла
                if (file_exists($avatarFile)) {
                    $avatarUrl = $avatarFile;
                } else {
                    // Если файл не найден, используем аватар по умолчанию
                    $avatarUrl = 'avatar/1.jpg';
                }
            }
        }
        
        // Получаем количество клиентов
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE master_id = ? AND status = 'completed'");
        $stmt->execute([$masterId]);
        $completed = $stmt->fetch();
        
        // Получаем навыки
        $skills = explode(',', $master['skills'] ?? 'Классическое наращивание,2D-3D объем,Голливудский объем');
        
        echo json_encode([
            'success' => true,
            'avatar' => $avatarUrl,
            'name' => $master['name'],
            'description' => $master['description'],
            'experience_years' => $master['experience_years'],
            'clients_count' => $completed['count'],
            'rating' => number_format($master['rating'], 1),
            'skills' => array_map('trim', $skills)
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Мастер не найден']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID мастера не указан']);
}
?>