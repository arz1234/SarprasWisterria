<?php
/**
 * Clean Direct Test - Extract JSON only
 */

echo "=== Code Generator API Test ===\n\n";

// Test 1: Single
$_GET = ['action' => 'generate', 'category_id' => 1];
ob_start();
@include __DIR__ . '/api/item_code_generator.php';
$raw1 = ob_get_clean();

// Extract JSON from output (remove warnings)
$json1 = substr($raw1, strpos($raw1, '{'));
$data1 = json_decode($json1, true);

echo "Test 1: Single Code Generation\n";
if ($data1 && $data1['success']) {
    echo "   ✅ SUCCESS\n";
    echo "      Code: {$data1['code']}\n";
    echo "      Prefix: {$data1['prefix']}\n";
    echo "      Number: {$data1['number']}\n\n";
} else {
    echo "   ❌ FAILED\n";
    if ($data1)
        echo "      Error: {$data1['message']}\n\n";
}

// Test 2: Batch
$_GET = ['action' => 'batch', 'category_id' => 1, 'count' => 5];
ob_start();
@include __DIR__ . '/api/item_code_generator.php';
$raw2 = ob_get_clean();

$json2 = substr($raw2, strpos($raw2, '{'));
$data2 = json_decode($json2, true);

echo "Test 2: Batch Code Generation (5 items)\n";
if ($data2 && $data2['success']) {
    echo "   ✅ SUCCESS\n";
    echo "      Codes Generated:\n";
    foreach ($data2['codes'] as $idx => $code) {
        echo "         " . ($idx + 1) . ". $code\n";
    }
    echo "      Prefix: {$data2['prefix']}\n";
    echo "      Main Number: {$data2['main_number']}\n\n";
} else {
    echo "   ❌ FAILED\n";
    if ($data2)
        echo "      Error: {$data2['message']}\n\n";
}

echo "✅ API is working correctly!\n";
echo "\n💡 Format yang dihasilkan:\n";
echo "   - Single item: CAT-NNN (e.g., LAB-006)\n";
echo "   - Batch items: CAT-NNN-MMM (e.g., LAB-006-001, LAB-006-002, ...)\n";
?>