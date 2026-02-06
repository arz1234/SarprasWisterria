<?php
/**
 * Migration Script: Add Equipment Units Tracking
 * Purpose: Enable per-unit selection with individual conditions
 */

require_once __DIR__ . '/src/config/database.php';

$db = getDB();

try {
    echo "Starting migration: Equipment Units...\n\n";

    // 1. Create equipment_units table
    echo "1. Creating equipment_units table...\n";
    $db->exec("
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
            UNIQUE KEY unique_unit (equipment_id, unit_number),
            INDEX idx_equipment_status (equipment_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "✅ equipment_units table created\n\n";

    // 2. Create borrowing_unit_items table
    echo "2. Creating borrowing_unit_items table...\n";
    $db->exec("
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
            FOREIGN KEY (equipment_unit_id) REFERENCES equipment_units(id) ON DELETE CASCADE,
            INDEX idx_borrowing_units (borrowing_id, equipment_unit_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "✅ borrowing_unit_items table created\n\n";

    // 3. Add uses_unit_tracking column to borrowings
    echo "3. Adding uses_unit_tracking column to borrowings...\n";
    try {
        $db->exec("ALTER TABLE borrowings ADD COLUMN uses_unit_tracking TINYINT(1) DEFAULT 0 AFTER is_multi_item");
        echo "✅ Column added\n\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "⚠️  Column already exists, skipping\n\n";
        } else {
            throw $e;
        }
    }

    // 4. Migrate existing equipment to units
    echo "4. Migrating existing equipment stock to individual units...\n";

    $equipment = $db->query("SELECT id, stock, current_condition FROM equipment WHERE stock > 0")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($equipment as $item) {
        $equipmentId = $item['id'];
        $stock = $item['stock'];
        $condition = $item['current_condition'];

        for ($i = 1; $i <= $stock; $i++) {
            // Check if unit already exists
            $check = $db->prepare("SELECT id FROM equipment_units WHERE equipment_id = ? AND unit_number = ?");
            $check->execute([$equipmentId, $i]);

            if (!$check->fetch()) {
                $insert = $db->prepare("
                    INSERT INTO equipment_units (equipment_id, unit_number, current_condition, status)
                    VALUES (?, ?, ?, 'available')
                ");
                $insert->execute([$equipmentId, $i, $condition]);
            }
        }

        echo "   ✅ Equipment ID $equipmentId: Created $stock units\n";
    }

    echo "\n✅ Migration completed successfully!\n";
    echo "\nSummary:\n";
    echo "- equipment_units table: Created\n";
    echo "- borrowing_unit_items table: Created\n";
    echo "- " . count($equipment) . " equipment migrated to individual units\n";

} catch (PDOException $e) {
    echo "\n❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
