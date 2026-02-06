<?php
/**
 * Run Database Migration
 */
require_once __DIR__ . '/src/config/database.php';

try {
    $db = getDB();
    echo "<h1>Database Migration Runner</h1>";
    echo "<p>Connected to database...</p>";

    // Correct path: Go up one level from Aplikasi to root, then into database
    $sqlFile = __DIR__ . '/../database/add_consumable_disposal_tables.sql';
    if (!file_exists($sqlFile)) {
        die("SQL file not found: $sqlFile");
    }

    $sql = file_get_contents($sqlFile);

    // Split by ; if needed or run directly if driver supports multiple queries
    // PDO::MYSQL_ATTR_MULTI_STATEMENTS is needed for multiple queries, 
    // but usually execute() handles one statement. 
    // Let's split manually to be safe or run as whole if simple.
    // The SQL contains IF NOT EXISTS so it's safe to run.

    // Split by ; to run multiple queries
    // This allows us to continue even if "ALTER TABLE" fails (e.g. column already exists)
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            try {
                $db->exec($stmt);
                echo "<div style='color:green'>Success: " . substr($stmt, 0, 50) . "...</div>";
            } catch (PDOException $e) {
                // Ignore "Duplicate column" or "Index exists" errors
                if (strpos($e->getMessage(), '42S21') !== false || strpos($e->getMessage(), '1060') !== false) {
                    echo "<div style='color:orange'>Warning (Already exists): " . substr($stmt, 0, 50) . "...</div>";
                } else {
                    echo "<div style='color:red'>Error: " . $e->getMessage() . " <br>SQL: " . substr($stmt, 0, 50) . "...</div>";
                }
            }
        }
    }

    echo "<div style='color:green; font-weight:bold; font-size:1.2em; margin-top:20px'>✅ Migration Execution Finished!</div>";
    echo "<pre>Exec: table creation commands...</pre>";

    // Verify tables
    $tables = $db->query("SHOW TABLES LIKE 'consumable_usage'")->fetchAll();
    if (count($tables) > 0) {
        echo "<p>Table 'consumable_usage' confirmed exists.</p>";
    } else {
        echo "<p style='color:red'>Table 'consumable_usage' MISSING!</p>";
    }

    echo "<p><a href='public/admin/consumables.php'>Go to Consumables Page</a></p>";

} catch (PDOException $e) {
    echo "<div style='color:red'>Error: " . $e->getMessage() . "</div>";
    // If syntax error, it might be due to delimiter.
    // Let's try to run statement by statement if first attempt failed
}
?>