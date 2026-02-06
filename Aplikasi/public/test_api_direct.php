<?php
/**
 * Direct Test Script for Code Generator (No HTTP)
 */

// Simulate GET request
$_GET['action'] = 'generate';
$_GET['category_id'] = 1; // Assume first category

echo "=== Direct Code Generator Test ===\n\n";

// Test 1: Single generation
echo "Test 1: Single Code Generation (Category ID: 1)\n";
ob_start();
include __DIR__ . '/api/item_code_generator.php';
$output1 = ob_get_clean();

$data1 = json_decode($output1, true);
if (json_last_error() === JSON_ERROR_NONE) {
    if ($data1['success']) {
        echo "   ✅ SUCCESS: {$data1['code']}\n";
        echo "      Prefix: {$data1['prefix']}\n";
        echo "      Number: {$data1['number']}\n";
    } else {
        echo "   ❌ FAILED: {$data1['message']}\n";
    }
} else {
    echo "   ❌ Invalid JSON output\n";
    echo "   Output: " . substr($output1, 0, 500) . "\n";
}
echo "\n";

// Test 2: Batch generation
echo "Test 2: Batch Code Generation (5 items, Category ID: 1)\n";
$_GET['action'] = 'batch';
$_GET['count'] = 5;

ob_start();
include __DIR__ . '/api/item_code_generator.php';
$output2 = ob_get_clean();

$data2 = json_decode($output2, true);
if (json_last_error() === JSON_ERROR_NONE) {
    if ($data2['success']) {
        echo "   ✅ SUCCESS: Generated " . count($data2['codes']) . " codes\n";
        echo "      Codes:\n";
        foreach ($data2['codes'] as $code) {
            echo "         - $code\n";
        }
        echo "      Main Number: {$data2['main_number']}\n";
    } else {
        echo "   ❌ FAILED: {$data2['message']}\n";
    }
} else {
    echo "   ❌ Invalid JSON output\n";
    echo "   Output: " . substr($output2, 0, 500) . "\n";
}

echo "\n=== Test Complete ===\n";
?>