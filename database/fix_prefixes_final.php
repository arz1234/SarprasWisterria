<?php
require_once __DIR__ . '/../Aplikasi/src/config/database.php';

try {
    $db = getDB();

    // 1. Check if column exists
    $stmt = $db->query("SHOW COLUMNS FROM categories LIKE 'code_prefix'");
    $exists = $stmt->fetch();

    if (!$exists) {
        echo "Adding code_prefix column...\n";
        $db->exec("ALTER TABLE categories ADD COLUMN code_prefix VARCHAR(3) DEFAULT NULL AFTER name");
        $db->exec("ALTER TABLE categories ADD UNIQUE INDEX idx_code_prefix (code_prefix)");
    }

    // 2. Update specific prefixes
    echo "Updating prefixes...\n";

    // Perangkat TIK -> TIK
    $stmt = $db->prepare("UPDATE categories SET code_prefix = 'TIK' WHERE name LIKE '%TIK%' OR name LIKE '%Komputer%' OR name LIKE '%Laptop%'");
    $stmt->execute();
    echo "Updated TIK prefix. Rows affected: " . $stmt->rowCount() . "\n";

    // Furniture -> FUR
    $stmt = $db->prepare("UPDATE categories SET code_prefix = 'FUR' WHERE name LIKE '%Furniture%' OR name LIKE '%Mebel%' OR name LIKE '%Kursi%' OR name LIKE '%Meja%'");
    $stmt->execute();

    // Elektronik -> ELK
    $stmt = $db->prepare("UPDATE categories SET code_prefix = 'ELK' WHERE name LIKE '%Elektronik%'");
    $stmt->execute();

    // Kendaraan -> KDR
    $stmt = $db->prepare("UPDATE categories SET code_prefix = 'KDR' WHERE name LIKE '%Kendaraan%' OR name LIKE '%Motor%' OR name LIKE '%Mobil%'");
    $stmt->execute();

    // Fill remaining nulls
    $stmt = $db->query("SELECT id, name FROM categories WHERE code_prefix IS NULL OR code_prefix = ''");
    $cats = $stmt->fetchAll();

    foreach ($cats as $cat) {
        $clean = preg_replace('/[^a-zA-Z]/', '', $cat['name']);
        $prefix = strtoupper(substr($clean, 0, 3));

        // Ensure 3 chars
        while (strlen($prefix) < 3)
            $prefix .= 'X';

        // Update
        $update = $db->prepare("UPDATE categories SET code_prefix = ? WHERE id = ?");
        try {
            $update->execute([$prefix, $cat['id']]);
            echo "Generated prefix $prefix for {$cat['name']}\n";
        } catch (PDOException $e) {
            // Handle duplicate
            $prefix = substr($prefix, 0, 2) . rand(0, 9);
            $update->execute([$prefix, $cat['id']]);
            echo "Generated prefix $prefix (fallback) for {$cat['name']}\n";
        }
    }

    echo "Done!\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
