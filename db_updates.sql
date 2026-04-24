-- Run these in phpMyAdmin (myhmsdb) once.

ALTER TABLE `appointmenttb`
  ADD COLUMN `meet_link` VARCHAR(255) NULL DEFAULT NULL AFTER `apptime`;

-- Add queue status for operations automation
ALTER TABLE `appointmenttb`
  ADD COLUMN `queue_status` VARCHAR(32) NOT NULL DEFAULT 'waiting';

CREATE TABLE IF NOT EXISTS `reportstb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pid` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `uploaded_by` varchar(16) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `mime` varchar(128) NOT NULL,
  `size_bytes` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pid` (`pid`),
  KEY `idx_appointment_id` (`appointment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Optional (used by admin-panel.php Prescriptions AI Health Guide modal)
ALTER TABLE `prestb`
  ADD COLUMN `ai_image_url` VARCHAR(500) NULL DEFAULT NULL,
  ADD COLUMN `ai_advice` TEXT NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `appointment_reminderstb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `reminder_type` varchar(16) NOT NULL,
  `send_at` datetime NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `no_show_recoverytb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL UNIQUE,
  `pid` int(11) NOT NULL,
  `doctor` varchar(64) NOT NULL,
  `issue_type` varchar(32) NOT NULL DEFAULT 'no_show',
  `task_status` varchar(16) NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `patient_feedbacktb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appointment_id` int(11) NOT NULL,
  `pid` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `comments` varchar(500) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Billing & Payments Integration
ALTER TABLE `appointmenttb`
  ADD COLUMN `payment_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
  ADD COLUMN `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'None',
  ADD COLUMN `transaction_id` VARCHAR(100) NULL DEFAULT NULL;


