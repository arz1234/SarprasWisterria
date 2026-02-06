-- =====================================================
-- UPGRADE: INDIVIDUAL ITEM TRACKING SYSTEM
-- SarprasONE v2.0 - Asset Tagging & Unit Management
-- =====================================================

USE sarpras_db;

-- =====================================================
-- 1. TABEL SATUAN (UNITS)
-- =====================================================

CREATE TABLE IF NOT EXISTS units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE COMMENT 'Nama satuan: Buah, Set, Unit, Paket, Kg, dll',
    abbreviation VARCHAR(10) NOT NULL COMMENT 'Singkatan: pcs, set, unit, kg',
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
) ENGINE=InnoDB COMMENT='Master data satuan barang';

-- Insert default units
INSERT INTO units (name, abbreviation, description) VALUES
('Buah', 'pcs', 'Satuan untuk barang per piece'),
('Set', 'set', 'Satuan untuk barang yang dijual/dipinjam dalam set'),
('Unit', 'unit', 'Satuan umum untuk equipment'),
('Paket', 'pkt', 'Satuan untuk barang dalam paket'),
('Pasang', 'pair', 'Satuan untuk barang berpasangan'),
('Lusin', 'dozen', '12 buah'),
('Box', 'box', 'Satuan per box/kotak')
ON DUPLICATE KEY UPDATE name=name;

-- =====================================================
-- 2. TABEL EQUIPMENT ITEMS (Individual Asset Tracking)
-- =====================================================

CREATE TABLE IF NOT EXISTS equipment_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL COMMENT 'Reference ke equipment master',
    asset_tag VARCHAR(50) NOT NULL UNIQUE COMMENT 'Unique asset tag/barcode per item',
    serial_number VARCHAR(100) COMMENT 'Serial number dari manufacturer',
    purchase_date DATE COMMENT 'Tanggal pembelian item ini',
    purchase_price DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Harga beli item ini',
    current_condition ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang', 'maintenance') DEFAULT 'baik',
    notes TEXT COMMENT 'Catatan khusus item ini',
    location VARCHAR(100) COMMENT 'Lokasi spesifik item ini (bisa beda dengan master)',
    is_available TINYINT(1) DEFAULT 1 COMMENT '1=Tersedia untuk dipinjam, 0=Sedang dipinjam/tidak tersedia',
    last_borrowed_date DATE COMMENT 'Terakhir dipinjam',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    INDEX idx_equipment (equipment_id),
    INDEX idx_asset_tag (asset_tag),
    INDEX idx_condition (current_condition),
    INDEX idx_available (is_available),
    INDEX idx_deleted (deleted_at)
) ENGINE=InnoDB COMMENT='Individual tracking untuk setiap item equipment';

-- =====================================================
-- 3. MODIFY EQUIPMENT TABLE (Add Unit Support)
-- =====================================================

-- Add unit_id column if not exists
SET @dbname = DATABASE();
SET @tablename = "equipment";
SET @columnname = "unit_id";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE equipment ADD COLUMN unit_id INT DEFAULT 1 AFTER category_id, ADD FOREIGN KEY (unit_id) REFERENCES units(id)"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add tracking_type column if not exists
SET @columnname = "tracking_type";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE equipment ADD COLUMN tracking_type ENUM('batch', 'individual') DEFAULT 'batch' AFTER unit_id"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- =====================================================
-- 4. MODIFY BORROWINGS TABLE (Individual Item Support)
-- =====================================================

-- Add equipment_item_id for individual tracking
SET @tablename = "borrowings";
SET @columnname = "equipment_item_id";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE borrowings ADD COLUMN equipment_item_id INT NULL AFTER equipment_id, ADD FOREIGN KEY (equipment_item_id) REFERENCES equipment_items(id) ON DELETE SET NULL"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- =====================================================
-- 5. TABEL BORROWING ITEMS (Detail Peminjaman Per Item)
-- =====================================================

CREATE TABLE IF NOT EXISTS borrowing_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL COMMENT 'Reference ke borrowings',
    equipment_item_id INT NOT NULL COMMENT 'Specific item yang dipinjam',
    condition_before ENUM('baik', 'rusak_ringan', 'rusak_berat') DEFAULT 'baik' COMMENT 'Kondisi sebelum dipinjam',
    condition_after ENUM('baik', 'rusak_ringan', 'rusak_berat', 'hilang') COMMENT 'Kondisi saat dikembalikan',
    notes TEXT COMMENT 'Catatan item ini',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_item_id) REFERENCES equipment_items(id) ON DELETE RESTRICT,
    INDEX idx_borrowing (borrowing_id),
    INDEX idx_item (equipment_item_id)
) ENGINE=InnoDB COMMENT='Detail item-item yang dipinjam per borrowing';

-- =====================================================
-- 6. VIEWS FOR REPORTING
-- =====================================================

-- View: Equipment with Individual Items Count
CREATE OR REPLACE VIEW v_equipment_with_items AS
SELECT 
    e.*,
    c.name as category_name,
    u.name as unit_name,
    u.abbreviation as unit_abbr,
    COUNT(ei.id) as individual_items_count,
    SUM(CASE WHEN ei.is_available = 1 AND ei.current_condition = 'baik' THEN 1 ELSE 0 END) as available_items_count,
    SUM(CASE WHEN ei.current_condition = 'baik' THEN 1 ELSE 0 END) as good_condition_count,
    SUM(CASE WHEN ei.current_condition = 'rusak_ringan' THEN 1 ELSE 0 END) as minor_damage_count,
    SUM(CASE WHEN ei.current_condition = 'rusak_berat' THEN 1 ELSE 0 END) as major_damage_count,
    SUM(CASE WHEN ei.current_condition = 'hilang' THEN 1 ELSE 0 END) as lost_count
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id
LEFT JOIN units u ON e.unit_id = u.id
LEFT JOIN equipment_items ei ON e.id = ei.equipment_id AND ei.deleted_at IS NULL
WHERE e.deleted_at IS NULL
GROUP BY e.id;

-- View: Available Items for Borrowing
CREATE OR REPLACE VIEW v_available_items AS
SELECT 
    ei.*,
    e.name as equipment_name,
    e.code as equipment_code,
    c.name as category_name,
    u.name as unit_name
FROM equipment_items ei
JOIN equipment e ON ei.equipment_id = e.id
LEFT JOIN categories c ON e.category_id = c.id
LEFT JOIN units u ON e.unit_id = u.id
WHERE ei.is_available = 1 
AND ei.current_condition = 'baik'
AND ei.deleted_at IS NULL
AND e.deleted_at IS NULL;

-- View: Active Borrowings with Items
CREATE OR REPLACE VIEW v_active_borrowings_detailed AS
SELECT 
    b.*,
    u.full_name as borrower_name,
    e.name as equipment_name,
    e.code as equipment_code,
    GROUP_CONCAT(ei.asset_tag SEPARATOR ', ') as borrowed_asset_tags,
    COUNT(bi.id) as items_count
FROM borrowings b
JOIN users u ON b.user_id = u.id
JOIN equipment e ON b.equipment_id = e.id
LEFT JOIN borrowing_items bi ON b.id = bi.borrowing_id
LEFT JOIN equipment_items ei ON bi.equipment_item_id = ei.id
WHERE b.status IN ('approved', 'active')
AND b.deleted_at IS NULL
GROUP BY b.id;

-- =====================================================
-- 7. SUMMARY
-- =====================================================

SELECT '✅ Individual Tracking System Upgrade Completed!' as Status;
SELECT COUNT(*) as TotalUnits FROM units;
SELECT COUNT(*) as TotalEquipmentItems FROM equipment_items;

-- Show sample query
SELECT 'Sample Query - Equipment with Items:' as Info;
SELECT * FROM v_equipment_with_items LIMIT 5;
