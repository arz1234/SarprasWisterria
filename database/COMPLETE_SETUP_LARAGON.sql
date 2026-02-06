-- =====================================================
-- SarprasONE - COMPLETE DATABASE SETUP
-- ALL FEATURES INCLUDED (TIER 1 + TIER 2 + QR + SOFT DELETE)
-- School Infrastructure Management System
-- =====================================================

-- Drop and create database
DROP DATABASE IF EXISTS sarpras_db;
CREATE DATABASE sarpras_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sarpras_db;

-- =====================================================
-- TIER 1: CORE TABLES
-- =====================================================

-- Table: users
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
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_username (username),
    INDEX idx_nip (nip),
    INDEX idx_role (role),
    INDEX idx_is_active (is_active),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB;

-- Table: categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    prefix VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_name (name),
    INDEX idx_deleted_at (deleted_at)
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
    has_qr_code TINYINT(1) DEFAULT 0,
    qr_generated_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_code (code),
    INDEX idx_category (category_id),
    INDEX idx_condition (current_condition),
    INDEX idx_stock (stock),
    INDEX idx_has_qr_code (has_qr_code),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB;

-- Table: borrowings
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
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_equipment (equipment_id),
    INDEX idx_status (status),
    INDEX idx_qr_code (qr_code),
    INDEX idx_dates (borrow_date, estimated_return_date),
    INDEX idx_deleted_at (deleted_at)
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
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_created_at (created_at),
    INDEX idx_deleted_at (deleted_at)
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
    request_method VARCHAR(10),
    request_uri TEXT,
    request_data TEXT,
    response_status INT,
    execution_time FLOAT,
    session_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    INDEX idx_activity_user (user_id, created_at),
    INDEX idx_activity_action (action, created_at),
    INDEX idx_activity_session (session_id)
) ENGINE=InnoDB;

-- =====================================================
-- TIER 2: MAINTENANCE & INSPECTION TABLES
-- =====================================================

-- Table: maintenance_schedules
CREATE TABLE maintenance_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    schedule_type ENUM('Harian', 'Mingguan', 'Bulanan', 'Tahunan') NOT NULL,
    last_maintenance_date DATE,
    next_maintenance_date DATE NOT NULL,
    assigned_to INT,
    status ENUM('Scheduled', 'In Progress', 'Completed', 'Overdue') DEFAULT 'Scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_equipment (equipment_id),
    INDEX idx_next_date (next_maintenance_date),
    INDEX idx_status (status),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB;

-- Table: maintenance_history
CREATE TABLE maintenance_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT,
    equipment_id INT NOT NULL,
    performed_by INT NOT NULL,
    performed_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    actions_taken TEXT,
    parts_replaced TEXT,
    cost DECIMAL(10,2) DEFAULT 0.00,
    next_schedule_date DATE,
    photo_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_id) REFERENCES maintenance_schedules(id) ON DELETE SET NULL,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_equipment (equipment_id),
    INDEX idx_performed_date (performed_date)
) ENGINE=InnoDB;

-- Table: maintenance_logs
CREATE TABLE maintenance_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    schedule_id INT NULL,
    complaint_id INT NULL,
    start_date DATE NOT NULL,
    completion_date DATE,
    maintenance_type ENUM('preventive', 'corrective', 'inspection') NOT NULL,
    description TEXT NOT NULL,
    technician_name VARCHAR(150),
    vendor_name VARCHAR(150),
    cost DECIMAL(15,2) DEFAULT 0.00,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    proof_photo VARCHAR(255),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_status (status),
    INDEX idx_equipment (equipment_id),
    INDEX idx_maintenance_type (maintenance_type)
) ENGINE=InnoDB;

-- Table: pre_borrow_inspections
CREATE TABLE pre_borrow_inspections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL,
    equipment_id INT NOT NULL,
    inspector_id INT NOT NULL,
    inspection_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    overall_condition ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') DEFAULT 'Baik',
    notes TEXT,
    photo_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (inspector_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_borrowing (borrowing_id),
    INDEX idx_equipment (equipment_id),
    INDEX idx_inspector (inspector_id),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB;

-- Table: inspection_checklist_items
CREATE TABLE inspection_checklist_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inspection_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    is_checked BOOLEAN DEFAULT FALSE,
    condition_notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inspection_id) REFERENCES pre_borrow_inspections(id) ON DELETE CASCADE,
    INDEX idx_inspection (inspection_id)
) ENGINE=InnoDB;

-- =====================================================
-- QR CODE TABLES
-- =====================================================

-- Table: qr_scan_history
CREATE TABLE qr_scan_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    scan_type VARCHAR(50) NOT NULL COMMENT 'borrow, return, check, inventory',
    scanned_by INT DEFAULT NULL,
    scan_location VARCHAR(255) DEFAULT NULL,
    scan_notes TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_equipment_scan (equipment_id),
    INDEX idx_scan_type (scan_type),
    INDEX idx_scanned_by (scanned_by),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- =====================================================
-- LANDING PAGE & TELEGRAM TABLES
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

-- Table: hero_images
CREATE TABLE hero_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_path VARCHAR(255) NOT NULL,
    title VARCHAR(200),
    subtitle TEXT,
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB;

-- Table: featured_equipment
CREATE TABLE featured_equipment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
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
-- BASIC VIEWS
-- =====================================================

-- View: Available equipment
CREATE VIEW v_available_equipment AS
SELECT 
    e.*,
    c.name as category_name,
    (e.stock - COALESCE(SUM(CASE 
        WHEN b.status IN ('approved', 'active') 
        AND b.borrow_date <= CURDATE() 
        AND (b.actual_return_date IS NULL OR b.actual_return_date >= CURDATE())
        AND b.deleted_at IS NULL
        THEN b.quantity 
        ELSE 0 
    END), 0)) as available_stock
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id AND c.deleted_at IS NULL
LEFT JOIN borrowings b ON e.id = b.equipment_id
WHERE e.deleted_at IS NULL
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
JOIN users u ON b.user_id = u.id AND u.deleted_at IS NULL
JOIN equipment e ON b.equipment_id = e.id AND e.deleted_at IS NULL
JOIN categories c ON e.category_id = c.id AND c.deleted_at IS NULL
LEFT JOIN users approver ON b.approved_by = approver.id
WHERE b.status IN ('approved', 'active')
AND b.deleted_at IS NULL;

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
LEFT JOIN borrowings b ON e.id = b.equipment_id AND b.deleted_at IS NULL
LEFT JOIN returns r ON b.id = r.borrowing_id
WHERE e.deleted_at IS NULL
GROUP BY e.id;

-- View: Equipment QR status
CREATE VIEW v_equipment_qr_status AS
SELECT 
    e.id,
    e.code,
    e.name,
    e.has_qr_code,
    e.qr_generated_at,
    COUNT(DISTINCT qsh.id) as total_scans,
    MAX(qsh.created_at) as last_scanned_at,
    (SELECT COUNT(*) FROM qr_scan_history WHERE equipment_id = e.id AND scan_type = 'borrow') as borrow_scans,
    (SELECT COUNT(*) FROM qr_scan_history WHERE equipment_id = e.id AND scan_type = 'return') as return_scans
FROM equipment e
LEFT JOIN qr_scan_history qsh ON e.id = qsh.equipment_id
GROUP BY e.id;

-- =====================================================
-- SOFT DELETE VIEWS
-- =====================================================

CREATE VIEW v_deleted_users AS
SELECT 
    id, username, full_name, email, role, deleted_at,
    DATEDIFF(NOW(), deleted_at) as days_in_trash
FROM users WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC;

CREATE VIEW v_deleted_equipment AS
SELECT 
    e.id, e.code, e.name, c.name as category_name, e.location, e.stock, e.deleted_at,
    DATEDIFF(NOW(), e.deleted_at) as days_in_trash
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id
WHERE e.deleted_at IS NOT NULL ORDER BY e.deleted_at DESC;

CREATE VIEW v_deleted_categories AS
SELECT 
    id, name, description, deleted_at,
    DATEDIFF(NOW(), deleted_at) as days_in_trash
FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC;

-- =====================================================
-- SEED DATA - DEFAULT USERS
-- =====================================================

INSERT INTO users (username, password, full_name, email, nip, role, is_active) VALUES
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Administrator', 'admin@sarpras.local', 'ADM001', 'admin', 1),
('adminsarpras', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Sarpras', 'adminsarpras@sarpras.local', 'ADM002', 'admin', 1),
('operator', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Operator Sarpras', 'operator@sarpras.local', 'OPR001', 'operator', 1),
('user', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'User Demo', 'user@sarpras.local', 'USR001', 'user', 1),
('budi', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Budi Santoso', 'budi@sarpras.local', 'USR002', 'user', 1),
('siti', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Siti Nurhaliza', 'siti@sarpras.local', 'USR003', 'user', 1);

-- =====================================================
-- SEED DATA - CATEGORIES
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
-- SEED DATA - EQUIPMENT
-- =====================================================

INSERT INTO equipment (code, name, category_id, location, stock, current_condition, description) VALUES
('LAB-001', 'Mikroskop Binokuler', 1, 'Lab Biologi', 5, 'baik', 'Mikroskop untuk praktikum biologi'),
('LAB-002', 'Tabung Reaksi Set', 1, 'Lab Kimia', 10, 'baik', 'Set tabung reaksi lengkap'),
('LAB-003', 'Bunsen Burner', 1, 'Lab Kimia', 8, 'rusak_ringan', 'Pembakar bunsen'),
('LAB-004', 'Gelas Ukur 100ml', 1, 'Lab Kimia', 20, 'baik', 'Gelas ukur berbagai ukuran'),
('LAB-005', 'Centrifuge', 1, 'Lab Biologi', 2, 'baik', 'Alat sentrifuge untuk lab'),
('BK-001', 'Ensiklopedia Sains', 2, 'Perpustakaan', 3, 'baik', 'Ensiklopedia sains lengkap'),
('BK-002', 'Kamus Bahasa Inggris', 2, 'Perpustakaan', 15, 'baik', 'Kamus Inggris-Indonesia'),
('BK-003', 'Atlas Dunia', 2, 'Perpustakaan', 5, 'baik', 'Atlas geografi dunia'),
('TIK-001', 'Proyektor LCD', 3, 'Ruang Multimedia', 4, 'baik', 'Proyektor untuk presentasi'),
('TIK-002', 'Laptop Dell Latitude', 3, 'Lab Komputer', 10, 'baik', 'Laptop untuk pembelajaran'),
('TIK-003', 'Kamera DSLR Canon', 3, 'Ruang Media', 2, 'baik', 'Kamera dokumentasi'),
('TIK-004', 'Speaker Aktif', 3, 'Aula', 6, 'rusak_ringan', 'Speaker untuk acara'),
('TIK-005', 'Tablet Android', 3, 'Lab Komputer', 15, 'baik', 'Tablet pembelajaran'),
('FUR-001', 'Meja Lipat', 4, 'Gudang Sarpras', 20, 'baik', 'Meja lipat untuk acara'),
('FUR-002', 'Kursi Plastik', 4, 'Gudang Sarpras', 50, 'baik', 'Kursi plastik acara'),
('FUR-003', 'Papan Tulis Whiteboard', 4, 'Gudang Sarpras', 5, 'baik', 'Whiteboard portable'),
('FUR-004', 'Lemari Arsip', 4, 'Ruang Administrasi', 8, 'baik', 'Lemari arsip dokumen'),
('PLR-001', 'AC Split 1 PK', 5, 'Ruang Guru', 8, 'baik', 'AC ruangan'),
('PLR-002', 'Kipas Angin Berdiri', 5, 'Gudang Sarpras', 12, 'baik', 'Kipas standing'),
('PLR-003', 'Dispenser Air', 5, 'Ruang Guru', 6, 'baik', 'Dispenser panas dingin'),
('OR-001', 'Bola Sepak', 6, 'Gudang Olahraga', 10, 'baik', 'Bola sepak standar'),
('OR-002', 'Bola Voli Mikasa', 6, 'Gudang Olahraga', 8, 'baik', 'Bola voli Mikasa'),
('OR-003', 'Matras Senam', 6, 'Gudang Olahraga', 15, 'baik', 'Matras senam'),
('OR-004', 'Raket Badminton', 6, 'Gudang Olahraga', 12, 'baik', 'Raket badminton'),
('OR-005', 'Cone Latihan', 6, 'Gudang Olahraga', 30, 'baik', 'Cone latihan olahraga'),
('MUS-001', 'Gitar Akustik Yamaha', 7, 'Ruang Musik', 5, 'baik', 'Gitar akustik'),
('MUS-002', 'Keyboard Casio', 7, 'Ruang Musik', 3, 'baik', 'Keyboard elektronik'),
('MUS-003', 'Drum Set', 7, 'Ruang Musik', 1, 'baik', 'Set drum lengkap');

-- =====================================================
-- SEED DATA - LANDING PAGE
-- =====================================================

INSERT INTO landing_page_settings (hero_title, hero_subtitle, about_title, about_content, contact_email, contact_phone, contact_address, footer_text) VALUES
('Sistem Manajemen Sarana & Prasarana Sekolah',
'Kelola infrastruktur sekolah dengan mudah, cepat, dan transparan dalam satu platform terintegrasi',
'Tentang SarprasONE',
'SarprasONE adalah sistem manajemen sarana dan prasarana sekolah yang dirancang untuk memudahkan pengelolaan aset, peminjaman peralatan, dan penanganan pengaduan fasilitas sekolah.',
'info@sarpras.local',
'(021) 1234-5678',
'Jl. Pendidikan No. 123, Jakarta',
'© 2024 SarprasONE. All rights reserved.');

INSERT INTO landing_features (icon, title, description, display_order) VALUES
('inventory', 'Manajemen Aset', 'Kelola semua aset sekolah dalam satu sistem terpadu', 1),
('swap_horiz', 'Peminjaman Mudah', 'Proses peminjaman cepat dengan sistem approval otomatis', 2),
('report_problem', 'Pengaduan Fasilitas', 'Laporkan kerusakan dengan mudah dan pantau progressnya', 3),
('analytics', 'Analitik & Laporan', 'Dashboard analitik lengkap untuk monitoring', 4),
('qr_code_scanner', 'QR Code Scanner', 'Scan QR untuk check-in/check-out cepat', 5),
('notifications', 'Notifikasi Real-time', 'Notifikasi instant via Telegram', 6);

-- Insert hero images (using Unsplash placeholder images)
INSERT INTO hero_images (image_path, title, subtitle, is_active, display_order) VALUES
('https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920', 'Sistem Manajemen Sarana & Prasarana', 'Kelola aset sekolah dengan mudah dan efisien', 1, 1),
('https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=1920', 'Peminjaman Peralatan yang Praktis', 'Ajukan peminjaman kapan saja, di mana saja', 1, 2),
('https://images.unsplash.com/photo-1497633762265-9d179a990aa6?w=1920', 'Maintenance Terjadwal & Terorganisir', 'Jaga kondisi peralatan tetap prima', 1, 3);

-- Insert featured equipment (first 6 equipment from database)
INSERT INTO featured_equipment (equipment_id, display_order, is_active)
SELECT id, (@row_number:=@row_number + 1) as display_order, 1
FROM equipment, (SELECT @row_number:=0) as t
LIMIT 6;

-- =====================================================
-- SEED DATA - SAMPLE BORROWINGS
-- =====================================================

INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, estimated_return_date, purpose, status, approved_by, approved_at) VALUES
(4, 9, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Presentasi proyek kelas XII', 'active', 1, NOW()),
(5, 10, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Praktikum TIK kelas XI', 'active', 2, NOW()),
(6, 11, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Dokumentasi OSIS', 'pending', NULL, NULL);

-- =====================================================
-- SEED DATA - SAMPLE COMPLAINTS
-- =====================================================

INSERT INTO complaints (user_id, title, description, location, equipment_type, category_id, status, priority) VALUES
(4, 'Proyektor Lab tidak menyala', 'Proyektor di Lab Komputer rusak', 'Lab Komputer 1', 'Proyektor', 3, 'pending', 'high'),
(5, 'Kursi kelas patah', '3 kursi di kelas 2A patah', 'Kelas 2A', 'Kursi', 4, 'in_progress', 'medium');

-- =====================================================
-- SEED DATA - SAMPLE MAINTENANCE
-- =====================================================

INSERT INTO maintenance_schedules (equipment_id, schedule_type, next_maintenance_date, assigned_to, status, notes)
SELECT id, 'Bulanan', DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 1, 'Scheduled', 'Maintenance rutin bulanan'
FROM equipment LIMIT 5;

-- =====================================================
-- SEED DATA - ACTIVITY LOGS
-- =====================================================

INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(1, 'LOGIN', 'Admin login ke sistem', '127.0.0.1'),
(2, 'LOGIN', 'Operator login ke sistem', '127.0.0.1'),
(4, 'SUBMIT_BORROWING', 'Mengajukan peminjaman', '127.0.0.1');

-- =====================================================
-- SUMMARY
-- =====================================================

SELECT 'Database setup completed successfully!' as Status;
SELECT COUNT(*) as TotalUsers FROM users;
SELECT COUNT(*) as TotalCategories FROM categories;
SELECT COUNT(*) as TotalEquipment FROM equipment;
SELECT COUNT(*) as TotalBorrowings FROM borrowings;
SELECT COUNT(*) as TotalComplaints FROM complaints;
SELECT COUNT(*) as TotalMaintenanceSchedules FROM maintenance_schedules;

-- =====================================================
-- DEFAULT LOGIN CREDENTIALS
-- =====================================================
-- Username: admin          | Password: admin123
-- Username: adminsarpras   | Password: admin1234
-- Username: operator       | Password: admin123
-- Username: user           | Password: admin123
-- =====================================================
