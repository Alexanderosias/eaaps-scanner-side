-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 13, 2025 at 03:20 AM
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
-- Database: `eaaps_scanner_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` varchar(36) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `qr_snapshot_path` varchar(255) DEFAULT NULL,
  `synced` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`id`, `employee_id`, `date`, `time_in`, `time_out`, `qr_snapshot_path`, `synced`, `created_at`, `updated_at`) VALUES
('log_1760279420_SeLg9Kpy', 16, '2025-10-12', '2025-10-12 22:30:07', NULL, 'uploads/snapshots/qr-snapshot_1760279413_log_1760279413_Fy9lzrnM.png', 1, '2025-10-12 14:30:20', '2025-10-12 14:30:22');

-- --------------------------------------------------------

--
-- Table structure for table `local_employees`
--

CREATE TABLE `local_employees` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `job_position_name` varchar(100) NOT NULL DEFAULT '',
  `date_joined` date NOT NULL DEFAULT '1970-01-01',
  `synced_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `qr_first_name_sanitized` varchar(100) DEFAULT NULL,
  `qr_last_name_sanitized` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `local_employees`
--

INSERT INTO `local_employees` (`id`, `first_name`, `last_name`, `job_position_name`, `date_joined`, `synced_at`, `qr_first_name_sanitized`, `qr_last_name_sanitized`) VALUES
(15, 'Alexander', 'Osias', 'Cashier', '2025-09-28', '2025-10-13 01:13:49', 'Alexander', 'Osias'),
(16, 'Alexander', 'Osias', 'Instructor', '2025-10-01', '2025-10-13 01:13:49', 'Alexander', 'Osias');

-- --------------------------------------------------------

--
-- Table structure for table `pending_operations`
--

CREATE TABLE `pending_operations` (
  `id` int(11) NOT NULL,
  `operation_type` varchar(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `synced` tinyint(1) NOT NULL DEFAULT 0,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_date` (`employee_id`,`date`);

--
-- Indexes for table `local_employees`
--
ALTER TABLE `local_employees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id` (`id`),
  ADD KEY `idx_qr_match` (`qr_first_name_sanitized`,`qr_last_name_sanitized`,`job_position_name`,`date_joined`),
  ADD KEY `idx_name` (`first_name`,`last_name`);

--
-- Indexes for table `pending_operations`
--
ALTER TABLE `pending_operations`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pending_operations`
--
ALTER TABLE `pending_operations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
