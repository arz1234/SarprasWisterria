<?php
require_once __DIR__ . '/../src/config/database.php';

function checkAndAddColumn($db, $table, $colName, $colDef)
{
    echo "Checking '$colName' on '$table'...\n";
    try {
        $check = $db->query("SHOW COLUMNS FROM $table LIKE '$colName'");
        if ($check->rowCount() > 0) {
            echo "   -> Exists.\n";
        } else {
            echo "   -> Adding...\n";
            $db->exec("ALTER TABLE $table ADD COLUMN $colName $colDef");
            echo "   -> SUCCESS.\n";
        }
    } catch (PDOException $e) {
        echo "   -> ERROR: " . $e->getMessage() . "\n";
    }
}

try {
    $db = getDB();
    echo "=== Verifying Equipment Table Structure ===\n";

    // Notes
    checkAndAddColumn($db, 'equipment', 'notes', "TEXT NULL AFTER description");

    // Lost & Compensation
    checkAndAddColumn($db, 'equipment', 'lost_at', "DATETIME NULL");
    checkAndAddColumn($db, 'equipment', 'compensation_status', "ENUM('pending', 'compensated') NULL");
    checkAndAddColumn($db, 'equipment', 'compensation_amount', "DECIMAL(15,2) NULL");
    checkAndAddColumn($db, 'equipment', 'compensation_date', "DATETIME NULL");

    // Consumables
    checkAndAddColumn($db, 'equipment', 'equipment_type', "ENUM('asset', 'consumable') DEFAULT 'asset'");
    checkAndAddColumn($db, 'equipment', 'consumable_type', "VARCHAR(50) NULL");

    echo "\n=== Verifying Tables ===\n";
    // Consumable Usage Table
    try {
        $db->query("SELECT 1 FROM consumable_usage LIMIT 1");
        echo "Table 'consumable_usage' exists.\n";
    } catch (PDOException $e) {
        echo "Table 'consumable_usage' MISSING. Creating...\n";
        $sql = "CREATE TABLE IF NOT EXISTS consumable_usage (
            id INT AUTO_INCREMENT PRIMARY KEY,
            equipment_id INT NOT NULL,
            user_id INT NOT NULL,
            quantity_used INT NOT NULL,
            usage_date DATE NOT NULL,
            purpose TEXT,
            notes TEXT,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            approved_by INT NULL,
            approved_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (equipment_id) REFERENCES equipment(id),
            FOREIGN KEY (user_id) REFERENCES users(id),
            FOREIGN KEY (approved_by) REFERENCES users(id)
         )";
        $db->exec($sql);
        echo "Table created.\n";
    }

} catch (Exception $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
}
