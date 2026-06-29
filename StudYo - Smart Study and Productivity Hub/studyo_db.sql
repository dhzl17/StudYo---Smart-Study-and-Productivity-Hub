-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2025 at 04:03 PM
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
-- Database: `studyo_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `daily_summary`
--

CREATE TABLE `daily_summary` (
  `summary_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `summary_date` date NOT NULL,
  `focus_minutes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `tasks_completed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `has_activity` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_summary`
--

INSERT INTO `daily_summary` (`summary_id`, `user_id`, `summary_date`, `focus_minutes`, `tasks_completed`, `has_activity`) VALUES
(1, 3, '2025-12-03', 50, 5, 1),
(6, 5, '2025-12-03', 0, 1, 1),
(9, 10, '2025-12-03', 0, 2, 1);

-- --------------------------------------------------------

--
-- Table structure for table `study_sessions`
--

CREATE TABLE `study_sessions` (
  `session_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `session_date` date NOT NULL,
  `work_minutes` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `category` varchar(50) DEFAULT 'General',
  `is_completed` tinyint(1) NOT NULL DEFAULT 1,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `study_sessions`
--

INSERT INTO `study_sessions` (`session_id`, `user_id`, `session_date`, `work_minutes`, `category`, `is_completed`, `started_at`) VALUES
(1, 3, '2025-12-03', 25, 'General', 1, '2025-12-02 19:52:52'),
(2, 3, '2025-12-03', 25, 'General', 1, '2025-12-03 12:29:38');

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `task_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `due_date` date DEFAULT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'Medium',
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`task_id`, `user_id`, `title`, `due_date`, `priority`, `is_done`, `created_at`, `updated_at`) VALUES
(2, 3, 'Test the database', '2025-12-05', 'Medium', 1, '2025-12-02 16:40:39', '2025-12-02 16:40:42'),
(3, 3, '2', NULL, 'Medium', 1, '2025-12-03 04:20:19', '2025-12-03 07:49:16'),
(4, 5, '1', NULL, 'Medium', 0, '2025-12-03 04:26:35', '2025-12-03 04:26:35'),
(5, 5, '2', NULL, 'Medium', 0, '2025-12-03 04:26:37', '2025-12-03 04:26:37'),
(6, 5, '3', NULL, 'Medium', 1, '2025-12-03 04:26:39', '2025-12-03 04:26:52'),
(7, 3, 'test 2', NULL, 'Medium', 1, '2025-12-03 06:21:41', '2025-12-03 09:32:01'),
(8, 3, 'test 3', NULL, 'Medium', 0, '2025-12-03 09:31:54', '2025-12-03 09:31:54'),
(9, 10, 'Test Functionality', NULL, 'Medium', 1, '2025-12-03 09:47:49', '2025-12-03 09:48:09'),
(10, 3, 'test 4', NULL, 'Medium', 0, '2025-12-03 10:59:53', '2025-12-03 10:59:53'),
(11, 3, 'test 5', '2025-12-04', 'Medium', 0, '2025-12-03 13:51:43', '2025-12-03 13:51:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `created_at`) VALUES
(1, 'testuser', 'test@example.com', 'some_hash', '2025-12-01 20:30:48'),
(2, 'SeniorDev', 'test-new-user@example.com', '$2y$10$ecqFikljToZZPXprd4Vg2uOK59kOsRIuN9Se9UNxpU5iCJRJS8fIm', '2025-12-02 06:49:31'),
(3, 'ViaLuver', 'eicer@gmail.com', '$2y$10$/PupeFVtiY7z/LNAX4RSgeiC0YioiYwa0Z0c0RWYT/xs0Ghu4MfIC', '2025-12-02 07:03:04'),
(4, 'via', 'via@gmail.com', '$2y$10$fxEkpCxeV7AQ6ariq23seuVR21M86guzK.IoGKlrKBvR6B.uLumJS', '2025-12-02 07:04:57'),
(5, 'Tommy', 'tom@gmail.com', '$2y$10$JQUgGqzegZgGT8wmO7rqMewHkKRzargvSIRJL4lymylI/mzgmqJ1i', '2025-12-03 04:24:57'),
(6, 'admin', 'admin@gmail.com', '$2y$10$8WEjCZzOkQaipNWc/G44TOk3nbCeYMJ0z3u09U.2OzodvHDGec6e.', '2025-12-03 08:40:46'),
(7, 'testuser2', 'testuser2@gmail.com', '$2y$10$VtSJmQdSwhw8qAnoMhxMoOiibhYcU4i6iPC4WCN90Kycsy/y01JJy', '2025-12-03 08:55:27'),
(8, 'Master', 'testing@gmail.com', '$2y$10$.HUpytdeej4raOJhYhKBheOifaXqezHsuEcT5T0ccOwCaVpe4ODki', '2025-12-03 09:27:20'),
(9, 'studyotester', 'studyotester@gmail.com', '$2y$10$JrJ2TZPQgcmETTIHHuXY1u4g/sG7bfVuvRYlqFIIEasjraj81fLaC', '2025-12-03 09:39:54'),
(10, 'Master', 'studyouser@gmail.com', '$2y$10$5ssAVGcMhi/tH3l7udUAo.nJHkE1NVm9ws02aN5rDLXLa17Ov7BZW', '2025-12-03 09:46:35'),
(11, 'Ma\'am Fhiel', '3103@gmail.com', '$2y$10$Ubl8dYlAvPtPCkJRfGOcS./v7OAlG4Pwq7VaZkjPwJFVGUGLaJmxW', '2025-12-03 10:20:05'),
(12, 'yavi', 'yavi@gmail.com', '$2y$10$3SXuSkLxl3FFDioTlE3ceONEL1mjWK2.LojopJZfrPzKdPTloKWQa', '2025-12-03 13:48:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `daily_summary`
--
ALTER TABLE `daily_summary`
  ADD PRIMARY KEY (`summary_id`),
  ADD UNIQUE KEY `user_date_unique` (`user_id`,`summary_date`);

--
-- Indexes for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `user_id_date_idx` (`user_id`,`session_date`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`task_id`),
  ADD KEY `user_id_created_idx` (`user_id`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `daily_summary`
--
ALTER TABLE `daily_summary`
  MODIFY `summary_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `study_sessions`
--
ALTER TABLE `study_sessions`
  MODIFY `session_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `task_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `daily_summary`
--
ALTER TABLE `daily_summary`
  ADD CONSTRAINT `daily_summary_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `study_sessions`
--
ALTER TABLE `study_sessions`
  ADD CONSTRAINT `study_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
