<?php
/**
 * SUPER SAFE API V2
 * Tujuannya: Memastikan output SELALU JSON, apapun yang terjadi.
 */

// 1. Matikan semua output error ke layar
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// 2. Bersihkan buffer output yang mungkin sudah ada
while (ob_get_level())
    ob_end_clean();

// 3. Start buffer baru
ob_start();

// 4. Set Header JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$response = [];

try {
    // === CONFIG DATABASE MANUAL ===
    // Sesuaikan ini dengan config XAMPP Anda
    $db_host = 'localhost';
    $db_name = 'sarpras_db';
    $db_user = 'root';
    $db_pass = '';

    // Koneksi PDO
    $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // === LOGIC ===
    $action = $_GET['action'] ?? '';
    $categoryId = (int) ($_GET['category_id'] ?? 0);

    if ($action === 'generate') {
        if ($categoryId <= 0) {
            throw new Exception("Pilih kategori terlebih dahulu!");
        }

        // 1. Ambil nama kategori
        $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
        $stmt->execute([$categoryId]);
        $cat = $stmt->fetch();

        if (!$cat) {
            throw new Exception("Kategori ID $categoryId tidak ditemukan di database");
        }

        // 2. Buat prefix (Ambil 3 huruf pertama, uppercase, huruf saja)
        // Contoh: "Alat Tulis" -> "ALA"
        $cleanName = preg_replace('/[^a-zA-Z]/', '', $cat['name']);
        $prefix = strtoupper(substr($cleanName, 0, 3));

        // Pad jika kurang dari 3 huruf (misal "PC" -> "PCX")
        if (strlen($prefix) < 3) {
            $prefix = str_pad($prefix, 3, 'X');
        }

        // 3. Cari nomor terakhir di tabel equipment
        // Query: Cari kode yang diawali prefix ini
        $stmt = $pdo->prepare("SELECT code FROM equipment WHERE code LIKE ? ORDER BY LENGTH(code) DESC, code DESC LIMIT 1");
        $stmt->execute([$prefix . '-%']);
        $lastItem = $stmt->fetch();

        $nextNum = 1;
        if ($lastItem) {
            // Parse kode terakhir: XXX-NNN
            $parts = explode('-', $lastItem['code']);
            if (count($parts) >= 2 && is_numeric(end($parts))) {
                $nextNum = (int) end($parts) + 1;
            }
        }

        // 4. Format kode baru
        $newCode = sprintf("%s-%03d", $prefix, $nextNum);

        $response = [
            'success' => true,
            'code' => $newCode,
            'message' => "Sukses generate: $newCode"
        ];
    } else {
        $response = ['success' => false, 'message' => "Action '$action' tidak dikenal"];
    }

} catch (PDOException $e) {
    // Error Database
    $response = [
        'success' => false,
        'message' => "Database Error: " . $e->getMessage()
    ];
} catch (Exception $e) {
    // Error Umum
    $response = [
        'success' => false,
        'message' => "Error: " . $e->getMessage()
    ];
}

// === OUTPUT FINAL ===
// Pastikan tidak ada sampah lain
ob_clean();
echo json_encode($response);
exit;
