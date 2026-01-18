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

// Исправляем запрос для мастеров - убираем проверку status
$masters_stmt = $pdo->prepare("SELECT id, name, specialization, rating, description FROM users WHERE role = 'master'");
$masters_stmt->execute();
$masters = $masters_stmt->fetchAll();

// Исправляем запрос для услуг - убираем проверку status
$services_stmt = $pdo->prepare("SELECT id, name, duration, price, description FROM services");
$services_stmt->execute();
$services = $services_stmt->fetchAll();

// Получаем информацию о клиенте
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

// Обработка формы записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book'])) {
    $master_id = $_POST['master_id'];
    $service_id = $_POST['service_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $notes = trim($_POST['notes']);
    
    // Проверка заполненности полей
    if (empty($master_id) || empty($service_id) || empty($appointment_date) || empty($appointment_time)) {
        $error = "Пожалуйста, заполните все обязательные поля";
    } else {
        // Проверяем, свободно ли время у мастера
        $datetime = $appointment_date . ' ' . $appointment_time . ':00';
        $check_stmt = $pdo->prepare("SELECT id FROM appointments WHERE master_id = ? AND appointment_date = ? AND status != 'cancelled'");
        $check_stmt->execute([$master_id, $datetime]);
        
        if ($check_stmt->fetch()) {
            $error = "Это время уже занято. Пожалуйста, выберите другое время.";
        } else {
            // Создаем запись
            $stmt = $pdo->prepare("INSERT INTO appointments (client_id, master_id, service_id, appointment_date, notes, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
            if ($stmt->execute([$_SESSION['user_id'], $master_id, $service_id, $datetime, $notes])) {
                $success = "Запись успешно создана! Ожидайте подтверждения от мастера.";
            } else {
                $error = "Ошибка при создании записи. Попробуйте еще раз.";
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
    <title>Новая запись - LashPro</title>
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
            --error-color: #f56565;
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
        
        /* Основное содержимое */
        .booking-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }
        
        /* Форма записи */
        .booking-form-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .form-section {
            margin-bottom: 35px;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 10px;
            color: var(--dark-color);
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-label i {
            color: var(--accent-color);
        }
        
        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid rgba(217, 164, 201, 0.3);
            border-radius: 12px;
            font-size: 15px;
            transition: var(--transition);
            background: white;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(217, 164, 201, 0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        /* Сообщения */
        .alert {
            padding: 18px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: flex-start;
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
            font-size: 20px;
            flex-shrink: 0;
        }
        
        /* Мастера и услуги */
        .masters-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 35px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .master-list {
            max-height: 600px;
            overflow-y: auto;
            padding-right: 10px;
        }
        
        .master-list::-webkit-scrollbar {
            width: 6px;
        }
        
        .master-list::-webkit-scrollbar-track {
            background: var(--secondary-color);
            border-radius: 10px;
        }
        
        .master-list::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 10px;
        }
        
        .master-card {
            background: white;
            border: 2px solid rgba(217, 164, 201, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .master-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: var(--shadow-sm);
        }
        
        .master-card.selected {
            border-color: var(--primary-color);
            background: var(--secondary-color);
        }
        
        .master-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .master-avatar {
            width: 60px;
            height: 60px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .master-info h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .master-specialization {
            color: var(--accent-color);
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .master-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #ffc107;
            font-weight: 600;
        }
        
        .master-description {
            color: var(--light-text);
            font-size: 14px;
            line-height: 1.5;
        }
        
        /* Услуги */
        .service-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .service-card {
            background: white;
            border: 2px solid rgba(217, 164, 201, 0.2);
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .service-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .service-card.selected {
            border-color: var(--primary-color);
            background: var(--secondary-color);
        }
        
        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        
        .service-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .service-price {
            color: var(--accent-color);
            font-weight: 700;
            font-size: 18px;
        }
        
        .service-details {
            display: flex;
            gap: 15px;
            font-size: 14px;
            color: var(--light-text);
            margin-bottom: 10px;
        }
        
        .service-duration {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .service-description {
            font-size: 13px;
            color: var(--light-text);
            line-height: 1.4;
        }
        
        /* Информация */
        .info-box {
            background: var(--secondary-color);
            border-radius: 12px;
            padding: 25px;
            margin-top: 40px;
        }
        
        .info-box h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-list {
            list-style: none;
        }
        
        .info-list li {
            padding: 8px 0;
            color: var(--light-text);
            position: relative;
            padding-left: 25px;
        }
        
        .info-list li:before {
            content: '•';
            color: var(--accent-color);
            font-size: 20px;
            position: absolute;
            left: 0;
            top: 5px;
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Адаптивность */
        @media (max-width: 992px) {
            .booking-container {
                grid-template-columns: 1fr;
            }
            
            .service-list {
                grid-template-columns: 1fr;
            }
        }
        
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
            
            .booking-form-container,
            .masters-container {
                padding: 25px;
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
                        <i class="fas fa-calendar-plus"></i>
                        Новая запись
                    </h1>
                    <p>Запишитесь на процедуру у лучших мастеров LashPro</p>
                </div>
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
        </div>
        
        <!-- Основное содержимое -->
        <div class="booking-container">
            <!-- Форма записи -->
            <div class="booking-form-container">
                <h2 class="section-title">
                    <i class="fas fa-edit"></i>
                    Заполните данные для записи
                </h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <div><?php echo htmlspecialchars($success); ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-section">
                        <h3 class="form-label">
                            <i class="fas fa-user-tie"></i>
                            Выбор мастера
                        </h3>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-star"></i>
                                Мастер *
                            </label>
                            <select id="master_id" name="master_id" class="form-control" required>
                                <option value="">-- Выберите мастера --</option>
                                <?php foreach ($masters as $master): ?>
                                    <option value="<?php echo $master['id']; ?>">
                                        <?php echo htmlspecialchars($master['name']); ?> 
                                        - <?php echo htmlspecialchars($master['specialization']); ?>
                                        (рейтинг: <?php echo $master['rating']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-label">
                            <i class="fas fa-spa"></i>
                            Выбор услуги
                        </h3>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-cut"></i>
                                Услуга *
                            </label>
                            <select id="service_id" name="service_id" class="form-control" required>
                                <option value="">-- Выберите услугу --</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?php echo $service['id']; ?>" 
                                            data-duration="<?php echo $service['duration']; ?>"
                                            data-price="<?php echo $service['price']; ?>">
                                        <?php echo htmlspecialchars($service['name']); ?> 
                                        (<?php echo $service['duration']; ?> мин, <?php echo $service['price']; ?> ₽)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-label">
                            <i class="fas fa-clock"></i>
                            Дата и время
                        </h3>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-calendar-day"></i>
                                Дата записи *
                            </label>
                            <input type="date" id="appointment_date" name="appointment_date" 
                                   class="form-control" required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-clock"></i>
                                Время записи *
                            </label>
                            <input type="time" id="appointment_time" name="appointment_time" 
                                   class="form-control" required 
                                   min="09:00" max="21:00" step="1800"
                                   value="10:00">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-label">
                            <i class="fas fa-sticky-note"></i>
                            Дополнительная информация
                        </h3>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-comment"></i>
                                Ваши пожелания
                            </label>
                            <textarea id="notes" name="notes" class="form-control" 
                                      placeholder="Укажите особенности, аллергии, пожелания по дизайну..."></textarea>
                            <small style="color: var(--light-text); font-size: 13px; margin-top: 5px; display: block;">
                                Эта информация поможет мастеру лучше подготовиться к процедуре
                            </small>
                        </div>
                    </div>
                    
                    <button type="submit" name="book" class="btn btn-primary" style="width: 100%; padding: 16px; font-size: 16px;">
                        <i class="fas fa-calendar-check"></i>
                        Записаться на процедуру
                    </button>
                </form>
            </div>
            
            <!-- Список мастеров -->
            <div class="masters-container">
                <h2 class="section-title">
                    <i class="fas fa-users"></i>
                    Наши мастера
                </h2>
                
                <?php if (empty($masters)): ?>
                    <div style="text-align: center; padding: 40px; color: var(--light-text);">
                        <i class="fas fa-user-slash" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p>На данный момент нет доступных мастеров</p>
                    </div>
                <?php else: ?>
                    <div class="master-list">
                        <?php foreach ($masters as $master): ?>
                            <div class="master-card" data-master-id="<?php echo $master['id']; ?>">
                                <div class="master-header">
                                    <div class="master-avatar">
                                        <?php echo mb_substr(htmlspecialchars($master['name']), 0, 1, 'UTF-8'); ?>
                                    </div>
                                    <div class="master-info">
                                        <h3><?php echo htmlspecialchars($master['name']); ?></h3>
                                        <div class="master-specialization">
                                            <?php echo htmlspecialchars($master['specialization']); ?>
                                        </div>
                                        <div class="master-rating">
                                            <i class="fas fa-star"></i>
                                            <span><?php echo $master['rating']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="master-description">
                                    <?php echo htmlspecialchars($master['description'] ?? 'Опытный специалист с индивидуальным подходом к каждому клиенту'); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Услуги -->
                <div style="margin-top: 40px;">
                    <h2 class="section-title">
                        <i class="fas fa-spa"></i>
                        Доступные услуги
                    </h2>
                    
                    <?php if (empty($services)): ?>
                        <div style="text-align: center; padding: 20px; color: var(--light-text);">
                            <p>На данный момент нет доступных услуг</p>
                        </div>
                    <?php else: ?>
                        <div class="service-list">
                            <?php foreach ($services as $service): ?>
                                <div class="service-card" data-service-id="<?php echo $service['id']; ?>">
                                    <div class="service-header">
                                        <div class="service-name"><?php echo htmlspecialchars($service['name']); ?></div>
                                        <div class="service-price"><?php echo $service['price']; ?> ₽</div>
                                    </div>
                                    <div class="service-details">
                                        <span class="service-duration">
                                            <i class="fas fa-clock"></i>
                                            <?php echo $service['duration']; ?> мин
                                        </span>
                                    </div>
                                    <div class="service-description">
                                        <?php echo htmlspecialchars($service['description'] ?? 'Профессиональная услуга по наращиванию ресниц'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Информация -->
        <div class="info-box">
            <h3><i class="fas fa-info-circle"></i> Важная информация</h3>
            <ul class="info-list">
                <li>Запись подтверждается мастером в течение 24 часов</li>
                <li>При отмене записи предупредите за 12 часов</li>
                <li>Приходите за 10 минут до назначенного времени</li>
                <li>Время процедуры указано ориентировочно</li>
                <li>Мастер может уточнить детали по телефону</li>
            </ul>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Выбор мастера по клику
            const masterCards = document.querySelectorAll('.master-card');
            const masterSelect = document.getElementById('master_id');
            
            masterCards.forEach(card => {
                card.addEventListener('click', function() {
                    // Убираем выделение у всех карточек
                    masterCards.forEach(c => c.classList.remove('selected'));
                    
                    // Добавляем выделение текущей карточке
                    this.classList.add('selected');
                    
                    // Устанавливаем значение в select
                    const masterId = this.getAttribute('data-master-id');
                    masterSelect.value = masterId;
                });
            });
            
            // Обновление выделения при изменении select
            masterSelect.addEventListener('change', function() {
                const selectedId = this.value;
                masterCards.forEach(card => {
                    card.classList.remove('selected');
                    if (card.getAttribute('data-master-id') === selectedId) {
                        card.classList.add('selected');
                    }
                });
            });
            
            // Выбор услуги по клику
            const serviceCards = document.querySelectorAll('.service-card');
            const serviceSelect = document.getElementById('service_id');
            
            serviceCards.forEach(card => {
                card.addEventListener('click', function() {
                    // Убираем выделение у всех карточек
                    serviceCards.forEach(c => c.classList.remove('selected'));
                    
                    // Добавляем выделение текущей карточке
                    this.classList.add('selected');
                    
                    // Устанавливаем значение в select
                    const serviceId = this.getAttribute('data-service-id');
                    serviceSelect.value = serviceId;
                });
            });
            
            // Обновление выделения при изменении select
            serviceSelect.addEventListener('change', function() {
                const selectedId = this.value;
                serviceCards.forEach(card => {
                    card.classList.remove('selected');
                    if (card.getAttribute('data-service-id') === selectedId) {
                        card.classList.add('selected');
                    }
                });
            });
            
            // Установка минимальной даты на завтра
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const tomorrowStr = tomorrow.toISOString().split('T')[0];
            
            // Заполнение времени предложениями
            const timeInput = document.getElementById('appointment_time');
            const availableTimes = ['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
            
            // Очистка сообщений через 5 секунд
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
            
            // Плавная анимация при загрузке
            const elements = document.querySelectorAll('.booking-form-container, .masters-container, .info-box');
            elements.forEach((el, index) => {
                el.style.animation = `fadeIn 0.5s ease ${index * 0.1}s both`;
            });
        });
    </script>
</body>
</html>