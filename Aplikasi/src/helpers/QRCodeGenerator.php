<?php
/**
 * QR Code Generator Helper
 * SarprasONE - School Infrastructure Management System
 * 
 * Uses Google Charts API for QR code generation (no installation needed)
 */

class QRCodeGenerator
{
    // Using Google Charts API (more stable and reliable)
    private $baseUrl = 'https://chart.googleapis.com/chart';
    private $fallbackUrl = 'https://api.qrserver.com/v1/create-qr-code/';
    private $db;

    public function __construct()
    {
        require_once __DIR__ . '/../config/database.php';
        $this->db = getDB();
    }

    /**
     * Generate QR Code for equipment
     * @param int $equipmentId
     * @param array $options ['size' => 300, 'format' => 'png']
     * @return string QR Code image URL
     */
    public function generateEquipmentQR($equipmentId, $options = [])
    {
        // Default options
        $size = $options['size'] ?? 300;
        $format = $options['format'] ?? 'png';

        // Get equipment data
        $stmt = $this->db->prepare("SELECT * FROM equipment WHERE id = ?");
        $stmt->execute([$equipmentId]);
        $equipment = $stmt->fetch();

        if (!$equipment) {
            return false;
        }

        // Create QR data (JSON format for easy parsing)
        $qrData = json_encode([
            'type' => 'equipment',
            'id' => $equipment['id'],
            'code' => $equipment['code'],
            'name' => $equipment['name'],
            'category_id' => $equipment['category_id']
        ]);

        // Generate QR code URL using Google Charts API
        $qrUrl = $this->baseUrl . '?' . http_build_query([
            'cht' => 'qr',              // Chart type: QR code
            'chs' => $size . 'x' . $size, // Chart size
            'chl' => $qrData,           // Chart data
            'choe' => 'UTF-8'           // Encoding
        ]);

        // Update equipment with QR code flag
        $this->updateEquipmentQRStatus($equipmentId, true);

        return $qrUrl;
    }

    /**
     * Generate QR Code data string
     * @param int $equipmentId
     * @return string JSON encoded data
     */
    public function generateQRData($equipmentId)
    {
        $stmt = $this->db->prepare("SELECT * FROM equipment WHERE id = ?");
        $stmt->execute([$equipmentId]);
        $equipment = $stmt->fetch();

        if (!$equipment) {
            return false;
        }

        return json_encode([
            'type' => 'equipment',
            'id' => $equipment['id'],
            'code' => $equipment['code'],
            'name' => $equipment['name'],
            'category_id' => $equipment['category_id'],
            'location' => $equipment['location'],
            'stock' => $equipment['stock']
        ]);
    }

    /**
     * Download QR Code image
     * @param int $equipmentId
     * @param string $savePath Directory to save (optional)
     * @return string|bool File path or false
     */
    public function downloadQRCode($equipmentId, $savePath = null)
    {
        $stmt = $this->db->prepare("SELECT code FROM equipment WHERE id = ?");
        $stmt->execute([$equipmentId]);
        $equipment = $stmt->fetch();

        if (!$equipment) {
            return false;
        }

        $qrUrl = $this->generateEquipmentQR($equipmentId, ['size' => 500]);

        // Default save path
        if (!$savePath) {
            $savePath = __DIR__ . '/../../public/uploads/qrcodes/';
        }

        // Create directory if not exists
        if (!is_dir($savePath)) {
            mkdir($savePath, 0777, true);
        }

        $filename = 'qr_' . $equipment['code'] . '.png';
        $filepath = $savePath . $filename;

        // Download QR code
        $imageData = file_get_contents($qrUrl);
        if ($imageData) {
            file_put_contents($filepath, $imageData);
            return $filepath;
        }

        return false;
    }

    /**
     * Generate QR Code with logo (custom)
     * @param int $equipmentId
     * @param string $logoPath Path to logo image
     * @return string QR Code URL
     */
    public function generateQRWithLogo($equipmentId, $logoPath = null)
    {
        $qrData = $this->generateQRData($equipmentId);

        if (!$qrData) {
            return false;
        }

        // Using Google Charts API with custom styling
        $params = [
            'cht' => 'qr',
            'chs' => '300x300',
            'chl' => $qrData,
            'choe' => 'UTF-8'
        ];

        return $this->baseUrl . '?' . http_build_query($params);
    }

    /**
     * Decode QR data
     * @param string $qrData JSON encoded QR data
     * @return array|false Decoded data or false
     */
    public function decodeQRData($qrData)
    {
        $data = json_decode($qrData, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }

        return $data;
    }

    /**
     * Get equipment by QR data
     * @param string $qrData JSON encoded QR data
     * @return array|false Equipment data or false
     */
    public function getEquipmentByQR($qrData)
    {
        $decoded = $this->decodeQRData($qrData);

        if (!$decoded || $decoded['type'] !== 'equipment') {
            return false;
        }

        // If 'id' is present, it's a single item (legacy or robust single)
        if (isset($decoded['id'])) {
            $stmt = $this->db->prepare("
                SELECT e.*, c.name as category_name 
                FROM equipment e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.id = ?
            ");
            $stmt->execute([$decoded['id']]);
            $item = $stmt->fetch();
            if ($item)
                $item['is_batch'] = false;
            return $item;
        }

        // Check for Batch Range
        if (isset($decoded['batch_id']) || (isset($decoded['start_code']) && isset($decoded['end_code']))) {
            // This is a batch QR
            $startCode = $decoded['start_code'];
            $endCode = $decoded['end_code'];

            // Get all items in range
            $stmt = $this->db->prepare("
                SELECT e.code, e.name, e.current_condition, c.name as category_name
                FROM equipment e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.code BETWEEN ? AND ?
                ORDER BY e.code ASC
             ");
            $stmt->execute([$startCode, $endCode]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($items))
                return false;

            // Return a 'virtual' item that represents the batch
            return [
                'id' => 'batch_' . $startCode,
                'code' => "$startCode - $endCode",
                'name' => "Batch: " . $items[0]['name'], // Use first item name as base
                'category_name' => $items[0]['category_name'],
                'stock' => count($items),
                'current_condition' => 'mixed', // Can be mixed
                'is_batch' => true,
                'batch_items_html' => $this->formatTableData($items), // Pre-render table
                'batch_count' => count($items)
            ];
        }

        return false;
    }

    /**
     * Helper to format generic data as HTML table
     */
    private function formatTableData($data)
    {
        if (empty($data))
            return '<p>Tidak ada data</p>';

        $html = '<div style="max-height: 200px; overflow-y: auto; border: 1px solid #eee;">';
        $html .= '<table style="width:100%; border-collapse: collapse; font-size: 12px;">';
        $html .= '<thead style="background: #f8f9fa;"><tr>';
        foreach (array_keys($data[0]) as $header) {
            $html .= '<th style="padding: 8px; border-bottom: 1px solid #ddd; text-align: left;">' . ucfirst($header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($data as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td style="padding: 8px; border-bottom: 1px solid #eee;">' . htmlspecialchars($cell) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div>';
        return $html;
    }

    /**
     * Update equipment QR status
     * @param int $equipmentId
     * @param bool $hasQR
     * @return bool
     */
    private function updateEquipmentQRStatus($equipmentId, $hasQR = true)
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE equipment 
                SET has_qr_code = ?, qr_generated_at = NOW() 
                WHERE id = ?
            ");
            return $stmt->execute([$hasQR ? 1 : 0, $equipmentId]);
        } catch (PDOException $e) {
            // If columns don't exist, ignore (will be added in schema update)
            return true;
        }
    }

    /**
     * Generate bulk QR codes for all equipment
     * @return array Statistics
     */
    public function generateBulkQR()
    {
        $stmt = $this->db->query("SELECT id FROM equipment");
        $equipments = $stmt->fetchAll();

        $stats = [
            'total' => count($equipments),
            'generated' => 0,
            'failed' => 0
        ];

        foreach ($equipments as $equipment) {
            if ($this->generateEquipmentQR($equipment['id'])) {
                $stats['generated']++;
            } else {
                $stats['failed']++;
            }
        }

        return $stats;
    }

    /**
     * Generate printable QR code label HTML
     * @param int $equipmentId
     * @return string HTML content
     */
    public function generatePrintableLabel($equipmentId)
    {
        $stmt = $this->db->prepare("SELECT * FROM equipment WHERE id = ?");
        $stmt->execute([$equipmentId]);
        $equipment = $stmt->fetch();

        if (!$equipment) {
            return false;
        }

        $qrUrl = $this->generateEquipmentQR($equipmentId, ['size' => 200]);

        $html = '
        <div style="width: 8cm; height: 5cm; border: 2px solid #333; padding: 10px; text-align: center; page-break-after: always;">
            <h3 style="margin: 0; font-size: 14px; font-weight: bold;">' . htmlspecialchars($equipment['name']) . '</h3>
            <p style="margin: 5px 0; font-size: 12px;">Kode: <strong>' . htmlspecialchars($equipment['code']) . '</strong></p>
            <img src="' . $qrUrl . '" alt="QR Code" style="width: 150px; height: 150px; margin: 10px auto;">
            <p style="margin: 5px 0; font-size: 10px; color: #666;">Scan untuk info detail</p>
        </div>';

        return $html;
    }

    /**
     * Validate QR code data
     * @param string $qrData
     * @return array ['valid' => bool, 'message' => string, 'data' => array]
     */
    public function validateQRCode($qrData)
    {
        $decoded = $this->decodeQRData($qrData);

        if (!$decoded) {
            return [
                'valid' => false,
                'message' => 'Invalid QR code format',
                'data' => null
            ];
        }

        if (!isset($decoded['type']) || $decoded['type'] !== 'equipment') {
            return [
                'valid' => false,
                'message' => 'QR code is not for equipment',
                'data' => null
            ];
        }

        $equipment = $this->getEquipmentByQR($qrData);

        if (!$equipment) {
            return [
                'valid' => false,
                'message' => 'Equipment not found',
                'data' => null
            ];
        }

        return [
            'valid' => true,
            'message' => 'Valid equipment QR code',
            'data' => $equipment
        ];
    }

    /**
     * Generate barcode (Code 128 format)
     * @param string $code Equipment code
     * @return string Barcode image URL
     */
    public function generateBarcode($code)
    {
        // Using barcode API
        return 'https://barcode.tec-it.com/barcode.ashx?' . http_build_query([
            'data' => $code,
            'code' => 'Code128',
            'multiplebarcodes' => 'false',
            'translate-esc' => 'false',
            'unit' => 'Fit',
            'dpi' => '96',
            'imagetype' => 'Png',
            'rotation' => '0',
            'color' => '000000',
            'bgcolor' => 'FFFFFF',
            'qunit' => 'Mm',
            'quiet' => '0'
        ]);
    }

    /**
     * Generate QR Code for borrowing (for return process)
     * Supports both single and multi-item borrowing
     * @param int $borrowingId
     * @param array $options ['size' => 300, 'format' => 'png']
     * @return string QR Code image URL
     */
    public function generateBorrowingQR($borrowingId, $options = [])
    {
        $size = $options['size'] ?? 300;
        $format = $options['format'] ?? 'png';

        // Get borrowing data
        $stmt = $this->db->prepare("
            SELECT 
                b.*,
                u.id as user_id,
                u.full_name as user_name,
                u.username
            FROM borrowings b
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ?
        ");
        $stmt->execute([$borrowingId]);
        $borrowing = $stmt->fetch();

        if (!$borrowing) {
            return false;
        }

        // Check if multi-item borrowing
        if ($borrowing['is_multi_item'] == 1) {
            // Multi-item: get items from borrowing_items table
            $itemsStmt = $this->db->prepare("
                SELECT 
                    bi.*,
                    e.id as equipment_id,
                    e.code as equipment_code,
                    e.name as equipment_name
                FROM borrowing_items bi
                JOIN equipment e ON bi.equipment_item_id = e.id
                WHERE bi.borrowing_id = ?
            ");
            $itemsStmt->execute([$borrowingId]);
            $items = $itemsStmt->fetchAll();

            // Create QR data for multi-item borrowing
            $qrData = json_encode([
                'type' => 'borrowing',
                'is_multi_item' => true,
                'borrowing_id' => $borrowing['id'],
                'user_id' => $borrowing['user_id'],
                'user_name' => $borrowing['user_name'],
                'items' => array_map(function ($item) {
                    return [
                        'equipment_id' => $item['equipment_id'],
                        'equipment_code' => $item['equipment_code'],
                        'equipment_name' => $item['equipment_name'],
                        'quantity' => $item['quantity']
                    ];
                }, $items),
                'item_count' => count($items),
                'borrowed_at' => $borrowing['borrow_date'],
                'return_date' => $borrowing['estimated_return_date']
            ]);
        } else {
            // Single item: use old logic with equipment_id from borrowings table
            $equipmentStmt = $this->db->prepare("
                SELECT id, code, name 
                FROM equipment 
                WHERE id = ?
            ");
            $equipmentStmt->execute([$borrowing['equipment_id']]);
            $equipment = $equipmentStmt->fetch();

            if (!$equipment) {
                return false;
            }

            // Create QR data for single-item borrowing (legacy)
            $qrData = json_encode([
                'type' => 'borrowing',
                'is_multi_item' => false,
                'borrowing_id' => $borrowing['id'],
                'user_id' => $borrowing['user_id'],
                'user_name' => $borrowing['user_name'],
                'equipment_id' => $equipment['id'],
                'equipment_code' => $equipment['code'],
                'equipment_name' => $equipment['name'],
                'borrowed_at' => $borrowing['borrow_date'],
                'return_date' => $borrowing['estimated_return_date']
            ]);
        }

        // Use QR Server API (better for longer data)
        $qrUrl = $this->fallbackUrl . '?' . http_build_query([
            'size' => $size . 'x' . $size,
            'data' => $qrData,
            'format' => $format
        ]);

        return $qrUrl;
    }

    /**
     * Get borrowing by QR data
     * @param string $qrData JSON encoded QR data
     * @return array|false Borrowing data or false
     */
    public function getBorrowingByQR($qrData)
    {
        $decoded = $this->decodeQRData($qrData);

        if (!$decoded || $decoded['type'] !== 'borrowing') {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT 
                b.*,
                u.full_name as user_name,
                u.username,
                e.code as equipment_code,
                e.name as equipment_name,
                e.current_condition,
                c.name as category_name
            FROM borrowings b
            JOIN users u ON b.user_id = u.id
            JOIN equipment e ON b.equipment_id = e.id
            LEFT JOIN categories c ON e.category_id = c.id
            WHERE b.id = ?
        ");
        $stmt->execute([$decoded['borrowing_id']]);

        return $stmt->fetch();
    }

    /**
     * Validate borrowing QR code
     * @param string $qrData
     * @return array ['valid' => bool, 'message' => string, 'data' => array]
     */
    public function validateBorrowingQR($qrData)
    {
        $decoded = $this->decodeQRData($qrData);

        if (!$decoded) {
            return [
                'valid' => false,
                'message' => 'Invalid QR code format',
                'data' => null
            ];
        }

        if (!isset($decoded['type']) || $decoded['type'] !== 'borrowing') {
            return [
                'valid' => false,
                'message' => 'QR code is not for borrowing',
                'data' => null
            ];
        }

        $borrowing = $this->getBorrowingByQR($qrData);

        if (!$borrowing) {
            return [
                'valid' => false,
                'message' => 'Borrowing not found',
                'data' => null
            ];
        }

        // Check if already returned
        if ($borrowing['status'] === 'returned') {
            return [
                'valid' => false,
                'message' => 'This item has already been returned',
                'data' => $borrowing
            ];
        }

        // Check if borrowing is approved or active
        if (!in_array($borrowing['status'], ['approved', 'active'])) {
            return [
                'valid' => false,
                'message' => 'Borrowing is not approved yet (Status: ' . $borrowing['status'] . ')',
                'data' => $borrowing
            ];
        }

        // Check if QR code has expired (return date passed)
        // We still allow scanning for overdue items, but we flag it
        if (isset($borrowing['estimated_return_date'])) {
            $returnDate = new DateTime($borrowing['estimated_return_date']);
            $today = new DateTime();
            $today->setTime(0, 0, 0); // Set to start of day for fair comparison

            if ($returnDate < $today) {
                return [
                    'valid' => true, // Still valid for return process
                    'message' => 'Barang Terlambat Kembali (Overdue)', // Warning message
                    'data' => $borrowing,
                    'overdue' => true
                ];
            }
        }

        return [
            'valid' => true,
            'message' => 'Valid borrowing QR code',
            'data' => $borrowing
        ];
    }

    /**
     * Generate borrowing QR data string
     * Supports both single and multi-item borrowing
     * @param int $borrowingId
     * @return string JSON encoded data
     */
    public function generateBorrowingQRData($borrowingId)
    {
        // Get borrowing data
        $stmt = $this->db->prepare("
            SELECT 
                b.*,
                u.full_name as user_name
            FROM borrowings b
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ?
        ");
        $stmt->execute([$borrowingId]);
        $borrowing = $stmt->fetch();

        if (!$borrowing) {
            return false;
        }

        // Check if multi-item borrowing
        if ($borrowing['is_multi_item'] == 1) {
            // Multi-item: get items from borrowing_items table
            $itemsStmt = $this->db->prepare("
                SELECT 
                    bi.*,
                    e.id as equipment_id,
                    e.code as equipment_code,
                    e.name as equipment_name
                FROM borrowing_items bi
                JOIN equipment e ON bi.equipment_item_id = e.id
                WHERE bi.borrowing_id = ?
            ");
            $itemsStmt->execute([$borrowingId]);
            $items = $itemsStmt->fetchAll();

            return json_encode([
                'type' => 'borrowing',
                'is_multi_item' => true,
                'borrowing_id' => $borrowing['id'],
                'user_id' => $borrowing['user_id'],
                'user_name' => $borrowing['user_name'],
                'items' => array_map(function ($item) {
                    return [
                        'equipment_id' => $item['equipment_id'],
                        'equipment_code' => $item['equipment_code'],
                        'equipment_name' => $item['equipment_name'],
                        'quantity' => $item['quantity']
                    ];
                }, $items),
                'item_count' => count($items),
                'borrowed_at' => $borrowing['borrow_date'],
                'return_date' => $borrowing['estimated_return_date']
            ]);
        } else {
            // Single item
            $equipmentStmt = $this->db->prepare("
                SELECT id, code, name 
                FROM equipment 
                WHERE id = ?
            ");
            $equipmentStmt->execute([$borrowing['equipment_id']]);
            $equipment = $equipmentStmt->fetch();

            if (!$equipment) {
                return false;
            }

            return json_encode([
                'type' => 'borrowing',
                'is_multi_item' => false,
                'borrowing_id' => $borrowing['id'],
                'user_id' => $borrowing['user_id'],
                'user_name' => $borrowing['user_name'],
                'equipment_id' => $equipment['id'],
                'equipment_code' => $equipment['code'],
                'equipment_name' => $equipment['name'],
                'borrowed_at' => $borrowing['borrow_date'],
                'return_date' => $borrowing['estimated_return_date']
            ]);
        }
    }
}
