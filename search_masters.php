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

// Получаем параметры поиска
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$specialization = isset($_GET['specialization']) ? $_GET['specialization'] : '';
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'rating';

// Получаем список специализаций
$specializations_stmt = $pdo->prepare("SELECT DISTINCT specialization FROM users WHERE role = 'master' AND specialization IS NOT NULL AND specialization != ''");
$specializations_stmt->execute();
$specializations = $specializations_stmt->fetchAll(PDO::FETCH_COLUMN);

// Формируем SQL запрос
$sql = "SELECT id, name, specialization, rating, experience_years, description FROM users WHERE role = 'master' AND status = 'active'";
$params = [];

if ($search) {
    $sql .= " AND (name LIKE ? OR specialization LIKE ? OR description LIKE ?)";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam];
}

if ($specialization) {
    $sql .= " AND specialization = ?";
    $params[] = $specialization;
}

// Сортировка
$sort_options = [
    'rating' => 'rating DESC',
    'experience' => 'experience_years DESC',
    'name' => 'name ASC'
];
$sql .= " ORDER BY " . ($sort_options[$sort_by] ?? 'rating DESC');

$masters_stmt = $pdo->prepare($sql);
$masters_stmt->execute($params);
$masters = $masters_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Поиск мастеров - LashPro</title>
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
            margin-bottom: 30px;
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
        
        /* Панель поиска */
        .search-panel {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(217, 164, 201, 0.1);
        }
        
        .search-form {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            align-items: end;
        }
        
        @media (max-width: 992px) {
            .search-form {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 576px) {
            .search-form {
                grid-template-columns: 1fr;
            }
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-label {
            color: var(--dark-color);
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-label i {
            color: var(--accent-color);
        }
        
        .form-control {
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
        
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23b76e94' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px;
            padding-right: 45px;
        }
        
        /* Результаты поиска */
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .results-count {
            font-size: 18px;
            color: var(--dark-color);
        }
        
        .results-count strong {
            color: var(--accent-color);
        }
        
        .sort-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sort-label {
            color: var(--light-text);
            font-size: 14px;
        }
        
        .sort-select {
            padding: 10px 15px;
            border: 2px solid rgba(217, 164, 201, 0.3);
            border-radius: 8px;
            font-size: 14px;
            color: var(--dark-color);
            background: white;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .sort-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        /* Сетка мастеров */
        .masters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        @media (max-width: 768px) {
            .masters-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Карточка мастера */
        .master-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            border: 1px solid rgba(217, 164, 201, 0.1);
            position: relative;
        }
        
        .master-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }
        
        .master-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--primary-gradient);
            color: white;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 1;
        }
        
        .master-header {
            background: linear-gradient(135deg, rgba(217, 164, 201, 0.1) 0%, rgba(183, 110, 148, 0.1) 100%);
            padding: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .master-avatar {
            width: 80px;
            height: 80px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: bold;
            flex-shrink: 0;
            box-shadow: var(--shadow-md);
        }
        
        .master-info h3 {
            font-size: 22px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .master-specialization {
            color: var(--accent-color);
            font-weight: 500;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .master-body {
            padding: 25px;
        }
        
        .master-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
            background: var(--secondary-color);
            border-radius: 12px;
            transition: var(--transition);
        }
        
        .stat-item:hover {
            background: rgba(217, 164, 201, 0.2);
            transform: translateY(-3px);
        }
        
        .stat-value {
            display: block;
            font-size: 28px;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 12px;
            color: var(--light-text);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .master-rating {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding: 15px;
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.1) 0%, rgba(255, 220, 0, 0.1) 100%);
            border-radius: 12px;
        }
        
        .rating-stars {
            display: flex;
            gap: 3px;
        }
        
        .rating-stars i {
            color: #ffc107;
            font-size: 18px;
        }
        
        .rating-value {
            font-size: 24px;
            font-weight: 700;
            color: #ff9800;
        }
        
        .rating-text {
            color: var(--light-text);
            font-size: 14px;
        }
        
        .master-description {
            color: var(--text-color);
            line-height: 1.6;
            margin-bottom: 25px;
            font-size: 14px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .master-actions {
            display: flex;
            gap: 15px;
        }
        
        .action-btn {
            flex: 1;
            text-align: center;
            padding: 14px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-book {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(217, 164, 201, 0.3);
        }
        
        .btn-profile {
            background: var(--secondary-color);
            color: var(--accent-color);
            border: 2px solid var(--secondary-color);
        }
        
        .btn-profile:hover {
            background: white;
            border-color: var(--primary-color);
        }
        
        /* Пустое состояние */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            grid-column: 1 / -1;
        }
        
        .empty-icon {
            width: 120px;
            height: 120px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: var(--accent-color);
            margin: 0 auto 30px;
            opacity: 0.7;
        }
        
        .empty-state h3 {
            font-size: 28px;
            color: var(--dark-color);
            margin-bottom: 15px;
        }
        
        .empty-state p {
            color: var(--light-text);
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Анимации */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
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
            
            .results-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .master-actions {
                flex-direction: column;
            }
            
            .master-header {
                flex-direction: column;
                text-align: center;
            }
            
            .master-stats {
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
                        <i class="fas fa-search"></i>
                        Поиск мастеров
                    </h1>
                    <p>Найдите подходящего мастера для идеальных ресниц</p>
                </div>
                <div class="header-actions">
                    <a href="client_profile.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Назад в профиль
                    </a>
                    <a href="book_appointment.php" class="btn btn-primary">
                        <i class="fas fa-calendar-plus"></i>
                        Быстрая запись
                    </a>
                </div>
            </div>
            
            <!-- Панель поиска -->
            <div class="search-panel">
                <form method="GET" action="" class="search-form">
                    <div class="form-group">
                        <label class="form-label" for="search">
                            <i class="fas fa-search"></i>
                            Поиск
                        </label>
                        <input type="text" id="search" name="search" class="form-control" 
                               placeholder="Имя, специализация или описание..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="specialization">
                            <i class="fas fa-filter"></i>
                            Специализация
                        </label>
                        <select id="specialization" name="specialization" class="form-control">
                            <option value="">Все специализации</option>
                            <?php foreach ($specializations as $spec): ?>
                                <option value="<?php echo htmlspecialchars($spec); ?>" 
                                        <?php echo $specialization === $spec ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($spec); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="sort_by">
                            <i class="fas fa-sort"></i>
                            Сортировка
                        </label>
                        <select id="sort_by" name="sort_by" class="form-control">
                            <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>По рейтингу</option>
                            <option value="experience" <?php echo $sort_by === 'experience' ? 'selected' : ''; ?>>По опыту</option>
                            <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>По имени</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-search"></i>
                            Найти мастеров
                        </button>
                        <a href="search_masters.php" class="btn btn-secondary" style="width: 100%; margin-top: 10px;">
                            <i class="fas fa-redo"></i>
                            Сбросить фильтры
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Результаты поиска -->
        <div class="results-header">
            <div class="results-count">
                Найдено мастеров: <strong><?php echo count($masters); ?></strong>
                <?php if ($search || $specialization): ?>
                    <?php if ($search): ?>
                        по запросу "<strong><?php echo htmlspecialchars($search); ?></strong>"
                    <?php endif; ?>
                    <?php if ($search && $specialization): ?> и <?php endif; ?>
                    <?php if ($specialization): ?>
                        специализация: <strong><?php echo htmlspecialchars($specialization); ?></strong>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <div class="sort-container">
                <span class="sort-label">Сортировать:</span>
                <select class="sort-select" onchange="this.form.submit()">
                    <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>По рейтингу</option>
                    <option value="experience" <?php echo $sort_by === 'experience' ? 'selected' : ''; ?>>По опыту</option>
                    <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>По имени</option>
                </select>
            </div>
        </div>
        
        <!-- Сетка мастеров -->
        <div class="masters-grid">
            <?php if (empty($masters)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-users-slash"></i>
                    </div>
                    <h3>Мастера не найдены</h3>
                    <p>Попробуйте изменить параметры поиска или выберите другую специализацию</p>
                    <a href="search_masters.php" class="btn btn-primary">
                        <i class="fas fa-redo"></i>
                        Сбросить фильтры
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($masters as $index => $master): ?>
                    <div class="master-card" style="animation: fadeIn 0.5s ease <?php echo $index * 0.1; ?>s both;">
                        <?php if ($master['rating'] >= 4.5): ?>
                            <div class="master-badge">
                                <i class="fas fa-crown"></i> Топ-мастер
                            </div>
                        <?php endif; ?>
                        
                        <div class="master-header">
                            <div class="master-avatar">
                                <?php echo mb_substr(htmlspecialchars($master['name']), 0, 1, 'UTF-8'); ?>
                            </div>
                            <div class="master-info">
                                <h3><?php echo htmlspecialchars($master['name']); ?></h3>
                                <div class="master-specialization">
                                    <i class="fas fa-certificate"></i>
                                    <?php echo htmlspecialchars($master['specialization']); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="master-body">
                            <div class="master-stats">
                                <div class="stat-item">
                                    <span class="stat-value"><?php echo $master['rating']; ?></span>
                                    <span class="stat-label">Рейтинг</span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-value"><?php echo $master['experience_years']; ?></span>
                                    <span class="stat-label">Лет опыта</span>
                                </div>
                            </div>
                            
                            <div class="master-rating">
                                <div class="rating-stars">
                                    <?php 
                                    $rating = floor($master['rating']);
                                    $has_half = $master['rating'] - $rating >= 0.5;
                                    
                                    for ($i = 1; $i <= 5; $i++): 
                                        if ($i <= $rating): ?>
                                            <i class="fas fa-star"></i>
                                        <?php elseif ($i == $rating + 1 && $has_half): ?>
                                            <i class="fas fa-star-half-alt"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; 
                                    endfor; ?>
                                </div>
                                <div>
                                    <div class="rating-value"><?php echo number_format($master['rating'], 1); ?></div>
                                    <div class="rating-text">из 5.0</div>
                                </div>
                            </div>
                            
                            <p class="master-description">
                                <?php echo htmlspecialchars($master['description'] ?? 'Опытный мастер с индивидуальным подходом к каждому клиенту. Специализируется на создании естественного и выразительного взгляда.'); ?>
                            </p>
                            
                            <div class="master-actions">
                                <a href="book_appointment.php?master_id=<?php echo $master['id']; ?>" 
                                   class="action-btn btn-book">
                                    <i class="fas fa-calendar-plus"></i>
                                    Записаться
                                </a>
                                <a href="master_profile.php?id=<?php echo $master['id']; ?>" 
                                   class="action-btn btn-profile">
                                    <i class="fas fa-user-circle"></i>
                                    Профиль
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Автоматическая отправка формы при изменении фильтров
            const specializationSelect = document.getElementById('specialization');
            const sortBySelect = document.getElementById('sort_by');
            
            if (specializationSelect) {
                specializationSelect.addEventListener('change', function() {
                    this.form.submit();
                });
            }
            
            if (sortBySelect) {
                sortBySelect.addEventListener('change', function() {
                    this.form.submit();
                });
            }
            
            // Анимация карточек при наведении
            const masterCards = document.querySelectorAll('.master-card');
            masterCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    const stats = this.querySelectorAll('.stat-item');
                    stats.forEach((stat, index) => {
                        stat.style.transitionDelay = `${index * 0.05}s`;
                    });
                });
            });
            
            // Плавная загрузка
            const elements = document.querySelectorAll('.master-card');
            elements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const delay = Array.from(elements).indexOf(entry.target) * 0.1;
                            entry.target.style.transition = 'all 0.5s ease ' + delay + 's';
                            entry.target.style.opacity = '1';
                            entry.target.style.transform = 'translateY(0)';
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.1 });
                
                observer.observe(el);
            });
            
            // Подсветка текущей страницы в навигации
            const currentPage = 'search_masters';
            document.querySelectorAll('.nav-link').forEach(link => {
                if (link.getAttribute('href')?.includes(currentPage)) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>