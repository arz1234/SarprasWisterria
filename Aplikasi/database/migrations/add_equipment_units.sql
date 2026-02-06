-- Migration: Individual Equipment Units Tracking
-- Created: 2026-02-04
-- Purpose: Enable per-unit selection with different conditions

-- Create table for individual equipment units
CREATE TABLE IF NOT EXISTS equipment_units (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    unit_number INT NOT NULL,
    serial_number VARCHAR(100) DEFAULT NULL,
    current_condition ENUM('baik', 'rusak_ringan', 'rusak_berat', 'maintenance') DEFAULT 'baik',
    status ENUM('available', 'borrowed', 'maintenance', 'disposed') DEFAULT 'available',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    UNIQUE KEY unique_unit (equipment_id, unit_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create junction table for borrowing items with unit tracking
CREATE TABLE IF NOT EXISTS borrowing_unit_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    borrowing_id INT NOT NULL,
    equipment_unit_id INT NOT NULL,
    borrowed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    returned_at TIMESTAMP NULL DEFAULT NULL,
    condition_when_borrowed ENUM('baik', 'rusak_ringan', 'rusak_berat', 'maintenance'),
    condition_when_returned ENUM('baik', 'rusak_ringan', 'rusak_berat', 'maintenance') DEFAULT NULL,
    notes TEXT,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_unit_id) REFERENCES equipment_units(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Migrate existing equipment stock to individual units
-- This will create individual unit records for each stock count
INSERT INTO equipment_units (equipment_id, unit_number, current_condition, status)
SELECT 
    e.id as equipment_id,
    numbers.n as unit_number,
    e.current_condition,
    'available' as status
FROM equipment e
CROSS JOIN (
    SELECT 1 as n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
    UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
    UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19 UNION SELECT 20
    UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 UNION SELECT 24 UNION SELECT 25
    UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29 UNION SELECT 30
    UNION SELECT 31 UNION SELECT 32 UNION SELECT 33 UNION SELECT 34 UNION SELECT 35
    UNION SELECT 36 UNION SELECT 37 UNION SELECT 38 UNION SELECT 39 UNION SELECT 40
    UNION SELECT 41 UNION SELECT 42 UNION SELECT 43 UNION SELECT 44 UNION SELECT 45
    UNION SELECT 46 UNION SELECT 47 UNION SELECT 48 UNION SELECT 49 UNION SELECT 50
    UNION SELECT 51 UNION SELECT 52 UNION SELECT 53 UNION SELECT 54 UNION SELECT 55
    UNION SELECT 56 UNION SELECT 57 UNION SELECT 58 UNION SELECT 59 UNION SELECT 60
    UNION SELECT 61 UNION SELECT 62 UNION SELECT 63 UNION SELECT 64 UNION SELECT 65
    UNION SELECT 66 UNION SELECT 67 UNION SELECT 68 UNION SELECT 69 UNION SELECT 70
    UNION SELECT 71 UNION SELECT 72 UNION SELECT 73 UNION SELECT 74 UNION SELECT 75
    UNION SELECT 76 UNION SELECT 77 UNION SELECT 78 UNION SELECT 79 UNION SELECT 80
    UNION SELECT 81 UNION SELECT 82 UNION SELECT 83 UNION SELECT 84 UNION SELECT 85
    UNION SELECT 86 UNION SELECT 87 UNION SELECT 88 UNION SELECT 89 UNION SELECT 90
    UNION SELECT 91 UNION SELECT 92 UNION SELECT 93 UNION SELECT 94 UNION SELECT 95
    UNION SELECT 96 UNION SELECT 97 UNION SELECT 98 UNION SELECT 99 UNION SELECT 100
) numbers
WHERE numbers.n <= e.stock
AND NOT EXISTS (
    SELECT 1 FROM equipment_units eu 
    WHERE eu.equipment_id = e.id AND eu.unit_number = numbers.n
);

-- Add index for performance
CREATE INDEX idx_equipment_status ON equipment_units(equipment_id, status);
CREATE INDEX idx_borrowing_units ON borrowing_unit_items(borrowing_id, equipment_unit_id);

-- Add column to borrowings table to mark if using unit-level tracking
ALTER TABLE borrowings ADD COLUMN uses_unit_tracking TINYINT(1) DEFAULT 0 AFTER is_multi_item;
