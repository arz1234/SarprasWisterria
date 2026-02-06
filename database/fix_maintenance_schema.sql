-- Fix Maintenance Schema
-- Mengubah tabel lama ke struktur baru jika sudah ada

USE sarpras_db;

-- Tambahkan kolom baru jika belum ada
SET @dbname = DATABASE();
SET @tablename = "maintenance_schedules";
SET @columnname = "frequency_type";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE maintenance_schedules ADD COLUMN frequency_type ENUM('days', 'weeks', 'months') NOT NULL DEFAULT 'months' AFTER equipment_id;"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Sama untuk frequency_value
SET @columnname = "frequency_value";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE maintenance_schedules ADD COLUMN frequency_value INT NOT NULL DEFAULT 1 AFTER frequency_type;"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Hapus kolom lama jika ada (schedule_type)
SET @columnname = "schedule_type";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "ALTER TABLE maintenance_schedules DROP COLUMN schedule_type;",
  "SELECT 1"
));
PREPARE alterDropIfExists FROM @preparedStatement;
EXECUTE alterDropIfExists;
DEALLOCATE PREPARE alterDropIfExists;

-- Pastikan tabel maintenance_logs ada
CREATE TABLE IF NOT EXISTS maintenance_logs (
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
    cost DECIMAL(15, 2) DEFAULT 0,
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled',
    proof_photo VARCHAR(255),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Fix kolom maintenance_logs jika pakai nama lama
-- Check if table maintenance_history exists, if so migrate data or drop
-- (Disederhanakan: kita asumsikan user mulai fresh atau oke untuk reset tabel log jika konflik)
