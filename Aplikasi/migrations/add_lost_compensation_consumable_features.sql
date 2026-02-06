-- Migration untuk menambahkan fitur ganti rugi barang hilang dan consumable type
-- Jalankan file ini untuk update database

-- 1. Tambah kolom untuk tracking barang hilang dan ganti rugi
ALTER TABLE equipment
ADD COLUMN IF NOT EXISTS lost_at TIMESTAMP NULL COMMENT 'Tanggal barang dilaporkan hilang',
ADD COLUMN IF NOT EXISTS compensation_status ENUM('pending', 'compensated') NULL DEFAULT NULL COMMENT 'Status ganti rugi',
ADD COLUMN IF NOT EXISTS compensation_amount DECIMAL(15,2) NULL DEFAULT NULL COMMENT 'Jumlah ganti rugi yang diterima',
ADD COLUMN IF NOT EXISTS compensation_date TIMESTAMP NULL DEFAULT NULL COMMENT 'Tanggal ganti rugi diterima',
ADD COLUMN IF NOT EXISTS equipment_type ENUM('asset', 'consumable') DEFAULT 'asset' COMMENT 'asset=dapat dipinjam/diperbaiki, consumable=habis pakai',
ADD COLUMN IF NOT EXISTS consumable_type VARCHAR(100) NULL DEFAULT NULL COMMENT 'Jenis barang habis pakai: pulpen, spidol, dll';

-- 2. Add index untuk performa query
ALTER TABLE equipment 
ADD INDEX IF NOT EXISTS idx_lost_at (lost_at),
ADD INDEX IF NOT EXISTS idx_compensation_status (compensation_status),
ADD INDEX IF NOT EXISTS idx_equipment_type (equipment_type);

-- 3. Create table untuk consumable usage (jika belum ada)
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

-- 4. Create table untuk equipment disposals (jika belum ada)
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

-- 5. Create table untuk stock movements (jika belum ada)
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
