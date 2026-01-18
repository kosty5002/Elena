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

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    // Если пользователь не найден, выходим
    session_destroy();
    header("Location: login.php");
    exit();
}

// Обработка формы обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Валидация данных
    $name = htmlspecialchars(trim($_POST['name']));
    if (empty($name)) {
        $errors[] = "Имя обязательно для заполнения";
    }
    
    $phone = htmlspecialchars(trim($_POST['phone']));
    // Простая валидация телефона
    if (!empty($phone) && !preg_match('/^[\d\s\-\+\(\)]+$/', $phone)) {
        $errors[] = "Некорректный формат телефона";
    }
    
    $description = htmlspecialchars(trim($_POST['description']));
    $experience_years = (int)$_POST['experience_years'];
    $specialization = htmlspecialchars(trim($_POST['specialization']));
    $instagram = htmlspecialchars(trim($_POST['instagram']));
    $telegram = htmlspecialchars(trim($_POST['telegram']));
    
    // Обработка пароля
    $password_update = '';
    $password_params = [];
    if (!empty($_POST['password'])) {
        $password = $_POST['password'];
        if (strlen($password) < 6) {
            $errors[] = "Пароль должен содержать минимум 6 символов";
        } else {
            // Хэшируем пароль
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $password_update = ", password = ?";
            $password_params[] = $password_hash;
        }
    }
    
    // Если есть ошибки, показываем их
    if (!empty($errors)) {
        $_SESSION['profile_errors'] = $errors;
        header("Location: profile.php");
        exit();
    }
    
    // Обновление аватара
    $avatar_path = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = $_FILES['avatar']['name'];
        $file_tmp = $_FILES['avatar']['tmp_name'];
        $file_size = $_FILES['avatar']['size'];
        $file_error = $_FILES['avatar']['error'];
        
        // Проверяем расширение файла
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($file_ext, $allowed_ext)) {
            $_SESSION['profile_errors'] = ["Недопустимый формат изображения. Разрешены: jpg, png, gif, webp"];
            header("Location: profile.php");
            exit();
        }
        
        // Проверяем размер файла (максимум 5MB)
        if ($file_size > 5 * 1024 * 1024) {
            $_SESSION['profile_errors'] = ["Файл слишком большой. Максимальный размер: 5MB"];
            header("Location: profile.php");
            exit();
        }
        
        // Генерируем уникальное имя файла
        $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_ext;
        $target_path = $upload_dir . $new_filename;
        
        // Проверяем, является ли файл изображением
        $check = getimagesize($file_tmp);
        if ($check === false) {
            $_SESSION['profile_errors'] = ["Файл не является изображением"];
            header("Location: profile.php");
            exit();
        }
        
        // Загружаем файл
        if (move_uploaded_file($file_tmp, $target_path)) {
            // Удаляем старый аватар, если он существует и не является дефолтным
            if ($avatar_path && file_exists($avatar_path) && 
                !str_contains($avatar_path, 'default_avatar')) {
                @unlink($avatar_path);
            }
            $avatar_path = $target_path;
        } else {
            $_SESSION['profile_errors'] = ["Ошибка при загрузке изображения"];
            header("Location: profile.php");
            exit();
        }
    }
    
    // Подготавливаем SQL запрос
    $sql = "UPDATE users SET 
            name = ?, 
            phone = ?, 
            description = ?, 
            experience_years = ?, 
            specialization = ?, 
            instagram = ?, 
            telegram = ?, 
            avatar = ?";
    
    if (!empty($password_update)) {
        $sql .= $password_update;
    }
    
    $sql .= " WHERE id = ?";
    
    // Подготавливаем параметры
    $params = [
        $name, 
        $phone, 
        $description, 
        $experience_years,
        $specialization, 
        $instagram, 
        $telegram, 
        $avatar_path
    ];
    
    // Добавляем пароль в параметры, если он был указан
    if (!empty($password_params)) {
        $params = array_merge($params, $password_params);
    }
    
    // Добавляем ID пользователя
    $params[] = $user_id;
    
    // Выполняем обновление
    $stmt = $pdo->prepare($sql);
    
    try {
        $stmt->execute($params);
        
        // Обновляем данные в сессии
        $_SESSION['user_name'] = $name;
        if ($avatar_path) {
            $_SESSION['user_avatar'] = $avatar_path;
        }
        
        $_SESSION['profile_success'] = "Профиль успешно обновлен!";
        header("Location: profile.php");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['profile_errors'] = ["Ошибка при обновлении профиля: " . $e->getMessage()];
        header("Location: profile.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой профиль - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/dashboard.css">
    <link rel="stylesheet" href="CSS/profile.css">
    <style>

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
                <h1><i class="fas fa-user-cog"></i> Мой профиль</h1>
                <div class="header-actions">
                    <span>Редактирование профиля</span>
                </div>
            </header>

            <?php if (isset($_SESSION['profile_success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['profile_success']; ?>
                </div>
                <?php unset($_SESSION['profile_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['profile_errors'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> 
                    <div>
                        <strong>Ошибки при сохранении:</strong>
                        <ul class="error-list">
                            <?php foreach ($_SESSION['profile_errors'] as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php unset($_SESSION['profile_errors']); ?>
            <?php endif; ?>

            <div class="profile-container">
                <!-- Боковая панель с информацией -->
                <div class="profile-sidebar">
                    <div class="profile-card hover-card">
                        <div class="avatar-container">
                            <div class="avatar-preview" id="avatarPreview">
                                <?php if (!empty($user['avatar']) && file_exists($user['avatar'])): ?>
                                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Аватар" id="avatarImage">
                                <?php else: ?>
                                    <div class="avatar-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <label class="avatar-upload" title="Изменить фото">
                                <i class="fas fa-camera"></i>
                                <input type="file" name="avatar" id="avatarInput" accept="image/*">
                            </label>
                        </div>
                        
                        <h2 class="user-name"><?php echo htmlspecialchars($user['name']); ?></h2>
                        <div class="user-role">
                            <?php echo $user_role === 'admin' ? 'Администратор' : 'Мастер'; ?>
                        </div>
                        
                        <div class="user-stats">
                            <div class="user-stat">
                                <div class="stat-value"><?php echo !empty($user['rating']) ? number_format($user['rating'], 1) : '0.0'; ?></div>
                                <div class="stat-label">Рейтинг</div>
                            </div>
                            <div class="user-stat">
                                <div class="stat-value"><?php echo !empty($user['experience_years']) ? $user['experience_years'] : '0'; ?>+</div>
                                <div class="stat-label">Лет опыта</div>
                            </div>
                        </div>
                        
                        <?php if (!empty($user['specialization'])): ?>
                            <div class="additional-info">
                                <h4>Специализация</h4>
                                <p><?php echo htmlspecialchars($user['specialization']); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($user['description'])): ?>
                            <div class="additional-info">
                                <h4>О себе</h4>
                                <p>
                                    <?php echo nl2br(htmlspecialchars(substr($user['description'], 0, 150))); ?>
                                    <?php if (strlen($user['description']) > 150): ?>...<?php endif; ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Основная форма -->
                <div class="profile-content">
                    <form class="profile-form hover-card" method="POST" enctype="multipart/form-data" id="profileForm">
                        <!-- Основная информация -->
                        <div class="form-section">
                            <h3><i class="fas fa-user"></i> Основная информация</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="name" class="required-field">Имя и фамилия</label>
                                    <input type="text" id="name" name="name" class="form-control"
                                           value="<?php echo htmlspecialchars($user['name']); ?>" 
                                           required minlength="2" maxlength="100">
                                    <div class="validation-error" id="nameError"></div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Телефон</label>
                                    <input type="tel" id="phone" name="phone" class="form-control"
                                           value="<?php echo htmlspecialchars($user['phone']); ?>" 
                                           placeholder="+7 (999) 123-45-67"
                                           pattern="[\d\s\-\+\(\)]+">
                                    <div class="validation-error" id="phoneError"></div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">О себе</label>
                                <textarea id="description" name="description" class="form-control"
                                          placeholder="Расскажите о своем опыте, подходе к работе, образовании..."
                                          maxlength="1000"><?php echo htmlspecialchars($user['description']); ?></textarea>
                                <div class="char-counter" id="charCounter">Символов: 0/1000</div>
                            </div>
                        </div>

                        <!-- Профессиональная информация -->
                        <div class="form-section">
                            <h3><i class="fas fa-briefcase"></i> Профессиональная информация</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="experience_years">Опыт работы (лет)</label>
                                    <input type="number" id="experience_years" name="experience_years" class="form-control"
                                           min="0" max="50" 
                                           value="<?php echo !empty($user['experience_years']) ? $user['experience_years'] : '0'; ?>">
                                    <div class="form-note">Укажите ваш опыт в годах</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="specialization">Специализация</label>
                                    <input type="text" id="specialization" name="specialization" class="form-control"
                                           value="<?php echo htmlspecialchars($user['specialization']); ?>" 
                                           placeholder="Например: Наращивание ресниц, Ламинирование"
                                           maxlength="200">
                                    <div class="form-note">Основные направления вашей работы</div>
                                </div>
                            </div>
                        </div>

                        <!-- Социальные сети -->
                        <div class="form-section">
                            <h3><i class="fas fa-share-alt"></i> Социальные сети</h3>
                            
                            <div class="social-inputs">
                                <div class="social-input">
                                    <span class="social-icon"><i class="fab fa-instagram"></i></span>
                                    <input type="text" name="instagram" class="form-control"
                                           value="<?php echo htmlspecialchars($user['instagram']); ?>" 
                                           placeholder="Instagram аккаунт (без @)"
                                           maxlength="50">
                                </div>
                                
                                <div class="social-input">
                                    <span class="social-icon"><i class="fab fa-telegram"></i></span>
                                    <input type="text" name="telegram" class="form-control"
                                           value="<?php echo htmlspecialchars($user['telegram']); ?>" 
                                           placeholder="Telegram аккаунт (без @)"
                                           maxlength="50">
                                </div>
                            </div>
                            <div class="form-note">Укажите только имя пользователя (без @)</div>
                        </div>

                        <!-- Безопасность -->
                        <div class="form-section">
                            <h3><i class="fas fa-lock"></i> Безопасность</h3>
                            
                            <div class="form-group">
                                <label for="password">Новый пароль</label>
                                <input type="password" id="password" name="password" class="form-control"
                                       placeholder="Оставьте пустым, если не хотите менять"
                                       minlength="6"
                                       pattern=".{6,}">
                                <div class="form-note">Минимум 6 символов. Оставьте пустым, чтобы не менять пароль.</div>
                                <div class="validation-error" id="passwordError"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Подтверждение пароля</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                       placeholder="Повторите новый пароль">
                                <div class="validation-error" id="confirmPasswordError"></div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn" id="submitBtn">
                                <i class="fas fa-save"></i> Сохранить изменения
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-undo"></i> Сбросить
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Overlay для загрузки -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>
    
    <script>
        // Предпросмотр аватара
        document.getElementById('avatarInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const avatarPreview = document.getElementById('avatarPreview');
                    avatarPreview.innerHTML = `<img src="${e.target.result}" alt="Предпросмотр аватара" style="width:100%;height:100%;object-fit:cover;">`;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Подсчет символов в описании
        const descriptionField = document.getElementById('description');
        const charCounter = document.getElementById('charCounter');
        
        if (descriptionField && charCounter) {
            function updateCharCounter() {
                const length = descriptionField.value.length;
                charCounter.textContent = `Символов: ${length}/1000`;
                charCounter.style.color = length > 1000 ? 'var(--error-color)' : '#888';
                
                if (length > 1000) {
                    descriptionField.classList.add('invalid');
                } else {
                    descriptionField.classList.remove('invalid');
                }
            }
            
            updateCharCounter(); // Инициализация
            descriptionField.addEventListener('input', updateCharCounter);
        }
        
        // Маска для телефона
        const phoneField = document.getElementById('phone');
        if (phoneField) {
            phoneField.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 0) {
                    if (!value.startsWith('7') && !value.startsWith('8')) {
                        value = '7' + value;
                    }
                    if (value.length <= 11) {
                        const formatted = value.replace(/(\d{1})(\d{3})(\d{3})(\d{2})(\d{2})/, '+$1 ($2) $3-$4-$5');
                        e.target.value = formatted;
                    }
                }
                
                // Валидация
                validatePhone();
            });
            
            function validatePhone() {
                const phoneError = document.getElementById('phoneError');
                const value = phoneField.value.trim();
                
                if (value && !/^[\d\s\-\+\(\)]+$/.test(value)) {
                    phoneField.classList.add('invalid');
                    phoneError.textContent = 'Некорректный формат телефона';
                    phoneError.style.display = 'block';
                    return false;
                } else {
                    phoneField.classList.remove('invalid');
                    phoneError.style.display = 'none';
                    return true;
                }
            }
        }
        
        // Валидация формы
        const profileForm = document.getElementById('profileForm');
        const submitBtn = document.getElementById('submitBtn');
        const loadingOverlay = document.getElementById('loadingOverlay');
        
        function validateForm() {
            let isValid = true;
            
            // Валидация имени
            const nameField = document.getElementById('name');
            const nameError = document.getElementById('nameError');
            if (!nameField.value.trim()) {
                nameField.classList.add('invalid');
                nameError.textContent = 'Имя обязательно для заполнения';
                nameError.style.display = 'block';
                isValid = false;
            } else if (nameField.value.trim().length < 2) {
                nameField.classList.add('invalid');
                nameError.textContent = 'Имя должно содержать минимум 2 символа';
                nameError.style.display = 'block';
                isValid = false;
            } else {
                nameField.classList.remove('invalid');
                nameError.style.display = 'none';
            }
            
            // Валидация пароля
            const passwordField = document.getElementById('password');
            const confirmPasswordField = document.getElementById('confirm_password');
            const passwordError = document.getElementById('passwordError');
            const confirmPasswordError = document.getElementById('confirmPasswordError');
            
            if (passwordField.value) {
                if (passwordField.value.length < 6) {
                    passwordField.classList.add('invalid');
                    passwordError.textContent = 'Пароль должен содержать минимум 6 символов';
                    passwordError.style.display = 'block';
                    isValid = false;
                } else {
                    passwordField.classList.remove('invalid');
                    passwordError.style.display = 'none';
                }
                
                if (passwordField.value !== confirmPasswordField.value) {
                    confirmPasswordField.classList.add('invalid');
                    confirmPasswordError.textContent = 'Пароли не совпадают';
                    confirmPasswordError.style.display = 'block';
                    isValid = false;
                } else {
                    confirmPasswordField.classList.remove('invalid');
                    confirmPasswordError.style.display = 'none';
                }
            }
            
            return isValid;
        }
        
        // Обработка отправки формы
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!validateForm()) {
                return false;
            }
            
            // Проверка паролей
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                alert('Пароли не совпадают!');
                return false;
            }
            
            if (password && password.length < 6) {
                alert('Пароль должен содержать минимум 6 символов!');
                return false;
            }
            
            // Проверка описания
            if (descriptionField.value.length > 1000) {
                alert('Описание не должно превышать 1000 символов!');
                descriptionField.focus();
                return false;
            }
            
            // Показать индикатор загрузки
            loadingOverlay.style.display = 'flex';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Сохранение...';
            
            // Отправить форму
            setTimeout(() => {
                this.submit();
            }, 500);
            
            return true;
        });
        
        // Сброс валидации при изменении полей
        const formFields = profileForm.querySelectorAll('input, textarea');
        formFields.forEach(field => {
            field.addEventListener('input', function() {
                this.classList.remove('invalid');
                const errorElement = document.getElementById(this.id + 'Error');
                if (errorElement) {
                    errorElement.style.display = 'none';
                }
            });
        });
        
        // Валидация при потере фокуса
        if (phoneField) {
            phoneField.addEventListener('blur', function() {
                validatePhone();
            });
        }
        
        // Отмена загрузки при разрыве соединения
        window.addEventListener('beforeunload', function() {
            if (submitBtn.disabled) {
                loadingOverlay.style.display = 'none';
            }
        });
        
        // Обработка нажатия клавиш
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                loadingOverlay.style.display = 'none';
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Сохранить изменения';
            }
        });
    </script>
    
    <?php if (file_exists('JAVA/profile.js')): ?>
        <script src="JAVA/profile.js"></script>
    <?php endif; ?>
</body>
</html>