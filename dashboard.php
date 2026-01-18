<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isMaster()) {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Получаем статистику мастера
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
    FROM bookings 
    WHERE master_id = ?
");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Инициализируем нулями, если статистика пуста
if (!$stats) {
    $stats = [
        'total_bookings' => 0,
        'completed' => 0,
        'confirmed' => 0,
        'pending' => 0
    ];
}

// Преобразуем NULL в 0 для статистики
foreach ($stats as $key => $value) {
    $stats[$key] = $value ?? 0;
}

// Получаем ближайшие записи
$stmt = $pdo->prepare("
    SELECT b.*, s.name as service_name, s.price 
    FROM bookings b 
    LEFT JOIN services s ON b.service_id = s.id 
    WHERE b.master_id = ? 
    AND b.booking_date >= CURDATE() 
    AND b.status IN ('pending', 'confirmed')
    ORDER BY b.booking_date, b.booking_time 
    LIMIT 10
");
$stmt->execute([$user_id]);
$upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем отзывы
$stmt = $pdo->prepare("
    SELECT r.*, b.client_name 
    FROM reviews r 
    LEFT JOIN bookings b ON r.booking_id = b.id 
    WHERE b.master_id = ? 
    AND r.is_approved = TRUE 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Боковая панель -->
        <aside class="sidebar">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <h3><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></h3>
                <p>Мастер</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i> Главная
                </a>
                <a href="bookings.php">
                    <i class="fas fa-calendar-alt"></i> Записи
                </a>
                <a href="schedule.php">
                    <i class="fas fa-clock"></i> Расписание
                </a>
                <a href="reviews.php">
                    <i class="fas fa-star"></i> Отзывы
                </a>
                <a href="profile.php">
                    <i class="fas fa-user-cog"></i> Профиль
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </nav>
        </aside>

        <!-- Основной контент -->
        <main class="main-content">
            <header class="main-header">
                <h1>Личный кабинет</h1>
                <div class="header-actions">
                    <span>Добро пожаловать, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>!</span>
                </div>
            </header>

            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e3f2fd;">
                        <i class="fas fa-calendar-check" style="color: #1976d2;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_bookings']; ?></h3>
                        <p>Всего записей</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e8f5e9;">
                        <i class="fas fa-check-circle" style="color: #388e3c;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['completed']; ?></h3>
                        <p>Выполнено</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fff3e0;">
                        <i class="fas fa-clock" style="color: #f57c00;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['confirmed']; ?></h3>
                        <p>Подтверждено</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fce4ec;">
                        <i class="fas fa-hourglass-half" style="color: #c2185b;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['pending']; ?></h3>
                        <p>Ожидают</p>
                    </div>
                </div>
            </div>

            <!-- Ближайшие записи -->
            <section class="section">
                <h2><i class="fas fa-calendar-alt"></i> Ближайшие записи</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Время</th>
                                <th>Клиент</th>
                                <th>Услуга</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($upcoming)): ?>
                                <?php foreach ($upcoming as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(date('d.m.Y', strtotime($booking['booking_date']))); ?></td>
                                    <td><?php echo htmlspecialchars(date('H:i', strtotime($booking['booking_time']))); ?></td>
                                    <td><?php echo htmlspecialchars($booking['client_name'] ?? 'Клиент'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['service_name'] ?? 'Услуга'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>">
                                            <?php 
                                            $statuses = [
                                                'pending' => 'Ожидает',
                                                'confirmed' => 'Подтверждена',
                                                'completed' => 'Выполнена',
                                                'cancelled' => 'Отменена'
                                            ];
                                            echo $statuses[$booking['status']] ?? $booking['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn-action" onclick="updateStatus(<?php echo $booking['id']; ?>, 'confirmed')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button class="btn-action" onclick="updateStatus(<?php echo $booking['id']; ?>, 'completed')">
                                            <i class="fas fa-flag-checkered"></i>
                                        </button>
                                        <button class="btn-action btn-danger" onclick="updateStatus(<?php echo $booking['id']; ?>, 'cancelled')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center;">Нет предстоящих записей</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Последние отзывы -->
            <section class="section">
                <h2><i class="fas fa-star"></i> Последние отзывы</h2>
                <div class="reviews-grid">
                    <?php if (!empty($reviews)): ?>
                        <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div class="review-avatar">
                                    <?php echo mb_strtoupper(mb_substr($review['client_name'] ?? 'К', 0, 1)); ?>
                                </div>
                                <div class="review-info">
                                    <h4><?php echo htmlspecialchars($review['client_name'] ?? 'Аноним'); ?></h4>
                                    <div class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?php echo $i <= ($review['rating'] ?? 0) ? '' : '-o' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <p class="review-text"><?php echo htmlspecialchars($review['comment'] ?? ''); ?></p>
                            <div class="review-date">
                                <?php echo htmlspecialchars(date('d.m.Y', strtotime($review['created_at']))); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; width: 100%;">Отзывов пока нет</p>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
    
    <script>
    // Функция для обновления статуса бронирования
    function updateStatus(bookingId, status) {
        if (confirm('Вы уверены, что хотите изменить статус записи?')) {
            const formData = new FormData();
            formData.append('booking_id', bookingId);
            formData.append('status', status);
            
            fetch('update_booking_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Статус успешно обновлен!');
                    location.reload();
                } else {
                    alert('Ошибка: ' + (data.message || 'Неизвестная ошибка'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при обновлении статуса');
            });
        }
    }
    
    // Примерная функция для создания update_booking_status.php
    // Создайте файл update_booking_status.php с таким содержимым:
    /*
    
    */
    </script>
</body>
</html>