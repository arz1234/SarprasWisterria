<?php
/**
 * Audit Log Model
 * Full audit trail & compliance logging
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';

class AuditLog
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
        $this->ensureAuditTable();
    }

    /**
     * Ensure audit_logs table exists
     */
    private function ensureAuditTable()
    {
        $sql = "CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            username VARCHAR(100) NULL,
            role VARCHAR(50) NULL,
            action VARCHAR(100) NOT NULL,
            entity_type VARCHAR(50) NULL,
            entity_id INT NULL,
            description TEXT NULL,
            old_values TEXT NULL,
            new_values TEXT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            request_method VARCHAR(10) NULL,
            request_uri TEXT NULL,
            severity ENUM('info', 'warning', 'critical') DEFAULT 'info',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_action (action),
            INDEX idx_entity (entity_type, entity_id),
            INDEX idx_created_at (created_at),
            INDEX idx_severity (severity)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $this->db->exec($sql);
        } catch (PDOException $e) {
            error_log("Failed to create audit_logs table: " . $e->getMessage());
        }
    }

    /**
     * Log an audit event
     */
    public function log($data)
    {
        try {
            $sql = "INSERT INTO audit_logs (
                user_id, username, role, action, entity_type, entity_id,
                description, old_values, new_values, ip_address, user_agent,
                request_method, request_uri, severity
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $data['user_id'] ?? null,
                $data['username'] ?? null,
                $data['role'] ?? null,
                $data['action'],
                $data['entity_type'] ?? null,
                $data['entity_id'] ?? null,
                $data['description'] ?? null,
                isset($data['old_values']) ? json_encode($data['old_values']) : null,
                isset($data['new_values']) ? json_encode($data['new_values']) : null,
                $this->getClientIP(),
                $_SERVER['HTTP_USER_AGENT'] ?? null,
                $_SERVER['REQUEST_METHOD'] ?? null,
                $_SERVER['REQUEST_URI'] ?? null,
                $data['severity'] ?? 'info'
            ]);

            return ['success' => true, 'id' => $this->db->lastInsertId()];
        } catch (PDOException $e) {
            error_log("Failed to log audit: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get audit logs with filters
     */
    public function getLogs($filters = [])
    {
        $sql = "SELECT * FROM audit_logs WHERE 1=1";
        $params = [];

        // Filter by user
        if (!empty($filters['user_id'])) {
            $sql .= " AND user_id = ?";
            $params[] = $filters['user_id'];
        }

        // Filter by action
        if (!empty($filters['action'])) {
            $sql .= " AND action = ?";
            $params[] = $filters['action'];
        }

        // Filter by entity
        if (!empty($filters['entity_type'])) {
            $sql .= " AND entity_type = ?";
            $params[] = $filters['entity_type'];
        }

        if (!empty($filters['entity_id'])) {
            $sql .= " AND entity_id = ?";
            $params[] = $filters['entity_id'];
        }

        // Filter by severity
        if (!empty($filters['severity'])) {
            $sql .= " AND severity = ?";
            $params[] = $filters['severity'];
        }

        // Filter by date range
        if (!empty($filters['date_from'])) {
            $sql .= " AND created_at >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        // Search in description
        if (!empty($filters['search'])) {
            $sql .= " AND (description LIKE ? OR username LIKE ? OR action LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        // Pagination
        $limit = $filters['limit'] ?? 50;
        $offset = $filters['offset'] ?? 0;

        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = (int) $limit;
        $params[] = (int) $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get total count of logs (for pagination)
     */
    public function getLogsCount($filters = [])
    {
        $sql = "SELECT COUNT(*) FROM audit_logs WHERE 1=1";
        $params = [];

        if (!empty($filters['user_id'])) {
            $sql .= " AND user_id = ?";
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['action'])) {
            $sql .= " AND action = ?";
            $params[] = $filters['action'];
        }

        if (!empty($filters['entity_type'])) {
            $sql .= " AND entity_type = ?";
            $params[] = $filters['entity_type'];
        }

        if (!empty($filters['severity'])) {
            $sql .= " AND severity = ?";
            $params[] = $filters['severity'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND created_at >= ?";
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (description LIKE ? OR username LIKE ? OR action LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * Get audit statistics
     */
    public function getStatistics($dateFrom = null, $dateTo = null)
    {
        $stats = [];

        // Total logs
        $sql = "SELECT COUNT(*) FROM audit_logs";
        $params = [];

        if ($dateFrom && $dateTo) {
            $sql .= " WHERE created_at BETWEEN ? AND ?";
            $params = [$dateFrom, $dateTo . ' 23:59:59'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['total_logs'] = $stmt->fetchColumn();

        // Logs by action
        $sql = "SELECT action, COUNT(*) as count FROM audit_logs";
        if ($dateFrom && $dateTo) {
            $sql .= " WHERE created_at BETWEEN ? AND ?";
        }
        $sql .= " GROUP BY action ORDER BY count DESC LIMIT 10";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['by_action'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Logs by user
        $sql = "SELECT username, COUNT(*) as count FROM audit_logs WHERE username IS NOT NULL";
        if ($dateFrom && $dateTo) {
            $sql .= " AND created_at BETWEEN ? AND ?";
        }
        $sql .= " GROUP BY username ORDER BY count DESC LIMIT 10";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['by_user'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Logs by severity
        $sql = "SELECT severity, COUNT(*) as count FROM audit_logs";
        if ($dateFrom && $dateTo) {
            $sql .= " WHERE created_at BETWEEN ? AND ?";
        }
        $sql .= " GROUP BY severity";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['by_severity'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Recent critical events
        $sql = "SELECT * FROM audit_logs WHERE severity = 'critical'";
        if ($dateFrom && $dateTo) {
            $sql .= " AND created_at BETWEEN ? AND ?";
        }
        $sql .= " ORDER BY created_at DESC LIMIT 10";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['recent_critical'] = $stmt->fetchAll();

        return $stats;
    }

    /**
     * Export audit logs to CSV
     */
    public function exportToCSV($filters = [])
    {
        $logs = $this->getLogs(array_merge($filters, ['limit' => 999999, 'offset' => 0]));

        $filename = 'audit_log_' . date('Y-m-d_His') . '.csv';
        $filepath = __DIR__ . '/../../public/uploads/exports/' . $filename;

        // Create exports directory if not exists
        $dir = dirname($filepath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fp = fopen($filepath, 'w');

        // Add BOM for UTF-8
        fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Write header
        fputcsv($fp, [
            'ID',
            'Tanggal/Waktu',
            'User ID',
            'Username',
            'Role',
            'Action',
            'Entity Type',
            'Entity ID',
            'Description',
            'IP Address',
            'User Agent',
            'Request Method',
            'Request URI',
            'Severity'
        ]);

        // Write data
        foreach ($logs as $log) {
            fputcsv($fp, [
                $log['id'],
                $log['created_at'],
                $log['user_id'],
                $log['username'],
                $log['role'],
                $log['action'],
                $log['entity_type'],
                $log['entity_id'],
                $log['description'],
                $log['ip_address'],
                $log['user_agent'],
                $log['request_method'],
                $log['request_uri'],
                $log['severity']
            ]);
        }

        fclose($fp);

        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'count' => count($logs)
        ];
    }

    /**
     * Export audit logs to JSON
     */
    public function exportToJSON($filters = [])
    {
        $logs = $this->getLogs(array_merge($filters, ['limit' => 999999, 'offset' => 0]));

        $filename = 'audit_log_' . date('Y-m-d_His') . '.json';
        $filepath = __DIR__ . '/../../public/uploads/exports/' . $filename;

        // Create exports directory if not exists
        $dir = dirname($filepath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $export = [
            'exported_at' => date('Y-m-d H:i:s'),
            'total_records' => count($logs),
            'filters' => $filters,
            'logs' => $logs
        ];

        file_put_contents($filepath, json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'count' => count($logs)
        ];
    }

    /**
     * Delete old audit logs (for compliance - retention policy)
     */
    public function deleteOldLogs($daysToKeep = 365)
    {
        try {
            $sql = "DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$daysToKeep]);

            return [
                'success' => true,
                'deleted_count' => $stmt->rowCount()
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get client IP address
     */
    private function getClientIP()
    {
        $ipaddress = '';

        if (isset($_SERVER['HTTP_CLIENT_IP']))
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        else if (isset($_SERVER['HTTP_X_FORWARDED_FOR']))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        else if (isset($_SERVER['HTTP_X_FORWARDED']))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
        else if (isset($_SERVER['HTTP_FORWARDED_FOR']))
            $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
        else if (isset($_SERVER['HTTP_FORWARDED']))
            $ipaddress = $_SERVER['HTTP_FORWARDED'];
        else if (isset($_SERVER['REMOTE_ADDR']))
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        else
            $ipaddress = 'UNKNOWN';

        return $ipaddress;
    }

    /**
     * Log user login
     */
    public function logLogin($userId, $username, $role, $success = true)
    {
        return $this->log([
            'user_id' => $userId,
            'username' => $username,
            'role' => $role,
            'action' => $success ? 'LOGIN_SUCCESS' : 'LOGIN_FAILED',
            'description' => $success ? 'User berhasil login' : 'Percobaan login gagal',
            'severity' => $success ? 'info' : 'warning'
        ]);
    }

    /**
     * Log user logout
     */
    public function logLogout($userId, $username, $role)
    {
        return $this->log([
            'user_id' => $userId,
            'username' => $username,
            'role' => $role,
            'action' => 'LOGOUT',
            'description' => 'User logout',
            'severity' => 'info'
        ]);
    }

    /**
     * Log data changes (for compliance)
     */
    public function logDataChange($userId, $username, $role, $action, $entityType, $entityId, $oldValues, $newValues)
    {
        return $this->log([
            'user_id' => $userId,
            'username' => $username,
            'role' => $role,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => "Data {$entityType} #{$entityId} diubah",
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'severity' => 'info'
        ]);
    }

    /**
     * Log data deletion (critical event)
     */
    public function logDataDeletion($userId, $username, $role, $entityType, $entityId, $data)
    {
        return $this->log([
            'user_id' => $userId,
            'username' => $username,
            'role' => $role,
            'action' => 'DELETE_' . strtoupper($entityType),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => "Data {$entityType} #{$entityId} dihapus",
            'old_values' => $data,
            'severity' => 'critical'
        ]);
    }

    /**
     * Log permission changes (critical event)
     */
    public function logPermissionChange($userId, $username, $role, $targetUserId, $targetUsername, $changes)
    {
        return $this->log([
            'user_id' => $userId,
            'username' => $username,
            'role' => $role,
            'action' => 'PERMISSION_CHANGE',
            'entity_type' => 'user',
            'entity_id' => $targetUserId,
            'description' => "Permission user {$targetUsername} diubah",
            'new_values' => $changes,
            'severity' => 'critical'
        ]);
    }
}

/**
 * Helper function to log audit
 */
function auditLog($action, $description = null, $options = [])
{
    $audit = new AuditLog();

    $data = [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'action' => $action,
        'description' => $description
    ];

    // Merge with additional options
    $data = array_merge($data, $options);

    return $audit->log($data);
}
