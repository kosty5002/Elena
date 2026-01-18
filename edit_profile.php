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

// Получаем информацию о клиенте
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$client = $stmt->fetch();

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Валидация
    if (empty($name)) {
        $error = "Имя обязательно для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Некорректный email адрес";
    } else {
        // Проверяем, не занят ли email другим пользователем
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_stmt->execute([$email, $_SESSION['user_id']]);
        
        if ($check_stmt->fetch()) {
            $error = "Этот email уже используется другим пользователем";
        } else {
            // Обновляем профиль
            $update_stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
            if ($update_stmt->execute([$name, $email, $phone, $address, $_SESSION['user_id']])) {
                // Обновляем данные в сессии
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                $success = "Профиль успешно обновлен!";
                // Обновляем данные клиента
                $client['name'] = $name;
                $client['email'] = $email;
                $client['phone'] = $phone;
                $client['address'] = $address;
            } else {
                $error = "Ошибка при обновлении профиля";
            }
        }
    }
}

// Обработка смены пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Проверка текущего пароля (без хэширования)
    if ($client['password'] !== $current_password) {
        $error = "Неверный текущий пароль";
    } elseif (strlen($new_password) < 6) {
        $error = "Новый пароль должен содержать минимум 6 символов";
    } elseif ($new_password !== $confirm_password) {
        $error = "Новые пароли не совпадают";
    } else {
        // Обновляем пароль
        $update_stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        if ($update_stmt->execute([$new_password, $_SESSION['user_id']])) {
            $success = "Пароль успешно изменен!";
        } else {
            $error = "Ошибка при изменении пароля";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование профиля - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #8a2be2, #9370db);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 24px;
        }
        
        .back-btn {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .content {
            padding: 30px;
        }
        
        .tabs {
            display: flex;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .tab {
            padding: 15px 25px;
            background: none;
            border: none;
            font-size: 16px;
            color: #666;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .tab.active {
            color: #8a2be2;
            border-bottom-color: #8a2be2;
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .profile-form {
            background: #f8f5ff;
            border-radius: 12px;
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #8a2be2;
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.1);
        }
        
        .btn {
            background: linear-gradient(135deg, #8a2be2, #9370db);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(138, 43, 226, 0.3);
        }
        
        .btn-block {
            width: 100%;
            justify-content: center;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .profile-info {
            background: white;
            border: 2px solid #e0e0ff;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .info-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #8a2be2, #9370db);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: bold;
        }
        
        .user-details h3 {
            color: #333;
            margin-bottom: 5px;
            font-size: 22px;
        }
        
        .user-role {
            background: #e7f3ff;
            color: #0c5460;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .info-label {
            font-size: 14px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-value {
            font-size: 16px;
            color: #333;
            font-weight: 600;
        }
        
        .password-rules {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .password-rules h4 {
            color: #856404;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .password-rules ul {
            margin-left: 20px;
            color: #856404;
        }
        
        .password-rules li {
            margin-bottom: 5px;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                text-align: left;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .info-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-edit"></i> Редактирование профиля</h1>
            <a href="client_profile.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Назад в профиль
            </a>
        </div>
        
        <div class="content">
            <?php if ($error): ?>
                <div class="error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-info">
                <div class="info-header">
                    <div class="avatar">
                        <?php echo mb_substr($client['name'], 0, 1, 'UTF-8'); ?>
                    </div>
                    <div class="user-details">
                        <h3><?php echo htmlspecialchars($client['name']); ?></h3>
                        <span class="user-role">
                            <i class="fas fa-user"></i> Клиент
                        </span>
                    </div>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-envelope"></i> Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($client['email']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-phone"></i> Телефон:</span>
                        <span class="info-value"><?php echo $client['phone'] ? htmlspecialchars($client['phone']) : 'Не указан'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-map-marker-alt"></i> Адрес:</span>
                        <span class="info-value"><?php echo $client['address'] ? htmlspecialchars($client['address']) : 'Не указан'; ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label"><i class="fas fa-calendar-plus"></i> Дата регистрации:</span>
                        <span class="info-value"><?php echo date('d.m.Y', strtotime($client['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="tabs">
                <button class="tab active" onclick="showTab('personal')">Личные данные</button>
                <button class="tab" onclick="showTab('password')">Смена пароля</button>
            </div>
            
            <div id="personal-tab" class="tab-content active">
                <div class="profile-form">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="name"><i class="fas fa-user"></i> Имя *</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($client['name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($client['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone"><i class="fas fa-phone"></i> Телефон</label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($client['phone'] ?? ''); ?>"
                                   pattern="[\+]\d{1,3}\d{10}" 
                                   placeholder="+7XXXXXXXXXX">
                        </div>
                        
                        <div class="form-group">
                            <label for="address"><i class="fas fa-map-marker-alt"></i> Адрес</label>
                            <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($client['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-block">
                            <i class="fas fa-save"></i> Сохранить изменения
                        </button>
                    </form>
                </div>
            </div>
            
            <div id="password-tab" class="tab-content">
                <div class="profile-form">
                    <div class="password-rules">
                        <h4><i class="fas fa-shield-alt"></i> Требования к паролю:</h4>
                        <ul>
                            <li>Минимум 6 символов</li>
                            <li>Не используйте слишком простые пароли (123456, qwerty, password)</li>
                            <li>Рекомендуется использовать буквы, цифры и специальные символы</li>
                        </ul>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="current_password"><i class="fas fa-lock"></i> Текущий пароль *</label>
                            <input type="password" id="current_password" name="current_password" 
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password"><i class="fas fa-key"></i> Новый пароль *</label>
                            <input type="password" id="new_password" name="new_password" 
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password"><i class="fas fa-key"></i> Подтвердите новый пароль *</label>
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   class="form-control" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-block">
                            <i class="fas fa-sync-alt"></i> Сменить пароль
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Управление табами
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Управление контентом
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Активация выбранного таба
            event.target.classList.add('active');
            document.getElementById(tabName + '-tab').classList.add('active');
        }
        
        // Маска для телефона
        const phoneInput = document.getElementById('phone');
        phoneInput.addEventListener('input', function(e) {
            let x = e.target.value.replace(/\D/g, '').match(/(\d{0,1})(\d{0,3})(\d{0,3})(\d{0,2})(\d{0,2})/);
            e.target.value = '+7' + ' ' + (x[2] ? '(' + x[2] : '') + (x[3] ? ') ' + x[3] : '') + (x[4] ? '-' + x[4] : '') + (x[5] ? '-' + x[5] : '');
        });
        
        // Показать/скрыть пароль
        const passwordInputs = document.querySelectorAll('input[type="password"]');
        passwordInputs.forEach(input => {
            const parent = input.parentElement;
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
            toggleBtn.style.cssText = `
                position: absolute;
                right: 10px;
                top: 35px;
                background: none;
                border: none;
                color: #666;
                cursor: pointer;
            `;
            parent.style.position = 'relative';
            parent.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        });
    </script>
</body>
</html>