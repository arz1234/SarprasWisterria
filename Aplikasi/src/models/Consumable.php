<?php
/**
 * Consumable Management Model
 * For disposable/single-use items
 */

class Consumable
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Request consumable usage
     */
    public function requestUsage($data)
    {
        try {
            // Check if equipment is consumable type
            $equipment = $this->db->prepare("SELECT * FROM equipment WHERE id = ? AND equipment_type = 'consumable'");
            $equipment->execute([$data['equipment_id']]);
            $item = $equipment->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                return ['success' => false, 'message' => 'Barang bukan jenis consumable atau tidak ditemukan'];
            }

            // Check stock
            if ($item['stock'] < $data['quantity_used']) {
                return ['success' => false, 'message' => 'Stok tidak cukup. Tersedia: ' . $item['stock']];
            }

            // Insert usage request
            $sql = "INSERT INTO consumable_usage (equipment_id, user_id, quantity_used, usage_date, purpose, notes, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['equipment_id'],
                $data['user_id'] ?? getCurrentUserId(),
                $data['quantity_used'],
                $data['usage_date'] ?? date('Y-m-d'),
                $data['purpose'],
                $data['notes'] ?? null
            ]);

            $id = $this->db->lastInsertId();

            // Log activity
            logActivity(
                getCurrentUserId(),
                'REQUEST_CONSUMABLE',
                "Request {$data['quantity_used']} unit {$item['name']}"
            );

            return ['success' => true, 'message' => 'Permintaan barang habis pakai berhasil diajukan', 'id' => $id];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Approve consumable usage (reduce stock)
     */
    public function approveUsage($id, $approverId)
    {
        try {
            $this->db->beginTransaction();

            // Get usage request
            $usage = $this->db->prepare("SELECT cu.*, e.name as equipment_name FROM consumable_usage cu 
                                         LEFT JOIN equipment e ON cu.equipment_id = e.id
                                         WHERE cu.id = ?");
            $usage->execute([$id]);
            $request = $usage->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                throw new Exception('Request tidak ditemukan');
            }

            if ($request['status'] !== 'pending') {
                throw new Exception('Request sudah diproses');
            }

            // Get current stock
            $eq = $this->db->prepare("SELECT stock FROM equipment WHERE id = ?");
            $eq->execute([$request['equipment_id']]);
            $equipment = $eq->fetch(PDO::FETCH_ASSOC);

            $previousStock = $equipment['stock'];
            $newStock = $previousStock - $request['quantity_used'];

            if ($newStock < 0) {
                throw new Exception('Stok tidak mencukupi untuk approval');
            }

            // Update usage status
            $update = $this->db->prepare("UPDATE consumable_usage SET status = 'approved', approved_by = ? WHERE id = ?");
            $update->execute([$approverId, $id]);

            // Reduce stock
            $updateStock = $this->db->prepare("UPDATE equipment SET stock = ? WHERE id = ?");
            $updateStock->execute([$newStock, $request['equipment_id']]);

            // Log stock movement
            $logStock = $this->db->prepare("INSERT INTO stock_movements 
                (equipment_id, movement_type, quantity, reason, reference_type, reference_id, previous_stock, new_stock, created_by)
                VALUES (?, 'out', ?, 'usage', 'consumable_usage', ?, ?, ?, ?)");
            $logStock->execute([
                $request['equipment_id'],
                $request['quantity_used'],
                $id,
                $previousStock,
                $newStock,
                $approverId
            ]);

            // Log activity
            logActivity($approverId, 'APPROVE_CONSUMABLE', "Approved {$request['quantity_used']} unit {$request['equipment_name']}");

            $this->db->commit();

            return ['success' => true, 'message' => 'Penggunaan disetujui, stok dikurangi'];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Reject consumable usage
     */
    public function rejectUsage($id, $approverId, $reason = null)
    {
        try {
            $stmt = $this->db->prepare("UPDATE consumable_usage SET status = 'rejected', approved_by = ?, notes = ? WHERE id = ?");
            $stmt->execute([$approverId, $reason, $id]);

            logActivity($approverId, 'REJECT_CONSUMABLE', "Rejected consumable request #$id");

            return ['success' => true, 'message' => 'Request ditolak'];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Get all usage requests
     */
    public function getUsageRequests($filters = [])
    {
        $sql = "SELECT cu.*, e.name as equipment_name, e.code, e.stock as current_stock, e.consumable_type,
                u.full_name as user_name, a.full_name as approver_name
                FROM consumable_usage cu
                LEFT JOIN equipment e ON cu.equipment_id = e.id
                LEFT JOIN users u ON cu.user_id = u.id
                LEFT JOIN users a ON cu.approved_by = a.id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND cu.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['user_id'])) {
            $sql .= " AND cu.user_id = ?";
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['equipment_id'])) {
            $sql .= " AND cu.equipment_id = ?";
            $params[] = $filters['equipment_id'];
        }

        $sql .= " ORDER BY cu.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get consumable items (equipment with type = consumable)
     */
    public function getConsumableItems()
    {
        $sql = "SELECT * FROM equipment WHERE equipment_type = 'consumable' AND deleted_at IS NULL ORDER BY name ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get statistics
     */
    public function getStats()
    {
        $stats = [
            'pending' => 0,
            'approved_month' => 0,
            'qty_used_month' => 0,
            'low_stock' => 0
        ];

        try {
            // Pending requests
            $res = $this->db->query("SELECT COUNT(*) FROM consumable_usage WHERE status = 'pending'");
            if ($res)
                $stats['pending'] = $res->fetchColumn();

            // Approved this month
            $res = $this->db->query("
                SELECT COUNT(*) FROM consumable_usage 
                WHERE status = 'approved' 
                AND MONTH(created_at) = MONTH(CURRENT_DATE())
                AND YEAR(created_at) = YEAR(CURRENT_DATE())
            ");
            if ($res)
                $stats['approved_month'] = $res->fetchColumn();

            // Total quantity used this month
            $res = $this->db->query("
                SELECT COALESCE(SUM(quantity_used), 0) FROM consumable_usage 
                WHERE status = 'approved' 
                AND MONTH(created_at) = MONTH(CURRENT_DATE())
                AND YEAR(created_at) = YEAR(CURRENT_DATE())
            ");
            if ($res)
                $stats['qty_used_month'] = $res->fetchColumn() ?: 0;

            // Low stock consumables
            $res = $this->db->query("
                SELECT COUNT(*) FROM equipment 
                WHERE equipment_type = 'consumable' 
                AND stock <= min_stock
                AND deleted_at IS NULL
            ");
            if ($res)
                $stats['low_stock'] = $res->fetchColumn();

        } catch (PDOException $e) {
            // Return defaults if tables missing
        }

        return $stats;
    }

    /**
     * Get usage by ID
     */
    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT cu.*, e.name as equipment_name, e.code,
            u.full_name as user_name, a.full_name as approver_name
            FROM consumable_usage cu
            LEFT JOIN equipment e ON cu.equipment_id = e.id
            LEFT JOIN users u ON cu.user_id = u.id
            LEFT JOIN users a ON cu.approved_by = a.id
            WHERE cu.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
