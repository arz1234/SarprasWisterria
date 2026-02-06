<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Scanner - SarprasONE</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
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

        #reader {
            border: 3px solid #667eea;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .result {
            display: none;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #28a745;
            margin-top: 20px;
        }

        .result.error {
            border-left-color: #dc3545;
            background: #fff5f5;
        }

        .result.show {
            display: block;
        }

        .equipment-info {
            margin-top: 15px;
        }

        .info-item {
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-item label {
            font-weight: 600;
            color: #555;
            display: inline-block;
            min-width: 120px;
        }

        .info-item span {
            color: #333;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            margin: 5px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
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
            border-radius: 8px;
            margin-bottom: 20px;
            color: #1976d2;
            font-weight: 500;
        }

        .mode-switch {
            text-align: center;
            margin-bottom: 20px;
        }

        .mode-btn {
            padding: 10px 20px;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            border-radius: 25px;
            margin: 0 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .mode-btn.active {
            background: #667eea;
            color: white;
        }

        .mode-btn:hover {
            transform: translateY(-2px);
        }

        #manualInput {
            display: none;
        }

        #manualInput.active {
            display: block;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 15px;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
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
    </style>
    <!-- Html5-QRCode Library -->
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>

<body>
    <div class="container">
        <div class="card">
            <h1>📱 QR Code Scanner</h1>
            <p class="subtitle">Scan QR code untuk info alat</p>

            <div class="mode-switch">
                <button class="mode-btn active" onclick="switchMode('camera')">📷 Scan Camera</button>
                <button class="mode-btn" onclick="switchMode('manual')">⌨️ Input Manual</button>
            </div>

            <div class="scanner-status" id="scannerStatus">
                Klik "Start Scanner" untuk memulai
            </div>

            <!-- Camera Scanner -->
            <div id="cameraScanner">
                <div id="reader"></div>
                <div class="actions">
                    <button class="btn btn-primary" onclick="startScanner()" id="startBtn">Start Scanner</button>
                    <button class="btn btn-secondary" onclick="stopScanner()" id="stopBtn" style="display:none;">Stop
                        Scanner</button>
                </div>
            </div>

            <!-- Manual Input -->
            <div id="manualInput">
                <input type="text" id="manualQRData" placeholder="Paste QR data atau kode alat...">
                <button class="btn btn-primary" onclick="processManualInput()">🔍 Cari Alat</button>
            </div>

            <!-- Result -->
            <div class="result" id="result">
                <h3 id="resultTitle">Hasil Scan</h3>
                <div class="equipment-info" id="equipmentInfo"></div>
                <div class="actions">
                    <button class="btn btn-success" onclick="useForBorrowing()" id="borrowBtn">📝 Gunakan untuk
                        Peminjaman</button>
                    <button class="btn btn-success" onclick="useForReturn()" id="returnBtn">↩️ Gunakan untuk
                        Pengembalian</button>
                </div>
            </div>
        </div>

        <div class="card" style="text-align: center;">
            <a href="../admin/qrcode_manager.php" class="btn btn-secondary">⚙️ Manage QR Codes</a>
            <a href="../admin/dashboard.php" class="btn btn-secondary">🏠 Kembali ke Dashboard</a>
        </div>
    </div>

    <script>
        let html5QrCode;
        let scannedData = null;

        function switchMode(mode) {
            const cameraSca = document.getElementById('cameraScanner');
            const manualInput = document.getElementById('manualInput');
            const modeBtns = document.querySelectorAll('.mode-btn');

            modeBtns.forEach(btn => btn.classList.remove('active'));

            if (mode === 'camera') {
                cameraScanner.style.display = 'block';
                manualInput.classList.remove('active');
                modeBtns[0].classList.add('active');
            } else {
                stopScanner();
                cameraScanner.style.display = 'none';
                manualInput.classList.add('active');
                modeBtns[1].classList.add('active');
            }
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
                document.getElementById('stopBtn').style.display = 'inline-block';
                updateStatus('Scanner aktif - arahkan ke QR code', 'success');
            }).catch(err => {
                console.error('Scanner error:', err);
                updateStatus('Gagal memulai scanner: ' + err, 'error');
            });
        }

        function stopScanner() {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    document.getElementById('startBtn').style.display = 'inline-block';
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
            // Ignore scan errors (normal when no QR in view)
        }

        function processManualInput() {
            const manualData = document.getElementById('manualQRData').value.trim();
            if (!manualData) {
                alert('Masukkan QR data atau kode alat!');
                return;
            }
            processQRData(manualData);
        }

        function processQRData(qrData) {
            updateStatus('Memproses QR code...', 'info');

            fetch('../api/qrcode.php?action=scan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'qr_data=' + encodeURIComponent(qrData) + '&scan_type=check'
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showResult(data.equipment);
                        scannedData = data.equipment;
                        updateStatus('QR code berhasil di-scan!', 'success');
                    } else {
                        showError(data.message);
                        updateStatus(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Gagal memproses QR code');
                    updateStatus('Error: ' + error, 'error');
                });
        }

        function showResult(equipment) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');

            resultDiv.classList.remove('error');
            resultDiv.classList.add('show');

            const conditionBadge = getConditionBadge(equipment.kondisi);
            const stockBadge = equipment.stock > 0 ?
                `<span class="badge badge-success">Tersedia: ${equipment.stock}</span>` :
                `<span class="badge badge-danger">Stok Habis</span>`;

            infoDiv.innerHTML = `
                <div class="info-item">
                    <label>Nama Alat:</label>
                    <span><strong>${equipment.name}</strong></span>
                </div>
                <div class="info-item">
                    <label>Kode:</label>
                    <span>${equipment.code}</span>
                </div>
                <div class="info-item">
                    <label>Kategori:</label>
                    <span>${equipment.category_name || '-'}</span>
                </div>
                <div class="info-item">
                    <label>Kondisi:</label>
                    <span>${conditionBadge}</span>
                </div>
                <div class="info-item">
                    <label>Stok:</label>
                    <span>${stockBadge}</span>
                </div>
                <div class="info-item">
                    <label>Lokasi:</label>
                    <span>${equipment.location || '-'}</span>
                </div>
                <div class="info-item">
                    <label>Brand:</label>
                    <span>${equipment.brand || '-'}</span>
                </div>
            `;
        }

        function showError(message) {
            const resultDiv = document.getElementById('result');
            const infoDiv = document.getElementById('equipmentInfo');

            resultDiv.classList.add('error');
            resultDiv.classList.add('show');

            infoDiv.innerHTML = `<p style="color: #dc3545; font-weight: 600;">❌ ${message}</p>`;
        }

        function getConditionBadge(kondisi) {
            const badges = {
                'Baik': '<span class="badge badge-success">Baik</span>',
                'Rusak Ringan': '<span class="badge badge-warning">Rusak Ringan</span>',
                'Rusak Berat': '<span class="badge badge-danger">Rusak Berat</span>',
                'Hilang': '<span class="badge badge-danger">Hilang</span>',
                'Maintenance': '<span class="badge badge-warning">Maintenance</span>'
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

        function useForBorrowing() {
            if (!scannedData) return;

            // Redirect to borrowing page with equipment data
            const params = new URLSearchParams({
                equipment_id: scannedData.id,
                from_qr: 'true'
            });

            window.location.href = '../user/browse.php?' + params.toString();
        }

        function useForReturn() {
            if (!scannedData) return;

            // Redirect to return page with equipment data
            const params = new URLSearchParams({
                equipment_id: scannedData.id,
                from_qr: 'true'
            });

            window.location.href = '../admin/returns.php?' + params.toString();
        }

        // Auto-focus manual input when in manual mode
        document.getElementById('manualQRData').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                processManualInput();
            }
        });
    </script>
</body>

</html>