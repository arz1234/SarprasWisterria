<?php
/**
 * Debug Code Generator
 * Test generate code step by step
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Debug Code Generator</h1>";
echo "<hr>";

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/helpers/ItemCodeGenerator.php';

try {
    $db = getDB();
    echo "<h2>✅ Step 1: Database Connected</h2>";

    // Check categories
    echo "<h2>Step 2: Check Categories & Prefix</h2>";
    $stmt = $db->query("SELECT id, name, prefix FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Name</th><th>Prefix</th><th>Status</th></tr>";
    foreach ($categories as $cat) {
        $status = empty($cat['prefix']) ? '❌ NO PREFIX' : '✅ OK';
        echo "<tr><td>{$cat['id']}</td><td>{$cat['name']}</td><td><strong>{$cat['prefix']}</strong></td><td>$status</td></tr>";
    }
    echo "</table>";

    // Test generate for each category
    echo "<h2>Step 3: Test Generate Code for Each Category</h2>";
    $generator = new ItemCodeGenerator();

    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Category</th><th>Generated Code</th><th>Status</th><th>Error</th></tr>";

    foreach ($categories as $cat) {
        try {
            $code = $generator->generateItemCode($cat['id']);

            if ($code) {
                echo "<tr style='background: #d4edda;'>";
                echo "<td>{$cat['name']}</td>";
                echo "<td><strong style='font-size: 18px; color: green;'>{$code}</strong></td>";
                echo "<td>✅ SUCCESS</td>";
                echo "<td>-</td>";
                echo "</tr>";
            } else {
                echo "<tr style='background: #f8d7da;'>";
                echo "<td>{$cat['name']}</td>";
                echo "<td>-</td>";
                echo "<td>❌ FAILED</td>";
                echo "<td>Generate returned NULL</td>";
                echo "</tr>";
            }
        } catch (Exception $e) {
            echo "<tr style='background: #f8d7da;'>";
            echo "<td>{$cat['name']}</td>";
            echo "<td>-</td>";
            echo "<td>❌ ERROR</td>";
            echo "<td>{$e->getMessage()}</td>";
            echo "</tr>";
        }
    }
    echo "</table>";

    // Check existing equipment codes
    echo "<h2>Step 4: Existing Equipment Codes (Last 10)</h2>";
    $stmt = $db->query("SELECT code, name FROM equipment ORDER BY created_at DESC LIMIT 10");
    $equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($equipment) > 0) {
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Code</th><th>Name</th></tr>";
        foreach ($equipment as $eq) {
            echo "<tr><td><strong>{$eq['code']}</strong></td><td>{$eq['name']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No equipment found in database.</p>";
    }

    echo "<hr>";
    echo "<h2>✅ Debug Completed Successfully!</h2>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border-left: 4px solid red;'>";
    echo "<h2>❌ Fatal Error</h2>";
    echo "<p><strong>Error:</strong> {$e->getMessage()}</p>";
    echo "<p><strong>File:</strong> {$e->getFile()}</p>";
    echo "<p><strong>Line:</strong> {$e->getLine()}</p>";
    echo "<pre>{$e->getTraceAsString()}</pre>";
    echo "</div>";
}
?>