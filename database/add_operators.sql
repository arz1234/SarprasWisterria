-- =====================================================
-- Add Additional Operators
-- SarprasONE - Menambahkan 2 operator baru
-- =====================================================

USE sarpras_db;

-- =====================================================
-- Insert 2 Operator Baru
-- Password: admin123 (sama dengan user lainnya)
-- Hash: $2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy
-- =====================================================

INSERT INTO users (username, password, full_name, email, role, is_active) VALUES
('operator2', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Dewi Lestari', 'dewi@sekolah.sch.id', 'operator', 1),
('operator3', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Eko Prasetyo', 'eko@sekolah.sch.id', 'operator', 1);

-- =====================================================
-- Verification Query
-- =====================================================
SELECT 
    id,
    username,
    full_name,
    email,
    role,
    is_active,
    created_at
FROM users
WHERE role = 'operator'
ORDER BY id;

-- =====================================================
-- Success Message
-- =====================================================
SELECT 'Berhasil menambahkan 2 operator baru!' as Status;
SELECT 'Total operator sekarang: 3 (operator1, operator2, operator3)' as Info;
