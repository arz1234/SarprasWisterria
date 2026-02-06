<?php
/**
 * Get All Categories API
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/config/database.php';

try {
    $db = getDB();
    $stmt = $db->query("SELECT id, name, prefix FROM categories ORDER BY name ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($categories);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>