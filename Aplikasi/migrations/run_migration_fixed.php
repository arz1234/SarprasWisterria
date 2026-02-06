<?php
/**
 * Database Migration Runner - Fixed
 * Script untuk menjalankan migration SQL secara manual (Kolom per kolom)
 */

require_once __DIR__ . '/../src/config/database.php';

echo "=================================================\n";
echo "  DATABASE MIGRATION RUNNER (FIXED)\n";
echo "=================================================\n\n";

// Get database connection
try {
    $db = getDB();
    echo "✓ Connected to database: " . DB_NAME . "\n\n";
} catch (Exception $e) {
    die("✗ Failed to connect to database: " . $e->getMessage() . "\n");
}

echo "=================================================\n";
echo "  EXECUTING MIGRATION STATEMENTS\n";
echo "=================================================\n\n";

$success = 0;
$failed = 0;
$skipped = 0;

// Helper function to add column safely
function addColumn($db, $table, $columnDef)
{
    global $success, $failed, $skipped;

    // Extract column name for display
    preg_match('/ADD COLUMN\s+([^\s]+)/i', $columnDef, $matches);
    $colName = $matches[1] ?? 'unknown';

    echo "Adding column '$colName'...\n";
    try {
        $db->exec("ALTER TABLE $table $columnDef");
        echo "      ✓ Success\n\n";
        $success++;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), '1060') !== false) {
            echo "      ⚠ Column already exists (skipped)\n\n";
            $skipped++;
        } else {
            echo "      ✗ Error: " . $e->getMessage() . "\n\n";
            $failed++;
        }
    }
}

// 1. Add columns individually
$columns = [
    "ADD COLUMN lost_at TIMESTAMP NULL COMMENT 'Tanggal barang dilaporkan hilang'",
    "ADD COLUMN compensation_status ENUM('pending', 'compensated') NULL DEFAULT NULL COMMENT 'Status ganti rugi'",
    "ADD COLUMN compensation_amount DECIMAL(15,2) NULL DEFAULT NULL COMMENT 'Jumlah ganti rugi yang diterima'",
    "ADD COLUMN compensation_date TIMESTAMP NULL DEFAULT NULL COMMENT 'Tanggal ganti rugi diterima'",
    "ADD COLUMN equipment_type ENUM('asset', 'consumable') DEFAULT 'asset' COMMENT 'asset=dapat dipinjam/diperbaiki, consumable=habis pakai'",
    "ADD COLUMN consumable_type VARCHAR(100) NULL DEFAULT NULL COMMENT 'Jenis barang habis pakai: pulpen, spidol, dll'"
];

foreach ($columns as $colDef) {
    addColumn($db, 'equipment', $colDef);
}

// 2. Add indexes
echo "Adding indexes...\n";
$indexes = [
    "ALTER TABLE equipment ADD INDEX idx_lost_at (lost_at)",
    "ALTER TABLE equipment ADD INDEX idx_compensation_status (compensation_status)",
    "ALTER TABLE equipment ADD INDEX idx_equipment_type (equipment_type)"
];

foreach ($indexes as $sql) {
    try {
        $db->exec($sql);
        echo "      ✓ Index Success\n\n";
        $success++;
    } catch (PDOException $e) {
        if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), '1061') !== false) {
            echo "      ⚠ Index already exists (skipped)\n\n";
            $skipped++;
        } else {
            echo "      ✗ Index Error: " . $e->getMessage() . "\n\n";
            $failed++; // Indexes are not critical if columns exist
        }
    }
}

// 3. Create tables (re-run to be safe)
echo "Ensuring tables exist...\n";

// Consumable Usage
try {
    $db->exec("CREATE TABLE IF NOT EXISTS consumable_usage (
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
        INDEX idx_equipment (equipment_id)
    ) ENGINE=InnoDB");
    echo "      ✓ Table consumable_usage checked\n\n";
    $success++;
} catch (PDOException $e) {
    echo "      ✗ Error: " . $e->getMessage() . "\n\n";
}

// Equipment Disposals
try {
    $db->exec("CREATE TABLE IF NOT EXISTS equipment_disposals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        equipment_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        disposal_type ENUM('damaged', 'obsolete', 'lost', 'expired') NOT NULL,
        disposal_date DATE NOT NULL,
        reason TEXT NOT NULL,
        condition_description TEXT,
        estimated_value DECIMAL(15,2),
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
        INDEX idx_equipment (equipment_id)
    ) ENGINE=InnoDB");
    echo "      ✓ Table equipment_disposals checked\n\n";
    $success++;
} catch (PDOException $e) {
    echo "      ✗ Error: " . $e->getMessage() . "\n\n";
}

// Stock Movements
try {
    $db->exec("CREATE TABLE IF NOT EXISTS stock_movements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        equipment_id INT NOT NULL,
        movement_type ENUM('in', 'out') NOT NULL,
        quantity INT NOT NULL,
        reason ENUM('purchase', 'donation', 'usage', 'disposal', 'maintenance', 'adjustment') NOT NULL,
        reference_type VARCHAR(50),
        reference_id INT,
        notes TEXT,
        previous_stock INT,
        new_stock INT,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        
        FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
        FOREIGN KEY (created_by) REFERENCES users(id),
        INDEX idx_equipment (equipment_id)
    ) ENGINE=InnoDB");
    echo "      ✓ Table stock_movements checked\n\n";
    $success++;
} catch (PDOException $e) {
    echo "      ✗ Error: " . $e->getMessage() . "\n\n";
}


echo "=================================================\n";
echo "  VERIFICATION\n";
echo "=================================================\n\n";

echo "Checking new columns in 'equipment' table...\n\n";

$checkCols = ['lost_at', 'compensation_status', 'compensation_amount', 'compensation_date', 'equipment_type', 'consumable_type'];
foreach ($checkCols as $column) {
    try {
        $stmt = $db->query("SHOW COLUMNS FROM equipment LIKE '$column'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Column '$column' exists\n";
        } else {
            echo "✗ Column '$column' NOT FOUND - PLEASE CHECK MANUALLY\n";
        }
    } catch (Exception $e) {
        echo "✗ Error checking '$column': " . $e->getMessage() . "\n";
    }
}

echo "\nDONE.\n";
