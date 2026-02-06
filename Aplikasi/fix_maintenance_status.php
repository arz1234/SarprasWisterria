<?php
/**
 * Auto-Fix Maintenance Status Values
 * Normalize all status values to proper English format
 */

require_once __DIR__ . '/src/config/database.php';

header('Content-Type: text/html; charset=UTF-8');

echo "<html><head><meta charset='UTF-8'><title>Fix Maintenance Status</title>";
echo "<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
    h1 { color: #ff7300; border-bottom: 3px solid #ff7300; padding-bottom: 10px; }
    .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 8px; margin: 15px 0; }
    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin: 15px 0; }
    .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 8px; margin: 15px 0; }
    table { width: 100%; border-collapse: collapse; margin: 15px 0; }
    th { background: #ff7300; color: white; padding: 12px; text-align: left; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    .btn { display: inline-block; background: #ff7300; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 10px 5px; border: none; cursor: pointer; font-size: 16px; }
    .btn:hover { background: #e66800; }
    .btn-secondary { background: #6c757d; }
    .btn-secondary:hover { background: #5a6268; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🔧 Fix Maintenance Status Values</h1>";

try {
    $db = getDB();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo "<h2>Running Auto-Fix...</h2>";

        $db->beginTransaction();

        $updates = [];

        // Mapping dari berbagai kemungkinan status ke standard values
        $statusMapping = [
            // Completed variants
            'Selesai' => 'completed',
            'selesai' => 'completed',
            'Closed' => 'completed',
            'closed' => 'completed',
            'Done' => 'completed',
            'done' => 'completed',
            'Finish' => 'completed',
            'finish' => 'completed',

            // In Progress variants
            'Dalam Pengerjaan' => 'in_progress',
            'dalam pengerjaan' => 'in_progress',
            'Progress' => 'in_progress',
            'progress' => 'in_progress',
            'Sedang Dikerjakan' => 'in_progress',
            'sedang dikerjakan' => 'in_progress',

            // Scheduled variants
            'Terjadwal' => 'scheduled',
            'terjadwal' => 'scheduled',
            'Dijadwalkan' => 'scheduled',
            'dijadwalkan' => 'scheduled',
            'Pending' => 'scheduled',
            'pending' => 'scheduled'
        ];

        foreach ($statusMapping as $old => $new) {
            $stmt = $db->prepare("UPDATE maintenance_logs SET status = ? WHERE status = ?");
            $result = $stmt->execute([$new, $old]);
            $affected = $stmt->rowCount();

            if ($affected > 0) {
                $updates[] = "Updated <strong>{$affected}</strong> records from '<strong>{$old}</strong>' to '<strong>{$new}</strong>'";
            }
        }

        $db->commit();

        echo "<div class='success'>";
        echo "<h3>✅ Fix Completed Successfully!</h3>";
        if (empty($updates)) {
            echo "<p>✨ No updates needed! All status values are already standardized.</p>";
        } else {
            echo "<ul>";
            foreach ($updates as $update) {
                echo "<li>{$update}</li>";
            }
            echo "</ul>";
        }
        echo "</div>";

        // Show current status after fix
        echo "<h3>Current Status Distribution:</h3>";
        $stmt = $db->query("SELECT status, COUNT(*) as count, COALESCE(SUM(cost), 0) as total_cost FROM maintenance_logs GROUP BY status");
        $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<table>";
        echo "<tr><th>Status</th><th>Count</th><th>Total Cost</th></tr>";
        foreach ($statuses as $s) {
            echo "<tr>";
            echo "<td><strong>{$s['status']}</strong></td>";
            echo "<td>{$s['count']}</td>";
            echo "<td>Rp " . number_format($s['total_cost'], 0, ',', '.') . "</td>";
            echo "</tr>";
        }
        echo "</table>";

        // Calculate new total
        $total = $db->query("
            SELECT COALESCE(SUM(cost), 0) as total 
            FROM maintenance_logs 
            WHERE status = 'completed' AND cost IS NOT NULL
        ")->fetch(PDO::FETCH_ASSOC);

        echo "<div class='success'>";
        echo "<h3>💰 New Total Completed Maintenance Cost:</h3>";
        echo "<p style='font-size: 36px; font-weight: bold; color: #ff7300; margin: 0;'>";
        echo "Rp " . number_format($total['total'], 0, ',', '.');
        echo "</p>";
        echo "</div>";

        echo "<a href='public/admin/maintenance_schedule.php' class='btn'>Go to Maintenance Page →</a>";
        echo "<a href='debug_maintenance.php' class='btn btn-secondary'>View Debug Info</a>";

    } else {
        // Show preview
        echo "<div class='info'>";
        echo "<h3>⚠️ Preview Changes</h3>";
        echo "<p>This script will standardize all maintenance status values to proper English format:</p>";
        echo "<ul>";
        echo "<li>'Selesai', 'Closed', 'Done' → <strong>'completed'</strong></li>";
        echo "<li>'Dalam Pengerjaan', 'Progress' → <strong>'in_progress'</strong></li>";
        echo "<li>'Terjadwal', 'Pending' → <strong>'scheduled'</strong></li>";
        echo "</ul>";
        echo "</div>";

        // Show current statuses
        $stmt = $db->query("SELECT status, COUNT(*) as count, COALESCE(SUM(cost), 0) as total_cost FROM maintenance_logs GROUP BY status");
        $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<h3>Current Status Values:</h3>";
        echo "<table>";
        echo "<tr><th>Current Status</th><th>Count</th><th>Total Cost</th><th>Will Change To</th></tr>";

        $statusMapping = [
            'Selesai' => 'completed',
            'selesai' => 'completed',
            'Closed' => 'completed',
            'closed' => 'completed',
            'Dalam Pengerjaan' => 'in_progress',
            'dalam pengerjaan' => 'in_progress',
            'Terjadwal' => 'scheduled',
            'terjadwal' => 'scheduled'
        ];

        foreach ($statuses as $s) {
            echo "<tr>";
            echo "<td><strong>{$s['status']}</strong></td>";
            echo "<td>{$s['count']}</td>";
            echo "<td>Rp " . number_format($s['total_cost'], 0, ',', '.') . "</td>";
            $newStatus = $statusMapping[$s['status']] ?? '<span style="color: green;">Already Standard</span>';
            echo "<td>{$newStatus}</td>";
            echo "</tr>";
        }
        echo "</table>";

        echo "<form method='POST'>";
        echo "<button type='submit' class='btn'>✅ Run Auto-Fix Now</button>";
        echo "<a href='debug_maintenance.php' class='btn btn-secondary'>Cancel</a>";
        echo "</form>";
    }

} catch (Exception $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    echo "<div class='error'>";
    echo "<h3>❌ Error Occurred</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}

echo "</div></body></html>";
?>