<?php
require_once __DIR__ . '/../Aplikasi/src/config/database.php';

try {
    $db = getDB();

    // 1. Drop existing bad trigger
    echo "Dropping bad trigger...\n";
    $db->exec("DROP TRIGGER IF EXISTS after_equipment_insert");

    // 2. Create correct trigger
    echo "Creating fixed trigger...\n";
    $sql = "
CREATE TRIGGER after_equipment_insert
AFTER INSERT ON equipment
FOR EACH ROW
BEGIN
INSERT INTO maintenance_schedules (
equipment_id,
frequency_type,
frequency_value,
next_maintenance_date,
status,
notes,
is_active
) VALUES (
NEW.id,
'months',
1,
DATE_ADD(CURDATE(), INTERVAL 1 MONTH),
'Scheduled',
'Maintenance schedule otomatis untuk equipment baru',
1
);
END";

    $db->exec($sql);

    echo "Trigger fixed successfully!\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}