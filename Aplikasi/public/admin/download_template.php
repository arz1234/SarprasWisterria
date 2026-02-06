<?php
/**
 * Download CSV Template
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';

requireAdmin();

$type = $_GET['type'] ?? 'student';

if ($type === 'student') {
    // Student template
    $filename = 'template_import_siswa_' . date('Y-m-d') . '.csv';

    $headers = ['nis', 'username', 'full_name', 'email', 'password', 'class', 'phone', 'address'];

    $exampleData = [
        ['1234567890', 'budi.santoso', 'Budi Santoso', 'budi@gmail.com', 'password123', 'XII RPL 1', '08123456789', 'Jl. Merdeka No. 123'],
        ['0987654321', 'siti.nurhaliza', 'Siti Nurhaliza', 'siti@gmail.com', 'siti2024', 'XII TKJ 2', '08234567890', 'Jl. Sudirman No. 456'],
        ['1122334455', 'ahmad.dahlan', 'Ahmad Dahlan', 'ahmad@gmail.com', '', 'XI MM 3', '08345678901', 'Jl. Gatot Subroto No. 789']
    ];

} else {
    die('Invalid template type');
}

// Set headers untuk download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Output stream
$output = fopen('php://output', 'w');

// Write UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Write headers
fputcsv($output, $headers);

// Write example data
foreach ($exampleData as $row) {
    fputcsv($output, $row);
}

fclose($output);
exit;
