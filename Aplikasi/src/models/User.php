<?php
/**
 * User Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class User
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get all users (excluding soft deleted)
     */
    public function getAll($filters = [])
    {
        $sql = "SELECT id, username, nip, nis, full_name, email, role, is_active, created_at FROM users WHERE deleted_at IS NULL";
        $params = [];

        if (!empty($filters['role'])) {
            $sql .= " AND role = ?";
            $params[] = $filters['role'];
        }

        if (isset($filters['is_active'])) {
            $sql .= " AND is_active = ?";
            $params[] = $filters['is_active'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (username LIKE ? OR nip LIKE ? OR nis LIKE ? OR full_name LIKE ? OR email LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get user by ID
     */
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT id, username, nip, nis, full_name, email, role, is_active, created_at FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get user by username
     */
    public function findByUsername($username)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    /**
     * Get user by NIP
     */
    public function findByNip($nip)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE nip = ?");
        $stmt->execute([$nip]);
        return $stmt->fetch();
    }

    /**
     * Get user by NIS
     */
    public function findByNis($nis)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE nis = ?");
        $stmt->execute([$nis]);
        return $stmt->fetch();
    }

    /**
     * Create new user
     */
    public function create($data)
    {
        try {
            // Check if username already exists
            if ($this->findByUsername($data['username'])) {
                return ['success' => false, 'message' => 'Username sudah digunakan'];
            }

            // Check if NIP already exists (if provided)
            if (!empty($data['nip'])) {
                if ($this->findByNip($data['nip'])) {
                    return ['success' => false, 'message' => 'NIP sudah digunakan'];
                }
            }

            // Check if NIS already exists (if provided)
            if (!empty($data['nis'])) {
                if ($this->findByNis($data['nis'])) {
                    return ['success' => false, 'message' => 'NIS sudah digunakan'];
                }
            }

            // Validate email if provided
            if (!empty($data['email']) && !isValidEmail($data['email'])) {
                return ['success' => false, 'message' => 'Format email tidak valid'];
            }

            $sql = "INSERT INTO users (username, nip, nis, password, full_name, email, role, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);

            $hashedPassword = hashPassword($data['password']);
            $isActive = $data['is_active'] ?? 1;

            $stmt->execute([
                $data['username'],
                $data['nip'] ?? null,
                $data['nis'] ?? null,
                $hashedPassword,
                $data['full_name'],
                $data['email'] ?? null,
                $data['role'],
                $isActive
            ]);

            $userId = $this->db->lastInsertId();

            // Log activity
            logActivity(getCurrentUserId(), 'CREATE_USER', 'Membuat user baru: ' . $data['username']);

            return ['success' => true, 'message' => 'User berhasil dibuat', 'id' => $userId];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal membuat user: ' . $e->getMessage()];
        }
    }

    /**
     * Update user
     */
    public function update($id, $data)
    {
        try {
            // Check if username is taken by another user
            $existingUser = $this->findByUsername($data['username']);
            if ($existingUser && $existingUser['id'] != $id) {
                return ['success' => false, 'message' => 'Username sudah digunakan'];
            }

            // Check if NIP is taken by another user
            if (!empty($data['nip'])) {
                $existingNip = $this->findByNip($data['nip']);
                if ($existingNip && $existingNip['id'] != $id) {
                    return ['success' => false, 'message' => 'NIP sudah digunakan'];
                }
            }

            // Check if NIS is taken by another user
            if (!empty($data['nis'])) {
                $existingNis = $this->findByNis($data['nis']);
                if ($existingNis && $existingNis['id'] != $id) {
                    return ['success' => false, 'message' => 'NIS sudah digunakan'];
                }
            }

            // Validate email if provided
            if (!empty($data['email']) && !isValidEmail($data['email'])) {
                return ['success' => false, 'message' => 'Format email tidak valid'];
            }

            $sql = "UPDATE users SET username = ?, nip = ?, nis = ?, full_name = ?, email = ?, role = ?, is_active = ?";
            $params = [
                $data['username'],
                $data['nip'] ?? null,
                $data['nis'] ?? null,
                $data['full_name'],
                $data['email'] ?? null,
                $data['role'],
                $data['is_active'] ?? 1
            ];

            // Add password to update if provided
            if (!empty($data['password'])) {
                $sql .= ", password = ?";
                $params[] = hashPassword($data['password']);
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            // Log activity
            logActivity(getCurrentUserId(), 'UPDATE_USER', 'Mengupdate user: ' . $data['username']);

            return ['success' => true, 'message' => 'User berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate user: ' . $e->getMessage()];
        }
    }

    /**
     * Delete user (SOFT DELETE - mark as deleted instead of removing)
     */
    public function delete($id)
    {
        try {
            // Prevent deleting own account
            if ($id == getCurrentUserId()) {
                return ['success' => false, 'message' => 'Tidak dapat menghapus akun sendiri'];
            }

            $user = $this->findById($id);

            if (!$user) {
                return ['success' => false, 'message' => 'User tidak ditemukan'];
            }

            // Check if deleted_at column exists, if not add it
            $checkColumn = $this->db->query("SHOW COLUMNS FROM users LIKE 'deleted_at'");
            if ($checkColumn->rowCount() == 0) {
                $this->db->exec("ALTER TABLE users ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at");
            }

            // Soft delete: set deleted_at timestamp
            $stmt = $this->db->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);

            // Log activity
            logActivity(getCurrentUserId(), 'DELETE_USER', 'Menghapus user (soft delete): ' . $user['username']);

            return ['success' => true, 'message' => 'User berhasil dihapus'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menghapus user: ' . $e->getMessage()];
        }
    }

    /**
     * Change password
     */
    public function changePassword($userId, $oldPassword, $newPassword)
    {
        try {
            // Get user
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['success' => false, 'message' => 'User tidak ditemukan'];
            }

            // Verify old password
            if (!password_verify($oldPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Password lama tidak sesuai'];
            }

            // Validate new password
            if (strlen($newPassword) < 6) {
                return ['success' => false, 'message' => 'Password baru minimal 6 karakter'];
            }

            // Update password
            $hashedPassword = hashPassword($newPassword);
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);

            // Log activity
            logActivity($userId, 'CHANGE_PASSWORD', 'Mengubah password');

            return ['success' => true, 'message' => 'Password berhasil diubah'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengubah password: ' . $e->getMessage()];
        }
    }

    /**
     * Get user statistics
     */
    public function getStatistics()
    {
        $stats = [];

        // Total users by role
        $stmt = $this->db->query("SELECT role, COUNT(*) as count FROM users WHERE is_active = 1 GROUP BY role");
        $stats['by_role'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Total active users
        $stmt = $this->db->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
        $stats['total_active'] = $stmt->fetchColumn();

        // Total inactive users
        $stmt = $this->db->query("SELECT COUNT(*) FROM users WHERE is_active = 0");
        $stats['total_inactive'] = $stmt->fetchColumn();

        return $stats;
    }

    /**
     * Update user profile (name, email)
     */
    public function updateProfile($id, $data)
    {
        try {
            // Validate email if provided
            if (!empty($data['email']) && !isValidEmail($data['email'])) {
                return ['success' => false, 'message' => 'Format email tidak valid'];
            }

            $sql = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $data['full_name'],
                $data['email'] ?? null,
                $id
            ]);

            // Log activity
            logActivity($id, 'UPDATE_PROFILE', 'Mengupdate profil');

            return ['success' => true, 'message' => 'Profil berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate profil: ' . $e->getMessage()];
        }
    }

    /**
     * Upload profile photo
     */
    public function uploadProfilePhoto($userId, $file)
    {
        try {
            // Use helper function for upload (supports cloud & local)
            // 'profiles' is the subdirectory
            $upload = uploadFile($file, 'profiles');

            if (!$upload['success']) {
                return ['success' => false, 'message' => $upload['message']];
            }

            // Get new filename/path
            // Local: 'profiles/filename.jpg'
            // Cloud: 'https://res.cloudinary.com/...'
            $filename = $upload['path'];

            // Get current user to delete old photo
            $stmt = $this->db->prepare("SELECT profile_photo FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            // Delete old photo if exists
            if ($user && !empty($user['profile_photo'])) {
                // Try helper delete first
                $deleted = deleteFile($user['profile_photo']);

                // Fallback for legacy local files (just filename)
                if (!$deleted && !filter_var($user['profile_photo'], FILTER_VALIDATE_URL)) {
                    // Try removing manual prefix if it was stored as just filename
                    $legacyPath = __DIR__ . '/../../public/uploads/profiles/' . $user['profile_photo'];
                    if (file_exists($legacyPath)) {
                        unlink($legacyPath);
                    }
                }
            }

            // Update database
            $stmt = $this->db->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
            $stmt->execute([$filename, $userId]);

            // Log activity
            logActivity($userId, 'UPLOAD_PROFILE_PHOTO', 'Mengupload foto profil');

            return ['success' => true, 'message' => 'Foto profil berhasil diupload', 'filename' => $filename];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Gagal mengupload foto: ' . $e->getMessage()];
        }
    }

    /**
     * Delete profile photo
     */
    public function deleteProfilePhoto($userId)
    {
        try {
            // Get current photo
            $stmt = $this->db->prepare("SELECT profile_photo FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if ($user && !empty($user['profile_photo'])) {
                // Try deleteFile helper first
                $deleted = deleteFile($user['profile_photo']);

                // Fallback legacy deletion
                if (!$deleted && !filter_var($user['profile_photo'], FILTER_VALIDATE_URL)) {
                    $legacyPath = __DIR__ . '/../../public/uploads/profiles/' . $user['profile_photo'];
                    if (file_exists($legacyPath)) {
                        unlink($legacyPath);
                    }
                }

                // Update database
                $stmt = $this->db->prepare("UPDATE users SET profile_photo = NULL WHERE id = ?");
                $stmt->execute([$userId]);

                // Log activity
                logActivity($userId, 'DELETE_PROFILE_PHOTO', 'Menghapus foto profil');

                return ['success' => true, 'message' => 'Foto profil berhasil dihapus'];
            }

            return ['success' => false, 'message' => 'Tidak ada foto profil'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Gagal menghapus foto: ' . $e->getMessage()];
        }
    }
}

