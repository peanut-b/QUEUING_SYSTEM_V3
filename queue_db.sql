-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 22, 2026 at 08:43 AM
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
-- Database: `queue_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `prefix` varchar(5) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `prefix`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Solicitation', 'SOL', 2, 1, '2026-05-17 03:14:38'),
(2, 'Medical Assistance', 'MED', 3, 1, '2026-05-17 03:14:38'),
(4, 'Medicine', 'MDC', 4, 1, '2026-05-17 03:14:38'),
(5, 'Take Care I Care', 'TCI', 5, 1, '2026-05-17 03:14:38'),
(7, 'Others', 'OTH', 7, 1, '2026-05-17 03:14:38'),
(8, 'Burial', 'BUR', 1, 1, '2026-05-18 13:18:49'),
(9, 'Invitation (Protocol)', 'INV', 6, 1, '2026-05-21 06:18:35');

-- --------------------------------------------------------

--
-- Table structure for table `counters`
--

CREATE TABLE `counters` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `label` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `counters`
--

INSERT INTO `counters` (`id`, `name`, `label`) VALUES
(14, 'Counter 1', 'C1'),
(15, 'Counter 2', 'C2'),
(16, 'Counter 3', 'C3'),
(17, 'Counter 4', 'C4'),
(18, 'Counter 5', 'C5'),
(19, 'Counter 6', 'C6'),
(20, 'Counter 7', 'C7'),
(21, 'Counter 8', 'C8'),
(22, 'Counter 9', 'C9'),
(23, 'Counter 10', 'C10');

-- --------------------------------------------------------

--
-- Table structure for table `daily_counter`
--

CREATE TABLE `daily_counter` (
  `id` int(11) NOT NULL,
  `prefix` varchar(5) NOT NULL,
  `count_date` date NOT NULL,
  `last_number` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_counter`
--

INSERT INTO `daily_counter` (`id`, `prefix`, `count_date`, `last_number`) VALUES
(190, 'MED', '2026-05-22', 0),
(191, 'BUR', '2026-05-22', 1),
(194, 'INV', '2026-05-22', 0),
(196, 'SOL', '2026-05-22', 2),
(198, 'MDC', '2026-05-22', 0),
(199, 'TCI', '2026-05-22', 0),
(200, 'OTH', '2026-05-22', 0);

-- --------------------------------------------------------

--
-- Table structure for table `queue_archive`
--

CREATE TABLE `queue_archive` (
  `id` int(11) NOT NULL,
  `ticket_number` varchar(20) NOT NULL,
  `category_id` int(11) NOT NULL,
  `counter_id` int(11) DEFAULT NULL,
  `teller_id` int(11) DEFAULT NULL,
  `status` enum('waiting','calling','serving','held','completed','missed') DEFAULT 'waiting',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `called_at` timestamp NULL DEFAULT NULL,
  `served_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `archive_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_archive`
--

INSERT INTO `queue_archive` (`id`, `ticket_number`, `category_id`, `counter_id`, `teller_id`, `status`, `created_at`, `called_at`, `served_at`, `completed_at`, `archive_date`) VALUES
(1, 'SOL-000', 1, 2, 1, 'completed', '2026-05-18 03:05:47', '2026-05-18 03:12:34', '2026-05-18 03:16:46', '2026-05-18 03:16:46', '2026-05-18'),
(2, 'SOL-013', 1, 2, 1, 'completed', '2026-05-18 10:20:49', '2026-05-18 10:22:04', '2026-05-18 11:13:51', '2026-05-18 11:13:51', '2026-05-18'),
(3, 'MED-007', 2, 2, 1, 'completed', '2026-05-18 10:21:01', '2026-05-18 11:13:34', '2026-05-18 11:18:50', '2026-05-18 11:18:50', '2026-05-18'),
(4, 'TCI-000', 5, NULL, NULL, 'waiting', '2026-05-18 10:21:33', NULL, NULL, NULL, '2026-05-18'),
(5, 'SOL-014', 1, 2, 1, 'calling', '2026-05-18 11:08:02', '2026-05-18 11:13:45', NULL, NULL, '2026-05-18'),
(6, 'SOL-015', 1, 2, 1, 'calling', '2026-05-18 11:19:00', '2026-05-18 11:19:16', NULL, NULL, '2026-05-18'),
(7, 'BUR-000', 8, 2, NULL, 'completed', '2026-05-21 01:58:29', '2026-05-21 01:58:40', '2026-05-21 02:18:32', '2026-05-21 02:18:32', '2026-05-21'),
(8, 'BUR-001', 8, 2, NULL, 'calling', '2026-05-21 02:05:21', '2026-05-21 02:05:30', NULL, NULL, '2026-05-21'),
(9, 'SOL-000', 1, 2, NULL, 'calling', '2026-05-21 02:13:15', '2026-05-21 02:14:47', NULL, NULL, '2026-05-21'),
(10, 'MED-000', 2, 2, NULL, 'calling', '2026-05-21 02:17:59', '2026-05-21 02:18:14', NULL, NULL, '2026-05-21'),
(11, 'MED-001', 2, 2, 2, 'completed', '2026-05-21 02:19:06', '2026-05-21 02:19:12', '2026-05-21 02:20:24', '2026-05-21 02:20:24', '2026-05-21'),
(12, 'BUR-002', 8, 1, 3, 'completed', '2026-05-21 02:19:20', '2026-05-21 02:20:26', '2026-05-21 02:24:57', '2026-05-21 02:24:57', '2026-05-21'),
(13, 'MED-002', 2, 2, 2, 'completed', '2026-05-21 02:21:49', '2026-05-21 02:21:57', '2026-05-21 02:25:16', '2026-05-21 02:25:16', '2026-05-21'),
(14, 'BUR-003', 8, 1, 3, 'completed', '2026-05-21 02:21:52', '2026-05-21 02:22:02', '2026-05-21 02:25:14', '2026-05-21 02:25:14', '2026-05-21'),
(15, 'MED-003', 2, 1, 3, 'completed', '2026-05-21 02:24:53', '2026-05-21 02:25:01', '2026-05-21 02:42:43', '2026-05-21 02:42:43', '2026-05-21'),
(16, 'MED-004', 2, 2, 2, 'completed', '2026-05-21 02:25:22', '2026-05-21 02:25:26', '2026-05-21 02:42:57', '2026-05-21 02:42:57', '2026-05-21'),
(17, 'MED-005', 2, 2, 2, 'completed', '2026-05-21 02:33:10', '2026-05-21 02:43:06', '2026-05-21 02:43:09', '2026-05-21 02:43:09', '2026-05-21'),
(18, 'SOL-001', 1, NULL, NULL, 'waiting', '2026-05-21 03:12:27', NULL, NULL, NULL, '2026-05-21'),
(19, 'MED-006', 2, 2, 4, 'completed', '2026-05-21 03:12:34', '2026-05-21 03:12:44', '2026-05-21 03:13:07', '2026-05-21 03:13:07', '2026-05-21'),
(20, 'MED-007', 2, 2, 4, 'completed', '2026-05-21 05:41:54', '2026-05-21 05:42:00', '2026-05-21 06:23:05', '2026-05-21 06:23:05', '2026-05-21'),
(21, 'INV-000', 9, NULL, NULL, 'waiting', '2026-05-21 06:18:43', NULL, NULL, NULL, '2026-05-21'),
(22, 'MED-008', 2, 2, 4, 'completed', '2026-05-21 06:23:13', '2026-05-21 06:23:22', '2026-05-21 06:27:07', '2026-05-21 06:27:07', '2026-05-21'),
(23, 'MED-009', 2, 2, 4, 'completed', '2026-05-21 06:31:46', '2026-05-21 06:31:53', '2026-05-21 06:32:07', '2026-05-21 06:32:07', '2026-05-21'),
(24, 'SOL-002', 1, NULL, NULL, 'waiting', '2026-05-21 06:50:31', NULL, NULL, NULL, '2026-05-21'),
(25, 'MED-010', 2, 2, 4, 'completed', '2026-05-21 06:50:34', '2026-05-21 06:50:39', '2026-05-21 06:51:10', '2026-05-21 06:51:10', '2026-05-21'),
(38, 'MED-001', 2, 2, 4, 'completed', '2026-05-21 06:57:33', '2026-05-21 06:57:37', '2026-05-21 06:58:08', '2026-05-21 06:58:08', '2026-05-21'),
(39, 'SOL-001', 1, NULL, NULL, 'waiting', '2026-05-21 07:46:16', NULL, NULL, NULL, '2026-05-21'),
(40, 'MED-002', 2, 2, 4, 'completed', '2026-05-21 07:46:18', '2026-05-21 07:46:23', '2026-05-21 07:46:30', '2026-05-21 07:46:30', '2026-05-21'),
(41, 'MED-003', 2, 2, 4, 'completed', '2026-05-21 07:46:42', '2026-05-21 07:46:48', '2026-05-21 07:47:08', '2026-05-21 07:47:08', '2026-05-21'),
(42, 'MED-004', 2, 2, 4, 'completed', '2026-05-21 07:57:01', '2026-05-21 07:59:44', '2026-05-21 08:00:03', '2026-05-21 08:00:03', '2026-05-21'),
(43, 'SOL-002', 1, NULL, NULL, 'waiting', '2026-05-21 07:58:27', NULL, NULL, NULL, '2026-05-21'),
(44, 'BUR-001', 8, 1, 3, 'completed', '2026-05-21 07:58:37', '2026-05-21 07:59:21', '2026-05-21 07:59:34', '2026-05-21 07:59:34', '2026-05-21'),
(45, 'MED-005', 2, 2, 4, 'completed', '2026-05-21 07:58:51', '2026-05-21 07:59:28', '2026-05-21 07:59:41', '2026-05-21 07:59:41', '2026-05-21'),
(46, 'MED-006', 2, 2, 4, 'completed', '2026-05-21 08:00:07', '2026-05-21 08:00:14', '2026-05-21 08:05:03', '2026-05-21 08:05:03', '2026-05-21'),
(47, 'BUR-002', 8, 1, 3, 'completed', '2026-05-21 08:03:44', '2026-05-21 08:04:36', '2026-05-21 08:05:04', '2026-05-21 08:05:04', '2026-05-21'),
(48, 'MED-007', 2, 2, 4, 'calling', '2026-05-21 08:03:46', '2026-05-21 08:04:36', NULL, NULL, '2026-05-21'),
(49, 'MED-008', 2, 2, 4, 'calling', '2026-05-21 08:05:15', '2026-05-21 08:11:53', NULL, NULL, '2026-05-21'),
(50, 'MED-000', 2, NULL, 4, 'completed', '2026-05-22 01:16:09', '2026-05-22 01:16:17', '2026-05-22 01:16:24', '2026-05-22 01:16:24', '2026-05-22'),
(51, 'BUR-000', 8, 15, 3, 'completed', '2026-05-22 02:32:36', '2026-05-22 02:38:41', '2026-05-22 02:38:48', '2026-05-22 02:38:48', '2026-05-22'),
(52, 'MED-001', 2, 14, 4, 'completed', '2026-05-22 02:39:10', '2026-05-22 02:39:55', '2026-05-22 02:40:36', '2026-05-22 02:40:36', '2026-05-22'),
(53, 'BUR-001', 8, 15, 3, 'completed', '2026-05-22 02:39:13', '2026-05-22 02:39:31', '2026-05-22 02:40:22', '2026-05-22 02:40:22', '2026-05-22'),
(54, 'INV-000', 9, 14, 2, 'completed', '2026-05-22 03:01:32', '2026-05-22 03:06:48', '2026-05-22 03:11:23', '2026-05-22 03:11:23', '2026-05-22'),
(55, 'BUR-002', 8, 14, 2, 'calling', '2026-05-22 03:01:36', '2026-05-22 03:02:48', NULL, NULL, '2026-05-22'),
(56, 'SOL-000', 1, 14, 4, 'calling', '2026-05-22 03:01:39', '2026-05-22 03:02:21', NULL, NULL, '2026-05-22'),
(57, 'MED-002', 2, 14, 2, 'calling', '2026-05-22 03:01:42', '2026-05-22 03:02:58', NULL, NULL, '2026-05-22'),
(58, 'MDC-000', 4, 14, 2, 'calling', '2026-05-22 03:01:45', '2026-05-22 03:03:00', NULL, NULL, '2026-05-22'),
(59, 'TCI-000', 5, 14, 2, 'calling', '2026-05-22 03:01:48', '2026-05-22 03:06:31', NULL, NULL, '2026-05-22'),
(60, 'OTH-000', 7, 14, 2, 'calling', '2026-05-22 03:01:51', '2026-05-22 03:07:04', NULL, NULL, '2026-05-22'),
(65, 'SOL-006', 1, NULL, NULL, 'waiting', '2026-05-22 06:33:27', NULL, NULL, NULL, '2026-05-22');

-- --------------------------------------------------------

--
-- Table structure for table `queue_log`
--

CREATE TABLE `queue_log` (
  `id` int(11) NOT NULL,
  `ticket_number` varchar(20) NOT NULL,
  `category_id` int(11) NOT NULL,
  `counter_id` int(11) DEFAULT NULL,
  `teller_id` int(11) DEFAULT NULL,
  `status` enum('waiting','calling','serving','held','completed','missed') DEFAULT 'waiting',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `called_at` timestamp NULL DEFAULT NULL,
  `served_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queue_log`
--

INSERT INTO `queue_log` (`id`, `ticket_number`, `category_id`, `counter_id`, `teller_id`, `status`, `created_at`, `called_at`, `served_at`, `completed_at`) VALUES
(2, 'SOL-001', 1, 15, 8, 'completed', '2026-05-22 06:33:46', '2026-05-22 06:33:57', '2026-05-22 06:41:50', '2026-05-22 06:41:50'),
(3, 'BUR-001', 8, 14, 6, 'completed', '2026-05-22 06:34:14', '2026-05-22 06:34:17', '2026-05-22 06:40:12', '2026-05-22 06:40:12'),
(4, 'SOL-002', 1, 15, 8, 'completed', '2026-05-22 06:42:01', '2026-05-22 06:42:10', '2026-05-22 06:42:45', '2026-05-22 06:42:45');

-- --------------------------------------------------------

--
-- Table structure for table `saved_reports`
--

CREATE TABLE `saved_reports` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `report_date` date NOT NULL,
  `total_tickets` int(11) DEFAULT 0,
  `avg_wait_minutes` float DEFAULT 0,
  `avg_serve_minutes` float DEFAULT 0,
  `busiest_hour` int(11) DEFAULT 0,
  `details` longtext DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `saved_reports`
--

INSERT INTO `saved_reports` (`id`, `name`, `report_date`, `total_tickets`, `avg_wait_minutes`, `avg_serve_minutes`, `busiest_hour`, `details`, `created_at`) VALUES
(1, 'Report 2026-05-20', '2026-05-20', 17, 138.1, 15.5, 14, '[{\"ticket_number\":\"BUR-001\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:04:39\",\"called_at\":\"2026-05-20 14:04:59\",\"completed_at\":\"2026-05-20 14:05:13\",\"wait_seconds\":20,\"serve_seconds\":14},{\"ticket_number\":\"SOL-001\",\"category_name\":\"Solicitation\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:05:19\",\"called_at\":\"2026-05-20 14:05:26\",\"completed_at\":\"2026-05-20 14:06:31\",\"wait_seconds\":7,\"serve_seconds\":65},{\"ticket_number\":\"SOL-002\",\"category_name\":\"Solicitation\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:05:41\",\"called_at\":\"2026-05-20 14:05:45\",\"completed_at\":\"2026-05-20 14:05:54\",\"wait_seconds\":4,\"serve_seconds\":9},{\"ticket_number\":\"SOL-003\",\"category_name\":\"Solicitation\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:05:42\",\"called_at\":\"2026-05-20 14:05:48\",\"completed_at\":\"2026-05-20 14:17:14\",\"wait_seconds\":6,\"serve_seconds\":686},{\"ticket_number\":\"BUR-002\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:06:14\",\"called_at\":\"2026-05-20 14:16:09\",\"completed_at\":\"2026-05-20 14:17:05\",\"wait_seconds\":595,\"serve_seconds\":56},{\"ticket_number\":\"BUR-003\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:06:17\",\"called_at\":\"2026-05-21 10:20:18\",\"completed_at\":\"2026-05-21 10:20:34\",\"wait_seconds\":72841,\"serve_seconds\":16},{\"ticket_number\":\"BUR-004\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:06:44\",\"called_at\":\"2026-05-20 14:06:49\",\"completed_at\":\"2026-05-20 14:47:00\",\"wait_seconds\":5,\"serve_seconds\":2411},{\"ticket_number\":\"BUR-005\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:06:52\",\"called_at\":\"2026-05-20 14:46:59\",\"completed_at\":\"2026-05-20 14:47:03\",\"wait_seconds\":2407,\"serve_seconds\":4},{\"ticket_number\":\"BUR-006\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:16:40\",\"called_at\":\"2026-05-20 14:16:49\",\"completed_at\":\"2026-05-20 15:01:43\",\"wait_seconds\":9,\"serve_seconds\":2694},{\"ticket_number\":\"BUR-007\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:16:43\",\"called_at\":\"2026-05-20 14:16:52\",\"completed_at\":\"2026-05-20 14:47:22\",\"wait_seconds\":9,\"serve_seconds\":1830},{\"ticket_number\":\"BUR-008\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:16:45\",\"called_at\":\"2026-05-20 14:17:11\",\"completed_at\":\"2026-05-20 14:47:23\",\"wait_seconds\":26,\"serve_seconds\":1812},{\"ticket_number\":\"BUR-009\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:17:18\",\"called_at\":\"2026-05-20 14:17:28\",\"completed_at\":\"2026-05-20 15:01:46\",\"wait_seconds\":10,\"serve_seconds\":2658},{\"ticket_number\":\"BUR-010\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:17:20\",\"called_at\":\"2026-05-20 14:17:31\",\"completed_at\":\"2026-05-20 14:47:24\",\"wait_seconds\":11,\"serve_seconds\":1793},{\"ticket_number\":\"BUR-011\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:17:22\",\"called_at\":\"2026-05-20 14:46:46\",\"completed_at\":\"2026-05-20 14:47:25\",\"wait_seconds\":1764,\"serve_seconds\":39},{\"ticket_number\":\"BUR-012\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-20 14:17:24\",\"called_at\":\"2026-05-20 14:46:50\",\"completed_at\":\"2026-05-20 15:01:48\",\"wait_seconds\":1766,\"serve_seconds\":898},{\"ticket_number\":\"BUR-013\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":null,\"status\":\"completed\",\"created_at\":\"2026-05-20 16:57:58\",\"called_at\":\"2026-05-20 16:58:11\",\"completed_at\":\"2026-05-20 16:58:25\",\"wait_seconds\":13,\"serve_seconds\":14},{\"ticket_number\":\"SOL-004\",\"category_name\":\"Solicitation\",\"counter_name\":\"Counter 2\",\"teller_name\":null,\"status\":\"completed\",\"created_at\":\"2026-05-20 16:58:58\",\"called_at\":\"2026-05-21 10:01:37\",\"completed_at\":\"2026-05-21 10:15:18\",\"wait_seconds\":61359,\"serve_seconds\":821}]', '2026-05-20 13:37:06'),
(2, 'Report 2026-05-21', '2026-05-21', 31, 1.1, 5.7, 10, '[{\"ticket_number\":\"BUR-000\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":null,\"status\":\"completed\",\"created_at\":\"2026-05-21 09:58:29\",\"called_at\":\"2026-05-21 09:58:40\",\"completed_at\":\"2026-05-21 10:18:32\",\"wait_seconds\":11,\"serve_seconds\":1192},{\"ticket_number\":\"BUR-001\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":null,\"status\":\"calling\",\"created_at\":\"2026-05-21 10:05:21\",\"called_at\":\"2026-05-21 10:05:30\",\"completed_at\":null,\"wait_seconds\":9,\"serve_seconds\":null},{\"ticket_number\":\"SOL-000\",\"category_name\":\"Solicitation\",\"counter_name\":\"Counter 2\",\"teller_name\":null,\"status\":\"calling\",\"created_at\":\"2026-05-21 10:13:15\",\"called_at\":\"2026-05-21 10:14:47\",\"completed_at\":null,\"wait_seconds\":92,\"serve_seconds\":null},{\"ticket_number\":\"MED-000\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":null,\"status\":\"calling\",\"created_at\":\"2026-05-21 10:17:59\",\"called_at\":\"2026-05-21 10:18:14\",\"completed_at\":null,\"wait_seconds\":15,\"serve_seconds\":null},{\"ticket_number\":\"MED-001\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:19:06\",\"called_at\":\"2026-05-21 10:19:12\",\"completed_at\":\"2026-05-21 10:20:24\",\"wait_seconds\":6,\"serve_seconds\":72},{\"ticket_number\":\"BUR-002\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:19:20\",\"called_at\":\"2026-05-21 10:20:26\",\"completed_at\":\"2026-05-21 10:24:57\",\"wait_seconds\":66,\"serve_seconds\":271},{\"ticket_number\":\"MED-002\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:21:49\",\"called_at\":\"2026-05-21 10:21:57\",\"completed_at\":\"2026-05-21 10:25:16\",\"wait_seconds\":8,\"serve_seconds\":199},{\"ticket_number\":\"BUR-003\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:21:52\",\"called_at\":\"2026-05-21 10:22:02\",\"completed_at\":\"2026-05-21 10:25:14\",\"wait_seconds\":10,\"serve_seconds\":192},{\"ticket_number\":\"MED-003\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:24:53\",\"called_at\":\"2026-05-21 10:25:01\",\"completed_at\":\"2026-05-21 10:42:43\",\"wait_seconds\":8,\"serve_seconds\":1062},{\"ticket_number\":\"MED-004\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:25:22\",\"called_at\":\"2026-05-21 10:25:26\",\"completed_at\":\"2026-05-21 10:42:57\",\"wait_seconds\":4,\"serve_seconds\":1051},{\"ticket_number\":\"MED-005\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-21 10:33:10\",\"called_at\":\"2026-05-21 10:43:06\",\"completed_at\":\"2026-05-21 10:43:09\",\"wait_seconds\":596,\"serve_seconds\":3},{\"ticket_number\":\"SOL-001\",\"category_name\":\"Solicitation\",\"counter_name\":null,\"teller_name\":null,\"status\":\"waiting\",\"created_at\":\"2026-05-21 11:12:27\",\"called_at\":null,\"completed_at\":null,\"wait_seconds\":null,\"serve_seconds\":null},{\"ticket_number\":\"MED-006\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 11:12:34\",\"called_at\":\"2026-05-21 11:12:44\",\"completed_at\":\"2026-05-21 11:13:07\",\"wait_seconds\":10,\"serve_seconds\":23},{\"ticket_number\":\"MED-007\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 13:41:54\",\"called_at\":\"2026-05-21 13:42:00\",\"completed_at\":\"2026-05-21 14:23:05\",\"wait_seconds\":6,\"serve_seconds\":2465},{\"ticket_number\":\"INV-000\",\"category_name\":\"Invitation (Protocol)\",\"counter_name\":null,\"teller_name\":null,\"status\":\"waiting\",\"created_at\":\"2026-05-21 14:18:43\",\"called_at\":null,\"completed_at\":null,\"wait_seconds\":null,\"serve_seconds\":null},{\"ticket_number\":\"MED-008\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 14:23:13\",\"called_at\":\"2026-05-21 14:23:22\",\"completed_at\":\"2026-05-21 14:27:07\",\"wait_seconds\":9,\"serve_seconds\":225},{\"ticket_number\":\"MED-009\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 14:31:46\",\"called_at\":\"2026-05-21 14:31:53\",\"completed_at\":\"2026-05-21 14:32:07\",\"wait_seconds\":7,\"serve_seconds\":14},{\"ticket_number\":\"SOL-002\",\"category_name\":\"Solicitation\",\"counter_name\":null,\"teller_name\":null,\"status\":\"waiting\",\"created_at\":\"2026-05-21 14:50:31\",\"called_at\":null,\"completed_at\":null,\"wait_seconds\":null,\"serve_seconds\":null},{\"ticket_number\":\"MED-010\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 14:50:34\",\"called_at\":\"2026-05-21 14:50:39\",\"completed_at\":\"2026-05-21 14:51:10\",\"wait_seconds\":5,\"serve_seconds\":31},{\"ticket_number\":\"MED-001\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 14:57:33\",\"called_at\":\"2026-05-21 14:57:37\",\"completed_at\":\"2026-05-21 14:58:08\",\"wait_seconds\":4,\"serve_seconds\":31},{\"ticket_number\":\"SOL-001\",\"category_name\":\"Solicitation\",\"counter_name\":null,\"teller_name\":null,\"status\":\"waiting\",\"created_at\":\"2026-05-21 15:46:16\",\"called_at\":null,\"completed_at\":null,\"wait_seconds\":null,\"serve_seconds\":null},{\"ticket_number\":\"MED-002\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 15:46:18\",\"called_at\":\"2026-05-21 15:46:23\",\"completed_at\":\"2026-05-21 15:46:30\",\"wait_seconds\":5,\"serve_seconds\":7},{\"ticket_number\":\"MED-003\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 15:46:42\",\"called_at\":\"2026-05-21 15:46:48\",\"completed_at\":\"2026-05-21 15:47:08\",\"wait_seconds\":6,\"serve_seconds\":20},{\"ticket_number\":\"MED-004\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 15:57:01\",\"called_at\":\"2026-05-21 15:59:44\",\"completed_at\":\"2026-05-21 16:00:03\",\"wait_seconds\":163,\"serve_seconds\":19},{\"ticket_number\":\"SOL-002\",\"category_name\":\"Solicitation\",\"counter_name\":null,\"teller_name\":null,\"status\":\"waiting\",\"created_at\":\"2026-05-21 15:58:27\",\"called_at\":null,\"completed_at\":null,\"wait_seconds\":null,\"serve_seconds\":null},{\"ticket_number\":\"BUR-001\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-21 15:58:37\",\"called_at\":\"2026-05-21 15:59:21\",\"completed_at\":\"2026-05-21 15:59:34\",\"wait_seconds\":44,\"serve_seconds\":13},{\"ticket_number\":\"MED-005\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 15:58:51\",\"called_at\":\"2026-05-21 15:59:28\",\"completed_at\":\"2026-05-21 15:59:41\",\"wait_seconds\":37,\"serve_seconds\":13},{\"ticket_number\":\"MED-006\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-21 16:00:07\",\"called_at\":\"2026-05-21 16:00:14\",\"completed_at\":\"2026-05-21 16:05:03\",\"wait_seconds\":7,\"serve_seconds\":289},{\"ticket_number\":\"BUR-002\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-21 16:03:44\",\"called_at\":\"2026-05-21 16:04:36\",\"completed_at\":\"2026-05-21 16:05:04\",\"wait_seconds\":52,\"serve_seconds\":28},{\"ticket_number\":\"MED-007\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"calling\",\"created_at\":\"2026-05-21 16:03:46\",\"called_at\":\"2026-05-21 16:04:36\",\"completed_at\":null,\"wait_seconds\":50,\"serve_seconds\":null},{\"ticket_number\":\"MED-008\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 2\",\"teller_name\":\"admin\",\"status\":\"calling\",\"created_at\":\"2026-05-21 16:05:15\",\"called_at\":\"2026-05-21 16:11:53\",\"completed_at\":null,\"wait_seconds\":398,\"serve_seconds\":null}]', '2026-05-21 11:13:23'),
(6, 'Report 2026-05-22', '2026-05-22', 7, 21.9, 7.3, 11, '[{\"ticket_number\":\"INV-001\",\"category_name\":\"Invitation (Protocol)\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-22 11:12:37\",\"called_at\":\"2026-05-22 11:13:26\",\"completed_at\":\"2026-05-22 11:13:47\",\"wait_seconds\":49,\"serve_seconds\":21},{\"ticket_number\":\"BUR-001\",\"category_name\":\"Burial\",\"counter_name\":\"Counter 2\",\"teller_name\":\"teller2\",\"status\":\"completed\",\"created_at\":\"2026-05-22 11:12:39\",\"called_at\":\"2026-05-22 11:13:21\",\"completed_at\":\"2026-05-22 11:13:39\",\"wait_seconds\":42,\"serve_seconds\":18},{\"ticket_number\":\"SOL-001\",\"category_name\":\"Solicitation\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-22 11:12:42\",\"called_at\":\"2026-05-22 11:13:52\",\"completed_at\":\"2026-05-22 11:46:40\",\"wait_seconds\":70,\"serve_seconds\":1968},{\"ticket_number\":\"MED-001\",\"category_name\":\"Medical Assistance\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller1\",\"status\":\"completed\",\"created_at\":\"2026-05-22 11:12:44\",\"called_at\":\"2026-05-22 11:46:45\",\"completed_at\":\"2026-05-22 11:49:46\",\"wait_seconds\":2041,\"serve_seconds\":181},{\"ticket_number\":\"MDC-001\",\"category_name\":\"Medicine\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller1\",\"status\":\"calling\",\"created_at\":\"2026-05-22 11:12:46\",\"called_at\":\"2026-05-22 11:46:50\",\"completed_at\":null,\"wait_seconds\":2044,\"serve_seconds\":null},{\"ticket_number\":\"TCI-001\",\"category_name\":\"Take Care I Care\",\"counter_name\":\"Counter 1\",\"teller_name\":\"teller1\",\"status\":\"calling\",\"created_at\":\"2026-05-22 11:12:48\",\"called_at\":\"2026-05-22 11:53:41\",\"completed_at\":null,\"wait_seconds\":2453,\"serve_seconds\":null},{\"ticket_number\":\"OTH-001\",\"category_name\":\"Others\",\"counter_name\":\"Counter 1\",\"teller_name\":\"admin\",\"status\":\"completed\",\"created_at\":\"2026-05-22 11:12:50\",\"called_at\":\"2026-05-22 11:54:36\",\"completed_at\":\"2026-05-22 11:54:50\",\"wait_seconds\":2506,\"serve_seconds\":14}]', '2026-05-22 13:31:45');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL DEFAULT 1,
  `logo_path` varchar(255) DEFAULT NULL,
  `ticket_header` varchar(255) DEFAULT 'Queue Management System',
  `ticket_footer` varchar(255) DEFAULT 'Thank you for your patience!',
  `show_date` tinyint(1) DEFAULT 1,
  `show_time` tinyint(1) DEFAULT 1,
  `printer_ip` varchar(45) DEFAULT '192.168.1.25',
  `printer_port` int(11) DEFAULT 9100,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `system_name` varchar(255) DEFAULT 'Queue System'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `logo_path`, `ticket_header`, `ticket_footer`, `show_date`, `show_time`, `printer_ip`, `printer_port`, `updated_at`, `system_name`) VALUES
(1, 'uploads/logo_1779341414.png', 'Pasay City Mayor Office', 'Thank you for your patience!', 1, 1, '192.168.1.25', 9100, '2026-05-21 05:30:14', 'Pasay City Government');

-- --------------------------------------------------------

--
-- Table structure for table `teller_categories`
--

CREATE TABLE `teller_categories` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teller_categories`
--

INSERT INTO `teller_categories` (`id`, `user_id`, `category_id`) VALUES
(33, 7, 8),
(34, 8, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teller') NOT NULL,
  `assigned_counter` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `assigned_counter`, `is_active`, `created_at`) VALUES
(6, 'admin', '$2y$10$VuvPMb5./6F233XlzWVaEujG2YJQmVdDJgbd6XqiNB9v7qwcBRTTO', 'admin', NULL, 1, '2026-05-22 05:56:58'),
(7, 'teller1', '$2y$10$WxtLjG5CGODBYh5GKb9cg.Hc8vc/zyzXAxZZ5Z88eShCjKS5fCxiC', 'teller', 14, 1, '2026-05-22 05:58:09'),
(8, 'teller2', '$2y$10$4wJYHZk9BljUO09moHydleu52aH31CLIDSpdvVRq1je7fqYYuMbM2', 'teller', 15, 1, '2026-05-22 05:58:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `prefix` (`prefix`);

--
-- Indexes for table `counters`
--
ALTER TABLE `counters`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `daily_counter`
--
ALTER TABLE `daily_counter`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `prefix_date` (`prefix`,`count_date`);

--
-- Indexes for table `queue_archive`
--
ALTER TABLE `queue_archive`
  ADD PRIMARY KEY (`id`),
  ADD KEY `archive_date` (`archive_date`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `queue_log`
--
ALTER TABLE `queue_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `teller_id` (`teller_id`),
  ADD KEY `counter_id` (`counter_id`),
  ADD KEY `ticket_number` (`ticket_number`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `saved_reports`
--
ALTER TABLE `saved_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_report_date` (`report_date`);

--
-- Indexes for table `teller_categories`
--
ALTER TABLE `teller_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `assigned_counter` (`assigned_counter`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `counters`
--
ALTER TABLE `counters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `daily_counter`
--
ALTER TABLE `daily_counter`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=219;

--
-- AUTO_INCREMENT for table `queue_archive`
--
ALTER TABLE `queue_archive`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `queue_log`
--
ALTER TABLE `queue_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `saved_reports`
--
ALTER TABLE `saved_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `teller_categories`
--
ALTER TABLE `teller_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `queue_log`
--
ALTER TABLE `queue_log`
  ADD CONSTRAINT `queue_log_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `queue_log_ibfk_2` FOREIGN KEY (`counter_id`) REFERENCES `counters` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `queue_log_ibfk_3` FOREIGN KEY (`teller_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `teller_categories`
--
ALTER TABLE `teller_categories`
  ADD CONSTRAINT `teller_categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teller_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`assigned_counter`) REFERENCES `counters` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
