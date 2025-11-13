-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 23, 2025 at 06:55 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `coffee_shop`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Hot Coffee', 'Traditional hot coffee drinks'),
(2, 'Iced Coffee', 'Refreshing cold coffee options'),
(3, 'Specialty Drinks', 'Unique coffee creations');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','preparing','ready','completed','cancelled') DEFAULT 'pending',
  `special_instructions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_date`, `total_amount`, `status`, `special_instructions`) VALUES
(11, 13, '2025-10-17 05:18:21', 9.50, 'completed', ''),
(13, 15, '2025-10-23 08:37:40', 3.50, 'pending', ''),
(14, 27, '2025-10-23 10:08:00', 180.00, 'pending', ''),
(15, 28, '2025-10-23 11:05:54', 180.00, 'completed', ''),
(16, 40, '2025-10-23 15:06:53', 100.00, 'pending', ''),
(17, 43, '2025-10-23 15:36:47', 20.00, 'pending', 'sdad'),
(18, 44, '2025-10-23 16:36:44', 20.00, 'pending', 'sdad');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(8,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(13, 11, 3, 2, 4.75, 9.50),
(15, 13, 1, 1, 3.50, 3.50),
(16, 14, 21, 2, 90.00, 180.00),
(17, 15, 21, 2, 90.00, 180.00),
(19, 17, 24, 1, 20.00, 20.00),
(20, 18, 24, 1, 20.00, 20.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','online') DEFAULT 'cash',
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `amount`, `payment_method`, `payment_status`, `payment_date`) VALUES
(11, 11, 9.50, 'cash', 'pending', '2025-10-17 05:18:21'),
(13, 13, 3.50, 'cash', 'pending', '2025-10-23 08:37:40'),
(14, 14, 180.00, 'cash', 'pending', '2025-10-23 10:08:00'),
(15, 15, 180.00, 'cash', 'pending', '2025-10-23 11:05:54'),
(16, 16, 100.00, 'cash', 'pending', '2025-10-23 15:06:53'),
(17, 17, 20.00, 'cash', 'pending', '2025-10-23 15:36:47'),
(18, 18, 20.00, 'cash', 'pending', '2025-10-23 16:36:44');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(8,2) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `category_id`, `image_url`, `is_available`) VALUES
(1, 'Espresso', 'Strong black coffee', 3.50, 1, NULL, 1),
(3, 'Latte', 'Espresso with steamed milk', 4.75, 1, NULL, 1),
(4, 'Iced Americano', 'Espresso with cold water over ice', 4.00, 2, NULL, 1),
(5, 'Cold Brew', 'Slow-steeped cold coffee', 4.25, 2, NULL, 1),
(6, 'Caramel Macchiato', 'Vanilla syrup with espresso and caramel', 5.25, 3, NULL, 1),
(7, 'Mocha', 'Chocolate with espresso and steamed milk', 5.00, 3, NULL, 1),
(21, 'Milk tea', 'sarap', 95.00, 3, NULL, 1),
(24, 'Cappuccino', 'Espresso with steamed milk foam', 20.00, 1, NULL, 1),
(41, 'Milk tea', 'Pwede na', 100.00, 3, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('customer','staff','admin') DEFAULT 'customer',
  `password` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `role`, `password`, `is_active`, `created_at`, `last_login`, `created_by`) VALUES
(1, 'Admin', 'admin@coffeeshop.com', NULL, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2025-10-09 16:40:12', NULL, 1),
(2, 'Staff Member', 'staff@coffeeshop.com', NULL, 'staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, '2025-10-09 16:40:12', NULL, 1),
(13, 'dasodoa', NULL, NULL, 'customer', NULL, 1, '2025-10-17 05:18:21', NULL, NULL),
(14, 'bigd', NULL, NULL, 'customer', NULL, 1, '2025-10-22 06:45:22', NULL, NULL),
(15, 'dasd', NULL, NULL, 'customer', NULL, 1, '2025-10-23 08:37:40', NULL, NULL),
(27, '23', NULL, NULL, 'customer', NULL, 1, '2025-10-23 10:08:00', NULL, NULL),
(28, '23', NULL, NULL, 'customer', NULL, 1, '2025-10-23 11:05:54', NULL, NULL),
(38, 'orayt', 'orayt@gmail.com', NULL, 'staff', '$2y$10$rHxDPezjLlwaWc/Ryuz/1Of6FYZiFsFpiXOFHc9GKUqW2aAU1oYWi', 1, '2025-10-23 14:53:52', NULL, 1000),
(40, 'monmon', NULL, NULL, 'customer', NULL, 1, '2025-10-23 15:06:53', NULL, NULL),
(41, '2313', 'monskie@gmail.com', NULL, 'staff', '$2y$10$GTmEekjQAnY590StbcdzzejR55ZYzQvLyzUtYzSqsca1NTBpbRG.C', 1, '2025-10-23 15:28:57', NULL, 1000),
(42, 'Iphone', 'ok@gmail.com', NULL, 'staff', '$2y$10$lAzLoilnYWfwA4/u6/AXSubt1NbGx.ynRFDk98ZLyxwBhf80CUXqm', 1, '2025-10-23 15:29:26', NULL, 1000),
(43, 'monmo12', NULL, NULL, 'customer', NULL, 1, '2025-10-23 15:36:47', NULL, NULL),
(44, 'monmo12', NULL, NULL, 'customer', NULL, 1, '2025-10-23 16:36:44', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_inventory_product` (`product_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_order` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
