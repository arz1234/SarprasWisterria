<?php
/**
 * User QR Scanner - For browsing and borrowing
 * SarprasONE - School Infrastructure Management System
 */

session_start();
require_once __DIR__ . '/../../src/config/auth.php';

requireLogin(); // Any logged-in user can access

$pageTitle = 'Scan QR Code';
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
            background: linear-gradient(135deg, #FF5A3C 0%, #FF8A00 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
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
            font-size: 28px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        #reader {
            border: 3px solid #FF5A3C;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .result {
            display: none;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 15px;
            border-left: 5px solid #28a745;
            margin-top: 20px;
        }

        .result.error {
            border-left-color: #dc3545;
            background: #fff5f5;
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

        .equipment-info {
            margin-top: 15px;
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
            color: #FF5A3C;
        }

        .info-item label {
            font-weight: 600;
            color: #555;
            min-width: 100px;
        }

        .info-item span {
            color: #333;
            flex: 1;
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s;
            margin: 5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #FF5A3C;
            color: white;
        }

        .btn-primary:hover {
            background: #e64a2e;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 90, 60, 0.3);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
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

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .equipment-image {
            width: 100%;
            max-height: 200px;
            object-fit: cover;
            border-radius: 12px;
            margin: 15px 0;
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
            backdrop-filter: blur(10px);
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
            <h1>📱 Scan QR Code Alat</h1>
            <p class="subtitle">Scan untuk melihat detail dan meminjam alat</p>

            <div class="scanner-status" id="scannerStatus">
                <span class="material-symbols-outlined">info</span>
                Klik "Mulai Scan" untuk memulai
            </div>

            <div id="reader"></div>

            <div class="actions">
                <button class="btn btn-primary" onclick="startScanner()" id="startBtn">
                    <span class="material-symbols-outlined">qr_code_scanner</span>
                    Mulai Scan
                </button>
                <button class="btn btn-secondary" onclick="stopScanner()" id="stopBtn" style="display:none;">
                    <span class="material-symbols-outlined">stop</span>
                    Stop
                </button>
            </div>

            <div class="result" id="result">
                <h3 id="resultTitle" style="margin-bottom: 15px;">📦 Detail Alat</h3>
                <div class="equipment-info" id="equipmentInfo"></div>
            </div>
        </div>
    </div>

    <script>
        let html5QrCode;
        let scannedData = null;

        function startScanner() {
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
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
                updateStatus('📷 Scanner aktif - arahkan ke QR code', 'success');
            }).catch(err => {
                console.error('Scanner error:', err);
                updateStatus('❌ Gagal memulai scanner: ' + err, 'error');
            });
        }

        function stopScanner() {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    document.getElementById('startBtn').style.display = 'inline-flex';
                    document.getElementById('stopBtn').style.display = 'none';
                    updateStatus('⏸️ Scanner dihentikan', 'info');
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
            // Ignore scan errors
        }

        function processQRData(qrData) {
            updateStatus('⏳ Memproses QR code...', 'info');

            fetch('../api/qrcode.php?action=scan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'qr_data=' + encodeURIComponent(qrData) + '&scan_type=browse'
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showResult(data.equipment);
                        scannedData = data.equipment;
                        updateStatus('✅ QR code berhasil di-scan!', 'success');
                    } else {
                        showError(data.message);
                        updateStatus('❌ ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Gagal memproses QR code');
                    updateStatus('❌ Error: ' + error, 'error');
                });
        }

        function showResult(equipment) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');

            resultDiv.classList.remove('error');
            resultDiv.classList.add('show');

            const conditionBadge = getConditionBadge(equipment.current_condition);
            const stockBadge = equipment.stock > 0 ?
                `<span class="badge badge-success">Tersedia: ${equipment.stock}</span>` :
                `<span class="badge badge-danger">Stok Habis</span>`;

            const imageHtml = equipment.image ?
                `<img src="/SarprasONE/Aplikasi/public/uploads/equipment/${equipment.image}" class="equipment-image" alt="${equipment.name}">` : '';

            infoDiv.innerHTML = `
                ${imageHtml}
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
                ${equipment.description ? `
                <div class="info-item">
                    <span class="material-symbols-outlined">description</span>
                    <label>Deskripsi:</label>
                    <span>${equipment.description}</span>
                </div>
                ` : ''}
                <div class="actions" style="margin-top: 20px;">
                    ${equipment.equipment_type === 'consumable' ?
                    `<button class="btn btn-primary" onclick="useForBorrowing('consumable')" style="background-color: #ff9800;">
                            <span class="material-symbols-outlined">inventory</span>
                            Ambil Barang Ini
                         </button>` :
                    `<button class="btn btn-success" onclick="useForBorrowing('asset')">
                            <span class="material-symbols-outlined">assignment</span>
                            Pinjam Alat Ini
                         </button>`
                }
                    <button class="btn btn-secondary" onclick="scanAgain()">
                        <span class="material-symbols-outlined">qr_code_scanner</span>
                        Scan Lagi
                    </button>
                </div>
            `;
        }

        function showError(message) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');

            resultDiv.classList.add('error');
            resultDiv.classList.add('show');

            infoDiv.innerHTML = `
                <p style="color: #dc3545; font-weight: 600; text-align: center; padding: 20px;">
                    <span class="material-symbols-outlined" style="font-size: 48px; display: block; margin-bottom: 10px;">error</span>
                    ${message}
                </p>
                <div class="actions">
                    <button class="btn btn-primary" onclick="scanAgain()">
                        <span class="material-symbols-outlined">qr_code_scanner</span>
                        Scan Lagi
                    </button>
                </div>
            `;
        }

        function getConditionBadge(kondisi) {
            const badges = {
                'baik': '<span class="badge badge-success">Baik</span>',
                'rusak_ringan': '<span class="badge badge-warning">Rusak Ringan</span>',
                'rusak_berat': '<span class="badge badge-danger">Rusak Berat</span>',
                'hilang': '<span class="badge badge-danger">Hilang</span>',
                'maintenance': '<span class="badge badge-info">Maintenance</span>'
            };
            return badges[kondisi] || kondisi;
        }

        function updateStatus(message, type) {
            const statusDiv = document.getElementById('scannerStatus');
            statusDiv.innerHTML = `<span class="material-symbols-outlined">info</span>${message}`;

            statusDiv.style.background = type === 'success' ? '#d4edda' :
                type === 'error' ? '#f8d7da' : '#e3f2fd';
            statusDiv.style.color = type === 'success' ? '#155724' :
                type === 'error' ? '#721c24' : '#1976d2';
        }

        function useForBorrowing(type) {
            if (!scannedData) return;

            const params = new URLSearchParams({
                equipment_id: scannedData.id,
                from_qr: 'true'
            });

            if (type === 'consumable') {
                params.append('action_hint', 'consume');
            }

            window.location.href = 'browse.php?' + params.toString();
        }

        function scanAgain() {
            document.getElementById('result').classList.remove('show');
            scannedData = null;
            startScanner();
        }
    </script>
</body>

</html>