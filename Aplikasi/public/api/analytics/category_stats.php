<?php
/**
 * API: Category Damage Statistics
 * Returns damage rate by category for charts
 */

require_once '../../../src/config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();

    // Get category damage stats
    $query = "SELECT * FROM v_category_damage_stats ORDER BY damage_rate DESC";
    $stmt = $db->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for Chart.js
    $labels = [];
    $damage_rates = [];

    foreach ($results as $row) {
        $labels[] = $row['category_name'];
        $damage_rates[] = (float) $row['damage_rate'];
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'damage_rates' => $damage_rates,
        'data' => $results
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching category stats',
        'error' => $e->getMessage()
    ]);
}
