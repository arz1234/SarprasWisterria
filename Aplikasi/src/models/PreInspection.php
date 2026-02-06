<?php

/**
 * PreInspection Model - TIER 2 Feature
 * Handles pre-borrow inspection data and operations
 */

require_once __DIR__ . '/../config/database.php';

class PreInspection
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Create new pre-borrow inspection
     */
    public function create($data)
    {
        try {
            $this->db->beginTransaction();

            // Insert main inspection record
            $sql = "INSERT INTO pre_borrow_inspections 
                    (borrowing_id, equipment_id, inspector_id, overall_condition, notes, photo_path) 
                    VALUES (:borrowing_id, :equipment_id, :inspector_id, :overall_condition, :notes, :photo_path)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':borrowing_id' => $data['borrowing_id'],
                ':equipment_id' => $data['equipment_id'],
                ':inspector_id' => $data['inspector_id'],
                ':overall_condition' => $data['overall_condition'],
                ':notes' => $data['notes'] ?? null,
                ':photo_path' => $data['photo_path'] ?? null
            ]);

            $inspectionId = $this->db->lastInsertId();

            // Insert checklist items if provided
            if (!empty($data['checklist_items'])) {
                $this->addChecklistItems($inspectionId, $data['checklist_items']);
            }

            $this->db->commit();
            return $inspectionId;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Failed to create inspection: " . $e->getMessage());
        }
    }

    /**
     * Add checklist items to inspection
     */
    private function addChecklistItems($inspectionId, $items)
    {
        $sql = "INSERT INTO inspection_checklist_items 
                (inspection_id, item_name, is_checked, condition_notes) 
                VALUES (:inspection_id, :item_name, :is_checked, :condition_notes)";

        $stmt = $this->db->prepare($sql);

        foreach ($items as $item) {
            $stmt->execute([
                ':inspection_id' => $inspectionId,
                ':item_name' => $item['item_name'],
                ':is_checked' => $item['is_checked'] ?? false,
                ':condition_notes' => $item['condition_notes'] ?? null
            ]);
        }
    }

    /**
     * Get inspection by ID
     */
    public function getById($id)
    {
        $sql = "SELECT pi.*, 
                       e.name as equipment_name, 
                       e.code as equipment_code,
                       u.full_name as inspector_name,
                       b.borrow_date
                FROM pre_borrow_inspections pi
                LEFT JOIN equipment e ON pi.equipment_id = e.id
                LEFT JOIN users u ON pi.inspector_id = u.id
                LEFT JOIN borrowings b ON pi.borrowing_id = b.id
                WHERE pi.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $inspection = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($inspection) {
            // Get checklist items
            $inspection['checklist_items'] = $this->getChecklistItems($id);
        }

        return $inspection;
    }

    /**
     * Get checklist items for inspection
     */
    public function getChecklistItems($inspectionId)
    {
        $sql = "SELECT * FROM inspection_checklist_items 
                WHERE inspection_id = :inspection_id 
                ORDER BY id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':inspection_id' => $inspectionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get inspection by borrowing ID
     */
    public function getByBorrowingId($borrowingId)
    {
        $sql = "SELECT pi.*, 
                       e.name as equipment_name, 
                       e.code as equipment_code,
                       u.full_name as inspector_name
                FROM pre_borrow_inspections pi
                LEFT JOIN equipment e ON pi.equipment_id = e.id
                LEFT JOIN users u ON pi.inspector_id = u.id
                WHERE pi.borrowing_id = :borrowing_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':borrowing_id' => $borrowingId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all inspections with pagination
     */
    public function getAll($page = 1, $perPage = 20, $filters = [])
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];

        // Apply filters
        if (!empty($filters['equipment_id'])) {
            $where[] = "pi.equipment_id = :equipment_id";
            $params[':equipment_id'] = $filters['equipment_id'];
        }

        if (!empty($filters['inspector_id'])) {
            $where[] = "pi.inspector_id = :inspector_id";
            $params[':inspector_id'] = $filters['inspector_id'];
        }

        if (!empty($filters['condition'])) {
            $where[] = "pi.overall_condition = :condition";
            $params[':condition'] = $filters['condition'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(pi.inspection_date) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "DATE(pi.inspection_date) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT pi.*, 
                       e.name as equipment_name, 
                       e.code as equipment_code,
                       u.full_name as inspector_name,
                       b.borrow_date
                FROM pre_borrow_inspections pi
                LEFT JOIN equipment e ON pi.equipment_id = e.id
                LEFT JOIN users u ON pi.inspector_id = u.id
                LEFT JOIN borrowings b ON pi.borrowing_id = b.id
                $whereClause
                ORDER BY pi.inspection_date DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $params[':limit'] = $perPage;
        $params[':offset'] = $offset;

        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get total count for pagination
     */
    public function getTotalCount($filters = [])
    {
        $where = [];
        $params = [];

        // Apply same filters as getAll
        if (!empty($filters['equipment_id'])) {
            $where[] = "pi.equipment_id = :equipment_id";
            $params[':equipment_id'] = $filters['equipment_id'];
        }

        if (!empty($filters['inspector_id'])) {
            $where[] = "pi.inspector_id = :inspector_id";
            $params[':inspector_id'] = $filters['inspector_id'];
        }

        if (!empty($filters['condition'])) {
            $where[] = "pi.overall_condition = :condition";
            $params[':condition'] = $filters['condition'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(pi.inspection_date) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "DATE(pi.inspection_date) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT COUNT(*) as total 
                FROM pre_borrow_inspections pi
                $whereClause";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    /**
     * Update inspection
     */
    public function update($id, $data)
    {
        try {
            $this->db->beginTransaction();

            $sql = "UPDATE pre_borrow_inspections 
                    SET overall_condition = :overall_condition,
                        notes = :notes,
                        photo_path = :photo_path
                    WHERE id = :id";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':overall_condition' => $data['overall_condition'],
                ':notes' => $data['notes'] ?? null,
                ':photo_path' => $data['photo_path'] ?? null
            ]);

            // Update checklist items if provided
            if (isset($data['checklist_items'])) {
                // Delete existing items
                $this->deleteChecklistItems($id);
                // Add new items
                $this->addChecklistItems($id, $data['checklist_items']);
            }

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Failed to update inspection: " . $e->getMessage());
        }
    }

    /**
     * Delete checklist items
     */
    private function deleteChecklistItems($inspectionId)
    {
        $sql = "DELETE FROM inspection_checklist_items WHERE inspection_id = :inspection_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':inspection_id' => $inspectionId]);
    }

    /**
     * Delete inspection
     */
    public function delete($id)
    {
        try {
            $this->db->beginTransaction();

            // Delete checklist items first (cascade should handle this, but being explicit)
            $this->deleteChecklistItems($id);

            // Delete inspection
            $sql = "DELETE FROM pre_borrow_inspections WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            throw new Exception("Failed to delete inspection: " . $e->getMessage());
        }
    }

    /**
     * Get inspection statistics
     */
    public function getStatistics()
    {
        $sql = "SELECT 
                    COUNT(*) as total_inspections,
                    SUM(CASE WHEN overall_condition = 'Baik' THEN 1 ELSE 0 END) as baik,
                    SUM(CASE WHEN overall_condition = 'Rusak Ringan' THEN 1 ELSE 0 END) as rusak_ringan,
                    SUM(CASE WHEN overall_condition = 'Rusak Berat' THEN 1 ELSE 0 END) as rusak_berat
                FROM pre_borrow_inspections";

        $stmt = $this->db->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Upload inspection photo
     */
    public function uploadPhoto($file, $inspectionId)
    {
        // Require helper if not already loaded available globally
        if (!function_exists('uploadFile')) {
            require_once __DIR__ . '/../config/helpers.php';
        }

        // Use global uploadFile helper (supports Cloudinary)
        $upload = uploadFile($file, 'inspections');

        if ($upload['success']) {
            return $upload['path'];
        } else {
            throw new Exception("Failed to upload file: " . $upload['message']);
        }
    }
}
