<?php
/**
 * Role-Based Access Control (RBAC) Configuration
 * SarprasONE - School Infrastructure Management System
 */

// Define all roles in the system
if (!defined('ROLE_SUPER_ADMIN'))
    define('ROLE_SUPER_ADMIN', 'super_admin');
if (!defined('ROLE_ADMIN_SARPRAS'))
    define('ROLE_ADMIN_SARPRAS', 'admin_sarpras');
if (!defined('ROLE_KEPALA_LAB'))
    define('ROLE_KEPALA_LAB', 'kepala_lab');
if (!defined('ROLE_PETUGAS'))
    define('ROLE_PETUGAS', 'petugas');
if (!defined('ROLE_GURU'))
    define('ROLE_GURU', 'guru');
if (!defined('ROLE_SISWA'))
    define('ROLE_SISWA', 'siswa');

// Legacy role mappings for backward compatibility
if (!defined('ROLE_ADMIN'))
    define('ROLE_ADMIN', 'admin_sarpras'); // Maps to admin_sarpras
if (!defined('ROLE_OPERATOR'))
    define('ROLE_OPERATOR', 'petugas'); // Maps to petugas
if (!defined('ROLE_USER'))
    define('ROLE_USER', 'siswa'); // Maps to siswa
if (!defined('ROLE_TEACHER'))
    define('ROLE_TEACHER', 'guru'); // Maps to guru

/**
 * Role hierarchy and permissions
 */
class RBAC
{
    /**
     * Get all available roles
     */
    public static function getRoles()
    {
        return [
            ROLE_SUPER_ADMIN => [
                'name' => 'Super Admin',
                'description' => 'Full access ke semua fitur',
                'level' => 1
            ],
            ROLE_ADMIN_SARPRAS => [
                'name' => 'Admin Sarpras',
                'description' => 'Manage alat, user, laporan (tidak boleh delete permanen data)',
                'level' => 2
            ],
            ROLE_KEPALA_LAB => [
                'name' => 'Kepala Lab/Ruang',
                'description' => 'Hanya manage asset & pinjam/kembalian di area mereka sendiri',
                'level' => 3
            ],
            ROLE_PETUGAS => [
                'name' => 'Petugas',
                'description' => 'Proses peminjaman, input pengembalian, manage pengaduan (tidak bisa CRUD master data)',
                'level' => 4
            ],
            ROLE_GURU => [
                'name' => 'Guru/Staf',
                'description' => 'Hanya bisa pinjam alat, lihat riwayat sendiri',
                'level' => 5
            ],
            ROLE_SISWA => [
                'name' => 'Siswa',
                'description' => 'Terbatas pinjam alat (hanya tertentu), lihat riwayat sendiri',
                'level' => 6
            ]
        ];
    }

    /**
     * Get role level (lower number = higher privilege)
     */
    public static function getRoleLevel($role)
    {
        $roles = self::getRoles();
        return $roles[$role]['level'] ?? 999;
    }

    /**
     * Check if a role has higher or equal privilege than another
     */
    public static function hasHigherOrEqualPrivilege($role1, $role2)
    {
        return self::getRoleLevel($role1) <= self::getRoleLevel($role2);
    }

    /**
     * Define permissions for each module/action
     */
    public static function getPermissions()
    {
        return [
            // User Management
            'user.view' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'user.create' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'user.update' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'user.delete' => [ROLE_SUPER_ADMIN], // Only super admin can delete users
            'user.assign_role' => [ROLE_SUPER_ADMIN],
            'user.assign_permission' => [ROLE_SUPER_ADMIN],

            // Equipment Management
            'equipment.view' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS, ROLE_GURU, ROLE_SISWA],
            'equipment.create' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB],
            'equipment.update' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB],
            'equipment.delete' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'equipment.delete_permanent' => [ROLE_SUPER_ADMIN], // Only super admin can permanently delete

            // Category Management
            'category.view' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS],
            'category.create' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'category.update' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'category.delete' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],

            // Borrowing Management
            'borrowing.view_all' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS],
            'borrowing.view_own' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS, ROLE_GURU, ROLE_SISWA],
            'borrowing.create' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS, ROLE_GURU, ROLE_SISWA],
            'borrowing.approve' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS],
            'borrowing.reject' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS],
            'borrowing.return' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS],
            'borrowing.delete' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],

            // Complaint Management
            'complaint.view_all' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_PETUGAS],
            'complaint.view_own' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS, ROLE_GURU, ROLE_SISWA],
            'complaint.create' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS, ROLE_GURU, ROLE_SISWA],
            'complaint.update' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_PETUGAS],
            'complaint.delete' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],

            // Report Management
            'report.view' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_PETUGAS],
            'report.export' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],

            // Audit & Compliance
            'audit.view' => [ROLE_SUPER_ADMIN],
            'audit.export' => [ROLE_SUPER_ADMIN],
            'audit.delete' => [ROLE_SUPER_ADMIN],

            // System Settings
            'settings.view' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
            'settings.update' => [ROLE_SUPER_ADMIN],

            // Data Encryption
            'encryption.manage' => [ROLE_SUPER_ADMIN],

            // Barang Bekas/Afkir
            'afkir.view' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_GURU],
            'afkir.create' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB, ROLE_GURU],
            'afkir.update' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS, ROLE_KEPALA_LAB],
            'afkir.delete' => [ROLE_SUPER_ADMIN, ROLE_ADMIN_SARPRAS],
        ];
    }

    /**
     * Check if user has permission
     */
    public static function hasPermission($userRole, $permission)
    {
        $permissions = self::getPermissions();

        if (!isset($permissions[$permission])) {
            return false;
        }

        return in_array($userRole, $permissions[$permission]);
    }

    /**
     * Check if user can access a resource
     */
    public static function canAccess($userRole, $permission)
    {
        return self::hasPermission($userRole, $permission);
    }

    /**
     * Get all permissions for a role
     */
    public static function getRolePermissions($role)
    {
        $permissions = self::getPermissions();
        $rolePermissions = [];

        foreach ($permissions as $permission => $roles) {
            if (in_array($role, $roles)) {
                $rolePermissions[] = $permission;
            }
        }

        return $rolePermissions;
    }

    /**
     * Check if user can manage another user (based on role hierarchy)
     */
    public static function canManageUser($managerRole, $targetRole)
    {
        // Super admin can manage everyone
        if ($managerRole === ROLE_SUPER_ADMIN) {
            return true;
        }

        // Admin sarpras can manage everyone except super admin
        if ($managerRole === ROLE_ADMIN_SARPRAS && $targetRole !== ROLE_SUPER_ADMIN) {
            return true;
        }

        // Kepala lab can only manage users in their lab/room
        // This requires additional context (lab/room assignment)

        return false;
    }

    /**
     * Get accessible roles for user creation
     */
    public static function getAccessibleRoles($userRole)
    {
        $allRoles = self::getRoles();
        $accessible = [];

        foreach ($allRoles as $role => $info) {
            if (self::canManageUser($userRole, $role)) {
                $accessible[$role] = $info;
            }
        }

        return $accessible;
    }
}

/**
 * Helper function to check permission
 */
function hasPermission($permission)
{
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        return false;
    }

    return RBAC::hasPermission($_SESSION['role'], $permission);
}

/**
 * Helper function to require permission (redirect if not authorized)
 */
function requirePermission($permission, $redirectUrl = '/public/login.php')
{
    if (!hasPermission($permission)) {
        $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini';
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Helper function to check if user can manage another user
 */
function canManageUser($targetRole)
{
    if (!isset($_SESSION['role'])) {
        return false;
    }

    return RBAC::canManageUser($_SESSION['role'], $targetRole);
}
