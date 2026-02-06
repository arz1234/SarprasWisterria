<?php
/**
 * API: Borrowing Trend
 * Returns monthly borrowing trend data
 */

require_once '../../../src/config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();

    // Get borrowing trend
    $query = "SELECT * FROM v_borrowing_trend_monthly ORDER BY month ASC LIMIT 12";
    $stmt = $db->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $total = [];

    foreach ($results as $row) {
        $date = DateTime::createFromFormat('Y-m', $row['month']);
        $labels[] = $date ? $date->format('M Y') : $row['month'];
        $total[] = (int) $row['total_borrowings'];
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'total' => $total
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching borrowing trend',
        'error' => $e->getMessage()
    ]);
}
