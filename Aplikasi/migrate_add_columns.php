<?php
/**
 * Database Migration Script - Add NIS and Class Columns
 * SarprasONE - CSV Import Enhancement
 * 
 * CARA PAKAI: 
 * Akses file ini via browser: http://localhost/SarprasONE/Aplikasi/migrate_add_columns.php
 */

require_once __DIR__ . '/src/config/database.php';

// Security: Only run in development
if ($_SERVER['SERVER_NAME'] !== 'localhost' && $_SERVER['SERVER_NAME'] !== '127.0.0.1') {
    die('Migration only allowed on localhost!');
}

echo "<h1>Database Migration - Add NIS & Class Columns</h1>";
echo "<pre>";

try {
    $db = getDB();

    echo "================================\n";
    echo "Starting Migration...\n";
    echo "================================\n\n";

    // Check if columns already exist
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $hasNIS = in_array('nis', $columns);
    $hasClassName = in_array('class_name', $columns);

    echo "Current columns check:\n";
    echo "- NIS column exists: " . ($hasNIS ? "YES ✓" : "NO ✗") . "\n";
    echo "- class_name column exists: " . ($hasClassName ? "YES ✓" : "NO ✗") . "\n\n";

    // Add NIS column if not exists
    if (!$hasNIS) {
        echo "Adding NIS column...\n";
        $db->exec("ALTER TABLE users ADD COLUMN nis VARCHAR(50) AFTER nip");
        $db->exec("ALTER TABLE users ADD INDEX idx_nis (nis)");
        echo "✓ NIS column added successfully!\n\n";
    } else {
        echo "⊘ NIS column already exists, skipping...\n\n";
    }

    // Add class_name column if not exists
    if (!$hasClassName) {
        echo "Adding class_name column...\n";
        $db->exec("ALTER TABLE users ADD COLUMN class_name VARCHAR(100) AFTER address");
        echo "✓ class_name column added successfully!\n\n";
    } else {
        echo "⊘ class_name column already exists, skipping...\n\n";
    }

    // Check current role enum values
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'role'");
    $roleColumn = $stmt->fetch(PDO::FETCH_ASSOC);

    echo "Checking role enum values...\n";
    echo "Current role type: " . $roleColumn['Type'] . "\n";

    // Update role enum to include 'teacher' if not exists
    if (strpos($roleColumn['Type'], 'teacher') === false) {
        echo "Adding 'teacher' to role enum...\n";
        $db->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'operator', 'user', 'teacher') NOT NULL DEFAULT 'user'");
        echo "✓ Role enum updated successfully!\n\n";
    } else {
        echo "⊘ 'teacher' role already exists, skipping...\n\n";
    }

    // Verify migration
    echo "================================\n";
    echo "Verifying Migration...\n";
    echo "================================\n\n";

    $stmt = $db->query("DESCRIBE users");
    $allColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Updated users table structure:\n";
    echo "Field | Type | Null | Key | Default\n";
    echo "------|------|------|-----|--------\n";

    foreach ($allColumns as $col) {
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
    echo "Migration Completed Successfully! ✓\n";
    echo "================================\n\n";

    echo "<strong style='color: green; font-size: 18px;'>✓ Database is now ready for CSV import!</strong>\n\n";
    echo "You can now:\n";
    echo "1. Go to Import Students page: <a href='/SarprasONE/Aplikasi/public/admin/import_students.php'>Click Here</a>\n";
    echo "2. Upload your CSV file\n";
    echo "3. Import students successfully!\n\n";

    echo "<hr>\n";
    echo "<strong>Note:</strong> You can safely delete this migration file after running it.\n";
    echo "File location: " . __FILE__ . "\n";

} catch (PDOException $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString();
}

echo "</pre>";
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Database Migration - SarprasONE</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            background: #f5f5f5;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        h1 {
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

        hr {
            border: none;
            border-top: 2px solid #444;
            margin: 20px 0;
        }
    </style>
</head>

<body>
</body>

</html>