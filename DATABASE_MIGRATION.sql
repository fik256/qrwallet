-- ==============================================
-- QR WALLET - Database Migration
-- Run this SQL in phpMyAdmin to apply updates
-- ==============================================

-- 1. Remove UNIQUE constraint on email column in users table
-- This allows students of the same school to share the school email
ALTER TABLE users DROP INDEX email;

-- 2. Add a regular (non-unique) index on email for lookup performance
ALTER TABLE users ADD INDEX idx_email (email);

-- ==============================================
-- NOTES:
-- - Students now log in using their Student ID number (shown after registration)
-- - Non-student users (admins, agents, parents) continue to use email for login
-- - All students of the same school share the school's contact_email
-- - The qr_codes table student_id column is used for all user types (students, agents, school admins)
-- ==============================================
