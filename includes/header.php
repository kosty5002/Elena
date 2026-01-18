<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LashPro - Запись на наращивание ресниц</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Стили для навигации */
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
            --shadow-md: 0 4px 20px rgba(109, 70, 107, 0.12);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            padding-bottom: 70px;
        }
        
        .container {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 24px;
        }
        
        /* Шапка */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 2px 8px rgba(109, 70, 107, 0.08);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: var(--transition);
        }
        
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }
        
        .logo {
            display: flex;
            align-items: center;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-color);
            text-decoration: none;
        }
        
        .logo i {
            margin-right: 10px;
            font-size: 2rem;
            color: var(--accent-color);
        }
        
        .nav-links {
            display: flex;
            list-style: none;
            gap: 25px;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: var(--text-color);
            font-weight: 600;
            padding: 8px 12px;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .nav-links a:hover {
            background: var(--secondary-color);
            color: var(--accent-color);
        }
        
        .nav-links a.active {
            background: var(--primary-gradient);
            color: white;
        }
        
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--dark-color);
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
        }
        
        /* Мобильное нижнее меню */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(217, 164, 201, 0.2);
            box-shadow: 0 -4px 20px rgba(109, 70, 107, 0.1);
            z-index: 999;
            display: none;
        }
        
        .mobile-nav-container {
            display: flex;
            justify-content: space-around;
            align-items: center;
            padding: 10px 0;
        }
        
        .mobile-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 12px;
            transition: var(--transition);
            flex: 1;
            max-width: 80px;
        }
        
        .mobile-nav-item i {
            font-size: 1.3rem;
            margin-bottom: 4px;
            color: var(--dark-color);
            transition: var(--transition);
        }
        
        .mobile-nav-label {
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--text-color);
            transition: var(--transition);
        }
        
        .mobile-nav-item.active {
            background: var(--primary-gradient);
        }
        
        .mobile-nav-item.active i,
        .mobile-nav-item.active .mobile-nav-label {
            color: white;
        }
        
        .mobile-nav-item:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .mobile-nav-item:hover i {
            color: var(--accent-color);
        }
        
        /* Адаптация */
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .nav-links {
                display: none;
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: var(--shadow-md);
                z-index: 999;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links li {
                width: 100%;
            }
            
            .nav-links a {
                justify-content: flex-start;
                padding: 15px;
            }
            
            .mobile-bottom-nav {
                display: block;
            }
            
            .nav-text {
                display: inline;
            }
        }
        
        @media (min-width: 769px) {
            .mobile-bottom-nav {
                display: none !important;
            }
        }
        
        @media (max-width: 480px) {
            .mobile-nav-item {
                padding: 6px 8px;
                max-width: 70px;
            }
            
            .mobile-nav-item i {
                font-size: 1.2rem;
            }
            
            .mobile-nav-label {
                font-size: 0.7rem;
            }
        }
    </style>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Шапка -->
    <header>
        <div class="container">
            <nav>
                <a href="index.php" class="logo">
                    <i class="fas fa-eye"></i>
                    <span>LashPro</span>
                </a>
                <ul class="nav-links">
                    <li><a href="index.php#home" class="nav-link">
                        <i class="fas fa-home"></i>
                        <span class="nav-text">Главная</span>
                    </a></li>
                    <li><a href="index.php#master" class="nav-link">
                        <i class="fas fa-user"></i>
                        <span class="nav-text">Мастер</span>
                    </a></li>
                    <li><a href="index.php#booking" class="nav-link">
                        <i class="fas fa-calendar-alt"></i>
                        <span class="nav-text">Запись</span>
                    </a></li>
                    <li><a href="index.php#reviews" class="nav-link">
                        <i class="fas fa-star"></i>
                        <span class="nav-text">Отзывы</span>
                    </a></li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <li><a href="admin.php" class="nav-link">
                                <i class="fas fa-user-shield"></i>
                                <span class="nav-text">Админ</span>
                            </a></li>
                        <?php else: ?>
                            <li><a href="client_profile.php" class="nav-link">
                                <i class="fas fa-user-circle"></i>
                                <span class="nav-text">Личный кабинет</span>
                            </a></li>
                        <?php endif; ?>
                        <li><a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            <span class="nav-text">Выйти</span>
                        </a></li>
                    <?php else: ?>
                        <li><a href="login.php" class="nav-link">
                            <i class="fas fa-sign-in-alt"></i>
                            <span class="nav-text">Вход</span>
                        </a></li>
                    <?php endif; ?>
                </ul>
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Открыть меню">
                    <i class="fas fa-bars"></i>
                </button>
            </nav>
        </div>
    </header>

    <!-- Мобильное нижнее меню -->
    <nav class="mobile-bottom-nav">
        <div class="mobile-nav-container">
            <a href="index.php#home" class="mobile-nav-item" data-nav="home">
                <i class="fas fa-home"></i>
                <span class="mobile-nav-label">Главная</span>
            </a>
            <a href="index.php#master" class="mobile-nav-item" data-nav="master">
                <i class="fas fa-user"></i>
                <span class="mobile-nav-label">Мастер</span>
            </a>
            <a href="index.php#booking" class="mobile-nav-item" data-nav="booking">
                <i class="fas fa-calendar-alt"></i>
                <span class="mobile-nav-label">Запись</span>
            </a>
            <a href="index.php#reviews" class="mobile-nav-item" data-nav="reviews">
                <i class="fas fa-star"></i>
                <span class="mobile-nav-label">Отзывы</span>
            </a>
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="admin.php" class="mobile-nav-item" data-nav="admin">
                        <i class="fas fa-user-shield"></i>
                        <span class="mobile-nav-label">Админ</span>
                    </a>
                <?php else: ?>
                    <a href="client_profile.php" class="mobile-nav-item" data-nav="client_profile">
                        <i class="fas fa-user-circle"></i>
                        <span class="mobile-nav-label">Личный кабинет</span>
                    </a>
                <?php endif; ?>
                <a href="logout.php" class="mobile-nav-item" data-nav="logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="mobile-nav-label">Выйти</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="mobile-nav-item" data-nav="login">
                    <i class="fas fa-sign-in-alt"></i>
                    <span class="mobile-nav-label">Вход</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Основной контент -->
    

    <script>
        // Скрипт для навигации
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const navLinks = document.querySelector('.nav-links');
            const mobileNavItems = document.querySelectorAll('.mobile-nav-item');
            const navLinksItems = document.querySelectorAll('.nav-link');
            
            // Функция для установки активного состояния
            function setActiveNav() {
                const currentPath = window.location.pathname;
                const currentHash = window.location.hash.substring(1);
                
                // Убираем активные классы
                mobileNavItems.forEach(item => item.classList.remove('active'));
                navLinksItems.forEach(item => item.classList.remove('active'));
                
                // Устанавливаем активный элемент
                if (currentHash) {
                    const activeMobileItem = document.querySelector(`.mobile-nav-item[data-nav="${currentHash}"]`);
                    const activeNavLink = document.querySelector(`.nav-link[href*="${currentHash}"]`);
                    
                    if (activeMobileItem) activeMobileItem.classList.add('active');
                    if (activeNavLink) activeNavLink.classList.add('active');
                } else if (currentPath.includes('client_profile.php')) {
                    document.querySelector('[data-nav="client_profile"]')?.classList.add('active');
                    document.querySelector('a[href="client_profile.php"]')?.classList.add('active');
                } else if (currentPath.includes('dashboard.php')) {
                    document.querySelector('[data-nav="client_profile"]')?.classList.add('active');
                    document.querySelector('a[href="client_profile.php"]')?.classList.add('active');
                } else if (currentPath.includes('admin.php')) {
                    document.querySelector('[data-nav="admin"]')?.classList.add('active');
                    document.querySelector('a[href="admin.php"]')?.classList.add('active');
                } else if (currentPath.includes('login.php')) {
                    document.querySelector('[data-nav="login"]')?.classList.add('active');
                    document.querySelector('a[href="login.php"]')?.classList.add('active');
                } else {
                    document.querySelector('[data-nav="home"]')?.classList.add('active');
                    document.querySelector('a[href*="#home"]')?.classList.add('active');
                }
            }
            
            // Инициализация активного состояния
            setActiveNav();
            
            // Обработка кликов по якорям
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href !== '#') {
                        setTimeout(() => {
                            const navId = href.substring(href.indexOf('#') + 1);
                            setActiveNav();
                        }, 100);
                    }
                });
            });
            
            // Переключение основного меню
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
            
            // Закрытие меню при клике на ссылку
            document.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    navLinks.classList.remove('active');
                    if (mobileMenuBtn) {
                        const icon = mobileMenuBtn.querySelector('i');
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                        mobileMenuBtn.setAttribute('aria-label', 'Открыть меню');
                    }
                });
            });
            
            // Обработка кликов по мобильному меню
            mobileNavItems.forEach(item => {
                item.addEventListener('click', function() {
                    // Устанавливаем активный элемент
                    mobileNavItems.forEach(i => i.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Закрываем основное меню если открыто
                    navLinks.classList.remove('active');
                    if (mobileMenuBtn) {
                        const icon = mobileMenuBtn.querySelector('i');
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                        mobileMenuBtn.setAttribute('aria-label', 'Открыть меню');
                    }
                });
            });
            
            // Прячем шапку при скролле вниз на мобильных
            let lastScrollTop = 0;
            const header = document.querySelector('header');
            const mobileBottomNav = document.querySelector('.mobile-bottom-nav');
            
            if (window.innerWidth <= 768) {
                window.addEventListener('scroll', function() {
                    let scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                    
                    if (scrollTop > lastScrollTop && scrollTop > 100) {
                        // Скролл вниз
                        header.style.transform = 'translateY(-100%)';
                    } else {
                        // Скролл вверх
                        header.style.transform = 'translateY(0)';
                    }
                    
                    lastScrollTop = scrollTop;
                });
            }
        });
    </script>
</body>
</html>