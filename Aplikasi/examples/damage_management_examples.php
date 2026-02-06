<?php
/**
 * CONTOH PRAKTIS: Implementasi Business Logic Kerusakan
 * File: examples/damage_management_examples.php
 * 
 * Dokumen ini berisi contoh-contoh penggunaan business logic kerusakan
 * di aplikasi SarprasONE
 */

require_once '../src/config/database.php';
require_once '../src/models/Return.php';
require_once '../src/models/Equipment.php';
require_once '../src/models/Borrowing.php';

// ============================================
// EXAMPLE 1: Record Pengembalian BAIK
// ============================================

function example_return_good_condition()
{
    $returnModel = new ReturnModel();

    $data = [
        'borrowing_id' => 1,
        'return_date' => date('Y-m-d'),
        'returned_quantity' => 1,
        'condition_on_return' => 'baik',  // ✅ Equipment dalam kondisi baik
        'inspected_by' => getCurrentUserId(),
        'notes' => 'Equipment dikembalikan dalam kondisi sempurna'
    ];

    $result = $returnModel->recordReturn($data);

    if ($result['success']) {
        echo "✅ Pengembalian berhasil dicatat!\n";
        echo "ID Return: " . $result['id'] . "\n";
    } else {
        echo "❌ Error: " . $result['message'] . "\n";
    }

    return $result;
}

// ============================================
// EXAMPLE 2: Record Pengembalian RUSAK RINGAN
// ============================================

function example_return_minor_damage()
{
    $returnModel = new ReturnModel();

    // Step 1: Upload foto kerusakan terlebih dahulu
    $damagePhotoPath = uploadDamagePhoto($_FILES['damage_photo']);

    // Step 2: Record return dengan damage info
    $data = [
        'borrowing_id' => 2,
        'return_date' => date('Y-m-d'),
        'returned_quantity' => 1,
        'condition_on_return' => 'rusak_ringan',  // ⚠️ Rusak Ringan

        // ✅ WAJIB untuk kondisi rusak:
        'damage_description' => 'Kursi kaki goyang di bagian kanan depan. ' .
            'Baut pengunci sudah kendor. ' .
            'Masih bisa digunakan tapi perlu dikencangkan.',
        'damage_photo' => $damagePhotoPath,
        'damage_category' => 'Fisik',

        'inspected_by' => getCurrentUserId(),
        'notes' => 'Disarankan untuk perbaikan dalam waktu 1 minggu'
    ];

    $result = $returnModel->recordReturn($data);

    if ($result['success']) {
        echo "⚠️ Pengembalian dengan kerusakan ringan tercatat!\n";
        echo "ID Return: " . $result['id'] . "\n";
        echo "📸 Foto kerusakan: " . $damagePhotoPath . "\n";

        // Auto-create maintenance job
        createMaintenanceJob($data['borrowing_id'], $data['damage_description']);
    } else {
        echo "❌ Error: " . $result['message'] . "\n";
    }

    return $result;
}

// ============================================
// EXAMPLE 3: Record Pengembalian RUSAK BERAT
// ============================================

function example_return_major_damage()
{
    $returnModel = new ReturnModel();

    // Upload multiple photos jika perlu
    $damagePhotos = [
        uploadDamagePhoto($_FILES['photo_1']),
        uploadDamagePhoto($_FILES['photo_2']),
        uploadDamagePhoto($_FILES['photo_3'])
    ];

    $data = [
        'borrowing_id' => 3,
        'return_date' => date('Y-m-d'),
        'returned_quantity' => 1,
        'condition_on_return' => 'rusak_berat',  // ❌ Rusak Berat

        'damage_description' => 'Proyektor tidak menyala sama sekali. ' .
            'Sudah dicoba di beberapa sumber listrik tetap mati. ' .
            'Lampu indikator tidak menyala. ' .
            'Kemungkinan kerusakan pada power supply atau mainboard. ' .
            'Tidak bisa digunakan untuk presentasi.',
        'damage_photo' => $damagePhotos[0], // Main photo
        'damage_category' => 'Fungsional',

        'inspected_by' => getCurrentUserId(),
        'notes' => 'CRITICAL: Equipment tidak bisa digunakan. ' .
            'Perlu assessment apakah bisa diperbaiki atau perlu diganti.'
    ];

    $result = $returnModel->recordReturn($data);

    if ($result['success']) {
        echo "❌ Pengembalian dengan kerusakan berat tercatat!\n";
        echo "⚠️ WARNING: Equipment tidak tersedia untuk dipinjam\n";

        // Send notification ke admin
        sendCriticalDamageNotification($data);

        // Create high-priority maintenance job
        createMaintenanceJob($data['borrowing_id'], $data['damage_description'], 'high');

        // Log untuk insurance claim
        logInsuranceClaim($data);
    }

    return $result;
}

// ============================================
// EXAMPLE 4: Record Pengembalian HILANG
// ============================================

function example_return_lost_item()
{
    $returnModel = new ReturnModel();

    $data = [
        'borrowing_id' => 4,
        'return_date' => date('Y-m-d'),
        'returned_quantity' => 0,  // ❌ Tidak ada yang dikembalikan
        'condition_on_return' => 'hilang',  // 🔍 Hilang

        'damage_description' => 'Kalkulator scientific Casio FX-991EX hilang. ' .
            'Terakhir digunakan di Lab Matematika tanggal 2024-01-25. ' .
            'Sudah dicari di seluruh area lab dan tas siswa. ' .
            'Kemungkinan tertinggal atau terbawa pulang.',
        'damage_photo' => null,  // Tidak ada foto karena hilang
        'damage_category' => 'Hilang',

        'inspected_by' => getCurrentUserId(),
        'notes' => 'User akan dikenakan sanksi penggantian.' .
            'Nilai equipment: Rp 450.000'
    ];

    $result = $returnModel->recordReturn($data);

    if ($result['success']) {
        echo "🔍 Pengembalian equipment hilang tercatat!\n";
        echo "📉 Stock berkurang: 1 unit\n";

        // Create penalty untuk user
        createUserPenalty($data['borrowing_id'], 'lost_item', 450000);

        // Send notification ke user
        sendLostItemNotification($data);

        // Update procurement request (need replacement)
        suggestProcurement($data);
    }

    return $result;
}

// ============================================
// EXAMPLE 5: Validasi Sebelum Record Return
// ============================================

function example_validation_before_return($borrowingId)
{
    $borrowingModel = new Borrowing();
    $borrowing = $borrowingModel->findById($borrowingId);

    // Validation 1: Borrowing exists
    if (!$borrowing) {
        return [
            'valid' => false,
            'message' => 'Peminjaman tidak ditemukan'
        ];
    }

    // Validation 2: Not already returned
    if ($borrowing['status'] === 'returned') {
        return [
            'valid' => false,
            'message' => 'Peminjaman sudah dikembalikan sebelumnya',
            'return_date' => $borrowing['actual_return_date']
        ];
    }

    // Validation 3: Is overdue?
    $isOverdue = false;
    $daysOverdue = 0;
    if (strtotime($borrowing['estimated_return_date']) < strtotime('today')) {
        $isOverdue = true;
        $daysOverdue = floor((strtotime('today') - strtotime($borrowing['estimated_return_date'])) / 86400);
    }

    return [
        'valid' => true,
        'borrowing' => $borrowing,
        'is_overdue' => $isOverdue,
        'days_overdue' => $daysOverdue
    ];
}

// ============================================
// EXAMPLE 6: Upload Damage Photo
// ============================================

function uploadDamagePhoto($file)
{
    // Validation
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Format file tidak didukung. Gunakan JPG, JPEG, atau PNG.');
    }

    if ($file['size'] > $maxSize) {
        throw new Exception('Ukuran file terlalu besar. Maksimal 5MB.');
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'damage_' . time() . '_' . uniqid() . '.' . $extension;

    // Upload path
    $uploadDir = '../uploads/damage_photos/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $uploadPath = $uploadDir . $filename;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {

        // Optional: Upload to Cloudinary jika enabled
        if (defined('CLOUDINARY_ENABLED') && CLOUDINARY_ENABLED) {
            $cloudinaryUrl = uploadToCloudinary($uploadPath);
            return $cloudinaryUrl;
        }

        return $uploadPath;
    } else {
        throw new Exception('Gagal upload foto kerusakan.');
    }
}

// ============================================
// EXAMPLE 7: Get Damage Statistics
// ============================================

function example_get_damage_statistics($startDate = null, $endDate = null)
{
    $returnModel = new ReturnModel();

    $filters = [];
    if ($startDate && $endDate) {
        $filters['start_date'] = $startDate;
        $filters['end_date'] = $endDate;
    } else {
        // Default: Last 30 days
        $filters['start_date'] = date('Y-m-d', strtotime('-30 days'));
        $filters['end_date'] = date('Y-m-d');
    }

    $stats = $returnModel->getDamageStatistics($filters);

    // Format output
    echo "📊 STATISTIK KERUSAKAN\n";
    echo "Periode: " . $filters['start_date'] . " s/d " . $filters['end_date'] . "\n";
    echo str_repeat("=", 50) . "\n";

    $total = 0;
    foreach ($stats as $condition => $count) {
        echo sprintf("%-20s: %d\n", ucfirst(str_replace('_', ' ', $condition)), $count);
        $total += $count;
    }

    echo str_repeat("=", 50) . "\n";
    echo sprintf("%-20s: %d\n", "TOTAL", $total);

    // Calculate damage rate
    $damageCount = ($stats['rusak_ringan'] ?? 0) +
        ($stats['rusak_berat'] ?? 0) +
        ($stats['hilang'] ?? 0);
    $damageRate = $total > 0 ? round(($damageCount / $total) * 100, 2) : 0;

    echo sprintf("%-20s: %s%%\n", "Damage Rate", $damageRate);

    return [
        'stats' => $stats,
        'total' => $total,
        'damage_rate' => $damageRate
    ];
}

// ============================================
// EXAMPLE 8: Get Equipment Damage History
// ============================================

function example_get_equipment_damage_history($equipmentId)
{
    $db = getDB();

    $sql = "SELECT 
                ch.id,
                ch.previous_condition,
                ch.new_condition,
                ch.description,
                ch.photo,
                ch.recorded_at,
                u.full_name as recorded_by_name,
                r.return_date,
                r.damage_category
            FROM condition_history ch
            LEFT JOIN returns r ON ch.return_id = r.id
            LEFT JOIN users u ON ch.recorded_by = u.id
            WHERE ch.equipment_id = ?
            ORDER BY ch.recorded_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute([$equipmentId]);
    $history = $stmt->fetchAll();

    // Display
    echo "📋 RIWAYAT KERUSAKAN EQUIPMENT\n";
    echo str_repeat("=", 80) . "\n";

    foreach ($history as $record) {
        echo sprintf(
            "[%s] %s → %s\n",
            $record['recorded_at'],
            strtoupper($record['previous_condition']),
            strtoupper($record['new_condition'])
        );

        if ($record['description']) {
            echo "  📝 " . $record['description'] . "\n";
        }

        if ($record['damage_category']) {
            echo "  🏷️ Kategori: " . $record['damage_category'] . "\n";
        }

        echo "  👤 Dicatat oleh: " . $record['recorded_by_name'] . "\n";

        if ($record['photo']) {
            echo "  📸 Foto: " . $record['photo'] . "\n";
        }

        echo str_repeat("-", 80) . "\n";
    }

    return $history;
}

// ============================================
// EXAMPLE 9: Damage Trend Analysis
// ============================================

function example_damage_trend_analysis($months = 12)
{
    $db = getDB();

    $sql = "SELECT * FROM v_damage_trend_monthly 
            ORDER BY month DESC 
            LIMIT ?";

    $stmt = $db->prepare($sql);
    $stmt->execute([$months]);
    $trends = $stmt->fetchAll();

    // Display
    echo "📈 TREN KERUSAKAN (" . $months . " Bulan Terakhir)\n";
    echo str_repeat("=", 80) . "\n";
    echo sprintf(
        "%-10s | %12s | %12s | %12s | %12s\n",
        "Bulan",
        "Rusak Ringan",
        "Rusak Berat",
        "Hilang",
        "Total"
    );
    echo str_repeat("=", 80) . "\n";

    foreach ($trends as $trend) {
        $total = $trend['rusak_ringan'] + $trend['rusak_berat'] + $trend['hilang'];

        echo sprintf(
            "%-10s | %12d | %12d | %12d | %12d\n",
            $trend['month'],
            $trend['rusak_ringan'],
            $trend['rusak_berat'],
            $trend['hilang'],
            $total
        );
    }

    echo str_repeat("=", 80) . "\n";

    return $trends;
}

// ============================================
// EXAMPLE 10: Most Damaged Equipment (Top 10)
// ============================================

function example_most_damaged_equipment($limit = 10)
{
    $db = getDB();

    $sql = "SELECT * FROM v_equipment_damage_stats 
            WHERE damage_count > 0
            ORDER BY damage_count DESC
            LIMIT ?";

    $stmt = $db->prepare($sql);
    $stmt->execute([$limit]);
    $results = $stmt->fetchAll();

    echo "🔴 TOP " . $limit . " EQUIPMENT PALING SERING RUSAK\n";
    echo str_repeat("=", 100) . "\n";
    echo sprintf(
        "%-15s | %-30s | %8s | %8s | %8s | %8s\n",
        "Kode",
        "Nama",
        "Total",
        "Ringan",
        "Berat",
        "Hilang"
    );
    echo str_repeat("=", 100) . "\n";

    foreach ($results as $row) {
        echo sprintf(
            "%-15s | %-30s | %8d | %8d | %8d | %8d\n",
            $row['code'],
            substr($row['name'], 0, 30),
            $row['damage_count'],
            $row['minor_damage_count'],
            $row['major_damage_count'],
            $row['lost_count']
        );

        // Warning untuk equipment dengan damage count tinggi
        if ($row['damage_count'] > 5) {
            echo "  ⚠️ WARNING: Consider replacement or investigation\n";
        }
    }

    echo str_repeat("=", 100) . "\n";

    return $results;
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function createMaintenanceJob($borrowingId, $description, $priority = 'medium')
{
    // TODO: Implement maintenance job creation
    echo "🔧 Maintenance job created with priority: " . $priority . "\n";
    return true;
}

function sendCriticalDamageNotification($data)
{
    // TODO: Send email/telegram notification
    echo "📧 Critical damage notification sent to admin\n";
    return true;
}

function createUserPenalty($borrowingId, $type, $amount)
{
    // TODO: Implement penalty system
    echo "💰 User penalty created: Rp " . number_format($amount, 0, ',', '.') . "\n";
    return true;
}

function sendLostItemNotification($data)
{
    // TODO: Send notification to user
    echo "📧 Lost item notification sent to user\n";
    return true;
}

function suggestProcurement($data)
{
    // TODO: Create procurement suggestion
    echo "📦 Procurement suggestion created\n";
    return true;
}

function logInsuranceClaim($data)
{
    // TODO: Log untuk insurance claim
    echo "📋 Insurance claim logged\n";
    return true;
}

function uploadToCloudinary($filePath)
{
    // TODO: Implement Cloudinary upload
    return 'https://cloudinary.com/sample/' . basename($filePath);
}

// ============================================
// RUNNING EXAMPLES
// ============================================

if (php_sapi_name() === 'cli') {
    echo "\n";
    echo "==============================================\n";
    echo "  DAMAGE MANAGEMENT - USAGE EXAMPLES\n";
    echo "==============================================\n\n";

    // Example 1: Damage Statistics
    echo "[EXAMPLE 7] Damage Statistics (Last 30 Days)\n";
    example_get_damage_statistics();

    echo "\n\n";

    // Example 2: Most Damaged Equipment
    echo "[EXAMPLE 10] Most Damaged Equipment\n";
    example_most_damaged_equipment(5);

    echo "\n\n";

    // Example 3: Damage Trend
    echo "[EXAMPLE 9] Damage Trend Analysis\n";
    example_damage_trend_analysis(6);

    echo "\n\n";
}
