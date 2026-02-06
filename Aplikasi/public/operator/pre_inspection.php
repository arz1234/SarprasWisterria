<?php
/**
 * Operator - Pre-Borrow Inspection
 * TIER 2 Feature - SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/PreInspection.php';
require_once __DIR__ . '/../../src/models/Equipment.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';

requireRole(['Operator']);
$pageTitle = 'Inspeksi Pra-Peminjaman';
$inspectionModel = new PreInspection();
$equipmentModel = new Equipment();
$borrowingModel = new Borrowing();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'borrowing_id' => $_POST['borrowing_id'] ?: null,
        'equipment_id' => $_POST['equipment_id'],
        'inspector_id' => $_SESSION['user_id'],
        'overall_condition' => $_POST['overall_condition'],
        'notes' => sanitize($_POST['notes'])
    ];

    // Handle photo upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        try {
            $tempId = time();
            $data['photo_path'] = $inspectionModel->uploadPhoto($_FILES['photo'], $tempId);
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
    }

    // Process checklist items
    $checklistItems = [];
    if (!empty($_POST['checklist_items'])) {
        foreach ($_POST['checklist_items'] as $item) {
            if (!empty($item['item_name'])) {
                $checklistItems[] = [
                    'item_name' => sanitize($item['item_name']),
                    'is_checked' => isset($item['is_checked']) ? 1 : 0,
                    'condition_notes' => sanitize($item['condition_notes'] ?? '')
                ];
            }
        }
    }
    $data['checklist_items'] = $checklistItems;

    try {
        $inspectionModel->create($data);
        $_SESSION['success'] = 'Inspeksi berhasil ditambahkan';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

// Get data
$myInspections = $inspectionModel->getAll(1, 50, ['inspector_id' => $_SESSION['user_id']]);
$equipment = $equipmentModel->getAll();
$pendingBorrowings = $borrowingModel->getByStatus('Pending');
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - SarprasONE</title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
</head>

<body>
    <?php include '../../src/views/layouts/header.php'; ?>

    <div class="dashboard-container">
        <?php include '../../src/views/layouts/operator_sidebar_modern.php'; ?>

        <main class="main-content">
            <div class="content-header">
                <h1>🔍 Inspeksi Pra-Peminjaman</h1>
                <p>Dokumentasi kondisi aset sebelum dipinjam</p>
            </div>

            <?php displayAlert(); ?>

            <!-- Quick Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Buat Inspeksi Baru</h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Peminjaman (Opsional)</label>
                                <select name="borrowing_id" class="form-control" id="borrowingSelect">
                                    <option value="">Inspeksi Mandiri</option>
                                    <?php foreach ($pendingBorrowings as $borrowing): ?>
                                        <option value="<?php echo $borrowing['id']; ?>"
                                            data-equipment="<?php echo $borrowing['equipment_id']; ?>">
                                            <?php echo htmlspecialchars($borrowing['equipment_name'] . ' - ' . $borrowing['borrower_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Equipment *</label>
                                <select name="equipment_id" class="form-control" required id="equipmentSelect">
                                    <option value="">Pilih Equipment</option>
                                    <?php foreach ($equipment as $item): ?>
                                        <option value="<?php echo $item['id']; ?>">
                                            <?php echo htmlspecialchars($item['code'] . ' - ' . $item['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Kondisi Keseluruhan *</label>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;">
                                <label class="condition-option"
                                    style="padding: 1rem; border: 2px solid #10b981; border-radius: 0.5rem; cursor: pointer; text-align: center;">
                                    <input type="radio" name="overall_condition" value="Baik" required
                                        style="display: none;">
                                    <div style="font-size: 2rem;">✅</div>
                                    <div><strong>Baik</strong></div>
                                    <small>Tidak ada kerusakan</small>
                                </label>
                                <label class="condition-option"
                                    style="padding: 1rem; border: 2px solid #f59e0b; border-radius: 0.5rem; cursor: pointer; text-align: center;">
                                    <input type="radio" name="overall_condition" value="Rusak Ringan" required
                                        style="display: none;">
                                    <div style="font-size: 2rem;">⚠️</div>
                                    <div><strong>Rusak Ringan</strong></div>
                                    <small>Masih bisa digunakan</small>
                                </label>
                                <label class="condition-option"
                                    style="padding: 1rem; border: 2px solid #ef4444; border-radius: 0.5rem; cursor: pointer; text-align: center;">
                                    <input type="radio" name="overall_condition" value="Rusak Berat" required
                                        style="display: none;">
                                    <div style="font-size: 2rem;">🔴</div>
                                    <div><strong>Rusak Berat</strong></div>
                                    <small>Tidak bisa digunakan</small>
                                </label>
                            </div>
                        </div>

                        <!-- Quick Checklist -->
                        <div class="form-group">
                            <label class="form-label">Checklist Cepat</label>
                            <div style="display: grid; gap: 0.5rem;">
                                <label
                                    style="display: flex; align-items: center; padding: 0.5rem; background: var(--glass-bg); border-radius: 0.5rem;">
                                    <input type="checkbox" name="checklist_items[0][is_checked]" value="1"
                                        style="margin-right: 1rem; width: 20px; height: 20px;">
                                    <input type="hidden" name="checklist_items[0][item_name]" value="Body/Casing">
                                    <span><strong>Body/Casing</strong> - Kondisi fisik luar</span>
                                </label>
                                <label
                                    style="display: flex; align-items: center; padding: 0.5rem; background: var(--glass-bg); border-radius: 0.5rem;">
                                    <input type="checkbox" name="checklist_items[1][is_checked]" value="1"
                                        style="margin-right: 1rem; width: 20px; height: 20px;">
                                    <input type="hidden" name="checklist_items[1][item_name]"
                                        value="Fungsi/Operasional">
                                    <span><strong>Fungsi/Operasional</strong> - Berfungsi dengan baik</span>
                                </label>
                                <label
                                    style="display: flex; align-items: center; padding: 0.5rem; background: var(--glass-bg); border-radius: 0.5rem;">
                                    <input type="checkbox" name="checklist_items[2][is_checked]" value="1"
                                        style="margin-right: 1rem; width: 20px; height: 20px;">
                                    <input type="hidden" name="checklist_items[2][item_name]" value="Kelengkapan">
                                    <span><strong>Kelengkapan</strong> - Semua aksesoris lengkap</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Catatan</label>
                            <textarea name="notes" class="form-control" rows="2"
                                placeholder="Catatan tambahan (opsional)..."></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Foto Kondisi</label>
                            <input type="file" name="photo" class="form-control" accept="image/*" id="photoInput">
                            <div id="photoPreview" style="margin-top: 1rem; display: none;">
                                <img id="previewImage" src="" alt="Preview"
                                    style="max-width: 100%; max-height: 300px; border-radius: 0.5rem;">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">💾 Simpan Inspeksi</button>
                    </form>
                </div>
            </div>

            <!-- My Inspections -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Inspeksi Saya (<?php echo count($myInspections); ?>)</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($myInspections)): ?>
                        <p style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                            Belum ada inspeksi. Buat inspeksi pertama Anda!
                        </p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Equipment</th>
                                        <th>Kondisi</th>
                                        <th>Foto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myInspections as $inspection): ?>
                                        <tr>
                                            <td><?php echo formatDate($inspection['inspection_date']); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($inspection['equipment_name']); ?></strong><br>
                                                <small><?php echo htmlspecialchars($inspection['equipment_code']); ?></small>
                                            </td>
                                            <td>
                                                <?php
                                                $conditionClass = match ($inspection['overall_condition']) {
                                                    'Baik' => 'badge-success',
                                                    'Rusak Ringan' => 'badge-warning',
                                                    'Rusak Berat' => 'badge-danger',
                                                    default => 'badge-secondary'
                                                };
                                                ?>
                                                <span
                                                    class="badge <?php echo $conditionClass; ?>"><?php echo $inspection['overall_condition']; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($inspection['photo_path']): ?>
                                                    <a href="<?php echo getFileUrl($inspection['photo_path']); ?>" target="_blank"
                                                        class="btn btn-sm btn-info">📷 Lihat</a>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <style>
        .condition-option {
            transition: all 0.3s ease;
        }

        .condition-option:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .condition-option input:checked+div {
            background: var(--primary-color);
            color: white;
        }

        [data-theme="dark"] .condition-option {
            background: rgba(30, 41, 59, 0.5);
        }
    </style>

    <script>
        // Auto-select equipment when borrowing is selected
        document.getElementById('borrowingSelect').addEventListener('change', function () {
            const equipmentId = this.options[this.selectedIndex].dataset.equipment;
            if (equipmentId) {
                document.getElementById('equipmentSelect').value = equipmentId;
            }
        });

        // Photo preview
        document.getElementById('photoInput').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('previewImage').src = e.target.result;
                    document.getElementById('photoPreview').style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });

        // Condition option selection visual feedback
        document.querySelectorAll('.condition-option').forEach(option => {
            option.addEventListener('click', function () {
                document.querySelectorAll('.condition-option').forEach(opt => {
                    opt.style.background = '';
                    opt.style.color = '';
                });
                this.style.background = 'var(--primary-color)';
                this.style.color = 'white';
            });
        });
    </script>
    <?php include __DIR__ . '/../../src/views/layouts/footer.php'; ?>
