<?php
require_once 'config.php';

// Инициализируем сессию
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Создаем подключение к БД
$pdo = null;
try {
    $pdo = getDBConnection();
} catch (Exception $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Определяем, какая форма отправлена (вход, регистрация или вход с выбором роли)
    if (isset($_POST['login'])) {
        // Обработка входа
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        // Прямое сравнение паролей (без хэширования)
        if ($user && $user['password'] === $password) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            
            // Обновляем время последнего входа
            $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->execute([$user['id']]);
            
            // Если пользователь клиент - сразу перенаправляем в профиль клиента
            if ($user['role'] === 'client') {
                header("Location: client_profile.php");
                exit();
            }
            
            // Проверяем, когда пользователь зарегистрирован
            $created_at = new DateTime($user['created_at']);
            $now = new DateTime();
            $interval = $now->diff($created_at);
            $days_since_registration = $interval->days;
            
            // Показываем модальное окно выбора роли только для старых пользователей и администраторов
            if (($days_since_registration > 7 && $user['role'] === 'master') || $user['role'] === 'admin') {
                $_SESSION['show_role_modal'] = true;
                $_SESSION['user_id_for_role'] = $user['id'];
                $_SESSION['temp_role'] = $user['role'];
                
                // Перенаправляем на эту же страницу для показа модального окна
                header("Location: login.php");
                exit();
            } else {
                // Новые пользователи (менее 7 дней) не могут войти как мастера
                if ($user['role'] === 'master') {
                    $error = "Для входа под ролью мастера требуется подтверждение администратора. Пожалуйста, обратитесь к администратору.";
                } else {
                    // Для остальных ролей перенаправляем на дашборд
                    header("Location: dashboard.php");
                    exit();
                }
            }
        } else {
            $error = "Неверный email или пароль";
        }
    } 
    elseif (isset($_POST['register'])) {
        // Обработка регистрации
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);
        
        // Валидация
        if (empty($name) || empty($email) || empty($password)) {
            $register_error = "Все поля обязательны для заполнения";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $register_error = "Некорректный email адрес";
        } elseif ($password !== $confirm_password) {
            $register_error = "Пароли не совпадают";
        } elseif (strlen($password) < 6) {
            $register_error = "Пароль должен содержать минимум 6 символов";
        } else {
            // Проверка существования email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $register_error = "Пользователь с таким email уже существует";
            } else {
                // Создание нового пользователя ТОЛЬКО как клиента
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, 'client', NOW())");
                if ($stmt->execute([$name, $email, $password])) {
                    $register_success = "Регистрация успешна! Теперь вы можете войти как клиент.";
                    // Автоматически заполняем поле email для входа
                    $_POST['email'] = $email;
                } else {
                    $register_error = "Ошибка при регистрации. Попробуйте еще раз.";
                }
            }
        }
    }
    elseif (isset($_POST['select_role'])) {
        // Обработка выбора роли из модального окна
        $selected_role = $_POST['role'];
        $user_id = $_SESSION['user_id_for_role'];
        
        // Обновляем выбранную роль в сессии
        $_SESSION['user_role'] = $selected_role;
        
        // Обновляем роль в базе данных
        $updateStmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $updateStmt->execute([$selected_role, $user_id]);
        
        // Очищаем флаг показа модального окна
        unset($_SESSION['show_role_modal']);
        unset($_SESSION['user_id_for_role']);
        unset($_SESSION['temp_role']);
        
        // Перенаправляем в зависимости от выбранной роли
        if ($selected_role === 'admin') {
            header("Location: admin.php");
        } elseif ($selected_role === 'client') {
            header("Location: client_profile.php");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход и регистрация - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/login.css">
    <style>
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
        }
        .tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            background: none;
            border: none;
            font-size: 16px;
            color: #666;
            transition: all 0.3s;
        }
        .tab.active {
            color: #8a2be2;
            border-bottom: 2px solid #8a2be2;
            font-weight: 600;
        }
        .form-container {
            display: none;
        }
        .form-container.active {
            display: block;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        .switch-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .switch-link a {
            color: #8a2be2;
            text-decoration: none;
            font-weight: 500;
        }
        .switch-link a:hover {
            text-decoration: underline;
        }
        .role-options {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin: 15px 0;
        }
        .role-option {
            display: flex;
            align-items: center;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .role-option:hover {
            background-color: #f5f5f5;
            border-color: #8a2be2;
        }
        .role-option input {
            margin-right: 10px;
        }
        .role-option i {
            margin-right: 10px;
            font-size: 20px;
            color: #8a2be2;
        }
        .role-option .role-info {
            flex-grow: 1;
        }
        .role-option .role-name {
            font-weight: 600;
            color: #333;
        }
        .role-option .role-desc {
            font-size: 12px;
            color: #666;
            margin-top: 2px;
        }
        .role-option.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background-color: #f9f9f9;
        }
        .role-option.disabled:hover {
            border-color: #ddd;
            background-color: #f9f9f9;
        }
        .role-note {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            padding-left: 32px;
        }
        
        /* Модальное окно */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal {
            background-color: white;
            border-radius: 12px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: modalAppear 0.3s ease-out;
        }
        @keyframes modalAppear {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .modal-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .modal-header h2 {
            color: #8a2be2;
            margin-bottom: 8px;
        }
        .modal-header p {
            color: #666;
            font-size: 14px;
        }
        .modal-actions {
            display: flex;
            justify-content: center;
            margin-top: 25px;
            gap: 10px;
        }
        .modal-actions .btn {
            min-width: 120px;
        }
        .btn-secondary {
            background-color: #6c757d;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
        }
        .info-message {
            background-color: #e7f3ff;
            color: #0c5460;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #b8daff;
            font-size: 14px;
        }
        .info-message i {
            color: #17a2b8;
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="logo">
                <i class="fas fa-eye"></i>
                <h1>LashPro</h1>
            </div>
            
            <?php if (isset($error) && !isset($_SESSION['show_role_modal'])): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="info-message">
                <i class="fas fa-info-circle"></i>
                <strong>Внимание:</strong> Новые пользователи регистрируются только как клиенты. Для получения роли мастера требуется подтверждение администратора.
            </div>
            
            <div class="tabs">
                <button class="tab active" onclick="showForm('login')">Вход</button>
                <button class="tab" onclick="showForm('register')">Регистрация</button>
            </div>
            
            <!-- Форма входа -->
            <div id="login-form" class="form-container active">
                <?php if (isset($register_success)): ?>
                    <div class="success"><?php echo $register_success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Пароль</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" name="login" class="btn">Войти</button>
                </form>
                
                <div class="switch-link">
                    <p>Нет аккаунта? <a href="javascript:void(0);" onclick="showForm('register')">Зарегистрируйтесь</a></p>
                </div>
            </div>
            
            <!-- Форма регистрации -->
            <div id="register-form" class="form-container">
                <?php if (isset($register_error)): ?>
                    <div class="error"><?php echo $register_error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="reg_name">Имя</label>
                        <input type="text" id="reg_name" name="name" required 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_email">Email</label>
                        <input type="email" id="reg_email" name="email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="reg_password">Пароль (минимум 6 символов)</label>
                        <input type="password" id="reg_password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Подтвердите пароль</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    
                    <div class="info-message" style="margin-top: 15px;">
                        <i class="fas fa-user-check"></i>
                        Все новые пользователи регистрируются как клиенты. Для получения роли мастера обратитесь к администратору после регистрации.
                    </div>
                    
                    <button type="submit" name="register" class="btn">Зарегистрироваться</button>
                </form>
                
                <div class="switch-link">
                    <p>Уже есть аккаунт? <a href="javascript:void(0);" onclick="showForm('login')">Войдите</a></p>
                </div>
            </div>
            
            <div class="links">
                <p><a href="index.php">← Вернуться на главную</a></p>
            </div>
            
            <div class="test-accounts">
                <h3>Тестовые аккаунты:</h3>
                <div class="account-item">
                    <strong>Администратор:</strong> admin@lashpro.ru / 123456
                </div>
                <div class="account-item">
                    <strong>Мастер Анна (старый аккаунт):</strong> anna@lashpro.ru / 123456
                </div>
                <div class="account-item">
                    <strong>Мастер Мария (старый аккаунт):</strong> maria@lashpro.ru / 123456
                </div>
                <div class="account-item">
                    <strong>Мастер Елена (старый аккаунт):</strong> elena@lashpro.ru / 123456
                </div>
                <div class="account-item">
                    <strong>Мастер Ольга (старый аккаунт):</strong> olga@lashpro.ru / 123456
                </div>
                <div class="account-item">
                    <strong>Клиент Ирина:</strong> irina@lashpro.ru / 123456
                </div>
                <div class="account-item">
                    <strong>Новый клиент:</strong> client@lashpro.ru / 123456
                </div>
            </div>
        </div>
    </div>
    
    <!-- Модальное окно выбора роли -->
    <div id="roleModal" class="modal-overlay <?php echo isset($_SESSION['show_role_modal']) ? 'active' : ''; ?>">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-user-cog"></i> Выберите режим входа</h2>
                <p>Вы успешно вошли в систему! Выберите, под какой ролью продолжить работу.</p>
            </div>
            
            <form method="POST" action="">
                <div class="role-options">
                    <?php if (isset($_SESSION['temp_role']) && $_SESSION['temp_role'] === 'admin'): ?>
                    <label class="role-option">
                        <input type="radio" name="role" value="admin" checked>
                        <i class="fas fa-crown"></i>
                        <div class="role-info">
                            <div class="role-name">Администратор</div>
                            <div class="role-desc">Полный доступ ко всем функциям системы</div>
                        </div>
                    </label>
                    <?php endif; ?>
                    
                    <?php 
                    if (isset($_SESSION['temp_role']) && ($_SESSION['temp_role'] === 'master' || $_SESSION['temp_role'] === 'admin')):
                        // Проверяем, когда пользователь зарегистрирован
                        if (isset($_SESSION['user_id_for_role'])) {
                            $stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id_for_role']]);
                            $user = $stmt->fetch();
                            
                            if ($user) {
                                $created_at = new DateTime($user['created_at']);
                                $now = new DateTime();
                                $interval = $now->diff($created_at);
                                $days_since_registration = $interval->days;
                                $is_old_user = $days_since_registration > 7;
                            } else {
                                $is_old_user = false;
                            }
                        } else {
                            $is_old_user = false;
                        }
                    ?>
                    <label class="role-option <?php echo !$is_old_user ? 'disabled' : ''; ?>">
                        <input type="radio" name="role" value="master" 
                               <?php echo ($is_old_user && (!isset($_SESSION['temp_role']) || $_SESSION['temp_role'] !== 'admin')) ? 'checked' : ''; ?>
                               <?php echo !$is_old_user ? 'disabled' : ''; ?>>
                        <i class="fas fa-user-tie"></i>
                        <div class="role-info">
                            <div class="role-name">Мастер</div>
                            <div class="role-desc">Управление записями, клиентами и расписанием</div>
                            <?php if (!$is_old_user): ?>
                            <div class="role-note">
                                <i class="fas fa-exclamation-triangle"></i> Доступно только для пользователей старше 7 дней
                            </div>
                            <?php endif; ?>
                        </div>
                    </label>
                    <?php endif; ?>
                    
                    <label class="role-option">
                        <input type="radio" name="role" value="client" 
                               <?php echo (!isset($_SESSION['temp_role']) || $_SESSION['temp_role'] === 'client') ? 'checked' : ''; ?>>
                        <i class="fas fa-user"></i>
                        <div class="role-info">
                            <div class="role-name">Клиент</div>
                            <div class="role-desc">Просмотр и запись на услуги мастеров</div>
                        </div>
                    </label>
                </div>
                
                <div class="info-message" style="margin-top: 15px;">
                    <i class="fas fa-clock"></i>
                    <strong>Примечание:</strong> Роль мастера доступна только для пользователей, зарегистрированных более 7 дней назад. Для новых пользователей требуется подтверждение администратора.
                </div>
                
                <div class="modal-actions">
                    <button type="submit" name="select_role" class="btn">Продолжить</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Отмена</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function showForm(formType) {
            // Управление табами
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Управление формами
            document.querySelectorAll('.form-container').forEach(form => {
                form.classList.remove('active');
            });
            
            // Активация выбранной формы
            if (formType === 'login') {
                document.querySelector('.tab:first-child').classList.add('active');
                document.getElementById('login-form').classList.add('active');
            } else {
                document.querySelector('.tab:last-child').classList.add('active');
                document.getElementById('register-form').classList.add('active');
            }
        }
        
        function closeModal() {
            document.getElementById('roleModal').classList.remove('active');
            // Перенаправляем на страницу входа
            window.location.href = 'login.php';
        }
        
        // При загрузке страницы проверяем, была ли ошибка регистрации
        window.onload = function() {
            <?php if (isset($register_error)): ?>
                showForm('register');
            <?php endif; ?>
            
            // Показываем модальное окно, если нужно
            <?php if (isset($_SESSION['show_role_modal'])): ?>
                document.getElementById('roleModal').classList.add('active');
            <?php endif; ?>
        };
        
        // Закрытие модального окна при клике вне его
        document.getElementById('roleModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Закрытие модального окна при нажатии Esc
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
    
    <?php
    // Очищаем сессионные переменные после использования
    if (isset($_SESSION['show_role_modal'])) {
        unset($_SESSION['show_role_modal']);
        unset($_SESSION['user_id_for_role']);
        unset($_SESSION['temp_role']);
    }
    ?>
</body>
</html>