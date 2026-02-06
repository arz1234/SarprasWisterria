<?php
/**
 * Export Reports to CSV
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireAdmin();

$reportModel = new Report();
$type = $_GET['type'] ?? 'asset_health';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$filename = "report_{$type}_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// BOM for Excel handling
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

if ($type === 'borrowing') {
    $data = $reportModel->getBorrowingReport($startDate, $endDate);

    // Header
    fputcsv($output, ['Tanggal Pinjam', 'Peminjam', 'Equipment', 'Kode Equipment', 'Kategori', 'Qty', 'Status', 'Tujuan', 'Tgl Kembali (Est)', 'Disetujui Oleh']);

    // Data
    foreach ($data['data'] as $row) {
        fputcsv($output, [
            $row['borrow_date'],
            $row['borrower_name'],
            $row['equipment_name'],
            $row['equipment_code'],
            $row['category_name'],
            $row['quantity'],
            $row['status'],
            $row['purpose'],
            $row['estimated_return_date'],
            $row['approver_name'] ?? '-'
        ]);
    }

} elseif ($type === 'complaint') {
    $data = $reportModel->getComplaintReport(null, $startDate, $endDate);

    // Header
    fputcsv($output, ['Tanggal Lapor', 'Judul', 'Pelapor', 'Lokasi', 'Kategori', 'Status', 'Prioritas', 'Deskripsi']);

    // Data
    foreach ($data['data'] as $row) {
        fputcsv($output, [
            $row['created_at'],
            $row['title'],
            $row['reporter_name'],
            $row['location'],
            $row['category_name'] ?? '-',
            $row['status'],
            $row['priority'],
            $row['description']
        ]);
    }

} elseif ($type === 'asset_health') {
    $data = $reportModel->getAssetHealthReport();

    // For Asset Health, we export the "Maintenance Needed" or "Damaged Equipment"
    // Let's export "Maintenance Needed" as it is the most critical list

    fputcsv($output, ['PRIORITAS MAINTENANCE LIST']);
    fputcsv($output, ['Kode', 'Nama Equipment', 'Kategori', 'Kondisi Saat Ini', 'Riwayat Kerusakan (Kali)', 'Lokasi', 'Tahun Pengadaan']);

    if (!empty($data['maintenance_needed'])) {
        foreach ($data['maintenance_needed'] as $row) {
            fputcsv($output, [
                $row['code'],
                $row['name'],
                $row['category_name'],
                $row['current_condition'],
                $row['damage_history_count'],
                $row['location'] ?? '-',
                $row['procurement_year'] ?? '-'
            ]);
        }
    } else {
        fputcsv($output, ['Tidak ada equipment yang memerlukan maintenance mendesak saat ini.']);
    }

    // Add Summary at the bottom
    fputcsv($output, []);
    fputcsv($output, []);
    fputcsv($output, ['SUMMARY STATISTIK']);
    fputcsv($output, ['Kondisi', 'Jumlah']);
    fputcsv($output, ['Baik', $data['summary']['good_condition']]);
    fputcsv($output, ['Rusak Ringan', $data['summary']['minor_damage']]);
    fputcsv($output, ['Rusak Berat', $data['summary']['major_damage']]);
    fputcsv($output, ['Maintenance', $data['summary']['maintenance']]);
    fputcsv($output, ['Hilang', $data['summary']['lost']]);
    fputcsv($output, ['Total Aset', $data['summary']['total_equipment']]);
    fputcsv($output, ['Health Score', $data['summary']['health_percentage'] . '%']);
}

fclose($output);
exit;
