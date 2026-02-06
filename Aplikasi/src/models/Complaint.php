<?php
/**
 * Complaint Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class Complaint
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get all complaints
     */
    public function getAll($filters = [])
    {
        $sql = "SELECT c.*, u.full_name as reporter_name, cat.name as category_name
                FROM complaints c
                JOIN users u ON c.user_id = u.id
                LEFT JOIN categories cat ON c.category_id = cat.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND c.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['priority'])) {
            $sql .= " AND c.priority = ?";
            $params[] = $filters['priority'];
        }

        if (!empty($filters['user_id'])) {
            $sql .= " AND c.user_id = ?";
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (c.title LIKE ? OR c.description LIKE ? OR c.location LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY c.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get complaint by ID
     */
    public function findById($id)
    {
        $sql = "SELECT c.*, u.full_name as reporter_name, u.email as reporter_email, cat.name as category_name
                FROM complaints c
                JOIN users u ON c.user_id = u.id
                LEFT JOIN categories cat ON c.category_id = cat.id
                WHERE c.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get complaints by user
     */
    public function getByUser($userId)
    {
        return $this->getAll(['user_id' => $userId]);
    }

    /**
     * Get recent complaints
     */
    public function getRecent($limit = 5)
    {
        $sql = "SELECT c.*, u.full_name as reporter_name, cat.name as category_name
                FROM complaints c
                JOIN users u ON c.user_id = u.id
                LEFT JOIN categories cat ON c.category_id = cat.id
                ORDER BY c.created_at DESC
                LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Create complaint
     */
    public function create($data)
    {
        try {
            $sql = "INSERT INTO complaints (user_id, title, description, location, equipment_type, category_id, priority, photo, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $data['user_id'] ?? getCurrentUserId(),
                $data['title'],
                $data['description'],
                $data['location'],
                $data['equipment_type'] ?? null,
                $data['category_id'] ?? null,
                $data['priority'] ?? PRIORITY_MEDIUM,
                $data['photo'] ?? null,
                COMPLAINT_PENDING
            ]);

            $complaintId = $this->db->lastInsertId();

            // Log activity
            logActivity(getCurrentUserId(), 'SUBMIT_COMPLAINT', 'Mengajukan pengaduan: ' . $data['title']);

            return ['success' => true, 'message' => 'Pengaduan berhasil diajukan', 'id' => $complaintId];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengajukan pengaduan: ' . $e->getMessage()];
        }
    }

    /**
     * Update complaint status
     */
    public function updateStatus($id, $status)
    {
        try {
            $complaint = $this->findById($id);

            if (!$complaint) {
                return ['success' => false, 'message' => 'Pengaduan tidak ditemukan'];
            }

            $stmt = $this->db->prepare("UPDATE complaints SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);

            // Log activity
            logActivity(getCurrentUserId(), 'UPDATE_COMPLAINT_STATUS', 'Mengubah status pengaduan ID: ' . $id . ' menjadi ' . $status);

            return ['success' => true, 'message' => 'Status pengaduan berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate status: ' . $e->getMessage()];
        }
    }

    /**
     * Add note to complaint
     */
    public function addNote($complaintId, $note, $userId = null)
    {
        try {
            $sql = "INSERT INTO complaint_notes (complaint_id, user_id, note) VALUES (?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $complaintId,
                $userId ?? getCurrentUserId(),
                $note
            ]);

            // Update complaint updated_at
            $stmt = $this->db->prepare("UPDATE complaints SET updated_at = NOW() WHERE id = ?");
            $stmt->execute([$complaintId]);

            // Log activity
            logActivity(getCurrentUserId(), 'ADD_COMPLAINT_NOTE', 'Menambah catatan pada pengaduan ID: ' . $complaintId);

            return ['success' => true, 'message' => 'Catatan berhasil ditambahkan'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menambahkan catatan: ' . $e->getMessage()];
        }
    }

    /**
     * Get complaint notes
     */
    public function getNotes($complaintId)
    {
        $sql = "SELECT cn.*, u.full_name as author_name
                FROM complaint_notes cn
                JOIN users u ON cn.user_id = u.id
                WHERE cn.complaint_id = ?
                ORDER BY cn.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$complaintId]);
        return $stmt->fetchAll();
    }

    /**
     * Get complaint statistics
     */
    public function getStatistics($filters = [])
    {
        $stats = [];

        // Total by status
        $sql = "SELECT status, COUNT(*) as count FROM complaints";
        $params = [];

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $sql .= " WHERE created_at BETWEEN ? AND ?";
            $params[] = $filters['start_date'] . ' 00:00:00';
            $params[] = $filters['end_date'] . ' 23:59:59';
        }

        $sql .= " GROUP BY status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Total by priority
        $sql = "SELECT priority, COUNT(*) as count FROM complaints";
        $params = [];

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $sql .= " WHERE created_at BETWEEN ? AND ?";
            $params[] = $filters['start_date'] . ' 00:00:00';
            $params[] = $filters['end_date'] . ' 23:59:59';
        }

        $sql .= " GROUP BY priority";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['by_priority'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Total complaints
        $stats['total'] = array_sum($stats['by_status']);

        // Pending complaints
        $stmt = $this->db->query("SELECT COUNT(*) FROM complaints WHERE status = '" . COMPLAINT_PENDING . "'");
        $stats['pending'] = $stmt->fetchColumn();

        return $stats;
    }
}
