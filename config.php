<?php
// config.php
session_start();

// Конфигурация базы данных
define('DB_HOST', 'localhost');
define('DB_NAME', 'lashpro_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Функция подключения к БД
function getDBConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch(PDOException $e) {
        // В режиме разработки показываем ошибку
        if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
            die("Ошибка подключения к базе данных: " . $e->getMessage());
        } else {
            // На продакшене - логируем и показываем общую ошибку
            error_log("Database connection error: " . $e->getMessage());
            die("Ошибка подключения к базе данных. Пожалуйста, попробуйте позже.");
        }
    }
}

// Проверка авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isMaster() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'master';
}

// Функция для дебага
function debug($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
}
?>