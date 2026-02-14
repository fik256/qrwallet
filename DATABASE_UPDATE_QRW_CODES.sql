-- ==============================================
-- QR WALLET - Database Update: QRW User Codes
-- Run this SQL in phpMyAdmin to add QRW user codes
-- ==============================================

-- 1. Add user_code column to users table
ALTER TABLE `users` ADD COLUMN `user_code` VARCHAR(10) NULL AFTER `id`;
ADD UNIQUE INDEX `idx_user_code` (`user_code`);

-- 2. Generate QRW codes for existing users (QRW + 7 random digits)
-- This will be handled by the PHP migration script below
-- Run update_existing_users_qrw.php after executing this SQL

-- ==============================================
-- NOTE: After running this SQL, visit:
-- http://localhost/qrwallet/migrate_qrw_codes.php
-- to generate QRW codes for all existing users.
-- ==============================================
