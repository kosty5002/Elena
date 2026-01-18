<?php
require_once 'config.php';
require_once 'includes/auth_check.php';

if (!isLoggedIn() || !isMaster()) {
    header("Location: login.php");
    exit();
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Получаем расписание на ближайшие 7 дней
$start_date = date('Y-m-d');
$end_date = date('Y-m-d', strtotime('+7 days'));

$stmt = $pdo->prepare("
    SELECT 
        b.*,
        s.name as service_name,
        s.duration,
        s.price,
        u.name as master_name,
        DATE_FORMAT(b.booking_date, '%W') as day_name
    FROM bookings b
    LEFT JOIN services s ON b.service_id = s.id
    LEFT JOIN users u ON b.master_id = u.id
    WHERE b.master_id = ?
    AND b.booking_date BETWEEN ? AND ?
    AND b.status IN ('confirmed', 'pending')
    ORDER BY b.booking_date, b.booking_time
");
$stmt->execute([$user_id, $start_date, $end_date]);
$bookings = $stmt->fetchAll();

// Группируем по дням
$schedule_by_day = [];
foreach ($bookings as $booking) {
    $date = $booking['booking_date'];
    if (!isset($schedule_by_day[$date])) {
        $schedule_by_day[$date] = [];
    }
    $schedule_by_day[$date][] = $booking;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мое расписание - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .schedule-days {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .day-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .day-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f5e6f0;
        }
        
        .date-info {
            text-align: center;
        }
        
        .date-day {
            font-size: 1.8rem;
            font-weight: bold;
            color: #6d466b;
        }
        
        .date-month {
            color: #888;
            text-transform: lowercase;
        }
        
        .day-name {
            font-size: 1.1rem;
            color: #666;
        }
        
        .booking-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .booking-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #b76e94;
        }
        
        .booking-item.pending {
            border-left-color: #ffc107;
            background: #fff9e6;
        }
        
        .booking-item.completed {
            border-left-color: #28a745;
            background: #e8f5e9;
        }
        
        .booking-time {
            font-weight: bold;
            color: #6d466b;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .booking-client {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .booking-service {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }
        
        .booking-phone {
            color: #888;
            font-size: 0.85rem;
            margin-bottom: 10px;
        }
        
        .booking-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .status-confirmed {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .no-bookings {
            text-align: center;
            padding: 30px;
            color: #888;
            font-style: italic;
        }
        
        .day-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 0.9rem;
            color: #666;
        }
        
        .today-indicator {
            background: #b76e94;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            margin-left: 10px;
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <?php include 'includes/master_sidebar.php'; ?>

        <main class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-calendar-day"></i> Мое расписание</h1>
                <div class="header-actions">
                    <span><?php echo date('d.m.Y'); ?> - <?php echo date('d.m.Y', strtotime('+7 days')); ?></span>
                </div>
            </header>

            <section class="section">
                <h2>Ближайшие записи</h2>
                <p>Ваше расписание на ближайшую неделю. Всего записей: <?php echo count($bookings); ?></p>
                
                <div class="schedule-days">
                    <?php
                    $today = date('Y-m-d');
                    for ($i = 0; $i < 7; $i++):
                        $date = date('Y-m-d', strtotime("+$i days"));
                        $day_name_russian = [
                            'Monday' => 'Понедельник',
                            'Tuesday' => 'Вторник',
                            'Wednesday' => 'Среда',
                            'Thursday' => 'Четверг',
                            'Friday' => 'Пятница',
                            'Saturday' => 'Суббота',
                            'Sunday' => 'Воскресенье'
                        ];
                        $day_name_eng = date('l', strtotime($date));
                        $day_name = $day_name_russian[$day_name_eng] ?? $day_name_eng;
                        
                        $day_bookings = $schedule_by_day[$date] ?? [];
                        $booking_count = count($day_bookings);
                        $total_duration = 0;
                        $total_income = 0;
                    ?>
                    <div class="day-card">
                        <div class="day-header">
                            <div class="date-info">
                                <div class="date-day"><?php echo date('d', strtotime($date)); ?></div>
                                <div class="date-month"><?php echo date('M', strtotime($date)); ?></div>
                            </div>
                            <div class="day-name">
                                <?php echo $day_name; ?>
                                <?php if ($date === $today): ?>
                                    <span class="today-indicator">Сегодня</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="booking-list">
                            <?php if ($booking_count > 0): ?>
                                <?php foreach ($day_bookings as $booking): 
                                    $total_duration += $booking['duration'];
                                    $total_income += $booking['price'];
                                ?>
                                <div class="booking-item <?php echo $booking['status']; ?>">
                                    <div class="booking-time">
                                        <span><?php echo date('H:i', strtotime($booking['booking_time'])); ?></span>
                                        <span class="booking-status status-<?php echo $booking['status']; ?>">
                                            <?php 
                                            $status_text = [
                                                'pending' => 'Ожидает',
                                                'confirmed' => 'Подтверждена',
                                                'completed' => 'Выполнена'
                                            ];
                                            echo $status_text[$booking['status']] ?? $booking['status'];
                                            ?>
                                        </span>
                                    </div>
                                    <div class="booking-client">
                                        <?php echo htmlspecialchars($booking['client_name']); ?>
                                    </div>
                                    <div class="booking-service">
                                        <?php echo htmlspecialchars($booking['service_name']); ?>
                                    </div>
                                    <div class="booking-phone">
                                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($booking['client_phone']); ?>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                                        <span><?php echo floor($booking['duration']/60); ?>ч <?php echo $booking['duration']%60; ?>мин</span>
                                        <span><?php echo number_format($booking['price'], 0, ',', ' '); ?> ₽</span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-bookings">
                                    <i class="fas fa-coffee" style="font-size: 2rem; margin-bottom: 10px;"></i>
                                    <p>Нет записей на этот день</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($booking_count > 0): ?>
                            <div class="day-stats">
                                <span><?php echo $booking_count; ?> записей</span>
                                <span><?php echo floor($total_duration/60); ?>ч <?php echo $total_duration%60; ?>мин</span>
                                <span><?php echo number_format($total_income, 0, ',', ' '); ?> ₽</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </section>
        </main>
    </div>
</body>
</html>