<?php
/**
 * API: Damage Trend Analytics
 * Returns monthly damage trend data for charts
 */

require_once '../../../src/config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();

    // Get damage trend for last 12 months
    $query = "SELECT * FROM v_damage_trend_monthly ORDER BY month ASC LIMIT 12";
    $stmt = $db->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data for Chart.js
    $labels = [];
    $rusak_ringan = [];
    $rusak_berat = [];
    $hilang = [];

    foreach ($results as $row) {
        // Format month to Indonesian
        $date = DateTime::createFromFormat('Y-m', $row['month']);
        $labels[] = $date ? $date->format('M Y') : $row['month'];
        $rusak_ringan[] = (int) $row['rusak_ringan'];
        $rusak_berat[] = (int) $row['rusak_berat'];
        $hilang[] = (int) $row['hilang'];
    }

    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'rusak_ringan' => $rusak_ringan,
        'rusak_berat' => $rusak_berat,
        'hilang' => $hilang
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching damage trend data',
        'error' => $e->getMessage()
    ]);
}
