<?php
/**
 * Create adminsarpras User
 * This script will create the adminsarpras user with password admin1234
 */

// Database configuration
$host = 'localhost';
$dbname = 'sarpras_db';
$username = 'root';
$password = '';

try {
    // Connect to database
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<!DOCTYPE html>\n";
    echo "<html lang='id'>\n";
    echo "<head>\n";
    echo "  <meta charset='UTF-8'>\n";
    echo "  <meta name='viewport' content='width=device-width, initial-scale=1.0'>\n";
    echo "  <title>Create adminsarpras User</title>\n";
    echo "  <style>\n";
    echo "    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }\n";
    echo "    .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }\n";
    echo "    h1 { color: #ff7300; margin-bottom: 20px; border-bottom: 3px solid #ff7300; padding-bottom: 10px; }\n";
    echo "    .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    table { width: 100%; border-collapse: collapse; margin: 20px 0; }\n";
    echo "    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }\n";
    echo "    th { background-color: #ff7300; color: white; }\n";
    echo "    code { background: #f4f4f4; padding: 2px 8px; border-radius: 3px; font-family: 'Courier New', monospace; color: #d63384; }\n";
    echo "    .btn { display: inline-block; padding: 12px 24px; background: #ff7300; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; font-weight: bold; }\n";
    echo "    .btn:hover { background: #cc5c00; }\n";
    echo "  </style>\n";
    echo "</head>\n";
    echo "<body>\n";
    echo "  <div class='container'>\n";
    echo "    <h1>👤 Create User adminsarpras</h1>\n";

    // Check if adminsarpras already exists
    $stmt = $db->prepare("SELECT id, username, full_name, email, role, is_active FROM users WHERE username = ?");
    $stmt->execute(['adminsarpras']);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingUser) {
        echo "    <div class='info'>\n";
        echo "      <strong>ℹ️ User Sudah Ada:</strong> User 'adminsarpras' sudah terdaftar di database.\n";
        echo "      <table>\n";
        echo "        <tr><th>Field</th><th>Value</th></tr>\n";
        echo "        <tr><td>ID</td><td>{$existingUser['id']}</td></tr>\n";
        echo "        <tr><td>Username</td><td><code>{$existingUser['username']}</code></td></tr>\n";
        echo "        <tr><td>Full Name</td><td>{$existingUser['full_name']}</td></tr>\n";
        echo "        <tr><td>Email</td><td>{$existingUser['email']}</td></tr>\n";
        echo "        <tr><td>Role</td><td><strong>{$existingUser['role']}</strong></td></tr>\n";
        echo "        <tr><td>Active</td><td>" . ($existingUser['is_active'] ? '✅ Yes' : '❌ No') . "</td></tr>\n";
        echo "      </table>\n";
        echo "    </div>\n";

        // Update password
        echo "    <h2>🔧 Updating Password</h2>\n";
        $newPassword = 'admin1234';
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

        $stmt = $db->prepare("UPDATE users SET password = ?, is_active = 1 WHERE username = ?");
        $result = $stmt->execute([$newHash, 'adminsarpras']);

        if ($result) {
            echo "    <div class='success'>\n";
            echo "      <strong>✅ Berhasil!</strong> Password untuk user <code>adminsarpras</code> telah diupdate ke <code>{$newPassword}</code>\n";
            echo "    </div>\n";
        }

    } else {
        echo "    <div class='info'>\n";
        echo "      <strong>ℹ️ Creating New User:</strong> User 'adminsarpras' belum ada, akan dibuat sekarang...\n";
        echo "    </div>\n";

        // Create new user
        $newPassword = 'admin1234';
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            'adminsarpras',
            $newHash,
            'Admin Sarpras',
            'adminsarpras@sekolah.sch.id',
            'admin',
            1
        ]);

        if ($result) {
            $newUserId = $db->lastInsertId();

            echo "    <div class='success'>\n";
            echo "      <strong>✅ Berhasil!</strong> User 'adminsarpras' telah berhasil dibuat!\n";
            echo "      <table>\n";
            echo "        <tr><th>Field</th><th>Value</th></tr>\n";
            echo "        <tr><td>ID</td><td>{$newUserId}</td></tr>\n";
            echo "        <tr><td>Username</td><td><code>adminsarpras</code></td></tr>\n";
            echo "        <tr><td>Password</td><td><code>{$newPassword}</code></td></tr>\n";
            echo "        <tr><td>Full Name</td><td>Admin Sarpras</td></tr>\n";
            echo "        <tr><td>Email</td><td>adminsarpras@sekolah.sch.id</td></tr>\n";
            echo "        <tr><td>Role</td><td><strong>admin</strong></td></tr>\n";
            echo "        <tr><td>Active</td><td>✅ Yes</td></tr>\n";
            echo "      </table>\n";
            echo "    </div>\n";

            // Fetch the newly created user
            $stmt = $db->prepare("SELECT id, username, full_name, email, role, is_active FROM users WHERE id = ?");
            $stmt->execute([$newUserId]);
            $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

        } else {
            echo "    <div class='error'>\n";
            echo "      <strong>❌ Error:</strong> Gagal membuat user 'adminsarpras'!\n";
            echo "    </div>\n";
        }
    }

    // Verify password
    if ($existingUser) {
        echo "    <h2>✅ Verifikasi Password</h2>\n";
        $stmt = $db->prepare("SELECT password FROM users WHERE username = ?");
        $stmt->execute(['adminsarpras']);
        $storedHash = $stmt->fetchColumn();

        if (password_verify('admin1234', $storedHash)) {
            echo "    <div class='success'>\n";
            echo "      <strong>✅ Verifikasi Berhasil!</strong> Password <code>admin1234</code> telah diverifikasi dan siap digunakan.\n";
            echo "    </div>\n";
        } else {
            echo "    <div class='error'>\n";
            echo "      <strong>❌ Verifikasi Gagal!</strong> Ada masalah dengan password yang tersimpan.\n";
            echo "    </div>\n";
        }

        // Show credentials
        echo "    <div class='info'>\n";
        echo "      <h3>🔑 Kredensial Login:</h3>\n";
        echo "      <table>\n";
        echo "        <tr><th>Field</th><th>Value</th></tr>\n";
        echo "        <tr><td>Username</td><td><code>adminsarpras</code></td></tr>\n";
        echo "        <tr><td>Password</td><td><code>admin1234</code></td></tr>\n";
        echo "        <tr><td>Role</td><td><strong>admin</strong></td></tr>\n";
        echo "      </table>\n";
        echo "      <p><strong>Cara Login:</strong></p>\n";
        echo "      <ol>\n";
        echo "        <li>Buka: <code>http://localhost/SarprasONE/Aplikasi/public/login.php</code></li>\n";
        echo "        <li>Username: <code>adminsarpras</code></li>\n";
        echo "        <li>Password: <code>admin1234</code></li>\n";
        echo "        <li>Klik \"Masuk Sekarang\"</li>\n";
        echo "      </ol>\n";
        echo "    </div>\n";
    }

    // Show all admin users
    echo "    <h2>👥 Semua User Admin:</h2>\n";
    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active FROM users WHERE role = 'admin' ORDER BY id");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "    <table>\n";
    echo "      <tr><th>ID</th><th>Username</th><th>Password</th><th>Full Name</th><th>Email</th><th>Status</th></tr>\n";
    foreach ($admins as $admin) {
        $pwd = ($admin['username'] === 'admin') ? 'admin123' : 'admin1234';
        $status = $admin['is_active'] ? '✅ Active' : '❌ Inactive';
        echo "      <tr>\n";
        echo "        <td>{$admin['id']}</td>\n";
        echo "        <td><code>{$admin['username']}</code></td>\n";
        echo "        <td><code>{$pwd}</code></td>\n";
        echo "        <td>{$admin['full_name']}</td>\n";
        echo "        <td>{$admin['email']}</td>\n";
        echo "        <td>{$status}</td>\n";
        echo "      </tr>\n";
    }
    echo "    </table>\n";

    echo "    <div style='text-align: center; margin-top: 30px;'>\n";
    echo "      <a href='/SarprasONE/Aplikasi/public/login.php' class='btn'>🚀 Pergi ke Halaman Login</a>\n";
    echo "    </div>\n";

    echo "  </div>\n";
    echo "</body>\n";
    echo "</html>\n";

} catch (PDOException $e) {
    echo "<!DOCTYPE html>\n";
    echo "<html lang='id'>\n";
    echo "<head>\n";
    echo "  <meta charset='UTF-8'>\n";
    echo "  <title>Database Error</title>\n";
    echo "  <style>\n";
    echo "    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }\n";
    echo "    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 20px; border-radius: 5px; max-width: 800px; margin: 0 auto; }\n";
    echo "    h1 { color: #721c24; }\n";
    echo "    code { background: #fff; padding: 2px 6px; border-radius: 3px; }\n";
    echo "  </style>\n";
    echo "</head>\n";
    echo "<body>\n";
    echo "  <div class='error'>\n";
    echo "    <h1>❌ Database Connection Error</h1>\n";
    echo "    <p><strong>Error Message:</strong> " . htmlspecialchars($e->getMessage()) . "</p>\n";
    echo "    <p>Pastikan MySQL/MariaDB server sudah berjalan!</p>\n";
    echo "  </div>\n";
    echo "</body>\n";
    echo "</html>\n";
}
