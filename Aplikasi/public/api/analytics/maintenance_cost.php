<?php
/**
 * API: Maintenance Cost Trend
 * Returns monthly maintenance cost data
 */

require_once '../../../src/config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();

    // Get maintenance cost trend
    $query = "SELECT * FROM v_maintenance_cost_trend ORDER BY month ASC LIMIT 12";
    $stmt = $db->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $costs = [];

    foreach ($results as $row) {
        $date = DateTime::createFromFormat('Y-m', $row['month']);
        $labels[] = $date ? $date->format('M Y') : $row['month'];
        $costs[] = (float) $row['total_cost'];
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'costs' => $costs
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching maintenance cost',
        'error' => $e->getMessage()
    ]);
}
