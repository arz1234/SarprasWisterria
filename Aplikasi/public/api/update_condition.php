<?php
/**
 * API - Update Equipment Condition
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

header('Content-Type: application/json');

// Only allow admin
requireAdmin();

// Get JSON Input
$input = json_decode(file_get_contents('php://input'), true);

$id = $input['id'] ?? null;
$condition = $input['condition'] ?? null;
$description = $input['description'] ?? null;

if (!$id || !$condition) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID and Condition required']);
    exit;
}

try {
    $equipmentModel = new Equipment();

    // Check if item exists
    $item = $equipmentModel->findById($id);
    if (!$item) {
        throw new Exception('Equipment not found');
    }

    // Update condition
    $result = $equipmentModel->updateCondition($id, $condition, $description, getCurrentUserId());

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
