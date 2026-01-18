<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();

// Получаем общую статистику
$stats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM bookings) as total_bookings,
        (SELECT COUNT(*) FROM services) as total_services,
        (SELECT SUM(price) FROM bookings b LEFT JOIN services s ON b.service_id = s.id WHERE b.status = 'completed' AND b.booking_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as monthly_revenue
")->fetch();

// Получаем последние записи
$recent_bookings = $pdo->query("
    SELECT b.*, u.name as master_name, s.name as service_name 
    FROM bookings b 
    LEFT JOIN users u ON b.master_id = u.id 
    LEFT JOIN services s ON b.service_id = s.id 
    ORDER BY b.created_at DESC 
    LIMIT 10
")->fetchAll();

// Получаем последние отзывы
$recent_reviews = $pdo->query("
    SELECT r.*, b.client_name 
    FROM reviews r 
    LEFT JOIN bookings b ON r.booking_id = b.id 
    ORDER BY r.created_at DESC 
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/admin.css">
        <link rel="stylesheet" href="CSS/dashboard.css">

</head>
<body>
    <div class="admin-container">
        <!-- Боковая панель -->
        <aside class="sidebar">
            <div class="logo">
                <i class="fas fa-eye"></i>
                <h2>LashPro Admin</h2>
            </div>
            
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h3><?php echo $_SESSION['user_name']; ?></h3>
                <p>Администратор</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin.php" class="active">
                    <i class="fas fa-tachometer-alt"></i> Дашборд
                </a>
                <a href="admin_users.php">
                    <i class="fas fa-users"></i> Пользователи
                </a>
                <a href="admin_services.php">
                    <i class="fas fa-spa"></i> Услуги
                </a>
                <a href="admin_bookings.php">
                    <i class="fas fa-calendar-alt"></i> Записи
                </a>
                <a href="admin_reviews.php">
                    <i class="fas fa-star"></i> Отзывы
                </a>
                <a href="admin_reports.php">
                    <i class="fas fa-chart-bar"></i> Отчеты
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </nav>
        </aside>

        <!-- Основной контент -->
        <main class="main-content">
            <header class="main-header">
                <h1>Панель администратора</h1>
                <div class="header-actions">
                    <span>Добро пожаловать, <?php echo $_SESSION['user_name']; ?>!</span>
                    <a href="index.php" class="btn-secondary">
                        <i class="fas fa-external-link-alt"></i> На сайт
                    </a>
                </div>
            </header>

            <!-- Статистика -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e3f2fd;">
                        <i class="fas fa-users" style="color: #1976d2;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p>Пользователи</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e8f5e9;">
                        <i class="fas fa-calendar-check" style="color: #388e3c;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_bookings']; ?></h3>
                        <p>Всего записей</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fff3e0;">
                        <i class="fas fa-spa" style="color: #f57c00;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_services']; ?></h3>
                        <p>Услуги</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fce4ec;">
                        <i class="fas fa-ruble-sign" style="color: #c2185b;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['monthly_revenue'] ?: 0, 0, ',', ' '); ?> ₽</h3>
                        <p>За месяц</p>
                    </div>
                </div>
            </div>

            <!-- Последние записи -->
            <section class="section">
                <h2><i class="fas fa-history"></i> Последние записи</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Клиент</th>
                                <th>Мастер</th>
                                <th>Услуга</th>
                                <th>Дата</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_bookings as $booking): ?>
                            <tr>
                                <td>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($booking['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['master_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['service_name']); ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($booking['booking_date'] . ' ' . $booking['booking_time'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php 
                                        $statuses = [
                                            'pending' => 'Ожидает',
                                            'confirmed' => 'Подтверждена',
                                            'completed' => 'Выполнена',
                                            'cancelled' => 'Отменена'
                                        ];
                                        echo $statuses[$booking['status']];
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-action" onclick="editBooking(<?php echo $booking['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action btn-danger" onclick="deleteBooking(<?php echo $booking['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Последние отзывы -->
            <section class="section">
                <h2><i class="fas fa-star"></i> Последние отзывы</h2>
                <div class="reviews-list">
                    <?php foreach ($recent_reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div class="review-avatar">
                                <?php echo mb_substr($review['client_name'], 0, 1); ?>
                            </div>
                            <div class="review-info">
                                <h4><?php echo htmlspecialchars($review['client_name']); ?></h4>
                                <div class="review-rating">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i < $review['rating'] ? '' : '-o' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="review-actions">
                                <?php if (!$review['is_approved']): ?>
                                    <button class="btn-small btn-success" onclick="approveReview(<?php echo $review['id']; ?>)">
                                        <i class="fas fa-check"></i> Одобрить
                                    </button>
                                <?php endif; ?>
                                <button class="btn-small btn-danger" onclick="deleteReview(<?php echo $review['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <p class="review-text"><?php echo htmlspecialchars($review['comment']); ?></p>
                        <div class="review-date">
                            <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                            <?php if (!$review['is_approved']): ?>
                                <span class="badge badge-warning">На модерации</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>

    <script src="assets/js/admin.js"></script>
</body>
</html>