<?php
require_once __DIR__ . '/src/config/database.php';

header('Content-Type: text/html; charset=UTF-8');

echo "\u003cpre\u003e";
echo "=== BORROWINGS TABLE STRUCTURE ===\n\n";

try {
    $db = getDB();

    $columns = $db->query("SHOW COLUMNS FROM borrowings")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columns as $col) {
        echo sprintf("%-25s %-20s %s\n", $col['Field'], $col['Type'], $col['Null']);
    }

    echo "\n\n=== BORROWING_ITEMS TABLE STRUCTURE ===\n\n";

    $columns2 = $db->query("SHOW COLUMNS FROM borrowing_items")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columns2 as $col) {
        echo sprintf("%-25s %-20s %s\n", $col['Field'], $col['Type'], $col['Null']);
    }

    echo "\n\n=== SAMPLE DATA CHECK ===\n\n";

    $totalBorrowings = $db->query("SELECT COUNT(*) FROM borrowings")->fetchColumn();
    $totalItems = $db->query("SELECT COUNT(*) FROM borrowing_items")->fetchColumn();

    echo "Total borrowings: $totalBorrowings\n";
    echo "Total borrowing_items: $totalItems\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\u003c/pre\u003e";
