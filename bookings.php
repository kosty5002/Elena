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

// Фильтры
$filter_status = $_GET['status'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Формируем запрос
$sql = "SELECT a.*, 
               u.name as master_name, 
               s.name as service_name, 
               s.price, 
               c.name as client_name,
               c.phone as client_phone
        FROM appointments a 
        LEFT JOIN users u ON a.master_id = u.id 
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN users c ON a.client_id = c.id 
        WHERE 1=1";

$params = [];

// Фильтр по роли пользователя
if ($user_role === 'master') {
    $sql .= " AND a.master_id = ?";
    $params[] = $user_id;
} elseif ($user_role === 'client') {
    $sql .= " AND a.client_id = ?";
    $params[] = $user_id;
}

// Фильтр по статусу
if (!empty($filter_status) && $filter_status !== 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $filter_status;
}

// Фильтр по дате
if (!empty($filter_date_from)) {
    $sql .= " AND DATE(a.appointment_date) >= ?";
    $params[] = $filter_date_from;
}

if (!empty($filter_date_to)) {
    $sql .= " AND DATE(a.appointment_date) <= ?";
    $params[] = $filter_date_to;
}

$sql .= " ORDER BY a.appointment_date DESC, a.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка при получении записей: " . $e->getMessage());
}

// Обработка изменения статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $booking_id = $_POST['booking_id'];
        $new_status = $_POST['status'];
        
        // Проверяем права
        $check_sql = "SELECT * FROM appointments WHERE id = ?";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$booking_id]);
        $booking = $check_stmt->fetch();
        
        if ($booking) {
            // Проверяем права на изменение
            $can_update = false;
            if (isAdmin()) {
                $can_update = true;
            } elseif ($user_role === 'master' && $booking['master_id'] == $user_id) {
                $can_update = true;
            } elseif ($user_role === 'client' && $booking['client_id'] == $user_id) {
                // Клиент может только отменять свои записи
                $can_update = ($new_status === 'cancelled');
            }
            
            if ($can_update) {
                try {
                    // Убираем updated_at из запроса, если его нет в таблице
                    $update_sql = "UPDATE appointments SET status = ? WHERE id = ?";
                    $update_stmt = $pdo->prepare($update_sql);
                    if ($update_stmt->execute([$new_status, $booking_id])) {
                        $_SESSION['success'] = "Статус успешно обновлен";
                        header("Location: " . $_SERVER['PHP_SELF'] . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
                        exit();
                    }
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Ошибка при обновлении статуса: " . $e->getMessage();
                }
            } else {
                $_SESSION['error'] = "У вас нет прав для этого действия";
            }
        }
    }
}

// Получаем список мастеров для фильтра/редактирования
$masters = [];
$services = [];

if (isAdmin()) {
    $masters_stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'master'");
    $masters = $masters_stmt->fetchAll(PDO::FETCH_ASSOC);
}

$services_stmt = $pdo->query("SELECT id, name, price FROM services");
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);

// Статистика с учетом роли пользователя
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
    FROM appointments WHERE 1=1";

$params_stats = [];

if ($user_role === 'master') {
    $stats_sql .= " AND master_id = ?";
    $params_stats[] = $user_id;
} elseif ($user_role === 'client') {
    $stats_sql .= " AND client_id = ?";
    $params_stats[] = $user_id;
}

try {
    $stats_stmt = $pdo->prepare($stats_sql);
    $stats_stmt->execute($params_stats);
    $stats_result = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка при получении статистики: " . $e->getMessage());
}

$stats = [
    'total' => 0,
    'pending' => 0,
    'confirmed' => 0,
    'completed' => 0,
    'cancelled' => 0
];

if ($stats_result) {
    $stats['total'] = (int)($stats_result['total'] ?? 0);
    $stats['pending'] = (int)($stats_result['pending'] ?? 0);
    $stats['confirmed'] = (int)($stats_result['confirmed'] ?? 0);
    $stats['completed'] = (int)($stats_result['completed'] ?? 0);
    $stats['cancelled'] = (int)($stats_result['cancelled'] ?? 0);
}

// Получаем общую сумму выручки
$revenue = 0;
if ($user_role === 'master' || isAdmin()) {
    $revenue_sql = "SELECT SUM(s.price) as total_revenue 
                    FROM appointments a 
                    JOIN services s ON a.service_id = s.id 
                    WHERE a.status IN ('confirmed', 'completed')";
    
    if ($user_role === 'master') {
        $revenue_sql .= " AND a.master_id = ?";
        $revenue_stmt = $pdo->prepare($revenue_sql);
        $revenue_stmt->execute([$user_id]);
    } else {
        $revenue_stmt = $pdo->query($revenue_sql);
    }
    
    $revenue_result = $revenue_stmt->fetch(PDO::FETCH_ASSOC);
    $revenue = $revenue_result['total_revenue'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Записи - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
    <link rel="stylesheet" href="CSS/bookings.css">
    <style>
        .no-data {
            text-align: center;
            padding: 40px;
            color: #888;
        }
        
        .no-data i {
            font-size: 48px;
            margin-bottom: 20px;
            display: block;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-card-small {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card-small h3 {
            margin: 0;
            font-size: 28px;
            color: #333;
        }
        
        .stat-card-small p {
            margin: 5px 0 0;
            color: #666;
            font-size: 14px;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin: 20px 0;
        }
        
        .filter-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            background: #f0f0f0;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #555;
            transition: all 0.3s;
        }
        
        .btn-action:hover {
            background: #e0e0e0;
            color: #333;
        }
        
        .btn-action.btn-danger {
            background: #fde8e8;
            color: #d32f2f;
        }
        
        .btn-action.btn-danger:hover {
            background: #fbd5d5;
        }
        
        .status-select {
            padding: 4px 8px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-size: 13px;
            cursor: pointer;
            background: white;
            min-width: 120px;
        }
        
        .status-select:focus {
            outline: none;
            border-color: #4a6fa5;
        }
        
        .status-option {
            padding: 6px 10px;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }
        
        .status-confirmed {
            background-color: #d1ecf1;
            color: #0c5460;
            border-color: #bee5eb;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        
        .export-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }
        
        .export-btn:hover {
            background: #218838;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #888;
        }
        
        .close-modal:hover {
            color: #333;
        }
        
        .edit-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 20px 0;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .btn {
            background: #4a6fa5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #3a5a80;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #545b62;
        }
        
        .booking-details {
            padding: 20px 0;
        }
        
        .detail-row {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .detail-row strong {
            display: inline-block;
            min-width: 200px;
            color: #555;
        }
        
        .status-update-form {
            display: inline;
            margin: 0;
            padding: 0;
        }
        
        .quick-status-btn {
            background: none;
            border: none;
            padding: 4px 8px;
            margin: 0 2px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .quick-status-btn:hover {
            opacity: 0.8;
        }
        
        .btn-pending { background: #fff3cd; color: #856404; }
        .btn-confirmed { background: #d1ecf1; color: #0c5460; }
        .btn-completed { background: #d4edda; color: #155724; }
        .btn-cancelled { background: #f8d7da; color: #721c24; }
        
        /* Стили для статусных бейджей */
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-badge.status-pending {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .status-badge.status-confirmed {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .status-badge.status-completed {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-badge.status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <?php if (isAdmin()): ?>
        <?php include 'includes/admin_header.php'; ?>
    <?php endif; ?>

    <div class="dashboard-container">
        <?php if (!isAdmin()): ?>
            <?php include 'includes/master_sidebar.php'; ?>
        <?php else: ?>
            <?php include 'includes/admin_sidebar.php'; ?>
        <?php endif; ?>

        <main class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-calendar-alt"></i> Управление записями</h1>
                <div class="header-actions">
                    <span>Всего записей: <?php echo $stats['total']; ?></span>
                    <?php if ($user_role === 'master' || isAdmin()): ?>
                        <span>Выручка: <?php echo number_format($revenue, 0, ',', ' '); ?> ₽</span>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Уведомления -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Фильтры -->
            <div class="filters">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>Статус</label>
                            <select name="status">
                                <option value="">Все статусы</option>
                                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Ожидает</option>
                                <option value="confirmed" <?php echo $filter_status === 'confirmed' ? 'selected' : ''; ?>>Подтверждена</option>
                                <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Выполнена</option>
                                <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>>Отменена</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>С даты</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>По дату</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                        </div>
                    </div>
                    
                    <div class="filter-row">
                        <button type="submit" class="btn">Применить фильтры</button>
                        <a href="bookings.php" class="btn btn-secondary">Сбросить</a>
                        <button type="button" class="export-btn" onclick="exportToExcel()">
                            <i class="fas fa-file-excel"></i> Экспорт в Excel
                        </button>
                    </div>
                </form>
            </div>

            <!-- Статистика -->
            <div class="stats-cards">
                <div class="stat-card-small">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Всего</p>
                </div>
                <div class="stat-card-small">
                    <h3><?php echo $stats['pending']; ?></h3>
                    <p>Ожидают</p>
                </div>
                <div class="stat-card-small">
                    <h3><?php echo $stats['confirmed']; ?></h3>
                    <p>Подтверждено</p>
                </div>
                <div class="stat-card-small">
                    <h3><?php echo $stats['completed']; ?></h3>
                    <p>Выполнено</p>
                </div>
                <div class="stat-card-small">
                    <h3><?php echo $stats['cancelled']; ?></h3>
                    <p>Отменено</p>
                </div>
            </div>

            <!-- Таблица записей -->
            <section class="section">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <?php if (isAdmin()): ?>
                                    <th>Мастер</th>
                                <?php endif; ?>
                                <th>Клиент</th>
                                <th>Телефон</th>
                                <th>Услуга</th>
                                <th>Дата и время</th>
                                <th>Цена</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($appointments) > 0): ?>
                                <?php foreach ($appointments as $appointment): 
                                    // Определяем, может ли пользователь менять статус
                                    $can_change_status = false;
                                    if (isAdmin()) {
                                        $can_change_status = true;
                                    } elseif ($user_role === 'master' && $appointment['master_id'] == $user_id) {
                                        $can_change_status = true;
                                    } elseif ($user_role === 'client' && $appointment['client_id'] == $user_id) {
                                        // Клиент может только отменять свои записи
                                        $can_change_status = true;
                                    }
                                    
                                    $status_texts = [
                                        'pending' => 'Ожидает',
                                        'confirmed' => 'Подтверждена',
                                        'completed' => 'Выполнена',
                                        'cancelled' => 'Отменена'
                                    ];
                                ?>
                                <tr>
                                    <td>#<?php echo str_pad($appointment['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <?php if (isAdmin()): ?>
                                        <td><?php echo htmlspecialchars($appointment['master_name'] ?? 'Не указан'); ?></td>
                                    <?php endif; ?>
                                    <td><?php echo htmlspecialchars($appointment['client_name'] ?? 'Не указан'); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['client_phone'] ?? 'Не указан'); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['service_name'] ?? 'Не указана'); ?></td>
                                    <td>
                                        <?php 
                                        if (!empty($appointment['appointment_date'])) {
                                            echo htmlspecialchars(date('d.m.Y H:i', strtotime($appointment['appointment_date'])));
                                        } else {
                                            echo 'Не указано';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo number_format($appointment['price'] ?? 0, 0, ',', ' '); ?> ₽</td>
                                    <td>
                                        <?php if ($can_change_status): ?>
                                            <form class="status-update-form" method="POST" action="">
                                                <input type="hidden" name="booking_id" value="<?php echo $appointment['id']; ?>">
                                                <select name="status" class="status-select status-<?php echo $appointment['status']; ?>" 
                                                        onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $appointment['status'] == 'pending' ? 'selected' : ''; ?>>Ожидает</option>
                                                    <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Подтверждена</option>
                                                    <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Выполнена</option>
                                                    <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Отменена</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                            
                                            <!-- Быстрые кнопки изменения статуса -->
                                            <div style="margin-top: 5px;">
                                                <?php if ($appointment['status'] != 'pending'): ?>
                                                    <button class="quick-status-btn btn-pending" onclick="quickUpdateStatus(<?php echo $appointment['id']; ?>, 'pending')">
                                                        Ожидает
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($appointment['status'] != 'confirmed'): ?>
                                                    <button class="quick-status-btn btn-confirmed" onclick="quickUpdateStatus(<?php echo $appointment['id']; ?>, 'confirmed')">
                                                        Подтвердить
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($appointment['status'] != 'completed'): ?>
                                                    <button class="quick-status-btn btn-completed" onclick="quickUpdateStatus(<?php echo $appointment['id']; ?>, 'completed')">
                                                        Выполнено
                                                    </button>
                                                <?php endif; ?>
                                                <?php if ($appointment['status'] != 'cancelled'): ?>
                                                    <button class="quick-status-btn btn-cancelled" onclick="quickUpdateStatus(<?php echo $appointment['id']; ?>, 'cancelled')">
                                                        Отмена
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="status-badge status-<?php echo htmlspecialchars($appointment['status']); ?>">
                                                <?php echo $status_texts[$appointment['status']] ?? $appointment['status']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action" onclick="viewBooking(<?php echo $appointment['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($user_role !== 'client'): ?>
                                                <button class="btn-action" onclick="editBooking(<?php echo $appointment['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn-action btn-danger" onclick="deleteBooking(<?php echo $appointment['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo isAdmin() ? 9 : 8; ?>" class="no-data">
                                        <i class="fas fa-calendar-times"></i>
                                        <p>Записи не найдены</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- Модальное окно просмотра записи -->
    <div class="modal" id="viewBookingModal">
        <div class="modal-content" style="max-width: 700px;">
            <button class="close-modal" onclick="closeModal('viewBookingModal')">&times;</button>
            <h2><i class="fas fa-calendar-check"></i> Детали записи</h2>
            <div id="bookingDetails"></div>
        </div>
    </div>

    <script>
    // Функция быстрого обновления статуса
    function quickUpdateStatus(bookingId, newStatus) {
        if (confirm('Изменить статус записи?')) {
            const formData = new FormData();
            formData.append('booking_id', bookingId);
            formData.append('status', newStatus);
            formData.append('update_status', '1');
            
            fetch('bookings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(() => {
                location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при изменении статуса');
            });
        }
    }
    
    // Функции для работы с модальными окнами
    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'flex';
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Функция просмотра деталей записи
    function viewBooking(bookingId) {
        fetch('ajax/get_booking_details.php?id=' + bookingId)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const booking = data.booking;
                    let html = `
                        <div class="booking-details">
                            <div class="detail-row">
                                <strong>ID записи:</strong> #${booking.id.toString().padStart(6, '0')}
                            </div>
                            <div class="detail-row">
                                <strong>Клиент:</strong> ${booking.client_name || 'Не указан'}
                            </div>
                            <div class="detail-row">
                                <strong>Телефон:</strong> ${booking.client_phone || 'Не указан'}
                            </div>
                            <div class="detail-row">
                                <strong>Услуга:</strong> ${booking.service_name || 'Не указана'}
                            </div>
                            <div class="detail-row">
                                <strong>Мастер:</strong> ${booking.master_name || 'Не указан'}
                            </div>
                            <div class="detail-row">
                                <strong>Дата и время:</strong> ${booking.appointment_date ? new Date(booking.appointment_date).toLocaleString('ru-RU') : 'Не указано'}
                            </div>
                            <div class="detail-row">
                                <strong>Стоимость:</strong> ${booking.price ? parseInt(booking.price).toLocaleString('ru-RU') + ' ₽' : 'Не указана'}
                            </div>
                            <div class="detail-row">
                                <strong>Статус:</strong> 
                                <span class="status-badge status-${booking.status}">
                                    ${booking.status === 'pending' ? 'Ожидает' : 
                                      booking.status === 'confirmed' ? 'Подтверждена' : 
                                      booking.status === 'completed' ? 'Выполнена' : 
                                      booking.status === 'cancelled' ? 'Отменена' : booking.status}
                                </span>
                            </div>
                            <div class="detail-row">
                                <strong>Комментарий:</strong> ${booking.comments || 'Нет комментария'}
                            </div>
                            ${booking.notes ? `<div class="detail-row">
                                <strong>Примечание мастера:</strong> ${booking.notes}
                            </div>` : ''}
                            <div class="detail-row">
                                <strong>Дата создания:</strong> ${new Date(booking.created_at).toLocaleString('ru-RU')}
                            </div>
                        </div>
                    `;
                    document.getElementById('bookingDetails').innerHTML = html;
                    openModal('viewBookingModal');
                } else {
                    alert(data.message || 'Ошибка загрузки данных');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при загрузке данных');
            });
    }
    
    // Функция редактирования записи
    function editBooking(bookingId) {
        alert('Функция редактирования в разработке. ID записи: ' + bookingId);
    }
    
    // Функция удаления записи
    function deleteBooking(bookingId) {
        if (confirm('ВНИМАНИЕ! Вы уверены, что хотите УДАЛИТЬ эту запись? Это действие необратимо!')) {
            alert('Функция удаления в разработке. ID записи: ' + bookingId);
        }
    }
    
    // Функция экспорта в Excel
    function exportToExcel() {
        alert('Функция экспорта в разработке');
    }
    
    // Закрытие модальных окон при клике вне их
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
    
    // Закрытие модальных окон при нажатии ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                modal.style.display = 'none';
            });
        }
    });
    
    // Обновляем стиль выпадающего списка при загрузке страницы
    document.addEventListener('DOMContentLoaded', function() {
        const statusSelects = document.querySelectorAll('.status-select');
        statusSelects.forEach(select => {
            // При изменении статуса обновляем класс
            select.addEventListener('change', function() {
                const status = this.value;
                this.className = 'status-select status-' + status;
            });
        });
    });
    </script>
</body>
</html>