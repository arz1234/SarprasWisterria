-- =====================================================
-- Fix Admin User - Update empty username to 'admin_old' and use ID 11 as main admin
-- =====================================================

USE sarpras_db;

-- Update the user with empty username to have a different username
UPDATE users 
SET username = 'admin_old'
WHERE id = 1 AND (username = '' OR username IS NULL);

-- Ensure the main admin (ID 11) has correct password and data
UPDATE users 
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    full_name = 'Administrator',
    email = 'admin@sekolah.sch.id',
    role = 'admin',
    is_active = 1
WHERE username = 'admin';

-- Display all users after fix
SELECT 
    id,
    username,
    full_name,
    email,
    role,
    is_active,
    CASE 
        WHEN username = 'admin' THEN '✅ USE THIS'
        ELSE ''
    END as note
FROM users
WHERE role IN ('admin', 'operator') OR username LIKE 'admin%'
ORDER BY id;

-- =====================================================
-- FIXED! Login Credentials:
-- Username: admin
-- Password: admin123
-- =====================================================
