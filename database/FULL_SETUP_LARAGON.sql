-- =====================================================
-- SarprasONE - COMPLETE DATABASE SETUP FOR LARAGON
-- School Infrastructure Management System
-- =====================================================
-- This file contains EVERYTHING needed to setup the database from scratch
-- Including: Schema, Seed Data, and all additional features
-- =====================================================

-- Drop existing database if exists
DROP DATABASE IF EXISTS sarpras_db;
CREATE DATABASE sarpras_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sarpras_db;

-- =====================================================
-- CORE TABLES
-- =====================================================

-- Table: users (with NIP and profile photo support)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    nip VARCHAR(50),
    phone VARCHAR(20),
    address TEXT,
    profile_photo VARCHAR(255),
    role ENUM('admin', 'operator', 'user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_nip (nip),
    INDEX idx_role (role),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB;

-- Table: categories (with prefix support for auto-numbering)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    prefix VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB;

-- Table: equipment
CREATE TABLE equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    location VARCHAR(100) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    current_condition ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang', 'maintenance') DEFAULT 'baik',
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_code (code),
    INDEX idx_category (category_id),
    INDEX idx_condition (current_condition),
    INDEX idx_stock (stock)
) ENGINE=InnoDB;

-- Table: borrowings (with QR code support)
CREATE TABLE borrowings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    equipment_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    borrow_date DATE NOT NULL,
    estimated_return_date DATE NOT NULL,
    actual_return_date DATE,
    purpose TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'active', 'returned') DEFAULT 'pending',
    approved_by INT,
    approved_at TIMESTAMP NULL,
    rejection_reason TEXT,
    notes TEXT,
    qr_code VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_equipment (equipment_id),
    INDEX idx_status (status),
    INDEX idx_qr_code (qr_code),
    INDEX idx_dates (borrow_date, estimated_return_date)
) ENGINE=InnoDB;

-- Table: returns
CREATE TABLE returns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL,
    return_date DATE NOT NULL,
    returned_quantity INT NOT NULL,
    condition_on_return ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang') NOT NULL,
    damage_description TEXT,
    damage_photo VARCHAR(255),
    damage_category VARCHAR(100),
    inspected_by INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (inspected_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_borrowing (borrowing_id),
    INDEX idx_condition (condition_on_return),
    INDEX idx_return_date (return_date)
) ENGINE=InnoDB;

-- Table: condition_history
CREATE TABLE condition_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    return_id INT,
    previous_condition ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang', 'maintenance'),
    new_condition ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang', 'maintenance') NOT NULL,
    description TEXT,
    photo VARCHAR(255),
    recorded_by INT NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (return_id) REFERENCES returns(id) ON DELETE SET NULL,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_equipment (equipment_id),
    INDEX idx_condition (new_condition),
    INDEX idx_recorded_at (recorded_at)
) ENGINE=InnoDB;

-- Table: complaints
CREATE TABLE complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(100) NOT NULL,
    equipment_type VARCHAR(100),
    category_id INT,
    status ENUM('pending', 'in_progress', 'completed', 'closed') DEFAULT 'pending',
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    photo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Table: complaint_notes
CREATE TABLE complaint_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complaint_id INT NOT NULL,
    user_id INT NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_complaint (complaint_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Table: activity_logs
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- =====================================================
-- ADDITIONAL FEATURE TABLES
-- =====================================================

-- Table: landing_page_settings
CREATE TABLE landing_page_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hero_title VARCHAR(255) DEFAULT 'Sistem Manajemen Sarana & Prasarana',
    hero_subtitle TEXT,
    hero_image VARCHAR(255),
    about_title VARCHAR(255) DEFAULT 'Tentang SarprasONE',
    about_content TEXT,
    contact_email VARCHAR(100),
    contact_phone VARCHAR(20),
    contact_address TEXT,
    social_facebook VARCHAR(255),
    social_instagram VARCHAR(255),
    social_twitter VARCHAR(255),
    footer_text VARCHAR(255) DEFAULT '© 2024 SarprasONE. All rights reserved.',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table: landing_features
CREATE TABLE landing_features (
    id INT AUTO_INCREMENT PRIMARY KEY,
    icon VARCHAR(100),
    title VARCHAR(100) NOT NULL,
    description TEXT,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table: telegram_notifications
CREATE TABLE telegram_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    chat_id VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    notification_types JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_chat_id (chat_id)
) ENGINE=InnoDB;

-- =====================================================
-- VIEWS FOR EASIER QUERYING
-- =====================================================

-- View: Available equipment for borrowing
CREATE VIEW v_available_equipment AS
SELECT 
    e.*,
    c.name as category_name,
    (e.stock - COALESCE(SUM(CASE 
        WHEN b.status IN ('approved', 'active') 
        AND b.borrow_date <= CURDATE() 
        AND (b.actual_return_date IS NULL OR b.actual_return_date >= CURDATE())
        THEN b.quantity 
        ELSE 0 
    END), 0)) as available_stock
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id
LEFT JOIN borrowings b ON e.id = b.equipment_id
GROUP BY e.id;

-- View: Active borrowings
CREATE VIEW v_active_borrowings AS
SELECT 
    b.*,
    u.full_name as borrower_name,
    u.email as borrower_email,
    e.name as equipment_name,
    e.code as equipment_code,
    c.name as category_name,
    approver.full_name as approver_name
FROM borrowings b
JOIN users u ON b.user_id = u.id
JOIN equipment e ON b.equipment_id = e.id
JOIN categories c ON e.category_id = c.id
LEFT JOIN users approver ON b.approved_by = approver.id
WHERE b.status IN ('approved', 'active');

-- View: Equipment damage stats
CREATE VIEW v_equipment_damage_stats AS
SELECT 
    e.id,
    e.code,
    e.name,
    e.current_condition,
    COUNT(r.id) as total_returns,
    SUM(CASE WHEN r.condition_on_return != 'baik' THEN 1 ELSE 0 END) as damage_count,
    SUM(CASE WHEN r.condition_on_return = 'rusak_ringan' THEN 1 ELSE 0 END) as minor_damage_count,
    SUM(CASE WHEN r.condition_on_return = 'rusak_berat' THEN 1 ELSE 0 END) as major_damage_count,
    SUM(CASE WHEN r.condition_on_return = 'hilang' THEN 1 ELSE 0 END) as lost_count,
    MAX(r.return_date) as last_return_date
FROM equipment e
LEFT JOIN borrowings b ON e.id = b.equipment_id
LEFT JOIN returns r ON b.id = r.borrowing_id
GROUP BY e.id;

-- =====================================================
-- SEED DATA - DEFAULT USERS
-- Password: admin123 for all users
-- Hash: $2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy
-- =====================================================

INSERT INTO users (username, password, full_name, email, nip, role, is_active) VALUES
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Administrator', 'admin@sarpras.local', 'ADM001', 'admin', 1),
('adminsarpras', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Sarpras', 'adminsarpras@sarpras.local', 'ADM002', 'admin', 1),
('operator', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Operator Sarpras', 'operator@sarpras.local', 'OPR001', 'operator', 1),
('user', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'User Demo', 'user@sarpras.local', 'USR001', 'user', 1),
('budi', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Budi Santoso', 'budi@sarpras.local', 'USR002', 'user', 1),
('siti', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Siti Nurhaliza', 'siti@sarpras.local', 'USR003', 'user', 1);

-- =====================================================
-- SEED DATA - CATEGORIES WITH PREFIXES
-- =====================================================

INSERT INTO categories (name, description, prefix) VALUES
('Alat Laboratorium', 'Peralatan untuk kegiatan praktikum laboratorium', 'LAB'),
('Buku dan Referensi', 'Buku pelajaran, referensi, dan perpustakaan', 'BK'),
('Perangkat TIK', 'Komputer, laptop, proyektor, dan perangkat teknologi', 'TIK'),
('Furniture', 'Meja, kursi, lemari, dan perabotan sekolah', 'FUR'),
('Perlengkapan Ruang', 'Perlengkapan kelas dan ruang sekolah', 'PLR'),
('Alat Olahraga', 'Peralatan untuk kegiatan olahraga dan ekstrakurikuler', 'OR'),
('Alat Musik', 'Instrumen musik dan peralatan seni', 'MUS');

-- =====================================================
-- SEED DATA - EQUIPMENT/ASSETS
-- =====================================================

INSERT INTO equipment (code, name, category_id, location, stock, current_condition, description) VALUES
-- Alat Laboratorium
('LAB-001', 'Mikroskop Binokuler', 1, 'Lab Biologi', 5, 'baik', 'Mikroskop untuk praktikum biologi'),
('LAB-002', 'Tabung Reaksi Set', 1, 'Lab Kimia', 10, 'baik', 'Set tabung reaksi lengkap'),
('LAB-003', 'Bunsen Burner', 1, 'Lab Kimia', 8, 'rusak_ringan', 'Pembakar bunsen, beberapa perlu perbaikan'),
('LAB-004', 'Gelas Ukur 100ml', 1, 'Lab Kimia', 20, 'baik', 'Gelas ukur berbagai ukuran'),
('LAB-005', 'Centrifuge', 1, 'Lab Biologi', 2, 'baik', 'Alat sentrifuge untuk lab'),

-- Buku dan Referensi
('BK-001', 'Ensiklopedia Sains', 2, 'Perpustakaan', 3, 'baik', 'Ensiklopedia sains lengkap'),
('BK-002', 'Kamus Bahasa Inggris', 2, 'Perpustakaan', 15, 'baik', 'Kamus bahasa Inggris-Indonesia'),
('BK-003', 'Atlas Dunia', 2, 'Perpustakaan', 5, 'baik', 'Atlas geografi dunia'),

-- Perangkat TIK
('TIK-001', 'Proyektor LCD', 3, 'Ruang Multimedia', 4, 'baik', 'Proyektor untuk presentasi'),
('TIK-002', 'Laptop Dell Latitude', 3, 'Lab Komputer', 10, 'baik', 'Laptop untuk pembelajaran'),
('TIK-003', 'Kamera DSLR Canon', 3, 'Ruang Media', 2, 'baik', 'Kamera untuk dokumentasi'),
('TIK-004', 'Speaker Aktif', 3, 'Aula', 6, 'rusak_ringan', 'Speaker untuk acara, 1 unit rusak'),
('TIK-005', 'Tablet Android', 3, 'Lab Komputer', 15, 'baik', 'Tablet untuk pembelajaran digital'),

-- Furniture
('FUR-001', 'Meja Lipat', 4, 'Gudang Sarpras', 20, 'baik', 'Meja lipat untuk acara'),
('FUR-002', 'Kursi Plastik', 4, 'Gudang Sarpras', 50, 'baik', 'Kursi plastik untuk acara'),
('FUR-003', 'Papan Tulis Whiteboard', 4, 'Gudang Sarpras', 5, 'baik', 'Whiteboard portable'),
('FUR-004', 'Lemari Arsip', 4, 'Ruang Administrasi', 8, 'baik', 'Lemari untuk arsip dokumen'),

-- Perlengkapan Ruang
('PLR-001', 'AC Split 1 PK', 5, 'Ruang Guru', 8, 'baik', 'AC ruangan'),
('PLR-002', 'Kipas Angin Berdiri', 5, 'Gudang Sarpras', 12, 'baik', 'Kipas angin standing'),
('PLR-003', 'Dispenser Air', 5, 'Ruang Guru', 6, 'baik', 'Dispenser air panas dingin'),

-- Alat Olahraga
('OR-001', 'Bola Sepak', 6, 'Gudang Olahraga', 10, 'baik', 'Bola sepak ukuran standar'),
('OR-002', 'Bola Voli Mikasa', 6, 'Gudang Olahraga', 8, 'baik', 'Bola voli merk Mikasa'),
('OR-003', 'Matras Senam', 6, 'Gudang Olahraga', 15, 'baik', 'Matras untuk senam'),
('OR-004', 'Raket Badminton', 6, 'Gudang Olahraga', 12, 'baik', 'Raket badminton set'),
('OR-005', 'Cone Latihan', 6, 'Gudang Olahraga', 30, 'baik', 'Cone untuk latihan olahraga'),

-- Alat Musik
('MUS-001', 'Gitar Akustik Yamaha', 7, 'Ruang Musik', 5, 'baik', 'Gitar akustik untuk pembelajaran'),
('MUS-002', 'Keyboard Casio', 7, 'Ruang Musik', 3, 'baik', 'Keyboard elektronik'),
('MUS-003', 'Drum Set', 7, 'Ruang Musik', 1, 'baik', 'Set drum lengkap');

-- =====================================================
-- SEED DATA - LANDING PAGE SETTINGS
-- =====================================================

INSERT INTO landing_page_settings (
    hero_title, 
    hero_subtitle, 
    about_title, 
    about_content,
    contact_email,
    contact_phone,
    contact_address,
    footer_text
) VALUES (
    'Sistem Manajemen Sarana & Prasarana Sekolah',
    'Kelola infrastruktur sekolah dengan mudah, cepat, dan transparan dalam satu platform terintegrasi',
    'Tentang SarprasONE',
    'SarprasONE adalah sistem manajemen sarana dan prasarana sekolah yang dirancang untuk memudahkan pengelolaan aset, peminjaman peralatan, dan penanganan pengaduan fasilitas sekolah. Dengan antarmuka yang user-friendly dan fitur yang lengkap, SarprasONE membantu sekolah dalam mengelola infrastruktur dengan lebih efisien dan terorganisir.',
    'info@sarpras.local',
    '(021) 1234-5678',
    'Jl. Pendidikan No. 123, Jakarta',
    '© 2024 SarprasONE. All rights reserved.'
);

-- =====================================================
-- SEED DATA - LANDING PAGE FEATURES
-- =====================================================

INSERT INTO landing_features (icon, title, description, display_order) VALUES
('inventory', 'Manajemen Aset', 'Kelola semua aset sekolah dalam satu sistem terpadu dengan tracking kondisi real-time', 1),
('swap_horiz', 'Peminjaman Mudah', 'Proses peminjaman peralatan yang cepat dengan sistem approval dan notifikasi otomatis', 2),
('report_problem', 'Pengaduan Fasilitas', 'Laporkan kerusakan atau keluhan fasilitas dengan mudah dan pantau progressnya', 3),
('analytics', 'Analitik & Laporan', 'Dashboard analitik lengkap untuk monitoring dan pengambilan keputusan berbasis data', 4),
('qr_code_scanner', 'QR Code Scanner', 'Scan QR code untuk proses check-in/check-out yang lebih cepat dan akurat', 5),
('notifications', 'Notifikasi Real-time', 'Dapatkan notifikasi instant melalui Telegram untuk setiap update penting', 6);

-- =====================================================
-- SAMPLE BORROWINGS
-- =====================================================

INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, estimated_return_date, purpose, status, approved_by, approved_at) VALUES
-- Active borrowings
(4, 9, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Presentasi proyek kelas XII', 'active', 1, NOW()),
(5, 10, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Praktikum TIK kelas XI', 'active', 2, NOW()),
-- Pending borrowings
(6, 11, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Dokumentasi kegiatan OSIS', 'pending', NULL, NULL),
(4, 14, 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Acara seminar sekolah', 'pending', NULL, NULL);

-- =====================================================
-- SAMPLE COMPLAINTS
-- =====================================================

INSERT INTO complaints (user_id, title, description, location, equipment_type, category_id, status, priority) VALUES
(4, 'Proyektor Lab Komputer tidak menyala', 'Proyektor di Lab Komputer 1 tidak bisa menyala sama sekali. Sudah dicoba ganti kabel power tetap tidak bisa.', 'Lab Komputer 1', 'Proyektor LCD', 3, 'pending', 'high'),
(5, 'Kursi kelas 2A ada yang patah', 'Ada 3 kursi di kelas 2A yang kakinya patah dan tidak bisa digunakan.', 'Kelas 2A', 'Kursi', 4, 'in_progress', 'medium'),
(6, 'AC Ruang Guru tidak dingin', 'AC di ruang guru sudah tidak dingin lagi, sepertinya perlu diisi freon.', 'Ruang Guru', 'AC', 5, 'in_progress', 'medium'),
(4, 'Bola voli kempes', 'Beberapa bola voli di gudang olahraga sudah kempes dan perlu dipompa.', 'Gudang Olahraga', 'Bola Voli', 6, 'completed', 'low');

-- =====================================================
-- SAMPLE ACTIVITY LOGS
-- =====================================================

INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(1, 'LOGIN', 'Admin login ke sistem', '127.0.0.1'),
(1, 'CREATE_EQUIPMENT', 'Menambahkan equipment: Proyektor LCD', '127.0.0.1'),
(2, 'LOGIN', 'Operator login ke sistem', '127.0.0.1'),
(2, 'APPROVE_BORROWING', 'Menyetujui peminjaman ID: 1', '127.0.0.1'),
(4, 'LOGIN', 'User login ke sistem', '127.0.0.1'),
(4, 'SUBMIT_BORROWING', 'Mengajukan peminjaman: Proyektor LCD', '127.0.0.1');

-- =====================================================
-- SETUP COMPLETE!
-- =====================================================

-- Display summary
SELECT 'Database setup completed successfully!' as Status;
SELECT COUNT(*) as TotalUsers FROM users;
SELECT COUNT(*) as TotalCategories FROM categories;
SELECT COUNT(*) as TotalEquipment FROM equipment;
SELECT COUNT(*) as TotalBorrowings FROM borrowings;
SELECT COUNT(*) as TotalComplaints FROM complaints;

-- =====================================================
-- DEFAULT LOGIN CREDENTIALS:
-- =====================================================
-- Username: admin          | Password: admin123
-- Username: adminsarpras   | Password: admin1234
-- Username: operator       | Password: admin123
-- Username: user           | Password: admin123
-- =====================================================
