<?php
/**
 * EMERGENCY PASSWORD FIX SCRIPT
 * Jalankan file ini di browser untuk update password langsung
 * URL: http://localhost/SarprasONE/database/fix_passwords_direct.php
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'sarpras_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    // Connect to database
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "<h2>🔧 SarprasONE Password Fix Script</h2>";
    echo "<p>Updating passwords for all users...</p>";

    // Generate new password hash
    $password = 'admin123';
    $hash = password_hash($password, PASSWORD_BCRYPT);

    echo "<p><strong>Password:</strong> $password</p>";
    echo "<p><strong>New Hash:</strong> $hash</p>";
    echo "<hr>";

    // Update all users
    $users = ['admin', 'operator1', 'user1', 'user2', 'user3'];
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");

    $updated = 0;
    foreach ($users as $username) {
        $stmt->execute([$hash, $username]);
        if ($stmt->rowCount() > 0) {
            echo "✅ Updated: <strong>$username</strong><br>";
            $updated++;
        } else {
            echo "⚠️ Not found or already updated: <strong>$username</strong><br>";
        }
    }

    echo "<hr>";
    echo "<h3>Summary:</h3>";
    echo "<p>✅ Successfully updated <strong>$updated</strong> user(s)</p>";

    // Verify the update
    echo "<h3>Verification:</h3>";
    $stmt = $pdo->query("SELECT username, role, is_active FROM users ORDER BY role, username");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Username</th><th>Role</th><th>Active</th><th>Test Login</th></tr>";

    foreach ($users as $user) {
        $active = $user['is_active'] ? '✓' : '✗';
        echo "<tr>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "<td>$active</td>";
        echo "<td><code>{$user['username']} / admin123</code></td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<hr>";
    echo "<h3>✅ SELESAI!</h3>";
    echo "<p>Sekarang coba login di: <a href='http://localhost/SarprasONE/Aplikasi/public/login.php' target='_blank'>Login Page</a></p>";
    echo "<p><strong>Credentials:</strong></p>";
    echo "<ul>";
    echo "<li>Username: <code>admin</code> / Password: <code>admin123</code></li>";
    echo "<li>Username: <code>operator1</code> / Password: <code>admin123</code></li>";
    echo "<li>Username: <code>user1</code> / Password: <code>admin123</code></li>";
    echo "</ul>";

} catch (PDOException $e) {
    echo "<h2>❌ Error!</h2>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
    echo "<p>Pastikan:</p>";
    echo "<ul>";
    echo "<li>XAMPP MySQL sudah running</li>";
    echo "<li>Database <code>sarpras_db</code> sudah dibuat</li>";
    echo "<li>Kredensial database benar (user: root, password: kosong)</li>";
    echo "</ul>";
}
?>