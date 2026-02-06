-- ========================================
-- TIER 2 Database Schema
-- SarprasONE - Advanced Features
-- ========================================

USE sarpras_db;

-- ========================================
-- 1. PRE-BORROW INSPECTION TABLES
-- ========================================

-- Table untuk inspeksi awal sebelum peminjaman
CREATE TABLE IF NOT EXISTS pre_borrow_inspections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    borrowing_id INT NOT NULL,
    equipment_id INT NOT NULL,
    inspector_id INT NOT NULL,
    inspection_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    overall_condition ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') DEFAULT 'Baik',
    notes TEXT,
    photo_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (inspector_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_borrowing (borrowing_id),
    INDEX idx_equipment (equipment_id),
    INDEX idx_inspector (inspector_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table untuk checklist item inspeksi
CREATE TABLE IF NOT EXISTS inspection_checklist_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    inspection_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    is_checked BOOLEAN DEFAULT FALSE,
    condition_notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inspection_id) REFERENCES pre_borrow_inspections(id) ON DELETE CASCADE,
    INDEX idx_inspection (inspection_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- 2. PREVENTIVE MAINTENANCE TABLES
-- ========================================

-- Table untuk jadwal maintenance
CREATE TABLE IF NOT EXISTS maintenance_schedules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    schedule_type ENUM('Harian', 'Mingguan', 'Bulanan', 'Tahunan') NOT NULL,
    last_maintenance_date DATE,
    next_maintenance_date DATE NOT NULL,
    assigned_to INT,
    status ENUM('Scheduled', 'In Progress', 'Completed', 'Overdue') DEFAULT 'Scheduled',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_equipment (equipment_id),
    INDEX idx_next_date (next_maintenance_date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table untuk riwayat maintenance
CREATE TABLE IF NOT EXISTS maintenance_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- 3. ENHANCED AUDIT TRAIL
-- ========================================

-- Modify existing activity_logs table untuk audit trail yang lebih detail
ALTER TABLE activity_logs 
ADD COLUMN IF NOT EXISTS request_method VARCHAR(10) AFTER user_agent,
ADD COLUMN IF NOT EXISTS request_uri TEXT AFTER request_method,
ADD COLUMN IF NOT EXISTS request_data TEXT AFTER request_uri,
ADD COLUMN IF NOT EXISTS response_status INT AFTER request_data,
ADD COLUMN IF NOT EXISTS execution_time FLOAT AFTER response_status,
ADD COLUMN IF NOT EXISTS session_id VARCHAR(100) AFTER execution_time;

-- Add indexes untuk performa query audit trail
CREATE INDEX IF NOT EXISTS idx_activity_user ON activity_logs(user_id, created_at);
CREATE INDEX IF NOT EXISTS idx_activity_action ON activity_logs(action, created_at);
CREATE INDEX IF NOT EXISTS idx_activity_session ON activity_logs(session_id);

-- ========================================
-- 4. ANALYTICS VIEWS
-- ========================================

-- View untuk statistik kerusakan per bulan
CREATE OR REPLACE VIEW v_damage_trend_monthly AS
SELECT 
    DATE_FORMAT(r.return_date, '%Y-%m') as month,
    COUNT(*) as total_returns,
    SUM(CASE WHEN r.condition_after = 'Rusak Ringan' THEN 1 ELSE 0 END) as rusak_ringan,
    SUM(CASE WHEN r.condition_after = 'Rusak Berat' THEN 1 ELSE 0 END) as rusak_berat,
    SUM(CASE WHEN r.condition_after = 'Hilang' THEN 1 ELSE 0 END) as hilang
FROM returns r
WHERE r.return_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
GROUP BY DATE_FORMAT(r.return_date, '%Y-%m')
ORDER BY month DESC;

-- View untuk statistik per kategori
CREATE OR REPLACE VIEW v_category_damage_stats AS
SELECT 
    c.name as category_name,
    COUNT(DISTINCT e.id) as total_equipment,
    COUNT(r.id) as total_returns,
    SUM(CASE WHEN r.condition_after != 'Baik' THEN 1 ELSE 0 END) as damaged_count,
    ROUND(SUM(CASE WHEN r.condition_after != 'Baik' THEN 1 ELSE 0 END) * 100.0 / COUNT(r.id), 2) as damage_rate
FROM categories c
LEFT JOIN equipment e ON e.category_id = c.id
LEFT JOIN returns r ON r.equipment_id = e.id
GROUP BY c.id, c.name
ORDER BY damage_rate DESC;

-- View untuk tren peminjaman per bulan
CREATE OR REPLACE VIEW v_borrowing_trend_monthly AS
SELECT 
    DATE_FORMAT(b.borrow_date, '%Y-%m') as month,
    COUNT(*) as total_borrowings,
    SUM(CASE WHEN b.status = 'Approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN b.status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN b.status = 'Rejected' THEN 1 ELSE 0 END) as rejected
FROM borrowings b
WHERE b.borrow_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
GROUP BY DATE_FORMAT(b.borrow_date, '%Y-%m')
ORDER BY month DESC;

-- View untuk equipment paling sering dipinjam
CREATE OR REPLACE VIEW v_top_borrowed_equipment AS
SELECT 
    e.id,
    e.name,
    e.code,
    c.name as category_name,
    COUNT(b.id) as borrow_count,
    SUM(CASE WHEN b.status = 'Approved' THEN 1 ELSE 0 END) as approved_count
FROM equipment e
LEFT JOIN borrowings b ON b.equipment_id = e.id
LEFT JOIN categories c ON e.category_id = c.id
GROUP BY e.id, e.name, e.code, c.name
ORDER BY borrow_count DESC
LIMIT 10;

-- View untuk maintenance cost trend
CREATE OR REPLACE VIEW v_maintenance_cost_trend AS
SELECT 
    DATE_FORMAT(mh.performed_date, '%Y-%m') as month,
    COUNT(*) as maintenance_count,
    SUM(mh.cost) as total_cost,
    AVG(mh.cost) as avg_cost
FROM maintenance_history mh
WHERE mh.performed_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
GROUP BY DATE_FORMAT(mh.performed_date, '%Y-%m')
ORDER BY month DESC;

-- ========================================
-- 5. SAMPLE DATA FOR TESTING
-- ========================================

-- Insert sample maintenance schedules
INSERT INTO maintenance_schedules (equipment_id, schedule_type, next_maintenance_date, assigned_to, status, notes)
SELECT 
    id,
    'Bulanan',
    DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
    (SELECT id FROM users WHERE role = 'Admin' LIMIT 1),
    'Scheduled',
    'Maintenance rutin bulanan'
FROM equipment
LIMIT 5;

-- Insert sample maintenance history
INSERT INTO maintenance_history (equipment_id, performed_by, performed_date, actions_taken, cost)
SELECT 
    id,
    (SELECT id FROM users WHERE role = 'Admin' LIMIT 1),
    DATE_SUB(CURDATE(), INTERVAL FLOOR(RAND() * 90) DAY),
    'Pembersihan dan pengecekan fungsi',
    ROUND(RAND() * 100000, 2)
FROM equipment
LIMIT 10;

-- ========================================
-- 6. STORED PROCEDURES
-- ========================================

-- Procedure untuk auto-update maintenance status
DELIMITER $$

CREATE PROCEDURE IF NOT EXISTS update_maintenance_status()
BEGIN
    -- Update status menjadi Overdue jika sudah lewat tanggal
    UPDATE maintenance_schedules
    SET status = 'Overdue'
    WHERE next_maintenance_date < CURDATE()
    AND status = 'Scheduled';
END$$

DELIMITER ;

-- ========================================
-- 7. TRIGGERS
-- ========================================

-- Trigger untuk auto-create maintenance schedule setelah equipment dibuat
DELIMITER $$

CREATE TRIGGER IF NOT EXISTS after_equipment_insert
AFTER INSERT ON equipment
FOR EACH ROW
BEGIN
    -- Create monthly maintenance schedule untuk equipment baru
    INSERT INTO maintenance_schedules (
        equipment_id, 
        schedule_type, 
        next_maintenance_date, 
        status, 
        notes
    ) VALUES (
        NEW.id,
        'Bulanan',
        DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
        'Scheduled',
        'Maintenance schedule otomatis untuk equipment baru'
    );
END$$

DELIMITER ;

-- ========================================
-- VERIFICATION QUERIES
-- ========================================

-- Cek semua tabel TIER 2 sudah dibuat
SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    CREATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'sarpras_db'
AND TABLE_NAME IN (
    'pre_borrow_inspections',
    'inspection_checklist_items',
    'maintenance_schedules',
    'maintenance_history'
)
ORDER BY TABLE_NAME;

-- Cek semua views sudah dibuat
SELECT 
    TABLE_NAME as VIEW_NAME,
    TABLE_TYPE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'sarpras_db'
AND TABLE_TYPE = 'VIEW'
AND TABLE_NAME LIKE 'v_%'
ORDER BY TABLE_NAME;

-- Success message
SELECT 'TIER 2 Database Schema Created Successfully!' as Status;
