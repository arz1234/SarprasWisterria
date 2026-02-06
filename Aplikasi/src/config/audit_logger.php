<?php

/**
 * Enhanced Audit Logger - TIER 2 Feature
 * Detailed logging of all system activities
 */

require_once __DIR__ . '/database.php';

class AuditLogger
{
    private static $instance = null;
    private $db;

    private function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Log an activity with enhanced details
     */
    public function log($action, $description, $userId = null, $additionalData = [])
    {
        try {
            $startTime = microtime(true);

            // Get user ID from session if not provided
            if ($userId === null && isset($_SESSION['user_id'])) {
                $userId = $_SESSION['user_id'];
            }

            // Prepare log data
            $logData = [
                'user_id' => $userId,
                'action' => $action,
                'description' => $description,
                'ip_address' => $this->getClientIP(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
                'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
                'request_data' => !empty($additionalData['request_data']) ? json_encode($additionalData['request_data']) : null,
                'response_status' => $additionalData['response_status'] ?? 200,
                'execution_time' => microtime(true) - $startTime,
                'session_id' => session_id()
            ];

            $sql = "INSERT INTO activity_logs 
                    (user_id, action, description, ip_address, user_agent, 
                     request_method, request_uri, request_data, response_status, 
                     execution_time, session_id) 
                    VALUES 
                    (:user_id, :action, :description, :ip_address, :user_agent, 
                     :request_method, :request_uri, :request_data, :response_status, 
                     :execution_time, :session_id)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($logData);

            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            // Silent fail - don't break the application if logging fails
            error_log("Audit log failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log login attempt
     */
    public function logLogin($userId, $username, $success = true, $reason = '')
    {
        $action = $success ? 'LOGIN_SUCCESS' : 'LOGIN_FAILED';
        $description = $success
            ? "User $username logged in successfully"
            : "Failed login attempt for $username: $reason";

        return $this->log($action, $description, $userId, [
            'request_data' => ['username' => $username],
            'response_status' => $success ? 200 : 401
        ]);
    }

    /**
     * Log logout
     */
    public function logLogout($userId, $username)
    {
        return $this->log('LOGOUT', "User $username logged out", $userId);
    }

    /**
     * Log data creation
     */
    public function logCreate($entity, $entityId, $userId, $data = [])
    {
        return $this->log(
            'CREATE_' . strtoupper($entity),
            "Created new $entity (ID: $entityId)",
            $userId,
            ['request_data' => $data]
        );
    }

    /**
     * Log data update
     */
    public function logUpdate($entity, $entityId, $userId, $beforeData = [], $afterData = [])
    {
        $changes = $this->getChanges($beforeData, $afterData);

        return $this->log(
            'UPDATE_' . strtoupper($entity),
            "Updated $entity (ID: $entityId)",
            $userId,
            ['request_data' => ['changes' => $changes]]
        );
    }

    /**
     * Log data deletion
     */
    public function logDelete($entity, $entityId, $userId, $data = [])
    {
        return $this->log(
            'DELETE_' . strtoupper($entity),
            "Deleted $entity (ID: $entityId)",
            $userId,
            ['request_data' => $data]
        );
    }

    /**
     * Log file upload
     */
    public function logFileUpload($filename, $filesize, $userId, $purpose = '')
    {
        return $this->log(
            'FILE_UPLOAD',
            "Uploaded file: $filename ($filesize bytes) - $purpose",
            $userId,
            ['request_data' => ['filename' => $filename, 'size' => $filesize]]
        );
    }

    /**
     * Log error or exception
     */
    public function logError($errorMessage, $userId = null, $context = [])
    {
        return $this->log(
            'ERROR',
            $errorMessage,
            $userId,
            [
                'request_data' => $context,
                'response_status' => 500
            ]
        );
    }

    /**
     * Log security event
     */
    public function logSecurityEvent($eventType, $description, $userId = null, $severity = 'MEDIUM')
    {
        return $this->log(
            'SECURITY_' . strtoupper($eventType),
            "[$severity] $description",
            $userId,
            ['response_status' => 403]
        );
    }

    /**
     * Get audit logs with filters
     */
    public function getLogs($page = 1, $perPage = 50, $filters = [])
    {
        $offset = ($page - 1) * $perPage;
        $where = [];
        $params = [];

        // Apply filters
        if (!empty($filters['user_id'])) {
            $where[] = "al.user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }

        if (!empty($filters['action'])) {
            $where[] = "al.action LIKE :action";
            $params[':action'] = '%' . $filters['action'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(al.created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "DATE(al.created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        if (!empty($filters['ip_address'])) {
            $where[] = "al.ip_address = :ip_address";
            $params[':ip_address'] = $filters['ip_address'];
        }

        if (!empty($filters['session_id'])) {
            $where[] = "al.session_id = :session_id";
            $params[':session_id'] = $filters['session_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(al.action LIKE :search OR al.description LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT al.*, 
                       u.full_name as user_name,
                       u.username,
                       u.role
                FROM activity_logs al
                LEFT JOIN users u ON al.user_id = u.id
                $whereClause
                ORDER BY al.created_at DESC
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

        // Apply same filters as getLogs
        if (!empty($filters['user_id'])) {
            $where[] = "user_id = :user_id";
            $params[':user_id'] = $filters['user_id'];
        }

        if (!empty($filters['action'])) {
            $where[] = "action LIKE :action";
            $params[':action'] = '%' . $filters['action'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "DATE(created_at) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "DATE(created_at) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        if (!empty($filters['ip_address'])) {
            $where[] = "ip_address = :ip_address";
            $params[':ip_address'] = $filters['ip_address'];
        }

        if (!empty($filters['session_id'])) {
            $where[] = "session_id = :session_id";
            $params[':session_id'] = $filters['session_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(action LIKE :search OR description LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT COUNT(*) as total FROM activity_logs $whereClause";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    /**
     * Get activity statistics
     */
    public function getStatistics($days = 30)
    {
        $sql = "SELECT 
                    COUNT(*) as total_activities,
                    COUNT(DISTINCT user_id) as unique_users,
                    COUNT(DISTINCT ip_address) as unique_ips,
                    SUM(CASE WHEN action LIKE 'LOGIN%' THEN 1 ELSE 0 END) as login_attempts,
                    SUM(CASE WHEN action = 'LOGIN_FAILED' THEN 1 ELSE 0 END) as failed_logins,
                    SUM(CASE WHEN action LIKE 'CREATE%' THEN 1 ELSE 0 END) as create_operations,
                    SUM(CASE WHEN action LIKE 'UPDATE%' THEN 1 ELSE 0 END) as update_operations,
                    SUM(CASE WHEN action LIKE 'DELETE%' THEN 1 ELSE 0 END) as delete_operations,
                    SUM(CASE WHEN action LIKE 'SECURITY%' THEN 1 ELSE 0 END) as security_events
                FROM activity_logs
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':days' => $days]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get user activity summary
     */
    public function getUserActivitySummary($userId, $days = 30)
    {
        $sql = "SELECT 
                    COUNT(*) as total_activities,
                    MAX(created_at) as last_activity,
                    SUM(CASE WHEN action LIKE 'CREATE%' THEN 1 ELSE 0 END) as creates,
                    SUM(CASE WHEN action LIKE 'UPDATE%' THEN 1 ELSE 0 END) as updates,
                    SUM(CASE WHEN action LIKE 'DELETE%' THEN 1 ELSE 0 END) as deletes
                FROM activity_logs
                WHERE user_id = :user_id
                AND created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':days' => $days
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Clean old logs (retention policy)
     */
    public function cleanOldLogs($daysToKeep = 90)
    {
        try {
            $sql = "DELETE FROM activity_logs 
                    WHERE created_at < DATE_SUB(CURDATE(), INTERVAL :days DAY)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':days' => $daysToKeep]);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            throw new Exception("Failed to clean old logs: " . $e->getMessage());
        }
    }

    /**
     * Export logs to CSV
     */
    public function exportToCSV($filters = [])
    {
        $logs = $this->getLogs(1, 10000, $filters); // Get all matching logs

        $filename = 'audit_logs_' . date('Y-m-d_His') . '.csv';
        $filepath = __DIR__ . '/../../public/uploads/exports/' . $filename;

        // Create directory if it doesn't exist
        $dir = dirname($filepath);
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }

        $fp = fopen($filepath, 'w');

        // Add CSV headers
        fputcsv($fp, [
            'ID',
            'Date/Time',
            'User',
            'Role',
            'Action',
            'Description',
            'IP Address',
            'User Agent',
            'Request Method',
            'Request URI',
            'Response Status',
            'Execution Time'
        ]);

        // Add data rows
        foreach ($logs as $log) {
            fputcsv($fp, [
                $log['id'],
                $log['created_at'],
                $log['user_name'] ?? 'System',
                $log['role'] ?? 'N/A',
                $log['action'],
                $log['description'],
                $log['ip_address'],
                $log['user_agent'],
                $log['request_method'],
                $log['request_uri'],
                $log['response_status'],
                number_format($log['execution_time'], 4)
            ]);
        }

        fclose($fp);
        return 'uploads/exports/' . $filename;
    }

    /**
     * Get client IP address
     */
    private function getClientIP()
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        }
    }

    /**
     * Get changes between before and after data
     */
    private function getChanges($before, $after)
    {
        $changes = [];

        foreach ($after as $key => $value) {
            if (!isset($before[$key]) || $before[$key] !== $value) {
                $changes[$key] = [
                    'old' => $before[$key] ?? null,
                    'new' => $value
                ];
            }
        }

        return $changes;
    }
}
