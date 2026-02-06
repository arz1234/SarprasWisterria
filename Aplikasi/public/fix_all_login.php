<?php
/**
 * FIX ALL LOGIN ISSUES - Automatic Repair Tool
 * This will fix all common login problems automatically
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../src/config/database.php';

$results = [];
$errors = [];

// Check if user wants to run the fix
$runFix = isset($_POST['run_fix']) && $_POST['run_fix'] === 'yes';

if ($runFix) {
    try {
        $db = getDB();
        $results[] = "✅ Database connected successfully";

        // STEP 1: Get all users
        $results[] = "\n=== STEP 1: Analyzing Users ===";
        $stmt = $db->query("SELECT id, username, full_name, role, is_active FROM users");
        $users = $stmt->fetchAll();
        $results[] = "Found " . count($users) . " users in database";

        // STEP 2: Activate all inactive users
        $results[] = "\n=== STEP 2: Activating All Users ===";
        $stmt = $db->prepare("UPDATE users SET is_active = 1 WHERE is_active = 0");
        $activatedCount = $stmt->execute();
        $results[] = "✅ All users activated";

        // STEP 3: Reset passwords for all users
        $results[] = "\n=== STEP 3: Resetting Passwords ===";

        $defaultPasswords = [
            'admin' => 'admin123',
            'operator' => 'operator123',
            'user' => 'user123'
        ];

        $passwordResetCount = 0;
        foreach ($users as $user) {
            $role = $user['role'];
            $defaultPassword = $defaultPasswords[$role] ?? 'admin123'; // fallback to admin123

            $hashedPassword = password_hash($defaultPassword, PASSWORD_BCRYPT);

            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $user['id']]);

            $results[] = "✅ Reset password for: " . $user['username'] . " (Role: " . $role . ") → Password: " . $defaultPassword;
            $passwordResetCount++;
        }

        $results[] = "\n✅ Successfully reset " . $passwordResetCount . " passwords";

        // STEP 4: Verify passwords work
        $results[] = "\n=== STEP 4: Verifying Passwords ===";

        $stmt = $db->query("SELECT id, username, password, role FROM users");
        $users = $stmt->fetchAll();

        $verifiedCount = 0;
        foreach ($users as $user) {
            $role = $user['role'];
            $expectedPassword = $defaultPasswords[$role] ?? 'admin123';

            if (password_verify($expectedPassword, $user['password'])) {
                $results[] = "✅ " . $user['username'] . " → Password '" . $expectedPassword . "' WORKS!";
                $verifiedCount++;
            } else {
                $errors[] = "❌ " . $user['username'] . " → Password verification FAILED!";
            }
        }

        $results[] = "\n✅ Verified " . $verifiedCount . "/" . count($users) . " passwords";

        // STEP 5: Test login function
        $results[] = "\n=== STEP 5: Testing Login Function ===";

        // Include auth after we've reset passwords
        session_start();
        require_once __DIR__ . '/../src/config/auth.php';
        require_once __DIR__ . '/../src/config/helpers.php';

        $testUser = $users[0]; // Test with first user
        $testRole = $testUser['role'];
        $testPassword = $defaultPasswords[$testRole] ?? 'admin123';

        $results[] = "Testing login with: " . $testUser['username'] . " / " . $testPassword;

        $loginResult = login($testUser['username'], $testPassword);

        if ($loginResult) {
            $results[] = "✅ LOGIN FUNCTION WORKS PERFECTLY!";
            $results[] = "Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET');
            $results[] = "Session user_role: " . ($_SESSION['user_role'] ?? 'NOT SET');
        } else {
            $errors[] = "❌ LOGIN FUNCTION FAILED!";
            $errors[] = "There might be an issue with the login function itself";
        }

        $results[] = "\n=== FIX COMPLETED ===";

    } catch (Exception $e) {
        $errors[] = "❌ CRITICAL ERROR: " . $e->getMessage();
        $errors[] = $e->getTraceAsString();
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix All Login Issues - SarprasONE</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        }

        h1 {
            color: #e74c3c;
            margin-bottom: 10px;
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        h1::before {
            content: '🔧';
            font-size: 40px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 15px;
        }

        .warning-box {
            background: #fff3cd;
            border: 3px solid #ffc107;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .warning-box h2 {
            color: #856404;
            margin-bottom: 10px;
            font-size: 20px;
        }

        .warning-box ul {
            margin-left: 20px;
            color: #856404;
        }

        .warning-box li {
            margin-bottom: 8px;
        }

        .action-box {
            background: #f8f9fa;
            border: 3px solid #e74c3c;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 30px;
        }

        .btn-fix {
            background: #e74c3c;
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-fix:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        .results-box {
            background: #1a1a1a;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            font-family: 'Courier New', monospace;
            max-height: 500px;
            overflow-y: auto;
        }

        .result-line {
            color: #0f0;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .error-line {
            color: #f00;
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: bold;
        }

        .success-box {
            background: #d4edda;
            border: 3px solid #28a745;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .success-box h2 {
            color: #155724;
            margin-bottom: 15px;
        }

        .credentials-table {
            width: 100%;
            margin-top: 15px;
            border-collapse: collapse;
        }

        .credentials-table th {
            background: #28a745;
            color: white;
            padding: 10px;
            text-align: left;
        }

        .credentials-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            font-family: 'Courier New', monospace;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 24px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }

        .back-link:hover {
            background: #218838;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Fix All Login Issues</h1>
        <p class="subtitle">Automatic repair tool that will fix all common login problems</p>

        <?php if (!$runFix): ?>
            <div class="warning-box">
                <h2>⚠️ What This Tool Will Do:</h2>
                <ul>
                    <li><strong>Activate all users</strong> - Sets is_active = 1 for all users</li>
                    <li><strong>Reset all passwords</strong> - Sets default passwords based on roles:
                        <ul>
                            <li>Admin → <code>admin123</code></li>
                            <li>Operator → <code>operator123</code></li>
                            <li>User → <code>user123</code></li>
                        </ul>
                    </li>
                    <li><strong>Verify passwords work</strong> - Tests all password hashes</li>
                    <li><strong>Test login function</strong> - Ensures login() works correctly</li>
                </ul>
            </div>

            <div class="action-box">
                <p style="margin-bottom: 20px; font-size: 16px; color: #333;">
                    <strong>Ready to fix all login issues?</strong><br>
                    Click the button below to automatically repair all login problems.
                </p>
                <form method="POST">
                    <input type="hidden" name="run_fix" value="yes">
                    <button type="submit" class="btn-fix">🔧 Fix All Login Issues Now</button>
                </form>
            </div>
        <?php else: ?>

            <?php if (!empty($results)): ?>
                <div class="results-box">
                    <h2 style="color: #0f0; margin-bottom: 15px;">📋 Repair Process Log:</h2>
                    <?php foreach ($results as $line): ?>
                        <div class="result-line">
                            <?php echo htmlspecialchars($line); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="results-box" style="border: 3px solid #f00;">
                    <h2 style="color: #f00; margin-bottom: 15px;">❌ Errors:</h2>
                    <?php foreach ($errors as $line): ?>
                        <div class="error-line">
                            <?php echo htmlspecialchars($line); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($errors)): ?>
                <div class="success-box">
                    <h2>✅ All Login Issues Fixed Successfully!</h2>
                    <p><strong>Default Credentials:</strong></p>
                    <table class="credentials-table">
                        <tr>
                            <th>Role</th>
                            <th>Username (varies)</th>
                            <th>Default Password</th>
                        </tr>
                        <tr>
                            <td><strong>Admin</strong></td>
                            <td>admin / adminsarpras / etc</td>
                            <td><code>admin123</code></td>
                        </tr>
                        <tr>
                            <td><strong>Operator</strong></td>
                            <td>operator / etc</td>
                            <td><code>operator123</code></td>
                        </tr>
                        <tr>
                            <td><strong>User</strong></td>
                            <td>user / etc</td>
                            <td><code>user123</code></td>
                        </tr>
                    </table>
                    <p style="margin-top: 15px;">
                        <strong>✅ You can now login!</strong> Try logging in with any username and the corresponding role
                        password.
                    </p>
                    <a href="/SarprasONE/Aplikasi/public/login.php" class="back-link">→ Go to Login Page</a>
                </div>
            <?php endif; ?>

            <div style="margin-top: 20px; text-align: center;">
                <a href="/SarprasONE/Aplikasi/public/debug_login.php" class="back-link" style="background: #6c757d;">← View
                    All Users</a>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>