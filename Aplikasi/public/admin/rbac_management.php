<?php
/**
 * RBAC Management Page
 * Manage roles and permissions
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/rbac.php';
require_once __DIR__ . '/../../src/models/User.php';
require_once __DIR__ . '/../../src/models/AuditLog.php';

// Require Super Admin access only
requireLogin();
if (!hasPermission('user.assign_role')) {
    $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini. Hanya Super Admin yang dapat mengelola RBAC.';
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'RBAC Management';
$userModel = new User();
$audit = new AuditLog();

// Handle role assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'assign_role') {
        $userId = $_POST['user_id'];
        $newRole = $_POST['new_role'];
        
        // Get current user data
        $targetUser = $userModel->findById($userId);
        
        if ($targetUser) {
            $oldRole = $targetUser['role'];
            
            // Update role
            $result = $userModel->update($userId, [
                'username' => $targetUser['username'],
                'nip' => $targetUser['nip'],
                'nis' => $targetUser['nis'],
                'full_name' => $targetUser['full_name'],
                'email' => $targetUser['email'],
                'role' => $newRole,
                'is_active' => $targetUser['is_active']
            ]);
            
            if ($result['success']) {
                // Log permission change
                $audit->logPermissionChange(
                    getCurrentUserId(),
                    $_SESSION['username'],
                    getCurrentUserRole(),
                    $userId,
                    $targetUser['username'],
                    ['old_role' => $oldRole, 'new_role' => $newRole]
                );
                
                $_SESSION['success'] = 'Role berhasil diubah dari ' . $oldRole . ' ke ' . $newRole;
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        header('Location: rbac_management.php');
        exit;
    }
}

// Get all users
$users = $userModel->getAll();
$roles = RBAC::getRoles();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - SarprasONE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --dark-bg: #1e1b4b;
            --card-bg: #2d2a54;
        }

        body {
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        .main-container {
            padding: 2rem;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.3);
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }

        .role-badge {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .role-super_admin { background: linear-gradient(135deg, #dc2626, #991b1b); color: white; }
        .role-admin_sarpras { background: linear-gradient(135deg, #7c3aed, #5b21b6); color: white; }
        .role-kepala_lab { background: linear-gradient(135deg, #2563eb, #1e40af); color: white; }
        .role-petugas { background: linear-gradient(135deg, #059669, #047857); color: white; }
        .role-guru { background: linear-gradient(135deg, #d97706, #b45309); color: white; }
        .role-siswa { background: linear-gradient(135deg, #64748b, #475569); color: white; }

        .permission-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .permission-item {
            padding: 0.5rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.875rem;
        }

        .permission-item:last-child {
            border-bottom: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.4);
        }
    </style>
</head>
<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-container">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-2"><i class="bi bi-shield-lock"></i> RBAC Management</h1>
                    <p class="mb-0">Kelola Role & Permission pengguna sistem</p>
                </div>
                <a href="audit_logs.php" class="btn btn-light">
                    <i class="bi bi-file-text"></i> Lihat Audit Log
                </a>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- Role Hierarchy -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4"><i class="bi bi-diagram-3"></i> Hierarki Role</h5>
                <div class="row">
                    <?php foreach ($roles as $roleKey => $roleInfo): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="role-badge role-<?= $roleKey ?> me-2">
                                            Level <?= $roleInfo['level'] ?>
                                        </span>
                                        <h6 class="mb-0"><?= $roleInfo['name'] ?></h6>
                                    </div>
                                    <p class="text-muted small mb-3"><?= $roleInfo['description'] ?></p>
                                    
                                    <button class="btn btn-sm btn-outline-primary" type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#permissions-<?= $roleKey ?>">
                                        <i class="bi bi-key"></i> Lihat Permissions
                                    </button>
                                    
                                    <div class="collapse mt-3" id="permissions-<?= $roleKey ?>">
                                        <div class="permission-list">
                                            <?php 
                                            $permissions = RBAC::getRolePermissions($roleKey);
                                            foreach ($permissions as $permission): 
                                            ?>
                                                <div class="permission-item">
                                                    <i class="bi bi-check-circle text-success"></i>
                                                    <small><?= $permission ?></small>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- User Role Assignment -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4"><i class="bi bi-people"></i> Kelola Role Pengguna</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>NIP/NIS</th>
                                <th>Role Saat Ini</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= $user['id'] ?></td>
                                    <td><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= htmlspecialchars($user['full_name']) ?></td>
                                    <td>
                                        <?php if ($user['nip']): ?>
                                            <span class="badge bg-info">NIP: <?= $user['nip'] ?></span>
                                        <?php endif; ?>
                                        <?php if ($user['nis']): ?>
                                            <span class="badge bg-secondary">NIS: <?= $user['nis'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?= $user['role'] ?>">
                                            <?= $roles[$user['role']]['name'] ?? $user['role'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#assignRoleModal"
                                                data-user-id="<?= $user['id'] ?>"
                                                data-username="<?= htmlspecialchars($user['username']) ?>"
                                                data-current-role="<?= $user['role'] ?>">
                                            <i class="bi bi-pencil"></i> Ubah Role
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Role Modal -->
    <div class="modal fade" id="assignRoleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ubah Role Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="assign_role">
                        <input type="hidden" name="user_id" id="modal-user-id">
                        
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" id="modal-username" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Role Saat Ini</label>
                            <input type="text" class="form-control" id="modal-current-role" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Role Baru</label>
                            <select name="new_role" class="form-select" required>
                                <?php foreach ($roles as $roleKey => $roleInfo): ?>
                                    <option value="<?= $roleKey ?>">
                                        <?= $roleInfo['name'] ?> - <?= $roleInfo['description'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Perhatian:</strong> Perubahan role akan langsung berlaku dan tercatat dalam audit log.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle modal data
        const assignRoleModal = document.getElementById('assignRoleModal');
        assignRoleModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-user-id');
            const username = button.getAttribute('data-username');
            const currentRole = button.getAttribute('data-current-role');
            
            document.getElementById('modal-user-id').value = userId;
            document.getElementById('modal-username').value = username;
            document.getElementById('modal-current-role').value = currentRole;
        });
    </script>
</body>
</html>
