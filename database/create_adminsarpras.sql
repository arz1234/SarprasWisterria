-- =====================================================
-- Create New Admin User
-- Username: adminsarpras
-- Password: admin1234
-- =====================================================

USE sarpras_db;

-- Insert new admin user with correct password hash
INSERT INTO users (username, password, full_name, email, role, is_active)
VALUES (
    'adminsarpras',
    '$2y$10$2K.m.eFdUVeBEXtMF8i80u7PqPBTQGyOJccFE43h9.Zu9gbWXaATW',
    'Admin Sarpras',
    'adminsarpras@sekolah.sch.id',
    'admin',
    1
);

-- Display the newly created admin user
SELECT 
    id,
    username,
    full_name,
    email,
    role,
    is_active,
    'admin1234' as password_plaintext
FROM users
WHERE username = 'adminsarpras';

-- Display all admin users
SELECT 
    id,
    username, 
    full_name,
    email,
    role,
    is_active
FROM users
WHERE role = 'admin'
ORDER BY id;

-- =====================================================
-- ✅ New Admin Created Successfully!
-- 
-- Login Credentials:
-- Username: adminsarpras
-- Password: admin1234
-- Role: admin
-- 
-- Login URL: http://localhost/SarprasONE/Aplikasi/public/login.php
-- =====================================================
