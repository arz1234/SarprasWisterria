<?php
/**
 * QR Code API Endpoint
 * Generate and manage QR codes for equipment
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../src/helpers/QRCodeGenerator.php';
require_once __DIR__ . '/../../src/config/auth.php';

// Require authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$qrGenerator = new QRCodeGenerator();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'generate':
        // Generate QR code for equipment
        $equipmentId = $_POST['equipment_id'] ?? $_GET['equipment_id'] ?? null;

        if (!$equipmentId) {
            echo json_encode(['success' => false, 'message' => 'Equipment ID required']);
            exit;
        }

        $qrUrl = $qrGenerator->generateEquipmentQR($equipmentId);
        $qrData = $qrGenerator->generateQRData($equipmentId);

        if ($qrUrl) {
            echo json_encode([
                'success' => true,
                'qr_url' => $qrUrl,
                'qr_data' => $qrData,
                'message' => 'QR code generated successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to generate QR code']);
        }
        break;

    case 'generate_borrowing':
        // Generate QR code for borrowing (for return process)
        $borrowingId = $_POST['borrowing_id'] ?? $_GET['borrowing_id'] ?? null;

        if (!$borrowingId) {
            echo json_encode(['success' => false, 'message' => 'Borrowing ID required']);
            exit;
        }

        $qrUrl = $qrGenerator->generateBorrowingQR($borrowingId);
        $qrData = $qrGenerator->generateBorrowingQRData($borrowingId);

        if ($qrUrl) {
            echo json_encode([
                'success' => true,
                'qr_url' => $qrUrl,
                'qr_data' => $qrData,
                'message' => 'Borrowing QR code generated successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to generate borrowing QR code']);
        }
        break;

    case 'scan':
        // Validate scanned QR code
        $qrData = $_POST['qr_data'] ?? null;

        if (!$qrData) {
            echo json_encode(['success' => false, 'message' => 'QR data required']);
            exit;
        }

        // Try to decode and detect type
        $decoded = json_decode($qrData, true);
        $qrType = $decoded['type'] ?? 'equipment';

        if ($qrType === 'borrowing') {
            // Handle borrowing QR code
            $result = $qrGenerator->validateBorrowingQR($qrData);

            if ($result['valid']) {
                echo json_encode([
                    'success' => true,
                    'type' => 'borrowing',
                    'borrowing' => $result['data'],
                    'message' => $result['message']
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'type' => 'borrowing',
                    'message' => $result['message']
                ]);
            }
        } else {
            // Handle equipment QR code
            $result = $qrGenerator->validateQRCode($qrData);

            if ($result['valid']) {
                // Log the scan
                $scanType = $_POST['scan_type'] ?? 'check';
                $userId = getCurrentUserId();

                try {
                    $db = getDB();
                    $stmt = $db->prepare("CALL log_qr_scan(?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $result['data']['id'],
                        $scanType,
                        $userId,
                        $_POST['location'] ?? null,
                        $_POST['notes'] ?? null
                    ]);

                    echo json_encode([
                        'success' => true,
                        'type' => 'equipment',
                        'equipment' => $result['data'],
                        'message' => 'QR code scanned successfully'
                    ]);
                } catch (Exception $e) {
                    echo json_encode([
                        'success' => true,
                        'type' => 'equipment',
                        'equipment' => $result['data'],
                        'message' => 'QR code valid but scan logging failed'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false,
                    'type' => 'equipment',
                    'message' => $result['message']
                ]);
            }
        }
        break;

    case 'get_equipment':
        // Get equipment details by QR data
        $qrData = $_GET['qr_data'] ?? $_POST['qr_data'] ?? null;

        if (!$qrData) {
            echo json_encode(['success' => false, 'message' => 'QR data required']);
            exit;
        }

        $equipment = $qrGenerator->getEquipmentByQR($qrData);

        if ($equipment) {
            echo json_encode([
                'success' => true,
                'equipment' => $equipment
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Equipment not found']);
        }
        break;

    case 'bulk_generate':
        // Generate QR codes for all equipment (admin only)
        requireAdmin();

        $stats = $qrGenerator->generateBulkQR();

        echo json_encode([
            'success' => true,
            'stats' => $stats,
            'message' => "Generated {$stats['generated']} QR codes successfully"
        ]);
        break;

    case 'download':
        // Download QR code image
        $equipmentId = $_GET['equipment_id'] ?? null;

        if (!$equipmentId) {
            echo json_encode(['success' => false, 'message' => 'Equipment ID required']);
            exit;
        }

        $filepath = $qrGenerator->downloadQRCode($equipmentId);

        if ($filepath) {
            echo json_encode([
                'success' => true,
                'filepath' => str_replace(__DIR__ . '/../../public', '', $filepath),
                'message' => 'QR code downloaded'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to download QR code']);
        }
        break;

    case 'get_label':
        // Get printable label HTML
        $equipmentId = $_GET['equipment_id'] ?? null;

        if (!$equipmentId) {
            echo json_encode(['success' => false, 'message' => 'Equipment ID required']);
            exit;
        }

        $label = $qrGenerator->generatePrintableLabel($equipmentId);

        if ($label) {
            echo json_encode([
                'success' => true,
                'html' => $label
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to generate label']);
        }
        break;

    case 'scan_history':
        // Get scan history for equipment
        $equipmentId = $_GET['equipment_id'] ?? null;

        if (!$equipmentId) {
            echo json_encode(['success' => false, 'message' => 'Equipment ID required']);
            exit;
        }

        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT qsh.*, u.full_name as scanned_by_name, e.name as equipment_name
                FROM qr_scan_history qsh
                LEFT JOIN users u ON qsh.scanned_by = u.id
                LEFT JOIN equipment e ON qsh.equipment_id = e.id
                WHERE qsh.equipment_id = ?
                ORDER BY qsh.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$equipmentId]);
            $history = $stmt->fetchAll();

            echo json_encode([
                'success' => true,
                'history' => $history
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action',
            'available_actions' => ['generate', 'scan', 'get_equipment', 'bulk_generate', 'download', 'get_label', 'scan_history']
        ]);
}
