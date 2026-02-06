<?php
/**
 * API: Top Borrowed Equipment
 * Returns top 10 most borrowed equipment
 */

require_once '../../../src/config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();

    // Get top borrowed equipment
    $query = "SELECT * FROM v_top_borrowed_equipment LIMIT 10";
    $stmt = $db->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $counts = [];

    foreach ($results as $row) {
        $labels[] = $row['name'] . ' (' . $row['code'] . ')';
        $counts[] = (int) $row['borrow_count'];
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'counts' => $counts
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching top borrowed equipment',
        'error' => $e->getMessage()
    ]);
}
