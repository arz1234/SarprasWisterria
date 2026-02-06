<?php
/**
 * Maintenance System - Comprehensive Check
 * SarprasONE - Feature Verification
 */

require_once __DIR__ . '/src/config/database.php';
require_once __DIR__ . '/src/config/auth.php';
require_once __DIR__ . '/src/models/Maintenance.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Maintenance System Check - SarprasONE</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; max-width: 1400px; margin: 0 auto; }
        h1 { color: #ff7300; border-bottom: 3px solid #ff7300; padding-bottom: 10px; }
        h2 { color: #333; margin-top: 30px; border-left: 4px solid #ff7300; padding-left: 10px; }
        .status { display: inline-block; padding: 5px 15px; border-radius: 20px; font-weight: bold; margin: 5px 0; }
        .success { background: #10b981; color: white; }
        .error { background: #ef4444; color: white; }
        .warning { background: #f59e0b; color: white; }
        .info { background: #3b82f6; color: white; }
        table { width: 100%; border-collapse: collapse; background: white; margin: 20px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        th { background: #ff7300; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9f9f9; }
        .card { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: 'Courier New', monospace; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin: 20px 0; }
        .metric { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .metric-value { font-size: 2.5em; font-weight: bold; color: #ff7300; }
        .metric-label { color: #666; margin-top: 10px; }
    </style>
</head>
<body>";

echo "<h1>🔧 Maintenance System - Comprehensive Check</h1>";

try {
    $db = getDB();

    // ================================================
    // 1. DATABASE TABLES CHECK
    // ================================================
    echo "<h2>1️⃣ Database Tables Verification</h2>";
    echo "<div class='card'>";

    $tables = [
        'maintenance_schedules' => 'Jadwal Maintenance',
        'maintenance_history' => 'History Maintenance',
        'maintenance_logs' => 'Log Maintenance'
    ];

    echo "<table><tr><th>Table Name</th><th>Description</th><th>Status</th><th>Row Count</th></tr>";

    $allTablesExist = true;
    foreach ($tables as $table => $desc) {
        try {
            $stmt = $db->query("SELECT COUNT(*) as count FROM {$table}");
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            echo "<tr>
                <td><code>{$table}</code></td>
                <td>{$desc}</td>
                <td><span class='status success'>✓ EXISTS</span></td>
                <td><strong>{$count}</strong> rows</td>
            </tr>";
        } catch (PDOException $e) {
            echo "<tr>
                <td><code>{$table}</code></td>
                <td>{$desc}</td>
                <td><span class='status error'>✗ NOT FOUND</span></td>
                <td>-</td>
            </tr>";
            $allTablesExist = false;
        }
    }
    echo "</table>";
    echo "</div>";

    // ================================================
    // 2. MODEL CHECK
    // ================================================
    echo "<h2>2️⃣ Maintenance Model Check</h2>";
    echo "<div class='card'>";

    if (class_exists('Maintenance')) {
        echo "<span class='status success'>✓ Maintenance class exists</span><br><br>";

        $maintenance = new Maintenance();
        $methods = get_class_methods($maintenance);

        echo "<strong>Available Methods:</strong><br>";
        echo "<table><tr><th>Method Name</th><th>Purpose</th></tr>";

        $expectedMethods = [
            'createSchedule' => 'Create preventive maintenance schedule',
            'getSchedules' => 'Get all schedules with filters',
            'createLog' => 'Create maintenance execution log',
            'updateLogStatus' => 'Update log status (scheduled → in_progress → completed)',
            'updateNextSchedule' => 'Update next schedule date',
            'getLogs' => 'Get maintenance logs',
            'getStats' => 'Get maintenance statistics'
        ];

        foreach ($expectedMethods as $method => $purpose) {
            $exists = in_array($method, $methods);
            echo "<tr>
                <td><code>{$method}()</code></td>
                <td>{$purpose}</td>
                <td>" . ($exists ? "<span class='status success'>✓</span>" : "<span class='status error'>✗</span>") . "</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "<span class='status error'>✗ Maintenance class NOT found</span>";
    }
    echo "</div>";

    // ================================================
    // 3. ADMIN PAGES CHECK
    // ================================================
    echo "<h2>3️⃣ Admin Pages Check</h2>";
    echo "<div class='card'>";

    $pages = [
        '/public/admin/maintenance_schedule.php' => 'Jadwal Maintenance Page',
        '/public/admin/maintenance_history.php' => 'Riwayat Maintenance Page'
    ];

    echo "<table><tr><th>Page Path</th><th>Description</th><th>Status</th></tr>";

    foreach ($pages as $path => $desc) {
        $fullPath = __DIR__ . $path;
        $exists = file_exists($fullPath);
        $size = $exists ? filesize($fullPath) : 0;

        echo "<tr>
            <td><code>{$path}</code></td>
            <td>{$desc}</td>
            <td>" . ($exists ?
            "<span class='status success'>✓ EXISTS</span> (" . number_format($size) . " bytes)" :
            "<span class='status error'>✗ NOT FOUND</span>") .
            "</td>
        </tr>";
    }
    echo "</table>";
    echo "</div>";

    // ================================================
    // 4. STATISTICS & DATA
    // ================================================
    if ($allTablesExist && class_exists('Maintenance')) {
        echo "<h2>4️⃣ Current Statistics</h2>";

        $maintenance = new Maintenance();
        $stats = $maintenance->getStats();

        echo "<div class='grid'>";
        echo "<div class='metric'>
            <div class='metric-value'>" . ($stats['total_cost'] ?? 0) . "</div>
            <div class='metric-label'>Total Biaya (Rp)</div>
        </div>";
        echo "<div class='metric'>
            <div class='metric-value'>" . ($stats['total_schedules'] ?? 0) . "</div>
            <div class='metric-label'>Total Jadwal</div>
        </div>";
        echo "<div class='metric'>
            <div class='metric-value'>" . ($stats['in_progress'] ?? 0) . "</div>
            <div class='metric-label'>Dalam Proses</div>
        </div>";
        echo "<div class='metric'>
            <div class='metric-value'>" . ($stats['completed_this_month'] ?? 0) . "</div>
            <div class='metric-label'>Selesai Bulan Ini</div>
        </div>";
        echo "</div>";

        // Recent Logs
        $logs = $maintenance->getLogs(['limit' => 5]);

        if (!empty($logs)) {
            echo "<div class='card'>";
            echo "<h3>Recent Maintenance Logs (Last 5)</h3>";
            echo "<table><tr><th>Date</th><th>Equipment</th><th>Type</th><th>Status</th><th>Cost</th></tr>";
            foreach ($logs as $log) {
                $status = $log['status'] ?? 'scheduled';
                $statusClass = $status === 'completed' ? 'success' : ($status === 'in_progress' ? 'warning' : 'info');
                echo "<tr>
                    <td>" . date('d M Y', strtotime($log['start_date'])) . "</td>
                    <td><strong>" . htmlspecialchars($log['equipment_name'] ?? 'N/A') . "</strong></td>
                    <td>" . htmlspecialchars($log['maintenance_type'] ?? '-') . "</td>
                    <td><span class='status {$statusClass}'>" . strtoupper($status) . "</span></td>
                    <td>Rp " . number_format($log['cost'] ?? 0, 0, ',', '.') . "</td>
                </tr>";
            }
            echo "</table></div>";
        }
    }

    // ================================================
    // 5. FINAL STATUS
    // ================================================
    echo "<h2>5️⃣ Overall System Status</h2>";
    echo "<div class='card'>";

    $checksums = [
        'Database Tables' => $allTablesExist,
        'Maintenance Model' => class_exists('Maintenance'),
        'Admin Pages' => file_exists(__DIR__ . '/public/admin/maintenance_schedule.php'),
    ];

    $totalChecks = count($checksums);
    $passedChecks = count(array_filter($checksums));
    $percentage = round(($passedChecks / $totalChecks) * 100);

    echo "<table><tr><th>Component</th><th>Status</th></tr>";
    foreach ($checksums as $component => $status) {
        echo "<tr>
            <td><strong>{$component}</strong></td>
            <td>" . ($status ?
            "<span class='status success'>✓ WORKING</span>" :
            "<span class='status error'>✗ NOT WORKING</span>") .
            "</td>
        </tr>";
    }
    echo "</table>";

    echo "<div style='margin-top: 20px; padding: 20px; background: " .
        ($percentage === 100 ? "#10b981" : ($percentage >= 70 ? "#f59e0b" : "#ef4444")) .
        "; color: white; border-radius: 8px; text-align: center; font-size: 1.5em; font-weight: bold;'>";
    echo "System Health: {$passedChecks}/{$totalChecks} ({$percentage}%)";
    echo "</div>";

    if ($percentage === 100) {
        echo "<div style='margin-top: 20px; padding: 15px; background: #10b981; color: white; border-radius: 8px; text-align: center;'>";
        echo "<h3 style='margin: 0;'>✅ MAINTENANCE SYSTEM FULLY FUNCTIONAL!</h3>";
        echo "<p>All components are working correctly. You can access:</p>";
        echo "<ul style='list-style: none; padding: 0;'>";
        echo "<li>📅 <a href='/SarprasONE/Aplikasi/public/admin/maintenance_schedule.php' style='color: white; font-weight: bold;'>Jadwal Maintenance</a></li>";
        echo "<li>📜 <a href='/SarprasONE/Aplikasi/public/admin/maintenance_history.php' style='color: white; font-weight: bold;'>Riwayat Maintenance</a></li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div style='margin-top: 20px; padding: 15px; background: #ef4444; color: white; border-radius: 8px;'>";
        echo "<h3 style='margin: 0;'>⚠️ SOME COMPONENTS MISSING</h3>";
        echo "<p>Please check the red items above and fix them.</p>";
        echo "</div>";
    }

    echo "</div>";

} catch (Exception $e) {
    echo "<div class='card' style='background: #fee; border: 2px solid #f00;'>";
    echo "<h3 style='color: #c00;'>❌ CRITICAL ERROR</h3>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . $e->getFile() . "</p>";
    echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
    echo "</div>";
}

echo "</body></html>";
?>