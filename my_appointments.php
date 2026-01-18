<?php
require_once 'config.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();

// Получаем информацию о клиенте
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

// Получаем все записи клиента
$appointments_stmt = $pdo->prepare("
    SELECT a.*, 
           u.name as master_name, 
           u.phone as master_phone,
           u.specialization as master_specialization,
           s.name as service_name,
           s.price as service_price,
           s.duration as service_duration
    FROM appointments a 
    JOIN users u ON a.master_id = u.id 
    JOIN services s ON a.service_id = s.id 
    WHERE a.client_id = ? 
    ORDER BY a.appointment_date DESC
");
$appointments_stmt->execute([$_SESSION['user_id']]);
$appointments = $appointments_stmt->fetchAll();

// Получаем статистику
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM appointments 
    WHERE client_id = ?
");
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch();

// Обработка отмены записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    $appointment_id = $_POST['appointment_id'];
    $cancel_stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled', cancelled_at = NOW() WHERE id = ? AND client_id = ?");
    $cancel_stmt->execute([$appointment_id, $_SESSION['user_id']]);
    header("Location: my_appointments.php?success=cancelled");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои записи - LashPro</title>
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
            --info-color: #4299e1;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 100px 24px 40px;
        }
        
        /* Шапка страницы */
        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.2);
            position: relative;
            overflow: hidden;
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
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }
        
        .header-title {
            flex: 1;
        }
        
        .header-title h1 {
            font-size: 32px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header-title p {
            color: var(--light-text);
            font-size: 16px;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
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
        
        /* Статистика */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            margin: 0 auto 15px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--light-text);
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Табы */
        .tabs-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 5px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            font-size: 15px;
            color: var(--light-text);
            cursor: pointer;
            border-radius: 10px 10px 0 0;
            transition: var(--transition);
            font-weight: 500;
            position: relative;
        }
        
        .tab:hover {
            color: var(--accent-color);
            background: rgba(217, 164, 201, 0.1);
        }
        
        .tab.active {
            color: var(--dark-color);
            font-weight: 600;
        }
        
        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -7px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
            border-radius: 3px;
        }
        
        /* Записи */
        .appointments-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .appointment-card {
            background: white;
            border: 2px solid rgba(217, 164, 201, 0.1);
            border-radius: var(--border-radius);
            padding: 30px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .appointment-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }
        
        .appointment-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            background: var(--primary-gradient);
        }
        
        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .appointment-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .appointment-icon {
            width: 60px;
            height: 60px;
            background: var(--secondary-color);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--accent-color);
        }
        
        .appointment-service {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .appointment-status {
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .status-pending {
            background: rgba(237, 137, 54, 0.1);
            color: var(--warning-color);
        }
        
        .status-confirmed {
            background: rgba(72, 187, 120, 0.1);
            color: var(--success-color);
        }
        
        .status-cancelled {
            background: rgba(245, 101, 101, 0.1);
            color: var(--error-color);
        }
        
        .status-completed {
            background: rgba(66, 153, 225, 0.1);
            color: var(--info-color);
        }
        
        .appointment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .detail-group {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .detail-label {
            font-size: 14px;
            color: var(--light-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .detail-label i {
            color: var(--accent-color);
        }
        
        .detail-value {
            font-size: 16px;
            color: var(--dark-color);
            font-weight: 500;
        }
        
        .appointment-notes {
            background: var(--secondary-color);
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .notes-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--accent-color);
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .notes-content {
            color: var(--text-color);
            line-height: 1.5;
        }
        
        .appointment-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            padding-top: 20px;
            border-top: 2px solid var(--secondary-color);
        }
        
        .btn-danger {
            background: rgba(245, 101, 101, 0.1);
            color: var(--error-color);
            border: 2px solid rgba(245, 101, 101, 0.2);
        }
        
        .btn-danger:hover {
            background: rgba(245, 101, 101, 0.2);
            border-color: var(--error-color);
        }
        
        .btn-success {
            background: rgba(72, 187, 120, 0.1);
            color: var(--success-color);
            border: 2px solid rgba(72, 187, 120, 0.2);
        }
        
        .btn-success:hover {
            background: rgba(72, 187, 120, 0.2);
            border-color: var(--success-color);
        }
        
        .btn-info {
            background: rgba(66, 153, 225, 0.1);
            color: var(--info-color);
            border: 2px solid rgba(66, 153, 225, 0.2);
        }
        
        .btn-info:hover {
            background: rgba(66, 153, 225, 0.2);
            border-color: var(--info-color);
        }
        
        /* Пустое состояние */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-icon {
            width: 100px;
            height: 100px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: var(--accent-color);
            margin: 0 auto 25px;
        }
        
        .empty-state h3 {
            font-size: 24px;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: var(--light-text);
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Сообщения */
        .alert {
            background: rgba(72, 187, 120, 0.1);
            border: 1px solid rgba(72, 187, 120, 0.2);
            color: var(--success-color);
            padding: 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: fadeIn 0.5s ease;
        }
        
        .alert i {
            font-size: 20px;
            flex-shrink: 0;
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Адаптивность */
        @media (max-width: 768px) {
            .main-container {
                padding: 80px 16px 40px;
            }
            
            .header-content {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .header-actions {
                width: 100%;
                justify-content: center;
            }
            
            .stats-cards {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .tabs {
                justify-content: center;
            }
            
            .appointment-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .appointment-actions {
                flex-direction: column;
            }
            
            .appointment-actions .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .stats-cards {
                grid-template-columns: 1fr;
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
            <div class="header-content">
                <div class="header-title">
                    <h1>
                        <i class="fas fa-calendar-check"></i>
                        Мои записи
                    </h1>
                    <p>Управляйте своими записями и отслеживайте историю посещений</p>
                </div>
                <div class="header-actions">
                    <a href="client_profile.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Назад в профиль
                    </a>
                    <a href="book_appointment.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i>
                        Новая запись
                    </a>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success']) && $_GET['success'] === 'cancelled'): ?>
            <div class="alert">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>Запись успешно отменена!</strong>
                    <p style="font-size: 14px; margin-top: 5px; opacity: 0.9;">Вы получите подтверждение на email</p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Статистика -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Всего записей</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $stats['pending'] ?? 0; ?></div>
                <div class="stat-label">Ожидают подтверждения</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $stats['confirmed'] ?? 0; ?></div>
                <div class="stat-label">Подтверждено</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-number"><?php echo $stats['completed'] ?? 0; ?></div>
                <div class="stat-label">Завершено</div>
            </div>
        </div>
        
        <!-- Основной контент -->
        <div class="tabs-container">
            <div class="tabs">
                <button class="tab active" data-tab="all">Все записи</button>
                <button class="tab" data-tab="upcoming">Предстоящие</button>
                <button class="tab" data-tab="confirmed">Подтвержденные</button>
                <button class="tab" data-tab="completed">Завершенные</button>
                <button class="tab" data-tab="cancelled">Отмененные</button>
            </div>
            
            <div class="appointments-list" id="all-tab">
                <?php if (empty($appointments)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <h3>У вас пока нет записей</h3>
                        <p>Запишитесь на процедуру, чтобы увидеть ее здесь. Наши мастера готовы подарить вам незабываемые эмоции!</p>
                        <a href="book_appointment.php" class="btn btn-primary">
                            <i class="fas fa-calendar-plus"></i>
                            Записаться на процедуру
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($appointments as $appointment): ?>
                        <div class="appointment-card" data-status="<?php echo $appointment['status']; ?>">
                            <div class="appointment-header">
                                <div class="appointment-title">
                                    <div class="appointment-icon">
                                        <i class="fas fa-spa"></i>
                                    </div>
                                    <div>
                                        <div class="appointment-service">
                                            <?php echo htmlspecialchars($appointment['service_name']); ?>
                                        </div>
                                        <div style="color: var(--light-text); font-size: 14px; margin-top: 5px;">
                                            <?php echo htmlspecialchars($appointment['master_name']); ?> • 
                                            <?php echo htmlspecialchars($appointment['master_specialization']); ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                    <?php 
                                    $status_ru = [
                                        'confirmed' => 'Подтверждено',
                                        'pending' => 'Ожидание',
                                        'cancelled' => 'Отменено',
                                        'completed' => 'Завершено'
                                    ];
                                    echo $status_ru[$appointment['status']] ?? $appointment['status'];
                                    ?>
                                </span>
                            </div>
                            
                            <div class="appointment-details">
                                <div class="detail-group">
                                    <div class="detail-item">
                                        <span class="detail-label">
                                            <i class="fas fa-calendar-day"></i>
                                            Дата и время
                                        </span>
                                        <span class="detail-value">
                                            <?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?> 
                                            в <?php echo date('H:i', strtotime($appointment['appointment_date'])); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span class="detail-label">
                                            <i class="fas fa-clock"></i>
                                            Длительность
                                        </span>
                                        <span class="detail-value">
                                            <?php echo $appointment['service_duration']; ?> минут
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="detail-group">
                                    <div class="detail-item">
                                        <span class="detail-label">
                                            <i class="fas fa-ruble-sign"></i>
                                            Стоимость
                                        </span>
                                        <span class="detail-value">
                                            <?php echo number_format($appointment['service_price'], 0, '', ' '); ?> ₽
                                        </span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span class="detail-label">
                                            <i class="fas fa-phone"></i>
                                            Телефон мастера
                                        </span>
                                        <span class="detail-value">
                                            <a href="tel:<?php echo htmlspecialchars($appointment['master_phone']); ?>" 
                                               style="color: var(--accent-color); text-decoration: none;">
                                                <?php echo htmlspecialchars($appointment['master_phone']); ?>
                                            </a>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($appointment['notes'])): ?>
                                <div class="appointment-notes">
                                    <div class="notes-label">
                                        <i class="fas fa-sticky-note"></i>
                                        Ваши пожелания
                                    </div>
                                    <div class="notes-content">
                                        <?php echo htmlspecialchars($appointment['notes']); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="appointment-actions">
                                <?php if ($appointment['status'] === 'pending' || $appointment['status'] === 'confirmed'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                        <button type="submit" name="cancel" class="btn btn-danger" 
                                                onclick="return confirm('Вы уверены, что хотите отменить эту запись?')">
                                            <i class="fas fa-times"></i>
                                            Отменить запись
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($appointment['status'] === 'completed'): ?>
                                    <a href="leave_review.php?appointment_id=<?php echo $appointment['id']; ?>&master_id=<?php echo $appointment['master_id']; ?>" 
                                       class="btn btn-success">
                                        <i class="fas fa-star"></i>
                                        Оставить отзыв
                                    </a>
                                <?php endif; ?>
                                
                                <?php if ($appointment['status'] === 'confirmed' || $appointment['status'] === 'pending'): ?>
                                    <a href="tel:<?php echo htmlspecialchars($appointment['master_phone']); ?>" 
                                       class="btn btn-info">
                                        <i class="fas fa-phone"></i>
                                        Позвонить мастеру
                                    </a>
                                <?php endif; ?>
                                
                                <a href="book_appointment.php?master_id=<?php echo $appointment['master_id']; ?>" 
                                   class="btn btn-secondary">
                                    <i class="fas fa-redo"></i>
                                    Записаться снова
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Управление табами
            const tabs = document.querySelectorAll('.tab');
            const appointmentCards = document.querySelectorAll('.appointment-card');
            
            // Показываем все карточки при загрузке
            appointmentCards.forEach(card => {
                card.style.display = 'block';
            });
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    // Убираем активный класс у всех табов
                    tabs.forEach(t => t.classList.remove('active'));
                    
                    // Добавляем активный класс текущему табу
                    this.classList.add('active');
                    
                    // Фильтруем записи
                    const tabName = this.getAttribute('data-tab');
                    
                    appointmentCards.forEach(card => {
                        if (tabName === 'all') {
                            card.style.display = 'block';
                        } else if (tabName === 'upcoming') {
                            const status = card.getAttribute('data-status');
                            card.style.display = (status === 'pending' || status === 'confirmed') ? 'block' : 'none';
                        } else {
                            const status = card.getAttribute('data-status');
                            card.style.display = status === tabName ? 'block' : 'none';
                        }
                        
                        // Анимация появления
                        if (card.style.display === 'block') {
                            card.style.animation = 'fadeIn 0.5s ease';
                        }
                    });
                });
            });
            
            // Автоматическое скрытие сообщения об успехе
            const alert = document.querySelector('.alert');
            if (alert) {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }, 5000);
            }
            
            // Подтверждение отмены записи
            const cancelForms = document.querySelectorAll('form[action*="cancel"]');
            cancelForms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm('Вы уверены, что хотите отменить эту запись?')) {
                        e.preventDefault();
                    }
                });
            });
            
            // Анимация появления элементов
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach((card, index) => {
                card.style.animation = `fadeIn 0.5s ease ${index * 0.1}s both`;
            });
            
            const appointmentElements = document.querySelectorAll('.appointment-card');
            appointmentElements.forEach((card, index) => {
                card.style.animation = `fadeIn 0.5s ease ${index * 0.05}s both`;
            });
        });
    </script>
</body>
</html>