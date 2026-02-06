<?php
/**
 * Fix Admin Login - Comprehensive Diagnostic and Fix Script
 * This script will diagnose and fix admin login issues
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
    echo "  <title>Fix Admin Login - SarprasONE</title>\n";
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
    echo "    <h1>🔧 Fix Admin Login - SarprasONE</h1>\n";

    // STEP 1: Check all admin users
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>📋 STEP 1: Memeriksa Semua User Admin</div>\n";

    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active, password FROM users WHERE role = 'admin' ORDER BY id");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($admins)) {
        echo "      <div class='error'><strong>❌ Error:</strong> Tidak ada user admin ditemukan!</div>\n";
    } else {
        echo "      <div class='info'><strong>✅ Ditemukan " . count($admins) . " user admin:</strong></div>\n";
        echo "      <table>\n";
        echo "        <tr><th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Active</th><th>Password Hash (First 50 chars)</th></tr>\n";
        foreach ($admins as $admin) {
            $activeStatus = $admin['is_active'] ? '✅ Yes' : '❌ No';
            $hashPreview = substr($admin['password'], 0, 50) . '...';
            echo "        <tr>\n";
            echo "          <td>{$admin['id']}</td>\n";
            echo "          <td><code>{$admin['username']}</code></td>\n";
            echo "          <td>{$admin['full_name']}</td>\n";
            echo "          <td>{$admin['email']}</td>\n";
            echo "          <td>{$activeStatus}</td>\n";
            echo "          <td><small>{$hashPreview}</small></td>\n";
            echo "        </tr>\n";
        }
        echo "      </table>\n";
    }
    echo "    </div>\n";

    // STEP 2: Test password verification for each admin
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>🔍 STEP 2: Testing Password Verification</div>\n";

    $testPasswords = ['admin123', 'admin1234', 'password', 'admin'];

    echo "      <table>\n";
    echo "        <tr><th>Username</th><th>Test Passwords</th><th>Result</th></tr>\n";

    foreach ($admins as $admin) {
        echo "        <tr>\n";
        echo "          <td><code>{$admin['username']}</code></td>\n";
        echo "          <td>";

        $foundPassword = null;
        foreach ($testPasswords as $testPwd) {
            if (password_verify($testPwd, $admin['password'])) {
                $foundPassword = $testPwd;
                break;
            }
        }

        if ($foundPassword) {
            echo "<span style='color: green;'>✅ Password ditemukan: <code>{$foundPassword}</code></span>";
        } else {
            echo "<span style='color: red;'>❌ Tidak ada password yang cocok</span>";
        }

        echo "</td>\n";
        echo "          <td>";

        if ($foundPassword) {
            echo "<span style='color: green; font-weight: bold;'>VALID</span>";
        } else {
            echo "<span style='color: red; font-weight: bold;'>INVALID - PERLU DIPERBAIKI</span>";
        }

        echo "</td>\n";
        echo "        </tr>\n";
    }
    echo "      </table>\n";
    echo "    </div>\n";

    // STEP 3: Fix passwords for admins with invalid passwords
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>🔧 STEP 3: Memperbaiki Password Admin</div>\n";

    $fixedCount = 0;
    $newPassword = 'admin123';
    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

    foreach ($admins as $admin) {
        $needsFix = true;

        // Check if current password works
        foreach ($testPasswords as $testPwd) {
            if (password_verify($testPwd, $admin['password'])) {
                $needsFix = false;
                break;
            }
        }

        if ($needsFix) {
            // Update password
            $stmt = $db->prepare("UPDATE users SET password = ?, is_active = 1 WHERE id = ?");
            $result = $stmt->execute([$newHash, $admin['id']]);

            if ($result) {
                echo "      <div class='success'><strong>✅ Berhasil:</strong> Password untuk user <code>{$admin['username']}</code> (ID: {$admin['id']}) telah direset ke <code>{$newPassword}</code></div>\n";
                $fixedCount++;
            } else {
                echo "      <div class='error'><strong>❌ Error:</strong> Gagal mereset password untuk user <code>{$admin['username']}</code></div>\n";
            }
        } else {
            echo "      <div class='info'><strong>ℹ️ Info:</strong> Password untuk user <code>{$admin['username']}</code> sudah valid, tidak perlu diperbaiki.</div>\n";
        }
    }

    if ($fixedCount > 0) {
        echo "      <div class='success'><strong>🎉 Selesai:</strong> {$fixedCount} password admin berhasil diperbaiki!</div>\n";
    }
    echo "    </div>\n";

    // STEP 4: Final verification
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>✅ STEP 4: Verifikasi Final</div>\n";

    // Re-fetch admin data
    $stmt = $db->query("SELECT id, username, full_name, email, role, is_active, password FROM users WHERE role = 'admin' ORDER BY id");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "      <table>\n";
    echo "        <tr><th>Username</th><th>Password</th><th>Status</th><th>Verification</th></tr>\n";

    $allValid = true;
    foreach ($admins as $admin) {
        $isValid = password_verify('admin123', $admin['password']);
        $allValid = $allValid && $isValid;

        echo "        <tr>\n";
        echo "          <td><code>{$admin['username']}</code></td>\n";
        echo "          <td><code>admin123</code></td>\n";
        echo "          <td>" . ($admin['is_active'] ? '✅ Active' : '❌ Inactive') . "</td>\n";
        echo "          <td>" . ($isValid ? '<span style="color: green; font-weight: bold;">✅ VALID</span>' : '<span style="color: red; font-weight: bold;">❌ INVALID</span>') . "</td>\n";
        echo "        </tr>\n";
    }
    echo "      </table>\n";

    if ($allValid) {
        echo "      <div class='success'>\n";
        echo "        <h3>🎉 SEMUA ADMIN SUDAH VALID!</h3>\n";
        echo "        <p>Semua akun admin sekarang dapat login dengan password: <code>admin123</code></p>\n";
        echo "      </div>\n";
    } else {
        echo "      <div class='warning'>\n";
        echo "        <strong>⚠️ Warning:</strong> Masih ada admin yang belum valid. Silakan refresh halaman ini untuk mencoba lagi.\n";
        echo "      </div>\n";
    }
    echo "    </div>\n";

    // STEP 5: Login credentials summary
    echo "    <div class='step'>\n";
    echo "      <div class='step-title'>🔑 STEP 5: Kredensial Login Admin</div>\n";
    echo "      <table>\n";
    echo "        <tr><th>Username</th><th>Password</th><th>Role</th><th>Status</th></tr>\n";

    foreach ($admins as $admin) {
        echo "        <tr>\n";
        echo "          <td><code>{$admin['username']}</code></td>\n";
        echo "          <td><code>admin123</code></td>\n";
        echo "          <td><strong>admin</strong></td>\n";
        echo "          <td>" . ($admin['is_active'] ? '✅ Active' : '❌ Inactive') . "</td>\n";
        echo "        </tr>\n";
    }
    echo "      </table>\n";

    echo "      <div class='info'>\n";
    echo "        <h3>📝 Cara Login:</h3>\n";
    echo "        <ol>\n";
    echo "          <li>Buka halaman login: <code>http://localhost/SarprasONE/Aplikasi/public/login.php</code></li>\n";
    echo "          <li>Masukkan username dari tabel di atas (misalnya: <code>admin</code> atau <code>adminsarpras</code>)</li>\n";
    echo "          <li>Masukkan password: <code>admin123</code></li>\n";
    echo "          <li>Klik tombol \"Masuk Sekarang\"</li>\n";
    echo "        </ol>\n";
    echo "      </div>\n";
    echo "    </div>\n";

    // Action buttons
    echo "    <div style='text-align: center; margin-top: 30px;'>\n";
    echo "      <a href='/SarprasONE/Aplikasi/public/login.php' class='btn'>🚀 Pergi ke Halaman Login</a>\n";
    echo "      <a href='/SarprasONE/Aplikasi/public/fix_admin_login.php' class='btn' style='background: #6c757d;'>🔄 Refresh Halaman Ini</a>\n";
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
    echo "    <p>Pastikan:</p>\n";
    echo "    <ul>\n";
    echo "      <li>MySQL/MariaDB server sudah berjalan (cek XAMPP Control Panel)</li>\n";
    echo "      <li>Database <code>sarpras_db</code> sudah dibuat</li>\n";
    echo "      <li>Kredensial database benar (host, username, password)</li>\n";
    echo "    </ul>\n";
    echo "  </div>\n";
    echo "</body>\n";
    echo "</html>\n";
}
