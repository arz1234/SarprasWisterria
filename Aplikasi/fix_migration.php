<?php
/**
 * Quick Fix: Complete Multi-Item Migration
 * Run this once via PHP CLI or browser
 */

require_once __DIR__ . '/src/config/database.php';

header('Content-Type: text/html; charset=UTF-8');
echo "\u003chtml\u003e\u003chead\u003e\u003cmeta charset='UTF-8'\u003e\u003ctitle\u003eQuick Migration Fix\u003c/title\u003e";
echo "\u003cstyle\u003e
    body { font-family: sans-serif; padding: 40px; background: #f5f5f5; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    h1 { color: #ff7300; }
    .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
\u003c/style\u003e\u003c/head\u003e\u003cbody\u003e";

echo "\u003cdiv class='container'\u003e";
echo "\u003ch1\u003e🔧 Quick Migration Fix\u003c/h1\u003e";

try {
    $db = getDB();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "\u003cdiv class='info'\u003eStarting migration check...\u003c/div\u003e";

    // Check if is_multi_item column exists
    $hasColumn = $db->query("SHOW COLUMNS FROM borrowings LIKE 'is_multi_item'")->fetch();

    if (!$hasColumn) {
        echo "\u003cp\u003eAdding is_multi_item column...\u003c/p\u003e";
        $db->exec("ALTER TABLE borrowings ADD COLUMN is_multi_item TINYINT(1) DEFAULT 0 COMMENT '1 if using borrowing_items table'");
        echo "\u003cp class='success'\u003e✅ Column added!\u003c/p\u003e";
    } else {
        echo "\u003cp class='info'\u003eℹ️ Column is_multi_item already exists\u003c/p\u003e";
    }

    // Make equipment_id and quantity nullable (if not already)
    try {
        $db->exec("ALTER TABLE borrowings 
                   MODIFY COLUMN equipment_id INT NULL,
                   MODIFY COLUMN quantity INT NULL");
        echo "\u003cp class='success'\u003e✅ Columns set to nullable\u003c/p\u003e";
    } catch (Exception $e) {
        echo "\u003cp class='info'\u003eℹ️ Columns might already be nullable or error: " . $e->getMessage() . "\u003c/p\u003e";
    }

    // Count borrowings that need migration
    $count = $db->query("SELECT COUNT(*) FROM borrowings WHERE equipment_id IS NOT NULL AND (is_multi_item = 0 OR is_multi_item IS NULL)")->fetchColumn();

    if ($count > 0) {
        echo "\u003cp\u003eFound \u003cstrong\u003e{$count}\u003c/strong\u003e borrowings to migrate...\u003c/p\u003e";

        // Get borrowings to migrate
        $stmt = $db->query("SELECT id, equipment_id, quantity, created_at 
                            FROM borrowings 
                            WHERE equipment_id IS NOT NULL 
                            AND quantity IS NOT NULL 
                            AND (is_multi_item = 0 OR is_multi_item IS NULL)");
        $borrowings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $migrated = 0;
        $skipped = 0;

        foreach ($borrowings as $b) {
            // Check if already exists in borrowing_items
            $exists = $db->prepare("SELECT COUNT(*) FROM borrowing_items WHERE borrowing_id = ?");
            $exists->execute([$b['id']]);

            if ($exists->fetchColumn() == 0) {
                // Insert into borrowing_items
                $insert = $db->prepare("INSERT INTO borrowing_items (borrowing_id, equipment_id, quantity, created_at) 
                                       VALUES (?, ?, ?, ?)");
                $insert->execute([$b['id'], $b['equipment_id'], $b['quantity'], $b['created_at']]);
                $migrated++;
            } else {
                $skipped++;
            }

            // Mark as migrated
            $update = $db->prepare("UPDATE borrowings SET is_multi_item = 1 WHERE id = ?");
            $update->execute([$b['id']]);
        }

        echo "\u003cp class='success'\u003e✅ Migrated \u003cstrong\u003e{$migrated}\u003c/strong\u003e records\u003c/p\u003e";
        if ($skipped > 0) {
            echo "\u003cp class='info'\u003eℹ️ Skipped \u003cstrong\u003e{$skipped}\u003c/strong\u003e records (already migrated)\u003c/p\u003e";
        }
    } else {
        echo "\u003cp class='info'\u003eℹ️ No borrowings need migration\u003c/p\u003e";
    }

    // Verification
    $totalItems = $db->query("SELECT COUNT(*) FROM borrowing_items")->fetchColumn();
    $multiBorrowings = $db->query("SELECT COUNT(*) FROM borrowings WHERE is_multi_item = 1")->fetchColumn();

    echo "\u003cdiv class='success'\u003e";
    echo "\u003ch2\u003e✅ Migration Complete!\u003c/h2\u003e";
    echo "\u003cul\u003e";
    echo "\u003cli\u003eTotal borrowing items: \u003cstrong\u003e{$totalItems}\u003c/strong\u003e\u003c/li\u003e";
    echo "\u003cli\u003eMulti-item borrowings: \u003cstrong\u003e{$multiBorrowings}\u003c/strong\u003e\u003c/li\u003e";
    echo "\u003c/ul\u003e";
    echo "\u003c/div\u003e";

} catch (Exception $e) {
    echo "\u003cdiv class='error'\u003e";
    echo "\u003ch3\u003e❌ Error!\u003c/h3\u003e";
    echo "\u003cp\u003e" . $e->getMessage() . "\u003c/p\u003e";
    echo "\u003c/div\u003e";
}

echo "\u003c/div\u003e\u003c/body\u003e\u003c/html\u003e";
