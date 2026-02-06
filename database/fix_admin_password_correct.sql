-- =====================================================
-- Reset Admin Password to 'admin123' (CORRECT HASH)
-- =====================================================

USE sarpras_db;

-- This is the CORRECT hash for 'admin123' from the original seed.sql
-- Hash: $2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy

-- Update admin password with the CORRECT hash
UPDATE users 
SET password = '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy',
    is_active = 1
WHERE username = 'admin';

-- Display admin user info
SELECT 
    id,
    username,
    full_name,
    email,
    role,
    is_active,
    'admin123' as correct_password
FROM users
WHERE username = 'admin';

-- =====================================================
-- CORRECTED! Login Credentials:
-- Username: admin
-- Password: admin123
-- =====================================================
