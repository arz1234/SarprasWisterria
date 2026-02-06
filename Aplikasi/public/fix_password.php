<?php
/**
 * Password Fix Tool
 * Generate and update correct password hashes
 */

require_once '../src/config/database.php';

// Configuration
$users_to_fix = [
    'admin' => 'admin123',
    'adminsarpras' => 'admin1234',
    'operator' => 'admin123',
    'user' => 'admin123',
    'budi' => 'admin123',
    'siti' => 'admin123'
];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Password Fix Tool</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #ff7300; }
        .success { color: #28a745; padding: 10px; background: #d4edda; border-radius: 4px; margin: 10px 0; }
        .error { color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 4px; margin: 10px 0; }
        .info { color: #0056b3; padding: 10px; background: #cce5ff; border-radius: 4px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #ff7300; color: white; }
        tr:hover { background: #f5f5f5; }
        .btn { display: inline-block; padding: 10px 20px; background: #ff7300; color: white; text-decoration: none; border-radius: 4px; margin: 10px 0; }
        .btn:hover { background: #e66800; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 Password Fix Tool</h1>
";

// Test database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset(DB_CHARSET);
    echo "<div class='success'>✅ Database connected successfully!</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ Database connection failed: " . $e->getMessage() . "</div>";
    echo "</div></body></html>";
    exit;
}

// Check if action is requested
if (isset($_GET['action']) && $_GET['action'] === 'fix') {
    echo "<h2>🔄 Updating Passwords...</h2>";

    foreach ($users_to_fix as $username => $password) {
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->bind_param("ss", $hash, $username);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo "<div class='success'>✅ Updated: <strong>$username</strong> → Password: <code>$password</code></div>";
            } else {
                echo "<div class='error'>⚠️ User not found: <strong>$username</strong></div>";
            }
        } else {
            echo "<div class='error'>❌ Failed to update: <strong>$username</strong></div>";
        }

        $stmt->close();
    }

    echo "<div class='info'>✅ Password update completed!</div>";
    echo "<a href='fix_password.php' class='btn'>🔄 Refresh Page</a>";
    echo "<a href='login.php' class='btn'>🔐 Go to Login</a>";

} else {
    // Show current status
    echo "<h2>📊 Current Users in Database</h2>";

    $result = $conn->query("SELECT username, full_name, email, role, is_active, created_at FROM users WHERE deleted_at IS NULL ORDER BY role, username");

    if ($result && $result->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>Username</th><th>Full Name</th><th>Role</th><th>Status</th><th>Will Set Password</th></tr>";

        while ($row = $result->fetch_assoc()) {
            $username = htmlspecialchars($row['username']);
            $fullName = htmlspecialchars($row['full_name']);
            $role = htmlspecialchars($row['role']);
            $status = $row['is_active'] ? '✅ Active' : '❌ Inactive';
            $newPass = isset($users_to_fix[$row['username']]) ? $users_to_fix[$row['username']] : '-';

            echo "<tr>";
            echo "<td><strong>$username</strong></td>";
            echo "<td>$fullName</td>";
            echo "<td><span style='background: #ffeaa7; padding: 4px 8px; border-radius: 4px;'>$role</span></td>";
            echo "<td>$status</td>";
            echo "<td><code>$newPass</code></td>";
            echo "</tr>";
        }

        echo "</table>";
    }

    echo "<h2>🔍 Test Password Verification</h2>";

    // Test current passwords
    $test_user = $conn->query("SELECT username, password FROM users WHERE username = 'user' LIMIT 1")->fetch_assoc();

    if ($test_user) {
        $test_pass = 'admin123';
        $verify_result = password_verify($test_pass, $test_user['password']);

        echo "<div class='info'>";
        echo "<strong>Testing user 'user' with password 'admin123':</strong><br>";
        echo "Hash in DB: <code>" . substr($test_user['password'], 0, 30) . "...</code><br>";
        echo "Verification: " . ($verify_result ? "✅ PASS" : "❌ FAIL") . "<br>";
        echo "</div>";

        if (!$verify_result) {
            echo "<div class='error'>";
            echo "⚠️ Password verification FAILED!<br>";
            echo "Current hash does NOT match 'admin123'<br>";
            echo "<strong>Action needed:</strong> Click button below to fix all passwords";
            echo "</div>";
        }
    }

    echo "<h2>🛠️ Actions</h2>";
    echo "<a href='fix_password.php?action=fix' class='btn'>🔧 Fix All Passwords Now</a>";
    echo "<a href='login.php' class='btn'>🔐 Go to Login</a>";

    echo "<h2>📋 Password List After Fix:</h2>";
    echo "<table>";
    echo "<tr><th>Username</th><th>Password</th><th>Role</th></tr>";
    foreach ($users_to_fix as $user => $pass) {
        $role = in_array($user, ['admin', 'adminsarpras']) ? 'admin' : (in_array($user, ['operator']) ? 'operator' : 'user');
        echo "<tr><td><strong>$user</strong></td><td><code>$pass</code></td><td>$role</td></tr>";
    }
    echo "</table>";
}

$conn->close();

echo "</div></body></html>";
?>