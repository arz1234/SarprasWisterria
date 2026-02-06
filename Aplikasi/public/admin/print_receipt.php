<?php
/**
 * Print Borrowing Receipt with QR Code
 * Auto-generated setelah approval
 */

require_once '../../src/config/database.php';
require_once '../../src/config/auth.php';
require_once '../../src/models/Borrowing.php';
require_once '../../src/models/Equipment.php';
require_once '../../src/models/User.php';
require_once '../../src/helpers/QRCodeGenerator.php';

requireLogin();

$borrowingId = $_GET['id'] ?? null;

if (!$borrowingId) {
    die('Borrowing ID is required');
}

$borrowingModel = new Borrowing();
$equipmentModel = new Equipment();
$userModel = new User();
$qrGenerator = new QRCodeGenerator();

$borrowing = $borrowingModel->findById($borrowingId);

if (!$borrowing) {
    die('Borrowing not found');
}

$equipment = $equipmentModel->findById($borrowing['equipment_id']);
$borrower = $userModel->findById($borrowing['user_id']);
$approver = $borrowing['approved_by'] ? $userModel->findById($borrowing['approved_by']) : null;

// Generate QR Code
$qrData = json_encode([
    'type' => 'borrowing',
    'borrowing_id' => $borrowing['id'],
    'equipment_id' => $equipment['id'],
    'equipment_code' => $equipment['code'],
    'user_id' => $borrower['id'],
    'generated_at' => date('Y-m-d H:i:s')
]);

$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
    'cht' => 'qr',
    'chs' => '200x200',
    'chl' => $qrData,
    'choe' => 'UTF-8'
]);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Peminjaman #<?= $borrowing['id'] ?></title>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            @page {
                margin: 1cm;
            }
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: #f3f4f6;
            padding: 20px;
        }
        
        .receipt {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border: 2px solid #333;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .header {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-bottom: 4px solid #ea580c;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .receipt-id {
            background: #1f2937;
            color: white;
            padding: 15px 30px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
        }
        
        .content {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px dashed #d1d5db;
        }
        
        .section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #f97316;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 12px;
        }
        
        .info-label {
            font-weight: 600;
            color: #4b5563;
        }
        
        .info-value {
            color: #1f2937;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-approved {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #10b981;
        }
        
        .qr-section {
            text-align: center;
            padding: 30px;
            background: #f9fafb;
            border-radius: 12px;
            margin-top: 20px;
        }
        
        .qr-section img {
            border: 4px solid #f97316;
            padding: 10px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .qr-instruction {
            margin-top: 15px;
            padding: 15px;
            background: #fef3c7;
            border: 2px solid #f59e0b;
            border-radius: 8px;
            color: #92400e;
            font-size: 13px;
            font-weight: 600;
        }
        
        .footer {
            padding: 30px;
            background: #f9fafb;
            border-top: 2px solid #e5e7eb;
        }
        
        .signatures {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
            margin-top: 20px;
        }
        
        .signature-box {
            text-align: center;
        }
        
        .signature-line {
            margin-top: 80px;
            padding-top: 10px;
            border-top: 2px solid #000;
            font-weight: 600;
        }
        
        .footer-note {
            margin-top: 30px;
            padding: 15px;
            background: white;
            border: 2px dashed #f97316;
            border-radius: 8px;
            text-align: center;
            font-size: 12px;
            color: #6b7280;
        }
        
        .print-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            padding: 15px 30px;
            background: #f97316;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.4);
            transition: all 0.3s;
        }
        
        .print-button:hover {
            background: #ea580c;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(249, 115, 22, 0.5);
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Header -->
        <div class="header">
            <h1>🏫 SARPRAS ONE</h1>
            <p>School Infrastructure Management System</p>
            <p style="margin-top: 10px; font-size: 12px;">📍 [Nama Sekolah] - [Alamat Sekolah]</p>
        </div>
        
        <!-- Receipt ID -->
        <div class="receipt-id">
            BUKTI PEMINJAMAN #<?= str_pad($borrowing['id'], 6, '0', STR_PAD_LEFT) ?>
        </div>
        
        <!-- Content -->
        <div class="content">
            
            <!-- Status Section -->
            <div class="section">
                <div class="section-title">Status Peminjaman</div>
                <div style="text-align: center;">
                    <span class="status-badge status-approved">
                        ✓ APPROVED
                    </span>
                    <p style="margin-top: 10px; color: #6b7280; font-size: 14px;">
                        Disetujui pada: <?= date('d F Y H:i', strtotime($borrowing['approved_at'])) ?>
                    </p>
                </div>
            </div>

            <!-- Borrower Information -->
            <div class="section">
                <div class="section-title">👤 Informasi Peminjam</div>
                <div class="info-grid">
                    <div class="info-label">Nama:</div>
                    <div class="info-value"><strong><?= htmlspecialchars($borrower['full_name']) ?></strong></div>
                    
                    <div class="info-label">Username:</div>
                    <div class="info-value"><?= htmlspecialchars($borrower['username']) ?></div>
                    
                    <div class="info-label">Email:</div>
                    <div class="info-value"><?= htmlspecialchars($borrower['email'] ?? '-') ?></div>
                    
                    <div class="info-label">Role:</div>
                    <div class="info-value"><?= ucfirst($borrower['role']) ?></div>
                </div>
            </div>

            <!-- Equipment Information -->
            <div class="section">
                <div class="section-title">📦 Informasi Barang</div>
                <div class="info-grid">
                    <div class="info-label">Kode Equipment:</div>
                    <div class="info-value"><strong style="font-size: 18px;"><?= htmlspecialchars($equipment['code']) ?></strong></div>
                    
                    <div class="info-label">Nama Equipment:</div>
                    <div class="info-value"><strong><?= htmlspecialchars($equipment['name']) ?></strong></div>
                    
                    <div class="info-label">Kategori:</div>
                    <div class="info-value"><?= htmlspecialchars($equipment['category_name'] ?? '-') ?></div>
                    
                    <div class="info-label">Lokasi:</div>
                    <div class="info-value"><?= htmlspecialchars($equipment['location']) ?></div>
                    
                    <div class="info-label">Kondisi Awal:</div>
                    <div class="info-value"><?= ucfirst(str_replace('_', ' ', $equipment['current_condition'])) ?></div>
                    
                    <div class="info-label">Jumlah Dipinjam:</div>
                    <div class="info-value"><strong style="font-size: 18px; color: #f97316;"><?= $borrowing['quantity'] ?> Unit</strong></div>
                </div>
            </div>

            <!-- Borrowing Details -->
            <div class="section">
                <div class="section-title">📅 Detail Peminjaman</div>
                <div class="info-grid">
                    <div class="info-label">Tanggal Pinjam:</div>
                    <div class="info-value"><?= date('d F Y', strtotime($borrowing['borrow_date'])) ?></div>
                    
                    <div class="info-label">Estimasi Kembali:</div>
                    <div class="info-value"><strong style="color: #dc2626;"><?= date('d F Y', strtotime($borrowing['estimated_return_date'])) ?></strong></div>
                    
                    <div class="info-label">Tujuan Peminjaman:</div>
                    <div class="info-value"><?= nl2br(htmlspecialchars($borrowing['purpose'])) ?></div>
                    
                    <?php if ($approver): ?>
                    <div class="info-label">Disetujui Oleh:</div>
                    <div class="info-value"><?= htmlspecialchars($approver['full_name']) ?> (<?= ucfirst($approver['role']) ?>)</div>
                    <?php endif; ?>
                    
                    <?php if ($borrowing['notes']): ?>
                    <div class="info-label">Catatan:</div>
                    <div class="info-value"><?= nl2br(htmlspecialchars($borrowing['notes'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- QR Code Section -->
            <div class="qr-section">
                <div class="section-title" style="margin-bottom: 20px;">📱 QR CODE PEMINJAMAN</div>
                <img src="<?= $qrUrl ?>" alt="QR Code" width="200" height="200">
                <div class="qr-instruction">
                    ⚠️ <strong>PENTING:</strong> Scan QR Code ini saat pengembalian untuk proses yang lebih cepat!
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="signatures">
                <div class="signature-box">
                    <p style="font-weight: 600; color: #4b5563;">Peminjam</p>
                    <div class="signature-line">
                        <?= htmlspecialchars($borrower['full_name']) ?>
                    </div>
                </div>
                <div class="signature-box">
                    <p style="font-weight: 600; color: #4b5563;">Petugas Sarpras</p>
                    <div class="signature-line">
                        <?= $approver ? htmlspecialchars($approver['full_name']) : '________________' ?>
                    </div>
                </div>
            </div>
            
            <div class="footer-note">
                <strong>Syarat & Ketentuan:</strong><br>
                1. Peminjam bertanggung jawab penuh atas kondisi barang yang dipinjam<br>
                2. Harap mengembalikan barang sesuai tanggal yang telah ditentukan<br>
                3. Barang yang rusak atau hilang akan dikenakan sanksi sesuai ketentuan yang berlaku<br>
                4. Simpan bukti peminjaman ini sampai barang dikembalikan
            </div>
            
            <div style="margin-top: 20px; text-align: center; font-size: 11px; color: #9ca3af;">
                Dicetak pada: <?= date('d F Y H:i:s') ?> | Generated by SarprasONE v2.0
            </div>
        </div>
    </div>

    <!-- Print Button -->
    <button class="print-button no-print" onclick="window.print()">
        🖨️ Print Receipt
    </button>

    <script>
        // Auto print on load (optional)
        // window.onload = () => window.print();
    </script>
</body>
</html>
