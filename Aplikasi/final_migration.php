<?php
/**
 * Final Migration Fix - Multi-Item Borrowing
 */

require_once __DIR__ . '/src/config/database.php';

header('Content-Type: text/html; charset=UTF-8');
echo "\u003chtml\u003e\u003chead\u003e\u003cmeta charset='UTF-8'\u003e\u003ctitle\u003eFinal Migration\u003c/title\u003e";
echo "\u003cstyle\u003e
    body { font-family: sans-serif; padding: 40px; background: #f5f5f5; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; }
    .success { background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; }
\u003c/style\u003e\u003c/head\u003e\u003cbody\u003e";

echo "\u003cdiv class='container'\u003e";
echo "\u003ch1\u003e🔧 Final Multi-Item Migration\u003c/h1\u003e";

try {
    $db = getDB();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "\u003cp\u003e✅ Checking migration status...\u003c/p\u003e";

    // Step 1: Add quantity column to borrowing_items if not exists
    $hasQuantity = $db->query("SHOW COLUMNS FROM borrowing_items LIKE 'quantity'")->fetch();
    if (!$hasQuantity) {
        echo "\u003cp\u003eAdding quantity column to borrowing_items...\u003c/p\u003e";
        $db->exec("ALTER TABLE borrowing_items ADD COLUMN quantity INT NOT NULL DEFAULT 1 AFTER equipment_item_id");
        echo "\u003cp class='success'\u003e✅ Added quantity column\u003c/p\u003e";
    } else {
        echo "\u003cp class='info'\u003eℹ️ Quantity column already exists\u003c/p\u003e";
    }

    // Step 2: Make is_multi_item default 0
    $hasMultiItem = $db->query("SHOW COLUMNS FROM borrowings LIKE 'is_multi_item'")->fetch();
    if (!$hasMultiItem) {
        echo "\u003cp\u003eAdding is_multi_item column...\u003c/p\u003e";
        $db->exec("ALTER TABLE borrowings ADD COLUMN is_multi_item TINYINT(1) DEFAULT 0");
        echo "\u003cp class='success'\u003e✅ Added is_multi_item column\u003c/p\u003e";
    } else {
        echo "\u003cp class='info'\u003eℹ️ is_multi_item column already exists\u003c/p\u003e";
    }

    // Step 3: Migrate existing borrowings
    // Find borrowings that have equipment_id but no entries in borrowing_items yet
    $stmt = $db->prepare("
        SELECT b.id, b.equipment_id, b.equipment_item_id, b.quantity, b.created_at
        FROM borrowings b
        WHERE (b.equipment_id IS NOT NULL OR b.equipment_item_id IS NOT NULL)
        AND b.id NOT IN (SELECT borrowing_id FROM borrowing_items)
        AND (b.is_multi_item = 0 OR b.is_multi_item IS NULL)
    ");
    $stmt->execute();
    $toMigrate = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $migrated = 0;
    echo "\u003cp\u003eFound \u003cstrong\u003e" . count($toMigrate) . "\u003c/strong\u003e borrowings to migrate...\u003c/p\u003e";

    foreach ($toMigrate as $b) {
        // Determine which ID to use (prefer equipment_item_id, fallback to equipment_id)
        $itemId = $b['equipment_item_id'] ?? $b['equipment_id'];
        $qty = $b['quantity'] ?? 1;

        if ($itemId) {
            $insert = $db->prepare("
                INSERT INTO borrowing_items (borrowing_id, equipment_item_id, quantity, created_at)
                VALUES (?, ?, ?, ?)
            ");
            $insert->execute([$b['id'], $itemId, $qty, $b['created_at']]);

            // Mark as migrated
            $update = $db->prepare("UPDATE borrowings SET is_multi_item = 1 WHERE id = ?");
            $update->execute([$b['id']]);

            $migrated++;
        }
    }

    echo "\u003cp class='success'\u003e✅ Migrated \u003cstrong\u003e$migrated\u003c/strong\u003e borrowings to multi-item format!\u003c/p\u003e";

    // Verification
    $totalBorrowings = $db->query("SELECT COUNT(*) FROM borrowings")->fetchColumn();
    $totalItems = $db->query("SELECT COUNT(*) FROM borrowing_items")->fetchColumn();
    $multiCount = $db->query("SELECT COUNT(*) FROM borrowings WHERE is_multi_item = 1")->fetchColumn();

    echo "\u003cdiv class='success'\u003e";
    echo "\u003ch2\u003e✅ Migration Complete!\u003c/h2\u003e";
    echo "\u003cul\u003e";
    echo "\u003cli\u003eTotal borrowings: \u003cstrong\u003e$totalBorrowings\u003c/strong\u003e\u003c/li\u003e";
    echo "\u003cli\u003eTotal borrowing items: \u003cstrong\u003e$totalItems\u003c/strong\u003e\u003c/li\u003e";
    echo "\u003cli\u003eMulti-item borrowings: \u003cstrong\u003e$multiCount\u003c/strong\u003e\u003c/li\u003e";
    echo "\u003c/ul\u003e";
    echo "\u003cp\u003e\u003cstrong\u003eReady to use multi-item borrowing feature!\u003c/strong\u003e\u003c/p\u003e";
    echo "\u003c/div\u003e";

} catch (Exception $e) {
    echo "\u003cdiv class='error'\u003e❌ Error: " . $e->getMessage() . "\u003c/div\u003e";
}

echo "\u003c/div\u003e\u003c/body\u003e\u003c/html\u003e";
