<?php
/**
 * Real Login Test - Debug EXACT login flow
 * This mimics the EXACT login process to find the issue
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session first
session_start();

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/config/auth.php';
require_once __DIR__ . '/../src/config/helpers.php';

$debugInfo = [];
$loginSuccess = false;

// Handle login test
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $debugInfo[] = "=== LOGIN TEST STARTED ===";
    $debugInfo[] = "Username/NIP entered: " . htmlspecialchars($username);
    $debugInfo[] = "Password entered: " . htmlspecialchars($password);
    $debugInfo[] = "Password length: " . strlen($password);

    try {
        $db = getDB();
        $debugInfo[] = "✅ Database connected successfully";

        // Step 1: Find user
        $debugInfo[] = "\n--- STEP 1: Finding User ---";
        $stmt = $db->prepare("SELECT id, username, password, full_name, email, role, is_active FROM users WHERE (username = ? OR nip = ?) AND is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if (!$user) {
            $debugInfo[] = "❌ User NOT FOUND";
            $debugInfo[] = "Trying to find user without is_active filter...";

            $stmt2 = $db->prepare("SELECT id, username, password, full_name, email, role, is_active FROM users WHERE (username = ? OR nip = ?)");
            $stmt2->execute([$username, $username]);
            $user2 = $stmt2->fetch();

            if ($user2) {
                $debugInfo[] = "⚠️ User found BUT is_active = " . $user2['is_active'];
                $debugInfo[] = "User needs to be activated!";
            } else {
                $debugInfo[] = "❌ User does not exist in database at all";
            }
        } else {
            $debugInfo[] = "✅ User FOUND!";
            $debugInfo[] = "User ID: " . $user['id'];
            $debugInfo[] = "Username: " . $user['username'];
            $debugInfo[] = "Full Name: " . $user['full_name'];
            $debugInfo[] = "Role: " . $user['role'];
            $debugInfo[] = "Is Active: " . $user['is_active'];

            // Step 2: Check password hash
            $debugInfo[] = "\n--- STEP 2: Password Verification ---";
            $storedHash = $user['password'];
            $debugInfo[] = "Stored password hash (first 60 chars): " . substr($storedHash, 0, 60);
            $debugInfo[] = "Hash length: " . strlen($storedHash);
            $debugInfo[] = "Hash starts with: " . substr($storedHash, 0, 4);

            // Get hash info
            $hashInfo = password_get_info($storedHash);
            $debugInfo[] = "Hash algorithm: " . $hashInfo['algoName'];

            // Check if it's a valid bcrypt hash
            if (substr($storedHash, 0, 4) === '$2y$') {
                $debugInfo[] = "✅ Hash format looks correct (bcrypt)";
            } else {
                $debugInfo[] = "⚠️ Hash format might be wrong! Expected to start with $2y$";
            }

            // Step 3: Verify password
            $debugInfo[] = "\n--- STEP 3: Testing Password ---";
            $debugInfo[] = "Calling password_verify('$password', hash)...";

            $verifyResult = password_verify($password, $storedHash);
            $debugInfo[] = "Result: " . ($verifyResult ? "TRUE ✅" : "FALSE ❌");

            if ($verifyResult) {
                $debugInfo[] = "✅ PASSWORD IS CORRECT!";

                // Step 4: Try actual login function
                $debugInfo[] = "\n--- STEP 4: Testing Actual Login Function ---";
                $debugInfo[] = "Calling login('$username', '$password')...";

                $loginResult = login($username, $password);
                $debugInfo[] = "Login function returned: " . ($loginResult ? "TRUE ✅" : "FALSE ❌");

                if ($loginResult) {
                    $debugInfo[] = "✅ LOGIN SUCCESSFUL!";
                    $debugInfo[] = "Session data:";
                    $debugInfo[] = "  - user_id: " . ($_SESSION['user_id'] ?? 'NOT SET');
                    $debugInfo[] = "  - user_role: " . ($_SESSION['user_role'] ?? 'NOT SET');
                    $debugInfo[] = "  - username: " . ($_SESSION['username'] ?? 'NOT SET');
                    $debugInfo[] = "  - full_name: " . ($_SESSION['full_name'] ?? 'NOT SET');
                    $loginSuccess = true;
                } else {
                    $debugInfo[] = "❌ LOGIN FUNCTION FAILED!";
                    $debugInfo[] = "Even though password_verify returned TRUE, login() returned FALSE";
                    $debugInfo[] = "This means there's an error in the login function!";
                }
            } else {
                $debugInfo[] = "❌ PASSWORD IS WRONG";

                // Try to generate a new hash and compare
                $debugInfo[] = "\n--- Testing Hash Generation ---";
                $testHash = password_hash($password, PASSWORD_BCRYPT);
                $debugInfo[] = "Generated new hash for same password: " . substr($testHash, 0, 60);

                $testVerify = password_verify($password, $testHash);
                $debugInfo[] = "Verify against new hash: " . ($testVerify ? "TRUE ✅" : "FALSE ❌");

                if ($testVerify) {
                    $debugInfo[] = "⚠️ New hash works! This means the stored hash is corrupted!";
                    $debugInfo[] = "SOLUTION: Need to reset password in database";
                }

                // Try common passwords
                $debugInfo[] = "\n--- Testing Common Passwords ---";
                $commonPwds = ['admin123', 'admin1234', 'password', '123456', 'admin', 'operator123'];
                foreach ($commonPwds as $testPwd) {
                    if (password_verify($testPwd, $storedHash)) {
                        $debugInfo[] = "✅ Found working password: '$testPwd'";
                        break;
                    }
                }
            }
        }

    } catch (Exception $e) {
        $debugInfo[] = "❌ EXCEPTION: " . $e->getMessage();
        $debugInfo[] = "Trace: " . $e->getTraceAsString();
    }
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real Login Test - SarprasONE</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            background: #1a1a1a;
            color: #fff;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: #2d2d2d;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }

        h1 {
            color: #4CAF50;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .subtitle {
            color: #888;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-section {
            background: #1a1a1a;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 2px solid #444;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #4CAF50;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            background: #2d2d2d;
            border: 2px solid #444;
            border-radius: 6px;
            color: #fff;
            font-family: 'Consolas', monospace;
            font-size: 14px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #4CAF50;
        }

        .btn {
            background: #4CAF50;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            font-family: inherit;
        }

        .btn:hover {
            background: #45a049;
        }

        .debug-output {
            background: #000;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
            border: 2px solid #4CAF50;
            max-height: 600px;
            overflow-y: auto;
        }

        .debug-line {
            color: #0f0;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .success-box {
            background: #1b5e20;
            border: 2px solid #4CAF50;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .success-box h2 {
            color: #4CAF50;
            margin-bottom: 10px;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #4CAF50;
            text-decoration: none;
            padding: 10px 20px;
            border: 2px solid #4CAF50;
            border-radius: 6px;
        }

        .back-link:hover {
            background: #4CAF50;
            color: #000;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>🔬 Real Login Test</h1>
        <p class="subtitle">This tests the EXACT login flow to identify where it's failing</p>

        <div class="form-section">
            <form method="POST">
                <div class="form-group">
                    <label>Username or NIP:</label>
                    <input type="text" name="username" placeholder="Enter username or NIP" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="text" name="password" placeholder="Enter password (visible for testing)" required>
                </div>
                <button type="submit" class="btn">🔍 Test Login Process</button>
            </form>
        </div>

        <?php if (!empty($debugInfo)): ?>
            <div class="debug-output">
                <h2 style="color: #4CAF50; margin-bottom: 15px;">📋 Debug Output:</h2>
                <?php foreach ($debugInfo as $line): ?>
                    <div class="debug-line">
                        <?php echo htmlspecialchars($line); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($loginSuccess): ?>
            <div class="success-box">
                <h2>✅ LOGIN WORKS!</h2>
                <p>The login is successful here! You should be able to login on the actual login page now.</p>
                <a href="/SarprasONE/Aplikasi/public/login.php" class="back-link">→ Go to Login Page</a>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px;">
            <a href="/SarprasONE/Aplikasi/public/debug_login.php" class="back-link">← Back to Debug Tool</a>
            <a href="/SarprasONE/Aplikasi/public/login.php" class="back-link">→ Go to Login Page</a>
        </div>
    </div>
</body>

</html>