-- QR Code Integration Schema
-- SarprasONE - Add QR code support

USE sarpras_db;

-- Add QR code fields to equipment table
ALTER TABLE equipment 
ADD COLUMN has_qr_code TINYINT(1) DEFAULT 0 COMMENT 'Whether QR code has been generated',
ADD COLUMN qr_generated_at DATETIME DEFAULT NULL COMMENT 'When QR code was generated';

-- Create index for QR code lookup
CREATE INDEX idx_has_qr_code ON equipment(has_qr_code);

-- Create table for QR code scan history
CREATE TABLE IF NOT EXISTS qr_scan_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    scan_type VARCHAR(50) NOT NULL COMMENT 'borrow, return, check, inventory',
    scanned_by INT DEFAULT NULL COMMENT 'User ID who scanned',
    scan_location VARCHAR(255) DEFAULT NULL,
    scan_notes TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (scanned_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_equipment_scan (equipment_id),
    INDEX idx_scan_type (scan_type),
    INDEX idx_scanned_by (scanned_by),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='QR code scan history tracking';

-- Create view for equipment with QR status
CREATE OR REPLACE VIEW v_equipment_qr_status AS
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

-- Create procedure to log QR scan
DELIMITER $$
DROP PROCEDURE IF EXISTS log_qr_scan$$
CREATE PROCEDURE log_qr_scan(
    IN p_equipment_id INT,
    IN p_scan_type VARCHAR(50),
    IN p_scanned_by INT,
    IN p_scan_location VARCHAR(255),
    IN p_scan_notes TEXT
)
BEGIN
    INSERT INTO qr_scan_history 
    (equipment_id, scan_type, scanned_by, scan_location, scan_notes)
    VALUES 
    (p_equipment_id, p_scan_type, p_scanned_by, p_scan_location, p_scan_notes);
    
    SELECT LAST_INSERT_ID() as scan_id;
END$$
DELIMITER ;

-- Verification
SELECT 'QR Code Schema Setup Complete!' as Status;
DESCRIBE equipment;
SELECT * FROM v_equipment_qr_status LIMIT 5;
