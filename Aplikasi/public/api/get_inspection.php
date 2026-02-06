<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/models/Inspection.php';

if (!isset($_GET['borrowing_id'])) {
    echo json_encode(['error' => 'No borrowing ID']);
    exit;
}

$inspection = new Inspection();
$data = $inspection->getByBorrowingId($_GET['borrowing_id']);

if ($data) {
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    echo json_encode(['success' => false, 'message' => 'No inspection record found']);
}
