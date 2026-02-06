<?php
/**
 * Migration: Add Borrowing Multi-Item Support
 * Run this once via browser
 */

require_once __DIR__ . '/src/config/database.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<html><head><meta charset='UTF-8'><title>Borrowing Migration</title>";
echo "<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
    h1 { color: #ff7300; border-bottom: 3px solid #ff7300; padding-bottom: 10px; }
    . success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 8px; margin: 15px 0; }
    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin: 15px 0; }
    .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 8px; margin: 15px 0; }
    pre { background: #263238; color: #aed581; padding: 15px; border-radius: 5px; overflow-x: auto; }
    .step { background: #f8f9fa; padding: 15px; margin: 10px 0; border-left: 4px solid #ff7300; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🚀 Borrowing Multi-Item Migration</h1>";

try {
    $db = getDB();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $db->beginTransaction();

    echo "<div class='info'><strong>Starting migration...</strong></div>";

    // ============================================
    // STEP 1: Create borrowing_items table
    // ============================================
    echo "<div class='step'>";
    echo "<h3>Step 1: Creating borrowing_items table...</h3>";

    $sql1 = "CREATE TABLE IF NOT EXISTS borrowing_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        borrowing_id INT NOT NULL,
        equipment_id INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
        FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
        INDEX idx_borrowing (borrowing_id),
        INDEX idx_equipment (equipment_id),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $db->exec($sql1);
    echo "<p class='success'>✅ Table borrowing_items created successfully!</p>";
    echo "</div>";

    // ============================================
    // STEP 2: Modify borrowings table
    // ============================================
    echo "<div class='step'>";
    echo "<h3>Step 2: Modifying borrowings table...</h3>";

    // Check if is_multi_item column exists
    $checkColumn = $db->query("SHOW COLUMNS FROM borrowings LIKE 'is_multi_item'")->fetch();

    if (!$checkColumn) {
        $sql2 = "ALTER TABLE borrowings 
                 ADD COLUMN is_multi_item TINYINT(1) DEFAULT 0 COMMENT '1 if using borrowing_items table'";
        $db->exec($sql2);
        echo "<p class='success'>✅ Column is_multi_item added!</p>";
    } else {
        echo "<p class='info'>ℹ️ Column is_multi_item already exists, skipping...</p>";
    }

    // Make equipment_id and quantity nullable
    $sql3 = "ALTER TABLE borrowings 
             MODIFY COLUMN equipment_id INT NULL,
             MODIFY COLUMN quantity INT NULL";
    $db->exec($sql3);
    echo "<p class='success'>✅ Columns equipment_id and quantity set to nullable!</p>";
    echo "</div>";

    // ============================================
    // STEP 3: Migrate existing data
    // ============================================
    echo "<div class='step'>";
    echo "<h3>Step 3: Migrating existing borrowing data...</h3>";

    // Count existing borrowings
    $count = $db->query("SELECT COUNT(*) FROM borrowings WHERE equipment_id IS NOT NULL AND is_multi_item = 0")->fetchColumn();

    if ($count > 0) {
        echo "<p>Found <strong>{$count}</strong> borrowings to migrate...</p>";

        $sql4 = "INSERT INTO borrowing_items (borrowing_id, equipment_id, quantity, created_at)
                 SELECT id, equipment_id, quantity, created_at
                 FROM borrowings
                 WHERE equipment_id IS NOT NULL 
                 AND quantity IS NOT NULL
                 AND is_multi_item = 0";
        $db->exec($sql4);

        // Mark as migrated
        $sql5 = "UPDATE borrowings SET is_multi_item = 1 WHERE equipment_id IS NOT NULL";
        $db->exec($sql5);

        echo "<p class='success'>✅ Migrated {$count} borrowing records to borrowing_items table!</p>";
    } else {
        echo "<p class='info'>ℹ️ No data to migrate (all borrowings already migrated or is_multi_item = 1)</p>";
    }
    echo "</div>";

    // ============================================
    // STEP 4: Verification
    // ============================================
    echo "<div class='step'>";
    echo "<h3>Step 4: Verification</h3>";

    $totalItems = $db->query("SELECT COUNT(*) FROM borrowing_items")->fetchColumn();
    $multiBorrowings = $db->query("SELECT COUNT(*) FROM borrowings WHERE is_multi_item = 1")->fetchColumn();

    echo "<ul>";
    echo "<li>Total borrowing items: <strong>{$totalItems}</strong></li>";
    echo "<li>Multi-item borrowings: <strong>{$multiBorrowings}</strong></li>";
    echo "</ul>";

    // Show sample data
    $sample = $db->query("
        SELECT b.id, u.full_name, 
               GROUP_CONCAT(CONCAT(e.name, ' (x', bi.quantity, ')') SEPARATOR ', ') as items
        FROM borrowings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN borrowing_items bi ON b.id = bi.borrowing_id
        LEFT JOIN equipment e ON bi.equipment_id = e.id
        WHERE b.is_multi_item = 1
        GROUP BY b.id
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($sample)) {
        echo "<h4>Sample Multi-Item Borrowings:</h4>";
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>User</th><th>Items</th></tr>";
        foreach ($sample as $row) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>{$row['full_name']}</td>";
            echo "<td>{$row['items']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    echo "</div>";

    $db->commit();

    echo "<div class='success'>";
    echo "<h2>🎉 Migration Completed Successfully!</h2>";
    echo "<p>Next steps:</p>";
    echo "<ul>";
    echo "<li>✅ Database structure updated</li>";
    echo "<li>✅ Existing data migrated</li>";
    echo "<li>⏭️ Now you can use multi-item borrowing feature</li>";
    echo "</ul>";
    echo "</div>";

    echo "<p style='text-align: center; margin-top: 30px;'>";
    echo "<a href='public/user/borrowings.php' style='background: #ff7300; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Go to Borrowings Page →</a>";
    echo "</p>";

} catch (Exception $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    echo "<div class='error'>";
    echo "<h3>❌ Migration Failed!</h3>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}

echo "</div></body></html>";
?>