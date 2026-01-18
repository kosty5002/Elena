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

// Получаем список мастеров (для админа)
$masters = [];
if (isAdmin()) {
    $masters_sql = "SELECT id, name FROM users WHERE role = 'master' ORDER BY name";
    $masters_stmt = $pdo->query($masters_sql);
    $masters = $masters_stmt->fetchAll();
}

// Получаем список услуг
$services_sql = "SELECT id, name, price, duration FROM services WHERE is_active = 1 ORDER BY name";
$services_stmt = $pdo->query($services_sql);
$services = $services_stmt->fetchAll();

// Обработка формы
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Валидация и очистка данных
    $client_name = trim($_POST['client_name'] ?? '');
    $client_phone = trim($_POST['client_phone'] ?? '');
    $client_email = trim($_POST['client_email'] ?? '');
    $service_id = intval($_POST['service_id'] ?? 0);
    $booking_date = trim($_POST['booking_date'] ?? '');
    $booking_time = trim($_POST['booking_time'] ?? '');
    $master_id = intval($_POST['master_id'] ?? ($user_role === 'master' ? $user_id : 0));
    $notes = trim($_POST['notes'] ?? '');
    
    // Проверка обязательных полей
    if (empty($client_name)) {
        $errors['client_name'] = 'Введите имя клиента';
    }
    
    if (empty($client_phone)) {
        $errors['client_phone'] = 'Введите телефон клиента';
    } elseif (!preg_match('/^[\d\s\-\+\(\)]{10,20}$/', $client_phone)) {
        $errors['client_phone'] = 'Введите корректный номер телефона';
    }
    
    if (empty($service_id)) {
        $errors['service_id'] = 'Выберите услугу';
    }
    
    if (empty($booking_date)) {
        $errors['booking_date'] = 'Выберите дату записи';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) {
        $errors['booking_date'] = 'Неверный формат даты';
    } elseif (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
        $errors['booking_date'] = 'Дата не может быть в прошлом';
    }
    
    if (empty($booking_time)) {
        $errors['booking_time'] = 'Выберите время записи';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $booking_time)) {
        $errors['booking_time'] = 'Неверный формат времени';
    }
    
    if (isAdmin() && empty($master_id)) {
        $errors['master_id'] = 'Выберите мастера';
    }
    
    // Проверка email если указан
    if (!empty($client_email) && !filter_var($client_email, FILTER_VALIDATE_EMAIL)) {
        $errors['client_email'] = 'Введите корректный email';
    }
    
    // Проверка доступности времени
    if (empty($errors)) {
        $check_sql = "SELECT COUNT(*) as count FROM bookings 
                     WHERE master_id = ? 
                     AND booking_date = ? 
                     AND booking_time = ? 
                     AND status NOT IN ('cancelled')";
        
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$master_id, $booking_date, $booking_time]);
        $booking_count = $check_stmt->fetch()['count'];
        
        if ($booking_count > 0) {
            $errors['booking_time'] = 'Это время уже занято. Выберите другое время.';
        }
    }
    
    // Если ошибок нет, создаем запись
    if (empty($errors)) {
        try {
            // Получаем информацию об услуге для цены
            $service_sql = "SELECT price, duration FROM services WHERE id = ?";
            $service_stmt = $pdo->prepare($service_sql);
            $service_stmt->execute([$service_id]);
            $service = $service_stmt->fetch();
            
            $price = $service['price'] ?? 0;
            $duration = $service['duration'] ?? 60;
            
            // Вставляем запись
            $insert_sql = "INSERT INTO bookings (
                client_name, client_phone, client_email, 
                master_id, service_id, booking_date, booking_time,
                price, duration, notes, status, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())";
            
            $insert_stmt = $pdo->prepare($insert_sql);
            $insert_stmt->execute([
                $client_name,
                $client_phone,
                $client_email,
                $master_id,
                $service_id,
                $booking_date,
                $booking_time,
                $price,
                $duration,
                $notes
            ]);
            
            $booking_id = $pdo->lastInsertId();
            $success = true;
            
            // Можно отправить уведомление клиенту
            if (!empty($client_email) || !empty($client_phone)) {
                // Здесь можно добавить отправку email или SMS уведомления
            }
            
            // Перенаправляем на страницу записей или показываем успех
            if (isset($_POST['redirect']) && $_POST['redirect'] === 'list') {
                header("Location: bookings.php?success=1");
                exit();
            }
            
        } catch (Exception $e) {
            $errors['general'] = 'Ошибка при создании записи: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новая запись - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
    <style>
        :root {
            --primary-color: #6d466b;
            --secondary-color: #b49fcc;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --light-bg: #f8f9fa;
            --border-radius: 8px;
            --box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }
        
        .page-header {
            background: white;
            padding: 25px 30px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            box-shadow: var(--box-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-header h1 {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: var(--border-radius);
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .back-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            max-width: 900px;
            margin: 0 auto;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee;
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .section-title {
            color: var(--primary-color);
            font-size: 1.3rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
        }
        
        .form-group.full-width {
            flex: 100%;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-color);
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .form-group .required::after {
            content: '*';
            color: var(--danger-color);
            margin-left: 4px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(109, 70, 107, 0.1);
        }
        
        .form-group input.error,
        .form-group select.error,
        .form-group textarea.error {
            border-color: var(--danger-color);
        }
        
        .error-message {
            color: var(--danger-color);
            font-size: 0.85rem;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 40px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a3a58;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(109, 70, 107, 0.2);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: var(--success-color);
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: var(--border-radius);
            margin-bottom: 25px;
            border-left: 4px solid var(--success-color);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .success-message i {
            font-size: 1.5rem;
        }
        
        .success-message h3 {
            margin: 0 0 5px 0;
        }
        
        .success-message p {
            margin: 0;
        }
        
        .success-actions {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .booking-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: var(--border-radius);
            margin-top: 20px;
        }
        
        .booking-info h4 {
            margin-top: 0;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            text-align: right;
        }
        
        .time-slots {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .time-slot {
            padding: 10px;
            text-align: center;
            border: 2px solid #e0e0e0;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
        }
        
        .time-slot:hover {
            border-color: var(--primary-color);
            background: rgba(109, 70, 107, 0.05);
        }
        
        .time-slot.selected {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .time-slot.occupied {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        .available-slots {
            margin-top: 20px;
            padding: 15px;
            background: #e7f3fe;
            border-radius: var(--border-radius);
            border-left: 4px solid var(--info-color);
        }
        
        .available-slots h5 {
            margin-top: 0;
            color: #0c5460;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .form-row {
                flex-direction: column;
            }
            
            .form-group {
                min-width: 100%;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .success-actions {
                flex-direction: column;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 1.5rem;
            }
            
            .form-container {
                padding: 15px;
            }
            
            .section-title {
                font-size: 1.1rem;
            }
            
            .time-slots {
                grid-template-columns: repeat(3, 1fr);
            }
        }
    </style>
</head>
<body>
        <?php include 'includes/admin_header.php'; ?>

    <div class="dashboard-container">
        <?php include isAdmin() ? 'includes/admin_sidebar.php' : 'includes/master_sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-calendar-plus"></i> Новая запись</h1>
                <a href="bookings.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Назад к списку
                </a>
            </div>

            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <h3>Запись успешно создана!</h3>
                        <p>Запись #<?= str_pad($booking_id, 6, '0', STR_PAD_LEFT) ?> была добавлена в систему.</p>
                        
                        <div class="booking-info">
                            <h4>Информация о записи:</h4>
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">Клиент:</span>
                                    <span class="info-value"><?= htmlspecialchars($client_name) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Телефон:</span>
                                    <span class="info-value"><?= htmlspecialchars($client_phone) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Дата:</span>
                                    <span class="info-value"><?= date('d.m.Y', strtotime($booking_date)) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Время:</span>
                                    <span class="info-value"><?= date('H:i', strtotime($booking_time)) ?></span>
                                </div>
                                <?php if (!empty($service_id)): 
                                    $service_name = '';
                                    foreach ($services as $s) {
                                        if ($s['id'] == $service_id) {
                                            $service_name = $s['name'];
                                            break;
                                        }
                                    }
                                ?>
                                <div class="info-item">
                                    <span class="info-label">Услуга:</span>
                                    <span class="info-value"><?= htmlspecialchars($service_name) ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="success-actions">
                            <a href="add_booking.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Создать еще запись
                            </a>
                            <a href="bookings.php" class="btn btn-secondary">
                                <i class="fas fa-list"></i> К списку записей
                            </a>
                            <?php if (isset($booking_id)): ?>
                            <a href="view_booking.php?id=<?= $booking_id ?>" class="btn btn-success">
                                <i class="fas fa-eye"></i> Просмотреть запись
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" action="" id="bookingForm" class="form-container">
                    <!-- Секция информации о клиенте -->
                    <div class="form-section">
                        <h2 class="section-title"><i class="fas fa-user"></i> Информация о клиенте</h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="client_name" class="required">Имя клиента</label>
                                <input type="text" 
                                       id="client_name" 
                                       name="client_name" 
                                       value="<?= htmlspecialchars($_POST['client_name'] ?? '') ?>"
                                       placeholder="Введите имя клиента"
                                       <?= isset($errors['client_name']) ? 'class="error"' : '' ?>>
                                <?php if (isset($errors['client_name'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['client_name'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="client_phone" class="required">Телефон</label>
                                <input type="tel" 
                                       id="client_phone" 
                                       name="client_phone" 
                                       value="<?= htmlspecialchars($_POST['client_phone'] ?? '') ?>"
                                       placeholder="+7 (XXX) XXX-XX-XX"
                                       <?= isset($errors['client_phone']) ? 'class="error"' : '' ?>>
                                <?php if (isset($errors['client_phone'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['client_phone'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="client_email">Email</label>
                                <input type="email" 
                                       id="client_email" 
                                       name="client_email" 
                                       value="<?= htmlspecialchars($_POST['client_email'] ?? '') ?>"
                                       placeholder="client@example.com"
                                       <?= isset($errors['client_email']) ? 'class="error"' : '' ?>>
                                <?php if (isset($errors['client_email'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['client_email'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Секция выбора услуги и мастера -->
                    <div class="form-section">
                        <h2 class="section-title"><i class="fas fa-cut"></i> Услуга и мастер</h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="service_id" class="required">Услуга</label>
                                <select id="service_id" 
                                        name="service_id" 
                                        <?= isset($errors['service_id']) ? 'class="error"' : '' ?>
                                        onchange="updateServiceDetails()">
                                    <option value="">Выберите услугу</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?= $service['id'] ?>" 
                                                data-price="<?= $service['price'] ?>"
                                                data-duration="<?= $service['duration'] ?>"
                                                <?= (isset($_POST['service_id']) && $_POST['service_id'] == $service['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($service['name']) ?> - <?= number_format($service['price'], 0, ',', ' ') ?> ₽
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['service_id'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['service_id'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isAdmin()): ?>
                            <div class="form-group">
                                <label for="master_id" class="required">Мастер</label>
                                <select id="master_id" 
                                        name="master_id" 
                                        <?= isset($errors['master_id']) ? 'class="error"' : '' ?>>
                                    <option value="">Выберите мастера</option>
                                    <?php foreach ($masters as $master): ?>
                                        <option value="<?= $master['id'] ?>"
                                                <?= (isset($_POST['master_id']) && $_POST['master_id'] == $master['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($master['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['master_id'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['master_id'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                                <input type="hidden" name="master_id" value="<?= $user_id ?>">
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Цена услуги</label>
                                <input type="text" id="service_price_display" readonly class="price-display">
                                <input type="hidden" id="service_price" name="price">
                            </div>
                            
                            <div class="form-group">
                                <label>Длительность</label>
                                <input type="text" id="service_duration_display" readonly class="duration-display">
                                <input type="hidden" id="service_duration" name="duration">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Секция выбора даты и времени -->
                    <div class="form-section">
                        <h2 class="section-title"><i class="fas fa-clock"></i> Дата и время</h2>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="booking_date" class="required">Дата записи</label>
                                <input type="date" 
                                       id="booking_date" 
                                       name="booking_date" 
                                       value="<?= htmlspecialchars($_POST['booking_date'] ?? date('Y-m-d')) ?>"
                                       min="<?= date('Y-m-d') ?>"
                                       <?= isset($errors['booking_date']) ? 'class="error"' : '' ?>
                                       onchange="loadAvailableTimes()">
                                <?php if (isset($errors['booking_date'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['booking_date'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="booking_time" class="required">Время записи</label>
                                <input type="time" 
                                       id="booking_time" 
                                       name="booking_time" 
                                       value="<?= htmlspecialchars($_POST['booking_time'] ?? '') ?>"
                                       <?= isset($errors['booking_time']) ? 'class="error"' : '' ?>
                                       step="900">
                                <?php if (isset($errors['booking_time'])): ?>
                                    <div class="error-message">
                                        <i class="fas fa-exclamation-circle"></i>
                                        <?= $errors['booking_time'] ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="available-slots" id="availableTimes" style="display: none;">
                                    <h5><i class="fas fa-clock"></i> Свободные слоты:</h5>
                                    <div class="time-slots" id="timeSlots">
                                        <!-- Слоты времени будут загружены через AJAX -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Секция примечаний -->
                    <div class="form-section">
                        <h2 class="section-title"><i class="fas fa-sticky-note"></i> Дополнительно</h2>
                        
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label for="notes">Примечания</label>
                                <textarea id="notes" 
                                          name="notes" 
                                          rows="4"
                                          placeholder="Дополнительная информация, пожелания клиента и т.д."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (isset($errors['general'])): ?>
                        <div class="error-message" style="margin-bottom: 20px;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= $errors['general'] ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Очистить форму
                        </button>
                        <button type="submit" name="redirect" value="list" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить и перейти к списку
                        </button>
                        <button type="submit" name="redirect" value="stay" class="btn btn-success">
                            <i class="fas fa-plus-circle"></i> Сохранить и создать еще
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ru.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script>
        // Инициализация flatpickr для полей даты
        flatpickr('#booking_date', {
            dateFormat: "Y-m-d",
            locale: "ru",
            minDate: "today",
            disableMobile: true
        });
        
        // Инициализация flatpickr для времени
        flatpickr('#booking_time', {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            time_24hr: true,
            minuteIncrement: 15,
            disableMobile: true
        });
        
        // Маска для телефона
        $('#client_phone').on('input', function(e) {
            let value = $(this).val().replace(/\D/g, '');
            if (value.length > 0) {
                if (value[0] === '7' || value[0] === '8') {
                    value = value.substring(1);
                }
                
                let formatted = '+7 (';
                if (value.length > 0) formatted += value.substring(0, 3);
                if (value.length > 3) formatted += ') ' + value.substring(3, 6);
                if (value.length > 6) formatted += '-' + value.substring(6, 8);
                if (value.length > 8) formatted += '-' + value.substring(8, 10);
                
                $(this).val(formatted);
            }
        });
        
        // Обновление информации об услуге
        function updateServiceDetails() {
            const serviceSelect = document.getElementById('service_id');
            const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
            
            if (selectedOption && selectedOption.dataset.price) {
                const price = parseInt(selectedOption.dataset.price);
                const duration = selectedOption.dataset.duration || '60';
                
                document.getElementById('service_price_display').value = price.toLocaleString('ru-RU') + ' ₽';
                document.getElementById('service_price').value = price;
                document.getElementById('service_duration_display').value = duration + ' минут';
                document.getElementById('service_duration').value = duration;
                
                // Загружаем доступные времена при выборе услуги
                loadAvailableTimes();
            } else {
                document.getElementById('service_price_display').value = '';
                document.getElementById('service_price').value = '';
                document.getElementById('service_duration_display').value = '';
                document.getElementById('service_duration').value = '';
            }
        }
        
        // Загрузка доступных временных слотов
        function loadAvailableTimes() {
            const date = document.getElementById('booking_date').value;
            const masterId = document.getElementById('master_id') ? document.getElementById('master_id').value : '<?= $user_id ?>';
            const serviceId = document.getElementById('service_id').value;
            
            if (!date || !serviceId) {
                document.getElementById('availableTimes').style.display = 'none';
                return;
            }
            
            // Показываем загрузку
            document.getElementById('timeSlots').innerHTML = '<div>Загрузка доступных времен...</div>';
            document.getElementById('availableTimes').style.display = 'block';
            
            // Получаем длительность услуги
            const serviceSelect = document.getElementById('service_id');
            const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
            const duration = selectedOption ? parseInt(selectedOption.dataset.duration) || 60 : 60;
            
            // Загружаем занятые времена через AJAX
            $.ajax({
                url: 'get_available_times.php',
                method: 'POST',
                data: {
                    date: date,
                    master_id: masterId,
                    duration: duration
                },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            displayAvailableTimes(data.available_times, data.work_hours);
                        } else {
                            document.getElementById('timeSlots').innerHTML = 
                                '<div class="error-message">' + data.message + '</div>';
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        document.getElementById('timeSlots').innerHTML = 
                            '<div class="error-message">Ошибка загрузки временных слотов</div>';
                    }
                },
                error: function() {
                    document.getElementById('timeSlots').innerHTML = 
                        '<div class="error-message">Ошибка соединения с сервером</div>';
                }
            });
        }
        
        // Отображение доступных временных слотов
        function displayAvailableTimes(availableTimes, workHours) {
            const timeSlotsContainer = document.getElementById('timeSlots');
            timeSlotsContainer.innerHTML = '';
            
            if (!availableTimes || availableTimes.length === 0) {
                timeSlotsContainer.innerHTML = 
                    '<div class="error-message">Нет доступных времен на выбранную дату</div>';
                return;
            }
            
            // Группируем времена по часам для лучшего отображения
            const slotsByHour = {};
            availableTimes.forEach(time => {
                const hour = time.substring(0, 2);
                if (!slotsByHour[hour]) {
                    slotsByHour[hour] = [];
                }
                slotsByHour[hour].push(time);
            });
            
            // Создаем элементы для каждого слота
            Object.keys(slotsByHour).sort().forEach(hour => {
                slotsByHour[hour].forEach(time => {
                    const slot = document.createElement('div');
                    slot.className = 'time-slot';
                    slot.textContent = time;
                    slot.dataset.time = time;
                    
                    slot.addEventListener('click', function() {
                        // Убираем выделение со всех слотов
                        document.querySelectorAll('.time-slot').forEach(s => {
                            s.classList.remove('selected');
                        });
                        
                        // Выделяем выбранный слот
                        this.classList.add('selected');
                        
                        // Устанавливаем время в поле ввода
                        document.getElementById('booking_time').value = time;
                    });
                    
                    timeSlotsContainer.appendChild(slot);
                });
            });
            
            // Показываем рабочее время
            if (workHours) {
                const workHoursInfo = document.createElement('div');
                workHoursInfo.style.marginTop = '10px';
                workHoursInfo.style.fontSize = '0.9em';
                workHoursInfo.style.color = '#666';
                workHoursInfo.innerHTML = `<i class="fas fa-info-circle"></i> Рабочее время: ${workHours.start} - ${workHours.end}`;
                timeSlotsContainer.parentNode.insertBefore(workHoursInfo, timeSlotsContainer.nextSibling);
            }
        }
        
        // Выбор времени при клике на слот
        document.addEventListener('DOMContentLoaded', function() {
            // Инициализируем информацию об услуге при загрузке
            updateServiceDetails();
            
            // Обработка клика на слот времени
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('time-slot') && !e.target.classList.contains('occupied')) {
                    const time = e.target.dataset.time;
                    document.getElementById('booking_time').value = time;
                }
            });
            
            // Валидация формы перед отправкой
            document.getElementById('bookingForm').addEventListener('submit', function(e) {
                const phone = document.getElementById('client_phone').value;
                const phoneDigits = phone.replace(/\D/g, '');
                
                if (phoneDigits.length < 10) {
                    e.preventDefault();
                    alert('Пожалуйста, введите корректный номер телефона (минимум 10 цифр)');
                    document.getElementById('client_phone').focus();
                    return false;
                }
                
                return true;
            });
        });
        
        // Автозаполнение времени при изменении даты или мастера
        document.getElementById('booking_date').addEventListener('change', loadAvailableTimes);
        if (document.getElementById('master_id')) {
            document.getElementById('master_id').addEventListener('change', loadAvailableTimes);
        }
        document.getElementById('service_id').addEventListener('change', loadAvailableTimes);
    </script>
</body>
</html>