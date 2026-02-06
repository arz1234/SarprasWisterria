-- =====================================================
-- Reset Admin Password to 'admin123'
-- =====================================================

USE sarpras_db;

-- Generate hash for 'admin123'
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

-- Update admin password
UPDATE users 
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    is_active = 1
WHERE username = 'admin';

-- If admin doesn't exist, create it
INSERT IGNORE INTO users (username, password, full_name, email, role, is_active)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@sekolah.sch.id', 'admin', 1);

-- Display all users
SELECT 
    id,
    username,
    full_name,
    email,
    role,
    is_active,
    'admin123' as password_plaintext
FROM users
ORDER BY id;

-- =====================================================
-- Login Credentials:
-- Username: admin
-- Password: admin123
-- =====================================================
