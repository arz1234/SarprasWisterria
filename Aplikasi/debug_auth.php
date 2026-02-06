<?php
/**
 * Debug Auth & Role
 */
require_once __DIR__ . '/src/config/database.php';
require_once __DIR__ . '/src/config/auth.php';

echo "<h1>Auth Debug</h1>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'Not set') . "\n";
echo "User Role (Raw): " . ($_SESSION['user_role'] ?? 'Not set') . "\n";
echo "User Role (Current/Lower): " . getCurrentUserRole() . "\n";
echo "isAdmin(): " . (isAdmin() ? 'YES' : 'NO') . "\n";
echo "isOperator(): " . (isOperator() ? 'YES' : 'NO') . "\n";
echo "</pre>";

$db = getDB();
$user = $db->query("SELECT * FROM users WHERE id = " . getCurrentUserId())->fetch(PDO::FETCH_ASSOC);
echo "<h2>Database User Data</h2>";
echo "<pre>";
print_r($user);
echo "</pre>";
?>