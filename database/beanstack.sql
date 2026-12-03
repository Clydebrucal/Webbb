-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 10:16 AM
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
-- Database: `beanstack`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `details`, `created_at`) VALUES
(258, 1, 'Audit Logs Deleted', 'Deleted 192 audit log records; scope: all records matching the active filters.', '2026-12-01 08:30:56'),
(259, 1, 'Inventory Transaction', 'Stock In · Product: Chocolate Syrup (ID: 4) · Quantity: 8', '2026-12-01 08:31:46'),
(260, 4, 'POS Checkout Completed', 'Order #11 paid in cash and confirmed with ingredient deductions.', '2026-12-01 08:43:02'),
(261, 4, 'Inventory Transaction', '{\"summary\":\"Stock In · Product: Coffee Beans (Arabica) (ID: 1) · Quantity: 1\",\"changes\":[{\"label\":\"Current stock\",\"before\":\"0.000000 kg\",\"after\":\"1.000000 kg\"}]}', '2026-12-01 08:44:12'),
(262, 1, 'Inventory Transaction', '{\"summary\":\"Stock In · Product: Coffee Beans (Arabica) (ID: 1) · Quantity: 8\",\"changes\":[{\"label\":\"Current stock\",\"before\":\"1.000000 kg\",\"after\":\"9.000000 kg\"}]}', '2026-12-01 08:45:45'),
(263, 1, 'Product Recipe Updated', '{\"summary\":\"Recipe updated for product ID 7 with 1 ingredients in category Coffee; marked ready for orders. Selling price set to ₱95.20.\",\"changes\":[{\"label\":\"Product name\",\"before\":\"Hot Americano\",\"after\":\"Hot Americano\"},{\"label\":\"Category\",\"before\":\"Coffee\",\"after\":\"Coffee\"},{\"label\":\"Status\",\"before\":\"Active\",\"after\":\"Active\"},{\"label\":\"Selling price\",\"before\":\"₱95.00\",\"after\":\"₱95.20\"},{\"label\":\"Recipe image\",\"before\":\"Set\",\"after\":\"Set\"},{\"label\":\"Recipe ingredients\",\"before\":\"Coffee Beans (Arabica) · 100.000000 g\",\"after\":\"Coffee Beans (Arabica) · 100.000000 g\"}]}', '2026-12-01 08:46:50'),
(264, 1, 'Inventory Transaction', '{\"summary\":\"Stock In · Product: Condensed Milk (ID: 9) · Quantity: 9\",\"changes\":[{\"label\":\"Current stock\",\"before\":\"0.000000 mL\",\"after\":\"9.000000 mL\"}]}', '2026-12-01 08:52:02'),
(265, 1, 'Inventory Transaction', '{\"summary\":\"Stock In · Product: Chocolate Syrup (ID: 4) · Quantity: 2\",\"changes\":[{\"label\":\"Current stock\",\"before\":\"8.000000 L\",\"after\":\"10.000000 L\"}]}', '2026-12-01 08:53:25'),
(266, 1, 'Ingredient Deleted', 'Archived ingredient: Paper Cups (Large) (ID: 6) permanently deleted; stock at deletion: 21 pc; linked transaction history retained with ingredient snapshots, stock batches and recipe links removed.', '2026-12-03 05:40:03'),
(267, 1, 'Ingredient Archived', 'Ingredient: Salt (ID: 50) archived; stock and historical records retained.', '2026-12-03 05:40:37'),
(268, 1, 'Ingredient Restored', 'Ingredient: Salt (ID: 50) restored from archive.', '2026-12-03 05:43:08'),
(269, 1, 'Product Created', 'Product: Mamon (ID: 58). Initial stock: 2.000000 pc; minimum stock: 4.000000 pc; unit cost: 1.00.', '2026-12-03 05:43:50'),
(270, 1, 'Inventory Transaction', '{\"summary\":\"Stock In · Product: Mamon (ID: 58) · Quantity: 2.000000 pc · Remarks: Initial stock recorded during ingredient creation.\",\"changes\":[{\"label\":\"Current stock\",\"before\":\"0 pc\",\"after\":\"2.000000 pc\"}]}', '2026-12-03 05:43:50'),
(271, 1, 'Ingredient Archived', 'Ingredient: Mamon (ID: 58) archived; stock and historical records retained.', '2026-12-03 05:45:06'),
(272, 1, 'Ingredient Deleted', 'Archived ingredient: Mamon (ID: 58) permanently deleted; stock at deletion: 2 pc; linked transaction history retained with ingredient snapshots, stock batches and recipe links removed.', '2026-12-03 05:45:14'),
(273, 1, 'Ingredient Archived', 'Ingredient: Whipping Cream (ID: 14) archived; stock and historical records retained.', '2026-12-03 05:45:27'),
(274, 1, 'Ingredient Deleted', 'Archived ingredient: Whipping Cream (ID: 14) permanently deleted; stock at deletion: 3 L; linked transaction history retained with ingredient snapshots, stock batches and recipe links removed.', '2026-12-03 05:45:38'),
(275, NULL, 'Inventory Cost Normalized', 'Unit costs converted from confirmed purchase units to inventory units. Current stock was unchanged. Caramel Sauce (mL): PHP 180 to PHP 0.18; Non Dairy Creamer (mL): PHP 125 to PHP 0.125; White Sugar (g): PHP 125 to PHP 0.125', '2026-12-03 06:12:55'),
(276, 1, 'Product Updated', '{\"summary\":\"Product: Evaporated Milk (ID: 13).\",\"changes\":[{\"label\":\"Name\",\"before\":\"Evaporated Milk\",\"after\":\"Evaporated Milk\"},{\"label\":\"Category\",\"before\":\"Dairy\",\"after\":\"Dairy\"},{\"label\":\"Unit\",\"before\":\"mL\",\"after\":\"mL\"},{\"label\":\"Current stock\",\"before\":\"500.000000 mL\",\"after\":\"500.000000 mL\"},{\"label\":\"Minimum stock\",\"before\":\"1500.000000 mL\",\"after\":\"1500.000000 mL\"},{\"label\":\"Unit cost\",\"before\":\"₱0\",\"after\":\"₱1\"}]}', '2026-12-03 08:38:36');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(27, 'Beverage Supply'),
(34, 'Bread'),
(35, 'Canned Goods'),
(1, 'Coffee Beans'),
(2, 'Dairy'),
(30, 'Dry Goods'),
(29, 'Frozen Food'),
(8, 'Matcha Powder'),
(31, 'Meat'),
(36, 'Others'),
(5, 'Packaging'),
(32, 'Sauce'),
(33, 'Seasoning'),
(7, 'Sweetener'),
(3, 'Syrup'),
(28, 'Vegetables');

-- --------------------------------------------------------

--
-- Table structure for table `daily_inventory_checks`
--

CREATE TABLE `daily_inventory_checks` (
  `id` int(11) NOT NULL,
  `check_date` date NOT NULL,
  `check_stage` enum('opening','mid_shift','closing') NOT NULL,
  `status` enum('in_progress','completed') NOT NULL DEFAULT 'in_progress',
  `started_by` int(11) NOT NULL,
  `started_by_name` varchar(120) NOT NULL,
  `started_at` datetime NOT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `completed_by_name` varchar(120) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_inventory_checks`
--

INSERT INTO `daily_inventory_checks` (`id`, `check_date`, `check_stage`, `status`, `started_by`, `started_by_name`, `started_at`, `completed_by`, `completed_by_name`, `completed_at`) VALUES
(1, '2026-10-29', 'opening', 'completed', 1, 'BeanStack Administrator', '2026-10-29 19:21:24', 1, 'BeanStack Administrator', '2026-10-29 19:21:32');

-- --------------------------------------------------------

--
-- Table structure for table `ingredients`
--

CREATE TABLE `ingredients` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'pcs',
  `current_stock` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `minimum_stock` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `unit_cost` decimal(14,4) NOT NULL DEFAULT 0.0000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ingredients`
--

INSERT INTO `ingredients` (`id`, `name`, `category_id`, `unit`, `current_stock`, `minimum_stock`, `unit_cost`, `created_at`, `archived_at`) VALUES
(1, 'Coffee Beans (Arabica)', 1, 'kg', 9.000000, 15.000000, 200.0000, '2026-10-11 10:45:51', NULL),
(2, 'Fresh Milk', 2, 'liter', 2.100000, 10.000000, 100.0000, '2026-10-11 10:45:51', NULL),
(3, 'Vanilla Syrup', 3, 'L', 17.500000, 5.000000, 180.0000, '2026-10-11 10:45:51', NULL),
(4, 'Chocolate Syrup', 3, 'L', 10.000000, 10.000000, 190.0000, '2026-10-11 10:45:51', NULL),
(8, 'Caramel Sauce', 3, 'mL', 5000.000000, 3000.000000, 0.1800, '2026-10-11 10:45:51', NULL),
(9, 'Condensed Milk', 2, 'mL', 9.000000, 5000.000000, 95.0000, '2026-11-04 10:34:32', NULL),
(13, 'Evaporated Milk', 2, 'mL', 500.000000, 1500.000000, 1.0000, '2026-11-04 11:07:20', NULL),
(15, 'Non Dairy Creamer', 2, 'mL', 5000.000000, 5000.000000, 0.1250, '2026-11-04 11:09:16', NULL),
(16, 'White Sugar', 7, 'g', 425.000000, 2000.000000, 0.1250, '2026-11-04 11:10:40', NULL),
(17, 'Matcha Powder', 8, 'g', 475.000000, 250.000000, 5.4000, '2026-11-04 11:37:23', NULL),
(43, 'Strawberry Syrup', 3, 'mL', 750.000000, 200.000000, 1.0000, '2026-11-05 09:02:01', NULL),
(44, 'Ice', 36, 'g', 4250.000000, 2000.000000, 1.0000, '2026-11-05 09:03:18', NULL),
(45, 'Potatoes', 28, 'g', 2000.000000, 1000.000000, 1.0000, '2026-11-05 09:06:30', NULL),
(46, 'Chicken Tenders', 29, 'g', 1000.000000, 500.000000, 1.0000, '2026-11-05 09:07:59', NULL),
(47, 'Spaghetti Pasta', 30, 'g', 1000.000000, 500.000000, 1.0000, '2026-11-05 09:08:51', NULL),
(48, 'Ground Beef', 31, 'kg', 1.000000, 5.000000, 250.0000, '2026-11-05 09:11:35', NULL),
(49, 'Tomato Sauce', 32, 'g', 500.000000, 250.000000, 2.0000, '2026-11-05 09:13:10', NULL),
(50, 'Salt', 33, 'g', 500.000000, 250.000000, 2.0000, '2026-11-05 09:16:09', NULL),
(51, 'Black Pepper', 33, 'g', 502.000000, 250.000000, 2.0000, '2026-11-05 09:16:34', NULL),
(52, 'Sandwich Bread', 34, 'pc', 190.000000, 100.000000, 3.0000, '2026-11-05 09:37:03', NULL),
(53, 'Ham', 31, 'g', 350.000000, 250.000000, 3.0000, '2026-11-05 09:40:07', NULL),
(54, 'Cheddar Cheese', 2, 'g', 425.000000, 200.000000, 3.0000, '2026-11-05 09:40:35', NULL),
(55, 'Butter', 2, 'g', 460.000000, 250.000000, 5.0000, '2026-11-05 09:40:52', NULL),
(56, 'Tuna', 35, 'g', 500.000000, 250.000000, 3.0000, '2026-11-05 09:46:54', NULL),
(57, 'Mayonnaise', 32, 'g', 460.000000, 250.000000, 3.0000, '2026-11-05 09:48:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `id` int(11) NOT NULL,
  `ingredient_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `transaction_type` enum('Stock In','Stock Out','Waste','Adjustment') NOT NULL,
  `quantity` decimal(18,6) NOT NULL,
  `remarks` varchar(255) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ingredient_name_snapshot` varchar(120) DEFAULT NULL,
  `ingredient_unit_snapshot` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_transactions`
--

INSERT INTO `inventory_transactions` (`id`, `ingredient_id`, `user_id`, `order_id`, `transaction_type`, `quantity`, `remarks`, `created_at`, `ingredient_name_snapshot`, `ingredient_unit_snapshot`) VALUES
(1, 8, 1, NULL, 'Waste', 5.000000, 'sadfasdf', '2026-10-25 05:42:58', 'Caramel Sauce', 'mL'),
(2, 3, 1, NULL, 'Stock In', 20.000000, 'asd', '2026-10-25 05:44:14', 'Vanilla Syrup', 'L'),
(3, 8, 1, NULL, 'Stock In', 6.000000, 'hghghg', '2026-10-25 07:35:28', 'Caramel Sauce', 'mL'),
(4, 8, 1, NULL, 'Stock In', 10.000000, '', '2026-10-26 04:34:54', 'Caramel Sauce', 'mL'),
(5, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-26 04:36:47', 'Caramel Sauce', 'mL'),
(6, 8, 1, NULL, 'Adjustment', 21.000000, 'Stock Adjustment (decrease; previous stock: 21; actual count: 0).', '2026-10-26 05:53:02', 'Caramel Sauce', 'mL'),
(7, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-26 05:55:55', 'Caramel Sauce', 'mL'),
(8, 8, 4, NULL, 'Stock Out', 1.000000, '', '2026-10-26 07:32:29', 'Caramel Sauce', 'mL'),
(9, NULL, 4, NULL, 'Stock Out', 30.000000, '', '2026-10-26 07:37:04', 'Paper Cups (Large)', 'pcs'),
(10, 3, 4, NULL, 'Waste', 2.000000, '', '2026-10-26 07:37:13', 'Vanilla Syrup', 'L'),
(11, 8, 1, NULL, 'Stock In', 30.000000, '', '2026-10-26 07:42:18', 'Caramel Sauce', 'mL'),
(12, NULL, 1, NULL, 'Stock In', 1.000000, '', '2026-10-28 04:27:36', 'Paper Cups (Large)', 'pcs'),
(13, 8, 1, NULL, 'Stock Out', 5.000000, '', '2026-10-28 06:19:54', 'Caramel Sauce', 'mL'),
(14, 8, 1, NULL, 'Stock In', 5.000000, '', '2026-10-28 06:23:15', 'Caramel Sauce', 'mL'),
(15, 8, 1, NULL, 'Stock In', 3.000000, '', '2026-10-28 06:27:43', 'Caramel Sauce', 'mL'),
(16, 8, 1, NULL, 'Stock Out', 1.000000, '', '2026-10-28 06:27:59', 'Caramel Sauce', 'mL'),
(17, 8, 1, NULL, 'Stock In', 2.000000, '', '2026-10-28 06:51:04', 'Caramel Sauce', 'mL'),
(18, 8, 1, NULL, 'Stock Out', 3.000000, '', '2026-10-28 06:51:14', 'Caramel Sauce', 'mL'),
(19, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-28 06:51:50', 'Caramel Sauce', 'mL'),
(20, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-28 06:52:49', 'Caramel Sauce', 'mL'),
(21, 8, 1, NULL, 'Stock In', 2.000000, '', '2026-10-28 06:55:23', 'Caramel Sauce', 'mL'),
(22, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-28 07:02:23', 'Caramel Sauce', 'mL'),
(23, 8, 1, NULL, 'Stock Out', 1.000000, '', '2026-10-28 07:02:33', 'Caramel Sauce', 'mL'),
(24, 8, 1, NULL, 'Adjustment', 5.000000, 'Stock Adjustment (increase; previous stock: 35; actual count: 40).', '2026-10-28 07:53:45', 'Caramel Sauce', 'mL'),
(25, 8, 1, NULL, 'Adjustment', 1.000000, 'Stock Adjustment (increase; previous stock: 40; actual count: 41).', '2026-10-28 08:40:39', 'Caramel Sauce', 'mL'),
(26, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-29 05:15:43', 'Caramel Sauce', 'mL'),
(27, 8, 1, NULL, 'Stock Out', 1.000000, '', '2026-10-29 05:15:49', 'Caramel Sauce', 'mL'),
(28, 8, 1, NULL, 'Stock In', 4.000000, '', '2026-10-29 05:15:57', 'Caramel Sauce', 'mL'),
(29, 1, 4, NULL, 'Stock Out', 1.000000, '', '2026-10-29 05:43:09', 'Coffee Beans (Arabica)', 'kg'),
(30, 1, 4, NULL, 'Stock Out', 3.000000, '', '2026-10-29 05:44:08', 'Coffee Beans (Arabica)', 'kg'),
(31, 1, 4, NULL, 'Stock Out', 1.000000, '', '2026-10-29 05:51:36', 'Coffee Beans (Arabica)', 'kg'),
(32, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-29 06:23:46', 'Caramel Sauce', 'mL'),
(33, 8, 1, NULL, 'Stock Out', 1.000000, '', '2026-10-29 06:23:57', 'Caramel Sauce', 'mL'),
(34, 8, 1, NULL, 'Stock In', 1.000000, '', '2026-10-31 10:16:23', 'Caramel Sauce', 'mL'),
(35, 8, 1, NULL, 'Stock Out', 1.000000, '', '2026-10-31 10:18:46', 'Caramel Sauce', 'mL'),
(36, 1, 1, NULL, 'Stock In', 0.500000, '', '2026-10-31 10:42:22', 'Coffee Beans (Arabica)', 'kg'),
(37, 1, 1, NULL, 'Stock In', 0.500000, '', '2026-10-31 10:42:36', 'Coffee Beans (Arabica)', 'kg'),
(38, 1, 1, NULL, 'Stock Out', 0.500000, '', '2026-10-31 10:43:29', 'Coffee Beans (Arabica)', 'kg'),
(39, 8, 1, NULL, 'Adjustment', 0.000000, 'Unit Conversion v1; old=bottle; new=L; old_stock=45.000000; size=1.000000 L per bottle; factor=1.000000 L/bottle; new_stock=45.000000; by=1', '2026-10-31 11:10:19', 'Caramel Sauce', 'mL'),
(40, 4, 1, NULL, 'Adjustment', 0.000000, 'Unit Conversion v1; old=bottle; new=L; old_stock=4.000000; size=1.000000 L per bottle; factor=1.000000 L/bottle; new_stock=4.000000; by=1', '2026-10-31 11:10:45', 'Chocolate Syrup', 'L'),
(41, 3, 1, NULL, 'Adjustment', 0.000000, 'Unit Conversion v1; old=bottle; new=L; old_stock=20.000000; size=1.000000 L per bottle; factor=1.000000 L/bottle; new_stock=20.000000; by=1', '2026-10-31 11:11:55', 'Vanilla Syrup', 'L'),
(42, 1, 1, 1, 'Stock Out', 0.050000, 'Order #1 confirmed.', '2026-10-31 11:35:56', 'Coffee Beans (Arabica)', 'kg'),
(43, 3, 1, 1, 'Stock Out', 0.500000, 'Order #1 confirmed.', '2026-10-31 11:35:56', 'Vanilla Syrup', 'L'),
(44, 1, 1, 3, 'Stock Out', 0.100000, 'Order #3 confirmed.', '2026-10-31 12:48:28', 'Coffee Beans (Arabica)', 'kg'),
(45, 1, 4, 4, 'Stock Out', 0.100000, 'Order #4 confirmed.', '2026-11-02 06:34:54', 'Coffee Beans (Arabica)', 'kg'),
(46, 1, 4, 5, 'Stock Out', 0.100000, 'Order #5 confirmed.', '2026-11-02 06:50:09', 'Coffee Beans (Arabica)', 'kg'),
(47, 3, 4, 5, 'Stock Out', 1.000000, 'Order #5 confirmed.', '2026-11-02 06:50:09', 'Vanilla Syrup', 'L'),
(48, 4, 1, NULL, 'Stock Out', 3.000000, '', '2026-11-02 09:36:19', 'Chocolate Syrup', 'L'),
(49, 4, 1, NULL, 'Stock Out', 1.000000, '', '2026-11-02 09:36:38', 'Chocolate Syrup', 'L'),
(50, 1, 4, 6, 'Stock Out', 0.050000, 'Order #6 confirmed.', '2026-11-02 11:46:15', 'Coffee Beans (Arabica)', 'kg'),
(51, 3, 4, 6, 'Stock Out', 0.500000, 'Order #6 confirmed.', '2026-11-02 11:46:15', 'Vanilla Syrup', 'L'),
(57, 8, 1, NULL, 'Adjustment', 0.000000, 'Unit Conversion v1; old=L; new=mL; old_stock=45.000000; size=standard conversion; factor=1000.000000 mL/L; new_stock=45000.000000; by=1', '2026-11-04 11:00:58', 'Caramel Sauce', 'mL'),
(58, 13, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-04 11:07:20', 'Evaporated Milk', 'mL'),
(59, NULL, 1, NULL, 'Stock In', 3000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-04 11:08:11', 'Whipping Cream', 'mL'),
(60, 15, 1, NULL, 'Stock In', 5000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-04 11:09:16', 'Non Dairy Creamer', 'mL'),
(61, 16, 1, NULL, 'Stock In', 1000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-04 11:10:40', 'White Sugar', 'g'),
(62, 8, 1, NULL, 'Stock Out', 40000.000000, '', '2026-11-04 11:28:11', 'Caramel Sauce', 'mL'),
(63, 17, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-04 11:37:23', 'Matcha Powder', 'g'),
(89, 1, 4, 7, 'Stock Out', 0.100000, 'Order #7 confirmed.', '2026-11-05 06:28:52', 'Coffee Beans (Arabica)', 'kg'),
(90, 43, 1, NULL, 'Stock In', 750.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:02:01', 'Strawberry Syrup', 'mL'),
(91, 44, 1, NULL, 'Stock In', 5000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:03:18', 'Ice', 'g'),
(92, 45, 1, NULL, 'Stock In', 2000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:06:30', 'Potatoes', 'g'),
(93, 46, 1, NULL, 'Stock In', 1000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:07:59', 'Chicken Tenders', 'g'),
(94, 47, 1, NULL, 'Stock In', 1000.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:08:51', 'Spaghetti Pasta', 'g'),
(95, 48, 1, NULL, 'Stock In', 3.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:11:35', 'Ground Beef', 'kg'),
(96, 49, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:13:10', 'Tomato Sauce', 'g'),
(97, 50, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:16:09', 'Salt', 'g'),
(98, 51, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:16:34', 'Black Pepper', 'g'),
(99, 52, 1, NULL, 'Stock In', 200.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:37:03', 'Sandwich Bread', 'pc'),
(100, 53, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:40:07', 'Ham', 'g'),
(101, 54, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:40:35', 'Cheddar Cheese', 'g'),
(102, 55, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:40:52', 'Butter', 'g'),
(103, 56, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:46:54', 'Tuna', 'g'),
(104, 57, 1, NULL, 'Stock In', 500.000000, 'Initial stock recorded during ingredient creation.', '2026-11-05 09:48:59', 'Mayonnaise', 'g'),
(105, 2, 4, 8, 'Stock Out', 0.900000, 'Order #8 confirmed.', '2026-11-05 09:55:53', 'Fresh Milk', 'liter'),
(106, 16, 4, 8, 'Stock Out', 75.000000, 'Order #8 confirmed.', '2026-11-05 09:55:53', 'White Sugar', 'g'),
(107, 17, 4, 8, 'Stock Out', 25.000000, 'Order #8 confirmed.', '2026-11-05 09:55:53', 'Matcha Powder', 'g'),
(108, 44, 4, 8, 'Stock Out', 750.000000, 'Order #8 confirmed.', '2026-11-05 09:55:53', 'Ice', 'g'),
(109, 1, 4, 9, 'Stock Out', 0.050000, 'Order #9 confirmed.', '2026-11-07 06:03:06', 'Coffee Beans (Arabica)', 'kg'),
(110, 3, 4, 9, 'Stock Out', 0.500000, 'Order #9 confirmed.', '2026-11-07 06:03:06', 'Vanilla Syrup', 'L'),
(111, 52, 4, 9, 'Stock Out', 4.000000, 'Order #9 confirmed.', '2026-11-07 06:03:06', 'Sandwich Bread', 'pc'),
(112, 55, 4, 9, 'Stock Out', 10.000000, 'Order #9 confirmed.', '2026-11-07 06:03:06', 'Butter', 'g'),
(113, 57, 4, 9, 'Stock Out', 40.000000, 'Order #9 confirmed.', '2026-11-07 06:03:06', 'Mayonnaise', 'g'),
(114, 52, 4, 10, 'Stock Out', 4.000000, 'Order #10 confirmed.', '2026-11-07 06:06:16', 'Sandwich Bread', 'pc'),
(115, 53, 4, 10, 'Stock Out', 100.000000, 'Order #10 confirmed.', '2026-11-07 06:06:16', 'Ham', 'g'),
(116, 54, 4, 10, 'Stock Out', 50.000000, 'Order #10 confirmed.', '2026-11-07 06:06:16', 'Cheddar Cheese', 'g'),
(117, 55, 4, 10, 'Stock Out', 20.000000, 'Order #10 confirmed.', '2026-11-07 06:06:16', 'Butter', 'g'),
(118, 51, 1, NULL, 'Stock In', 1.000000, '', '2026-11-19 04:49:03', 'Black Pepper', 'g'),
(119, 51, 1, NULL, 'Stock In', 1.000000, '', '2026-11-19 04:50:09', 'Black Pepper', 'g'),
(120, 16, 1, NULL, 'Stock Out', 500.000000, '', '2026-11-29 07:18:00', 'White Sugar', 'g'),
(121, 48, 1, NULL, 'Stock Out', 2.000000, '', '2026-11-29 07:26:41', 'Ground Beef', 'kg'),
(122, 1, 1, NULL, 'Stock Out', 0.950000, '', '2026-11-29 09:41:46', 'Coffee Beans (Arabica)', 'kg'),
(123, 4, 1, NULL, 'Stock In', 8.000000, '', '2026-12-01 08:31:46', 'Chocolate Syrup', 'L'),
(124, 52, 4, 11, 'Stock Out', 2.000000, 'Order #11 confirmed.', '2026-12-01 08:43:02', 'Sandwich Bread', 'pc'),
(125, 53, 4, 11, 'Stock Out', 50.000000, 'Order #11 confirmed.', '2026-12-01 08:43:02', 'Ham', 'g'),
(126, 54, 4, 11, 'Stock Out', 25.000000, 'Order #11 confirmed.', '2026-12-01 08:43:02', 'Cheddar Cheese', 'g'),
(127, 55, 4, 11, 'Stock Out', 10.000000, 'Order #11 confirmed.', '2026-12-01 08:43:02', 'Butter', 'g'),
(128, 1, 4, NULL, 'Stock In', 1.000000, '', '2026-12-01 08:44:12', 'Coffee Beans (Arabica)', 'kg'),
(129, 1, 1, NULL, 'Stock In', 8.000000, '', '2026-12-01 08:45:45', 'Coffee Beans (Arabica)', 'kg'),
(130, 9, 1, NULL, 'Stock In', 9.000000, '', '2026-12-01 08:52:02', 'Condensed Milk', 'mL'),
(131, 4, 1, NULL, 'Stock In', 2.000000, '', '2026-12-01 08:53:25', 'Chocolate Syrup', 'L'),
(132, NULL, 1, NULL, 'Stock In', 2.000000, 'Initial stock recorded during ingredient creation.', '2026-12-03 05:43:50', 'Mamon', 'pc'),
(133, 1, 4, NULL, 'Stock In', 4.000000, 'Monthly restock', '2024-03-02 01:00:00', NULL, NULL),
(134, 1, 4, NULL, 'Stock Out', 4.000000, 'Monthly usage', '2024-03-28 08:00:00', NULL, NULL),
(135, 2, 4, NULL, 'Stock In', 30.000000, 'Monthly restock', '2024-03-02 01:00:00', NULL, NULL),
(136, 2, 4, NULL, 'Stock Out', 30.000000, 'Monthly usage', '2024-03-28 08:00:00', NULL, NULL),
(137, 16, 4, NULL, 'Stock In', 6000.000000, 'Monthly restock', '2024-03-02 01:00:00', NULL, NULL),
(138, 16, 4, NULL, 'Stock Out', 6000.000000, 'Monthly usage', '2024-03-28 08:00:00', NULL, NULL),
(139, 1, 4, NULL, 'Stock In', 4.500000, 'Monthly restock', '2024-04-02 01:00:00', NULL, NULL),
(140, 1, 4, NULL, 'Stock Out', 4.500000, 'Monthly usage', '2024-04-29 08:00:00', NULL, NULL),
(141, 2, 4, NULL, 'Stock In', 32.000000, 'Monthly restock', '2024-04-02 01:00:00', NULL, NULL),
(142, 2, 4, NULL, 'Stock Out', 32.000000, 'Monthly usage', '2024-04-29 08:00:00', NULL, NULL),
(143, 16, 4, NULL, 'Stock In', 7000.000000, 'Monthly restock', '2024-04-02 01:00:00', NULL, NULL),
(144, 16, 4, NULL, 'Stock Out', 7000.000000, 'Monthly usage', '2024-04-29 08:00:00', NULL, NULL),
(145, 1, 4, NULL, 'Stock In', 5.000000, 'Monthly restock', '2025-03-03 01:00:00', NULL, NULL),
(146, 1, 4, NULL, 'Stock Out', 5.000000, 'Monthly usage', '2025-03-28 08:00:00', NULL, NULL),
(147, 2, 4, NULL, 'Stock In', 35.000000, 'Monthly restock', '2025-03-03 01:00:00', NULL, NULL),
(148, 2, 4, NULL, 'Stock Out', 35.000000, 'Monthly usage', '2025-03-28 08:00:00', NULL, NULL),
(149, 16, 4, NULL, 'Stock In', 8000.000000, 'Monthly restock', '2025-03-03 01:00:00', NULL, NULL),
(150, 16, 4, NULL, 'Stock Out', 8000.000000, 'Monthly usage', '2025-03-28 08:00:00', NULL, NULL),
(151, 1, 4, NULL, 'Stock In', 5.500000, 'Monthly restock', '2025-04-02 01:00:00', NULL, NULL),
(152, 1, 4, NULL, 'Stock Out', 5.500000, 'Monthly usage', '2025-04-29 08:00:00', NULL, NULL),
(153, 2, 4, NULL, 'Stock In', 38.000000, 'Monthly restock', '2025-04-02 01:00:00', NULL, NULL),
(154, 2, 4, NULL, 'Stock Out', 38.000000, 'Monthly usage', '2025-04-29 08:00:00', NULL, NULL),
(155, 16, 4, NULL, 'Stock In', 9000.000000, 'Monthly restock', '2025-04-02 01:00:00', NULL, NULL),
(156, 16, 4, NULL, 'Stock Out', 9000.000000, 'Monthly usage', '2025-04-29 08:00:00', NULL, NULL),
(157, 1, 4, 12, 'Stock Out', 0.200000, 'Sale order #12', '2024-03-05 01:15:00', 'Coffee Beans (Arabica)', 'kg'),
(158, 1, 4, 13, 'Stock Out', 0.050000, 'Sale order #13', '2024-03-12 03:40:00', 'Coffee Beans (Arabica)', 'kg'),
(159, 2, 4, 13, 'Stock Out', 0.150000, 'Sale order #13', '2024-03-12 03:40:00', 'Fresh Milk', 'liter'),
(160, 3, 4, 13, 'Stock Out', 0.500000, 'Sale order #13', '2024-03-12 03:40:00', 'Vanilla Syrup', 'L'),
(161, 16, 4, 13, 'Stock Out', 5.000000, 'Sale order #13', '2024-03-12 03:40:00', 'White Sugar', 'g'),
(162, 43, 4, 13, 'Stock Out', 25.000000, 'Sale order #13', '2024-03-12 03:40:00', 'Strawberry Syrup', 'mL'),
(163, 44, 4, 13, 'Stock Out', 150.000000, 'Sale order #13', '2024-03-12 03:40:00', 'Ice', 'g'),
(164, 2, 4, 14, 'Stock Out', 0.360000, 'Sale order #14', '2024-03-24 07:20:00', 'Fresh Milk', 'liter'),
(165, 16, 4, 14, 'Stock Out', 30.000000, 'Sale order #14', '2024-03-24 07:20:00', 'White Sugar', 'g'),
(166, 17, 4, 14, 'Stock Out', 10.000000, 'Sale order #14', '2024-03-24 07:20:00', 'Matcha Powder', 'g'),
(167, 44, 4, 14, 'Stock Out', 300.000000, 'Sale order #14', '2024-03-24 07:20:00', 'Ice', 'g'),
(168, 1, 4, 15, 'Stock Out', 0.020000, 'Sale order #15', '2024-04-04 02:10:00', 'Coffee Beans (Arabica)', 'kg'),
(169, 2, 4, 15, 'Stock Out', 0.001000, 'Sale order #15', '2024-04-04 02:10:00', 'Fresh Milk', 'liter'),
(170, 1, 4, 16, 'Stock Out', 0.100000, 'Sale order #16', '2024-04-16 05:35:00', 'Coffee Beans (Arabica)', 'kg'),
(171, 52, 4, 16, 'Stock Out', 2.000000, 'Sale order #16', '2024-04-16 05:35:00', 'Sandwich Bread', 'pc'),
(172, 55, 4, 16, 'Stock Out', 5.000000, 'Sale order #16', '2024-04-16 05:35:00', 'Butter', 'g'),
(173, 57, 4, 16, 'Stock Out', 20.000000, 'Sale order #16', '2024-04-16 05:35:00', 'Mayonnaise', 'g'),
(174, 2, 4, 17, 'Stock Out', 1.150000, 'Sale order #17', '2024-04-25 08:05:00', 'Fresh Milk', 'liter'),
(175, 4, 4, 17, 'Stock Out', 1.000000, 'Sale order #17', '2024-04-25 08:05:00', 'Chocolate Syrup', 'L'),
(176, 16, 4, 17, 'Stock Out', 5.000000, 'Sale order #17', '2024-04-25 08:05:00', 'White Sugar', 'g'),
(177, 43, 4, 17, 'Stock Out', 25.000000, 'Sale order #17', '2024-04-25 08:05:00', 'Strawberry Syrup', 'mL'),
(178, 44, 4, 17, 'Stock Out', 150.000000, 'Sale order #17', '2024-04-25 08:05:00', 'Ice', 'g'),
(179, 1, 4, 18, 'Stock Out', 0.100000, 'Sale order #18', '2025-03-03 01:25:00', 'Coffee Beans (Arabica)', 'kg'),
(180, 3, 4, 18, 'Stock Out', 1.000000, 'Sale order #18', '2025-03-03 01:25:00', 'Vanilla Syrup', 'L'),
(181, 1, 4, 19, 'Stock Out', 0.100000, 'Sale order #19', '2025-03-14 04:15:00', 'Coffee Beans (Arabica)', 'kg'),
(182, 2, 4, 19, 'Stock Out', 0.180000, 'Sale order #19', '2025-03-14 04:15:00', 'Fresh Milk', 'liter'),
(183, 16, 4, 19, 'Stock Out', 15.000000, 'Sale order #19', '2025-03-14 04:15:00', 'White Sugar', 'g'),
(184, 17, 4, 19, 'Stock Out', 5.000000, 'Sale order #19', '2025-03-14 04:15:00', 'Matcha Powder', 'g'),
(185, 44, 4, 19, 'Stock Out', 150.000000, 'Sale order #19', '2025-03-14 04:15:00', 'Ice', 'g'),
(186, 2, 4, 20, 'Stock Out', 0.150000, 'Sale order #20', '2025-03-26 06:50:00', 'Fresh Milk', 'liter'),
(187, 16, 4, 20, 'Stock Out', 5.000000, 'Sale order #20', '2025-03-26 06:50:00', 'White Sugar', 'g'),
(188, 43, 4, 20, 'Stock Out', 25.000000, 'Sale order #20', '2025-03-26 06:50:00', 'Strawberry Syrup', 'mL'),
(189, 44, 4, 20, 'Stock Out', 150.000000, 'Sale order #20', '2025-03-26 06:50:00', 'Ice', 'g'),
(190, 52, 4, 20, 'Stock Out', 2.000000, 'Sale order #20', '2025-03-26 06:50:00', 'Sandwich Bread', 'pc'),
(191, 53, 4, 20, 'Stock Out', 50.000000, 'Sale order #20', '2025-03-26 06:50:00', 'Ham', 'g'),
(192, 54, 4, 20, 'Stock Out', 25.000000, 'Sale order #20', '2025-03-26 06:50:00', 'Cheddar Cheese', 'g'),
(193, 55, 4, 20, 'Stock Out', 10.000000, 'Sale order #20', '2025-03-26 06:50:00', 'Butter', 'g'),
(194, 1, 4, 21, 'Stock Out', 0.020000, 'Sale order #21', '2025-04-05 02:45:00', 'Coffee Beans (Arabica)', 'kg'),
(195, 2, 4, 21, 'Stock Out', 0.181000, 'Sale order #21', '2025-04-05 02:45:00', 'Fresh Milk', 'liter'),
(196, 16, 4, 21, 'Stock Out', 15.000000, 'Sale order #21', '2025-04-05 02:45:00', 'White Sugar', 'g'),
(197, 17, 4, 21, 'Stock Out', 5.000000, 'Sale order #21', '2025-04-05 02:45:00', 'Matcha Powder', 'g'),
(198, 44, 4, 21, 'Stock Out', 150.000000, 'Sale order #21', '2025-04-05 02:45:00', 'Ice', 'g'),
(199, 1, 4, 22, 'Stock Out', 0.050000, 'Sale order #22', '2025-04-17 05:10:00', 'Coffee Beans (Arabica)', 'kg'),
(200, 3, 4, 22, 'Stock Out', 0.500000, 'Sale order #22', '2025-04-17 05:10:00', 'Vanilla Syrup', 'L'),
(201, 52, 4, 22, 'Stock Out', 2.000000, 'Sale order #22', '2025-04-17 05:10:00', 'Sandwich Bread', 'pc'),
(202, 55, 4, 22, 'Stock Out', 5.000000, 'Sale order #22', '2025-04-17 05:10:00', 'Butter', 'g'),
(203, 57, 4, 22, 'Stock Out', 20.000000, 'Sale order #22', '2025-04-17 05:10:00', 'Mayonnaise', 'g'),
(204, 1, 4, 23, 'Stock Out', 0.100000, 'Sale order #23', '2025-04-28 09:30:00', 'Coffee Beans (Arabica)', 'kg'),
(205, 2, 4, 23, 'Stock Out', 0.650000, 'Sale order #23', '2025-04-28 09:30:00', 'Fresh Milk', 'liter'),
(206, 4, 4, 23, 'Stock Out', 0.500000, 'Sale order #23', '2025-04-28 09:30:00', 'Chocolate Syrup', 'L'),
(207, 16, 4, 23, 'Stock Out', 5.000000, 'Sale order #23', '2025-04-28 09:30:00', 'White Sugar', 'g'),
(208, 43, 4, 23, 'Stock Out', 25.000000, 'Sale order #23', '2025-04-28 09:30:00', 'Strawberry Syrup', 'mL'),
(209, 44, 4, 23, 'Stock Out', 150.000000, 'Sale order #23', '2025-04-28 09:30:00', 'Ice', 'g');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `recipient_user_id` int(11) NOT NULL,
  `event_key` varchar(190) NOT NULL,
  `category` varchar(32) NOT NULL,
  `severity` enum('info','success','warning','critical') NOT NULL DEFAULT 'info',
  `title` varchar(180) NOT NULL,
  `body` text NOT NULL,
  `target_page` varchar(32) NOT NULL DEFAULT 'dashboard',
  `target_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `recipient_user_id`, `event_key`, `category`, `severity`, `title`, `body`, `target_page`, `target_id`, `is_read`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'stock-state:1', 'inventory', 'warning', 'Low ingredient stock', 'Coffee Beans (Arabica) is at 9 kg (minimum 15 kg).', 'alerts', NULL, 1, 1, '2026-12-01 16:45:45', '2026-12-03 17:15:03'),
(2, 1, 'stock-state:2', 'inventory', 'warning', 'Low ingredient stock', 'Fresh Milk is at 2.10 liter (minimum 10 liter).', 'alerts', NULL, 1, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(3, 1, 'stock-state:4', 'inventory', 'warning', 'Low ingredient stock', 'Chocolate Syrup is at 10 L (minimum 10 L).', 'alerts', NULL, 1, 1, '2026-12-01 16:53:25', '2026-12-03 17:15:03'),
(4, 1, 'stock-state:9', 'inventory', 'warning', 'Low ingredient stock', 'Condensed Milk is at 9 mL (minimum 5000 mL).', 'alerts', NULL, 1, 1, '2026-12-01 16:52:02', '2026-12-03 17:15:03'),
(5, 1, 'stock-state:13', 'inventory', 'warning', 'Low ingredient stock', 'Evaporated Milk is at 500 mL (minimum 1500 mL).', 'alerts', NULL, 1, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(6, 1, 'stock-state:14', 'inventory', 'warning', 'Low ingredient stock', 'Whipping Cream is at 3000 mL (minimum 3000 mL).', 'alerts', NULL, 1, 0, '2026-11-19 11:36:10', '2026-12-03 13:45:27'),
(7, 1, 'stock-state:15', 'inventory', 'warning', 'Low ingredient stock', 'Non Dairy Creamer is at 5000 mL (minimum 5000 mL).', 'alerts', NULL, 1, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(8, 1, 'stock-state:16', 'inventory', 'warning', 'Low ingredient stock', 'White Sugar is at 425 g (minimum 2000 g).', 'alerts', NULL, 1, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(9, 1, 'stock-state:48', 'inventory', 'critical', 'Critical ingredient stock', 'Ground Beef has only 1 kg remaining.', 'alerts', NULL, 1, 1, '2026-11-29 15:26:41', '2026-12-03 17:15:03'),
(10, 4, 'stock-state:1', 'inventory', 'warning', 'Low ingredient stock', 'Coffee Beans (Arabica) is at 9 kg (minimum 15 kg).', 'alerts', NULL, 0, 1, '2026-12-01 16:45:45', '2026-12-03 17:15:03'),
(11, 4, 'stock-state:2', 'inventory', 'warning', 'Low ingredient stock', 'Fresh Milk is at 2.10 liter (minimum 10 liter).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(12, 4, 'stock-state:4', 'inventory', 'warning', 'Low ingredient stock', 'Chocolate Syrup is at 10 L (minimum 10 L).', 'alerts', NULL, 0, 1, '2026-12-01 16:53:25', '2026-12-03 17:15:03'),
(13, 4, 'stock-state:9', 'inventory', 'warning', 'Low ingredient stock', 'Condensed Milk is at 9 mL (minimum 5000 mL).', 'alerts', NULL, 0, 1, '2026-12-01 16:52:02', '2026-12-03 17:15:03'),
(14, 4, 'stock-state:13', 'inventory', 'warning', 'Low ingredient stock', 'Evaporated Milk is at 500 mL (minimum 1500 mL).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(15, 4, 'stock-state:14', 'inventory', 'warning', 'Low ingredient stock', 'Whipping Cream is at 3000 mL (minimum 3000 mL).', 'alerts', NULL, 0, 0, '2026-11-19 11:36:10', '2026-12-03 13:45:27'),
(16, 4, 'stock-state:15', 'inventory', 'warning', 'Low ingredient stock', 'Non Dairy Creamer is at 5000 mL (minimum 5000 mL).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(17, 4, 'stock-state:16', 'inventory', 'warning', 'Low ingredient stock', 'White Sugar is at 425 g (minimum 2000 g).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(18, 4, 'stock-state:48', 'inventory', 'critical', 'Critical ingredient stock', 'Ground Beef has only 1 kg remaining.', 'alerts', NULL, 0, 1, '2026-11-29 15:26:41', '2026-12-03 17:15:03'),
(19, 8, 'stock-state:1', 'inventory', 'warning', 'Low ingredient stock', 'Coffee Beans (Arabica) is at 9 kg (minimum 15 kg).', 'alerts', NULL, 0, 1, '2026-12-01 16:45:46', '2026-12-03 17:15:03'),
(20, 8, 'stock-state:2', 'inventory', 'warning', 'Low ingredient stock', 'Fresh Milk is at 2.10 liter (minimum 10 liter).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(21, 8, 'stock-state:4', 'inventory', 'warning', 'Low ingredient stock', 'Chocolate Syrup is at 10 L (minimum 10 L).', 'alerts', NULL, 0, 1, '2026-12-01 16:53:25', '2026-12-03 17:15:03'),
(22, 8, 'stock-state:9', 'inventory', 'warning', 'Low ingredient stock', 'Condensed Milk is at 9 mL (minimum 5000 mL).', 'alerts', NULL, 0, 1, '2026-12-01 16:52:02', '2026-12-03 17:15:03'),
(23, 8, 'stock-state:13', 'inventory', 'warning', 'Low ingredient stock', 'Evaporated Milk is at 500 mL (minimum 1500 mL).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(24, 8, 'stock-state:14', 'inventory', 'warning', 'Low ingredient stock', 'Whipping Cream is at 3000 mL (minimum 3000 mL).', 'alerts', NULL, 0, 0, '2026-11-19 11:36:10', '2026-12-03 13:45:27'),
(25, 8, 'stock-state:15', 'inventory', 'warning', 'Low ingredient stock', 'Non Dairy Creamer is at 5000 mL (minimum 5000 mL).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(26, 8, 'stock-state:16', 'inventory', 'warning', 'Low ingredient stock', 'White Sugar is at 425 g (minimum 2000 g).', 'alerts', NULL, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(27, 8, 'stock-state:48', 'inventory', 'critical', 'Critical ingredient stock', 'Ground Beef has only 1 kg remaining.', 'alerts', NULL, 0, 1, '2026-11-29 15:26:41', '2026-12-03 17:15:03'),
(28, 4, 'pending-order:2', 'orders', 'warning', 'Order needs confirmation', 'Order #2 is waiting for confirmation. Items: Hot Americano.', 'orders', 2, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(29, 8, 'pending-order:2', 'orders', 'warning', 'Order needs confirmation', 'Order #2 is waiting for confirmation. Items: Hot Americano.', 'orders', 2, 0, 1, '2026-11-19 11:36:10', '2026-12-03 17:15:03'),
(289, 1, 'pending-order:2', 'orders', 'warning', 'Order needs confirmation', 'Order #2 is waiting for confirmation. Items: Hot Americano.', 'orders', 2, 1, 1, '2026-11-19 11:52:34', '2026-12-03 17:15:03'),
(292, 1, 'top-recipes-30d:2026-11', 'sales', 'success', 'Top recipes in the last 30 days', 'Hot Cappuccino (4 orders); Hot Americano (3 orders); Iced Matcha Latte (1 order).', 'sales', NULL, 1, 0, '2026-11-19 11:52:34', '2026-12-01 13:51:06'),
(293, 4, 'top-recipes-30d:2026-11', 'sales', 'success', 'Top recipes in the last 30 days', 'Hot Cappuccino (4 orders); Hot Americano (3 orders); Iced Matcha Latte (1 order).', 'sales', NULL, 0, 0, '2026-11-19 11:52:34', '2026-12-01 13:51:06'),
(294, 8, 'top-recipes-30d:2026-11', 'sales', 'success', 'Top recipes in the last 30 days', 'Hot Cappuccino (4 orders); Hot Americano (3 orders); Iced Matcha Latte (1 order).', 'sales', NULL, 0, 0, '2026-11-19 11:52:34', '2026-12-01 13:51:06'),
(14779, 1, 'stock-state:5', 'inventory', 'warning', 'Low ingredient stock', 'Paper Cups (Small) is at 8 pcs (minimum 20 pcs).', 'alerts', NULL, 0, 0, '2026-12-01 14:15:46', '2026-12-01 14:47:58'),
(14789, 4, 'stock-state:5', 'inventory', 'warning', 'Low ingredient stock', 'Paper Cups (Small) is at 8 pcs (minimum 20 pcs).', 'alerts', NULL, 0, 0, '2026-12-01 14:15:46', '2026-12-01 14:47:58'),
(14799, 8, 'stock-state:5', 'inventory', 'warning', 'Low ingredient stock', 'Paper Cups (Small) is at 8 pcs (minimum 20 pcs).', 'alerts', NULL, 0, 0, '2026-12-01 14:15:46', '2026-12-01 14:47:58'),
(19786, 1, 'top-recipes-30d:2026-12', 'sales', 'success', 'Top recipes in the last 30 days', 'Iced Matcha Latte (1 order); Ham & Cheese Sandwich (1 order); Tuna Mayo Sandwich (1 order).', 'sales', NULL, 1, 1, '2026-12-03 13:07:00', '2026-12-03 17:15:03'),
(19787, 4, 'top-recipes-30d:2026-12', 'sales', 'success', 'Top recipes in the last 30 days', 'Iced Matcha Latte (1 order); Ham & Cheese Sandwich (1 order); Tuna Mayo Sandwich (1 order).', 'sales', NULL, 0, 1, '2026-12-03 13:07:00', '2026-12-03 17:15:03'),
(19788, 8, 'top-recipes-30d:2026-12', 'sales', 'success', 'Top recipes in the last 30 days', 'Iced Matcha Latte (1 order); Ham & Cheese Sandwich (1 order); Tuna Mayo Sandwich (1 order).', 'sales', NULL, 0, 1, '2026-12-03 13:07:00', '2026-12-03 17:15:03'),
(27328, 1, 'weekly-top-seller:2026-11-30', 'sales', 'success', 'Weekly top seller', 'Ham Sandwich is the top-selling recipe this week (1 order).', 'sales', NULL, 1, 1, '2026-12-01 16:43:18', '2026-12-03 17:15:03'),
(27329, 4, 'weekly-top-seller:2026-11-30', 'sales', 'success', 'Weekly top seller', 'Ham Sandwich is the top-selling recipe this week (1 order).', 'sales', NULL, 0, 1, '2026-12-01 16:43:18', '2026-12-03 17:15:03'),
(27330, 8, 'weekly-top-seller:2026-11-30', 'sales', 'success', 'Weekly top seller', 'Ham Sandwich is the top-selling recipe this week (1 order).', 'sales', NULL, 0, 1, '2026-12-01 16:43:18', '2026-12-03 17:15:03'),
(31408, 1, 'stock-state:58', 'inventory', 'warning', 'Low ingredient stock', 'Mamon is at 2 pc (minimum 4 pc).', 'alerts', NULL, 0, 0, '2026-12-03 13:43:50', '2026-12-03 13:45:06'),
(31418, 4, 'stock-state:58', 'inventory', 'warning', 'Low ingredient stock', 'Mamon is at 2 pc (minimum 4 pc).', 'alerts', NULL, 0, 0, '2026-12-03 13:43:50', '2026-12-03 13:45:06'),
(31428, 8, 'stock-state:58', 'inventory', 'warning', 'Low ingredient stock', 'Mamon is at 2 pc (minimum 4 pc).', 'alerts', NULL, 0, 0, '2026-12-03 13:43:50', '2026-12-03 13:45:06');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `idempotency_key` char(36) NOT NULL,
  `status` enum('draft','confirmed','cancelled') NOT NULL DEFAULT 'draft',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash') DEFAULT NULL,
  `amount_received` decimal(12,2) DEFAULT NULL,
  `change_amount` decimal(12,2) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `idempotency_key`, `status`, `subtotal`, `total`, `payment_method`, `amount_received`, `change_amount`, `created_by`, `created_at`, `confirmed_at`, `cancelled_at`) VALUES
(1, 'f94a198f-17e3-465b-a64d-f7bb652284be', 'confirmed', 95.00, 95.00, NULL, NULL, NULL, 1, '2026-10-31 19:35:42', '2026-10-31 19:35:56', NULL),
(2, '6a6d6661-6aee-444d-ab5c-38580fb5d2fe', 'draft', 0.00, 0.00, NULL, NULL, NULL, 1, '2026-10-31 20:15:01', NULL, NULL),
(3, 'bcacdcd8-70fc-4853-a528-c21314684494', 'confirmed', 95.00, 95.00, NULL, NULL, NULL, 1, '2026-10-31 20:46:06', '2026-10-31 20:48:28', NULL),
(4, '0b645aab-6069-4639-a448-1feb4037f218', 'confirmed', 95.00, 95.00, 'cash', 100.00, 5.00, 4, '2026-11-02 14:34:54', '2026-11-02 14:34:54', NULL),
(5, '531ce62a-2573-4908-a4f4-05660d6ab015', 'confirmed', 190.00, 190.00, 'cash', 200.00, 10.00, 4, '2026-11-02 14:50:09', '2026-11-02 14:50:09', NULL),
(6, 'c828591d-c2a4-49cb-a636-f4b8262dcba2', 'confirmed', 95.00, 95.00, 'cash', 100.00, 5.00, 4, '2026-11-02 19:46:15', '2026-11-02 19:46:15', NULL),
(7, 'a4f47412-9cd6-4410-aad3-f1971eb574d5', 'confirmed', 95.00, 95.00, 'cash', 100.00, 5.00, 4, '2026-11-05 14:28:52', '2026-11-05 14:28:52', NULL),
(8, '4b767977-3cb4-40e6-a9b0-3b75cddacb0d', 'confirmed', 550.00, 550.00, 'cash', 600.00, 50.00, 4, '2026-11-05 17:55:53', '2026-11-05 17:55:53', NULL),
(9, '9a121b9a-e91c-40db-a352-dd8a1689c31a', 'confirmed', 335.00, 335.00, 'cash', 600.00, 265.00, 4, '2026-11-07 14:03:06', '2026-11-07 14:03:06', NULL),
(10, '9cb204c4-7415-4167-b51c-4409e5ab88b8', 'confirmed', 220.00, 220.00, 'cash', 220.00, 0.00, 4, '2026-11-07 14:06:16', '2026-11-07 14:06:16', NULL),
(11, '8212f2fc-3f94-4880-aacd-f6e284841dc9', 'confirmed', 110.00, 110.00, 'cash', 120.00, 10.00, 4, '2026-12-01 16:43:02', '2026-12-01 16:43:02', NULL),
(12, 'a2000000-0000-4000-8000-000000000001', 'confirmed', 190.40, 190.40, 'cash', 190.40, 0.00, 4, '2024-03-05 09:15:00', '2024-03-05 09:15:00', NULL),
(13, 'a2000000-0000-4000-8000-000000000002', 'confirmed', 205.00, 205.00, 'cash', 205.00, 0.00, 4, '2024-03-12 11:40:00', '2024-03-12 11:40:00', NULL),
(14, 'a2000000-0000-4000-8000-000000000003', 'confirmed', 220.00, 220.00, 'cash', 220.00, 0.00, 4, '2024-03-24 15:20:00', '2024-03-24 15:20:00', NULL),
(15, 'a2000000-0000-4000-8000-000000000004', 'confirmed', 190.00, 190.00, 'cash', 190.00, 0.00, 4, '2024-04-04 10:10:00', '2024-04-04 10:10:00', NULL),
(16, 'a2000000-0000-4000-8000-000000000005', 'confirmed', 215.20, 215.20, 'cash', 215.20, 0.00, 4, '2024-04-16 13:35:00', '2024-04-16 13:35:00', NULL),
(17, 'a2000000-0000-4000-8000-000000000006', 'confirmed', 288.00, 288.00, 'cash', 288.00, 0.00, 4, '2024-04-25 16:05:00', '2024-04-25 16:05:00', NULL),
(18, 'a2000000-0000-4000-8000-000000000007', 'confirmed', 190.00, 190.00, 'cash', 190.00, 0.00, 4, '2025-03-03 09:25:00', '2025-03-03 09:25:00', NULL),
(19, 'a2000000-0000-4000-8000-000000000008', 'confirmed', 205.20, 205.20, 'cash', 205.20, 0.00, 4, '2025-03-14 12:15:00', '2025-03-14 12:15:00', NULL),
(20, 'a2000000-0000-4000-8000-000000000009', 'confirmed', 220.00, 220.00, 'cash', 220.00, 0.00, 4, '2025-03-26 14:50:00', '2025-03-26 14:50:00', NULL),
(21, 'a2000000-0000-4000-8000-000000000010', 'confirmed', 300.00, 300.00, 'cash', 300.00, 0.00, 4, '2025-04-05 10:45:00', '2025-04-05 10:45:00', NULL),
(22, 'a2000000-0000-4000-8000-000000000011', 'confirmed', 215.00, 215.00, 'cash', 215.00, 0.00, 4, '2025-04-17 13:10:00', '2025-04-17 13:10:00', NULL),
(23, 'a2000000-0000-4000-8000-000000000012', 'confirmed', 294.20, 294.20, 'cash', 294.20, 0.00, 4, '2025-04-28 17:30:00', '2025-04-28 17:30:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name_snapshot` varchar(120) NOT NULL,
  `quantity` decimal(18,6) NOT NULL,
  `unit_price` decimal(12,2) DEFAULT NULL,
  `line_total` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name_snapshot`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 5, 'Hot Cappuccino', 1.000000, 95.00, 95.00),
(2, 2, 7, 'Hot Americano', 1.000000, NULL, NULL),
(3, 3, 7, 'Hot Americano', 1.000000, 95.00, 95.00),
(4, 4, 7, 'Hot Americano', 1.000000, 95.00, 95.00),
(5, 5, 5, 'Hot Cappuccino', 2.000000, 95.00, 190.00),
(6, 6, 5, 'Hot Cappuccino', 1.000000, 95.00, 95.00),
(7, 7, 7, 'Hot Americano', 1.000000, 95.00, 95.00),
(8, 8, 12, 'Iced Matcha Latte', 5.000000, 110.00, 550.00),
(9, 9, 5, 'Hot Cappuccino', 1.000000, 95.00, 95.00),
(10, 9, 15, 'Tuna Mayo Sandwich', 2.000000, 120.00, 240.00),
(11, 10, 14, 'Ham & Cheese Sandwich', 2.000000, 110.00, 220.00),
(12, 11, 14, 'Ham Sandwich', 1.000000, 110.00, 110.00),
(13, 12, 7, 'Hot Americano', 2.000000, 95.20, 190.40),
(14, 13, 5, 'Hot Cappuccino', 1.000000, 95.00, 95.00),
(15, 13, 13, 'Strawberry Milk', 1.000000, 110.00, 110.00),
(16, 14, 12, 'Iced Matcha Latte', 2.000000, 110.00, 220.00),
(17, 15, 1, 'Hot Coffee', 2.000000, 95.00, 190.00),
(18, 16, 15, 'Tuna Mayo Sandwich', 1.000000, 120.00, 120.00),
(19, 16, 7, 'Hot Americano', 1.000000, 95.20, 95.20),
(20, 17, 9, 'Hot Chocolate', 2.000000, 89.00, 178.00),
(21, 17, 13, 'Strawberry Milk', 1.000000, 110.00, 110.00),
(22, 18, 5, 'Hot Cappuccino', 2.000000, 95.00, 190.00),
(23, 19, 12, 'Iced Matcha Latte', 1.000000, 110.00, 110.00),
(24, 19, 7, 'Hot Americano', 1.000000, 95.20, 95.20),
(25, 20, 14, 'Ham Sandwich', 1.000000, 110.00, 110.00),
(26, 20, 13, 'Strawberry Milk', 1.000000, 110.00, 110.00),
(27, 21, 1, 'Hot Coffee', 2.000000, 95.00, 190.00),
(28, 21, 12, 'Iced Matcha Latte', 1.000000, 110.00, 110.00),
(29, 22, 15, 'Tuna Mayo Sandwich', 1.000000, 120.00, 120.00),
(30, 22, 5, 'Hot Cappuccino', 1.000000, 95.00, 95.00),
(31, 23, 9, 'Hot Chocolate', 1.000000, 89.00, 89.00),
(32, 23, 7, 'Hot Americano', 1.000000, 95.20, 95.20),
(33, 23, 13, 'Strawberry Milk', 1.000000, 110.00, 110.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `unit_price` decimal(12,2) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `category` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `unit_price`, `image_path`, `category`, `is_active`, `created_at`, `deleted_at`) VALUES
(1, 'Hot Coffee', 95.00, 'assets/uploads/recipes/8127ecb5a0ed72efc40d0e246d471c6f.jpg', 'Coffee', 1, '2026-10-31 05:31:47', NULL),
(5, 'Hot Cappuccino', 95.00, 'assets/uploads/recipes/03436feb486ea000385f94876dd1dafa.jpg', 'Coffee', 1, '2026-10-31 05:31:47', NULL),
(7, 'Hot Americano', 95.20, 'assets/uploads/recipes/c2162b1fe0e583a01423181338e3b80c.jpg', 'Coffee', 1, '2026-10-31 05:31:47', NULL),
(9, 'Hot Chocolate', 89.00, 'assets/uploads/recipes/437bfaa2e3c0c61f8b2c1016587abc39.jpg', 'Non-Coffee', 1, '2026-10-31 05:31:47', NULL),
(12, 'Iced Matcha Latte', 110.00, 'assets/uploads/recipes/4ea05efd45c17eb69108ee50917bf7f1.jpg', 'Non-Coffee', 1, '2026-11-05 09:25:50', NULL),
(13, 'Strawberry Milk', 110.00, 'assets/uploads/recipes/4436ba8cd450afcc0c08fd8670453796.jpg', 'Non-Coffee', 1, '2026-11-05 09:32:43', NULL),
(14, 'Ham Sandwich', 110.00, 'assets/uploads/recipes/5346777ad813d5b79c61f2a0b8d32f88.jpg', 'Sandwiches', 1, '2026-11-05 09:43:26', NULL),
(15, 'Tuna Mayo Sandwich', 120.00, 'assets/uploads/recipes/8f10bccb270de6ae5765b8a465079ba7.jpg', 'Sandwiches', 1, '2026-11-05 09:50:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_recipes`
--

CREATE TABLE `product_recipes` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `quantity_per_serving` decimal(18,6) NOT NULL,
  `unit` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_recipes`
--

INSERT INTO `product_recipes` (`id`, `product_id`, `ingredient_id`, `quantity_per_serving`, `unit`) VALUES
(15, 5, 1, 50.000000, 'g'),
(16, 5, 3, 0.500000, 'L'),
(23, 9, 4, 0.500000, 'L'),
(24, 9, 2, 0.500000, 'L'),
(25, 1, 1, 10.000000, 'g'),
(26, 1, 2, 0.500000, 'mL'),
(27, 12, 17, 5.000000, 'g'),
(28, 12, 2, 180.000000, 'mL'),
(29, 12, 16, 15.000000, 'g'),
(30, 12, 44, 150.000000, 'g'),
(31, 13, 2, 150.000000, 'mL'),
(32, 13, 43, 25.000000, 'mL'),
(33, 13, 16, 5.000000, 'g'),
(34, 13, 44, 150.000000, 'g'),
(46, 15, 52, 2.000000, 'pc'),
(47, 15, 57, 20.000000, 'g'),
(48, 15, 55, 5.000000, 'g'),
(49, 14, 52, 2.000000, 'pc'),
(50, 14, 53, 50.000000, 'g'),
(51, 14, 54, 25.000000, 'g'),
(52, 14, 55, 10.000000, 'g'),
(53, 7, 1, 100.000000, 'g');

-- --------------------------------------------------------

--
-- Table structure for table `recipe_categories`
--

CREATE TABLE `recipe_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recipe_categories`
--

INSERT INTO `recipe_categories` (`id`, `name`) VALUES
(1, 'Coffee'),
(7, 'Food'),
(4, 'Frappe'),
(2, 'Non-Coffee'),
(8, 'Other'),
(6, 'Pastries'),
(31, 'Sandwiches'),
(5, 'Smoothies'),
(3, 'Tea');

-- --------------------------------------------------------

--
-- Table structure for table `stock_batches`
--

CREATE TABLE `stock_batches` (
  `id` int(11) NOT NULL,
  `ingredient_id` int(11) NOT NULL,
  `received_quantity` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `remaining_quantity` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `expiration_date` date DEFAULT NULL,
  `received_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `received_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_batches`
--

INSERT INTO `stock_batches` (`id`, `ingredient_id`, `received_quantity`, `remaining_quantity`, `expiration_date`, `received_at`, `received_by`) VALUES
(1, 1, 6.000000, 1.000000, '2026-11-27', '2026-10-26 05:53:20', 1),
(2, 8, 1.000000, 0.000000, '2026-10-31', '2026-10-26 05:55:55', 1),
(3, 8, 30.000000, 18.000000, NULL, '2026-10-26 07:42:18', 1),
(5, 8, 5.000000, 5.000000, NULL, '2026-10-28 06:23:15', 1),
(6, 8, 3.000000, 3.000000, NULL, '2026-10-28 06:27:43', 1),
(7, 8, 2.000000, 2.000000, NULL, '2026-10-28 06:51:04', 1),
(8, 8, 1.000000, 1.000000, NULL, '2026-10-28 06:51:50', 1),
(9, 8, 1.000000, 1.000000, NULL, '2026-10-28 06:52:49', 1),
(10, 8, 2.000000, 2.000000, NULL, '2026-10-28 06:55:23', 1),
(11, 8, 1.000000, 1.000000, NULL, '2026-10-28 07:02:23', 1),
(12, 8, 1.000000, 1.000000, NULL, '2026-10-29 05:15:43', 1),
(13, 8, 4.000000, 4.000000, NULL, '2026-10-29 05:15:57', 1),
(14, 8, 1.000000, 1.000000, NULL, '2026-10-29 06:23:46', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'BeanStack Administrator', 'admin', 'admin09@gmail.com', '$2y$10$GDTm4382lH53NMElCmQTGOTmRiPB/yVe7rKl8jI664NkhytKfoZGW', 'admin', '2026-10-11 10:45:51'),
(4, 'Clyde', 'Clyde', 'clydebrucal09@gmail.com', '$2y$10$BOG5SdtvkmRIqqgnvMqu3eQjiHS7g1A7.1eo35lam6sbzY9jG7o/u', 'staff', '2026-10-26 07:20:53'),
(8, 'Elixir', 'Elixir', 'elixir@gmail.com', '.GuGOR.duutkBy5admQ3X34h1N8HcZjubRTK6ULm', 'staff', '2026-10-25 23:47:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `daily_inventory_checks`
--
ALTER TABLE `daily_inventory_checks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_daily_check_stage` (`check_date`,`check_stage`),
  ADD KEY `daily_check_started_by` (`started_by`),
  ADD KEY `daily_check_completed_by` (`completed_by`);

--
-- Indexes for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_ingredients_archived_at` (`archived_at`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_inventory_order_ingredient` (`order_id`,`ingredient_id`),
  ADD KEY `product_id` (`ingredient_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_notification_recipient_event` (`recipient_user_id`,`event_key`),
  ADD KEY `idx_notification_inbox` (`recipient_user_id`,`is_active`,`is_read`,`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_orders_idempotency` (`idempotency_key`),
  ADD KEY `idx_orders_status_created` (`status`,`created_at`),
  ADD KEY `fk_orders_user` (`created_by`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_order_item_product` (`order_id`,`product_id`),
  ADD KEY `idx_order_item_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_name` (`name`),
  ADD KEY `idx_products_deleted_at` (`deleted_at`);

--
-- Indexes for table `product_recipes`
--
ALTER TABLE `product_recipes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_recipe_product_ingredient` (`product_id`,`ingredient_id`),
  ADD KEY `idx_recipe_ingredient` (`ingredient_id`);

--
-- Indexes for table `recipe_categories`
--
ALTER TABLE `recipe_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_recipe_categories_name` (`name`);

--
-- Indexes for table `stock_batches`
--
ALTER TABLE `stock_batches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_batch_expiration` (`expiration_date`),
  ADD KEY `idx_batch_product` (`ingredient_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=277;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `daily_inventory_checks`
--
ALTER TABLE `daily_inventory_checks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ingredients`
--
ALTER TABLE `ingredients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=210;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35470;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `product_recipes`
--
ALTER TABLE `product_recipes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `recipe_categories`
--
ALTER TABLE `recipe_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `stock_batches`
--
ALTER TABLE `stock_batches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ingredients`
--
ALTER TABLE `ingredients`
  ADD CONSTRAINT `ingredients_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `fk_inventory_transaction_ingredient_snapshot` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_inventory_transaction_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `inventory_transactions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notification_recipient` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `fk_order_item_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `product_recipes`
--
ALTER TABLE `product_recipes`
  ADD CONSTRAINT `fk_recipe_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`),
  ADD CONSTRAINT `fk_recipe_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
