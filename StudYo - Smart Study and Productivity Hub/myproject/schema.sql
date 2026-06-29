-- Assumes MySQL 8.0+ or compatible MariaDB version
--
-- Table structure for `users`
--
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for `study_sessions`
--
CREATE TABLE `study_sessions` (
  `session_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `session_date` DATE NOT NULL,
  `work_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `category` VARCHAR(50) DEFAULT 'General',
  `is_completed` BOOLEAN NOT NULL DEFAULT TRUE,
  `started_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`session_id`),
  KEY `user_id_date_idx` (`user_id`, `session_date`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for `tasks`
--
CREATE TABLE `tasks` (
  `task_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `is_done` BOOLEAN NOT NULL DEFAULT FALSE,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`task_id`),
  KEY `user_id_created_idx` (`user_id`, `created_at`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for the daily analytics cache
--
CREATE TABLE `daily_summary` (
  `summary_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `summary_date` DATE NOT NULL,
  `focus_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `tasks_completed` INT UNSIGNED NOT NULL DEFAULT 0,
  `has_activity` BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (`summary_id`),
  UNIQUE KEY `user_date_unique` (`user_id`, `summary_date`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
