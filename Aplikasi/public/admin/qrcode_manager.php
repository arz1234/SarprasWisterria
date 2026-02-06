<?php
/**
 * QR Code Manager - Admin Page
 * SarprasONE - School Infrastructure Management System
 */

session_start();
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/helpers/QRCodeGenerator.php';

requireAdmin();

$qrGenerator = new QRCodeGenerator();
$db = getDB();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'generate_single':
            $equipmentId = $_POST['equipment_id'] ?? null;
            if ($equipmentId) {
                $qrGenerator->generateEquipmentQR($equipmentId);
                $message = 'QR code berhasil di-generate!';
                $messageType = 'success';
            }
            break;

        case 'generate_bulk':
            $stats = $qrGenerator->generateBulkQR();
            $message = "Bulk generate selesai! Generated: {$stats['generated']}, Failed: {$stats['failed']}";
            $messageType = 'success';
            break;

        case 'download':
            $equipmentId = $_POST['equipment_id'] ?? null;
            if ($equipmentId) {
                $filepath = $qrGenerator->downloadQRCode($equipmentId);
                if ($filepath) {
                    $message = 'QR code berhasil didownload!';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal download QR code';
                    $messageType = 'error';
                }
            }
            break;
    }
}

// Get equipment list with QR status
$stmt = $db->query("
    SELECT e.*, c.name as category_name,
           CASE WHEN e.has_qr_code = 1 THEN 'Generated' ELSE 'Not Generated' END as qr_status
    FROM equipment e
    LEFT JOIN categories c ON e.category_id = c.id
    ORDER BY e.name
");
$equipments = $stmt->fetchAll();

// Get statistics
$stmt = $db->query("
    SELECT 
        COUNT(*) as total_equipment,
        SUM(CASE WHEN has_qr_code = 1 THEN 1 ELSE 0 END) as with_qr,
        SUM(CASE WHEN has_qr_code = 0 OR has_qr_code IS NULL THEN 1 ELSE 0 END) as without_qr
    FROM equipment
");
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Manager - SarprasONE</title>
    <link rel="stylesheet" href="../css/admin-style.css">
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
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .stat-card p {
            font-size: 14px;
            opacity: 0.9;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .actions-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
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

        .btn-success:hover {
            background: #218838;
        }

        .btn-warning {
            background: #ffc107;
            color: #333;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        thead {
            background: #f8f9fa;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            font-weight: 600;
            color: #555;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .badge {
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

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .qr-preview {
            width: 100px;
            height: 100px;
            cursor: pointer;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
        }

        .qr-preview:hover {
            transform: scale(1.1);
            transition: transform 0.3s;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 500px;
            text-align: center;
        }

        .modal-content img {
            max-width: 100%;
            margin: 20px 0;
        }

        .search-box {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            width: 300px;
            font-size: 14px;
        }

        .search-box:focus {
            outline: none;
            border-color: #667eea;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>📱 QR Code Manager</h1>
            <p>Generate dan kelola QR code untuk inventory management</p>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>
                        <?php echo $stats['total_equipment']; ?>
                    </h3>
                    <p>Total Alat</p>
                </div>
                <div class="stat-card">
                    <h3>
                        <?php echo $stats['with_qr']; ?>
                    </h3>
                    <p>Dengan QR Code</p>
                </div>
                <div class="stat-card">
                    <h3>
                        <?php echo $stats['without_qr']; ?>
                    </h3>
                    <p>Tanpa QR Code</p>
                </div>
                <div class="stat-card">
                    <h3>
                        <?php echo $stats['total_equipment'] > 0 ? round(($stats['with_qr'] / $stats['total_equipment']) * 100) : 0; ?>%
                    </h3>
                    <p>Coverage</p>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="actions-bar">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="generate_bulk">
                    <button type="submit" class="btn btn-primary"
                        onclick="return confirm('Generate QR code untuk semua alat?')">
                        🔄 Generate Semua QR Code
                    </button>
                </form>
                <a href="../scanner/qr_scanner.php" class="btn btn-success">📷 Scanner QR Code</a>
                <a href="dashboard.php" class="btn btn-warning">🏠 Dashboard</a>
            </div>

            <input type="text" id="searchBox" class="search-box" placeholder="🔍 Cari alat...">

            <table id="equipmentTable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Alat</th>
                        <th>Kategori</th>
                        <th>QR Status</th>
                        <th>QR Code</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipments as $equipment): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($equipment['code']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($equipment['name']); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($equipment['category_name'] ?? '-'); ?>
                            </td>
                            <td>
                                <?php if ($equipment['has_qr_code']): ?>
                                    <span class="badge badge-success">Generated</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Not Generated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $qrUrl = $qrGenerator->generateEquipmentQR($equipment['id'], ['size' => 100]);
                                ?>
                                <img src="<?php echo $qrUrl; ?>" class="qr-preview"
                                    onclick="showQRModal(<?php echo $equipment['id']; ?>, '<?php echo htmlspecialchars($equipment['name']); ?>')"
                                    alt="QR Code">
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary"
                                    onclick="printLabel(<?php echo $equipment['id']; ?>)">
                                    🖨️ Print
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="download">
                                    <input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">
                                        💾 Download
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- QR Modal -->
    <div class="modal" id="qrModal">
        <div class="modal-content">
            <h2 id="modalTitle">QR Code</h2>
            <div id="modalBody"></div>
            <button class="btn btn-primary" onclick="closeModal()">Tutup</button>
            <button class="btn btn-success" onclick="downloadFromModal()" id="downloadBtn">💾 Download</button>
        </div>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchBox').addEventListener('keyup', function () {
            const searchText = this.value.toLowerCase();
            const rows = document.querySelectorAll('#equipmentTable tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchText) ? '' : 'none';
            });
        });

        let currentEquipmentId = null;

        function showQRModal(equipmentId, equipmentName) {
            currentEquipmentId = equipmentId;
            const modal = document.getElementById('qrModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalBody');

            modalTitle.textContent = 'QR Code - ' + equipmentName;

            // Generate larger QR code
            fetch('../api/qrcode.php?action=generate&equipment_id=' + equipmentId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        modalBody.innerHTML = `
                            <img src="${data.qr_url.replace('300x300', '400x400')}" alt="QR Code" style="max-width: 400px;">
                            <p style="margin-top: 15px; font-size: 12px; color: #666;">
                                Scan QR code ini untuk info detail alat
                            </p>
                        `;
                    }
                });

            modal.classList.add('show');
        }

        function closeModal() {
            document.getElementById('qrModal').classList.remove('show');
        }

        function downloadFromModal() {
            if (currentEquipmentId) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="download">
                    <input type="hidden" name="equipment_id" value="${currentEquipmentId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function printLabel(equipmentId) {
            fetch('../api/qrcode.php?action=get_label&equipment_id=' + equipmentId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const printWindow = window.open('', '_blank');
                        printWindow.document.write(`
                            <!DOCTYPE html>
                            <html>
                            <head>
                                <title>Print QR Label</title>
                                <style>
                                    body { margin: 0; padding: 20px; }
                                    @media print {
                                        body { margin: 0; }
                                        .no-print { display: none; }
                                    }
                                </style>
                            </head>
                            <body>
                                ${data.html}
                                <div class="no-print" style="text-align: center; margin-top: 20px;">
                                    <button onclick="window.print()">🖨️ Print</button>
                                    <button onclick="window.close()">❌ Close</button>
                                </div>
                            </body>
                            </html>
                        `);
                        printWindow.document.close();
                    } else {
                        alert('Failed to generate label');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error generating label');
                });
        }

        // Close modal on outside click
        document.getElementById('qrModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>

</html>