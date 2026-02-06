<?php
/**
 * Debug Login - Comprehensive Login Troubleshooting Tool
 * Use this to diagnose and fix login issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/config/database.php';

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Login - SarprasONE</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        h1::before {
            content: '🔍';
            font-size: 32px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .section h2 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 20px;
        }

        .success {
            padding: 15px;
            background: #d4edda;
            color: #155724;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #28a745;
        }

        .error {
            padding: 15px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #dc3545;
        }

        .warning {
            padding: 15px;
            background: #fff3cd;
            color: #856404;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #ffc107;
        }

        .info {
            padding: 15px;
            background: #d1ecf1;
            color: #0c5460;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #17a2b8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background: white;
            border-radius: 6px;
            overflow: hidden;
        }

        th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }

        tr:hover {
            background: #f1f3f5;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-admin {
            background: #667eea;
            color: white;
        }

        .badge-operator {
            background: #28a745;
            color: white;
        }

        .badge-user {
            background: #17a2b8;
            color: white;
        }

        .badge-active {
            background: #28a745;
            color: white;
        }

        .badge-inactive {
            background: #dc3545;
            color: white;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: #28a745;
        }

        .btn-success:hover {
            background: #218838;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }

        .btn-danger {
            background: #dc3545;
        }

        .btn-danger:hover {
            background: #c82333;
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }

        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            color: #e83e8c;
        }

        .test-form {
            background: white;
            padding: 20px;
            border-radius: 6px;
            margin-top: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 6px;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .monospace {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Debug Login Tool</h1>
        <p class="subtitle">Comprehensive troubleshooting tool for login issues in SarprasONE system</p>

        <?php
        // SECTION 1: Database Connection Test
        echo '<div class="section">';
        echo '<h2>1️⃣ Database Connection Test</h2>';

        try {
            $db = getDB();
            echo '<div class="success">✅ <strong>Database Connected Successfully!</strong></div>';
            echo '<div class="info">';
            echo '<strong>Database Info:</strong><br>';
            echo 'Host: ' . DB_HOST . '<br>';
            echo 'Database: ' . DB_NAME . '<br>';
            echo 'Connection Status: Active';
            echo '</div>';
        } catch (Exception $e) {
            echo '<div class="error">❌ <strong>Database Connection Failed!</strong><br>';
            echo 'Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            echo '</div></div></body></html>';
            exit;
        }
        echo '</div>';

        // SECTION 2: List All Users
        echo '<div class="section">';
        echo '<h2>2️⃣ All Users in Database</h2>';

        try {
            $stmt = $db->query("SELECT id, username, nip, full_name, email, role, is_active, created_at FROM users ORDER BY role, username");
            $users = $stmt->fetchAll();

            if (empty($users)) {
                echo '<div class="warning">⚠️ <strong>No users found in database!</strong> You need to create at least one user.</div>';
            } else {
                echo '<div class="success">✅ Found <strong>' . count($users) . '</strong> user(s) in database</div>';
                echo '<table>';
                echo '<tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>NIP</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>';

                foreach ($users as $user) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($user['id']) . '</td>';
                    echo '<td><strong>' . htmlspecialchars($user['username']) . '</strong></td>';
                    echo '<td>' . htmlspecialchars($user['nip'] ?? '-') . '</td>';
                    echo '<td>' . htmlspecialchars($user['full_name']) . '</td>';
                    echo '<td class="monospace">' . htmlspecialchars($user['email'] ?? '-') . '</td>';

                    $roleClass = 'badge-user';
                    if ($user['role'] === 'admin')
                        $roleClass = 'badge-admin';
                    if ($user['role'] === 'operator')
                        $roleClass = 'badge-operator';
                    echo '<td><span class="badge ' . $roleClass . '">' . strtoupper($user['role']) . '</span></td>';

                    $statusClass = $user['is_active'] ? 'badge-active' : 'badge-inactive';
                    $statusText = $user['is_active'] ? 'ACTIVE' : 'INACTIVE';
                    echo '<td><span class="badge ' . $statusClass . '">' . $statusText . '</span></td>';

                    echo '<td class="monospace">' . date('Y-m-d H:i', strtotime($user['created_at'])) . '</td>';
                    echo '</tr>';
                }

                echo '</table>';
            }
        } catch (Exception $e) {
            echo '<div class="error">❌ Error fetching users: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';

        // SECTION 3: Password Verification Test
        echo '<div class="section">';
        echo '<h2>3️⃣ Password Verification Test</h2>';
        echo '<div class="info"><strong>ℹ️ Testing Common Passwords</strong><br>';
        echo 'This will test common default passwords against all active users to identify login issues.</div>';

        $commonPasswords = ['admin123', 'admin1234', 'password', '123456', 'admin', 'operator123'];

        try {
            $stmt = $db->query("SELECT id, username, password, role, is_active FROM users WHERE is_active = 1");
            $activeUsers = $stmt->fetchAll();

            if (!empty($activeUsers)) {
                echo '<table>';
                echo '<tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Password Hash (First 50 chars)</th>
                        <th>Working Password</th>
                    </tr>';

                foreach ($activeUsers as $user) {
                    echo '<tr>';
                    echo '<td><strong>' . htmlspecialchars($user['username']) . '</strong></td>';
                    echo '<td><span class="badge badge-' . $user['role'] . '">' . strtoupper($user['role']) . '</span></td>';
                    echo '<td class="monospace">' . htmlspecialchars(substr($user['password'], 0, 50)) . '...</td>';

                    $workingPassword = null;
                    foreach ($commonPasswords as $testPwd) {
                        if (password_verify($testPwd, $user['password'])) {
                            $workingPassword = $testPwd;
                            break;
                        }
                    }

                    if ($workingPassword) {
                        echo '<td><div class="success" style="margin:0; padding:8px;">✅ <code>' . htmlspecialchars($workingPassword) . '</code></div></td>';
                    } else {
                        echo '<td><div class="warning" style="margin:0; padding:8px;">⚠️ None of the common passwords work</div></td>';
                    }

                    echo '</tr>';
                }

                echo '</table>';
            }
        } catch (Exception $e) {
            echo '<div class="error">❌ Error testing passwords: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        echo '</div>';

        // SECTION 4: Test Login Function
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_login'])) {
            echo '<div class="section">';
            echo '<h2>4️⃣ Login Test Result</h2>';

            $testUser = $_POST['test_username'] ?? '';
            $testPass = $_POST['test_password'] ?? '';

            if (!empty($testUser) && !empty($testPass)) {
                try {
                    // Simulate login logic
                    $stmt = $db->prepare("SELECT id, username, password, full_name, email, role, is_active FROM users WHERE (username = ? OR nip = ?)");
                    $stmt->execute([$testUser, $testUser]);
                    $user = $stmt->fetch();

                    if (!$user) {
                        echo '<div class="error">❌ <strong>User not found!</strong><br>';
                        echo 'Username/NIP: <code>' . htmlspecialchars($testUser) . '</code> does not exist in database.</div>';
                    } elseif ($user['is_active'] == 0) {
                        echo '<div class="warning">⚠️ <strong>User is INACTIVE!</strong><br>';
                        echo 'User exists but is marked as inactive. Contact admin to activate this account.</div>';
                    } elseif (!password_verify($testPass, $user['password'])) {
                        echo '<div class="error">❌ <strong>Wrong Password!</strong><br>';
                        echo 'User exists and is active, but the password is incorrect.<br>';
                        echo '<strong>Stored Hash:</strong> <code class="monospace">' . htmlspecialchars(substr($user['password'], 0, 60)) . '...</code></div>';

                        // Test if password is valid bcrypt hash
                        $hashInfo = password_get_info($user['password']);
                        echo '<div class="info"><strong>Password Hash Info:</strong><br>';
                        echo 'Algorithm: ' . ($hashInfo['algoName'] ?? 'unknown') . '<br>';
                        echo 'Hash looks valid: ' . (substr($user['password'], 0, 4) === '$2y$' ? '✅ Yes' : '❌ No') . '</div>';
                    } else {
                        echo '<div class="success">✅ <strong>LOGIN SUCCESSFUL!</strong><br>';
                        echo '<strong>User Details:</strong><br>';
                        echo 'ID: ' . $user['id'] . '<br>';
                        echo 'Username: <code>' . htmlspecialchars($user['username']) . '</code><br>';
                        echo 'Full Name: ' . htmlspecialchars($user['full_name']) . '<br>';
                        echo 'Email: ' . htmlspecialchars($user['email']) . '<br>';
                        echo 'Role: <span class="badge badge-' . $user['role'] . '">' . strtoupper($user['role']) . '</span><br><br>';
                        echo '🎉 This user can login successfully! Try it on the actual login page.</div>';
                    }
                } catch (Exception $e) {
                    echo '<div class="error">❌ Error during test: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            } else {
                echo '<div class="warning">⚠️ Please provide both username and password for testing.</div>';
            }

            echo '</div>';
        }

        // SECTION 5: Test Login Form
        echo '<div class="section">';
        echo '<h2>4️⃣ Test Login Here</h2>';
        echo '<div class="info">Enter credentials below to test if they work before trying on the actual login page.</div>';
        echo '<form method="POST" class="test-form">';
        echo '<div class="form-group">';
        echo '<label>Username or NIP:</label>';
        echo '<input type="text" name="test_username" placeholder="Enter username or NIP" required>';
        echo '</div>';
        echo '<div class="form-group">';
        echo '<label>Password:</label>';
        echo '<input type="text" name="test_password" placeholder="Enter password" required>';
        echo '</div>';
        echo '<button type="submit" name="test_login" class="btn btn-success">🔍 Test Login</button>';
        echo '</form>';
        echo '</div>';

        // SECTION 6: Quick Fixes
        echo '<div class="section">';
        echo '<h2>5️⃣ Quick Fixes</h2>';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
            $resetUserId = $_POST['user_id'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';

            if (!empty($resetUserId) && !empty($newPassword)) {
                try {
                    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashedPassword, $resetUserId]);

                    echo '<div class="success">✅ <strong>Password Reset Successful!</strong><br>';
                    echo 'User ID <code>' . htmlspecialchars($resetUserId) . '</code> password has been reset to: <code>' . htmlspecialchars($newPassword) . '</code><br>';
                    echo 'You can now login with this password!</div>';
                } catch (Exception $e) {
                    echo '<div class="error">❌ Error resetting password: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
            }
        }

        echo '<div class="warning"><strong>⚠️ Need to reset a password?</strong><br>';
        echo 'Use the form below to reset any user\'s password. This will immediately update the database.</div>';

        try {
            $stmt = $db->query("SELECT id, username, full_name, role FROM users WHERE is_active = 1 ORDER BY role, username");
            $activeUsers = $stmt->fetchAll();

            if (!empty($activeUsers)) {
                echo '<form method="POST" class="test-form">';
                echo '<div class="form-group">';
                echo '<label>Select User:</label>';
                echo '<select name="user_id" required>';
                echo '<option value="">-- Select User --</option>';
                foreach ($activeUsers as $user) {
                    echo '<option value="' . $user['id'] . '">';
                    echo htmlspecialchars($user['username']) . ' (' . $user['full_name'] . ') - ' . strtoupper($user['role']);
                    echo '</option>';
                }
                echo '</select>';
                echo '</div>';
                echo '<div class="form-group">';
                echo '<label>New Password:</label>';
                echo '<input type="text" name="new_password" placeholder="Enter new password" value="admin123" required>';
                echo '</div>';
                echo '<button type="submit" name="reset_password" class="btn btn-danger">🔑 Reset Password</button>';
                echo '</form>';
            }
        } catch (Exception $e) {
            echo '<div class="error">❌ Error loading users: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }

        echo '</div>';

        // Back to login link
        echo '<div style="text-align: center; margin-top: 30px;">';
        echo '<a href="/SarprasONE/Aplikasi/public/login.php" class="btn">← Back to Login Page</a>';
        echo '</div>';
        ?>
    </div>
</body>

</html>