<?php
/**
 * Debug Maintenance Statistics
 * Check actual database values
 */

require_once __DIR__ . '/src/config/database.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<html><head><meta charset='UTF-8'><title>Debug Maintenance</title>";
echo "<style>
    body { font-family: monospace; padding: 20px; background: #f5f5f5; }
    h2 { color: #ff7300; border-bottom: 2px solid #ff7300; padding-bottom: 5px; }
    table { width: 100%; border-collapse: collapse; background: white; margin: 15px 0; }
    th { background: #ff7300; color: white; padding: 10px; text-align: left; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { background: #e3f2fd; padding: 10px; margin: 10px 0; border-left: 4px solid #2196f3; }
    pre { background: #263238; color: #aed581; padding: 15px; border-radius: 5px; overflow-x: auto; }
</style></head><body>";

echo "<h1>🔍 Maintenance Database Debug</h1>";

try {
    $db = getDB();

    // ====================================
    // 1. CHECK maintenance_logs TABLE
    // ====================================
    echo "<h2>1️⃣ All Maintenance Logs (Raw Data)</h2>";

    $stmt = $db->query("SELECT * FROM maintenance_logs ORDER BY id DESC");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($logs)) {
        echo "<p class='error'>❌ No data in maintenance_logs table!</p>";
    } else {
        echo "<p class='success'>✅ Found " . count($logs) . " records</p>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Equipment ID</th><th>Start Date</th><th>Completion Date</th><th>Status</th><th>Cost</th><th>Type</th></tr>";
        foreach ($logs as $log) {
            $statusClass = $log['status'] === 'completed' ? 'success' : 'error';
            echo "<tr>";
            echo "<td>{$log['id']}</td>";
            echo "<td>{$log['equipment_id']}</td>";
            echo "<td>{$log['start_date']}</td>";
            echo "<td>" . ($log['completion_date'] ?? 'NULL') . "</td>";
            echo "<td class='{$statusClass}'><strong>{$log['status']}</strong></td>";
            echo "<td><strong>Rp " . number_format($log['cost'] ?? 0, 0, ',', '.') . "</strong></td>";
            echo "<td>{$log['maintenance_type']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // ====================================
    // 2. TEST CURRENT QUERY
    // ====================================
    echo "<h2>2️⃣ Test Current Query (With Filter)</h2>";

    $sql = "
        SELECT COALESCE(SUM(cost), 0) as total
        FROM maintenance_logs 
        WHERE status = 'completed' AND cost IS NOT NULL
    ";

    echo "<div class='info'><strong>Query:</strong><pre>" . htmlspecialchars($sql) . "</pre></div>";

    $result = $db->query($sql)->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Result:</strong> <span style='font-size: 24px; color: #ff7300;'>Rp " . number_format($result['total'], 0, ',', '.') . "</span></p>";

    // ====================================
    // 3. CHECK ALL POSSIBLE STATUS VALUES
    // ====================================
    echo "<h2>3️⃣ Unique Status Values in Database</h2>";

    $stmt = $db->query("SELECT DISTINCT status, COUNT(*) as count FROM maintenance_logs GROUP BY status");
    $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "<table>";
    echo "<tr><th>Status Value</th><th>Count</th><th>Match 'completed'?</th></tr>";
    foreach ($statuses as $s) {
        $match = $s['status'] === 'completed' ? '✅ YES' : '❌ NO';
        $matchClass = $s['status'] === 'completed' ? 'success' : 'error';
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($s['status']) . "</strong></td>";
        echo "<td>{$s['count']}</td>";
        echo "<td class='{$matchClass}'>{$match}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // ====================================
    // 4. TEST WITHOUT STATUS FILTER
    // ====================================
    echo "<h2>4️⃣ Test Query WITHOUT Status Filter</h2>";

    $sql2 = "SELECT COALESCE(SUM(cost), 0) as total FROM maintenance_logs WHERE cost IS NOT NULL";
    echo "<div class='info'><strong>Query:</strong><pre>" . htmlspecialchars($sql2) . "</pre></div>";

    $result2 = $db->query($sql2)->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Result:</strong> <span style='font-size: 24px; color: #ff7300;'>Rp " . number_format($result2['total'], 0, ',', '.') . "</span></p>";

    // ====================================
    // 5. RECOMMENDATIONS
    // ====================================
    echo "<h2>5️⃣ Analysis & Recommendations</h2>";

    echo "<div class='info'>";
    echo "<strong>🔍 Diagnosis:</strong><br><br>";

    $hasData = count($logs) > 0;
    $hasCompleted = false;
    $totalCost = 0;

    foreach ($logs as $log) {
        if ($log['status'] === 'completed') {
            $hasCompleted = true;
            $totalCost += $log['cost'] ?? 0;
        }
    }

    if (!$hasData) {
        echo "❌ <strong>No maintenance logs found!</strong> Table is empty.<br>";
        echo "→ Solution: Create maintenance logs first.<br><br>";
    } elseif (!$hasCompleted) {
        echo "❌ <strong>No 'completed' status found!</strong><br>";
        echo "Current status values: ";
        foreach ($statuses as $s) {
            echo "<code>" . htmlspecialchars($s['status']) . "</code> ";
        }
        echo "<br><br>";
        echo "→ Solution: Update status values to 'completed' OR modify query to match actual status.<br><br>";
    } else {
        echo "✅ <strong>Query should work!</strong><br>";
        echo "Expected Total: <strong>Rp " . number_format($totalCost, 0, ',', '.') . "</strong><br><br>";
    }

    echo "</div>";

    // ====================================
    // 6. QUICK FIX SQL
    // ====================================
    if (!$hasCompleted && $hasData) {
        echo "<h2>6️⃣ Quick Fix SQL</h2>";
        echo "<div class='info'>";
        echo "<p>Run this SQL to fix status values:</p>";
        echo "<pre>";
        echo "-- Option 1: Update all non-standard status to 'completed'\n";
        echo "UPDATE maintenance_logs \n";
        echo "SET status = 'completed' \n";
        echo "WHERE status IN ('Selesai', 'selesai', 'Closed', 'closed');\n\n";

        echo "-- Option 2: Update specific statuses\n";
        foreach ($statuses as $s) {
            if ($s['status'] !== 'completed' && $s['status'] !== 'in_progress' && $s['status'] !== 'scheduled') {
                echo "UPDATE maintenance_logs SET status = 'completed' WHERE status = '{$s['status']}';\n";
            }
        }
        echo "</pre>";
        echo "<p><strong>Or use the form below to auto-fix:</strong></p>";
        echo "<form method='POST' action='fix_maintenance_status.php'>";
        echo "<button type='submit' style='background: #ff7300; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; font-weight: bold;'>";
        echo "🔧 Auto-Fix Status Values Now";
        echo "</button>";
        echo "</form>";
        echo "</div>";
    }

} catch (Exception $e) {
    echo "<p class='error'>❌ ERROR: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "</body></html>";
?>