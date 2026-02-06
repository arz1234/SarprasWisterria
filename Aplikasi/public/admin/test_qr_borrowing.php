<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Test - Borrowing</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }

        .test-box {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .qr-container {
            text-align: center;
            padding: 20px;
            background: #f9f9f9;
            border: 2px dashed #ddd;
            border-radius: 8px;
            margin: 20px 0;
        }

        .qr-container img {
            max-width: 300px;
            border: 3px solid #667eea;
            padding: 10px;
            background: white;
            border-radius: 8px;
        }

        pre {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-size: 12px;
        }

        .success {
            color: green;
            font-weight: bold;
        }

        .error {
            color: red;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h1>🔍 QR Code Generation Test</h1>

    <?php
    require_once __DIR__ . '/../../src/helpers/QRCodeGenerator.php';
    require_once __DIR__ . '/../../src/config/database.php';

    $qrGen = new QRCodeGenerator();

    // Test data - sample borrowing
    $testBorrowingData = [
        'type' => 'borrowing',
        'borrowing_id' => 1,
        'user_id' => 1,
        'user_name' => 'Test User',
        'equipment_id' => 1,
        'equipment_code' => 'TEST-001',
        'equipment_name' => 'Gitar Akustik Yamaha',
        'borrowed_at' => '2026-01-24',
        'return_date' => '2026-01-30'
    ];

    $jsonData = json_encode($testBorrowingData);
    $dataLength = strlen($jsonData);

    // Generate using different methods
    $googleUrl = 'https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl=' . urlencode($jsonData);
    $qrServerUrl = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
        'size' => '300x300',
        'data' => $jsonData,
        'format' => 'png'
    ]);
    ?>

    <div class="test-box">
        <h2>📊 Test Information</h2>
        <p><strong>JSON Data Length:</strong>
            <?php echo $dataLength; ?> characters
        </p>
        <p><strong>URL Encoded Length:</strong>
            <?php echo strlen(urlencode($jsonData)); ?> characters
        </p>

        <h3>Sample Data:</h3>
        <pre><?php echo htmlspecialchars($jsonData); ?></pre>
    </div>

    <div class="test-box">
        <h2>🔷 Method 1: Google Charts API</h2>
        <div class="qr-container">
            <img src="<?php echo $googleUrl; ?>" alt="Google Charts QR"
                onerror="this.parentElement.innerHTML='<p class=error>❌ Failed to load from Google Charts API</p>'">
        </div>
        <p><strong>URL:</strong></p>
        <pre><?php echo htmlspecialchars($googleUrl); ?></pre>
    </div>

    <div class="test-box">
        <h2>🔶 Method 2: QR Server API (Current)</h2>
        <div class="qr-container">
            <img src="<?php echo $qrServerUrl; ?>" alt="QR Server QR"
                onerror="this.parentElement.innerHTML='<p class=error>❌ Failed to load from QR Server API</p>'">
        </div>
        <p><strong>URL:</strong></p>
        <pre><?php echo htmlspecialchars($qrServerUrl); ?></pre>
    </div>

    <?php
    // Test with actual borrowing ID if provided
    if (isset($_GET['borrowing_id'])) {
        $borrowingId = (int) $_GET['borrowing_id'];
        $actualQrUrl = $qrGen->generateBorrowingQR($borrowingId);
        $actualQrData = $qrGen->generateBorrowingQRData($borrowingId);

        if ($actualQrUrl && $actualQrData) {
            ?>
            <div class="test-box">
                <h2>✅ Actual Borrowing QR (ID:
                    <?php echo $borrowingId; ?>)
                </h2>
                <div class="qr-container">
                    <img src="<?php echo $actualQrUrl; ?>" alt="Actual Borrowing QR"
                        onerror="this.parentElement.innerHTML='<p class=error>❌ Failed to generate actual QR</p>'">
                </div>
                <h3>QR Data:</h3>
                <pre><?php echo htmlspecialchars($actualQrData); ?></pre>
                <p><strong>QR URL:</strong></p>
                <pre><?php echo htmlspecialchars($actualQrUrl); ?></pre>
            </div>
            <?php
        } else {
            echo '<div class="test-box"><p class="error">❌ Failed to generate QR for borrowing ID: ' . $borrowingId . '</p></div>';
        }
    }
    ?>

    <div class="test-box">
        <h2>🧪 Test with Actual Borrowing</h2>
        <form method="GET">
            <label for="borrowing_id">Enter Borrowing ID:</label><br>
            <input type="number" name="borrowing_id" id="borrowing_id" value="1" min="1"
                style="padding: 8px; width: 200px; margin: 10px 0;">
            <button type="submit"
                style="padding: 8px 20px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer;">
                Generate QR
            </button>
        </form>
    </div>

    <div class="test-box" style="background: #e7f3ff; border-left: 4px solid #2196F3;">
        <p><strong>💡 Note:</strong> If QR codes are not showing, check:</p>
        <ul>
            <li>Internet connection (external APIs need internet)</li>
            <li>Firewall/proxy settings</li>
            <li>PHP allow_url_fopen setting</li>
            <li>Browser console for errors</li>
        </ul>
    </div>
</body>

</html>