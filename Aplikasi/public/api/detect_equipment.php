<?php
/**
 * AI Smart Detection API
 * Auto-detect equipment type from name
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/helpers/SmartEquipmentAssistant.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$equipmentName = $input['name'] ?? '';

if (empty($equipmentName)) {
    echo json_encode([
        'detected' => false,
        'message' => 'Nama equipment kosong'
    ]);
    exit;
}

try {
    $assistant = new SmartEquipmentAssistant();
    $result = $assistant->detectAndSuggest($equipmentName);

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'detected' => false,
        'error' => 'Server error',
        'message' => $e->getMessage()
    ]);
}
?>