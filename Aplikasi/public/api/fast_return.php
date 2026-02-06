<?php
// Disable error display to prevent JSON corruption
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Enable CORS for testing
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Log debug info
function debug_log($message)
{
    file_put_contents(__DIR__ . '/debug_fast_return.log', date('[Y-m-d H:i:s] ') . $message . PHP_EOL, FILE_APPEND);
}

try {
    debug_log("Starting request processing...");

    require_once __DIR__ . '/../../src/config/database.php';
    require_once __DIR__ . '/../../src/config/auth.php';
    require_once __DIR__ . '/../../src/models/Return.php';
    require_once __DIR__ . '/../../src/models/Borrowing.php';

    debug_log("Files included successfully");

    // Only allow logged in admins/operators
    if (!isAdminOrOperator()) {
        throw new Exception('Unauthorized access');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed');
    }

    $borrowing_id = $_POST['borrowing_id'] ?? null;
    $condition = $_POST['condition'] ?? 'baik';

    debug_log("Borrowing ID: " . $borrowing_id);

    if (!$borrowing_id) {
        throw new Exception('Borrowing ID is required');
    }

    $borrowingModel = new Borrowing();
    $returnModel = new ReturnModel();

    // Get borrowing details
    debug_log("Fetching borrowing details...");
    // Pastikan method ini ada dan benar (findById)
    if (!method_exists($borrowingModel, 'findById')) {
        throw new Exception("Method findById not found in Borrowing model");
    }

    $borrowing = $borrowingModel->findById($borrowing_id);

    if (!$borrowing) {
        throw new Exception('Data peminjaman tidak ditemukan ID: ' . $borrowing_id);
    }

    debug_log("Borrowing found: " . json_encode($borrowing));

    if (!in_array($borrowing['status'], ['approved', 'active'])) {
        throw new Exception('Status peminjaman tidak valid: ' . $borrowing['status']);
    }

    // Auto-fill return data
    $returnData = [
        'borrowing_id' => $borrowing_id,
        'return_date' => date('Y-m-d'),
        'returned_quantity' => $borrowing['quantity'],
        'condition_on_return' => $condition,
        'damage_description' => '',
        'damage_category' => '',
        'notes' => 'Fast return via QR Scanner'
    ];

    debug_log("Recording return...");

    $result = $returnModel->recordReturn($returnData);

    debug_log("Return result: " . json_encode($result));

    if (isset($result['success']) && $result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'Pengembalian berhasil dikonfirmasi!',
            'borrower' => $borrowing['user_name'],
            'equipment' => $borrowing['equipment_name']
        ]);
    } else {
        $msg = $result['message'] ?? 'Unknown error from recordReturn';
        throw new Exception($msg);
    }

} catch (Throwable $e) {
    debug_log("ERROR: " . $e->getMessage());
    debug_log("Trace: " . $e->getTraceAsString());

    // Force 200 OK so JS can read the error message
    http_response_code(200);
    echo json_encode([
        'success' => false,
        'message' => 'Server Error: ' . $e->getMessage()
    ]);
}
