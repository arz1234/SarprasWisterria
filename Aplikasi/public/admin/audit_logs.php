<?php
/**
 * Audit Logs Viewer
 * Full audit trail & compliance logging
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/rbac.php';
require_once __DIR__ . '/../../src/models/AuditLog.php';

// Require audit view permission (Super Admin only)
requireLogin();
if (!hasPermission('audit.view')) {
    $_SESSION['error'] = 'Anda tidak memiliki akses ke halaman ini. Hanya Super Admin yang dapat melihat audit log.';
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Audit Logs';
$audit = new AuditLog();

// Handle export
if (isset($_GET['export'])) {
    $format = $_GET['export'];
    $filters = [
        'date_from' => $_GET['date_from'] ?? null,
        'date_to' => $_GET['date_to'] ?? null,
        'action' => $_GET['action'] ?? null,
        'severity' => $_GET['severity'] ?? null,
        'user_id' => $_GET['user_id'] ?? null,
        'search' => $_GET['search'] ?? null
    ];

    // Remove empty filters
    $filters = array_filter($filters);

    if ($format === 'csv') {
        $result = $audit->exportToCSV($filters);
        if ($result['success']) {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            readfile($result['filepath']);

            // Log export
            auditLog('EXPORT_AUDIT_CSV', 'Export audit log ke CSV (' . $result['count'] . ' records)', [
                'severity' => 'info',
                'entity_type' => 'audit_log'
            ]);

            exit;
        }
    } elseif ($format === 'json') {
        $result = $audit->exportToJSON($filters);
        if ($result['success']) {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
            readfile($result['filepath']);

            // Log export
            auditLog('EXPORT_AUDIT_JSON', 'Export audit log ke JSON (' . $result['count'] . ' records)', [
                'severity' => 'info',
                'entity_type' => 'audit_log'
            ]);

            exit;
        }
    }
}

// Get filters
$filters = [
    'date_from' => $_GET['date_from'] ?? null,
    'date_to' => $_GET['date_to'] ?? null,
    'action' => $_GET['action'] ?? null,
    'severity' => $_GET['severity'] ?? null,
    'user_id' => $_GET['user_id'] ?? null,
    'search' => $_GET['search'] ?? null,
    'limit' => 50,
    'offset' => ($_GET['page'] ?? 1 - 1) * 50
];

// Remove empty filters
$filters = array_filter($filters, function ($value) {
    return $value !== null && $value !== '';
});

// Get logs
$logs = $audit->getLogs($filters);
$totalLogs = $audit->getLogsCount($filters);
$totalPages = ceil($totalLogs / 50);
$currentPage = $_GET['page'] ?? 1;

// Get statistics
$stats = $audit->getStatistics(
    $filters['date_from'] ?? null,
    $filters['date_to'] ?? null
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $pageTitle ?> - SarprasONE
    </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
        }

        body {
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        .main-container {
            padding: 2rem;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.3);
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .severity-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.75rem;
        }

        .severity-info {
            background: #3b82f6;
            color: white;
        }

        .severity-warning {
            background: #f59e0b;
            color: white;
        }

        .severity-critical {
            background: #ef4444;
            color: white;
        }

        .log-row:hover {
            background-color: #f3f4f6;
        }

        .filter-section {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
        }

        .btn-export {
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
            border: none;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        }
    </style>
</head>

<body>
    <?php include 'components/sidebar.php'; ?>

    <div class="main-container">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-2"><i class="bi bi-file-text"></i> Audit Logs</h1>
                    <p class="mb-0">Full audit trail & compliance logging</p>
                </div>
                <div>
                    <a href="rbac_management.php" class="btn btn-light me-2">
                        <i class="bi bi-shield-lock"></i> RBAC Management
                    </a>
                    <div class="btn-group">
                        <button type="button" class="btn btn-export dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-download"></i> Export
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="?export=csv&<?= http_build_query($_GET) ?>">
                                    <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                                </a></li>
                            <li><a class="dropdown-item" href="?export=json&<?= http_build_query($_GET) ?>">
                                    <i class="bi bi-file-earmark-code"></i> Export JSON
                                </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <h3>
                        <?= number_format($stats['total_logs']) ?>
                    </h3>
                    <p class="mb-0">Total Logs</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                    <h3>
                        <?= $stats['by_severity']['info'] ?? 0 ?>
                    </h3>
                    <p class="mb-0">Info Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    <h3>
                        <?= $stats['by_severity']['warning'] ?? 0 ?>
                    </h3>
                    <p class="mb-0">Warning Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                    <h3>
                        <?= $stats['by_severity']['critical'] ?? 0 ?>
                    </h3>
                    <p class="mb-0">Critical Events</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-funnel"></i> Filter Logs</h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Dari</label>
                        <input type="date" name="date_from" class="form-control"
                            value="<?= $_GET['date_from'] ?? '' ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Sampai</label>
                        <input type="date" name="date_to" class="form-control" value="<?= $_GET['date_to'] ?? '' ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Severity</label>
                        <select name="severity" class="form-select">
                            <option value="">Semua</option>
                            <option value="info" <?= ($_GET['severity'] ?? '') === 'info' ? 'selected' : '' ?>>Info
                            </option>
                            <option value="warning" <?= ($_GET['severity'] ?? '') === 'warning' ? 'selected' : '' ?>
                                >Warning</option>
                            <option value="critical" <?= ($_GET['severity'] ?? '') === 'critical' ? 'selected' : '' ?>
                                >Critical</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cari</label>
                        <input type="text" name="search" class="form-control"
                            placeholder="Username, action, description..." value="<?= $_GET['search'] ?? '' ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Filter
                        </button>
                        <a href="audit_logs.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Audit Logs Table -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="bi bi-list-ul"></i> Audit Trail
                    <span class="badge bg-primary">
                        <?= number_format($totalLogs) ?> records
                    </span>
                </h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Role</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>IP Address</th>
                                <th>Severity</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr class="log-row">
                                    <td>
                                        <small>
                                            <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($log['username'] ?? 'System') ?>
                                        <?php if ($log['user_id']): ?>
                                            <small class="text-muted">(ID:
                                                <?= $log['user_id'] ?>)
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($log['role']): ?>
                                            <span class="badge bg-secondary">
                                                <?= $log['role'] ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?= htmlspecialchars($log['action']) ?></code></td>
                                    <td>
                                        <?= htmlspecialchars($log['description'] ?? '-') ?>
                                    </td>
                                    <td><small>
                                            <?= htmlspecialchars($log['ip_address']) ?>
                                        </small></td>
                                    <td>
                                        <span class="severity-badge severity-<?= $log['severity'] ?>">
                                            <?= strtoupper($log['severity']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                            data-bs-target="#logDetailModal" data-log='<?= json_encode($log) ?>'>
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav>
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                    <a class="page-link"
                                        href="?page=<?= $i ?>&<?= http_build_query(array_diff_key($_GET, ['page' => ''])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Log Detail Modal -->
    <div class="modal fade" id="logDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Audit Log</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="logDetailContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Handle log detail modal
        const logDetailModal = document.getElementById('logDetailModal');
        logDetailModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const log = JSON.parse(button.getAttribute('data-log'));

            let html = `
                <table class="table table-bordered">
                    <tr><th>ID</th><td>${log.id}</td></tr>
                    <tr><th>Waktu</th><td>${log.created_at}</td></tr>
                    <tr><th>User ID</th><td>${log.user_id || '-'}</td></tr>
                    <tr><th>Username</th><td>${log.username || '-'}</td></tr>
                    <tr><th>Role</th><td>${log.role || '-'}</td></tr>
                    <tr><th>Action</th><td><code>${log.action}</code></td></tr>
                    <tr><th>Entity Type</th><td>${log.entity_type || '-'}</td></tr>
                    <tr><th>Entity ID</th><td>${log.entity_id || '-'}</td></tr>
                    <tr><th>Description</th><td>${log.description || '-'}</td></tr>
                    <tr><th>IP Address</th><td>${log.ip_address}</td></tr>
                    <tr><th>User Agent</th><td><small>${log.user_agent || '-'}</small></td></tr>
                    <tr><th>Request Method</th><td>${log.request_method || '-'}</td></tr>
                    <tr><th>Request URI</th><td><small>${log.request_uri || '-'}</small></td></tr>
                    <tr><th>Severity</th><td><span class="severity-badge severity-${log.severity}">${log.severity.toUpperCase()}</span></td></tr>
            `;

            if (log.old_values) {
                html += `<tr><th>Old Values</th><td><pre>${JSON.stringify(JSON.parse(log.old_values), null, 2)}</pre></td></tr>`;
            }

            if (log.new_values) {
                html += `<tr><th>New Values</th><td><pre>${JSON.stringify(JSON.parse(log.new_values), null, 2)}</pre></td></tr>`;
            }

            html += '</table>';

            document.getElementById('logDetailContent').innerHTML = html;
        });
    </script>
</body>

</html>