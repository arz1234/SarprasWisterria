<?php
/**
 * Check if TIER 2 tables exist in the database
 */

$host = 'localhost';
$dbname = 'sarpras_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "=== Checking TIER 2 Tables ===\n\n";

    // Check tables
    $tables = [
        'pre_borrow_inspections',
        'inspection_checklist_items',
        'maintenance_schedules',
        'maintenance_history'
    ];

    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        echo "Table '$table': " . ($exists ? "✓ EXISTS" : "✗ NOT FOUND") . "\n";
    }

    echo "\n=== Checking TIER 2 Views ===\n\n";

    // Check views
    $views = [
        'v_damage_trend_monthly',
        'v_category_damage_stats',
        'v_borrowing_trend_monthly',
        'v_top_borrowed_equipment',
        'v_maintenance_cost_trend'
    ];

    foreach ($views as $view) {
        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_$dbname = '$view'");
        $exists = $stmt->rowCount() > 0;
        echo "View '$view': " . ($exists ? "✓ EXISTS" : "✗ NOT FOUND") . "\n";
    }

    echo "\n=== Checking activity_logs columns ===\n\n";

    // Check if activity_logs has new columns
    $stmt = $pdo->query("SHOW COLUMNS FROM activity_logs");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $newColumns = ['request_method', 'request_uri', 'request_data', 'response_status', 'execution_time', 'session_id'];

    foreach ($newColumns as $col) {
        $exists = in_array($col, $columns);
        echo "Column '$col': " . ($exists ? "✓ EXISTS" : "✗ NOT FOUND") . "\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
