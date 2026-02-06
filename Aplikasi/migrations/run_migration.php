<?php
/**
 * Database Migration Runner - Version 2
 * Script untuk menjalankan migration SQL secara manual
 */

require_once __DIR__ . '/../src/config/database.php';

echo "=================================================\n";
echo "  DATABASE MIGRATION RUNNER\n";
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

// Statement 1: Add columns to equipment table
echo "[1/8] Adding columns to equipment table...\n";
try {
    $db->exec("ALTER TABLE equipment
        ADD COLUMN lost_at TIMESTAMP NULL COMMENT 'Tanggal barang dilaporkan hilang',
        ADD COLUMN compensation_status ENUM('pending', 'compensated') NULL DEFAULT NULL COMMENT 'Status ganti rugi',
        ADD COLUMN compensation_amount DECIMAL(15,2) NULL DEFAULT NULL COMMENT 'Jumlah ganti rugi yang diterima',
        ADD COLUMN compensation_date TIMESTAMP NULL DEFAULT NULL COMMENT 'Tanggal ganti rugi diterima',
        ADD COLUMN equipment_type ENUM('asset', 'consumable') DEFAULT 'asset' COMMENT 'asset=dapat dipinjam/diperbaiki, consumable=habis pakai',
        ADD COLUMN consumable_type VARCHAR(100) NULL DEFAULT NULL COMMENT 'Jenis barang habis pakai: pulpen, spidol, dll'
    ");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), '1060') !== false) {
        echo "      ⚠ Columns already exist (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

// Statement 2-4: Add indexes
echo "[2/8] Adding index idx_lost_at...\n";
try {
    $db->exec("ALTER TABLE equipment ADD INDEX idx_lost_at (lost_at)");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), '1061') !== false) {
        echo "      ⚠ Index already exists (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

echo "[3/8] Adding index idx_compensation_status...\n";
try {
    $db->exec("ALTER TABLE equipment ADD INDEX idx_compensation_status (compensation_status)");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), '1061') !== false) {
        echo "      ⚠ Index already exists (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

echo "[4/8] Adding index idx_equipment_type...\n";
try {
    $db->exec("ALTER TABLE equipment ADD INDEX idx_equipment_type (equipment_type)");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), '1061') !== false) {
        echo "      ⚠ Index already exists (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

// Statement 5: Create consumable_usage table
echo "[5/8] Creating table consumable_usage...\n";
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
        
        INDEX idx_equipment (equipment_id),
        INDEX idx_user (user_id),
        INDEX idx_date (usage_date),
        INDEX idx_status (status)
    ) ENGINE=InnoDB");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'already exists') !== false) {
        echo "      ⚠ Table already exists (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

// Statement 6: Create equipment_disposals table
echo "[6/8] Creating table equipment_disposals...\n";
try {
    $db->exec("CREATE TABLE IF NOT EXISTS equipment_disposals (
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
    ) ENGINE=InnoDB");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'already exists') !== false) {
        echo "      ⚠ Table already exists (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

// Statement 7: Create stock_movements table
echo "[7/8] Creating table stock_movements...\n";
try {
    $db->exec("CREATE TABLE IF NOT EXISTS stock_movements (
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
    ) ENGINE=InnoDB");
    echo "      ✓ Success\n\n";
    $success++;
} catch (PDOException $e) {
    if (stripos($e->getMessage(), 'already exists') !== false) {
        echo "      ⚠ Table already exists (skipped)\n\n";
        $skipped++;
    } else {
        echo "      ✗ Error: " . $e->getMessage() . "\n\n";
        $failed++;
    }
}

// Statement 8: Update existing records to have equipment_type = 'asset'
echo "[8/8] Setting default equipment_type for existing records...\n";
try {
    $stmt = $db->exec("UPDATE equipment SET equipment_type = 'asset' WHERE equipment_type IS NULL");
    echo "      ✓ Success (Updated $stmt records)\n\n";
    $success++;
} catch (PDOException $e) {
    echo "      ✗ Error: " . $e->getMessage() . "\n\n";
    $failed++;
}

echo "=================================================\n";
echo "  MIGRATION SUMMARY\n";
echo "=================================================\n\n";
echo "Total Statements:  8\n";
echo "✓ Successful:      " . $success . "\n";
echo "⚠ Skipped:         " . $skipped . "\n";
echo "✗ Failed:          " . $failed . "\n\n";

if ($failed > 0) {
    echo "⚠ Migration completed with errors!\n\n";
} else {
    echo "✅ Migration completed successfully!\n\n";
}

// Verify new columns exist
echo "=================================================\n";
echo "  VERIFICATION\n";
echo "=================================================\n\n";

echo "Checking new columns in 'equipment' table...\n\n";

$columns = ['lost_at', 'compensation_status', 'compensation_amount', 'compensation_date', 'equipment_type', 'consumable_type'];
foreach ($columns as $column) {
    try {
        $stmt = $db->query("SHOW COLUMNS FROM equipment LIKE '$column'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Column '$column' exists\n";
        } else {
            echo "✗ Column '$column' NOT FOUND\n";
        }
    } catch (Exception $e) {
        echo "✗ Error checking '$column': " . $e->getMessage() . "\n";
    }
}

echo "\n";

echo "Checking new tables...\n\n";
$tables = ['consumable_usage', 'equipment_disposals', 'stock_movements'];
foreach ($tables as $table) {
    try {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "✓ Table '$table' exists\n";
        } else {
            echo "✗ Table '$table' NOT FOUND\n";
        }
    } catch (Exception $e) {
        echo "✗ Error checking '$table': " . $e->getMessage() . "\n";
    }
}

echo "\n";
echo "=================================================\n";
echo "  DONE!\n";
echo "=================================================\n";
