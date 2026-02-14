-- Database Update: Add QR Code Support for All Users
-- Execute this SQL in phpMyAdmin to update the database schema

-- Note: The qr_codes table currently only supports students
-- We'll keep the current structure but add a note for future enhancement

-- Future enhancement (optional): Create a universal user_qr_codes table
-- This is commented out as it's a major change
-- Uncomment and run if you want QR codes for all user types

/*
CREATE TABLE IF NOT EXISTS `user_qr_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `user_type` enum('student','agent','school_admin','system_admin','parent') NOT NULL,
  `qr_string` varchar(255) NOT NULL UNIQUE,
  `status` enum('active','disabled') DEFAULT 'active',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `disabled_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `qr_string` (`qr_string`),
  KEY `status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Migrate existing student QR codes to new table
INSERT INTO `user_qr_codes` (`user_id`, `user_type`, `qr_string`, `status`, `created_at`, `disabled_at`)
SELECT `student_id`, 'student', `qr_string`, `status`, `created_at`, `disabled_at`
FROM `qr_codes`;
*/

-- For now, ensure qrcodes directory exists (handled in PHP)
-- Ensure all students have QR codes generated (handled in add_student.php)

-- Add index to qr_codes for better performance if not exists
ALTER TABLE `qr_codes` 
ADD INDEX IF NOT EXISTS `idx_qr_string` (`qr_string`),
ADD INDEX IF NOT EXISTS `idx_status` (`status`);

-- Success message
SELECT 'Database update completed successfully! QR code indexes added.' as Message;
