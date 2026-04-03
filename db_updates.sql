-- Run these in phpMyAdmin (myhmsdb) once.

ALTER TABLE `appointmenttb`
  ADD COLUMN `meet_link` VARCHAR(255) NULL DEFAULT NULL AFTER `apptime`;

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
  ADD COLUMN `ai_video_url` VARCHAR(500) NULL DEFAULT NULL;

