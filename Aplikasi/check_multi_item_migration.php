<?php
require_once __DIR__ . '/src/config/database.php';

try {
    $db = getDB();
    $result = $db->query('SELECT COUNT(*) FROM borrowing_items')->fetchColumn();
    echo "✅ Table borrowing_items exists with $result records\n";

    // Check column in borrowings table
    $hasColumn = $db->query("SHOW COLUMNS FROM borrowings LIKE 'is_multi_item'")->fetch();
    if ($hasColumn) {
        echo "✅ Column is_multi_item exists in borrowings table\n";
    } else {
        echo "❌ Column is_multi_item NOT found in borrowings table\n";
    }
} catch (Exception $e) {
    echo "❌ Table borrowing_items does not exist yet\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "\n";
    echo "Run this command to migrate:\n";
    echo "http://localhost/SarprasONE/migrate_borrowing_multi_item.php\n";
}
