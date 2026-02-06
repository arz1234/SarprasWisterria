-- ============================================
-- CONSUMABLE & DISPOSAL SYSTEM
-- ============================================
-- Date: 2026-02-04
-- Purpose: Handle single-use items and equipment write-off
-- ============================================

-- 1. Add equipment type field
-- 1. Add equipment type field
-- Using normal ADD COLUMN as IF NOT EXISTS is not supported in older versions
-- If this fails (column exists), it's fine, proceed to table creation
ALTER TABLE equipment 
ADD COLUMN equipment_type ENUM('asset', 'consumable') DEFAULT 'asset' 
COMMENT 'asset=dapat dipinjam/diperbaiki, consumable=habis pakai';

-- Add min_stock column
ALTER TABLE equipment 
ADD COLUMN min_stock INT DEFAULT 5 COMMENT 'Batas minimum stok untuk warning';

-- Simply try to add index
CREATE INDEX idx_type ON equipment(equipment_type);

-- 2. Consumable usage table
CREATE TABLE IF NOT EXISTS consumable_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    user_id INT NOT NULL,
    quantity_used INT NOT NULL,
    usage_date DATE NOT NULL,
    purpose VARCHAR(255),
    notes TEXT,
    approved_by INT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    
    INDEX idx_equipment (equipment_id),
    INDEX idx_user (user_id),
    INDEX idx_date (usage_date),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- 3. Equipment disposal table
CREATE TABLE IF NOT EXISTS equipment_disposals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    disposal_type ENUM('damaged', 'obsolete', 'lost', 'expired') NOT NULL,
    disposal_date DATE NOT NULL,
    reason TEXT NOT NULL,
    condition_description TEXT,
    estimated_value DECIMAL(15,2) COMMENT 'Nilai barang saat disposal',
    disposal_method ENUM('destroy', 'recycle', 'donate', 'sell') DEFAULT 'destroy',
    approved_by INT,
    approved_at TIMESTAMP NULL,
    photo_evidence VARCHAR(255),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    
    INDEX idx_equipment (equipment_id),
    INDEX idx_type (disposal_type),
    INDEX idx_date (disposal_date),
    INDEX idx_created (created_by)
) ENGINE=InnoDB;

-- 4. Stock movements log
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    movement_type ENUM('in', 'out') NOT NULL COMMENT 'in=penambahan, out=pengurangan',
    quantity INT NOT NULL,
    reason ENUM('purchase', 'donation', 'usage', 'disposal', 'maintenance', 'adjustment') NOT NULL,
    reference_type VARCHAR(50) COMMENT 'consumable_usage, disposal, etc',
    reference_id INT COMMENT 'ID dari table reference',
    notes TEXT,
    previous_stock INT,
    new_stock INT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id),
    
    INDEX idx_equipment (equipment_id),
    INDEX idx_type (movement_type),
    INDEX idx_reason (reason),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;

SELECT 'Migration Completed!' as status;
