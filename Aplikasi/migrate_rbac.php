<?php
/**
 * Database Migration Script for RBAC & Audit System
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/src/config/database.php';
require_once __DIR__ . '/src/config/rbac.php';

echo "=== SarprasONE RBAC & Audit Migration ===\n\n";

try {
    $db = getDB();

    // 1. Update users table to support new roles
    echo "1. Updating users table...\n";

    // Check if role column needs to be updated
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'role'");
    $roleColumn = $stmt->fetch();

    if ($roleColumn) {
        echo "   - Updating role column type...\n";
        $db->exec("ALTER TABLE users MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'siswa'");
        echo "   ✓ Role column updated\n";
    }

    // 2. Migrate existing roles to new RBAC roles
    echo "\n2. Migrating existing user roles...\n";

    // Map old roles to new roles
    $roleMigration = [
        'admin' => 'admin_sarpras',
        'operator' => 'petugas',
        'teacher' => 'guru',
        'user' => 'siswa'
    ];

    foreach ($roleMigration as $oldRole => $newRole) {
        $stmt = $db->prepare("UPDATE users SET role = ? WHERE role = ?");
        $stmt->execute([$newRole, $oldRole]);
        $count = $stmt->rowCount();

        if ($count > 0) {
            echo "   - Migrated {$count} users from '{$oldRole}' to '{$newRole}'\n";
        }
    }

    // 3. Create audit_logs table
    echo "\n3. Creating audit_logs table...\n";

    $auditTableSQL = "CREATE TABLE IF NOT EXISTS audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        username VARCHAR(100) NULL,
        role VARCHAR(50) NULL,
        action VARCHAR(100) NOT NULL,
        entity_type VARCHAR(50) NULL,
        entity_id INT NULL,
        description TEXT NULL,
        old_values TEXT NULL,
        new_values TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        request_method VARCHAR(10) NULL,
        request_uri TEXT NULL,
        severity ENUM('info', 'warning', 'critical') DEFAULT 'info',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_action (action),
        INDEX idx_entity (entity_type, entity_id),
        INDEX idx_created_at (created_at),
        INDEX idx_severity (severity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $db->exec($auditTableSQL);
    echo "   ✓ Audit logs table created\n";

    // 4. Create role_permissions table (for custom permissions)
    echo "\n4. Creating role_permissions table...\n";

    $rolePermissionsSQL = "CREATE TABLE IF NOT EXISTS role_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        role VARCHAR(50) NOT NULL,
        permission VARCHAR(100) NOT NULL,
        granted BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_role_permission (role, permission),
        INDEX idx_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $db->exec($rolePermissionsSQL);
    echo "   ✓ Role permissions table created\n";

    // 5. Create user_lab_assignments table (for Kepala Lab)
    echo "\n5. Creating user_lab_assignments table...\n";

    $labAssignmentsSQL = "CREATE TABLE IF NOT EXISTS user_lab_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        lab_name VARCHAR(100) NOT NULL,
        room_name VARCHAR(100) NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $db->exec($labAssignmentsSQL);
    echo "   ✓ User lab assignments table created\n";

    // 6. Skip encryption columns for now (optional feature)
    echo "\n6. Encryption columns (optional - can be added later)...\n";
    echo "   - Skipped for now\n";

    // 7. Check if we need to create a super admin
    echo "\n7. Checking for Super Admin...\n";

    $stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'");
    $superAdminCount = $stmt->fetchColumn();

    if ($superAdminCount == 0) {
        echo "   - No Super Admin found. Creating default Super Admin...\n";

        // Create super admin
        $hashedPassword = password_hash('superadmin123', PASSWORD_BCRYPT);
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'superadmin',
            $hashedPassword,
            'Super Administrator',
            'superadmin@sarprasone.com',
            'super_admin',
            1
        ]);

        echo "   ✓ Super Admin created!\n";
        echo "     Username: superadmin\n";
        echo "     Password: superadmin123\n";
        echo "     ⚠️  IMPORTANT: Please change this password immediately!\n";
    } else {
        echo "   ✓ Super Admin already exists ({$superAdminCount} found)\n";
    }

    // 8. Create initial audit log entry
    echo "\n8. Creating initial audit log entry...\n";

    $stmt = $db->prepare("INSERT INTO audit_logs (user_id, username, role, action, description, severity) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        null,
        'System',
        'system',
        'SYSTEM_MIGRATION',
        'RBAC & Audit system migration completed successfully',
        'info'
    ]);

    echo "   ✓ Initial audit log created\n";

    // 9. Summary
    echo "\n=== Migration Summary ===\n";

    $stmt = $db->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $roleCounts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    echo "\nUser Distribution by Role:\n";
    foreach ($roleCounts as $role => $count) {
        $roleInfo = RBAC::getRoles()[$role] ?? ['name' => $role];
        echo "  - {$roleInfo['name']}: {$count} users\n";
    }

    $stmt = $db->query("SELECT COUNT(*) FROM audit_logs");
    $auditCount = $stmt->fetchColumn();
    echo "\nTotal Audit Logs: {$auditCount}\n";

    echo "\n✓ Migration completed successfully!\n\n";
    echo "Next Steps:\n";
    echo "1. Login as Super Admin (superadmin / superadmin123)\n";
    echo "2. Change the Super Admin password\n";
    echo "3. Access RBAC Management at: /public/admin/rbac_management.php\n";
    echo "4. Access Audit Logs at: /public/admin/audit_logs.php\n";
    echo "5. Assign appropriate roles to existing users\n\n";

} catch (PDOException $e) {
    echo "\n❌ Migration failed: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
