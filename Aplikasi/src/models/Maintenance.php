<?php
/**
 * Maintenance Model
 * Handles preventive maintenance schedules and logs
 * SarprasONE
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class Maintenance
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Create new maintenance schedule (Preventive)
     */
    public function createSchedule($data)
    {
        try {
            $sql = "INSERT INTO maintenance_schedules 
                    (equipment_id, frequency_type, frequency_value, last_maintenance_date, 
                     next_maintenance_date, description, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['equipment_id'],
                $data['frequency_type'],
                $data['frequency_value'],
                $data['last_maintenance_date'] ?? null,
                $data['next_maintenance_date'],
                $data['description'] ?? null,
                $data['is_active'] ?? 1
            ]);

            return ['success' => true, 'id' => $this->db->lastInsertId(), 'message' => 'Jadwal maintenance berhasil dibuat'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal membuat jadwal: ' . $e->getMessage()];
        }
    }

    /**
     * Get all schedules
     */
    public function getSchedules($filters = [])
    {
        $sql = "SELECT ms.*, 
                       e.name as equipment_name, 
                       e.code as equipment_code,
                       e.location,
                       c.name as category_name,
                       DATEDIFF(ms.next_maintenance_date, CURDATE()) as days_until
                FROM maintenance_schedules ms
                JOIN equipment e ON ms.equipment_id = e.id
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['status'])) {
            if ($filters['status'] === 'overdue') {
                $sql .= " AND ms.next_maintenance_date < CURDATE()";
            } elseif ($filters['status'] === 'upcoming') {
                $sql .= " AND ms.next_maintenance_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
            }
        }

        $sql .= " ORDER BY ms.next_maintenance_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create maintenance log (Execute Maintenance)
     */
    public function createLog($data)
    {
        try {
            $this->db->beginTransaction();

            // Insert log
            $sql = "INSERT INTO maintenance_logs 
                    (equipment_id, schedule_id, complaint_id, start_date, maintenance_type, 
                     description, technician_name, vendor_name, cost, status, notes, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['equipment_id'],
                $data['schedule_id'] ?? null,
                $data['complaint_id'] ?? null,
                $data['start_date'],
                $data['maintenance_type'], // preventive/corrective
                $data['description'],
                $data['technician_name'] ?? null,
                $data['vendor_name'] ?? null,
                $data['cost'] ?? 0,
                $data['status'] ?? 'scheduled',
                $data['notes'] ?? null,
                getCurrentUserId()
            ]);

            $logId = $this->db->lastInsertId();

            // If status is completed, update schedule if exists
            if (($data['status'] ?? '') === 'completed' && !empty($data['schedule_id'])) {
                $this->updateNextSchedule($data['schedule_id'], $data['start_date']);
            }

            $this->db->commit();
            return ['success' => true, 'id' => $logId, 'message' => 'Maintenance berhasil dicatat'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal mencatat maintenance: ' . $e->getMessage()];
        }
    }

    /**
     * Update log status (e.g. from in_progress to completed)
     */
    public function updateLogStatus($id, $status, $completionDate = null, $cost = null, $notes = null)
    {
        try {
            $fields = "status = ?";
            $params = [$status];

            if ($completionDate) {
                $fields .= ", completion_date = ?";
                $params[] = $completionDate;
            }
            if ($cost !== null) {
                $fields .= ", cost = ?";
                $params[] = $cost;
            }
            if ($notes) {
                $fields .= ", notes = ?";
                $params[] = $notes;
            }

            $params[] = $id; // WHERE clause

            $sql = "UPDATE maintenance_logs SET $fields WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            // Handle schedule update if completed
            if ($status === 'completed') {
                $log = $this->getLogById($id);
                if ($log['schedule_id']) {
                    $this->updateNextSchedule($log['schedule_id'], $completionDate ?? date('Y-m-d'));
                }
            }

            return ['success' => true, 'message' => 'Status maintenance diperbarui'];

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal update status: ' . $e->getMessage()];
        }
    }

    /**
     * Calculate and update next maintenance date
     */
    private function updateNextSchedule($scheduleId, $lastDate)
    {
        $sql = "SELECT * FROM maintenance_schedules WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$scheduleId]);
        $schedule = $stmt->fetch();

        if ($schedule) {
            $nextDate = $lastDate;
            $val = $schedule['frequency_value'];

            switch ($schedule['frequency_type']) {
                case 'days':
                    $nextDate = date('Y-m-d', strtotime("$lastDate +$val days"));
                    break;
                case 'weeks':
                    $nextDate = date('Y-m-d', strtotime("$lastDate +$val weeks"));
                    break;
                case 'months':
                    $nextDate = date('Y-m-d', strtotime("$lastDate +$val months"));
                    break;
            }

            $updateSql = "UPDATE maintenance_schedules 
                          SET last_maintenance_date = ?, next_maintenance_date = ? 
                          WHERE id = ?";
            $this->db->prepare($updateSql)->execute([$lastDate, $nextDate, $scheduleId]);
        }
    }

    public function getLogs($filters = [])
    {
        $sql = "SELECT ml.*, 
                       e.name as equipment_name, 
                       e.code as equipment_code,
                       u.full_name as created_by_name
                FROM maintenance_logs ml
                JOIN equipment e ON ml.equipment_id = e.id
                JOIN users u ON ml.created_by = u.id
                WHERE 1=1";

        $params = [];

        // Add filters logic here if needed

        $sql .= " ORDER BY ml.start_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLogById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM maintenance_logs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getStats()
    {
        // Total biaya - support both Indonesian and English status values
        $totalCost = $this->db->query("
            SELECT COALESCE(SUM(cost), 0) 
            FROM maintenance_logs 
            WHERE status IN ('completed', 'Selesai', 'selesai', 'Closed', 'closed', 'Done', 'done') 
            AND cost IS NOT NULL
        ")->fetchColumn();

        // Total schedules
        $totalSchedules = $this->db->query("
            SELECT COUNT(*) FROM maintenance_schedules WHERE deleted_at IS NULL
        ")->fetchColumn();

        // In progress count - support variants
        $inProgress = $this->db->query("
            SELECT COUNT(*) FROM maintenance_logs 
            WHERE status IN ('in_progress', 'Dalam Pengerjaan', 'dalam pengerjaan', 'Progress', 'progress')
        ")->fetchColumn();

        // Completed this month - support variants
        $completedMonth = $this->db->query("
            SELECT COUNT(*) FROM maintenance_logs 
            WHERE status IN ('completed', 'Selesai', 'selesai', 'Closed', 'closed', 'Done', 'done')
            AND MONTH(completion_date) = MONTH(CURRENT_DATE())
            AND YEAR(completion_date) = YEAR(CURRENT_DATE())
        ")->fetchColumn();

        // Monthly cost breakdown for chart (last 6 months) - support variants
        $monthlyCosts = $this->db->query("
            SELECT 
                DATE_FORMAT(completion_date, '%Y-%m') as month,
                COALESCE(SUM(cost), 0) as total_cost
            FROM maintenance_logs
            WHERE status IN ('completed', 'Selesai', 'selesai', 'Closed', 'closed', 'Done', 'done')
            AND completion_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY DATE_FORMAT(completion_date, '%Y-%m')
            ORDER BY month ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        return [
            'total_cost' => $totalCost,
            'total_schedules' => $totalSchedules,
            'in_progress' => $inProgress,
            'completed_this_month' => $completedMonth,
            'monthly_costs' => $monthlyCosts
        ];
    }
}
