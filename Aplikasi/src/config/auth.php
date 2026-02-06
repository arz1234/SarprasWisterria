<?php
/**
 * Authentication and Authorization Functions
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/../models/AuditLog.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Get current user ID
 */
function getCurrentUserId()
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role (always lowercase for consistent checking)
 */
function getCurrentUserRole()
{
    return isset($_SESSION['user_role']) ? strtolower($_SESSION['user_role']) : null;
}

/**
 * Alias for getCurrentUserRole - for compatibility
 */
function getUserRole()
{
    return getCurrentUserRole();
}

/**
 * Get current user data
 */
function getCurrentUser()
{
    if (!isLoggedIn()) {
        return null;
    }

    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, full_name, email, profile_photo, role FROM users WHERE id = ? AND is_active = 1 AND deleted_at IS NULL");
        $stmt->execute([getCurrentUserId()]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Check if user has specific role (supports string or array)
 */
function hasRole($role)
{
    $currentRole = getCurrentUserRole();

    if (is_array($role)) {
        // Convert all allowed roles to lowercase
        $allowedRoles = array_map('strtolower', $role);
        return in_array($currentRole, $allowedRoles);
    }

    return $currentRole === strtolower($role);
}

/**
 * Check if user is admin
 */
function isAdmin()
{
    $role = getCurrentUserRole();
    return $role === 'admin' || $role === 'admin_sarpras' || $role === 'super_admin';
}

/**
 * Check if user is operator (or admin)
 */
function isOperator()
{
    $role = getCurrentUserRole();
    return $role === 'operator' || $role === 'petugas' || isAdmin();
}

/**
 * Check if user is teacher
 */
function isTeacher()
{
    $role = getCurrentUserRole();
    return $role === 'teacher' || $role === 'guru';
}

/**
 * Check if user is regular user (student)
 */
function isRegularUser()
{
    $role = getCurrentUserRole();
    return $role === 'user' || $role === 'siswa';
}

/**
 * Check if user has admin or operator role
 */
function isAdminOrOperator()
{
    return isAdmin() || isOperator();
}

/**
 * Require login - redirect to login if not authenticated
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: /SarprasONE/Aplikasi/public/login.php');
        exit;
    }
}

/**
 * Require specific role - redirect if unauthorized
 */
function requireRole($role)
{
    requireLogin();

    if (!hasRole($role)) {
        $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini.';
        redirectToDashboard();
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin()
{
    requireLogin();

    if (isAdmin()) {
        return;
    }

    $_SESSION['error'] = 'Akses ditolak. Halaman ini khusus Administrator.';
    redirectToDashboard();
    exit;
}

/**
 * Require operator role
 */
function requireOperator()
{
    requireLogin();

    if (isOperator()) {
        return;
    }

    $_SESSION['error'] = 'Akses ditolak. Halaman ini khusus Petugas/Operator.';
    redirectToDashboard();
    exit;
}

/**
 * Require teacher role
 */
function requireTeacher()
{
    requireLogin();

    if (isTeacher()) {
        return;
    }

    $_SESSION['error'] = 'Akses ditolak. Halaman ini khusus Guru.';
    redirectToDashboard();
    exit;
}

/**
 * Require user role
 */
function requireUser()
{
    requireLogin();

    if (isRegularUser()) {
        return;
    }

    $_SESSION['error'] = 'Akses ditolak. Halaman ini khusus Siswa/User.';
    redirectToDashboard();
    exit;
}

/**
 * Require admin or operator role
 */
function requireAdminOrOperator()
{
    requireLogin();

    if (isAdminOrOperator()) {
        return;
    }

    $_SESSION['error'] = 'Akses ditolak. Halaman ini khusus Admin atau Operator.';
    redirectToDashboard();
    exit;
}

/**
 * Login user
 */
function login($identifier, $password)
{
    try {
        error_log("login() - START - Identifier: " . $identifier);

        $db = getDB();

        // Allow login by Username OR NIP OR NIS
        // IMPORTANT: Also check deleted_at to prevent deleted users from logging in
        $stmt = $db->prepare("SELECT id, username, password, full_name, email, role, nip, nis FROM users WHERE (username = ? OR nip = ? OR nis = ?) AND is_active = 1 AND deleted_at IS NULL");
        $stmt->execute([$identifier, $identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user) {
            error_log("login() - User NOT FOUND for identifier: " . $identifier);

            // Log failed login attempt
            $audit = new AuditLog();
            $audit->logLogin(null, $identifier, null, false);

            return false;
        }

        error_log("login() - User found: " . $user['username'] . " (ID: " . $user['id'] . ", Role: " . $user['role'] . ")");
        error_log("login() - Password hash length: " . strlen($user['password']));
        error_log("login() - Verifying password...");

        if (!empty($user['password'])) {
            $passwordVerified = password_verify($password, $user['password']);
        } else {
            $passwordVerified = false;
        }
        error_log("login() - password_verify result: " . ($passwordVerified ? "TRUE" : "FALSE"));

        // Fallback: Check if user has NO password set (empty/null) and is using NIP/NIS
        if (!$passwordVerified && empty($user['password'])) {
            error_log("login() - Password empty in DB, checking NIP/NIS fallback");

            // For Teachers: Allow login if password matches NIP
            if (in_array($user['role'], ['teacher', 'guru']) && !empty($user['nip']) && $password == $user['nip']) {
                error_log("login() - Fallback SUCCESS: Password matches NIP");
                $passwordVerified = true;

                // Optional: Automatically set value as hashed password for security?
                // For now, we follow instructions strictly to just "allow" it.
            }
            // For Students/Users: Allow login if password matches NIS
            elseif (in_array($user['role'], ['user', 'siswa', 'student']) && !empty($user['nis']) && $password == $user['nis']) {
                error_log("login() - Fallback SUCCESS: Password matches NIS");
                $passwordVerified = true;
            }
        }

        if ($user && $passwordVerified) {
            error_log("login() - Setting session data...");

            // Set session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['role'] = $user['role']; // For RBAC compatibility
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['nip'] = $user['nip'];
            $_SESSION['nis'] = $user['nis'];
            $_SESSION['last_activity'] = time();

            error_log("login() - Session data set successfully");
            error_log("login() - Session ID: " . session_id());

            // Log successful login with audit
            try {
                $audit = new AuditLog();
                $audit->logLogin($user['id'], $user['username'], $user['role'], true);

                // Also log to activity_logs for backward compatibility
                logActivity($user['id'], 'LOGIN', 'User login ke sistem');
                error_log("login() - Activity logged successfully");
            } catch (Exception $e) {
                error_log("login() - WARNING: Failed to log activity: " . $e->getMessage());
                // Don't fail login if activity logging fails
            }

            error_log("login() - SUCCESS - Returning true");
            return true;
        }

        // Log failed login attempt
        $audit = new AuditLog();
        $audit->logLogin($user['id'], $user['username'], $user['role'], false);

        error_log("login() - FAILED - Password verification failed");
        return false;
    } catch (PDOException $e) {
        error_log("login() - DATABASE ERROR: " . $e->getMessage());
        return false;
    } catch (Exception $e) {
        error_log("login() - GENERAL ERROR: " . $e->getMessage());
        return false;
    }
}

/**
 * Logout user
 */
function logout()
{
    if (isLoggedIn()) {
        // Log logout with audit
        try {
            $audit = new AuditLog();
            $audit->logLogout(getCurrentUserId(), $_SESSION['username'] ?? null, getCurrentUserRole());

            // Also log to activity_logs for backward compatibility
            logActivity(getCurrentUserId(), 'LOGOUT', 'User logout dari sistem');
        } catch (Exception $e) {
            error_log("logout() - WARNING: Failed to log activity: " . $e->getMessage());
        }
    }

    session_unset();
    session_destroy();
    header('Location: /SarprasONE/Aplikasi/public/login.php');
    exit;
}

/**
 * Redirect to appropriate dashboard based on role
 */
function redirectToDashboard()
{
    $role = getCurrentUserRole();

    switch ($role) {
        case ROLE_ADMIN:
            header('Location: /SarprasONE/Aplikasi/public/admin/dashboard.php');
        case 'admin':
        case 'admin_sarpras':
        case 'super_admin':
            header('Location: /SarprasONE/Aplikasi/public/admin/dashboard.php');
            break;
        case 'operator':
        case 'petugas':
            header('Location: /SarprasONE/Aplikasi/public/operator/dashboard.php');
            break;
        case 'teacher':
        case 'guru':
            header('Location: /SarprasONE/Aplikasi/public/user/dashboard.php');
            break;
        case 'user':
        case 'siswa':
            header('Location: /SarprasONE/Aplikasi/public/user/dashboard.php');
            break;
        default:
            // Jika role tidak dikenal (misal sisa super_admin yg belum dirollback), redirect login
            session_unset();
            session_destroy();
            header('Location: /SarprasONE/Aplikasi/public/login.php?error=invalid_role_' . $role);
            break;
    }
    exit;
}

/**
 * Hash password
 */
function hashPassword($password)
{
    return password_hash($password, PASSWORD_BCRYPT);
}

/**
 * Generate CSRF token
 */
function generateCSRFToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check session timeout
 */
function checkSessionTimeout()
{
    if (isLoggedIn()) {
        $timeout = SESSION_TIMEOUT;
        $lastActivity = $_SESSION['last_activity'] ?? 0;

        if (time() - $lastActivity > $timeout) {
            logout();
        }

        $_SESSION['last_activity'] = time();
    }
}

/**
 * Log user activity
 */
function logActivity($userId, $action, $description = '', $ipAddress = null)
{
    try {
        $db = getDB();

        if ($ipAddress === null) {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $description, $ipAddress, $userAgent]);

        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Sanitize input
 */
function sanitize($input)
{
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = sanitize($value);
        }
        return $input;
    }

    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Check session timeout on every page load
checkSessionTimeout();
