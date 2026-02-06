<?php
/**
 * Report Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class Report
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get borrowing report
     */
    public function getBorrowingReport($startDate = null, $endDate = null)
    {
        $sql = "SELECT b.*, u.full_name as borrower_name, e.name as equipment_name, e.code as equipment_code,
                c.name as category_name, approver.full_name as approver_name
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users approver ON b.approved_by = approver.id
                WHERE 1=1";
        $params = [];

        if ($startDate && $endDate) {
            $sql .= " AND b.borrow_date BETWEEN ? AND ?";
            $params[] = $startDate;
            $params[] = $endDate;
        }

        $sql .= " ORDER BY b.borrow_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $borrowings = $stmt->fetchAll();

        // Get statistics
        $stats = [
            'total' => count($borrowings),
            'by_status' => [],
            'by_category' => [],
            'total_quantity' => 0
        ];

        foreach ($borrowings as $borrowing) {
            // Count by status
            $status = $borrowing['status'];
            $stats['by_status'][$status] = ($stats['by_status'][$status] ?? 0) + 1;

            // Count by category
            $category = $borrowing['category_name'] ?? 'Uncategorized';
            $stats['by_category'][$category] = ($stats['by_category'][$category] ?? 0) + 1;

            // Total quantity
            $stats['total_quantity'] += $borrowing['quantity'];
        }

        return [
            'data' => $borrowings,
            'statistics' => $stats
        ];
    }

    /**
     * Get complaint report
     */
    public function getComplaintReport($status = null, $startDate = null, $endDate = null)
    {
        $sql = "SELECT c.*, u.full_name as reporter_name, cat.name as category_name
                FROM complaints c
                JOIN users u ON c.user_id = u.id
                LEFT JOIN categories cat ON c.category_id = cat.id
                WHERE 1=1";
        $params = [];

        if ($status) {
            $sql .= " AND c.status = ?";
            $params[] = $status;
        }

        if ($startDate && $endDate) {
            $sql .= " AND c.created_at BETWEEN ? AND ?";
            $params[] = $startDate . ' 00:00:00';
            $params[] = $endDate . ' 23:59:59';
        }

        $sql .= " ORDER BY c.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $complaints = $stmt->fetchAll();

        // Get statistics
        $stats = [
            'total' => count($complaints),
            'by_status' => [],
            'by_priority' => [],
            'by_category' => []
        ];

        foreach ($complaints as $complaint) {
            // Count by status
            $complaintStatus = $complaint['status'];
            $stats['by_status'][$complaintStatus] = ($stats['by_status'][$complaintStatus] ?? 0) + 1;

            // Count by priority
            $priority = $complaint['priority'];
            $stats['by_priority'][$priority] = ($stats['by_priority'][$priority] ?? 0) + 1;

            // Count by category
            $category = $complaint['category_name'] ?? 'Uncategorized';
            $stats['by_category'][$category] = ($stats['by_category'][$category] ?? 0) + 1;
        }

        return [
            'data' => $complaints,
            'statistics' => $stats
        ];
    }

    /**
     * Get Asset Health Report
     */
    public function getAssetHealthReport()
    {
        $report = [];

        // 1. Equipment by condition
        $stmt = $this->db->query("
            SELECT e.current_condition, COUNT(*) as count, c.name as category_name
            FROM equipment e
            LEFT JOIN categories c ON e.category_id = c.id
            GROUP BY e.current_condition, c.name
            ORDER BY e.current_condition
        ");
        $report['by_condition'] = $stmt->fetchAll();

        // 2. Damaged equipment list
        $stmt = $this->db->query("
            SELECT e.*, c.name as category_name
            FROM equipment e
            LEFT JOIN categories c ON e.category_id = c.id
            WHERE e.current_condition IN ('" . CONDITION_MINOR_DAMAGE . "', '" . CONDITION_MAJOR_DAMAGE . "', '" . CONDITION_MAINTENANCE . "')
            ORDER BY 
                CASE e.current_condition
                    WHEN '" . CONDITION_MAJOR_DAMAGE . "' THEN 1
                    WHEN '" . CONDITION_MAINTENANCE . "' THEN 2
                    WHEN '" . CONDITION_MINOR_DAMAGE . "' THEN 3
                END
        ");
        $report['damaged_equipment'] = $stmt->fetchAll();

        // 3. Lost equipment
        $stmt = $this->db->query("
            SELECT e.*, c.name as category_name
            FROM equipment e
            LEFT JOIN categories c ON e.category_id = c.id
            WHERE e.current_condition = '" . CONDITION_LOST . "'
        ");
        $report['lost_equipment'] = $stmt->fetchAll();

        // 4. Frequently damaged equipment (from damage stats view)
        $stmt = $this->db->query("
            SELECT * FROM v_equipment_damage_stats
            WHERE damage_count > 0
            ORDER BY damage_count DESC
            LIMIT 10
        ");
        $report['frequently_damaged'] = $stmt->fetchAll();

        // 5. Recent condition changes
        $stmt = $this->db->query("
            SELECT ch.*, e.name as equipment_name, e.code as equipment_code,
                   u.full_name as recorded_by_name
            FROM condition_history ch
            JOIN equipment e ON ch.equipment_id = e.id
            JOIN users u ON ch.recorded_by = u.id
            ORDER BY ch.recorded_at DESC
            LIMIT 20
        ");
        $report['recent_condition_changes'] = $stmt->fetchAll();

        // 6. Equipment needing maintenance (damaged or old)
        $stmt = $this->db->query("
            SELECT e.*, c.name as category_name,
                   (SELECT COUNT(*) FROM condition_history WHERE equipment_id = e.id AND new_condition != '" . CONDITION_GOOD . "') as damage_history_count
            FROM equipment e
            LEFT JOIN categories c ON e.category_id = c.id
            WHERE e.current_condition IN ('" . CONDITION_MINOR_DAMAGE . "', '" . CONDITION_MAJOR_DAMAGE . "', '" . CONDITION_MAINTENANCE . "')
               OR (SELECT COUNT(*) FROM condition_history WHERE equipment_id = e.id AND new_condition != '" . CONDITION_GOOD . "') >= 3
            ORDER BY damage_history_count DESC
        ");
        $report['maintenance_needed'] = $stmt->fetchAll();

        // 7. Summary statistics
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_equipment,
                SUM(CASE WHEN current_condition = '" . CONDITION_GOOD . "' THEN 1 ELSE 0 END) as good_condition,
                SUM(CASE WHEN current_condition = '" . CONDITION_MINOR_DAMAGE . "' THEN 1 ELSE 0 END) as minor_damage,
                SUM(CASE WHEN current_condition = '" . CONDITION_MAJOR_DAMAGE . "' THEN 1 ELSE 0 END) as major_damage,
                SUM(CASE WHEN current_condition = '" . CONDITION_LOST . "' THEN 1 ELSE 0 END) as lost,
                SUM(CASE WHEN current_condition = '" . CONDITION_MAINTENANCE . "' THEN 1 ELSE 0 END) as maintenance
            FROM equipment
        ");
        $report['summary'] = $stmt->fetch();

        // Calculate health percentage
        $total = $report['summary']['total_equipment'];
        if ($total > 0) {
            $report['summary']['health_percentage'] = round(($report['summary']['good_condition'] / $total) * 100, 2);
        } else {
            $report['summary']['health_percentage'] = 0;
        }

        return $report;
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats()
    {
        $stats = [];

        // Total users
        $stmt = $this->db->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
        $stats['total_users'] = $stmt->fetchColumn();

        // Total equipment
        $stmt = $this->db->query("SELECT COUNT(*) FROM equipment");
        $stats['total_equipment'] = $stmt->fetchColumn();

        // Total stock
        $stmt = $this->db->query("SELECT SUM(stock) FROM equipment");
        $stats['total_stock'] = $stmt->fetchColumn();

        // Active borrowings
        $stmt = $this->db->query("SELECT COUNT(*) FROM borrowings WHERE status = '" . STATUS_ACTIVE . "'");
        $stats['active_borrowings'] = $stmt->fetchColumn();

        // Pending borrowings
        $stmt = $this->db->query("SELECT COUNT(*) FROM borrowings WHERE status = '" . STATUS_PENDING . "'");
        $stats['pending_borrowings'] = $stmt->fetchColumn();

        // Pending complaints
        $stmt = $this->db->query("SELECT COUNT(*) FROM complaints WHERE status = '" . COMPLAINT_PENDING . "'");
        $stats['pending_complaints'] = $stmt->fetchColumn();

        // Equipment health
        $stmt = $this->db->query("
            SELECT 
                SUM(CASE WHEN current_condition = '" . CONDITION_GOOD . "' THEN 1 ELSE 0 END) as good,
                SUM(CASE WHEN current_condition != '" . CONDITION_GOOD . "' THEN 1 ELSE 0 END) as needs_attention
            FROM equipment
        ");
        $health = $stmt->fetch();
        $stats['equipment_good'] = $health['good'];
        $stats['equipment_needs_attention'] = $health['needs_attention'];

        return $stats;
    }
}
