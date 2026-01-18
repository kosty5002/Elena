<aside class="sidebar">
    <div class="user-info">
        <div class="user-avatar">
            <i class="fas fa-user"></i>
        </div>
        <h3><?php echo $_SESSION['user_name']; ?></h3>
        <p>Мастер</p>
    </div>
    
    <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i> Главная
                </a>
                <a href="bookings.php">
                    <i class="fas fa-calendar-alt"></i> Записи
                </a>
                <a href="schedule.php">
                    <i class="fas fa-clock"></i> Расписание
                </a>
                <a href="reviews.php">
                    <i class="fas fa-star"></i> Отзывы
                </a>
                <a href="profile.php">
                    <i class="fas fa-user-cog"></i> Профиль
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </nav>
</aside>