&lt;?php
/**
* Reset Admin Password
* This script will reset the admin password to 'admin123'
*/

// Database configuration
$host = 'localhost';
$dbname = 'sarpras_db';
$username = 'root';
$password = '';

try {
// Connect to database
$db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
$db-&gt;setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Generate new password hash for 'admin123'
$newPassword = 'admin123';
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

echo "&lt;!DOCTYPE html&gt;\n";
echo "&lt;html lang='id'&gt;\n";
echo "&lt;head&gt;\n";
echo " &lt;meta charset='UTF-8'&gt;\n";
echo " &lt;meta name='viewport' content='width=device-width, initial-scale=1.0'&gt;\n";
echo " &lt;title&gt;Reset Admin Password&lt;/title&gt;\n";
echo " &lt;style&gt;\n";
echo " body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }\n";
echo " .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow:
0 2px 10px rgba(0,0,0,0.1); }\n";
echo " h1 { color: #ff7300; margin-bottom: 20px; }\n";
echo " .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px;
margin: 15px 0; }\n";
echo " .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px;
margin: 15px 0; }\n";
echo " .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px;
margin: 15px 0; }\n";
echo " table { width: 100%; border-collapse: collapse; margin: 20px 0; }\n";
echo " th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }\n";
echo " th { background-color: #ff7300; color: white; }\n";
echo " code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: 'Courier New', monospace; }\n";
echo " .btn { display: inline-block; padding: 10px 20px; background: #ff7300; color: white; text-decoration: none;
border-radius: 5px; margin-top: 20px; }\n";
echo " .btn:hover { background: #cc5c00; }\n";
echo " &lt;/style&gt;\n";
echo "&lt;/head&gt;\n";
echo "&lt;body&gt;\n";
echo " &lt;div class='container'&gt;\n";
echo " &lt;h1&gt;🔐 Reset Admin Password - SarprasONE&lt;/h1&gt;\n";

// Check if admin user exists
$stmt = $db-&gt;prepare("SELECT id, username, full_name, email, role, is_active FROM users WHERE username = 'admin'");
$stmt-&gt;execute();
$admin = $stmt-&gt;fetch(PDO::FETCH_ASSOC);

if (!$admin) {
echo " &lt;div class='error'&gt;\n";
echo " &lt;strong&gt;❌ Error:&lt;/strong&gt; User 'admin' tidak ditemukan di database!\n";
echo " &lt;/div&gt;\n";

// Try to create admin user
echo " &lt;div class='info'&gt;\n";
echo " &lt;strong&gt;ℹ️ Info:&lt;/strong&gt; Mencoba membuat user admin baru...\n";
echo " &lt;/div&gt;\n";

$stmt = $db-&gt;prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?,
?, ?)");
$result = $stmt-&gt;execute(['admin', $hashedPassword, 'Administrator', 'admin@sekolah.sch.id', 'admin', 1]);

if ($result) {
echo " &lt;div class='success'&gt;\n";
echo " &lt;strong&gt;✅ Berhasil:&lt;/strong&gt; User admin berhasil dibuat!\n";
echo " &lt;/div&gt;\n";

// Fetch the newly created admin
$stmt = $db-&gt;prepare("SELECT id, username, full_name, email, role, is_active FROM users WHERE username = 'admin'");
$stmt-&gt;execute();
$admin = $stmt-&gt;fetch(PDO::FETCH_ASSOC);
} else {
echo " &lt;div class='error'&gt;\n";
echo " &lt;strong&gt;❌ Error:&lt;/strong&gt; Gagal membuat user admin!\n";
echo " &lt;/div&gt;\n";
echo " &lt;/div&gt;\n";
echo "&lt;/body&gt;\n";
echo "&lt;/html&gt;\n";
exit;
}
}

// Display current admin info
echo " &lt;div class='info'&gt;\n";
echo " &lt;strong&gt;ℹ️ Informasi User Admin Saat Ini:&lt;/strong&gt;\n";
echo " &lt;table&gt;\n";
echo " &lt;tr&gt;&lt;th&gt;Field&lt;/th&gt;&lt;th&gt;Value&lt;/th&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;ID&lt;/td&gt;&lt;td&gt;{$admin['id']}&lt;/td&gt;&lt;/tr&gt;\n";
echo "
&lt;tr&gt;&lt;td&gt;Username&lt;/td&gt;&lt;td&gt;&lt;code&gt;{$admin['username']}&lt;/code&gt;&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;Full Name&lt;/td&gt;&lt;td&gt;{$admin['full_name']}&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;Email&lt;/td&gt;&lt;td&gt;{$admin['email']}&lt;/td&gt;&lt;/tr&gt;\n";
echo "
&lt;tr&gt;&lt;td&gt;Role&lt;/td&gt;&lt;td&gt;&lt;strong&gt;{$admin['role']}&lt;/strong&gt;&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;Active&lt;/td&gt;&lt;td&gt;" . ($admin['is_active'] ? '✅ Yes' : '❌ No') .
"&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;/table&gt;\n";
echo " &lt;/div&gt;\n";

// Update password
$stmt = $db-&gt;prepare("UPDATE users SET password = ?, is_active = 1 WHERE username = 'admin'");
$result = $stmt-&gt;execute([$hashedPassword]);

if ($result) {
echo " &lt;div class='success'&gt;\n";
echo " &lt;strong&gt;✅ Berhasil:&lt;/strong&gt; Password admin berhasil direset!\n";
echo " &lt;/div&gt;\n";

echo " &lt;div class='info'&gt;\n";
echo " &lt;strong&gt;🔑 Kredensial Login Admin:&lt;/strong&gt;\n";
echo " &lt;table&gt;\n";
echo " &lt;tr&gt;&lt;th&gt;Field&lt;/th&gt;&lt;th&gt;Value&lt;/th&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;Username&lt;/td&gt;&lt;td&gt;&lt;code&gt;admin&lt;/code&gt;&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;Password&lt;/td&gt;&lt;td&gt;&lt;code&gt;admin123&lt;/code&gt;&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;tr&gt;&lt;td&gt;Role&lt;/td&gt;&lt;td&gt;&lt;strong&gt;admin&lt;/strong&gt;&lt;/td&gt;&lt;/tr&gt;\n";
echo " &lt;/table&gt;\n";
echo " &lt;/div&gt;\n";

// Verify the password works
$stmt = $db-&gt;prepare("SELECT password FROM users WHERE username = 'admin'");
$stmt-&gt;execute();
$storedHash = $stmt-&gt;fetchColumn();

if (password_verify('admin123', $storedHash)) {
echo " &lt;div class='success'&gt;\n";
echo " &lt;strong&gt;✅ Verifikasi:&lt;/strong&gt; Password hash berhasil diverifikasi! Login akan berfungsi dengan
baik.\n";
echo " &lt;/div&gt;\n";
} else {
echo " &lt;div class='error'&gt;\n";
echo " &lt;strong&gt;❌ Warning:&lt;/strong&gt; Password hash tidak dapat diverifikasi. Mungkin ada masalah.\n";
echo " &lt;/div&gt;\n";
}

echo " &lt;a href='/SarprasONE/Aplikasi/public/login.php' class='btn'&gt;🚀 Pergi ke Halaman Login&lt;/a&gt;\n";

} else {
echo " &lt;div class='error'&gt;\n";
echo " &lt;strong&gt;❌ Error:&lt;/strong&gt; Gagal mereset password!\n";
echo " &lt;/div&gt;\n";
}

// Show all users for reference
echo " &lt;h2 style='margin-top: 30px;'&gt;👥 Semua User di Database:&lt;/h2&gt;\n";
$stmt = $db-&gt;query("SELECT id, username, full_name, email, role, is_active FROM users ORDER BY id");
$users = $stmt-&gt;fetchAll(PDO::FETCH_ASSOC);

if ($users) {
echo " &lt;table&gt;\n";
echo " &lt;tr&gt;&lt;th&gt;ID&lt;/th&gt;&lt;th&gt;Username&lt;/th&gt;&lt;th&gt;Full
Name&lt;/th&gt;&lt;th&gt;Email&lt;/th&gt;&lt;th&gt;Role&lt;/th&gt;&lt;th&gt;Active&lt;/th&gt;&lt;th&gt;Password&lt;/th&gt;&lt;/tr&gt;\n";
foreach ($users as $user) {
$activeStatus = $user['is_active'] ? '✅' : '❌';
echo " &lt;tr&gt;\n";
echo " &lt;td&gt;{$user['id']}&lt;/td&gt;\n";
echo " &lt;td&gt;&lt;code&gt;{$user['username']}&lt;/code&gt;&lt;/td&gt;\n";
echo " &lt;td&gt;{$user['full_name']}&lt;/td&gt;\n";
echo " &lt;td&gt;{$user['email']}&lt;/td&gt;\n";
echo " &lt;td&gt;&lt;strong&gt;{$user['role']}&lt;/strong&gt;&lt;/td&gt;\n";
echo " &lt;td&gt;{$activeStatus}&lt;/td&gt;\n";
echo " &lt;td&gt;&lt;code&gt;admin123&lt;/code&gt;&lt;/td&gt;\n";
echo " &lt;/tr&gt;\n";
}
echo " &lt;/table&gt;\n";

echo " &lt;div class='info'&gt;\n";
echo " &lt;strong&gt;ℹ️ Catatan:&lt;/strong&gt; Semua user menggunakan password: &lt;code&gt;admin123&lt;/code&gt;\n";
echo " &lt;/div&gt;\n";
}

echo " &lt;/div&gt;\n";
echo "&lt;/body&gt;\n";
echo "&lt;/html&gt;\n";

} catch (PDOException $e) {
echo "&lt;!DOCTYPE html&gt;\n";
echo "&lt;html lang='id'&gt;\n";
echo "&lt;head&gt;\n";
echo " &lt;meta charset='UTF-8'&gt;\n";
echo " &lt;title&gt;Database Error&lt;/title&gt;\n";
echo " &lt;style&gt;\n";
echo " body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }\n";
echo " .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 20px; border-radius: 5px;
max-width: 800px; margin: 0 auto; }\n";
echo " h1 { color: #721c24; }\n";
echo " code { background: #fff; padding: 2px 6px; border-radius: 3px; }\n";
echo " &lt;/style&gt;\n";
echo "&lt;/head&gt;\n";
echo "&lt;body&gt;\n";
echo " &lt;div class='error'&gt;\n";
echo " &lt;h1&gt;❌ Database Connection Error&lt;/h1&gt;\n";
echo " &lt;p&gt;&lt;strong&gt;Error Message:&lt;/strong&gt; " . htmlspecialchars($e-&gt;getMessage()) . "&lt;/p&gt;\n";
echo " &lt;p&gt;Pastikan:&lt;/p&gt;\n";
echo " &lt;ul&gt;\n";
echo " &lt;li&gt;MySQL/MariaDB server sudah berjalan&lt;/li&gt;\n";
echo " &lt;li&gt;Database &lt;code&gt;sarpras_db&lt;/code&gt; sudah dibuat&lt;/li&gt;\n";
echo " &lt;li&gt;Kredensial database benar (host, username, password)&lt;/li&gt;\n";
echo " &lt;/ul&gt;\n";
echo " &lt;/div&gt;\n";
echo "&lt;/body&gt;\n";
echo "&lt;/html&gt;\n";
}