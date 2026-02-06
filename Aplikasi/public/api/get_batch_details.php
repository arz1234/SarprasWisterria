<?php
/**
 * API - Get Equipment Batch Details
 * Returns individual items for a specific batch prefix
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

header('Content-Type: application/json');

// Only allow logged in users (admin/operator)
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$prefix = $_GET['prefix'] ?? '';

if (empty($prefix)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Batch prefix required']);
    exit;
}

try {
    $db = getDB();

    // Search for items starting with this prefix followed by - and numbers
    // Example: Prefix LPT-001 matches LPT-001-001, LPT-001-002, etc.
    // Also handling the case where the prefix IS the code (single item treated as batch)
    $stmt = $db->prepare("
        SELECT e.*, c.name as category_name 
        FROM equipment e
        LEFT JOIN categories c ON e.category_id = c.id
        WHERE e.code LIKE ? OR e.code = ?
        ORDER BY e.code ASC
    ");

    $searchPattern = $prefix . '-%';
    $stmt->execute([$searchPattern, $prefix]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format response
    echo json_encode([
        'success' => true,
        'count' => count($items),
        'items' => $items
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
