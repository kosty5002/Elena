<aside class="sidebar admin-sidebar">
    <div class="user-info">
        <div class="user-avatar">
            <i class="fas fa-user-shield"></i>
        </div>
        <h3><?php echo $_SESSION['user_name']; ?></h3>
        <p>Администратор</p>
    </div>
    
    <nav class="sidebar-nav">
        <a href="admin.php">
            <i class="fas fa-tachometer-alt"></i> Дашборд
        </a>
        <a href="admin_users.php">
            <i class="fas fa-users"></i> Пользователи
        </a>
        <a href="admin_services.php">
            <i class="fas fa-spa"></i> Услуги
        </a>
        <a href="admin_bookings.php">
            <i class="fas fa-calendar-alt"></i> Записи
        </a>
        <a href="admin_reviews.php">
            <i class="fas fa-star"></i> Отзывы
        </a>
        <a href="admin_settings.php">
            <i class="fas fa-cog"></i> Настройки
        </a>
        <a href="admin_reports.php">
            <i class="fas fa-chart-bar"></i> Отчеты
        </a>
    </nav>
</aside>