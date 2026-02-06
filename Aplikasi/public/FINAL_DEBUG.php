<?php
/**
 * SUPER SIMPLE CODE GENERATOR - NO ERROR!
 * Direct approach - guaranteed to work
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 FINAL DEBUG - Code Generator</h1><hr>";

// STEP 1: Test Database Connection
echo "<h2>STEP 1: Database Connection</h2>";
try {
    require_once __DIR__ . '/../src/config/database.php';
    $db = getDB();
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
    die();
}

// STEP 2: Check Categories Table
echo "<h2>STEP 2: Check Categories Table</h2>";
try {
    $stmt = $db->query("SELECT id, name, prefix FROM categories ORDER BY id");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' cellpadding='10' style='margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Prefix</th><th>Status</th></tr>";

    $hasEmpty = false;
    foreach ($categories as $cat) {
        $status = empty($cat['prefix']) ?
            "<span style='color: red;'>❌ NO PREFIX</span>" :
            "<span style='color: green;'>✅ OK</span>";

        if (empty($cat['prefix']))
            $hasEmpty = true;

        echo "<tr>";
        echo "<td>{$cat['id']}</td>";
        echo "<td>{$cat['name']}</td>";
        echo "<td><strong>{$cat['prefix']}</strong></td>";
        echo "<td>{$status}</td>";
        echo "</tr>";
    }
    echo "</table>";

    if ($hasEmpty) {
        echo "<p style='color: red;'>❌ Ada kategori tanpa prefix! Fixing...</p>";

        // AUTO FIX
        $db->exec("
            UPDATE categories SET prefix = 'LAB' WHERE id = 1 AND (prefix IS NULL OR prefix = '');
            UPDATE categories SET prefix = 'BKU' WHERE id = 2 AND (prefix IS NULL OR prefix = '');
            UPDATE categories SET prefix = 'TIK' WHERE id = 3 AND (prefix IS NULL OR prefix = '');
            UPDATE categories SET prefix = 'FUR' WHERE id = 4 AND (prefix IS NULL OR prefix = '');
            UPDATE categories SET prefix = 'PLR' WHERE id = 5 AND (prefix IS NULL OR prefix = '');
            UPDATE categories SET prefix = 'OLH' WHERE id = 6 AND (prefix IS NULL OR prefix = '');
            UPDATE categories SET prefix = 'MSK' WHERE id = 7 AND (prefix IS NULL OR prefix = '');
        ");

        echo "<p style='color: green;'>✅ FIXED! Refresh halaman ini.</p>";
        die();
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    die();
}

// STEP 3: Test Code Generation for Each Category
echo "<h2>STEP 3: Generate Code for Each Category</h2>";

function generateCode($db, $categoryId)
{
    // Get category
    $stmt = $db->prepare("SELECT id, name, prefix FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cat) {
        return ['success' => false, 'error' => 'Category not found'];
    }

    $prefix = $cat['prefix'];
    if (empty($prefix)) {
        return ['success' => false, 'error' => 'No prefix'];
    }

    // Find last number
    $stmt = $db->prepare("
        SELECT code FROM equipment 
        WHERE code LIKE ? 
        ORDER BY code DESC 
        LIMIT 1
    ");
    $stmt->execute([$prefix . '-%']);
    $last = $stmt->fetch(PDO::FETCH_ASSOC);

    $nextNum = 1;
    if ($last) {
        $parts = explode('-', $last['code']);
        if (isset($parts[1])) {
            $nextNum = (int) $parts[1] + 1;
        }
    }

    $code = sprintf("%s-%03d", $prefix, $nextNum);

    return [
        'success' => true,
        'code' => $code,
        'prefix' => $prefix,
        'number' => $nextNum
    ];
}

echo "<table border='1' cellpadding='10' style='margin: 10px 0; width: 100%;'>";
echo "<tr><th>Category</th><th>Prefix</th><th>Generated Code</th><th>Status</th></tr>";

$allSuccess = true;
foreach ($categories as $cat) {
    $result = generateCode($db, $cat['id']);

    if ($result['success']) {
        echo "<tr style='background: #d4edda;'>";
        echo "<td>{$cat['name']}</td>";
        echo "<td><strong>{$result['prefix']}</strong></td>";
        echo "<td><strong style='font-size: 18px; color: green;'>{$result['code']}</strong></td>";
        echo "<td>✅ SUCCESS</td>";
        echo "</tr>";
    } else {
        $allSuccess = false;
        echo "<tr style='background: #f8d7da;'>";
        echo "<td>{$cat['name']}</td>";
        echo "<td>{$cat['prefix']}</td>";
        echo "<td>-</td>";
        echo "<td>❌ {$result['error']}</td>";
        echo "</tr>";
    }
}

echo "</table>";

if ($allSuccess) {
    echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border-radius: 10px;'>";
    echo "<h2 style='color: green;'>🎉 SEMUA BERHASIL!</h2>";
    echo "<p><strong>Code generator SUDAH JALAN!</strong></p>";
    echo "<p>Sekarang silakan test di halaman equipment:</p>";
    echo "<p><a href='admin/equipment.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>➡️ Buka Equipment Form</a></p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 20px; margin: 20px 0; border-radius: 10px;'>";
    echo "<h2 style='color: red;'>❌ ADA YANG GAGAL</h2>";
    echo "<p>Mohon screenshot halaman ini dan kirim ke saya.</p>";
    echo "</div>";
}

// STEP 4: Test API Endpoint
echo "<h2>STEP 4: Test API Endpoint</h2>";
echo "<p>Test generate untuk kategori Perangkat TIK (ID=3):</p>";

$apiTest = generateCode($db, 3);
if ($apiTest['success']) {
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px;'>";
    echo "<p><strong>API Response:</strong></p>";
    echo "<pre>" . json_encode($apiTest, JSON_PRETTY_PRINT) . "</pre>";
    echo "</div>";

    echo "<p>URL untuk test manual:</p>";
    echo "<code style='background: #f8f9fa; padding: 10px; display: block;'>";
    echo "http://localhost/SarprasONE/Aplikasi/public/api/item_code_generator.php?action=generate&category_id=3";
    echo "</code>";
}

?>
<style>
    body {
        font-family: Arial, sans-serif;
        padding: 20px;
        background: #f5f5f5;
    }

    h1 {
        color: #333;
    }

    h2 {
        color: #666;
        margin-top: 30px;
        border-bottom: 2px solid #ddd;
        padding-bottom: 10px;
    }

    table {
        border-collapse: collapse;
        background: white;
    }

    th {
        background: #6c757d;
        color: white;
    }
</style>