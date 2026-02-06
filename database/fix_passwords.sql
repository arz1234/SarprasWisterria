-- =====================================================
-- Fix Password Hashes for SarprasONE Users
-- Password: admin123
-- =====================================================

USE sarpras_db;

-- Update all user passwords to correct hash for "admin123"
-- Hash: $2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy

-- CARA 1: Update semua user sekaligus
UPDATE users 
SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' 
WHERE username IN ('admin', 'operator1', 'user1', 'user2', 'user3');

-- ATAU CARA 2: Update satu per satu (pilih salah satu cara saja)
-- UPDATE users SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' WHERE username = 'admin';
-- UPDATE users SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' WHERE username = 'operator1';
-- UPDATE users SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' WHERE username = 'user1';
-- UPDATE users SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' WHERE username = 'user2';
-- UPDATE users SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' WHERE username = 'user3';

-- Verify the update
SELECT username, role, is_active,
       CASE 
           WHEN password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy' THEN '✓ UPDATED'
           ELSE '✗ OLD HASH'
       END as password_status
FROM users
ORDER BY role, username;

-- =====================================================
-- SELESAI! Sekarang Anda bisa login dengan:
-- 
-- Admin:
--   Username: admin
--   Password: admin123
--
-- Operator:
--   Username: operator1
--   Password: admin123
--
-- User:
--   Username: user1
--   Password: admin123
-- =====================================================

