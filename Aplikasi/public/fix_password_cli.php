<?php
/**
 * Password Fix Script - CLI Version
 * Run this to fix all user passwords
 */

require_once __DIR__ . '/../src/config/database.php';

echo "\n==============================================\n";
echo "   PASSWORD FIX TOOL - SarprasONE\n";
echo "==============================================\n\n";

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error . "\n");
}

$conn->set_charset(DB_CHARSET);
echo "✅ Database connected!\n\n";

// Users to fix
$users = [
    'admin' => 'admin123',
    'adminsarpras' => 'admin1234',
    'operator' => 'admin123',
    'user' => 'admin123',
    'budi' => 'admin123',
    'siti' => 'admin123'
];

echo "🔄 Updating passwords...\n\n";

foreach ($users as $username => $password) {
    // Generate new hash
    $hash = password_hash($password, PASSWORD_BCRYPT);

    // Update database
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
    $stmt->bind_param("ss", $hash, $username);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo "✅ $username → password: $password\n";
        } else {
            echo "⚠️  $username → user not found in database\n";
        }
    } else {
        echo "❌ $username → update failed\n";
    }

    $stmt->close();
}

echo "\n==============================================\n";
echo "✅ Password update completed!\n";
echo "==============================================\n\n";

echo "📋 LOGIN CREDENTIALS:\n";
echo "---------------------------------------------\n";
printf("%-15s | %-12s | %s\n", "Username", "Password", "Role");
echo "---------------------------------------------\n";
printf("%-15s | %-12s | %s\n", "admin", "admin123", "Admin");
printf("%-15s | %-12s | %s\n", "adminsarpras", "admin1234", "Admin");
printf("%-15s | %-12s | %s\n", "operator", "admin123", "Operator");
printf("%-15s | %-12s | %s\n", "user", "admin123", "User");
printf("%-15s | %-12s | %s\n", "budi", "admin123", "User");
printf("%-15s | %-12s | %s\n", "siti", "admin123", "User");
echo "---------------------------------------------\n\n";

// Verify one password
echo "🔍 Verifying password for 'user'...\n";
$result = $conn->query("SELECT password FROM users WHERE username = 'user'");
if ($result && $row = $result->fetch_assoc()) {
    $verify = password_verify('admin123', $row['password']);
    echo $verify ? "✅ Verification SUCCESS!\n" : "❌ Verification FAILED!\n";
}

$conn->close();

echo "\n🌐 You can now login at:\n";
echo "   http://localhost/SarprasONE/Aplikasi/public/login.php\n\n";
?>