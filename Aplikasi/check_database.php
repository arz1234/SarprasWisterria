<?php
/**
 * Quick Database Check - Verify users table structure
 */

require_once __DIR__ . '/src/config/database.php';

echo "<h2>Database Structure Verification</h2>";
echo "<pre>";

try {
    $db = getDB();

    echo "================================\n";
    echo "USERS TABLE STRUCTURE\n";
    echo "================================\n\n";

    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    printf(
        "%-20s | %-30s | %-5s | %-4s | %s\n",
        "Field",
        "Type",
        "Null",
        "Key",
        "Default"
    );
    echo str_repeat("-", 100) . "\n";

    foreach ($columns as $col) {
        printf(
            "%-20s | %-30s | %-5s | %-4s | %s\n",
            $col['Field'],
            $col['Type'],
            $col['Null'],
            $col['Key'],
            $col['Default'] ?? 'NULL'
        );
    }

    echo "\n================================\n";
    echo "REQUIRED COLUMNS CHECK\n";
    echo "================================\n\n";

    $requiredCols = ['nis', 'username', 'full_name', 'email', 'password', 'role', 'class_name', 'phone', 'address', 'is_active'];
    $existingCols = array_column($columns, 'Field');

    foreach ($requiredCols as $req) {
        $exists = in_array($req, $existingCols);
        echo ($exists ? "✓" : "✗") . " {$req}\n";
    }

    echo "\n================================\n";
    echo "SAMPLE INSERT TEST\n";
    echo "================================\n\n";

    $testData = [
        'nis' => 'TEST123',
        'username' => 'test_user_' . time(),
        'full_name' => 'Test User',
        'email' => 'test@test.com',
        'password' => password_hash('test123', PASSWORD_BCRYPT),
        'role' => 'user',
        'class_name' => 'XII RPL 1',
        'phone' => '08123456789',
        'address' => 'Test Address',
        'is_active' => 1
    ];

    $sql = "INSERT INTO users (nis, username, full_name, email, password, role, class_name, phone, address, is_active, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $db->prepare($sql);
    $result = $stmt->execute([
        $testData['nis'],
        $testData['username'],
        $testData['full_name'],
        $testData['email'],
        $testData['password'],
        $testData['role'],
        $testData['class_name'],
        $testData['phone'],
        $testData['address'],
        $testData['is_active']
    ]);

    if ($result) {
        $insertId = $db->lastInsertId();
        echo "✓ Test insert SUCCESS! (ID: {$insertId})\n";

        // Clean up test data
        $db->exec("DELETE FROM users WHERE id = {$insertId}");
        echo "✓ Test data cleaned up\n\n";

        echo "<strong style='color: green; font-size: 18px;'>✓ DATABASE IS READY FOR CSV IMPORT!</strong>\n\n";
        echo "Next steps:\n";
        echo "1. Go to: <a href='/SarprasONE/Aplikasi/public/admin/import_students.php'>Import Students Page</a>\n";
        echo "2. Upload your CSV file\n";
        echo "3. Import should work without errors!\n";
    } else {
        echo "✗ Test insert failed\n";
    }

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n\n";
    echo "This might indicate that there's still an issue.\n";
    echo "Please provide this error message for further debugging.\n";
}

echo "</pre>";
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Database Check - SarprasONE</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            background: #f5f5f5;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        h2 {
            color: #ff7300;
            border-bottom: 3px solid #ff7300;
            padding-bottom: 10px;
        }

        pre {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            line-height: 1.6;
        }

        a {
            color: #ff7300;
            text-decoration: none;
            font-weight: bold;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
</body>

</html>