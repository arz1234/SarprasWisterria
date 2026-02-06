<?php
/**
 * Equipment Disposal Model
 * For write-off/disposal of damaged/unusable items
 */

class Disposal
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Create disposal request
     */
    public function create($data)
    {
        try {
            // Check stock
            $equipment = $this->db->prepare("SELECT * FROM equipment WHERE id = ?");
            $equipment->execute([$data['equipment_id']]);
            $item = $equipment->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                return ['success' => false, 'message' => 'Equipment tidak ditemukan'];
            }

            if ($item['stock'] < $data['quantity']) {
                return ['success' => false, 'message' => 'Stok tidak mencukupi. Tersedia: ' . $item['stock']];
            }

            // Handle photo upload if exists
            $photoPath = null;
            if (isset($data['photo']) && !empty($data['photo']['name'])) {
                $uploadResult = uploadFile($data['photo'], 'disposals');
                if ($uploadResult['success']) {
                    $photoPath = $uploadResult['path'];
                }
            }

            // Insert disposal record
            $sql = "INSERT INTO equipment_disposals 
                    (equipment_id, quantity, disposal_type, disposal_date, reason, condition_description, 
                     estimated_value, disposal_method, photo_evidence, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['equipment_id'],
                $data['quantity'],
                $data['disposal_type'],
                $data['disposal_date'] ?? date('Y-m-d'),
                $data['reason'],
                $data['condition_description'] ?? null,
                $data['estimated_value'] ?? 0,
                $data['disposal_method'] ?? 'destroy',
                $photoPath,
                $data['notes'] ?? null,
                $data['created_by'] ?? getCurrentUserId()
            ]);

            $id = $this->db->lastInsertId();

            // Log activity
            logActivity(
                getCurrentUserId(),
                'CREATE_DISPOSAL',
                "Created disposal for {$item['name']} (qty: {$data['quantity']})"
            );

            return ['success' => true, 'message' => 'Pengajuan disposal berhasil dibuat', 'id' => $id];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Approve disposal (reduce stock permanently)
     */
    public function approve($id, $approverId)
    {
        try {
            $this->db->beginTransaction();

            // Get disposal
            $stmt = $this->db->prepare("SELECT d.*, e.name as equipment_name FROM equipment_disposals d
                                        LEFT JOIN equipment e ON d.equipment_id = e.id
                                        WHERE d.id = ?");
            $stmt->execute([$id]);
            $disposal = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$disposal) {
                throw new Exception('Disposal tidak ditemukan');
            }

            if ($disposal['approved_by']) {
                throw new Exception('Disposal sudah disetujui sebelumnya');
            }

            // Get current stock
            $eq = $this->db->prepare("SELECT stock FROM equipment WHERE id = ?");
            $eq->execute([$disposal['equipment_id']]);
            $equipment = $eq->fetch(PDO::FETCH_ASSOC);

            $previousStock = $equipment['stock'];
            $newStock = $previousStock - $disposal['quantity'];

            if ($newStock < 0) {
                throw new Exception('Stok tidak mencukupi untuk disposal (current: ' . $previousStock . ', requested: ' . $disposal['quantity'] . ')');
            }

            // Approve disposal
            $approveStmt = $this->db->prepare("UPDATE equipment_disposals SET approved_by = ?, approved_at = NOW() WHERE id = ?");
            $approveStmt->execute([$approverId, $id]);

            // Reduce stock
            $updateStock = $this->db->prepare("UPDATE equipment SET stock = ? WHERE id = ?");
            $updateStock->execute([$newStock, $disposal['equipment_id']]);

            // Log stock movement
            $logStock = $this->db->prepare("INSERT INTO stock_movements 
                (equipment_id, movement_type, quantity, reason, reference_type, reference_id, previous_stock, new_stock, created_by, notes)
                VALUES (?, 'out', ?, 'disposal', 'equipment_disposals', ?, ?, ?, ?, ?)");
            $logStock->execute([
                $disposal['equipment_id'],
                $disposal['quantity'],
                $id,
                $previousStock,
                $newStock,
                $approverId,
                "Disposal: {$disposal['disposal_type']} - {$disposal['reason']}"
            ]);

            // Log activity
            logActivity($approverId, 'APPROVE_DISPOSAL', "Approved disposal of {$disposal['equipment_name']} (qty: {$disposal['quantity']})");

            $this->db->commit();

            return ['success' => true, 'message' => 'Disposal disetujui, stok dikurangi permanent'];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get all disposals
     */
    public function getAll($filters = [])
    {
        $sql = "SELECT d.*, e.name as equipment_name, e.code,
                u.full_name as created_by_name, a.full_name as approver_name
                FROM equipment_disposals d
                LEFT JOIN equipment e ON d.equipment_id = e.id
                LEFT JOIN users u ON d.created_by = u.id
                LEFT JOIN users a ON d.approved_by = a.id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['type'])) {
            $sql .= " AND d.disposal_type = ?";
            $params[] = $filters['type'];
        }

        if (!empty($filters['pending'])) {
            $sql .= " AND d.approved_by IS NULL";
        }

        if (!empty($filters['approved'])) {
            $sql .= " AND d.approved_by IS NOT NULL";
        }

        if (!empty($filters['equipment_id'])) {
            $sql .= " AND d.equipment_id = ?";
            $params[] = $filters['equipment_id'];
        }

        $sql .= " ORDER BY d.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get disposal by ID
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT d.*, e.name as equipment_name, e.code, e.stock as current_stock,
            u.full_name as created_by_name, a.full_name as approver_name
            FROM equipment_disposals d
            LEFT JOIN equipment e ON d.equipment_id = e.id
            LEFT JOIN users u ON d.created_by = u.id
            LEFT JOIN users a ON d.approved_by = a.id
            WHERE d.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get disposal statistics
     */
    public function getStats()
    {
        $stats = [
            'total' => 0,
            'pending' => 0,
            'this_month' => 0,
            'by_type' => [],
            'total_value' => 0,
            'monthly_trend' => []
        ];

        try {
            // Total disposals (approved)
            $res = $this->db->query("SELECT COUNT(*) FROM equipment_disposals WHERE approved_by IS NOT NULL");
            if ($res)
                $stats['total'] = $res->fetchColumn();

            // Pending approvals
            $res = $this->db->query("SELECT COUNT(*) FROM equipment_disposals WHERE approved_by IS NULL");
            if ($res)
                $stats['pending'] = $res->fetchColumn();

            // This month disposals
            $res = $this->db->query("
                SELECT COUNT(*) FROM equipment_disposals 
                WHERE approved_by IS NOT NULL
                AND MONTH(approved_at) = MONTH(CURRENT_DATE())
                AND YEAR(approved_at) = YEAR(CURRENT_DATE())
            ");
            if ($res)
                $stats['this_month'] = $res->fetchColumn();

            // By type
            $res = $this->db->query("
                SELECT disposal_type, COUNT(*) as count, SUM(quantity) as total_qty
                FROM equipment_disposals
                WHERE approved_by IS NOT NULL
                GROUP BY disposal_type
            ");
            if ($res)
                $stats['by_type'] = $res->fetchAll(PDO::FETCH_ASSOC);

            // Total estimated value lost
            $res = $this->db->query("
                SELECT COALESCE(SUM(estimated_value * quantity), 0) 
                FROM equipment_disposals 
                WHERE approved_by IS NOT NULL
            ");
            if ($res)
                $stats['total_value'] = $res->fetchColumn() ?: 0;

            // Monthly trend (last 6 months)
            $res = $this->db->query("
                SELECT 
                    DATE_FORMAT(approved_at, '%Y-%m') as month,
                    COUNT(*) as count,
                    SUM(quantity) as total_qty
                FROM equipment_disposals
                WHERE approved_by IS NOT NULL
                AND approved_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(approved_at, '%Y-%m')
                ORDER BY month ASC
            ");
            if ($res)
                $stats['monthly_trend'] = $res->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            // If table doesn't exist or other DB error, return valid defaults (already set)
            // Optionally log error
        }

        return $stats;
    }

    /**
     * Delete disposal (only if not approved yet)
     */
    public function delete($id)
    {
        try {
            // Check if approved
            $disposal = $this->getById($id);
            if (!$disposal) {
                return ['success' => false, 'message' => 'Disposal tidak ditemukan'];
            }

            if ($disposal['approved_by']) {
                return ['success' => false, 'message' => 'Tidak bisa menghapus disposal yang sudah disetujui'];
            }

            // Delete photo if exists
            if ($disposal['photo_evidence']) {
                @unlink(__DIR__ . '/../../public/uploads/' . $disposal['photo_evidence']);
            }

            $stmt = $this->db->prepare("DELETE FROM equipment_disposals WHERE id = ?");
            $stmt->execute([$id]);

            return ['success' => true, 'message' => 'Disposal berhasil dihapus'];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
}
