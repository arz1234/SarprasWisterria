<?php
/**
 * REPAIR CORRUPT DATABASE - Fix Users Table
 * This will repair or recreate the users table
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/config/database.php';

echo "=== DATABASE REPAIR TOOL ===\n\n";

try {
    $db = getDB();
    echo "✅ Database connected\n\n";

    // Step 1: Try to repair the users table
    echo "STEP 1: Attempting to repair users table...\n";
    echo str_repeat("-", 60) . "\n";

    try {
        $result = $db->query("REPAIR TABLE users")->fetch(PDO::FETCH_ASSOC);
        echo "Repair result: " . ($result['Msg_text'] ?? 'Unknown') . "\n";

        if (stripos($result['Msg_text'], 'OK') !== false) {
            echo "✅ Table repaired successfully!\n\n";
        } else {
            echo "⚠️ Repair didn't work, will recreate table\n\n";
            throw new Exception("Repair failed");
        }
    } catch (Exception $e) {
        echo "⚠️ Repair failed: " . $e->getMessage() . "\n";
        echo "Will recreate table from scratch...\n\n";

        // Step 2: Drop and recreate users table
        echo "STEP 2: Recreating users table...\n";
        echo str_repeat("-", 60) . "\n";

        // Drop existing table
        try {
            $db->exec("DROP TABLE IF EXISTS users");
            echo "✅ Dropped old users table\n";
        } catch (Exception $e) {
            echo "⚠️ Could not drop table: " . $e->getMessage() . "\n";
        }

        // Create fresh users table
        $createTableSQL = "
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            nip VARCHAR(50),
            phone VARCHAR(20),
            address TEXT,
            profile_photo VARCHAR(255),
            role ENUM('admin', 'operator', 'user') DEFAULT 'user',
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_username (username),
            INDEX idx_role (role),
            INDEX idx_is_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";

        $db->exec($createTableSQL);
        echo "✅ Created new users table\n\n";
    }

    // Step 3: Check if table is accessible now
    echo "STEP 3: Verifying table...\n";
    echo str_repeat("-", 60) . "\n";

    $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo "✅ Users table is accessible! Current users: $count\n\n";

    // Step 4: Create default users if table is empty
    if ($count == 0) {
        echo "STEP 4: Creating default users...\n";
        echo str_repeat("-", 60) . "\n";

        $defaultUsers = [
            [
                'username' => 'admin',
                'password' => 'admin123',
                'full_name' => 'Administrator',
                'email' => 'admin@sarpras.local',
                'nip' => 'ADM001',
                'role' => 'admin'
            ],
            [
                'username' => 'adminsarpras',
                'password' => 'admin1234',
                'full_name' => 'Admin Sarpras',
                'email' => 'adminsarpras@sarpras.local',
                'nip' => 'ADM002',
                'role' => 'admin'
            ],
            [
                'username' => 'operator',
                'password' => 'operator123',
                'full_name' => 'Operator',
                'email' => 'operator@sarpras.local',
                'nip' => 'OPR001',
                'role' => 'operator'
            ],
            [
                'username' => 'user',
                'password' => 'user123',
                'full_name' => 'User Demo',
                'email' => 'user@sarpras.local',
                'nip' => 'USR001',
                'role' => 'user'
            ]
        ];

        $stmt = $db->prepare("
            INSERT INTO users (username, password, full_name, email, nip, role, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");

        foreach ($defaultUsers as $user) {
            $hashedPassword = password_hash($user['password'], PASSWORD_BCRYPT);
            $stmt->execute([
                $user['username'],
                $hashedPassword,
                $user['full_name'],
                $user['email'],
                $user['nip'],
                $user['role']
            ]);

            echo "✅ Created: " . $user['username'] . " / " . $user['password'] . " (" . $user['role'] . ")\n";
        }

        echo "\n✅ Created " . count($defaultUsers) . " default users\n\n";
    } else {
        echo "STEP 4: Users already exist, skipping creation...\n\n";
    }

    // Step 5: Verify login works
    echo "STEP 5: Final verification...\n";
    echo str_repeat("-", 60) . "\n";

    $users = $db->query("SELECT username, role FROM users WHERE is_active = 1")->fetchAll();
    echo "Active users in database:\n";
    foreach ($users as $user) {
        echo "  - " . $user['username'] . " (" . $user['role'] . ")\n";
    }

    echo "\n" . str_repeat("=", 60) . "\n";
    echo "✅ DATABASE REPAIR COMPLETED SUCCESSFULLY!\n";
    echo str_repeat("=", 60) . "\n\n";

    echo "LOGIN CREDENTIALS:\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n\n";
    echo "  Username: adminsarpras\n";
    echo "  Password: admin1234\n\n";
    echo "  Username: operator\n";
    echo "  Password: operator123\n\n";

    echo "You can now login to the system!\n\n";

} catch (Exception $e) {
    echo "\n❌ CRITICAL ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n\n";
    echo "Please contact system administrator.\n";
}
