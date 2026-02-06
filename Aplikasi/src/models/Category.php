<?php
/**
 * Category Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class Category
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get all categories
     */
    public function getAll()
    {
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    /**
     * Get category by ID
     */
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Create category
     */
    public function create($data)
    {
        try {
            // Validate or auto-generate prefix
            $prefix = strtoupper(preg_replace('/[^a-zA-Z]/', '', $data['prefix'] ?? ''));
            if (empty($prefix)) {
                // Auto generate from name
                $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $data['name']), 0, 3));
                while (strlen($prefix) < 3)
                    $prefix .= 'X';
            }
            // Ensure exactly 3 chars just in case (though typically we want exactly 3)
            $prefix = substr($prefix, 0, 3);

            $sql = "INSERT INTO categories (name, description, image, prefix) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['name'],
                $data['description'] ?? null,
                $data['image'] ?? null,
                $prefix
            ]);

            $categoryId = $this->db->lastInsertId();

            // Log activity
            logActivity(getCurrentUserId(), 'CREATE_CATEGORY', 'Membuat kategori: ' . $data['name']);

            return ['success' => true, 'message' => 'Kategori berhasil dibuat', 'id' => $categoryId];
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                return ['success' => false, 'message' => 'Prefix Kode "' . $prefix . '" sudah digunakan. Silakan gunakan prefix lain.'];
            }
            return ['success' => false, 'message' => 'Gagal membuat kategori: ' . $e->getMessage()];
        }
    }

    /**
     * Update category
     */
    public function update($id, $data)
    {
        try {
            $sql = "UPDATE categories SET name = ?, description = ?";
            $params = [
                $data['name'],
                $data['description'] ?? null
            ];

            // Update image if provided
            if (isset($data['image'])) {
                $sql .= ", image = ?";
                $params[] = $data['image'];
            }

            // Only update prefix if provided
            if (isset($data['prefix'])) {
                $prefix = strtoupper(preg_replace('/[^a-zA-Z]/', '', $data['prefix']));
                if (!empty($prefix)) {
                    $sql .= ", prefix = ?";
                    $params[] = substr($prefix, 0, 3);
                }
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            // Log activity
            logActivity(getCurrentUserId(), 'UPDATE_CATEGORY', 'Mengupdate kategori: ' . $data['name']);

            return ['success' => true, 'message' => 'Kategori berhasil diupdate'];
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                return ['success' => false, 'message' => 'Prefix Kode sudah digunakan oleh kategori lain.'];
            }
            return ['success' => false, 'message' => 'Gagal mengupdate kategori: ' . $e->getMessage()];
        }
    }

    /**
     * Delete category
     */
    public function delete($id)
    {
        try {
            // Check if category is used by equipment
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM equipment WHERE category_id = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                return ['success' => false, 'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $count . ' alat'];
            }

            $category = $this->findById($id);

            // Constraint Fix: Delete related keywords first
            $this->db->prepare("DELETE FROM equipment_keywords WHERE category_id = ?")->execute([$id]);

            $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);

            // Log activity
            logActivity(getCurrentUserId(), 'DELETE_CATEGORY', 'Menghapus kategori: ' . $category['name']);

            return ['success' => true, 'message' => 'Kategori berhasil dihapus'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menghapus kategori: ' . $e->getMessage()];
        }
    }

    /**
     * Get category with equipment count
     */
    public function getWithEquipmentCount()
    {
        $sql = "SELECT c.*, COUNT(e.id) as equipment_count 
                FROM categories c 
                LEFT JOIN equipment e ON c.id = e.category_id 
                GROUP BY c.id 
                ORDER BY c.name ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
