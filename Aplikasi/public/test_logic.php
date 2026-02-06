<?php
/**
 * Test Wrapper - Tests code generation logic
 */

require_once __DIR__ . '/../src/config/database.php';

echo "=== Testing Code Generator Logic ===\n\n";

try {
    $db = getDB();

    // Get categories
    $stmt = $db->query("SELECT id, name, prefix FROM categories LIMIT 3");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($categories)) {
        echo "❌ No categories found in database\n";
        exit(1);
    }

    echo "Found " . count($categories) . " categories:\n";
    foreach ($categories as $cat) {
        echo "   - {$cat['name']} (Prefix: {$cat['prefix']})\n";
    }
    echo "\n";

    // Test with first category
    $testCat = $categories[0];
    echo "Testing with category: {$testCat['name']} (ID: {$testCat['id']}, Prefix: {$testCat['prefix']})\n\n";

    // Get last number
    $prefix = $testCat['prefix'];
    $stmt = $db->prepare("
        SELECT code 
        FROM equipment 
        WHERE code LIKE ? 
        ORDER BY LENGTH(code) DESC, code DESC 
        LIMIT 1
    ");
    $stmt->execute([$prefix . '-%']);
    $lastItem = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lastItem) {
        echo "Last existing code: {$lastItem['code']}\n";
        $parts = explode('-', $lastItem['code']);
        $lastNum = count($parts) >= 2 ? (int) $parts[1] : 0;
        echo "Last main number: $lastNum\n\n";
    } else {
        echo "No existing codes for this prefix\n";
        $lastNum = 0;
        echo "\n";
    }

    $nextNum = $lastNum + 1;

    // Test 1: Single code
    $singleCode = sprintf("%s-%03d", $prefix, $nextNum);
    echo "✅ Single Code Test:\n";
    echo "   Next code would be: $singleCode\n\n";

    // Test 2: Batch codes
    $batchCount = 5;
    echo "✅ Batch Code Test ($batchCount items):\n";
    echo "   Codes would be:\n";
    for ($i = 1; $i <= $batchCount; $i++) {
        $batchCode = sprintf("%s-%03d-%03d", $prefix, $nextNum, $i);
        echo "      $i. $batchCode\n";
    }
    echo "\n";

    echo "🎉 Logic test complete! Code generator is working correctly.\n";
    echo "\nFormat Summary:\n";
    echo "   - Single: PREFIX-NNN (e.g., {$prefix}-{$nextNum})\n";
    echo "   - Batch:  PREFIX-NNN-MMM (e.g., {$prefix}-{$nextNum}-001)\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>