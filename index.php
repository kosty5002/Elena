<?php
require_once 'config.php';
require_once 'includes/header.php';

$pdo = getDBConnection();

// Получаем всех мастеров для слайдера
$masters_all = $pdo->query("SELECT * FROM users WHERE role = 'master' ORDER BY rating DESC")->fetchAll();

// Получаем данные основного мастера
$masterId = 2; // ID основного мастера
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'master'");
$stmt->execute([$masterId]);
$master = $stmt->fetch();

// Получаем услуги
$services = $pdo->query("SELECT * FROM services WHERE is_active = TRUE ORDER BY price")->fetchAll();

// Получаем одобренные отзывы
$reviews = $pdo->query("SELECT * FROM reviews WHERE is_approved = TRUE ORDER BY created_at DESC LIMIT 3")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LashPro - Запись на наращивание ресниц</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>

    </style>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Герой-секция -->
    <section class="hero" id="home">
        <div class="container">
            <h1>Наращивание ресниц от профессионала</h1>
            <p>Забудьте о туши и ежедневном макияже. Доверьте свои ресницы опытному мастеру с <?php echo $master['experience_years']; ?>-летним стажем. Индивидуальный подход, качественные материалы и идеальный результат.</p>
            <a href="#masters" class="btn">Выбрать мастера</a>
        </div>
    </section>

<!-- Слайдер мастеров -->
<section id="masters" class="masters-slider">
    <div class="container">
        <h2>Наши мастера</h2>
        <div class="masters-slider-container">
            <div class="masters-slider-wrapper" id="mastersSlider">
                <?php 
                // Базовый URL для аватарок
                $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
                $defaultAvatar = $baseUrl . '/avatar/1.jpg';
                
                foreach ($masters_all as $index => $master_item): 
                    // Формируем правильный путь к аватарке
                    $avatarUrl = $defaultAvatar;
                    
                    if (!empty($master_item['avatar_path'])) {
                        $avatarPath = $master_item['avatar_path'];
                        
                        // Проверяем, является ли путь URL
                        if (filter_var($avatarPath, FILTER_VALIDATE_URL)) {
                            // Если это полный URL
                            $avatarUrl = $avatarPath;
                        } else {
                            // Если это имя файла
                            $avatarFile = 'avatar/' . basename($avatarPath);
                            
                            // Проверяем существование файла
                            if (file_exists($avatarFile)) {
                                $avatarUrl = $baseUrl . '/' . $avatarFile;
                            }
                        }
                    } elseif (!empty($master_item['avatar'])) {
                        // Если в массиве уже есть аватар (для обратной совместимости)
                        $avatarUrl = $master_item['avatar'];
                    }
                ?>
                <div class="master-slide <?php echo $master_item['id'] == $masterId ? 'active' : ''; ?>" data-id="<?php echo $master_item['id']; ?>">
                    <div class="master-slide-photo">
                        <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="<?php echo htmlspecialchars($master_item['name']); ?>" onerror="this.src='<?php echo $defaultAvatar; ?>'">
                    </div>
                    <div class="master-slide-info">
                        <h3><?php echo htmlspecialchars($master_item['name']); ?></h3>
                        <div class="master-slide-rating">
                            <div class="stars">
                                <?php 
                                $rating = floatval($master_item['rating']);
                                for ($i = 0; $i < 5; $i++): 
                                    $starClass = 'far fa-star';
                                    if ($i < floor($rating)) {
                                        $starClass = 'fas fa-star';
                                    } elseif ($i < $rating) {
                                        $starClass = 'fas fa-star-half-alt';
                                    }
                                ?>
                                    <i class="<?php echo $starClass; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                        </div>
                        <div class="master-slide-experience">
                            Опыт: <?php echo intval($master_item['experience_years']); ?> лет
                        </div>
                        <div class="master-slide-description">
                            <?php 
                            $description = htmlspecialchars($master_item['description'] ?? '');
                            echo mb_strlen($description) > 100 ? mb_substr($description, 0, 100) . '...' : $description; 
                            ?>
                        </div>
                        <div class="master-slide-skills">
                            <?php 
                            $skills = !empty($master_item['skills']) ? 
                                     explode(',', $master_item['skills']) : 
                                     ['Классическое наращивание', '2D-3D объем'];
                            foreach (array_slice($skills, 0, 3) as $skill): 
                            ?>
                                <span class="master-slide-skill skill-clickable" data-skill="<?php echo trim(htmlspecialchars($skill)); ?>">
                                    <?php echo trim(htmlspecialchars($skill)); ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if (count($skills) > 3): ?>
                                <span class="master-slide-skill">+<?php echo count($skills) - 3; ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="master-slide-btn" onclick="selectMaster(<?php echo $master_item['id']; ?>)">
                            Выбрать этого мастера
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="slider-controls">
                <button class="slider-btn" id="prevBtn" disabled>
                    <i class="fas fa-chevron-left"></i>
                </button>
                
                <div class="slider-dots" id="sliderDots">
    <?php 
    $totalSlides = count($masters_all);
    $visibleSlides = 3;
    $totalDots = ceil($totalSlides / $visibleSlides);
    for ($i = 0; $i < $totalDots; $i++): 
    ?>
        <div class="slider-dot <?php echo $i === 0 ? 'active' : ''; ?>" data-index="<?php echo $i; ?>"></div>
    <?php endfor; ?>
</div>
                
                <button class="slider-btn" id="nextBtn">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Профиль выбранного мастера -->
<section id="master">
    <div class="container">
        <h2>Ваш мастер</h2>
        <div class="master-profile" id="masterProfile">
            <div class="master-info">
                <div class="master-photo">
                    <?php
                    // Формируем правильный путь к аватарке выбранного мастера
                    $masterAvatarUrl = $defaultAvatar;
                    
                    if (!empty($master['avatar_path'])) {
                        $masterAvatarPath = $master['avatar_path'];
                        
                        if (filter_var($masterAvatarPath, FILTER_VALIDATE_URL)) {
                            $masterAvatarUrl = $masterAvatarPath;
                        } else {
                            $masterAvatarFile = 'avatar/' . basename($masterAvatarPath);
                            
                            if (file_exists($masterAvatarFile)) {
                                $masterAvatarUrl = $baseUrl . '/' . $masterAvatarFile;
                            }
                        }
                    } elseif (!empty($master['avatar'])) {
                        $masterAvatarUrl = $master['avatar'];
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($masterAvatarUrl); ?>" alt="Фото мастера" id="masterAvatar" onerror="this.src='<?php echo $defaultAvatar; ?>'">
                </div>
                <div class="master-details">
                    <h3 id="masterName"><?php echo htmlspecialchars($master['name']); ?></h3>
                    <p id="masterDescription"><?php echo nl2br(htmlspecialchars($master['description'])); ?></p>
                    
                    <div class="master-stats">
                        <div class="stat">
                            <div class="stat-value" id="masterExperience"><?php echo intval($master['experience_years']); ?>+</div>
                            <div class="stat-label">Лет опыта</div>
                        </div>
                        <div class="stat">
                            <?php 
                            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM bookings WHERE master_id = ? AND status = 'completed'");
                            $stmt->execute([$masterId]);
                            $completed = $stmt->fetch();
                            $clientsCount = intval($completed['count'] ?? 0);
                            ?>
                            <div class="stat-value" id="masterClients"><?php echo $clientsCount; ?>+</div>
                            <div class="stat-label">Довольных клиентов</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value" id="masterRating"><?php echo number_format(floatval($master['rating']), 1); ?></div>
                            <div class="stat-label">Рейтинг</div>
                        </div>
                        <div class="stat">
                            <div class="stat-value">15+</div>
                            <div class="stat-label">Сертификатов</div>
                        </div>
                    </div>
                    
                    <h4 style="margin-top: 20px;">Техники и навыки:</h4>
                    <div class="master-skills" id="masterSkills">
                        <?php 
                        $skills = !empty($master['skills']) ? 
                                 explode(',', $master['skills']) : 
                                 ['Классическое наращивание', '2D-3D объем', 'Голливудский объем', 'Эффект "лисьего глаза"', 'Корейская техника', 'Ламинирование ресниц', 'Ботокс для ресниц'];
                        foreach ($skills as $skill): 
                        ?>
                            <div class="skill-tag" onclick="openSkillModal('<?php echo trim(htmlspecialchars($skill)); ?>')">
                                <?php echo trim(htmlspecialchars($skill)); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

    <!-- Форма записи -->
    <section class="booking-section" id="booking">
        <div class="container">
            <h2>Запись на процедуру</h2>
            
            <!-- Блок с выбранной услугой -->
            <div id="selectedServiceInfo" class="service-selected-info">
                <div class="selected-service-name">Вы выбрали: <span id="selectedServiceName"></span></div>
                <div class="selected-service-price">Стоимость: <span id="selectedServicePrice"></span></div>
                <div style="font-size: 14px; margin-top: 5px; opacity: 0.8;">
                    <i class="fas fa-info-circle"></i> Услуга уже выбрана в форме ниже
                </div>
            </div>
            
            <form class="booking-form" id="bookingForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Ваше имя *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Телефон *</label>
                        <input type="tel" id="phone" name="phone" required placeholder="+7 (999) 123-45-67">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="example@mail.ru">
                    </div>
                    <div class="form-group">
                        <label for="master">Мастер *</label>
                        <select id="master" name="master_id" required>
                            <option value="">Выберите мастера</option>
                            <?php foreach ($masters_all as $m): ?>
                                <option value="<?php echo $m['id']; ?>" <?php echo $m['id'] == $masterId ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($m['name']); ?> (Рейтинг: <?php echo number_format($m['rating'], 1); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date">Дата записи *</label>
                        <input type="date" id="date" name="date" required>
                    </div>
                    <div class="form-group">
                        <label for="service">Тип услуги *</label>
                        <select id="service" name="service_id" required>
                            <option value="">Выберите услугу</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo $service['id']; ?>" data-price="<?php echo $service['price']; ?>">
                                    <?php echo htmlspecialchars($service['name']); ?> 
                                    (<?php echo floor($service['duration']/60); ?> ч. <?php echo $service['duration']%60; ?> мин.) - 
                                    <?php echo number_format($service['price'], 0, ',', ' '); ?> руб.
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group full-width">
                    <label>Выберите время *</label>
                    <div class="time-slots" id="timeSlots">
                        <p class="no-slots">Выберите дату и мастера для отображения доступного времени</p>
                    </div>
                    <input type="hidden" id="selectedTime" name="selected_time" required>
                    <div class="error-message" id="timeError">Пожалуйста, выберите время для записи</div>
                </div>
                
                <div class="form-group full-width">
                    <label for="notes">Дополнительные пожелания</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Например, аллергия на определенные материалы, предпочтения по изгибу и длине ресниц и т.д."></textarea>
                </div>
                
                <div class="form-group full-width" style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn" id="submitBtn">
                        <span id="submitText">Записаться на процедуру</span>
                        <span id="loadingSpinner">
                            <i class="fas fa-spinner fa-spin"></i> Обработка...
                        </span>
                    </button>
                </div>
                
                <div class="form-message" id="formMessage"></div>
            </form>
        </div>
    </section>

    <!-- Отзывы -->
    <section id="reviews">
        <div class="container">
            <h2>Отзывы клиентов</h2>
            <div class="reviews">
                <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="review-avatar">
                            <?php echo mb_substr($review['client_name'], 0, 1); ?>
                        </div>
                        <div>
                            <h4><?php echo htmlspecialchars($review['client_name']); ?></h4>
                            <div class="review-stars">
                                <?php for ($i = 0; $i < 5; $i++): ?>
                                    <i class="fas fa-star<?php echo $i < $review['rating'] ? '' : '-o' ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    <p>"<?php echo htmlspecialchars($review['comment']); ?>"</p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <!-- Модальное окно подтверждения -->
    <div class="modal" id="confirmationModal">
        <div class="modal-content">
            <button class="close-modal" id="closeModal">&times;</button>
            <div class="modal-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2>Запись успешно оформлена!</h2>
            <div id="confirmationDetails"></div>
            <p style="margin-top: 20px; color: #666;">Мы свяжемся с вами в течение часа для подтверждения записи.</p>
            <button class="btn" id="modalCloseBtn" style="margin-top: 20px;">Отлично</button>
        </div>
    </div>
    
    <!-- Модальное окно для техник и навыков -->
    <div id="skillModal" class="skill-modal">
        <div class="skill-modal-content">
            <button class="skill-modal-close" onclick="closeSkillModal()">&times;</button>
            <div class="skill-modal-header">
                <h2 id="skillModalTitle">Название техники</h2>
                <p id="skillModalSubtitle">Подробное описание техники наращивания ресниц</p>
            </div>
            <div class="skill-modal-body" id="skillModalBody">
                <!-- Контент будет заполняться JavaScript -->
            </div>
            <div style="text-align: center; margin-top: 30px;">
                <button class="skill-booking-btn" id="modalBookingBtn">Записаться на эту процедуру</button>
            </div>
        </div>
    </div>

    <script src="JAVA/index.js"></script>
</body>
</html>