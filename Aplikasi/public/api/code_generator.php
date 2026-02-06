<?php
/**
 * API Endpoint untuk Generate Kode Equipment
 * SarprasONE - School Infrastructure Management System
 * 
 * Endpoint ini digunakan untuk:
 * 1. Generate kode equipment otomatis
 * 2. Validasi kode manual
 * 3. Preview kode yang akan di-generate
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../../src/config/database.php';
require_once __DIR__ . '/../../../src/helpers/CodeGenerator.php';

// Handle CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

$action = $_GET['action'] ?? '';
$codeGenerator = new CodeGenerator();

try {
    switch ($action) {
        case 'generate':
            // Generate kode otomatis untuk kategori tertentu
            $categoryId = $_GET['category_id'] ?? null;

            if (!$categoryId) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Category ID diperlukan'
                ]);
                exit;
            }

            $code = $codeGenerator->generateEquipmentCode($categoryId);

            if ($code) {
                echo json_encode([
                    'success' => true,
                    'code' => $code,
                    'message' => 'Kode berhasil di-generate'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Gagal generate kode'
                ]);
            }
            break;

        case 'validate':
            // Validasi kode manual
            $code = $_GET['code'] ?? '';

            if (!$code) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Kode diperlukan'
                ]);
                exit;
            }

            $result = $codeGenerator->validateManualCode($code);
            echo json_encode($result);
            break;

        case 'parse':
            // Parse informasi dari kode
            $code = $_GET['code'] ?? '';

            if (!$code) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Kode diperlukan'
                ]);
                exit;
            }

            $info = $codeGenerator->parseEquipmentCode($code);

            if (!empty($info)) {
                echo json_encode([
                    'success' => true,
                    'data' => $info
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Format kode tidak valid'
                ]);
            }
            break;

        case 'bulk':
            // Generate multiple codes
            $categoryId = $_GET['category_id'] ?? null;
            $count = (int) ($_GET['count'] ?? 1);

            if (!$categoryId) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Category ID diperlukan'
                ]);
                exit;
            }

            if ($count < 1 || $count > 100) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Count harus antara 1-100'
                ]);
                exit;
            }

            $result = $codeGenerator->generateBulkCodes($categoryId, $count);
            echo json_encode($result);
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action tidak valid',
                'available_actions' => [
                    'generate' => 'Generate kode otomatis (parameter: category_id)',
                    'validate' => 'Validasi kode manual (parameter: code)',
                    'parse' => 'Parse informasi kode (parameter: code)',
                    'bulk' => 'Generate multiple codes (parameter: category_id, count)'
                ]
            ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
