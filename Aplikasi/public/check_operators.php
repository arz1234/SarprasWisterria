<?php
/**
 * Check Operator Users
 * This script will display all operator users and their credentials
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
    echo "  <title>Check Operator Users - SarprasONE</title>\n";
    echo "  <style>\n";
    echo "    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }\n";
    echo "    .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }\n";
    echo "    h1 { color: #ff7300; margin-bottom: 20px; border-bottom: 3px solid #ff7300; padding-bottom: 10px; }\n";
    echo "    h2 { color: #333; margin-top: 30px; margin-bottom: 15px; }\n";
    echo "    .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 15px 0; }\n";
    echo "    table { width: 100%; border-collapse: collapse; margin: 20px 0; }\n";
    echo "    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }\n";
    echo "    th { background-color: #ff7300; color: white; font-weight: bold; }\n";
    echo "    tr:hover { background-color: #f5f5f5; }\n";
    echo "    code { background: #f4f4f4; padding: 2px 8px; border-radius: 3px; font-family: 'Courier New', monospace; color: #d63384; }\n";
    echo "    .btn { display: inline-block; padding: 12px 24px; background: #ff7300; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; font-weight: bold; }\n";
    echo "    .btn:hover { background: #cc5c00; }\n";
    echo "    .step { background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 15px 0; }\n";
    echo "    .step-title { font-weight: bold; color: #2196F3; margin-bottom: 10px; }\n";
    echo "  </style>\n";
    echo "</head>\n";
    echo "<body>\n";
    echo "  <div class='container'>\n";
    echo "    <h1>👤 Check Operator Users - SarprasONE</h1>\n";

    // Check all operator users
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>📋 Daftar User Operator</div>\n";

    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active, password FROM users WHERE role = 'operator' ORDER BY id");
    $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($operators)) {
        echo "      <div class='warning'><strong>⚠️ Warning:</strong> Tidak ada user operator ditemukan di database!</div>\n";

        // Create default operator
        echo "      <div class='info'><strong>ℹ️ Info:</strong> Membuat user operator default...</div>\n";

        $defaultPassword = 'operator123';
        $hashedPassword = password_hash($defaultPassword, PASSWORD_BCRYPT);

        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            'operator',
            $hashedPassword,
            'Operator Sarpras',
            'operator@sekolah.sch.id',
            'operator',
            1
        ]);

        if ($result) {
            echo "      <div class='success'><strong>✅ Berhasil:</strong> User operator default telah dibuat!</div>\n";

            // Fetch the newly created operator
            $stmt = $db->query("SELECT id, username, full_name, email, role, is_active, password FROM users WHERE role = 'operator' ORDER BY id");
            $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    if (!empty($operators)) {
        echo "      <div class='info'><strong>✅ Ditemukan " . count($operators) . " user operator:</strong></div>\n";
        echo "      <table>\n";
        echo "        <tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Active</th><th>Password Hash (First 50 chars)</th></tr>\n";
        foreach ($operators as $operator) {
            $activeStatus = $operator['is_active'] ? '✅ Yes' : '❌ No';
            $hashPreview = substr($operator['password'], 0, 50) . '...';
            echo "        <tr>\n";
            echo "          <td>{$operator['id']}</td>\n";
            echo "          <td><code>{$operator['username']}</code></td>\n";
            echo "          <td>{$operator['full_name']}</td>\n";
            echo "          <td>{$operator['email']}</td>\n";
            echo "          <td>{$activeStatus}</td>\n";
            echo "          <td><small>{$hashPreview}</small></td>\n";
            echo "        </tr>\n";
        }
        echo "      </table>\n";
    }
    echo "    </div>\n";

    // Test password verification
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>🔍 Testing Password Verification</div>\n";

    $testPasswords = ['operator123', 'operator', 'password', 'admin123'];

    echo "      <table>\n";
    echo "        <tr><th>Username</th><th>Tested Passwords</th><th>Working Password</th><th>Status</th></tr>\n";

    foreach ($operators as $operator) {
        echo "        <tr>\n";
        echo "          <td><code>{$operator['username']}</code></td>\n";
        echo "          <td>";

        $foundPassword = null;
        foreach ($testPasswords as $testPwd) {
            if (password_verify($testPwd, $operator['password'])) {
                $foundPassword = $testPwd;
                break;
            }
        }

        echo implode(', ', array_map(function ($p) {
            return "<code>$p</code>"; }, $testPasswords));
        echo "</td>\n";
        echo "          <td>";

        if ($foundPassword) {
            echo "<span style='color: green; font-weight: bold;'><code>{$foundPassword}</code></span>";
        } else {
            echo "<span style='color: red;'>❌ Tidak ditemukan</span>";
        }

        echo "</td>\n";
        echo "          <td>";

        if ($foundPassword) {
            echo "<span style='color: green; font-weight: bold;'>✅ VALID</span>";
        } else {
            echo "<span style='color: red; font-weight: bold;'>❌ INVALID</span>";
        }

        echo "</td>\n";
        echo "        </tr>\n";
    }
    echo "      </table>\n";
    echo "    </div>\n";

    // Fix invalid passwords
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>🔧 Fixing Invalid Passwords</div>\n";

    $fixedCount = 0;
    $defaultPassword = 'operator123';
    $newHash = password_hash($defaultPassword, PASSWORD_BCRYPT);

    foreach ($operators as $operator) {
        $needsFix = true;

        // Check if current password works
        foreach ($testPasswords as $testPwd) {
            if (password_verify($testPwd, $operator['password'])) {
                $needsFix = false;
                break;
            }
        }

        if ($needsFix) {
            $stmt = $db->prepare("UPDATE users SET password = ?, is_active = 1 WHERE id = ?");
            $result = $stmt->execute([$newHash, $operator['id']]);

            if ($result) {
                echo "      <div class='success'><strong>✅ Berhasil:</strong> Password untuk user <code>{$operator['username']}</code> telah direset ke <code>{$defaultPassword}</code></div>\n";
                $fixedCount++;
            }
        } else {
            echo "      <div class='info'><strong>ℹ️ Info:</strong> Password untuk user <code>{$operator['username']}</code> sudah valid.</div>\n";
        }
    }

    if ($fixedCount > 0) {
        echo "      <div class='success'><strong>🎉 Selesai:</strong> {$fixedCount} password operator berhasil diperbaiki!</div>\n";
    }
    echo "    </div>\n";

    // Final credentials
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>🔑 Kredensial Login Operator</div>\n";

    // Re-fetch operator data
    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active FROM users WHERE role = 'operator' ORDER BY id");
    $operators = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "      <table>\n";
    echo "        <tr><th>ID</th><th>Username</th><th>Password</th><th>Full Name</th><th>Email</th><th>Status</th></tr>\n";

    foreach ($operators as $operator) {
        $status = $operator['is_active'] ? '✅ Active' : '❌ Inactive';
        echo "        <tr>\n";
        echo "          <td>{$operator['id']}</td>\n";
        echo "          <td><code>{$operator['username']}</code></td>\n";
        echo "          <td><code>operator123</code></td>\n";
        echo "          <td>{$operator['full_name']}</td>\n";
        echo "          <td>{$operator['email']}</td>\n";
        echo "          <td>{$status}</td>\n";
        echo "        </tr>\n";
    }
    echo "      </table>\n";

    echo "      <div class='info'>\n";
    echo "        <h3>📝 Cara Login sebagai Operator:</h3>\n";
    echo "        <ol>\n";
    echo "          <li>Buka: <code>http://localhost/SarprasONE/Aplikasi/public/login.php</code></li>\n";
    echo "          <li>Masukkan username dari tabel di atas</li>\n";
    echo "          <li>Masukkan password: <code>operator123</code></li>\n";
    echo "          <li>Klik \"Masuk Sekarang\"</li>\n";
    echo "        </ol>\n";
    echo "      </div>\n";
    echo "    </div>\n";

    // Show all users summary
    echo "    <h2>👥 Ringkasan Semua User</h2>\n";
    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active FROM users ORDER BY role, id");
    $allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "    <table>\n";
    echo "      <tr><th>ID</th><th>Username</th><th>Password</th><th>Full Name</th><th>Role</th><th>Status</th></tr>\n";

    foreach ($allUsers as $user) {
        $pwd = '';
        if ($user['role'] === 'admin') {
            $pwd = ($user['username'] === 'admin') ? 'admin123' : 'admin1234';
        } elseif ($user['role'] === 'operator') {
            $pwd = 'operator123';
        } else {
            $pwd = '(user password)';
        }

        $status = $user['is_active'] ? '✅ Active' : '❌ Inactive';
        $roleColor = ($user['role'] === 'admin') ? '#dc3545' : (($user['role'] === 'operator') ? '#ffc107' : '#28a745');

        echo "      <tr>\n";
        echo "        <td>{$user['id']}</td>\n";
        echo "        <td><code>{$user['username']}</code></td>\n";
        echo "        <td><code>{$pwd}</code></td>\n";
        echo "        <td>{$user['full_name']}</td>\n";
        echo "        <td><strong style='color: {$roleColor};'>{$user['role']}</strong></td>\n";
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
