<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Получаем отзывы
if ($user_role === 'admin') {
    // Админ видит все отзывы
    $stmt = $pdo->prepare("
        SELECT r.*, b.client_name, b.client_phone, u.name as master_name,
               s.name as service_name
        FROM reviews r
        LEFT JOIN bookings b ON r.booking_id = b.id
        LEFT JOIN users u ON b.master_id = u.id
        LEFT JOIN services s ON b.service_id = s.id
        ORDER BY r.created_at DESC
    ");
    $stmt->execute();
} else {
    // Мастер видит только свои отзывы
    $stmt = $pdo->prepare("
        SELECT r.*, b.client_name, b.client_phone,
               s.name as service_name
        FROM reviews r
        LEFT JOIN bookings b ON r.booking_id = b.id
        LEFT JOIN services s ON b.service_id = s.id
        WHERE b.master_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$user_id]);
}

$reviews = $stmt->fetchAll();

// Статистика отзывов
if ($user_role === 'admin') {
    $stats_stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) as pending,
            AVG(rating) as avg_rating,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_stars,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_stars,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_stars,
            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_stars,
            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_stars
        FROM reviews
    ");
} else {
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN r.is_approved = 1 THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN r.is_approved = 0 THEN 1 ELSE 0 END) as pending,
            AVG(r.rating) as avg_rating,
            SUM(CASE WHEN r.rating = 5 THEN 1 ELSE 0 END) as five_stars,
            SUM(CASE WHEN r.rating = 4 THEN 1 ELSE 0 END) as four_stars,
            SUM(CASE WHEN r.rating = 3 THEN 1 ELSE 0 END) as three_stars,
            SUM(CASE WHEN r.rating = 2 THEN 1 ELSE 0 END) as two_stars,
            SUM(CASE WHEN r.rating = 1 THEN 1 ELSE 0 END) as one_stars
        FROM reviews r
        LEFT JOIN bookings b ON r.booking_id = b.id
        WHERE b.master_id = ?
    ");
    $stats_stmt->execute([$user_id]);
}

$stats = $stats_stmt->fetch();

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['review_id']) || !is_numeric($_POST['review_id'])) {
        die("Некорректный ID отзыва");
    }
    
    $review_id = (int)$_POST['review_id'];
    $action = $_POST['action'];
    
    // Проверяем права на редактирование отзыва
    if ($user_role !== 'admin') {
        // Мастер может отвечать только на свои отзывы
        $check_stmt = $pdo->prepare("
            SELECT COUNT(*) FROM reviews r
            LEFT JOIN bookings b ON r.booking_id = b.id
            WHERE r.id = ? AND b.master_id = ?
        ");
        $check_stmt->execute([$review_id, $user_id]);
        $has_access = $check_stmt->fetchColumn();
        
        if (!$has_access && $action !== 'respond') {
            die("У вас нет прав на это действие");
        }
    }
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?");
        $stmt->execute([$review_id]);
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
        $stmt->execute([$review_id]);
    } elseif ($action === 'feature') {
        if (!isset($_POST['is_featured'])) {
            die("Отсутствует параметр is_featured");
        }
        $is_featured = $_POST['is_featured'] === '1' ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE reviews SET is_featured = ? WHERE id = ?");
        $stmt->execute([$is_featured, $review_id]);
    } elseif ($action === 'respond') {
        if (!isset($_POST['response'])) {
            die("Отсутствует текст ответа");
        }
        $response = htmlspecialchars(trim($_POST['response']));
        if (empty($response)) {
            die("Ответ не может быть пустым");
        }
        $stmt = $pdo->prepare("UPDATE reviews SET response = ? WHERE id = ?");
        $stmt->execute([$response, $review_id]);
    } else {
        die("Неизвестное действие");
    }
    
    header("Location: reviews.php?updated=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отзывы - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
    <link rel="stylesheet" href="CSS/reviews.css">
    <style>
        /* Дополнительные стили, если reviews.css не существует */
        .review-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #4CAF50;
        }
        
        .review-item.pending {
            border-left-color: #ff9800;
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .review-client {
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .client-avatar {
            width: 50px;
            height: 50px;
            background: #4CAF50;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: bold;
        }
        
        .badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 10px;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-approved {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-featured {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .review-rating {
            color: #ffc107;
            margin: 5px 0;
        }
        
        .review-content {
            margin: 15px 0;
            line-height: 1.6;
            color: #333;
        }
        
        .review-response {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            border-left: 3px solid #4CAF50;
        }
        
        .response-label {
            font-weight: bold;
            color: #4CAF50;
            margin-right: 10px;
        }
        
        .review-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }
        
        .btn-approve {
            background: #28a745;
            color: white;
        }
        
        .btn-approve:hover {
            background: #218838;
        }
        
        .btn-featured {
            background: #17a2b8;
            color: white;
        }
        
        .btn-featured:hover {
            background: #138496;
        }
        
        .btn-respond {
            background: #ffc107;
            color: #212529;
        }
        
        .btn-respond:hover {
            background: #e0a800;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .response-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 10px;
            resize: vertical;
        }
        
        .btn {
            padding: 8px 15px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 14px;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .rating-big {
            font-size: 36px;
            font-weight: bold;
            color: #4CAF50;
        }
        
        @media (max-width: 768px) {
            .review-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .review-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php if ($user_role === 'admin'): ?>
    <?php else: ?>
    <?php endif; ?>

    <div class="dashboard-container">
        <?php if ($user_role === 'admin'): ?>
            <?php include 'includes/admin_sidebar.php'; ?>
        <?php else: ?>
            <?php include 'includes/master_sidebar.php'; ?>
        <?php endif; ?>

        <main class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-star"></i> Отзывы клиентов</h1>
                <div class="header-actions">
                    <span>Средний рейтинг: <?php echo number_format($stats['avg_rating'] ?? 0, 1); ?> ★</span>
                </div>
            </header>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success" style="background: #e8f5e9; color: #388e3c; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c8e6c9;">
                    <i class="fas fa-check-circle"></i> Отзыв успешно обновлен!
                </div>
            <?php endif; ?>

            <!-- Статистика -->
            <section class="section">
                <h2>Статистика отзывов</h2>
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="rating-big"><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?></div>
                        <div class="rating-stars">
                            <?php 
                            $avg_rating = $stats['avg_rating'] ?? 0;
                            for ($i = 1; $i <= 5; $i++): 
                                if ($i <= floor($avg_rating)): ?>
                                    <i class="fas fa-star"></i>
                                <?php elseif ($i - 0.5 <= $avg_rating): ?>
                                    <i class="fas fa-star-half-alt"></i>
                                <?php else: ?>
                                    <i class="far fa-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <p>Средний рейтинг</p>
                    </div>
                    
                    <div class="stat-card">
                        <div class="rating-big"><?php echo $stats['total'] ?? 0; ?></div>
                        <p>Всего отзывов</p>
                    </div>
                    
                    <div class="stat-card">
                        <div class="rating-big"><?php echo $stats['approved'] ?? 0; ?></div>
                        <p>Одобрено</p>
                    </div>
                    
                    <div class="stat-card">
                        <div class="rating-big"><?php echo $stats['pending'] ?? 0; ?></div>
                        <p>Ожидают модерации</p>
                    </div>
                </div>
                
                <!-- Распределение по звездам -->
                <?php if (isset($stats['five_stars'])): ?>
                <div style="margin-top: 30px; background: white; padding: 20px; border-radius: 10px;">
                    <h3>Распределение по рейтингу</h3>
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 15px;">
                        <?php for ($i = 5; $i >= 1; $i--): 
                            $star_count = $stats["{$i}_stars"] ?? 0;
                            $percentage = $stats['total'] > 0 ? ($star_count / $stats['total']) * 100 : 0;
                        ?>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 100px; text-align: right;">
                                <?php echo $i; ?> ★
                            </div>
                            <div style="flex: 1; height: 20px; background: #f0f0f0; border-radius: 10px; overflow: hidden;">
                                <div style="width: <?php echo $percentage; ?>%; height: 100%; background: #ffc107;"></div>
                            </div>
                            <div style="width: 60px; text-align: right;">
                                <?php echo $star_count; ?> (<?php echo round($percentage, 1); ?>%)
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endif; ?>
            </section>

            <!-- Список отзывов -->
            <section class="section">
                <h2>Все отзывы</h2>
                
                <?php if (count($reviews) > 0): ?>
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-item <?php echo !$review['is_approved'] ? 'pending' : ''; ?>">
                        <div class="review-header">
                            <div class="review-client">
                                <div class="client-avatar">
                                    <?php echo mb_substr($review['client_name'], 0, 1); ?>
                                </div>
                                <div class="client-info">
                                    <h4 style="margin: 0 0 5px 0; display: flex; align-items: center; flex-wrap: wrap;">
                                        <?php echo htmlspecialchars($review['client_name']); ?>
                                        <?php if (!$review['is_approved']): ?>
                                            <span class="badge badge-pending">На модерации</span>
                                        <?php else: ?>
                                            <span class="badge badge-approved">Одобрен</span>
                                        <?php endif; ?>
                                        <?php if ($review['is_featured']): ?>
                                            <span class="badge badge-featured">Рекомендуемый</span>
                                        <?php endif; ?>
                                    </h4>
                                    <div class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star<?php echo $i <= $review['rating'] ? '' : '-o' ?>"></i>
                                        <?php endfor; ?>
                                        <span style="color: #666; margin-left: 5px;"><?php echo $review['rating']; ?>/5</span>
                                    </div>
                                    <?php if ($review['service_name']): ?>
                                        <div class="review-service">
                                            <i class="fas fa-spa"></i> <?php echo htmlspecialchars($review['service_name']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($review['client_phone'])): ?>
                                        <div class="review-phone">
                                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($review['client_phone']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="review-date">
                                <?php echo date('d.m.Y H:i', strtotime($review['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="review-content">
                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                        </div>
                        
                        <?php if ($review['response']): ?>
                            <div class="review-response">
                                <span class="response-label">Ваш ответ:</span>
                                <?php echo nl2br(htmlspecialchars($review['response'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($user_role === 'admin' && isset($review['master_name'])): ?>
                            <div style="margin-top: 10px; font-size: 0.9rem; color: #666;">
                                <i class="fas fa-user"></i> Мастер: <?php echo htmlspecialchars($review['master_name'] ?? 'Не указан'); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="review-actions">
                            <?php if ($user_role === 'admin' && !$review['is_approved']): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="action-btn btn-approve">
                                        <i class="fas fa-check"></i> Одобрить
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($user_role === 'admin'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                    <input type="hidden" name="action" value="feature">
                                    <input type="hidden" name="is_featured" value="<?php echo $review['is_featured'] ? '0' : '1'; ?>">
                                    <button type="submit" class="action-btn btn-featured">
                                        <i class="fas fa-star"></i> 
                                        <?php echo $review['is_featured'] ? 'Убрать из рекомендуемых' : 'Сделать рекомендуемым'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if (!$review['response'] && $user_role !== 'admin'): ?>
                                <button type="button" class="action-btn btn-respond" onclick="showResponseForm(<?php echo $review['id']; ?>)">
                                    <i class="fas fa-reply"></i> Ответить
                                </button>
                            <?php endif; ?>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="action-btn btn-delete" onclick="return confirm('Вы уверены, что хотите удалить этот отзыв?')">
                                    <i class="fas fa-trash"></i> Удалить
                                </button>
                            </form>
                        </div>
                        
                        <?php if (!$review['response'] && $user_role !== 'admin'): ?>
                            <div id="response-form-<?php echo $review['id']; ?>" class="response-form" style="display: none; margin-top: 15px;">
                                <form method="POST">
                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                    <input type="hidden" name="action" value="respond">
                                    <textarea name="response" rows="3" placeholder="Напишите ответ клиенту..." required></textarea>
                                    <div style="display: flex; gap: 10px;">
                                        <button type="submit" class="btn btn-small">
                                            <i class="fas fa-paper-plane"></i> Отправить ответ
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-small" onclick="hideResponseForm(<?php echo $review['id']; ?>)">
                                            Отмена
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-star" style="font-size: 3rem; margin-bottom: 20px; opacity: 0.3;"></i>
                        <p>Пока нет отзывов</p>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
    
    <script>
        // Если файл reviews.js не существует, этот скрипт сработает
        function showResponseForm(reviewId) {
            document.getElementById('response-form-' + reviewId).style.display = 'block';
        }
        
        function hideResponseForm(reviewId) {
            document.getElementById('response-form-' + reviewId).style.display = 'none';
        }
    </script>
    
    <?php if (file_exists('JAVA/reviews.js')): ?>
        <script src="JAVA/reviews.js"></script>
    <?php endif; ?>
</body>
</html>