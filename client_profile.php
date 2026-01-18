<?php
require_once 'config.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Проверка, что пользователь действительно клиент
if ($_SESSION['user_role'] !== 'client') {
    header("Location: dashboard.php");
    exit();
}

// Получаем информацию о клиенте
$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

// Получаем количество активных записей
$appointments_stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE client_id = ? AND status = 'confirmed'");
$appointments_stmt->execute([$_SESSION['user_id']]);
$active_appointments = $appointments_stmt->fetchColumn();

// Получаем последние записи
$recent_appointments_stmt = $pdo->prepare("
    SELECT a.*, u.name as master_name, s.name as service_name 
    FROM appointments a 
    JOIN users u ON a.master_id = u.id 
    JOIN services s ON a.service_id = s.id 
    WHERE a.client_id = ? 
    ORDER BY a.appointment_date DESC 
    LIMIT 5
");
$recent_appointments_stmt->execute([$_SESSION['user_id']]);
$recent_appointments = $recent_appointments_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - LashPro</title>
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
        
        /* Верхний профиль */
        .profile-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.2);
        }
        
        .profile-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
            box-shadow: var(--shadow-lg);
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-details h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .user-details p {
            color: var(--light-text);
            font-size: 16px;
            margin-bottom: 15px;
        }
        
        .user-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--secondary-color);
            color: var(--accent-color);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
        }
        
        .profile-actions {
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
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--accent-color);
        }
        
        .btn-outline:hover {
            background: var(--secondary-color);
        }
        
        /* Статистика */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-gradient);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 20px;
        }
        
        .stat-content h3 {
            font-size: 14px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .stat-text {
            color: var(--accent-color);
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Быстрые действия */
        .actions-section {
            margin-bottom: 40px;
        }
        
        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-title i {
            color: var(--accent-color);
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .action-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
            border: 2px solid transparent;
        }
        
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }
        
        .action-icon {
            width: 70px;
            height: 70px;
            background: var(--primary-gradient);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            margin-bottom: 20px;
        }
        
        .action-content h3 {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 12px;
        }
        
        .action-content p {
            color: var(--light-text);
            margin-bottom: 20px;
            font-size: 15px;
        }
        
        .action-link {
            color: var(--accent-color);
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
        }
        
        /* Последние записи */
        .appointments-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow-md);
            margin-bottom: 40px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .view-all {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }
        
        .view-all:hover {
            gap: 12px;
        }
        
        .appointments-list {
            list-style: none;
        }
        
        .appointment-item {
            padding: 20px;
            border-radius: 12px;
            background: var(--secondary-color);
            margin-bottom: 15px;
            transition: var(--transition);
        }
        
        .appointment-item:hover {
            background: rgba(217, 164, 201, 0.1);
        }
        
        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        
        .service-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .appointment-date {
            color: var(--light-text);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .appointment-status {
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .status-confirmed {
            background: rgba(72, 187, 120, 0.1);
            color: #48bb78;
        }
        
        .status-pending {
            background: rgba(246, 173, 85, 0.1);
            color: #f6ad55;
        }
        
        .status-cancelled {
            background: rgba(245, 101, 101, 0.1);
            color: #f56565;
        }
        
        .appointment-details {
            display: flex;
            gap: 20px;
            font-size: 14px;
            color: var(--light-text);
        }
        
        .appointment-detail {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .appointment-detail i {
            color: var(--accent-color);
        }
        
        /* Информация */
        .info-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow-md);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .info-card {
            padding: 25px;
            background: var(--secondary-color);
            border-radius: 12px;
        }
        
        .info-card h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-card h3 i {
            color: var(--accent-color);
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
        
        /* Мобильная адаптация */
        @media (max-width: 768px) {
            .main-container {
                padding: 80px 16px 80px;
            }
            
            .profile-info {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-actions {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
            
            .appointment-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .appointment-details {
                flex-direction: column;
                gap: 8px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .profile-header { animation: fadeIn 0.6s ease; }
        .stat-card { animation: fadeIn 0.6s ease 0.1s both; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .action-card { animation: fadeIn 0.6s ease 0.2s both; }
        .action-card:nth-child(2) { animation-delay: 0.3s; }
        .action-card:nth-child(3) { animation-delay: 0.4s; }
        .action-card:nth-child(4) { animation-delay: 0.5s; }
        .appointments-section { animation: fadeIn 0.6s ease 0.4s both; }
        .info-section { animation: fadeIn 0.6s ease 0.5s both; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="main-container">
        <!-- Профиль пользователя -->
        <div class="profile-header">
            <div class="profile-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-details">
                    <h1>Добро пожаловать, <?php echo htmlspecialchars($client['name']); ?>!</h1>
                    <p>Рады видеть вас в личном кабинете LashPro</p>
                    <span class="user-tag">
                        <i class="fas fa-user-circle"></i>
                        Клиент
                    </span>
                </div>
                <div class="profile-actions">
                    <a href="book_appointment.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i>
                        Новая запись
                    </a>
                    <a href="logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i>
                        Выйти
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Статистика -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3>Активные записи</h3>
                    <div class="stat-number"><?php echo $active_appointments; ?></div>
                    <div class="stat-text">Подтверждённые визиты</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>Часов записано</h3>
                    <div class="stat-number"><?php echo count($recent_appointments) * 2; ?></div>
                    <div class="stat-text">Часов в этом месяце</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-content">
                    <h3>Ваш рейтинг</h3>
                    <div class="stat-number">4.8</div>
                    <div class="stat-text">Из 5.0 возможных</div>
                </div>
            </div>
        </div>
        
        <!-- Быстрые действия -->
        <div class="actions-section">
            <h2 class="section-title">
                <i class="fas fa-bolt"></i>
                Быстрые действия
            </h2>
            
            <div class="actions-grid">
                <a href="book_appointment.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-calendar-plus"></i>
                    </div>
                    <div class="action-content">
                        <h3>Новая запись</h3>
                        <p>Выберите мастера и запишитесь на удобное время для наращивания ресниц</p>
                        <span class="action-link">
                            Записаться
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>
                
                <a href="my_appointments.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="action-content">
                        <h3>Мои записи</h3>
                        <p>Просмотр, изменение и отмена ваших записей на процедуры</p>
                        <span class="action-link">
                            Посмотреть
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>
                
                <a href="search_masters.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <div class="action-content">
                        <h3>Поиск мастеров</h3>
                        <p>Найдите подходящего мастера по услугам, рейтингу и отзывам</p>
                        <span class="action-link">
                            Найти
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>
                
                <a href="leave_review.php" class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="action-content">
                        <h3>Оставить отзыв</h3>
                        <p>Поделитесь впечатлениями и оцените работу вашего мастера</p>
                        <span class="action-link">
                            Оценить
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>
            </div>
        </div>
        
        <!-- Последние записи -->
        <div class="appointments-section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-history"></i>
                    Последние записи
                </h2>
                <a href="my_appointments.php" class="view-all">
                    Все записи
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <?php if (empty($recent_appointments)): ?>
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-calendar-times" style="font-size: 48px; color: var(--light-text); margin-bottom: 20px;"></i>
                    <h3 style="color: var(--light-text); margin-bottom: 10px;">Записей пока нет</h3>
                    <p style="color: var(--light-text);">Запишитесь на первую процедуру!</p>
                    <a href="book_appointment.php" class="btn btn-primary" style="margin-top: 20px;">
                        <i class="fas fa-calendar-plus"></i>
                        Записаться
                    </a>
                </div>
            <?php else: ?>
                <ul class="appointments-list">
                    <?php foreach ($recent_appointments as $appointment): ?>
                    <li class="appointment-item">
                        <div class="appointment-header">
                            <div>
                                <div class="service-name"><?php echo htmlspecialchars($appointment['service_name']); ?></div>
                                <div class="appointment-date">
                                    <i class="far fa-calendar"></i>
                                    <?php echo date('d.m.Y в H:i', strtotime($appointment['appointment_date'])); ?>
                                </div>
                            </div>
                            <span class="appointment-status status-<?php echo $appointment['status']; ?>">
                                <?php 
                                $status_ru = [
                                    'confirmed' => 'Подтверждено',
                                    'pending' => 'Ожидание',
                                    'cancelled' => 'Отменено'
                                ];
                                echo $status_ru[$appointment['status']] ?? $appointment['status'];
                                ?>
                            </span>
                        </div>
                        <div class="appointment-details">
                            <div class="appointment-detail">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($appointment['master_name']); ?>
                            </div>
                            <div class="appointment-detail">
                                <i class="fas fa-clock"></i>
                                2 часа
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        
        <!-- Информация для клиента -->
        <div class="info-section">
            <h2 class="section-title">
                <i class="fas fa-info-circle"></i>
                Важная информация
            </h2>
            
            <div class="info-grid">
                <div class="info-card">
                    <h3><i class="fas fa-exclamation-circle"></i> Правила посещения</h3>
                    <ul class="info-list">
                        <li>Приходите за 10-15 минут до записи</li>
                        <li>При отмене предупредите за 24 часа</li>
                        <li>Возьмите с собой паспорт для регистрации</li>
                        <li>Сообщите мастеру об аллергиях</li>
                    </ul>
                </div>
                
                <div class="info-card">
                    <h3><i class="fas fa-shield-alt"></i> Ваши возможности</h3>
                    <ul class="info-list">
                        <li>Запись к любому мастеру</li>
                        <li>Просмотр истории посещений</li>
                        <li>Оставление отзывов о работе</li>
                        <li>Отслеживание акций и скидок</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Анимация появления элементов
        document.addEventListener('DOMContentLoaded', function() {
            // Активация мобильного меню
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const navLinks = document.querySelector('.nav-links');
            
            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', function() {
                    navLinks.classList.toggle('active');
                    const icon = this.querySelector('i');
                    if (navLinks.classList.contains('active')) {
                        icon.classList.remove('fa-bars');
                        icon.classList.add('fa-times');
                        this.setAttribute('aria-label', 'Закрыть меню');
                    } else {
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                        this.setAttribute('aria-label', 'Открыть меню');
                    }
                });
            }
            
            // Устанавливаем активную ссылку в навигации
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href') === 'client_profile.php') {
                    link.classList.add('active');
                }
            });
            
            // Устанавливаем активную ссылку в мобильной навигации
            document.querySelectorAll('.mobile-nav-item').forEach(item => {
                if (item.getAttribute('data-nav') === 'client_profile') {
                    item.classList.add('active');
                }
            });
            
            // Плавная прокрутка
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const href = this.getAttribute('href');
                    if (href !== '#') {
                        const target = document.querySelector(href);
                        if (target) {
                            window.scrollTo({
                                top: target.offsetTop - 80,
                                behavior: 'smooth'
                            });
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>