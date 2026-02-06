<?php
/**
 * Admin/Operator QR Scanner - For verification and returns
 * SarprasONE - School Infrastructure Management System
 */

session_start();
require_once __DIR__ . '/../../src/config/auth.php';

// Only admin and operator can access
if (!in_array(getCurrentUserRole(), ['admin', 'operator'])) {
    header('Location: ../user/qr_scanner.php');
    exit;
}

$pageTitle = 'QR Scanner - Verifikasi & Pengembalian';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo $pageTitle; ?> - SarprasONE
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            margin-bottom: 20px;
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }

        .mode-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .mode-btn {
            padding: 15px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            font-weight: 600;
        }

        .mode-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }

        .mode-btn.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: #667eea;
        }

        .mode-btn .material-symbols-outlined {
            font-size: 32px;
            display: block;
            margin-bottom: 8px;
        }

        #reader {
            border: 3px solid #667eea;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .result {
            display: none;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 15px;
            margin-top: 20px;
        }

        .result.show {
            display: block;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .info-item {
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-item .material-symbols-outlined {
            margin-right: 10px;
            color: #667eea;
        }

        .info-item label {
            font-weight: 600;
            color: #555;
            min-width: 120px;
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin: 5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .actions {
            text-align: center;
            margin-top: 20px;
        }

        .scanner-status {
            text-align: center;
            padding: 15px;
            background: #e3f2fd;
            border-radius: 12px;
            margin-bottom: 20px;
            color: #1976d2;
            font-weight: 500;
        }

        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 15px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }
    </style>
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>

<body>
    <div class="container">
        <a href="dashboard.php" class="back-link">
            <span class="material-symbols-outlined">arrow_back</span>
            Kembali ke Dashboard
        </a>

        <div class="card">
            <h1>🔍 QR Scanner - Verifikasi</h1>
            <p class="subtitle">Scan QR code untuk verifikasi peminjaman, pengembalian, atau inventory check</p>

            <div class="mode-selector">
                <div class="mode-btn active" onclick="selectMode('check')" id="modeCheck">
                    <span class="material-symbols-outlined">search</span>
                    <div>Cek Info</div>
                </div>
                <div class="mode-btn" onclick="selectMode('borrow')" id="modeBorrow">
                    <span class="material-symbols-outlined">assignment</span>
                    <div>Peminjaman</div>
                </div>
                <div class="mode-btn" onclick="selectMode('return')" id="modeReturn">
                    <span class="material-symbols-outlined">assignment_return</span>
                    <div>Pengembalian</div>
                </div>
            </div>

            <div class="scanner-status" id="scannerStatus">
                Pilih mode dan klik "Mulai Scan"
            </div>

            <div id="reader"></div>

            <div class="actions">
                <button class="btn btn-primary" onclick="startScanner()" id="startBtn">
                    <span class="material-symbols-outlined">qr_code_scanner</span>
                    Mulai Scan
                </button>
                <button class="btn btn-danger" onclick="stopScanner()" id="stopBtn" style="display:none;">
                    <span class="material-symbols-outlined">stop</span>
                    Stop
                </button>
            </div>

            <div class="result" id="result">
                <h3 id="resultTitle" style="margin-bottom: 15px;">Detail Alat</h3>
                <div id="equipmentInfo"></div>
            </div>
        </div>
    </div>

    <script>
        let html5QrCode;
        let scannedData = null;
        let currentMode = 'check';

        function selectMode(mode) {
            currentMode = mode;

            // Update UI
            document.querySelectorAll('.mode-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById('mode' + mode.charAt(0).toUpperCase() + mode.slice(1)).classList.add('active');

            // Update status
            const modeText = {
                'check': 'Cek Info Alat',
                'borrow': 'Verifikasi Peminjaman',
                'return': 'Proses Pengembalian'
            };
            updateStatus(`Mode: ${modeText[mode]}`, 'info');
        }

        function startScanner() {
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 }
            };

            html5QrCode = new Html5Qrcode("reader");

            html5QrCode.start(
                { facingMode: "environment" },
                config,
                onScanSuccess,
                onScanError
            ).then(() => {
                document.getElementById('startBtn').style.display = 'none';
                document.getElementById('stopBtn').style.display = 'inline-flex';
                updateStatus('Scanner aktif - arahkan ke QR code', 'success');
            }).catch(err => {
                console.error('Scanner error:', err);
                updateStatus('Gagal memulai scanner: ' + err, 'error');
            });
        }

        function stopScanner() {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    document.getElementById('startBtn').style.display = 'inline-flex';
                    document.getElementById('stopBtn').style.display = 'none';
                    updateStatus('Scanner dihentikan', 'info');
                }).catch(err => {
                    console.error('Stop error:', err);
                });
            }
        }

        function onScanSuccess(decodedText, decodedResult) {
            stopScanner();
            processQRData(decodedText);
        }

        function onScanError(errorMessage) {
            // Ignore
        }

        function processQRData(qrData) {
            updateStatus('Memproses QR code...', 'info');

            fetch('../api/qrcode.php?action=scan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `qr_data=${encodeURIComponent(qrData)}&scan_type=${currentMode}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.type === 'borrowing') {
                            showBorrowingResult(data.borrowing);
                            scannedData = data.borrowing;
                        } else {
                            showResult(data.equipment);
                            scannedData = data.equipment;
                        }
                        updateStatus('QR code berhasil di-scan!', 'success');
                    } else {
                        showError(data.message);
                        updateStatus(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Gagal memproses QR code');
                });
        }

        function showBorrowingResult(borrowing) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');
            const titleDiv = document.getElementById('resultTitle');

            resultDiv.classList.add('show');
            titleDiv.textContent = '🚀 Fast Return Check';

            const statusBadge = borrowing.status === 'approved' ?
                '<span class="badge badge-success">Active</span>' :
                '<span class="badge badge-warning">' + borrowing.status + '</span>';

            // Tampilan Identitas Peminjam yang Jelas
            infoDiv.innerHTML = `
                <div style="text-align: center; margin-bottom: 20px;">
                    <div style="width: 80px; height: 80px; background: #e0e7ff; color: #4f46e5; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px;">
                        <span class="material-symbols-outlined" style="font-size: 40px;">person</span>
                    </div>
                    <h2 style="color: #333; margin-bottom: 5px;">${borrowing.user_name}</h2>
                    <p style="color: #666;">${borrowing.user_role || 'User'}</p>
                </div>

                <div style="background: #fff; border: 1px solid #eee; border-radius: 12px; padding: 15px; margin-bottom: 20px;">
                    <div class="info-item">
                        <span class="material-symbols-outlined">inventory_2</span>
                        <label>Barang:</label>
                        <span><strong>${borrowing.equipment_name}</strong></span>
                    </div>
                    <div class="info-item">
                        <span class="material-symbols-outlined">tag</span>
                        <label>Kode:</label>
                        <span>${borrowing.equipment_code}</span>
                    </div>
                    <div class="info-item">
                        <span class="material-symbols-outlined">shopping_cart</span>
                        <label>Jumlah:</label>
                        <span>${borrowing.quantity} Unit</span>
                    </div>
                    <div class="info-item">
                        <span class="material-symbols-outlined">calendar_today</span>
                        <label>Tgl Pinjam:</label>
                        <span>${borrowing.borrow_date}</span>
                    </div>
                </div>

                <div class="actions" style="display: flex; flex-direction: column; gap: 10px;">
                    <button class="btn btn-success" onclick="processFastReturn(${borrowing.id})" style="padding: 20px; font-size: 18px; justify-content: center;">
                        <span class="material-symbols-outlined" style="font-size: 24px;">check_circle</span>
                        KONFIRMASI PENGEMBALIAN
                    </button>
                    
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-warning" onclick="processReturnFromBorrowing()" style="flex: 1; justify-content: center;">
                            <span class="material-symbols-outlined">edit_note</span>
                            Man (Rusak/Hilang)
                        </button>
                        <button class="btn btn-primary" onclick="scanAgain()" style="flex: 1; justify-content: center;">
                            <span class="material-symbols-outlined">qr_code_scanner</span>
                            Scan Lagi
                        </button>
                    </div>
                </div>
            `;
        }

        function processFastReturn(borrowingId) {
            if (!confirm('Konfirmasi pengembalian barang ini (Kondisi Baik)?')) return;

            updateStatus('Memproses pengembalian...', 'info');

            fetch('../api/fast_return.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `borrowing_id=${borrowingId}&condition=baik`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Tampilkan sukses besar
                        const resultDiv = document.getElementById('result');
                        resultDiv.innerHTML = `
                        <div style="text-align: center; padding: 40px 20px;">
                            <div style="width: 100px; height: 100px; background: #dcfce7; color: #16a34a; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <span class="material-symbols-outlined" style="font-size: 60px;">check</span>
                            </div>
                            <h2 style="color: #16a34a; margin-bottom: 10px;">PENGEMBALIAN BERHASIL!</h2>
                            <p style="color: #666; margin-bottom: 30px;">Barang telah dikembalikan ke stok.</p>
                            
                            <button class="btn btn-primary" onclick="window.location.reload()">
                                <span class="material-symbols-outlined">qr_code_scanner</span>
                                Scan Berikutnya
                            </button>
                        </div>
                    `;
                        updateStatus('✅ Pengembalian berhasil dicatat!', 'success');
                    } else {
                        alert('Gagal: ' + data.message);
                        updateStatus('Gagal: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan koneksi');
                });
        }

        function showResult(equipment) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');

            resultDiv.classList.add('show');

            let conditionBadge = getConditionBadge(equipment.current_condition);
            let stockBadge = equipment.stock > 0 ?
                `<span class="badge badge-success">Tersedia: ${equipment.stock}</span>` :
                `<span class="badge badge-danger">Stok Habis</span>`;

            if (equipment.is_batch) {
                conditionBadge = '<span class="badge badge-info">' + equipment.batch_count + ' Items (Batch)</span>';
                stockBadge = '<span class="badge badge-success">Batch Scan</span>';
            }

            let actionsHtml = '';
            if (currentMode === 'borrow') {
                actionsHtml = `
                    <button class="btn btn-success" onclick="processBorrow()">
                        <span class="material-symbols-outlined">check_circle</span>
                        Proses Peminjaman
                    </button>
                `;
            } else if (currentMode === 'return') {
                actionsHtml = `
                    <button class="btn btn-warning" onclick="processReturn()">
                        <span class="material-symbols-outlined">assignment_return</span>
                        Proses Pengembalian
                    </button>
                `;
            }

            let detailsHtml = '';
            if (equipment.is_batch) {
                 detailsHtml = `
                    <div class="info-item" style="display:block;">
                        <div style="display:flex; align-items:center; margin-bottom:10px;">
                            <span class="material-symbols-outlined">list</span>
                            <label>Daftar Item Batch:</label>
                        </div>
                        ${equipment.batch_items_html}
                    </div>
                 `;
            } else {
                 detailsHtml = `
                    <div class="info-item">
                        <span class="material-symbols-outlined">health_and_safety</span>
                        <label>Kondisi:</label>
                        <span>${conditionBadge}</span>
                    </div>
                    <div class="info-item">
                        <span class="material-symbols-outlined">inventory</span>
                        <label>Stok:</label>
                        <span>${stockBadge}</span>
                    </div>
                    <div class="info-item">
                        <span class="material-symbols-outlined">location_on</span>
                        <label>Lokasi:</label>
                        <span>${equipment.location || '-'}</span>
                    </div>
                 `;
            }

            infoDiv.innerHTML = `
                <div class="info-item">
                    <span class="material-symbols-outlined">inventory_2</span>
                    <label>Nama:</label>
                    <span><strong>${equipment.name}</strong></span>
                </div>
                <div class="info-item">
                    <span class="material-symbols-outlined">tag</span>
                    <label>Kode:</label>
                    <span>${equipment.code}</span>
                </div>
                <div class="info-item">
                    <span class="material-symbols-outlined">category</span>
                    <label>Kategori:</label>
                    <span>${equipment.category_name || '-'}</span>
                </div>
                ${detailsHtml}
                <div class="actions">
                    ${!equipment.is_batch ? actionsHtml : '' /* Hide standard actions for batch for now, or implement batch borrow */}
                    <button class="btn btn-primary" onclick="scanAgain()">
                        <span class="material-symbols-outlined">qr_code_scanner</span>
                        Scan Lagi
                    </button>
                    ${!equipment.is_batch ? `
                    <button class="btn btn-warning" onclick="viewHistory()">
                        <span class="material-symbols-outlined">history</span>
                        Lihat Riwayat Scan
                    </button>` : ''}
                </div>
            `;
        }

        function showError(message) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');

            resultDiv.classList.add('show');

            infoDiv.innerHTML = `
                <p style="color: #dc3545; font-weight: 600; text-align: center; padding: 20px;">
                    ❌ ${message}
                </p>
                <div class="actions">
                    <button class="btn btn-primary" onclick="scanAgain()">Scan Lagi</button>
                </div>
            `;
        }

        function getConditionBadge(kondisi) {
            const badges = {
                'baik': '<span class="badge badge-success">Baik</span>',
                'rusak_ringan': '<span class="badge badge-warning">Rusak Ringan</span>',
                'rusak_berat': '<span class="badge badge-danger">Rusak Berat</span>',
                'hilang': '<span class="badge badge-danger">Hilang</span>',
                'maintenance': '<span class="badge badge-warning">Maintenance</span>'
            };
            return badges[kondisi] || kondisi;
        }

        function updateStatus(message, type) {
            const statusDiv = document.getElementById('scannerStatus');
            statusDiv.textContent = message;

            statusDiv.style.background = type === 'success' ? '#d4edda' :
                type === 'error' ? '#f8d7da' : '#e3f2fd';
            statusDiv.style.color = type === 'success' ? '#155724' :
                type === 'error' ? '#721c24' : '#1976d2';
        }

        function processBorrow() {
            if (!scannedData) return;
            window.location.href = `borrowings.php?equipment_id=${scannedData.id}&from_qr=admin`;
        }

        function processReturn() {
            if (!scannedData) return;
            window.location.href = `returns.php?equipment_id=${scannedData.id}&from_qr=admin`;
        }

        function viewHistory() {
            if (!scannedData) return;

            fetch(`../api/qrcode.php?action=scan_history&equipment_id=${scannedData.id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.history.length > 0) {
                        alert(`Riwayat Scan terakhir (${data.history.length}):\n\n` +
                            data.history.slice(0, 5).map(h =>
                                `- ${h.scan_type} oleh ${h.scanned_by_name || 'Unknown'} pada ${h.created_at}`
                            ).join('\n'));
                    } else {
                        alert('Belum ada riwayat scan untuk alat ini');
                    }
                });
        }

        function processReturnFromBorrowing() {
            if (!scannedData || !scannedData.id) return;
            window.location.href = `returns.php?borrowing_id=${scannedData.id}&from_qr=borrowing`;
        }

        function scanAgain() {
            document.getElementById('result').classList.remove('show');
            scannedData = null;
            startScanner();
        }
    </script>
</body>

</html>