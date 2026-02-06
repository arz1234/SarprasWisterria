-- =====================================================
-- Maintenance System Upgrade Schema
-- SarprasONE
-- =====================================================

USE sarpras_db;

-- 1. Table: maintenance_schedules
-- Purpose: Jadwal maintenance rutin (Preventive Maintenance)
CREATE TABLE IF NOT EXISTS maintenance_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    frequency_type ENUM('days', 'weeks', 'months') NOT NULL DEFAULT 'months',
    frequency_value INT NOT NULL DEFAULT 1, -- e.g. every 3 months
    last_maintenance_date DATE,
    next_maintenance_date DATE NOT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    INDEX idx_next_date (next_maintenance_date)
) ENGINE=InnoDB;

-- 2. Table: maintenance_logs
-- Purpose: Pencatatan pelaksanaan maintenance (Corrective & Preventive)
CREATE TABLE IF NOT EXISTS maintenance_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    schedule_id INT NULL, -- NULL jika insidental (bukan terjadwal)
    complaint_id INT NULL, -- NULL jika bukan dari pengaduan
    start_date DATE NOT NULL,
    completion_date DATE,
    maintenance_type ENUM('preventive', 'corrective', 'inspection') NOT NULL,
    description TEXT NOT NULL,
    technician_name VARCHAR(150),
    vendor_name VARCHAR(150),
    cost DECIMAL(15, 2) DEFAULT 0,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    proof_photo VARCHAR(255),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES maintenance_schedules(id) ON DELETE SET NULL,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_status (status),
    INDEX idx_type (maintenance_type),
    INDEX idx_dates (start_date, completion_date)
) ENGINE=InnoDB;

-- 3. Trigger: Update equipment condition saat maintenance dimulai
DELIMITER //
CREATE TRIGGER trg_maintenance_start
AFTER INSERT ON maintenance_logs
FOR EACH ROW
BEGIN
    IF NEW.status = 'in_progress' THEN
        UPDATE equipment SET current_condition = 'maintenance' WHERE id = NEW.equipment_id;
    END IF;
END //
DELIMITER ;

-- 4. Trigger: Update equipment condition saat maintenance selesai
DELIMITER //
CREATE TRIGGER trg_maintenance_complete
AFTER UPDATE ON maintenance_logs
FOR EACH ROW
BEGIN
    IF NEW.status = 'completed' AND OLD.status != 'completed' THEN
        UPDATE equipment SET current_condition = 'baik' WHERE id = NEW.equipment_id;
    END IF;
END //
DELIMITER ;

-- 5. View: Maintenance Summary
CREATE OR REPLACE VIEW v_maintenance_summary AS
SELECT 
    ml.*,
    e.name as equipment_name,
    e.code as equipment_code,
    e.location,
    u.full_name as created_by_name
FROM maintenance_logs ml
JOIN equipment e ON ml.equipment_id = e.id
JOIN users u ON ml.created_by = u.id;
