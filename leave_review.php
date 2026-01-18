<?php
require_once 'config.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();
$error = '';
$success = '';

// Получаем информацию о клиенте
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

// Получаем информацию о записи, если передан ID
$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;
$appointment = null;

if ($appointment_id) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as master_name, u.id as master_id, s.name as service_name
        FROM appointments a 
        JOIN users u ON a.master_id = u.id 
        JOIN services s ON a.service_id = s.id 
        WHERE a.id = ? AND a.client_id = ? AND a.status = 'completed'
    ");
    $stmt->execute([$appointment_id, $_SESSION['user_id']]);
    $appointment = $stmt->fetch();
}

// Получаем список завершенных записей без отзывов
// Исправляем запрос - убираем проверку через reviews, так как эта таблица может отсутствовать
$completed_appointments_stmt = $pdo->prepare("
    SELECT a.id, a.appointment_date, u.name as master_name, s.name as service_name
    FROM appointments a 
    JOIN users u ON a.master_id = u.id 
    JOIN services s ON a.service_id = s.id 
    WHERE a.client_id = ? 
    AND a.status = 'completed'
    ORDER BY a.appointment_date DESC
");
$completed_appointments_stmt->execute([$_SESSION['user_id']]);
$completed_appointments = $completed_appointments_stmt->fetchAll();

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    $appointment_id_review = intval($_POST['appointment_id']);
    
    // Валидация
    if ($rating < 1 || $rating > 5) {
        $error = "Пожалуйста, поставьте оценку от 1 до 5";
    } elseif (empty($comment)) {
        $error = "Пожалуйста, напишите комментарий";
    } elseif (strlen($comment) < 10) {
        $error = "Комментарий должен содержать минимум 10 символов";
    } else {
        // Проверяем, существует ли таблица reviews
        $table_exists = $pdo->query("SHOW TABLES LIKE 'reviews'")->fetch();
        
        if (!$table_exists) {
            // Создаем таблицу reviews если она не существует
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS reviews (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    appointment_id INT NOT NULL,
                    rating INT NOT NULL,
                    comment TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
                )
            ");
        }
        
        // Проверяем, не оставлял ли уже пользователь отзыв на эту запись
        $check_stmt = $pdo->prepare("SELECT id FROM reviews WHERE appointment_id = ?");
        $check_stmt->execute([$appointment_id_review]);
        
        if ($check_stmt->fetch()) {
            $error = "Вы уже оставляли отзыв на эту запись";
        } else {
            // Добавляем отзыв
            $stmt = $pdo->prepare("INSERT INTO reviews (appointment_id, rating, comment, created_at) VALUES (?, ?, ?, NOW())");
            if ($stmt->execute([$appointment_id_review, $rating, $comment])) {
                // Обновляем рейтинг мастера
                // Исправляем запрос - убираем JOIN с reviews
                $update_stmt = $pdo->prepare("
                    UPDATE users u
                    SET u.rating = (
                        SELECT COALESCE(AVG(r.rating), u.rating)
                        FROM reviews r
                        JOIN appointments a ON r.appointment_id = a.id
                        WHERE a.master_id = u.id
                    )
                    WHERE u.id = (
                        SELECT a.master_id 
                        FROM appointments a 
                        WHERE a.id = ?
                    )
                ");
                $update_stmt->execute([$appointment_id_review]);
                
                $success = "Спасибо за ваш отзыв! Он поможет другим клиентам сделать правильный выбор.";
                header("refresh:3;url=client_profile.php");
            } else {
                $error = "Ошибка при сохранении отзыва. Попробуйте еще раз.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оставить отзыв - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary-color: #d9a4c9;
            --primary-gradient: linear-gradient(135deg, #d9a4c9 0%, #b76e94 100%);
            --secondary-color: #f5e6f0;
            --accent-color: #b76e94;
            --dark-color: #6d466b;
            --text-color: #2d3748;
            --light-text: #718096;
            --success-color: #48bb78;
            --warning-color: #ed8936;
            --error-color: #f56565;
            --star-color: #ffc107;
            --shadow-sm: 0 2px 8px rgba(109, 70, 107, 0.08);
            --shadow-md: 0 4px 20px rgba(109, 70, 107, 0.12);
            --shadow-lg: 0 10px 40px rgba(109, 70, 107, 0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --border-radius: 16px;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f9f5ff 0%, #f0e6ff 100%);
            color: var(--text-color);
            min-height: 100vh;
            line-height: 1.6;
        }
        
        .main-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 100px 24px 40px;
        }
        
        /* Шапка страницы */
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 35px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.2);
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }
        
        .page-header h1 {
            font-size: 36px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        
        .page-header p {
            color: var(--light-text);
            font-size: 17px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .header-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 15px;
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: var(--accent-color);
        }
        
        .btn-secondary:hover {
            background: rgba(217, 164, 201, 0.2);
        }
        
        /* Сообщения */
        .alert {
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: fadeIn 0.5s ease;
        }
        
        .alert-error {
            background: rgba(245, 101, 101, 0.1);
            border: 1px solid rgba(245, 101, 101, 0.2);
            color: var(--error-color);
        }
        
        .alert-success {
            background: rgba(72, 187, 120, 0.1);
            border: 1px solid rgba(72, 187, 120, 0.2);
            color: var(--success-color);
        }
        
        .alert i {
            font-size: 22px;
            flex-shrink: 0;
        }
        
        /* Основной контент */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Форма отзыва */
        .review-form-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .section-title {
            font-size: 22px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-title i {
            color: var(--accent-color);
        }
        
        .form-group {
            margin-bottom: 30px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 12px;
            color: var(--dark-color);
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .rating-container {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.05) 0%, rgba(255, 220, 0, 0.05) 100%);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .rating-stars {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 20px;
        }
        
        .rating-star {
            font-size: 42px;
            color: var(--secondary-color);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }
        
        .rating-star:hover {
            transform: scale(1.2);
        }
        
        .rating-star.active {
            color: var(--star-color);
            animation: starPop 0.3s ease;
        }
        
        .rating-star.active::after {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            background: radial-gradient(circle, rgba(255, 193, 7, 0.2) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
        }
        
        .rating-text {
            text-align: center;
            font-size: 20px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 10px;
            min-height: 30px;
        }
        
        .rating-description {
            text-align: center;
            color: var(--light-text);
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid rgba(217, 164, 201, 0.3);
            border-radius: 12px;
            font-size: 15px;
            transition: var(--transition);
            background: white;
            font-family: inherit;
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(217, 164, 201, 0.1);
        }
        
        .char-counter {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            font-size: 14px;
        }
        
        .char-count {
            color: var(--light-text);
        }
        
        .char-limit {
            color: var(--accent-color);
            font-weight: 500;
        }
        
        .char-limit.warning {
            color: var(--warning-color);
        }
        
        .char-limit.error {
            color: var(--error-color);
        }
        
        /* Информация о записи */
        .appointment-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .appointment-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .appointment-icon {
            width: 70px;
            height: 70px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            flex-shrink: 0;
        }
        
        .appointment-info h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .appointment-service {
            color: var(--accent-color);
            font-weight: 500;
        }
        
        .appointment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .detail-item {
            background: var(--secondary-color);
            border-radius: 12px;
            padding: 20px;
            transition: var(--transition);
        }
        
        .detail-item:hover {
            background: rgba(217, 164, 201, 0.2);
            transform: translateY(-3px);
        }
        
        .detail-label {
            font-size: 13px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-label i {
            color: var(--accent-color);
        }
        
        .detail-value {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        /* Список записей */
        .appointments-list {
            background: white;
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .appointments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .appointments-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .appointment-item {
            background: var(--secondary-color);
            border-radius: 12px;
            padding: 25px;
            transition: var(--transition);
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .appointment-item:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-sm);
        }
        
        .appointment-item-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .appointment-item-service {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .appointment-item-date {
            font-size: 14px;
            color: var(--light-text);
        }
        
        .appointment-item-master {
            color: var(--accent-color);
            font-weight: 500;
            margin-bottom: 15px;
        }
        
        /* Пустое состояние */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            grid-column: 1 / -1;
        }
        
        .empty-icon {
            width: 120px;
            height: 120px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: var(--accent-color);
            margin: 0 auto 30px;
            opacity: 0.7;
        }
        
        .empty-state h3 {
            font-size: 28px;
            color: var(--dark-color);
            margin-bottom: 15px;
        }
        
        .empty-state p {
            color: var(--light-text);
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes starPop {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1.2); }
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .main-container {
                padding: 80px 16px 40px;
            }
            
            .page-header {
                padding: 25px;
            }
            
            .page-header h1 {
                font-size: 28px;
                flex-direction: column;
                gap: 10px;
            }
            
            .review-form-container,
            .appointment-container,
            .appointments-list {
                padding: 25px;
            }
            
            .rating-star {
                font-size: 36px;
            }
            
            .appointment-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="main-container">
        <!-- Шапка страницы -->
        <div class="page-header">
            <h1>
                <i class="fas fa-star" style="color: var(--star-color);"></i>
                Оставить отзыв
            </h1>
            <p>Поделитесь своим опытом и помогите другим клиентам выбрать лучшего мастера</p>
            <div class="header-actions">
                <a href="client_profile.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Назад в профиль
                </a>
                <a href="my_appointments.php" class="btn btn-primary">
                    <i class="fas fa-calendar-check"></i>
                    Мои записи
                </a>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong><?php echo htmlspecialchars($success); ?></strong>
                    <p style="font-size: 14px; margin-top: 5px; opacity: 0.9;">Вы будете перенаправлены в профиль через 3 секунды...</p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (empty($completed_appointments)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-star-half-alt"></i>
                </div>
                <h3>Нет записей для отзыва</h3>
                <p>У вас пока нет завершенных записей, на которые можно оставить отзыв. После завершения процедуры вы сможете поделиться своими впечатлениями.</p>
                <div style="display: flex; gap: 15px; justify-content: center;">
                    <a href="my_appointments.php" class="btn btn-primary">
                        <i class="fas fa-calendar-check"></i>
                        Посмотреть записи
                    </a>
                    <a href="book_appointment.php" class="btn btn-secondary">
                        <i class="fas fa-calendar-plus"></i>
                        Записаться
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="content-grid">
                <!-- Форма отзыва -->
                <div class="review-form-container">
                    <h2 class="section-title">
                        <i class="fas fa-edit"></i>
                        Ваш отзыв
                    </h2>
                    
                    <form method="POST" action="">
                        <?php if (!$appointment): ?>
                            <div class="form-group">
                                <label class="form-label" for="appointment_id">
                                    <i class="fas fa-calendar-check"></i>
                                    Выберите запись
                                </label>
                                <select id="appointment_id" name="appointment_id" class="form-control" required>
                                    <option value="">-- Выберите запись для отзыва --</option>
                                    <?php foreach ($completed_appointments as $app): ?>
                                        <option value="<?php echo $app['id']; ?>">
                                            <?php echo htmlspecialchars($app['service_name']); ?> 
                                            (<?php echo htmlspecialchars($app['master_name']); ?>, 
                                            <?php echo date('d.m.Y', strtotime($app['appointment_date'])); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="rating-container">
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star rating-star" data-rating="<?php echo $i; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="rating-text" id="rating-text">Поставьте оценку</div>
                            <div class="rating-description" id="rating-description">Кликните на звезду для оценки</div>
                            <input type="hidden" name="rating" id="rating" value="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="comment">
                                <i class="fas fa-comment-dots"></i>
                                Ваш отзыв
                            </label>
                            <textarea id="comment" name="comment" class="form-control" 
                                      placeholder="Расскажите о своем опыте: качество работы, отношение мастера, результат, рекомендации..."></textarea>
                            <div class="char-counter">
                                <span class="char-count" id="char-count">0</span>
                                <span class="char-limit" id="char-limit">/ 500 символов</span>
                            </div>
                        </div>
                        
                        <button type="submit" name="submit_review" class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 16px;">
                            <i class="fas fa-paper-plane"></i>
                            Опубликовать отзыв
                        </button>
                    </form>
                </div>
                
                <!-- Информация о записи -->
                <div class="appointment-container">
                    <h2 class="section-title">
                        <i class="fas fa-info-circle"></i>
                        <?php echo $appointment ? 'О записи' : 'Выберите запись'; ?>
                    </h2>
                    
                    <?php if ($appointment): ?>
                        <div class="appointment-header">
                            <div class="appointment-icon">
                                <i class="fas fa-spa"></i>
                            </div>
                            <div class="appointment-info">
                                <h3><?php echo htmlspecialchars($appointment['service_name']); ?></h3>
                                <div class="appointment-service"><?php echo htmlspecialchars($appointment['master_name']); ?></div>
                            </div>
                        </div>
                        
                        <div class="appointment-details">
                            <div class="detail-item">
                                <div class="detail-label">
                                    <i class="fas fa-calendar-day"></i>
                                    Дата
                                </div>
                                <div class="detail-value">
                                    <?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">
                                    <i class="fas fa-clock"></i>
                                    Время
                                </div>
                                <div class="detail-value">
                                    <?php echo date('H:i', strtotime($appointment['appointment_date'])); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div style="background: var(--primary-gradient); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                            <i class="fas fa-lightbulb" style="font-size: 24px; margin-bottom: 10px; display: block;"></i>
                            <p style="margin-bottom: 0; font-weight: 500;">Честный отзыв поможет мастеру стать лучше, а другим клиентам — выбрать специалиста</p>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px 20px;">
                            <i class="fas fa-calendar-alt" style="font-size: 48px; color: var(--accent-color); margin-bottom: 20px; opacity: 0.5;"></i>
                            <p style="color: var(--light-text);">Выберите запись из списка или нажмите на карточку ниже</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Список записей -->
            <div class="appointments-list">
                <h2 class="section-title">
                    <i class="fas fa-history"></i>
                    Завершенные записи
                </h2>
                
                <div class="appointments-grid">
                    <?php foreach ($completed_appointments as $index => $app): ?>
                        <div class="appointment-item" 
                             onclick="selectAppointment(<?php echo $app['id']; ?>, '<?php echo htmlspecialchars($app['service_name']); ?>', '<?php echo htmlspecialchars($app['master_name']); ?>', '<?php echo date('d.m.Y H:i', strtotime($app['appointment_date'])); ?>')"
                             style="animation: fadeIn 0.5s ease <?php echo $index * 0.1; ?>s both;">
                            <div class="appointment-item-header">
                                <div class="appointment-item-service"><?php echo htmlspecialchars($app['service_name']); ?></div>
                                <div class="appointment-item-date"><?php echo date('d.m.Y', strtotime($app['appointment_date'])); ?></div>
                            </div>
                            <div class="appointment-item-master"><?php echo htmlspecialchars($app['master_name']); ?></div>
                            <button class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-star"></i>
                                Оставить отзыв
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Обработка звезд рейтинга
            const stars = document.querySelectorAll('.rating-star');
            const ratingInput = document.getElementById('rating');
            const ratingText = document.getElementById('rating-text');
            const ratingDescription = document.getElementById('rating-description');
            
            const ratingDescriptions = {
                1: 'Очень плохо',
                2: 'Плохо',
                3: 'Нормально',
                4: 'Хорошо',
                5: 'Отлично'
            };
            
            const ratingTips = {
                1: 'Мастеру есть куда расти',
                2: 'Нужны улучшения',
                3: 'Хорошая работа',
                4: 'Отличный результат',
                5: 'Превосходный опыт'
            };
            
            stars.forEach(star => {
                star.addEventListener('click', function() {
                    const rating = parseInt(this.getAttribute('data-rating'));
                    ratingInput.value = rating;
                    
                    // Обновляем звезды
                    stars.forEach((s, index) => {
                        if (index < rating) {
                            s.classList.add('active');
                        } else {
                            s.classList.remove('active');
                        }
                    });
                    
                    // Обновляем текст
                    ratingText.textContent = ratingDescriptions[rating];
                    ratingDescription.textContent = ratingTips[rating];
                    ratingDescription.style.color = rating >= 4 ? 'var(--success-color)' : 
                                                   rating >= 3 ? 'var(--warning-color)' : 'var(--error-color)';
                });
                
                star.addEventListener('mouseover', function() {
                    const rating = parseInt(this.getAttribute('data-rating'));
                    stars.forEach((s, index) => {
                        s.style.color = index < rating ? 'var(--star-color)' : 'var(--secondary-color)';
                    });
                });
                
                star.addEventListener('mouseout', function() {
                    stars.forEach((s, index) => {
                        if (index < parseInt(ratingInput.value)) {
                            s.style.color = 'var(--star-color)';
                        } else {
                            s.style.color = 'var(--secondary-color)';
                        }
                    });
                });
            });
            
            // Счетчик символов
            const commentInput = document.getElementById('comment');
            const charCount = document.getElementById('char-count');
            const charLimit = document.getElementById('char-limit');
            
            commentInput.addEventListener('input', function() {
                const length = this.value.length;
                charCount.textContent = length;
                
                if (length > 500) {
                    charCount.style.color = 'var(--error-color)';
                    charLimit.className = 'char-limit error';
                    commentInput.style.borderColor = 'var(--error-color)';
                } else if (length > 400) {
                    charCount.style.color = 'var(--warning-color)';
                    charLimit.className = 'char-limit warning';
                    commentInput.style.borderColor = 'var(--warning-color)';
                } else {
                    charCount.style.color = 'var(--light-text)';
                    charLimit.className = 'char-limit';
                    commentInput.style.borderColor = 'rgba(217, 164, 201, 0.3)';
                }
            });
            
            // Выбор записи из списка
            function selectAppointment(appointmentId, serviceName, masterName, appointmentDate) {
                document.getElementById('appointment_id').value = appointmentId;
                
                // Плавная прокрутка к форме
                document.querySelector('.review-form-container').scrollIntoView({ 
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Анимация выбора
                const formContainer = document.querySelector('.review-form-container');
                formContainer.style.animation = 'none';
                setTimeout(() => {
                    formContainer.style.animation = 'fadeIn 0.5s ease';
                }, 10);
            }
            
            // Проверка формы перед отправкой
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (parseInt(ratingInput.value) < 1) {
                        e.preventDefault();
                        alert('Пожалуйста, поставьте оценку от 1 до 5 звезд');
                        return false;
                    }
                    
                    if (commentInput.value.length < 10) {
                        e.preventDefault();
                        alert('Комментарий должен содержать минимум 10 символов');
                        return false;
                    }
                    
                    if (commentInput.value.length > 500) {
                        e.preventDefault();
                        alert('Комментарий не должен превышать 500 символов');
                        return false;
                    }
                    
                    // Показываем индикатор загрузки
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Отправка...';
                    submitBtn.disabled = true;
                    
                    setTimeout(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    }, 3000);
                });
            }
            
            // Автоматическое скрытие сообщений
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        if (alert.parentNode) {
                            alert.parentNode.removeChild(alert);
                        }
                    }, 500);
                });
            }, 5000);
        });
    </script>
</body>
</html>