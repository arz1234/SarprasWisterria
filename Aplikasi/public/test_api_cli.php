<?php
/**
 * Quick Test Script for Code Generator API
 */

// Suppress display errors, capture them
error_reporting(E_ALL);
ini_set('display_errors', 0);

echo "=== Testing Item Code Generator API ===\n\n";

// Test 1: Get categories first
echo "1. Testing get_categories.php:\n";
$url1 = "http://localhost/SarprasONE/Aplikasi/public/api/get_categories.php";
$response1 = @file_get_contents($url1);

if ($response1 === false) {
    echo "   ❌ Failed to connect to API\n\n";
    exit(1);
}

$categories = json_decode($response1, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo "   ❌ Invalid JSON response\n";
    echo "   Response: " . substr($response1, 0, 200) . "\n\n";
    exit(1);
}

echo "   ✅ Found " . count($categories) . " categories\n";
foreach ($categories as $cat) {
    echo "      - {$cat['name']} (ID: {$cat['id']}, Prefix: {$cat['prefix']})\n";
}
echo "\n";

// Test 2: Generate single code
if (count($categories) > 0) {
    $firstCat = $categories[0];
    echo "2. Testing SINGLE code generation for '{$firstCat['name']}' (ID: {$firstCat['id']}):\n";

    $url2 = "http://localhost/SarprasONE/Aplikasi/public/api/item_code_generator.php?action=generate&category_id=" . $firstCat['id'];
    $response2 = @file_get_contents($url2);

    if ($response2 === false) {
        echo "   ❌ Failed to call API\n\n";
    } else {
        $data2 = json_decode($response2, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "   ❌ Invalid JSON response\n";
            echo "   Raw response: " . substr($response2, 0, 500) . "\n\n";
        } else {
            if ($data2['success']) {
                echo "   ✅ SUCCESS!\n";
                echo "      Generated Code: {$data2['code']}\n";
                echo "      Prefix: {$data2['prefix']}\n";
                echo "      Number: {$data2['number']}\n";
            } else {
                echo "   ❌ FAILED\n";
                echo "      Message: {$data2['message']}\n";
            }
        }
    }
    echo "\n";

    // Test 3: Generate batch codes
    echo "3. Testing BATCH code generation (5 items) for '{$firstCat['name']}':\n";

    $url3 = "http://localhost/SarprasONE/Aplikasi/public/api/item_code_generator.php?action=batch&category_id=" . $firstCat['id'] . "&count=5";
    $response3 = @file_get_contents($url3);

    if ($response3 === false) {
        echo "   ❌ Failed to call API\n\n";
    } else {
        $data3 = json_decode($response3, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "   ❌ Invalid JSON response\n";
            echo "   Raw response: " . substr($response3, 0, 500) . "\n\n";
        } else {
            if ($data3['success']) {
                echo "   ✅ SUCCESS!\n";
                echo "      Generated Codes:\n";
                foreach ($data3['codes'] as $code) {
                    echo "         - $code\n";
                }
                echo "      Prefix: {$data3['prefix']}\n";
                echo "      Main Number: {$data3['main_number']}\n";
            } else {
                echo "   ❌ FAILED\n";
                echo "      Message: {$data3['message']}\n";
            }
        }
    }
    echo "\n";
}

// Test 4: Test all categories
echo "4. Testing all categories:\n";
$successCount = 0;
$failCount = 0;

foreach ($categories as $cat) {
    $url = "http://localhost/SarprasONE/Aplikasi/public/api/item_code_generator.php?action=generate&category_id=" . $cat['id'];
    $response = @file_get_contents($url);

    if ($response === false) {
        echo "   ❌ {$cat['name']}: Failed to connect\n";
        $failCount++;
        continue;
    }

    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "   ❌ {$cat['name']}: Invalid JSON\n";
        $failCount++;
        continue;
    }

    if ($data['success']) {
        echo "   ✅ {$cat['name']}: {$data['code']}\n";
        $successCount++;
    } else {
        echo "   ❌ {$cat['name']}: {$data['message']}\n";
        $failCount++;
    }
}

echo "\n=== Summary ===\n";
echo "Success: $successCount\n";
echo "Failed: $failCount\n";
echo "Total: " . ($successCount + $failCount) . "\n";

if ($failCount === 0) {
    echo "\n🎉 All tests passed!\n";
} else {
    echo "\n⚠️ Some tests failed. Please check the errors above.\n";
}
?>