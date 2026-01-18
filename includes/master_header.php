<?php
require_once 'config.php';
if (!isLoggedIn() || !isMaster()) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - LashPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <header class="top-header">
        <div class="container">
            <nav>
                <div class="logo">
                    <i class="fas fa-eye"></i>
                    <span>LashPro</span>
                </div>
                <div class="header-user">
                    <span>Добро пожаловать, <?php echo $_SESSION['user_name']; ?>!</span>
                    <a href="index.php" class="btn-small"><i class="fas fa-home"></i> На сайт</a>
                    <a href="logout.php" class="btn-small btn-secondary"><i class="fas fa-sign-out-alt"></i> Выйти</a>
                </div>
            </nav>
        </div>
    </header>