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

// Получаем расписание мастера
$stmt = $pdo->prepare("
    SELECT * FROM working_hours 
    WHERE master_id = ? 
    ORDER BY day_of_week
");
$stmt->execute([$user_id]);
$working_hours = $stmt->fetchAll();

// Преобразуем в удобный формат
$schedule = [];
foreach ($working_hours as $day) {
    $schedule[$day['day_of_week']] = $day;
}

// Получаем выходные дни
$stmt = $pdo->prepare("
    SELECT * FROM holidays 
    WHERE master_id = ? 
    OR master_id IS NULL
    ORDER BY holiday_date
");
$stmt->execute([$user_id]);
$holidays = $stmt->fetchAll();

// Обработка формы изменения расписания
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Если отправлена форма со всеми днями
    if (isset($_POST['save_all'])) {
        // Обновляем все дни
        $days_data = $_POST['days'] ?? [];
        
        foreach ($days_data as $day_num => $day_info) {
            $is_working = isset($day_info['is_working']) ? 1 : 0;
            $start_time = $day_info['start_time'] ?? '10:00';
            $end_time = $day_info['end_time'] ?? '20:00';
            $break_start = $day_info['break_start'] ?? null;
            $break_end = $day_info['break_end'] ?? null;
            
            if (isset($schedule[$day_num])) {
                // Обновляем существующее расписание
                $stmt = $pdo->prepare("
                    UPDATE working_hours 
                    SET is_working = ?, start_time = ?, end_time = ?, 
                        break_start = ?, break_end = ?, updated_at = NOW()
                    WHERE master_id = ? AND day_of_week = ?
                ");
                $stmt->execute([
                    $is_working, $start_time, $end_time, 
                    $break_start, $break_end, $user_id, $day_num
                ]);
            } else {
                // Добавляем новое расписание
                $stmt = $pdo->prepare("
                    INSERT INTO working_hours 
                    (master_id, day_of_week, start_time, end_time, break_start, break_end, is_working)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $user_id, $day_num, $start_time, $end_time, 
                    $break_start, $break_end, $is_working
                ]);
            }
        }
        
        header("Location: schedule.php?success=1");
        exit();
    }
    // Если сохранен один день (старая версия)
    elseif (isset($_POST['save_day'])) {
        $day_of_week = (int)$_POST['save_day'];
        $is_working = isset($_POST['is_working']) ? 1 : 0;
        $start_time = $_POST['start_time'] ?? '10:00';
        $end_time = $_POST['end_time'] ?? '20:00';
        $break_start = $_POST['break_start'] ?? null;
        $break_end = $_POST['break_end'] ?? null;
        
        if (isset($schedule[$day_of_week])) {
            // Обновляем существующее расписание
            $stmt = $pdo->prepare("
                UPDATE working_hours 
                SET is_working = ?, start_time = ?, end_time = ?, 
                    break_start = ?, break_end = ?, updated_at = NOW()
                WHERE master_id = ? AND day_of_week = ?
            ");
            $stmt->execute([
                $is_working, $start_time, $end_time, 
                $break_start, $break_end, $user_id, $day_of_week
            ]);
        } else {
            // Добавляем новое расписание
            $stmt = $pdo->prepare("
                INSERT INTO working_hours 
                (master_id, day_of_week, start_time, end_time, break_start, break_end, is_working)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $user_id, $day_of_week, $start_time, $end_time, 
                $break_start, $break_end, $is_working
            ]);
        }
        
        header("Location: schedule.php?success=1&day=" . $day_of_week);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Расписание - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
    <link rel="stylesheet" href="CSS/schedule.css">
    <style>
        .status-working { color: #4caf50; font-weight: 600; }
        .status-off { color: #f44336; font-weight: 600; }
        .switch { position: relative; display: inline-block; width: 50px; height: 24px; margin-right: 10px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px; }
        .slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #4caf50; }
        input:checked + .slider:before { transform: translateX(26px); }
        .working-toggle { display: flex; align-items: center; margin-bottom: 15px; }
        .time-group { margin-bottom: 10px; }
        .time-group label { display: block; margin-bottom: 5px; font-size: 0.9rem; color: #666; }
        .time-group input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .break-section { margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.9rem; }
        .save-btn { background: #4caf50; color: white; }
        .save-all-btn { background: #2196f3; color: white; padding: 12px 24px; font-size: 1rem; margin-top: 20px; }
        .save-all-btn:hover { background: #1976d2; }
        .save-btn:hover { background: #45a049; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php if ($user_role === 'admin'): ?>
            <?php include 'includes/admin_sidebar.php'; ?>
        <?php else: ?>
            <?php include 'includes/master_sidebar.php'; ?>
        <?php endif; ?>

        <main class="main-content">
            <header class="main-header">
                <h1><i class="fas fa-clock"></i> Мое расписание</h1>
                <div class="header-actions">
                    <span><?php echo date('d.m.Y'); ?></span>
                </div>
            </header>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success" style="background: #e8f5e9; color: #388e3c; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c8e6c9;">
                    <i class="fas fa-check-circle"></i> Расписание успешно обновлено!
                </div>
            <?php endif; ?>

            <section class="section">
                <h2>Настройка рабочего графика</h2>
                <p>Установите ваши рабочие часы для каждого дня недели. Клиенты смогут записываться только в указанное время.</p>
                
                <form method="POST" action="" id="schedule-form">
                    <div class="days-of-week">
                        <?php
                        $days = [
                            1 => ['name' => 'Понедельник', 'class' => ''],
                            2 => ['name' => 'Вторник', 'class' => ''],
                            3 => ['name' => 'Среда', 'class' => ''],
                            4 => ['name' => 'Четверг', 'class' => ''],
                            5 => ['name' => 'Пятница', 'class' => ''],
                            6 => ['name' => 'Суббота', 'class' => 'weekend'],
                            0 => ['name' => 'Воскресенье', 'class' => 'weekend']
                        ];
                        
                        foreach ($days as $day_num => $day_info):
                            $day_data = $schedule[$day_num] ?? null;
                            $is_working = $day_data ? $day_data['is_working'] : ($day_num >= 1 && $day_num <= 5);
                            $start_time = $day_data ? substr($day_data['start_time'], 0, 5) : '10:00';
                            $end_time = $day_data ? substr($day_data['end_time'], 0, 5) : '20:00';
                            $break_start = $day_data && $day_data['break_start'] ? substr($day_data['break_start'], 0, 5) : '14:00';
                            $break_end = $day_data && $day_data['break_end'] ? substr($day_data['break_end'], 0, 5) : '15:00';
                        ?>
                        <div class="day-card <?php echo $day_info['class']; ?>" id="day-<?php echo $day_num; ?>">
                            <h3>
                                <span class="day-name"><?php echo $day_info['name']; ?></span>
                                <span class="day-status <?php echo $is_working ? 'status-working' : 'status-off'; ?>">
                                    <?php echo $is_working ? 'Рабочий день' : 'Выходной'; ?>
                                </span>
                            </h3>
                            
                            <div class="working-toggle">
                                <label class="switch">
                                    <input type="checkbox" 
                                           name="days[<?php echo $day_num; ?>][is_working]" 
                                           value="1" 
                                           <?php echo $is_working ? 'checked' : ''; ?>
                                           class="day-toggle"
                                           data-day="<?php echo $day_num; ?>">
                                    <span class="slider"></span>
                                </label>
                                <span>Рабочий день</span>
                            </div>
                            
                            <div class="time-inputs" id="time-inputs-<?php echo $day_num; ?>">
                                <div class="time-group">
                                    <label>Начало работы</label>
                                    <input type="time" 
                                           name="days[<?php echo $day_num; ?>][start_time]" 
                                           value="<?php echo $start_time; ?>"
                                           <?php echo !$is_working ? 'disabled' : ''; ?>
                                           class="time-input">
                                </div>
                                
                                <div class="time-group">
                                    <label>Окончание работы</label>
                                    <input type="time" 
                                           name="days[<?php echo $day_num; ?>][end_time]" 
                                           value="<?php echo $end_time; ?>"
                                           <?php echo !$is_working ? 'disabled' : ''; ?>
                                           class="time-input">
                                </div>
                            </div>
                            
                            <div class="break-section">
                                <h4>Перерыв</h4>
                                <div class="time-inputs">
                                    <div class="time-group">
                                        <label>Начало перерыва</label>
                                        <input type="time" 
                                               name="days[<?php echo $day_num; ?>][break_start]" 
                                               value="<?php echo $break_start; ?>"
                                               <?php echo !$is_working ? 'disabled' : ''; ?>
                                               class="time-input">
                                    </div>
                                    
                                    <div class="time-group">
                                        <label>Окончание перерыва</label>
                                        <input type="time" 
                                               name="days[<?php echo $day_num; ?>][break_end]" 
                                               value="<?php echo $break_end; ?>"
                                               <?php echo !$is_working ? 'disabled' : ''; ?>
                                               class="time-input">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn save-btn" name="save_day" value="<?php echo $day_num; ?>">
                                <i class="fas fa-save"></i> Сохранить день
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div style="text-align: center; margin-top: 30px;">
                        <button type="submit" class="btn save-all-btn" name="save_all" value="1">
                            <i class="fas fa-save"></i> Сохранить все изменения
                        </button>
                    </div>
                </form>
            </section>

            <section class="section">
                <h2><i class="fas fa-calendar-times"></i> Выходные и праздничные дни</h2>
                
                <div class="holidays-list">
                    <?php if (count($holidays) > 0): ?>
                        <?php foreach ($holidays as $holiday): ?>
                            <div class="holiday-item">
                                <div>
                                    <div class="holiday-date">
                                        <?php echo date('d.m.Y', strtotime($holiday['holiday_date'])); ?>
                                        <?php if ($holiday['is_recurring']): ?>
                                            <span style="color: #666; font-size: 0.8rem;">(ежегодно)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="holiday-description">
                                        <?php echo htmlspecialchars($holiday['description']); ?>
                                        <?php if ($holiday['master_id'] === null): ?>
                                            <span style="color: #999; font-size: 0.8rem;"> (общий выходной)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #666; padding: 20px;">
                            Нет запланированных выходных дней
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Функция переключения состояния дня
            function toggleDayTime(checkbox, dayNum) {
                const dayInputs = document.querySelectorAll(`#day-${dayNum} .time-input`);
                const dayStatus = document.querySelector(`#day-${dayNum} .day-status`);
                
                if (checkbox.checked) {
                    dayInputs.forEach(input => input.disabled = false);
                    dayStatus.textContent = 'Рабочий день';
                    dayStatus.className = 'day-status status-working';
                } else {
                    dayInputs.forEach(input => input.disabled = true);
                    dayStatus.textContent = 'Выходной';
                    dayStatus.className = 'day-status status-off';
                }
            }
            
            // Назначаем обработчики на все переключатели
            document.querySelectorAll('.day-toggle').forEach(checkbox => {
                const dayNum = checkbox.getAttribute('data-day');
                checkbox.addEventListener('change', function() {
                    toggleDayTime(this, dayNum);
                });
            });
            
            // Валидация времени
            document.querySelectorAll('.time-input').forEach(input => {
                input.addEventListener('change', function() {
                    const name = this.name;
                    if (name.includes('start_time') || name.includes('break_start')) {
                        validateTimeOrder(this);
                    }
                });
            });
            
            function validateTimeOrder(startInput) {
                const dayNum = startInput.name.match(/\[(\d+)\]/)[1];
                const startValue = startInput.value;
                
                if (startInput.name.includes('start_time')) {
                    const endInput = document.querySelector(`input[name="days[${dayNum}][end_time]"]`);
                    if (endInput.value && startValue >= endInput.value) {
                        alert('Время начала работы должно быть раньше времени окончания');
                        startInput.value = '';
                    }
                } else if (startInput.name.includes('break_start')) {
                    const endInput = document.querySelector(`input[name="days[${dayNum}][break_end]"]`);
                    if (endInput.value && startValue >= endInput.value) {
                        alert('Время начала перерыва должно быть раньше времени окончания');
                        startInput.value = '';
                    }
                }
            }
        });
    </script>
</body>
</html>