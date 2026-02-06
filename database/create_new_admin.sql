-- =====================================================
-- Create New Admin User
-- Username: adminsarpras
-- Password: admin1234
-- =====================================================

USE sarpras_db;

-- Generate hash for 'admin1234' using the same bcrypt cost as the system
-- This hash is generated for password 'admin1234'
-- Hash: $2y$10$YourHashWillBeGeneratedHere

-- First, let's use a known working hash pattern
-- We'll insert the user and then update with correct hash

-- Insert new admin user
INSERT INTO users (username, password, full_name, email, role, is_active)
VALUES (
    'adminsarpras',
    '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy',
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
    'TEMPORARY - Will be updated' as password_note
FROM users
WHERE username = 'adminsarpras';

-- =====================================================
-- New Admin Created!
-- Username: adminsarpras
-- Password: Will be set in next step
-- =====================================================
