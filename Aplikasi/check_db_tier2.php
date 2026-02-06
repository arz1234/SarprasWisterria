<?php
require_once __DIR__ . '/src/config/database.php';
$db = getDB();

try {
    echo "--- pre_inspections structure ---\n";
    $stmt = $db->query("DESCRIBE pre_inspections");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo $col['Field'] . " - " . $col['Type'] . "\n";
    }
} catch (Exception $e) {
    echo "pre_inspections table not found or error: " . $e->getMessage() . "\n";
}

echo "\n--- inspection_templates table check ---\n";
try {
    $stmt = $db->query("SHOW TABLES LIKE 'inspection_templates'");
    if ($stmt->rowCount() > 0) {
        echo "Table exists.\n";
    } else {
        echo "Table does NOT exist.\n";
    }
} catch (Exception $e) {
    echo "Error checking table: " . $e->getMessage() . "\n";
}
