<?php
/**
 * Return Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/Equipment.php';
require_once __DIR__ . '/Borrowing.php';

class ReturnModel
{
    private $db;
    private $equipmentModel;
    private $borrowingModel;

    public function __construct()
    {
        $this->db = getDB();
        $this->equipmentModel = new Equipment();
        $this->borrowingModel = new Borrowing();
    }

    /**
     * Get all returns
     */
    public function getAll($filters = [])
    {
        $sql = "SELECT r.*, b.user_id, b.equipment_id, b.borrow_date,
                u.full_name as borrower_name, e.name as equipment_name, e.code as equipment_code,
                inspector.full_name as inspector_name
                FROM returns r
                JOIN borrowings b ON r.borrowing_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                JOIN users inspector ON r.inspected_by = inspector.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['condition'])) {
            $sql .= " AND r.condition_on_return = ?";
            $params[] = $filters['condition'];
        }

        if (!empty($filters['equipment_id'])) {
            $sql .= " AND b.equipment_id = ?";
            $params[] = $filters['equipment_id'];
        }

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $sql .= " AND r.return_date BETWEEN ? AND ?";
            $params[] = $filters['start_date'];
            $params[] = $filters['end_date'];
        }

        $sql .= " ORDER BY r.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get return by ID
     */
    public function findById($id)
    {
        $sql = "SELECT r.*, b.user_id, b.equipment_id, b.borrow_date, b.estimated_return_date,
                u.full_name as borrower_name, e.name as equipment_name, e.code as equipment_code,
                inspector.full_name as inspector_name
                FROM returns r
                JOIN borrowings b ON r.borrowing_id = b.id
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                JOIN users inspector ON r.inspected_by = inspector.id
                WHERE r.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get return by borrowing ID
     */
    public function findByBorrowingId($borrowingId)
    {
        $stmt = $this->db->prepare("SELECT * FROM returns WHERE borrowing_id = ?");
        $stmt->execute([$borrowingId]);
        return $stmt->fetch();
    }

    /**
     * Record return with condition inspection (Stock tracked via borrowings status)
     */
    public function recordReturn($data)
    {
        try {
            $this->db->beginTransaction();

            $borrowing = $this->borrowingModel->findById($data['borrowing_id']);

            if (!$borrowing) {
                throw new Exception('Peminjaman tidak ditemukan');
            }

            if ($borrowing['status'] === STATUS_RETURNED) {
                throw new Exception('Peminjaman sudah dikembalikan');
            }

            // Insert return record
            $sql = "INSERT INTO returns (borrowing_id, return_date, returned_quantity, condition_on_return, 
                    damage_description, damage_photo, damage_category, inspected_by, notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);

            $returnedQty = $data['returned_quantity'] ?? $borrowing['quantity'];

            $stmt->execute([
                $data['borrowing_id'],
                $data['return_date'],
                $returnedQty,
                $data['condition_on_return'],
                $data['damage_description'] ?? null,
                $data['damage_photo'] ?? null,
                $data['damage_category'] ?? null,
                $data['inspected_by'] ?? getCurrentUserId(),
                $data['notes'] ?? null
            ]);

            $returnId = $this->db->lastInsertId();

            $returnId = $this->db->lastInsertId();

            // Update borrowing status and save return details to borrowings table too
            $stmt = $this->db->prepare("UPDATE borrowings SET 
                status = ?, 
                actual_return_date = ?,
                return_notes = ?,
                return_photo = ?,
                damage_assessment = ?
                WHERE id = ?");

            $stmt->execute([
                STATUS_RETURNED,
                $data['return_date'],
                $data['notes'] ?? null,
                $data['damage_photo'] ?? null,
                $data['damage_assessment'] ?? null,
                $data['borrowing_id']
            ]);

            // Update equipment condition if damaged or lost
            if ($data['condition_on_return'] !== CONDITION_GOOD) {
                $newCondition = $data['condition_on_return'];

                // Record condition history
                $stmt = $this->db->prepare("INSERT INTO condition_history (equipment_id, return_id, previous_condition, new_condition, description, photo, recorded_by) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?)");
                $equipment = $this->equipmentModel->findById($borrowing['equipment_id']);
                $stmt->execute([
                    $borrowing['equipment_id'],
                    $returnId,
                    $equipment['current_condition'],
                    $newCondition,
                    $data['damage_description'] ?? null,
                    $data['damage_photo'] ?? null,
                    getCurrentUserId()
                ]);

                // Update equipment current condition
                $stmt = $this->db->prepare("UPDATE equipment SET current_condition = ? WHERE id = ?");
                $stmt->execute([$newCondition, $borrowing['equipment_id']]);
            }

            $this->db->commit();

            // Log activity
            $equipment = $this->equipmentModel->findById($borrowing['equipment_id']);
            logActivity(getCurrentUserId(), 'RECORD_RETURN', 'Mencatat pengembalian: ' . $equipment['name'] . ' (' . $returnedQty . ' unit, Kondisi: ' . $data['condition_on_return'] . ')');

            return ['success' => true, 'message' => 'Pengembalian berhasil dicatat', 'id' => $returnId];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal mencatat pengembalian: ' . $e->getMessage()];
        }
    }

    /**
     * Get return history
     */
    public function getHistory($filters = [])
    {
        return $this->getAll($filters);
    }

    /**
     * Get damage statistics
     */
    public function getDamageStatistics($filters = [])
    {
        $sql = "SELECT condition_on_return, COUNT(*) as count FROM returns";
        $params = [];

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $sql .= " WHERE return_date BETWEEN ? AND ?";
            $params[] = $filters['start_date'];
            $params[] = $filters['end_date'];
        }

        $sql .= " GROUP BY condition_on_return";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
