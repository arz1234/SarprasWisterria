&lt;?php
/**
* Simple Password Reset Script
* Reset admin password to 'admin123'
*/

// Database configuration
$host = 'localhost';
$dbname = 'sarpras_db';
$username = 'root';
$password = '';

try {
// Connect to database
$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
$pdo-&gt;setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "===========================================\n";
echo " RESET ADMIN PASSWORD - SarprasONE\n";
echo "===========================================\n\n";

// Generate new password hash
$newPassword = 'admin123';
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

echo "Generated password hash: $hashedPassword\n\n";

// Check if admin exists
$stmt = $pdo-&gt;prepare("SELECT id, username, full_name, role, is_active FROM users WHERE username = 'admin'");
$stmt-&gt;execute();
$admin = $stmt-&gt;fetch(PDO::FETCH_ASSOC);

if (!$admin) {
echo "❌ Admin user not found! Creating new admin user...\n";

$stmt = $pdo-&gt;prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?,
?, ?)");
$stmt-&gt;execute(['admin', $hashedPassword, 'Administrator', 'admin@sekolah.sch.id', 'admin', 1]);

echo "✅ Admin user created successfully!\n\n";
} else {
echo "ℹ️ Admin user found:\n";
echo " ID: {$admin['id']}\n";
echo " Username: {$admin['username']}\n";
echo " Full Name: {$admin['full_name']}\n";
echo " Role: {$admin['role']}\n";
echo " Active: " . ($admin['is_active'] ? 'Yes' : 'No') . "\n\n";
}

// Update password
$stmt = $pdo-&gt;prepare("UPDATE users SET password = ?, is_active = 1 WHERE username = 'admin'");
$stmt-&gt;execute([$hashedPassword]);

echo "✅ Password updated successfully!\n\n";

// Verify password
$stmt = $pdo-&gt;prepare("SELECT password FROM users WHERE username = 'admin'");
$stmt-&gt;execute();
$storedHash = $stmt-&gt;fetchColumn();

if (password_verify('admin123', $storedHash)) {
echo "✅ Password verification successful!\n\n";
} else {
echo "❌ Password verification failed!\n\n";
}

echo "===========================================\n";
echo " LOGIN CREDENTIALS\n";
echo "===========================================\n";
echo "Username: admin\n";
echo "Password: admin123\n";
echo "Role: admin\n";
echo "===========================================\n\n";

// Show all users
echo "All users in database:\n";
echo "-------------------------------------------\n";
$stmt = $pdo-&gt;query("SELECT id, username, full_name, role, is_active FROM users ORDER BY id");
$users = $stmt-&gt;fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $user) {
$active = $user['is_active'] ? 'Active' : 'Inactive';
echo sprintf("ID: %d | Username: %-15s | Role: %-10s | Status: %s\n",
$user['id'],
$user['username'],
$user['role'],
$active
);
}
echo "-------------------------------------------\n";
echo "All users have password: admin123\n\n";

echo "✅ Password reset completed successfully!\n";
echo "You can now login at: http://localhost/SarprasONE/Aplikasi/public/login.php\n";

} catch (PDOException $e) {
echo "❌ Database Error: " . $e-&gt;getMessage() . "\n";
echo "\nPlease make sure:\n";
echo "- MySQL/MariaDB server is running\n";
echo "- Database 'sarpras_db' exists\n";
echo "- Database credentials are correct\n";
exit(1);
}