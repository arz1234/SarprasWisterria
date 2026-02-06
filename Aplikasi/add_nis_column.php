<?php
require_once __DIR__ . '/src/config/database.php';

try {
    $db = getDB();
    // Check if column exists first
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'nis'");
    if ($stmt->rowCount() == 0) {
        $db->exec("ALTER TABLE users ADD COLUMN nis VARCHAR(20) NULL DEFAULT NULL AFTER nip");
        echo "Column 'nis' added successfully.";
    } else {
        echo "Column 'nis' already exists.";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>