<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/models/Inspection.php';

if (!isset($_GET['equipment_id'])) {
    echo json_encode(['error' => 'No equipment ID']);
    exit;
}

$db = getDB();
$inspection = new Inspection();

// Get category ID from equipment
$stmt = $db->prepare("SELECT category_id FROM equipment WHERE id = ?");
$stmt->execute([$_GET['equipment_id']]);
$eq = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$eq) {
    echo json_encode(['error' => 'Equipment not found']);
    exit;
}

$template = $inspection->getTemplateByCategoryId($eq['category_id']);

echo json_encode([
    'id' => $template['id'],
    'name' => $template['name'],
    'items' => $template['checklist_items']
]);
