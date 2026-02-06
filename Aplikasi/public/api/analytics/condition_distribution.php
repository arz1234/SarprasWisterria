<?php
/**
 * API: Condition Distribution
 * Returns equipment condition distribution for pie chart
 */

require_once '../../../src/config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();

    // Get condition distribution from latest returns
    $query = "
        SELECT 
            SUM(CASE WHEN current_condition = 'Baik' THEN 1 ELSE 0 END) as baik,
            SUM(CASE WHEN current_condition = 'Rusak Ringan' THEN 1 ELSE 0 END) as rusak_ringan,
            SUM(CASE WHEN current_condition = 'Rusak Berat' THEN 1 ELSE 0 END) as rusak_berat,
            SUM(CASE WHEN current_condition = 'Hilang' THEN 1 ELSE 0 END) as hilang
        FROM equipment
    ";

    $stmt = $db->query($query);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $values = [
        (int) $result['baik'],
        (int) $result['rusak_ringan'],
        (int) $result['rusak_berat'],
        (int) $result['hilang']
    ];

    echo json_encode([
        'success' => true,
        'values' => $values,
        'labels' => ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang']
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching condition distribution',
        'error' => $e->getMessage()
    ]);
}
