<?php
/**
 * Item Code Generator API
 * Updated to match ItemCodeGenerator.php 3-segment format
 * 
 * Format:
 * - Single item: CAT-NNN (e.g., FUR-001)
 * - Batch items: CAT-NNN-MMM (e.g., FUR-001-001, FUR-001-002, ...)
 */

// Return JSON, suppress HTML errors
header('Content-Type: application/json');
error_reporting(0);

try {
    require_once __DIR__ . '/../../src/config/database.php';
    $db = getDB();

    $action = $_GET['action'] ?? 'generate';
    $categoryId = (int) ($_GET['category_id'] ?? 0);

    if (!$categoryId) {
        echo json_encode(['success' => false, 'message' => 'Category ID required']);
        exit;
    }

    // Get category
    $stmt = $db->prepare("SELECT id, name, prefix FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cat) {
        echo json_encode(['success' => false, 'message' => 'Category not found']);
        exit;
    }

    $prefix = $cat['prefix'];
    if (empty($prefix)) {
        echo json_encode(['success' => false, 'message' => 'Category has no prefix']);
        exit;
    }

    // Helper: Get last main number for this prefix
    function getLastMainNumber($db, $prefix)
    {
        $stmt = $db->prepare("
            SELECT code 
            FROM equipment 
            WHERE code LIKE ? 
            ORDER BY LENGTH(code) DESC, code DESC 
            LIMIT 1
        ");
        $stmt->execute([$prefix . '-%']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return 0;
        }

        // Extract main number (second segment)
        $parts = explode('-', $result['code']);
        if (count($parts) >= 2) {
            return (int) $parts[1];
        }

        return 0;
    }

    // BATCH MODE - Generate 3-segment codes (CAT-NNN-MMM)
    if ($action === 'batch') {
        $count = (int) ($_GET['count'] ?? 1);

        if ($count < 1 || $count > 100) {
            echo json_encode(['success' => false, 'message' => 'Count must be between 1 and 100']);
            exit;
        }

        // Get last main number
        $lastMainNum = getLastMainNumber($db, $prefix);
        $newMainNum = $lastMainNum + 1;

        // Generate batch codes with 3 segments
        $codes = [];
        for ($i = 1; $i <= $count; $i++) {
            $codes[] = sprintf("%s-%03d-%03d", $prefix, $newMainNum, $i);
        }

        echo json_encode([
            'success' => true,
            'codes' => $codes,
            'prefix' => $prefix,
            'main_number' => $newMainNum,
            'message' => "Generated $count batch codes"
        ]);
        exit;
    }

    // SINGLE MODE - Generate 2-segment code (CAT-NNN)
    $lastMainNum = getLastMainNumber($db, $prefix);
    $newMainNum = $lastMainNum + 1;
    $code = sprintf("%s-%03d", $prefix, $newMainNum);

    echo json_encode([
        'success' => true,
        'code' => $code,
        'prefix' => $prefix,
        'number' => $newMainNum,
        'message' => 'Code generated successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>