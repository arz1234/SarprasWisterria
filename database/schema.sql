-- =====================================================
-- SarprasONE - School Infrastructure Management System
-- Database Schema (TIER 1)
-- =====================================================

-- Drop existing database if exists
DROP DATABASE IF EXISTS sarpras_db;
CREATE DATABASE sarpras_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sarpras_db;

-- =====================================================
-- Table: users
-- Purpose: Multi-role user management
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    profile_photo VARCHAR(255),
    role ENUM('admin', 'operator', 'user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- =====================================================
-- Table: categories
-- Purpose: Equipment/Asset categories
-- =====================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_name (name)
) ENGINE=InnoDB;

-- =====================================================
-- Table: equipment
-- Purpose: Asset master data with condition tracking
-- =====================================================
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

-- =====================================================
-- Table: borrowings
-- Purpose: Borrowing requests and approvals
-- =====================================================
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_equipment (equipment_id),
    INDEX idx_status (status),
    INDEX idx_dates (borrow_date, estimated_return_date)
) ENGINE=InnoDB;

-- =====================================================
-- Table: returns
-- Purpose: Return records with condition inspection
-- =====================================================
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

-- =====================================================
-- Table: condition_history
-- Purpose: Detailed asset condition tracking over time
-- =====================================================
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

-- =====================================================
-- Table: complaints
-- Purpose: User complaint submissions
-- =====================================================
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

-- =====================================================
-- Table: complaint_notes
-- Purpose: Follow-up notes on complaints
-- =====================================================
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

-- =====================================================
-- Table: activity_logs
-- Purpose: System activity audit trail
-- =====================================================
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
-- Views for easier querying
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

-- View: Equipment damage frequency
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
-- End of Schema
-- =====================================================
