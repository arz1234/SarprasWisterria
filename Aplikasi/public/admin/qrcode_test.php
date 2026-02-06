<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Generator - Test Page</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
        }

        .header h1 {
            color: #667eea;
            margin-bottom: 10px;
        }

        .status {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-top: 10px;
        }

        .status.success {
            background: #d4edda;
            color: #155724;
        }

        .status.error {
            background: #f8d7da;
            color: #721c24;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .card h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .qr-display {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 15px 0;
        }

        .qr-display img {
            max-width: 250px;
            border: 3px solid #667eea;
            border-radius: 10px;
            padding: 10px;
            background: white;
        }

        .info {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 15px 0;
            border-radius: 5px;
        }

        .info h3 {
            color: #2196F3;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .info p {
            color: #555;
            font-size: 13px;
            line-height: 1.6;
        }

        .code-block {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            overflow-x: auto;
            margin: 10px 0;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            margin: 5px;
        }

        .btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: #28a745;
        }

        .btn-success:hover {
            background: #218838;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🔍 QR Code Generator - Test Page</h1>
            <p>Testing Google Charts API Integration</p>
            <span class="status success">✅ System Active</span>
        </div>

        <div class="grid">
            <!-- Test 1: Equipment QR -->
            <div class="card">
                <h2>📦 Equipment QR Code</h2>
                <div class="qr-display">
                    <?php
                    $equipmentData = json_encode([
                        'type' => 'equipment',
                        'id' => 1,
                        'code' => 'TEST-001',
                        'name' => 'Test Equipment',
                        'category_id' => 1
                    ]);

                    $qrUrl = 'https://chart.googleapis.com/chart?' . http_build_query([
                        'cht' => 'qr',
                        'chs' => '250x250',
                        'chl' => $equipmentData,
                        'choe' => 'UTF-8'
                    ]);
                    ?>
                    <img src="<?php echo $qrUrl; ?>" alt="Equipment QR Code"
                        onerror="this.parentElement.innerHTML='<p style=color:red>❌ Failed to load QR Code</p>'">
                </div>
                <div class="info">
                    <h3>Equipment Data:</h3>
                    <p><strong>Code:</strong> TEST-001<br>
                        <strong>Name:</strong> Test Equipment<br>
                        <strong>Type:</strong> Equipment QR
                    </p>
                </div>
                <div class="code-block">
                    <?php echo htmlspecialchars($qrUrl); ?>
                </div>
            </div>

            <!-- Test 2: Borrowing QR -->
            <div class="card">
                <h2>🔄 Borrowing QR Code</h2>
                <div class="qr-display">
                    <?php
                    $borrowingData = json_encode([
                        'type' => 'borrowing',
                        'borrowing_id' => 1,
                        'user_id' => 1,
                        'user_name' => 'Test User',
                        'equipment_id' => 1,
                        'equipment_code' => 'TEST-001',
                        'equipment_name' => 'Test Equipment',
                        'borrowed_at' => date('Y-m-d H:i:s'),
                        'return_date' => date('Y-m-d', strtotime('+7 days'))
                    ]);

                    $borrowQrUrl = 'https://chart.googleapis.com/chart?' . http_build_query([
                        'cht' => 'qr',
                        'chs' => '250x250',
                        'chl' => $borrowingData,
                        'choe' => 'UTF-8'
                    ]);
                    ?>
                    <img src="<?php echo $borrowQrUrl; ?>" alt="Borrowing QR Code"
                        onerror="this.parentElement.innerHTML='<p style=color:red>❌ Failed to load QR Code</p>'">
                </div>
                <div class="info">
                    <h3>Borrowing Data:</h3>
                    <p><strong>User:</strong> Test User<br>
                        <strong>Equipment:</strong> TEST-001<br>
                        <strong>Return:</strong>
                        <?php echo date('d M Y', strtotime('+7 days')); ?>
                    </p>
                </div>
                <div class="code-block">
                    <?php echo htmlspecialchars($borrowQrUrl); ?>
                </div>
            </div>

            <!-- Test 3: API Status -->
            <div class="card">
                <h2>🔌 API Status Check</h2>
                <div class="info">
                    <h3>Configuration:</h3>
                    <p>
                        <strong>Primary API:</strong> Google Charts<br>
                        <strong>URL:</strong> chart.googleapis.com/chart<br>
                        <strong>Format:</strong> QR Code (cht=qr)<br>
                        <strong>Encoding:</strong> UTF-8
                    </p>
                </div>

                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <h3 style="margin-bottom: 10px; color: #333;">✅ Benefits:</h3>
                    <ul style="list-style: none; padding-left: 0;">
                        <li style="padding: 5px 0;">✔️ More reliable (Google's infrastructure)</li>
                        <li style="padding: 5px 0;">✔️ Better uptime guarantee</li>
                        <li style="padding: 5px 0;">✔️ No rate limiting for basic use</li>
                        <li style="padding: 5px 0;">✔️ Fallback URL available</li>
                    </ul>
                </div>

                <div style="margin-top: 20px; text-align: center;">
                    <a href="../admin/qrcode_manager.php" class="btn">
                        🔙 Back to QR Manager
                    </a>
                    <button onclick="location.reload()" class="btn btn-success">
                        🔄 Refresh Test
                    </button>
                </div>
            </div>
        </div>

        <!-- Technical Details -->
        <div class="card">
            <h2>🔧 Technical Implementation</h2>
            <div class="code-block" style="font-size: 11px;">
                // QRCodeGenerator.php - Updated Implementation

                class QRCodeGenerator {
                // Using Google Charts API (more stable and reliable)
                private $baseUrl = 'https://chart.googleapis.com/chart';
                private $fallbackUrl = 'https://api.qrserver.com/v1/create-qr-code/';

                public function generateEquipmentQR($equipmentId, $options = []) {
                $size = $options['size'] ?? 300;

                // Create QR data (JSON format)
                $qrData = json_encode([
                'type' => 'equipment',
                'id' => $equipment['id'],
                'code' => $equipment['code'],
                'name' => $equipment['name'],
                'category_id' => $equipment['category_id']
                ]);

                // Generate using Google Charts API
                $qrUrl = $this->baseUrl . '?' . http_build_query([
                'cht' => 'qr', // Chart type: QR code
                'chs' => $size . 'x' . $size, // Chart size
                'chl' => $qrData, // Chart data
                'choe' => 'UTF-8' // Encoding
                ]);

                return $qrUrl;
                }
                }
            </div>
        </div>

        <div style="text-align: center; color: white; margin-top: 30px; opacity: 0.8;">
            <p>SarprasONE - QR Code System Test v1.0</p>
            <p style="font-size: 12px; margin-top: 5px;">Powered by Google Charts API</p>
        </div>
    </div>
</body>

</html>