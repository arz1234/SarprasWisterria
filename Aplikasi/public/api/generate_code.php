<?php
/**
 * Generate Code API
 * Test API for equipment code generation
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/helpers/ItemCodeGenerator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$categoryId = $input['category_id'] ?? null;

if (!$categoryId) {
    echo json_encode([
        'success' => false,
        'message' => 'Category ID required'
    ]);
    exit;
}

try {
    $generator = new ItemCodeGenerator();
    $code = $generator->generateItemCode($categoryId);

    if ($code) {
        // Parse the code to get prefix and number
        $parts = explode('-', $code);

        echo json_encode([
            'success' => true,
            'code' => $code,
            'prefix' => $parts[0] ?? '',
            'number' => $parts[1] ?? '',
            'message' => 'Kode berhasil di-generate'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal generate kode. Pastikan kategori memiliki prefix.'
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>