-- Poultry Farming and Inventory Management System Database
-- Author: Amazon Q Developer
-- Date: 2024

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Database: poultry_farming_db
CREATE DATABASE IF NOT EXISTS `poultry_farming_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `poultry_farming_db`;

-- Table structure for table `users`
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `flocks`
CREATE TABLE `flocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `flock_name` varchar(100) NOT NULL,
  `breed` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `current_size` int(11) NOT NULL DEFAULT 0,

  `notes` text,
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `production_logs`
CREATE TABLE `production_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `flock_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `eggs_collected` int(11) NOT NULL DEFAULT 0,
  `mortality_count` int(11) NOT NULL DEFAULT 0,
  `notes` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `flock_id` (`flock_id`),
  KEY `log_date` (`log_date`),
  CONSTRAINT `production_logs_ibfk_1` FOREIGN KEY (`flock_id`) REFERENCES `flocks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `inventory`
CREATE TABLE `inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_name` varchar(100) NOT NULL,
  `unit_of_measure` varchar(20) NOT NULL,
  `current_stock_quantity` decimal(10,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit_cost` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `consumption_logs`
CREATE TABLE `consumption_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `flock_id` int(11) NOT NULL,
  `inventory_id` int(11) NOT NULL,
  `quantity_consumed` decimal(10,2) NOT NULL,
  `consumption_date` date NOT NULL,
  `notes` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `flock_id` (`flock_id`),
  KEY `inventory_id` (`inventory_id`),
  CONSTRAINT `consumption_logs_ibfk_1` FOREIGN KEY (`flock_id`) REFERENCES `flocks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `consumption_logs_ibfk_2` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `sales`
CREATE TABLE `sales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_type` enum('Eggs','Meat') NOT NULL,
  `flock_id` int(11) DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) GENERATED ALWAYS AS (`quantity` * `unit_price`) STORED,
  `sale_date` date NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `flock_id` (`flock_id`),
  KEY `sale_date` (`sale_date`),
  CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`flock_id`) REFERENCES `flocks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `expenses`
CREATE TABLE `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expense_type` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `description` text,
  `receipt_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `expense_date` (`expense_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data

-- Insert admin user (password: 12345678)
INSERT INTO `users` (`username`, `email`, `password`, `role`) VALUES
('admin', 'admin@poultry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('staff1', 'staff@poultry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff');

-- Insert sample flocks
INSERT INTO `flocks` (`flock_name`, `breed`, `start_date`, `current_size`, `notes`) VALUES
('Flock A', 'Rhode Island Red', '2024-01-15', 150, 'Main laying flock'),
('Flock B', 'Leghorn', '2024-02-01', 100, 'High egg production breed'),
('Flock C', 'Broiler', '2024-03-01', 200, 'Meat production flock');

-- Insert sample inventory items
INSERT INTO `inventory` (`item_name`, `unit_of_measure`, `current_stock_quantity`, `low_stock_threshold`, `unit_cost`) VALUES
('Layer Feed', 'kg', 500.00, 100.00, 2.50),
('Broiler Feed', 'kg', 300.00, 80.00, 2.80),
('Vitamins', 'bottles', 25.00, 5.00, 15.00),
('Vaccines', 'doses', 50.00, 10.00, 8.00),
('Bedding Material', 'bales', 20.00, 5.00, 12.00);

-- Insert sample production logs
INSERT INTO `production_logs` (`flock_id`, `log_date`, `eggs_collected`, `mortality_count`, `notes`) VALUES
(1, '2024-03-15', 120, 1, 'Good production day'),
(1, '2024-03-16', 115, 0, 'Normal production'),
(2, '2024-03-15', 85, 0, 'Excellent production'),
(2, '2024-03-16', 88, 1, 'One bird found sick'),
(3, '2024-03-15', 0, 2, 'Broiler flock - mortality check');

-- Insert sample consumption logs
INSERT INTO `consumption_logs` (`flock_id`, `inventory_id`, `quantity_consumed`, `consumption_date`, `notes`) VALUES
(1, 1, 25.00, '2024-03-15', 'Daily feed for layers'),
(2, 1, 18.00, '2024-03-15', 'Daily feed for layers'),
(3, 2, 35.00, '2024-03-15', 'Daily feed for broilers');

-- Insert sample sales
INSERT INTO `sales` (`product_type`, `flock_id`, `quantity`, `unit_price`, `sale_date`, `customer_name`, `notes`) VALUES
('Eggs', 1, 200.00, 0.25, '2024-03-15', 'Local Market', 'Fresh eggs'),
('Eggs', 2, 150.00, 0.25, '2024-03-15', 'Restaurant ABC', 'Weekly order'),
('Meat', 3, 50.00, 8.50, '2024-03-10', 'Butcher Shop', 'Processed broilers');

-- Insert sample expenses
INSERT INTO `expenses` (`expense_type`, `amount`, `expense_date`, `description`) VALUES
('Feed Purchase', 1250.00, '2024-03-10', 'Monthly feed supply'),
('Veterinary', 350.00, '2024-03-12', 'Health checkup and vaccines'),
('Utilities', 180.00, '2024-03-01', 'Electricity and water bills'),
('Equipment', 450.00, '2024-03-05', 'New feeders and waterers');

COMMIT;