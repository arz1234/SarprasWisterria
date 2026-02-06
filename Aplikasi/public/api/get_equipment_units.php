<?php
/**
 * API Endpoint: Get Equipment Units
 * Returns individual units for an equipment with their conditions and availability
 * SUPPORTS: 
 * - Individual tracking (equipment_units table)
 * - Batch tracking (multiple equipment records)
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';

header('Content-Type: application/json');

$db = getDB();
$equipmentId = $_GET['equipment_id'] ?? null;

if (!$equipmentId) {
    echo json_encode(['success' => false, 'message' => 'Equipment ID required']);
    exit;
}

try {
    // Get equipment basic info
    $stmt = $db->prepare("
        SELECT id, code, name, stock, tracking_type, current_condition, category_id, image
        FROM equipment
        WHERE id = ?
    ");
    $stmt->execute([$equipmentId]);
    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$equipment) {
        echo json_encode(['success' => false, 'message' => 'Equipment not found']);
        exit;
    }

    $units = [];
    $trackingType = $equipment['tracking_type'] ?? 'batch';

    // CASE 1: Individual tracking - get from equipment_units table
    if ($trackingType === 'individual') {
        $stmt = $db->prepare("
            SELECT 
                eu.*,
                CASE 
                    WHEN eu.status = 'borrowed' THEN 
                        (SELECT CONCAT(u.full_name, ' (', DATE_FORMAT(b.borrow_date, '%d/%m'), ')')
                         FROM borrowing_unit_items bui
                         JOIN borrowings b ON bui.borrowing_id = b.id
                         JOIN users u ON b.user_id = u.id
                         WHERE bui.equipment_unit_id = eu.id 
                         AND bui.returned_at IS NULL
                         LIMIT 1)
                    ELSE NULL
                END as borrowed_by_info
            FROM equipment_units eu
            WHERE eu.equipment_id = ?
            ORDER BY 
                FIELD(eu.status, 'available', 'maintenance', 'borrowed', 'disposed'),
                eu.current_condition ASC,
                eu.unit_number ASC
        ");
        $stmt->execute([$equipmentId]);
        $units = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // CASE 2: Batch tracking - check if this is part of a batch (code ends with -XXX)
    else {
        // Extract base code (TIK-009 from TIK-009-001)
        $code = $equipment['code'];
        $baseCode = $code;

        // If code ends with -XXX pattern, get base code
        if (preg_match('/^(.+)-(\d{3})$/', $code, $matches)) {
            $baseCode = $matches[1];  // TIK-009

            // Get all equipment with same base code
            $stmt = $db->prepare("
                SELECT 
                    id,
                    code,
                    name,
                    current_condition,
                    stock,
                    'available' as status,
                    CAST(SUBSTRING_INDEX(code, '-', -1) AS UNSIGNED) as unit_number,
                    NULL as borrowed_by_info,
                    location,
                    description as notes,
                    created_at,
                    updated_at
                FROM equipment
                WHERE code LIKE CONCAT(?, '-%')
                ORDER BY unit_number ASC
            ");
            $stmt->execute([$baseCode]);
            $batchItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Convert batch items to unit format
            foreach ($batchItems as $item) {
                $units[] = [
                    'id' => $item['id'],
                    'equipment_id' => $equipmentId,
                    'unit_number' => $item['unit_number'],
                    'current_condition' => $item['current_condition'],
                    'status' => 'available',  // TODO: Check if borrowed
                    'notes' => $item['notes'],
                    'borrowed_by_info' => null,
                    'created_at' => $item['created_at'],
                    'updated_at' => $item['updated_at']
                ];
            }
        }
    }

    // Count by status
    $availableCount = count(array_filter($units, fn($u) => $u['status'] === 'available'));
    $borrowedCount = count(array_filter($units, fn($u) => $u['status'] === 'borrowed'));
    $maintenanceCount = count(array_filter($units, fn($u) => $u['status'] === 'maintenance'));

    // Debug logging
    error_log("=== Get Equipment Units Debug ===");
    error_log("Equipment ID: " . $equipmentId);
    error_log("Equipment found: " . ($equipment ? 'YES' : 'NO'));
    error_log("Tracking type: " . $trackingType);
    error_log("Total units found: " . count($units));
    error_log("Units data: " . print_r($units, true));

    echo json_encode([
        'success' => true,
        'equipment' => $equipment,
        'units' => $units,
        'stats' => [
            'total' => count($units),
            'available' => $availableCount,
            'borrowed' => $borrowedCount,
            'maintenance' => $maintenanceCount
        ],
        // Debug info
        'debug' => [
            'equipment_id' => $equipmentId,
            'tracking_type' => $trackingType,
            'query_executed' => true,
            'units_count' => count($units),
            'all_units_statuses' => array_column($units, 'status')
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
