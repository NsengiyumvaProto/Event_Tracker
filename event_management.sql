-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 23, 2026 at 04:03 PM
-- Server version: 10.4.25-MariaDB
-- PHP Version: 7.4.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `event_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `ticket_tier_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `ticket_type` varchar(50) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `event_id`, `ticket_tier_id`, `user_id`, `quantity`, `ticket_type`, `total_amount`, `status`, `booking_date`, `created_at`, `updated_at`) VALUES
(13, 7, NULL, 1, 1, NULL, '3000.00', 'pending', '2026-03-22 20:56:27', '2026-03-22 20:56:27', '2026-03-22 20:56:27'),
(14, 7, NULL, 4, 1, NULL, '3000.00', 'pending', '2026-03-23 13:50:09', '2026-03-23 13:50:09', '2026-03-23 13:50:09'),
(15, 7, NULL, 4, 2, NULL, '8000.00', 'pending', '2026-03-23 13:54:48', '2026-03-23 13:54:48', '2026-03-23 13:54:48'),
(16, 7, NULL, 4, 3, NULL, '13000.00', 'confirmed', '2026-03-23 14:15:46', '2026-03-23 14:15:46', '2026-03-23 14:16:25');

-- --------------------------------------------------------

--
-- Table structure for table `booking_items`
--

CREATE TABLE `booking_items` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `ticket_tier_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price_per_ticket` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `booking_items`
--

INSERT INTO `booking_items` (`id`, `booking_id`, `ticket_tier_id`, `quantity`, `price_per_ticket`, `subtotal`, `created_at`) VALUES
(3, 13, 5, 1, '3000.00', '3000.00', '2026-03-22 20:56:27'),
(4, 14, 5, 1, '3000.00', '3000.00', '2026-03-23 13:50:09'),
(5, 15, 6, 1, '5000.00', '5000.00', '2026-03-23 13:54:48'),
(6, 15, 5, 1, '3000.00', '3000.00', '2026-03-23 13:54:48'),
(7, 16, 6, 2, '5000.00', '10000.00', '2026-03-23 14:15:46'),
(8, 16, 5, 1, '3000.00', '3000.00', '2026-03-23 14:15:46');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `organizer_id` int(11) DEFAULT NULL,
  `status` enum('open','closed','cancelled') DEFAULT 'open',
  `featured` tinyint(1) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `attendance_rate` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `category_id` int(11) DEFAULT NULL,
  `venue_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `image_url`, `category`, `event_date`, `event_time`, `location`, `capacity`, `price`, `organizer_id`, `status`, `featured`, `views`, `attendance_rate`, `created_at`, `updated_at`, `category_id`, `venue_id`) VALUES
(7, 'RAYON SPORT VS MUKURA', 'https://www.rba.co.rw/post/Mukura-VS-yahagaritse-umuvuduko-wa-Rayon-Sports-Amafoto', 'uploads/events/69c0547a48365_1774212218.jpg', NULL, '2026-04-22', '18:00:00', 'HUYE STADIUM', NULL, '0.00', 1, 'open', 0, 0, NULL, '2026-03-22 20:43:38', '2026-03-23 08:25:52', 5, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `event_categories`
--

CREATE TABLE `event_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `event_categories`
--

INSERT INTO `event_categories` (`id`, `name`, `icon`, `description`, `created_at`) VALUES
(1, 'Conference', 'bi bi-people-fill', 'Professional conferences and seminars', '2026-03-20 09:09:31'),
(2, 'Workshop', 'bi bi-mortarboard-fill', 'Educational workshops and training', '2026-03-20 09:09:31'),
(3, 'Music', 'bi bi-music-note-beamed', 'Concerts and music events', '2026-03-20 09:09:31'),
(4, 'Art', 'bi bi-palette-fill', 'Art exhibitions and shows', '2026-03-20 09:09:31'),
(5, 'Sports', 'bi bi-trophy-fill', 'Sports events and competitions', '2026-03-20 09:09:31'),
(6, 'Business', 'bi bi-briefcase-fill', 'Business networking and meetings', '2026-03-20 09:09:31'),
(7, 'Social', 'bi bi-chat-dots-fill', 'Social gatherings and parties', '2026-03-20 09:09:31'),
(8, 'Food', 'bi bi-cup-straw', 'Food festivals and culinary events', '2026-03-20 09:09:31'),
(9, 'Tech', 'bi bi-laptop-fill', 'Technology and innovation events', '2026-03-20 09:09:31'),
(10, 'Other', 'bi bi-star-fill', 'Other types of events', '2026-03-20 09:09:31');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `type` enum('announcement','reminder','update','cancellation') DEFAULT 'announcement',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `notification_recipients`
--

CREATE TABLE `notification_recipients` (
  `id` int(11) NOT NULL,
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('sent','delivered','read','failed') DEFAULT 'sent',
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `transaction_id` varchar(255) DEFAULT NULL,
  `additional_details` text DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `amount`, `payment_method`, `status`, `transaction_id`, `additional_details`, `payment_date`, `created_at`, `updated_at`) VALUES
(13, 13, '3000.00', 'pending', 'pending', NULL, NULL, '2026-03-22 20:56:27', '2026-03-22 20:56:27', '2026-03-22 20:56:27'),
(14, 14, '3000.00', 'pending', 'pending', NULL, NULL, '2026-03-23 13:50:09', '2026-03-23 13:50:09', '2026-03-23 13:50:09'),
(15, 15, '8000.00', 'pending', 'pending', NULL, NULL, '2026-03-23 13:54:48', '2026-03-23 13:54:48', '2026-03-23 13:54:48'),
(16, 16, '13000.00', 'mobile_money', 'completed', 'TXN_69C14B390B3A1', '{\"mobile_number\":\"794152807\",\"mobile_provider\":\"MTN Mobile Money\",\"payment_date\":\"2026-03-23 15:16:25\"}', '2026-03-23 14:16:25', '2026-03-23 14:15:47', '2026-03-23 14:16:25');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_tiers`
--

CREATE TABLE `ticket_tiers` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `sold` int(11) DEFAULT 0,
  `min_per_order` int(11) DEFAULT 1,
  `max_per_order` int(11) DEFAULT 10,
  `benefits` text DEFAULT NULL,
  `status` enum('active','inactive','sold_out') DEFAULT 'active',
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `ticket_tiers`
--

INSERT INTO `ticket_tiers` (`id`, `event_id`, `name`, `description`, `price`, `quantity`, `sold`, `min_per_order`, `max_per_order`, `benefits`, `status`, `display_order`, `created_at`, `updated_at`) VALUES
(5, 7, 'REGULAR', 'OKA', '3000.00', 100, 5, 1, 10, 'CJECK', 'active', 0, '2026-03-22 20:43:38', '2026-03-23 14:16:25'),
(6, 7, 'VIP', 'OKA', '5000.00', 1000, 5, 1, 10, 'UES', 'active', 1, '2026-03-22 20:43:38', '2026-03-23 14:16:25');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','organizer','user') DEFAULT 'user',
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'NSENGIYUMVA PROTOJEN', 'admin@example.com', '$2y$10$LckLy7x0geoJz4EpXVEU6uG7DFN9qFuB4ESWHvpeKDPl5LgIWJWdq', 'admin', 'active', '2026-03-23 14:50:29', '2026-03-19 09:36:14', '2026-03-23 14:50:29'),
(2, 'John Organizer', 'organizer@example.com', '$2y$10$LckLy7x0geoJz4EpXVEU6uG7DFN9qFuB4ESWHvpeKDPl5LgIWJWdq', 'organizer', 'active', '2026-03-21 08:36:45', '2026-03-19 09:36:14', '2026-03-21 08:36:45'),
(3, 'Jane User', 'user@example.com', '$2y$10$LckLy7x0geoJz4EpXVEU6uG7DFN9qFuB4ESWHvpeKDPl5LgIWJWdq', 'user', 'active', '2026-03-23 08:12:26', '2026-03-19 09:36:14', '2026-03-23 08:12:26'),
(4, 'ISHIMWE JEAN DE DIEU', 'ishimwejean15@gmail.com', '$2y$10$/yhkOAHwu1dQMx/LmnuOfeJR3W8P9z74wCBb23p5yxAwGrRcSfS/i', '', 'active', '2026-03-23 13:39:28', '2026-03-23 13:38:35', '2026-03-23 13:39:28'),
(5, 'kimenyi arsen', 'kimenyi@gmail.com', '$2y$10$zDd3fWmHYkwMmWXIMyZk9.qkGRMMZlcSYvi4gW0Rh0ZOOG8hI2X6u', '', 'active', NULL, '2026-03-23 13:45:08', '2026-03-23 13:45:08'),
(6, 'kimenyi arsen', 'kimenyi1@gmail.com', '$2y$10$XnBOViP5qdcKCUz09RwVU.Ob/5Kj/X4hkIAhRWdlCUV6iGy4jfc8.', '', 'active', NULL, '2026-03-23 13:46:15', '2026-03-23 13:46:15');

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `capacity` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `image_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `ticket_tier_id` (`ticket_tier_id`);

--
-- Indexes for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `ticket_tier_id` (`ticket_tier_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `organizer_id` (`organizer_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `venue_id` (`venue_id`),
  ADD KEY `idx_featured` (`featured`),
  ADD KEY `idx_status_date` (`status`,`event_date`);

--
-- Indexes for table `event_categories`
--
ALTER TABLE `event_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `notification_recipients`
--
ALTER TABLE `notification_recipients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_recipient` (`notification_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `ticket_tiers`
--
ALTER TABLE `ticket_tiers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ticket_tier_event` (`event_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`event_id`),
  ADD KEY `event_id` (`event_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `booking_items`
--
ALTER TABLE `booking_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `event_categories`
--
ALTER TABLE `event_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notification_recipients`
--
ALTER TABLE `notification_recipients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `ticket_tiers`
--
ALTER TABLE `ticket_tiers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`ticket_tier_id`) REFERENCES `ticket_tiers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD CONSTRAINT `booking_items_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_items_ibfk_2` FOREIGN KEY (`ticket_tier_id`) REFERENCES `ticket_tiers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`),
  ADD CONSTRAINT `events_ibfk_3` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_recipients`
--
ALTER TABLE `notification_recipients`
  ADD CONSTRAINT `notification_recipients_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_recipients_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ticket_tiers`
--
ALTER TABLE `ticket_tiers`
  ADD CONSTRAINT `ticket_tiers_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
