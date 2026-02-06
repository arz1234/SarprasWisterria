<?php
/**
 * FORCE PASSWORD RESET - Direct Database Update
 * This bypasses everything and directly updates passwords
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/config/database.php';

echo "=== FORCE PASSWORD RESET ===\n\n";

try {
    $db = getDB();
    echo "✅ Database connected\n\n";

    // Get all users
    $stmt = $db->query("SELECT id, username, role, is_active FROM users");
    $users = $stmt->fetchAll();

    echo "Found " . count($users) . " users\n\n";

    // Activate all users
    $db->exec("UPDATE users SET is_active = 1");
    echo "✅ All users activated\n\n";

    // Reset passwords
    echo "Resetting passwords...\n";
    echo str_repeat("-", 60) . "\n";

    foreach ($users as $user) {
        $password = 'admin123'; // Default for all
        if ($user['role'] === 'operator')
            $password = 'operator123';
        if ($user['role'] === 'user')
            $password = 'user123';

        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $user['id']]);

        // Verify
        $verifyStmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $verifyStmt->execute([$user['id']]);
        $newHash = $verifyStmt->fetchColumn();

        $verified = password_verify($password, $newHash);

        echo sprintf(
            "%-20s | %-10s | %-15s | %s\n",
            $user['username'],
            $user['role'],
            $password,
            $verified ? '✅ WORKS' : '❌ FAILED'
        );
    }

    echo str_repeat("-", 60) . "\n";
    echo "\n✅ PASSWORD RESET COMPLETE!\n\n";

    echo "=== LOGIN CREDENTIALS ===\n";
    echo "Username: admin (or any username)\n";
    echo "Password: admin123 / operator123 / user123 (based on role)\n\n";

    echo "Try logging in now!\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
