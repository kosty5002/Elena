-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Янв 18 2026 г., 02:09
-- Версия сервера: 8.0.30
-- Версия PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `lashpro_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `appointments`
--

CREATE TABLE `appointments` (
  `id` int NOT NULL,
  `client_id` int NOT NULL,
  `master_id` int NOT NULL,
  `service_id` int NOT NULL,
  `appointment_date` datetime NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','confirmed','cancelled','completed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `appointments`
--

INSERT INTO `appointments` (`id`, `client_id`, `master_id`, `service_id`, `appointment_date`, `notes`, `status`, `created_at`, `cancelled_at`) VALUES
(1, 8, 2, 1, '2026-01-16 14:30:00', '', 'cancelled', '2026-01-16 15:06:37', '2026-01-16 15:22:55'),
(2, 8, 2, 9, '2026-01-18 10:00:00', 'живот', 'confirmed', '2026-01-17 14:27:28', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `bookings`
--

CREATE TABLE `bookings` (
  `id` int NOT NULL,
  `booking_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `service_id` int DEFAULT NULL,
  `master_id` int DEFAULT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `end_time` time DEFAULT NULL COMMENT 'Время окончания (рассчитывается автоматически)',
  `status` enum('pending','confirmed','completed','cancelled','no_show') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `source` enum('website','phone','instagram','telegram','other') COLLATE utf8mb4_unicode_ci DEFAULT 'website',
  `reminder_sent` tinyint(1) DEFAULT '0',
  `payment_status` enum('unpaid','partial','paid') COLLATE utf8mb4_unicode_ci DEFAULT 'unpaid',
  `amount_paid` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `bookings`
--

INSERT INTO `bookings` (`id`, `booking_code`, `client_name`, `client_phone`, `client_email`, `service_id`, `master_id`, `booking_date`, `booking_time`, `end_time`, `status`, `notes`, `source`, `reminder_sent`, `payment_status`, `amount_paid`, `created_at`, `updated_at`) VALUES
(1, 'BK000001', 'Мария Козлова', '+7 (999) 111-22-33', 'maria@example.com', 1, 2, '2026-01-08', '14:00:00', '16:00:00', 'cancelled', NULL, 'website', 0, 'paid', '2500.00', '2026-01-07 16:25:15', '2026-01-09 06:26:56'),
(2, 'BK000002', 'Елена Смирнова', '+7 (999) 222-33-44', 'elena@example.com', 2, 2, '2026-01-09', '16:30:00', '19:00:00', 'pending', NULL, 'instagram', 0, 'unpaid', '0.00', '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(3, 'BK000003', 'Ольга Петрова', '+7 (999) 333-44-55', 'olga@example.com', 3, 3, '2026-01-10', '11:00:00', '14:00:00', 'confirmed', NULL, 'website', 0, 'partial', '1500.00', '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(4, 'BK000004', 'Анна Иванова', '+7 (999) 444-55-66', 'anna@example.com', 1, 4, '2026-01-08', '15:00:00', '17:00:00', 'completed', NULL, 'phone', 0, 'paid', '2500.00', '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(5, 'BK000005', 'Татьяна Сидорова', '+7 (999) 555-66-77', 'tanya@example.com', 4, 2, '2026-01-11', '12:00:00', '15:30:00', 'completed', NULL, 'telegram', 0, 'paid', '4000.00', '2026-01-07 16:25:15', '2026-01-08 22:14:18'),
(6, 'BK593800', 'Konstantin Efremchenko', '+7 (964) 272-85-75', '1@mail.ru', 4, 4, '2026-01-08', '10:00:00', '13:30:00', 'pending', NULL, 'website', 0, 'unpaid', '0.00', '2026-01-07 17:30:48', '2026-01-07 17:30:48'),
(8, 'BK459647', 'Konstantin Efremchenko', '+7 (964) 272-85-75', '1@mail.ru', 11, 2, '2026-01-09', '10:00:00', '10:30:00', 'pending', NULL, 'website', 0, 'unpaid', '0.00', '2026-01-08 22:13:54', '2026-01-08 22:13:54'),
(9, 'BK008586', 'Konstantin Efremchenko', '+7 (964) 272-85-75', '1@mail.ru', 4, 2, '2026-01-11', '19:00:00', '22:30:00', 'pending', NULL, 'website', 0, 'unpaid', '0.00', '2026-01-10 07:51:03', '2026-01-10 07:51:03'),
(10, 'BK184281', 'Ефремченко Константин Анатольевич', '+7 (964) 272-85-75', 'efremchenkok@mail.ru', 4, 4, '2026-01-11', '10:00:00', '13:30:00', 'pending', NULL, 'website', 0, 'unpaid', '0.00', '2026-01-10 13:49:19', '2026-01-10 13:49:19'),
(12, 'BK446361', 'Ефремченко Константин цццц', '+7 (964) 272-85-75', '1@mail.ru', 15, 4, '2026-01-17', '10:00:00', '11:30:00', 'pending', NULL, 'website', 0, 'unpaid', '0.00', '2026-01-16 07:09:33', '2026-01-16 07:09:33'),
(13, 'BK889305', 'Константин Ефремченко', '+7 (964) 272-85-75', 'kosty.t@inbox.ru', 11, 2, '2026-01-17', '16:00:00', '16:30:00', 'cancelled', NULL, 'website', 0, 'unpaid', '0.00', '2026-01-16 08:39:15', '2026-01-16 09:54:36');

--
-- Триггеры `bookings`
--
DELIMITER $$
CREATE TRIGGER `before_booking_insert` BEFORE INSERT ON `bookings` FOR EACH ROW BEGIN
    IF NEW.booking_code IS NULL THEN
        SET NEW.booking_code = CONCAT('BK', LPAD((SELECT COALESCE(MAX(CAST(SUBSTRING(booking_code, 3) AS UNSIGNED)), 0) + 1 FROM bookings), 6, '0'));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `holidays`
--

CREATE TABLE `holidays` (
  `id` int NOT NULL,
  `master_id` int DEFAULT NULL COMMENT 'NULL для общих выходных',
  `holiday_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_recurring` tinyint(1) DEFAULT '0' COMMENT 'Повторяется ежегодно',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('info','success','warning','error') COLLATE utf8mb4_unicode_ci DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `reviews`
--

CREATE TABLE `reviews` (
  `id` int NOT NULL,
  `booking_id` int DEFAULT NULL,
  `client_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` int NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `response` text COLLATE utf8mb4_unicode_ci COMMENT 'Ответ мастера/администратора',
  `is_approved` tinyint(1) DEFAULT '0',
  `is_featured` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Дамп данных таблицы `reviews`
--

INSERT INTO `reviews` (`id`, `booking_id`, `client_name`, `rating`, `comment`, `response`, `is_approved`, `is_featured`, `created_at`, `updated_at`) VALUES
(1, 1, 'Мария Козлова', 5, 'Анна - настоящий профессионал! Делает все очень аккуратно, учитывает все пожелания. Ресницы выглядят натурально и держатся более 3-х недель. Уже полгода хожу только к ней!', 'Спасибо за теплые слова, Мария! Всегда рада помочь вам стать еще прекраснее!', 1, 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(3, 3, 'Ольга Петрова', 5, 'Хожу к Марии уже больше года. Всегда идеальный результат! Чувствительные глаза, но у Марии никогда не было раздражения. Очень рекомендую этого мастера!', 'Ольга, спасибо за доверие и регулярные визиты!', 1, 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15');

-- --------------------------------------------------------

--
-- Структура таблицы `services`
--

CREATE TABLE `services` (
  `id` int NOT NULL,
  `category_id` int DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `duration` int NOT NULL COMMENT 'Длительность в минутах',
  `price` decimal(10,2) NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `master_id` int DEFAULT NULL COMMENT 'Если услуга привязана к конкретному мастеру',
  `is_popular` tinyint(1) DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `services`
--

INSERT INTO `services` (`id`, `category_id`, `name`, `description`, `duration`, `price`, `category`, `master_id`, `is_popular`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Классическое наращивание', 'Наращивание 1:1, максимально естественный эффект. Идеально для повседневного ношения.', 120, '2500.00', 'Наращивание', NULL, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(2, 1, '2D объем (Двойной)', 'Выразительный взгляд с двойным объемом. Подходит для особых мероприятий.', 150, '3000.00', 'Наращивание', NULL, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(3, 1, '3D объем (Тройной)', 'Эффект густых пушистых ресниц. Максимальная выразительность.', 180, '3500.00', 'Наращивание', NULL, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(4, 1, 'Голливудский объем', 'Экстра-объем для фотосессий и торжественных мероприятий.', 210, '4000.00', 'Наращивание', 2, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(5, 1, 'Эффект \"лисьего глаза\"', 'Кошачий разрез глаз с акцентом на внешние уголки.', 150, '3200.00', NULL, 4, 0, 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(6, 1, 'Корейская техника', 'Максимально легкое и натуральное наращивание.', 140, '2800.00', NULL, 4, 0, 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(7, 2, 'Ламинирование ресниц', 'Выпрямление, окрашивание и питание ресниц. Эффект до 6 недель.', 90, '2000.00', 'Ламинирование', 3, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(8, 2, 'Ботокс для ресниц', 'Глубокое восстановление и укрепление ресниц.', 90, '2200.00', 'Уход', 3, 0, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(9, 2, 'Комплекс \"Уход\"', 'Ламинирование + ботокс + окрашивание.', 120, '3500.00', 'Уход', NULL, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(10, 3, 'Коррекция нарощенных ресниц', 'Замена отросших ресниц, восстановление объема.', 90, '1800.00', 'Коррекция', NULL, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(11, 3, 'Снятие ресниц', 'Безопасное снятие нарощенных ресниц специальным средством.', 30, '500.00', 'Снятие', NULL, 0, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(12, 3, 'Коррекция + окрашивание', 'Комплексная процедура.', 120, '2300.00', 'Окрашивание', NULL, 0, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(13, 4, 'Окрашивание ресниц', 'Стойкое окрашивание в выбранный оттенок.', 30, '800.00', 'Окрашивание', NULL, 0, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(14, 4, 'Окрашивание бровей', 'Коррекция формы и окрашивание бровей.', 60, '1200.00', 'Окрашивание', NULL, 1, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(15, 4, 'Комплекс \"Брови и ресницы\"', 'Окрашивание ресниц и бровей + коррекция бровей.', 90, '1800.00', 'Наращивание', NULL, 0, 1, '2026-01-07 16:25:15', '2026-01-16 12:02:54'),
(16, NULL, 'Объем 4D', 'Четверной объем наращивания ресниц', 210, '3500.00', 'Наращивание', NULL, 0, 1, '2026-01-16 12:02:54', '2026-01-16 12:02:54'),
(17, NULL, 'Объем 5D', 'Пятерной объем наращивания ресниц', 240, '4000.00', 'Наращивание', NULL, 0, 1, '2026-01-16 12:02:54', '2026-01-16 12:02:54'),
(18, NULL, 'Ламинирование бровей', 'Ламинирование и оформление бровей', 60, '1500.00', 'Ламинирование', NULL, 0, 1, '2026-01-16 12:02:54', '2026-01-16 12:02:54'),
(19, NULL, 'Окрашивание бровей', 'Окрашивание бровей краской', 30, '600.00', 'Окрашивание', NULL, 0, 1, '2026-01-16 12:02:54', '2026-01-16 12:02:54'),
(20, NULL, 'Коррекция бровей', 'Коррекция и оформление бровей', 40, '700.00', 'Коррекция', NULL, 0, 1, '2026-01-16 12:02:54', '2026-01-16 12:02:54'),
(21, NULL, 'Комплекс: ресницы+брови', 'Ламинирование или окрашивание ресниц и бровей', 120, '2800.00', 'Комплекс', NULL, 0, 1, '2026-01-16 12:02:54', '2026-01-16 12:02:54');

-- --------------------------------------------------------

--
-- Структура таблицы `service_categories`
--

CREATE TABLE `service_categories` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `service_categories`
--

INSERT INTO `service_categories` (`id`, `name`, `description`, `icon`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Наращивание ресниц', 'Все виды наращивания ресниц', 'fas fa-eye', 1, 1, '2026-01-07 16:25:15'),
(2, 'Ламинирование', 'Уходовые процедуры для ресниц', 'fas fa-spa', 2, 1, '2026-01-07 16:25:15'),
(3, 'Коррекция и снятие', 'Коррекция и безопасное снятие ресниц', 'fas fa-sync-alt', 3, 1, '2026-01-07 16:25:15'),
(4, 'Окрашивание', 'Окрашивание ресниц и бровей', 'fas fa-paint-brush', 4, 1, '2026-01-07 16:25:15');

-- --------------------------------------------------------

--
-- Структура таблицы `time_slots`
--

CREATE TABLE `time_slots` (
  `id` int NOT NULL,
  `master_id` int DEFAULT NULL,
  `slot_time` time NOT NULL,
  `is_active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `time_slots`
--

INSERT INTO `time_slots` (`id`, `master_id`, `slot_time`, `is_active`) VALUES
(25, 2, '10:00:00', 1),
(26, 2, '11:30:00', 1),
(27, 2, '13:00:00', 1),
(28, 2, '14:30:00', 1),
(29, 2, '16:00:00', 1),
(30, 2, '17:30:00', 1),
(31, 2, '19:00:00', 1),
(32, 3, '11:00:00', 1),
(33, 3, '12:30:00', 1),
(34, 3, '14:00:00', 1),
(35, 3, '15:30:00', 1),
(36, 3, '17:00:00', 1),
(37, 3, '18:30:00', 1),
(38, 4, '12:00:00', 1),
(39, 4, '13:30:00', 1),
(40, 4, '15:00:00', 1),
(41, 4, '16:30:00', 1),
(42, 4, '18:00:00', 1),
(43, 4, '19:30:00', 1),
(44, 5, '10:00:00', 1),
(45, 5, '11:30:00', 1),
(46, 5, '13:00:00', 1),
(47, 5, '14:30:00', 1),
(48, 5, '16:00:00', 1);

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `experience_years` int DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `rating` decimal(3,2) DEFAULT '0.00',
  `specialization` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instagram` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telegram` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `avatar_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `name`, `role`, `phone`, `avatar`, `description`, `experience_years`, `status`, `rating`, `specialization`, `instagram`, `telegram`, `is_active`, `last_login`, `created_at`, `updated_at`, `avatar_type`, `avatar_path`) VALUES
(1, 'admin@lashpro.ru', '123456', '\nЕлена \nУсольцева', 'admin', '+7 (999) 123-45-67', 'avatar/1.jpg', 'Главный администратор системы, отвечает за работу сайта и координацию мастеров.', 5, 'active', '5.00', 'Управление', 'lashpro_admin', 'lashpro_admin', 1, '2026-01-17 11:50:31', '2026-01-07 16:25:15', '2026-01-17 11:50:31', NULL, NULL),
(2, 'anna@lashpro.ru', '123456', '\nЕлена \nУсольцева', 'master', '+7 (999) 987-65-43', 'avatar/1.jpg', 'Сертифицированный мастер по наращиванию ресниц с 7-летним опытом. Специализация: классическое наращивание, 2D-3D объем, голливудский объем. Использую только гипоаллергенные материалы премиум-класса.', 7, 'active', '4.90', 'Наращивание ресниц', 'anna_lash_master', 'anna_lash', 1, '2026-01-17 11:26:59', '2026-01-07 16:25:15', '2026-01-17 11:26:59', NULL, NULL),
(3, 'maria@lashpro.ru', '123456', 'Мария Иванова', 'master', '+7 (999) 555-44-33', 'avatar/1.jpg', 'Специалист по ламинированию и ботоксу ресниц с 3-летним опытом. Также выполняю коррекцию и снятие ресниц. Индивидуальный подход к каждому клиенту.', 3, 'active', '4.80', 'Ламинирование и ботокс', 'maria_lash_art', 'maria_lash', 1, '2026-01-16 10:58:25', '2026-01-07 16:25:15', '2026-01-16 10:58:25', NULL, NULL),
(4, 'elena@lashpro.ru', '123456', 'Елена Козлова', 'master', '+7 (999) 777-88-99', 'avatar/1.jpg', 'Мастер с 4-летним опытом, специализируюсь на эффекте \"лисьего глаза\" и корейской технике наращивания. Регулярно повышаю квалификацию на международных мастер-классах.', 4, 'active', '4.70', 'Корейская техника', 'elena_lash_pro', 'elena_lash', 1, '2026-01-07 17:31:12', '2026-01-07 16:25:15', '2026-01-16 07:49:50', NULL, NULL),
(5, 'olga@lashpro.ru', '123456', 'Ольга Николаева', 'master', '+7 (999) 333-22-11', 'avatar/1.jpg', 'Мастер-универсал с 6-летним опытом. Выполняю все виды наращивания, коррекции, а также окрашивание и завивку ресниц. Работаю с самыми сложными случаями.', 6, 'active', '4.90', 'Все виды услуг', 'olga_lash_expert', 'olga_lash', 1, '2026-01-07 16:27:11', '2026-01-07 16:25:15', '2026-01-16 07:49:46', NULL, NULL),
(8, '1@mail.ru', '123456', 'kosty5002', 'client', NULL, NULL, NULL, 0, 'active', '0.00', NULL, NULL, NULL, 1, '2026-01-17 10:36:35', '2026-01-16 11:25:43', '2026-01-17 10:36:35', NULL, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `working_hours`
--

CREATE TABLE `working_hours` (
  `id` int NOT NULL,
  `master_id` int NOT NULL,
  `day_of_week` int NOT NULL COMMENT '0=Вс, 1=Пн, ..., 6=Сб',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_start` time DEFAULT NULL COMMENT 'Начало перерыва',
  `break_end` time DEFAULT NULL COMMENT 'Конец перерыва',
  `is_working` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Дамп данных таблицы `working_hours`
--

INSERT INTO `working_hours` (`id`, `master_id`, `day_of_week`, `start_time`, `end_time`, `break_start`, `break_end`, `is_working`, `created_at`, `updated_at`) VALUES
(1, 2, 1, '10:00:00', '20:00:00', NULL, NULL, 0, '2026-01-07 16:25:15', '2026-01-16 10:34:57'),
(2, 2, 2, '10:00:00', '20:00:00', NULL, NULL, 0, '2026-01-07 16:25:15', '2026-01-16 10:35:00'),
(3, 2, 3, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-07 16:25:15', '2026-01-16 10:35:03'),
(4, 2, 4, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-07 16:25:15', '2026-01-16 10:35:03'),
(5, 2, 5, '10:00:00', '20:00:00', NULL, NULL, 0, '2026-01-07 16:25:15', '2026-01-16 10:34:51'),
(6, 3, 2, '11:00:00', '19:00:00', '15:00:00', '16:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(7, 3, 3, '11:00:00', '19:00:00', '15:00:00', '16:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(8, 3, 4, '11:00:00', '19:00:00', '15:00:00', '16:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(9, 3, 5, '11:00:00', '19:00:00', '15:00:00', '16:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(10, 3, 6, '11:00:00', '19:00:00', '15:00:00', '16:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(11, 4, 1, '12:00:00', '20:00:00', '16:00:00', '17:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(12, 4, 3, '12:00:00', '20:00:00', '16:00:00', '17:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(13, 4, 5, '12:00:00', '20:00:00', '16:00:00', '17:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(14, 5, 2, '10:00:00', '18:00:00', '14:00:00', '15:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(15, 5, 4, '10:00:00', '18:00:00', '14:00:00', '15:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(16, 5, 6, '10:00:00', '18:00:00', '14:00:00', '15:00:00', 1, '2026-01-07 16:25:15', '2026-01-07 16:25:15'),
(17, 2, 0, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-09 06:26:15', '2026-01-16 10:35:03'),
(18, 8, 5, '10:00:00', '20:00:00', NULL, NULL, 0, '2026-01-16 12:23:20', '2026-01-16 12:23:20'),
(19, 8, 1, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-16 12:23:22', '2026-01-16 12:23:22'),
(20, 8, 2, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-16 12:23:22', '2026-01-16 12:23:22'),
(21, 8, 3, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-16 12:23:22', '2026-01-16 12:23:22'),
(22, 8, 4, '10:00:00', '20:00:00', '14:00:00', '15:00:00', 1, '2026-01-16 12:23:22', '2026-01-16 12:23:22');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_client` (`client_id`),
  ADD KEY `idx_master` (`master_id`),
  ADD KEY `idx_service` (`service_id`),
  ADD KEY `idx_date` (`appointment_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Индексы таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_code` (`booking_code`),
  ADD UNIQUE KEY `booking_code_2` (`booking_code`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `idx_master_date` (`master_id`,`booking_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_client_phone` (`client_phone`),
  ADD KEY `idx_booking_code` (`booking_code`);

--
-- Индексы таблицы `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_master_date` (`master_id`,`holiday_date`),
  ADD KEY `idx_date` (`holiday_date`);

--
-- Индексы таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created` (`created_at`);

--
-- Индексы таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_approved` (`is_approved`),
  ADD KEY `idx_featured` (`is_featured`),
  ADD KEY `idx_rating` (`rating`);

--
-- Индексы таблицы `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_master` (`master_id`),
  ADD KEY `idx_active` (`is_active`);

--
-- Индексы таблицы `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `time_slots`
--
ALTER TABLE `time_slots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_master_slot` (`master_id`,`slot_time`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_specialization` (`specialization`);

--
-- Индексы таблицы `working_hours`
--
ALTER TABLE `working_hours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_master_day` (`master_id`,`day_of_week`),
  ADD KEY `idx_master` (`master_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `services`
--
ALTER TABLE `services`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT для таблицы `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `time_slots`
--
ALTER TABLE `time_slots`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `working_hours`
--
ALTER TABLE `working_hours`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_4` FOREIGN KEY (`client_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_5` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_6` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `holidays`
--
ALTER TABLE `holidays`
  ADD CONSTRAINT `holidays_ibfk_1` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `services_ibfk_2` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `time_slots`
--
ALTER TABLE `time_slots`
  ADD CONSTRAINT `time_slots_ibfk_1` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `working_hours`
--
ALTER TABLE `working_hours`
  ADD CONSTRAINT `working_hours_ibfk_1` FOREIGN KEY (`master_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
