<?php
/**
 * Fix Operator Password to operator123
 * This script will update the operator password to the standard operator123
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
    echo "  <title>Fix Operator Password</title>\n";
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
    echo "    <h1>🔧 Fix Operator Password</h1>\n";

    // Get all operators
    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active FROM users WHERE role = 'operator' ORDER BY id");
    $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($operators)) {
        echo "    <div class='error'><strong>❌ Error:</strong> Tidak ada user operator ditemukan!</div>\n";
    } else {
        echo "    <div class='info'><strong>ℹ️ Ditemukan " . count($operators) . " user operator</strong></div>\n";

        // Update password for all operators
        $newPassword = 'operator123';
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

        echo "    <h2>🔧 Updating Passwords</h2>\n";

        foreach ($operators as $operator) {
            $stmt = $db->prepare("UPDATE users SET password = ?, is_active = 1 WHERE id = ?");
            $result = $stmt->execute([$newHash, $operator['id']]);

            if ($result) {
                echo "    <div class='success'>\n";
                echo "      <strong>✅ Berhasil:</strong> Password untuk user <code>{$operator['username']}</code> telah diupdate ke <code>{$newPassword}</code>\n";
                echo "    </div>\n";
            } else {
                echo "    <div class='error'>\n";
                echo "      <strong>❌ Error:</strong> Gagal mengupdate password untuk user <code>{$operator['username']}</code>\n";
                echo "    </div>\n";
            }
        }

        // Verify passwords
        echo "    <h2>✅ Verifikasi Password</h2>\n";

        foreach ($operators as $operator) {
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$operator['id']]);
            $storedHash = $stmt->fetchColumn();

            if (password_verify($newPassword, $storedHash)) {
                echo "    <div class='success'>\n";
                echo "      <strong>✅ Verifikasi Berhasil:</strong> Password <code>{$newPassword}</code> untuk user <code>{$operator['username']}</code> telah diverifikasi!\n";
                echo "    </div>\n";
            } else {
                echo "    <div class='error'>\n";
                echo "      <strong>❌ Verifikasi Gagal:</strong> Ada masalah dengan password untuk user <code>{$operator['username']}</code>\n";
                echo "    </div>\n";
            }
        }

        // Show final credentials
        echo "    <h2>🔑 Kredensial Login Operator</h2>\n";

        $stmt = $db->query("SELECT id, username, full_name, email, role, is_active FROM users WHERE role = 'operator' ORDER BY id");
        $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "    <table>\n";
        echo "      <tr><th>ID</th><th>Username</th><th>Password</th><th>Full Name</th><th>Email</th><th>Status</th></tr>\n";

        foreach ($operators as $operator) {
            $status = $operator['is_active'] ? '✅ Active' : '❌ Inactive';
            echo "      <tr>\n";
            echo "        <td>{$operator['id']}</td>\n";
            echo "        <td><code>{$operator['username']}</code></td>\n";
            echo "        <td><code>operator123</code></td>\n";
            echo "        <td>{$operator['full_name']}</td>\n";
            echo "        <td>{$operator['email']}</td>\n";
            echo "        <td>{$status}</td>\n";
            echo "      </tr>\n";
        }
        echo "    </table>\n";

        echo "    <div class='info'>\n";
        echo "      <h3>📝 Cara Login sebagai Operator:</h3>\n";
        echo "      <ol>\n";
        echo "        <li>Buka: <code>http://localhost/SarprasONE/Aplikasi/public/login.php</code></li>\n";
        echo "        <li>Masukkan username dari tabel di atas</li>\n";
        echo "        <li>Masukkan password: <code>operator123</code></li>\n";
        echo "        <li>Klik \"Masuk Sekarang\"</li>\n";
        echo "      </ol>\n";
        echo "    </div>\n";
    }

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
    echo "  </div>\n";
    echo "</body>\n";
    echo "</html>\n";
}
