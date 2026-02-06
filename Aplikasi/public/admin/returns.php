<?php
/**
 * Admin - Return & Condition Management (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Return.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireAdminOrOperator();
$pageTitle = 'Manajemen Pengembalian';
$returnModel = new ReturnModel();
$borrowingModel = new Borrowing();
$reportModel = new Report();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'borrowing_id' => $_POST['borrowing_id'],
        'return_date' => $_POST['return_date'],
        'returned_quantity' => $_POST['returned_quantity'],
        'condition_on_return' => $_POST['condition_on_return'],
        'damage_description' => sanitize($_POST['damage_description'] ?? ''),
        'damage_assessment' => sanitize($_POST['damage_assessment'] ?? ''),
        'damage_category' => sanitize($_POST['damage_category'] ?? ''),
        'notes' => sanitize($_POST['notes'] ?? '')
    ];

    if (isset($_FILES['damage_photo']) && $_FILES['damage_photo']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadFile($_FILES['damage_photo'], 'damage');
        if ($upload['success']) {
            $data['damage_photo'] = $upload['path'];
        }
    }

    $result = $returnModel->recordReturn($data);
    $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$activeBorrowings = $borrowingModel->getActive();
$returns = $returnModel->getAll();
?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras IBI</title>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#ff7300",
                        "primary-dark": "#e66800",
                        "primary-light": "#fff1e5",
                        "background-light": "#f8f7f5",
                    },
                    fontFamily: {
                        "display": ["Manrope", "sans-serif"],
                    },
                },
            },
        }
    </script>
</head>

<body class="bg-background-light font-display text-[#181410] overflow-hidden h-screen flex">

    <?php include __DIR__ . '/../../src/views/layouts/modern_admin_sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <div class="flex items-center flex-1 gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-900" id="mobile-menu-btn">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h2 class="text-xl font-bold text-[#181410]">Manajemen Pengembalian</h2>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-6">

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Record Return Form -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Catat Pengembalian</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($activeBorrowings)): ?>
                            <p class="text-gray-500 text-center py-8">Tidak ada peminjaman aktif yang perlu dikembalikan.
                            </p>
                        <?php else: ?>
                            <form method="POST" enctype="multipart/form-data" class="space-y-4" id="returnForm">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="block text-sm font-bold text-gray-700">Pilih Peminjaman *</label>
                                        <button type="button" onclick="openQRScanner()"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-600 text-xs font-bold rounded-lg transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
                                            Scan QR
                                        </button>
                                    </div>
                                    <select name="borrowing_id"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        required id="borrowingSelect" onchange="updateBorrowingInfo()">
                                        <option value="">Pilih peminjaman...</option>
                                        <?php foreach ($activeBorrowings as $b): ?>
                                            <option value="<?php echo $b['id']; ?>"
                                                data-borrower="<?php echo htmlspecialchars($b['borrower_name']); ?>"
                                                data-equipment="<?php echo htmlspecialchars($b['equipment_name']); ?>"
                                                data-quantity="<?php echo $b['quantity']; ?>"
                                                data-handover-photo="<?php echo htmlspecialchars($b['handover_photo'] ?? ''); ?>"
                                                data-handover-notes="<?php echo htmlspecialchars($b['handover_notes'] ?? ''); ?>">
                                                <?php echo htmlspecialchars($b['borrower_name']); ?> -
                                                <?php echo htmlspecialchars($b['equipment_name']); ?>
                                                (<?php echo $b['quantity']; ?> unit)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div id="borrowingInfo" class="hidden p-4 bg-blue-50 rounded-lg mb-4"></div>

                                <div id="preInspectionInfo"
                                    class="hidden p-4 bg-amber-50 rounded-lg border border-amber-100 mb-4">
                                    <h4 class="font-bold text-amber-800 mb-2 flex items-center gap-2">
                                        <span class="material-symbols-outlined">history</span> Kondisi Awal (Inspeksi)
                                    </h4>
                                    <div id="preInspectionContent" class="text-sm text-gray-700 space-y-2"></div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Tanggal Pengembalian
                                            *</label>
                                        <input type="date" name="return_date"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            required value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Jumlah Dikembalikan
                                            *</label>
                                        <input type="number" name="returned_quantity"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            required min="1" id="returnedQuantity">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Kondisi Saat Dikembalikan
                                        *</label>
                                    <select name="condition_on_return"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        required id="conditionSelect" onchange="toggleDamageFields()">
                                        <option value="baik">✓ Baik (tidak ada kerusakan)</option>
                                        <option value="rusak_ringan">⚠️ Rusak Ringan (masih bisa pakai)</option>
                                        <option value="rusak_berat">❌ Rusak Berat (tidak bisa dipakai)</option>
                                        <option value="hilang">❓ Hilang (tidak dikembalikan)</option>
                                    </select>
                                </div>

                                <div id="damageFields" class="hidden space-y-4 p-4 bg-red-50 rounded-lg">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Deskripsi Kerusakan
                                            *</label>
                                        <textarea name="damage_description"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            rows="3" placeholder="Jelaskan kondisi kerusakan secara detail..."></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Kategori Kerusakan</label>
                                        <input type="text" name="damage_category"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            placeholder="Contoh: Layar retak, Tombol rusak, dll">
                                    </div>
                                    <div class="col-span-2">
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Penilaian Ganti Rugi
                                            (Admin)</label>
                                        <textarea name="damage_assessment"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary bg-orange-50"
                                            rows="2"
                                            placeholder="Tentukan denda atau tindakan ganti rugi yang harus dilakukan peminjam..."></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Foto Kerusakan</label>
                                        <input type="file" name="damage_photo"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            accept="image/*">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Catatan Tambahan</label>
                                    <textarea name="notes"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        rows="2" placeholder="Catatan petugas..."></textarea>
                                </div>

                                <button type="submit"
                                    class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors">
                                    Catat Pengembalian
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Return History -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Riwayat Pengembalian</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Tanggal
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Peminjam
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Equipment
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Qty</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Kondisi
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Pemeriksa
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($returns as $ret): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            <?php echo formatDate($ret['return_date']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                            <?php echo htmlspecialchars($ret['borrower_name']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            <?php echo htmlspecialchars($ret['equipment_name']); ?>
                                        </td>
                                        <td class="px-6 py-4"><span
                                                class="bg-blue-100 text-blue-700 text-xs font-bold px-2 py-1 rounded"><?php echo $ret['returned_quantity']; ?></span>
                                        </td>
                                        <td class="px-6 py-4"><?php echo getConditionBadge($ret['condition_on_return']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            <?php echo htmlspecialchars($ret['inspector_name']); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- QR Scanner Modal -->
    <div id="qrScannerModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl">
            <!-- Modal Header -->
            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-[#181410]">Scan QR Peminjaman</h3>
                    <p class="text-sm text-gray-500 mt-1">Arahkan kamera ke QR Code</p>
                </div>
                <button onclick="closeQRScanner()" class="text-gray-400 hover:text-gray-600 transition-colors z-50 p-2">
                    <span class="material-symbols-outlined text-3xl">close</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6">
                <!-- QR Reader Container -->
                <div id="scannerContainer">
                    <div id="qrReader" class="border-2 border-primary rounded-xl overflow-hidden mb-4"></div>
                    <div id="scanStatus" class="text-center text-sm text-gray-500 py-2">
                        Menunggu scan...
                    </div>
                </div>

                <!-- Scan Result Container (Hidden by default) -->
                <div id="scanResult" class="hidden text-center">
                    <div class="mb-6">
                        <div
                            class="w-20 h-20 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
                            <span class="material-symbols-outlined text-4xl">person</span>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900" id="resultName">-</h3>
                        <p class="text-sm text-gray-500" id="resultRole">-</p>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-4 mb-6 text-left border border-gray-100">
                        <div class="flex justify-between mb-2">
                            <span class="text-gray-500 text-xs uppercase font-bold">Barang</span>
                            <span class="font-bold text-gray-900" id="resultEquipment">-</span>
                        </div>
                        <div class="flex justify-between mb-2">
                            <span class="text-gray-500 text-xs uppercase font-bold">Kode</span>
                            <span class="font-mono text-gray-700" id="resultCode">-</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500 text-xs uppercase font-bold">Tgl Pinjam</span>
                            <span class="text-gray-700" id="resultDate">-</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <button id="btnFastReturn" onclick="confirmFastReturn()"
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-xl flex items-center justify-center gap-2 transition-colors">
                            <span class="material-symbols-outlined">check_circle</span>
                            KONFIRMASI PENGEMBALIAN
                        </button>

                        <div class="grid grid-cols-2 gap-3">
                            <button onclick="fillFormManual()"
                                class="w-full bg-white border border-gray-300 text-gray-700 font-semibold py-2 px-3 rounded-lg hover:bg-gray-50 transition-colors text-sm">
                                Edit Manual
                            </button>
                            <button onclick="resetScanner()"
                                class="w-full bg-white border border-gray-300 text-gray-700 font-semibold py-2 px-3 rounded-lg hover:bg-gray-50 transition-colors text-sm">
                                Scan Ulang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode"></script>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }

        // QR Scanner
        let html5QrCode = null;
        let currentBorrowingData = null;

        async function openQRScanner() {
            const modal = document.getElementById('qrScannerModal');
            const status = document.getElementById('scanStatus');

            // Reset UI
            document.getElementById('scannerContainer').classList.remove('hidden');
            document.getElementById('scanResult').classList.add('hidden');

            modal.classList.remove('hidden');
            status.textContent = 'Memulai kamera...';

            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0,
                supportedScanTypes: [Html5QrcodeScanType.SCAN_TYPE_CAMERA]
            };

            html5QrCode = new Html5Qrcode("qrReader");

            try {
                await html5QrCode.start(
                    { facingMode: "environment" },
                    config,
                    onScanSuccess,
                    onScanError
                );
                status.textContent = 'Scanner aktif - arahkan ke QR code';
            } catch (err) {
                console.error('Camera error:', err);
                status.textContent = 'Gagal mengakses kamera. Pastikan izin diberikan.';
            }
        }

        function closeQRScanner() {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    html5QrCode.clear();
                    html5QrCode = null;
                }).catch(console.error);
            }
            document.getElementById('qrScannerModal').classList.add('hidden');
        }

        function resetScanner() {
            closeQRScanner();
            setTimeout(openQRScanner, 500);
        }

        function onScanSuccess(decodedText, decodedResult) {
            console.log('QR Scanned:', decodedText);

            // Stop scanning temporarily
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    html5QrCode.clear();
                    processScannedQR(decodedText);
                });
            }
        }

        function onScanError(errorMessage) {
            // Ignore
        }

        function processScannedQR(qrData) {
            const status = document.getElementById('scanStatus');
            status.textContent = 'Memproses QR...';

            fetch('../api/qrcode.php?action=scan', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `qr_data=${encodeURIComponent(qrData)}&scan_type=return`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success && (data.type === 'borrowing' || data.valid)) {
                        // Show Result UI
                        const borrowing = data.borrowing || data.data; // Handle different API responses
                        currentBorrowingData = borrowing;

                        document.getElementById('scannerContainer').classList.add('hidden');
                        document.getElementById('scanResult').classList.remove('hidden');

                        // Fill Data
                        document.getElementById('resultName').textContent = borrowing.user_name || 'User';
                        document.getElementById('resultRole').textContent = borrowing.user_role || 'Peminjam';
                        document.getElementById('resultEquipment').textContent = borrowing.equipment_name;
                        document.getElementById('resultCode').textContent = borrowing.equipment_code;
                        document.getElementById('resultDate').textContent = borrowing.borrow_date;

                        // Button handler
                        document.getElementById('btnFastReturn').onclick = function () { confirmFastReturn(borrowing.id); };

                    } else {
                        alert('QR Tidak Valid: ' + (data.message || 'Bukan QR Peminjaman'));
                        resetScanner();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Gagal memproses QR code');
                    resetScanner();
                });
        }

        function confirmFastReturn(borrowingId) {
            if (!borrowingId) borrowingId = currentBorrowingData.id;

            const btn = document.getElementById('btnFastReturn');
            // Simpan teks asli
            const originalContent = btn.innerHTML;

            // Ubah tombol jadi loading
            btn.innerHTML = '<span class="material-symbols-outlined animate-spin">sync</span> Memproses...';
            btn.classList.remove('bg-green-600', 'hover:bg-green-700');
            btn.classList.add('bg-gray-400', 'cursor-not-allowed');
            btn.disabled = true;

            fetch('../api/fast_return.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `borrowing_id=${borrowingId}&condition=baik`
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // GANTI TAMPILAN JADI SUKSES
                        const resultContainer = document.getElementById('scanResult');
                        resultContainer.innerHTML = `
                        <div class="py-8 animate-fade-in-up">
                            <div class="w-24 h-24 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg shadow-green-100">
                                <span class="material-symbols-outlined text-6xl">check_circle</span>
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900 mb-2">PENGEMBALIAN BERHASIL!</h2>
                            <p class="text-gray-500 mb-8">Barang telah dikembalikan ke stok dan status diperbarui.</p>
                            
                            <div class="flex flex-col gap-3">
                                <button onclick="window.location.reload()" 
                                    class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-primary/30 transition-all transform hover:-translate-y-1">
                                    Selesai & Refresh Halaman
                                </button>
                                <button onclick="resetScanner();" 
                                    class="w-full bg-white border border-gray-200 text-gray-600 font-bold py-3 px-4 rounded-xl hover:bg-gray-50 transition-colors">
                                    Scan Barang Lain
                                </button>
                            </div>
                        </div>
                    `;
                    } else {
                        // Error dari server (misal: gagal update db)
                        alert('Gagal: ' + data.message);
                        resetButton(btn, originalContent);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Terjadi kesalahan koneksi. Cek internet atau coba lagi.');
                    resetButton(btn, originalContent);
                });
        }

        function resetButton(btn, originalContent) {
            btn.innerHTML = originalContent;
            btn.classList.remove('bg-gray-400', 'cursor-not-allowed');
            btn.classList.add('bg-green-600', 'hover:bg-green-700');
            btn.disabled = false;
        }

        function fillFormManual() {
            if (!currentBorrowingData) return;

            // Auto-fill form like before but close modal
            const borrowing = currentBorrowingData;
            const select = document.getElementById('borrowingSelect');

            for (let i = 0; i < select.options.length; i++) {
                if (select.options[i].value == borrowing.id) {
                    select.selectedIndex = i;
                    select.dispatchEvent(new Event('change'));
                    break;
                }
            }

            document.getElementById('qrScannerModal').classList.add('hidden');
        }

        function toggleDamageFields() {
            const condition = document.getElementById('conditionSelect').value;
            const damageFields = document.getElementById('damageFields');
            damageFields.classList.toggle('hidden', condition === 'baik');
        }

        async function updateBorrowingInfo() {
            const select = document.getElementById('borrowingSelect');
            const option = select.options[select.selectedIndex];
            const info = document.getElementById('borrowingInfo');
            const quantityInput = document.getElementById('returnedQuantity');

            // Pre-Inspection Elements
            const preInfo = document.getElementById('preInspectionInfo');
            const preContent = document.getElementById('preInspectionContent');

            if (option.value) {
                // 1. Basic Info
                info.innerHTML = `
                    <strong>Peminjam:</strong> ${option.dataset.borrower}<br>
                    <strong>Equipment:</strong> ${option.dataset.equipment}<br>
                    <strong>Jumlah Dipinjam:</strong> ${option.dataset.quantity} unit
                `;
                info.classList.remove('hidden');
                quantityInput.value = option.dataset.quantity;
                quantityInput.max = option.dataset.quantity;

                // 2. Fetch Pre-Inspection Data
                preContent.innerHTML = '<span class="animate-pulse">Memuat data inspeksi...</span>';
                preInfo.classList.remove('hidden');

                try {
                    const res = await fetch(`../api/get_inspection.php?borrowing_id=${option.value}`);
                    const json = await res.json();

                    if (json.success) {
                        const ins = json.data;
                        let checklistHtml = '';
                        if (ins.checklist_results) {
                            for (const [key, val] of Object.entries(ins.checklist_results)) {
                                checklistHtml += `<span class="inline-block bg-gray-100 px-2 py-1 rounded text-xs mr-1 mb-1 border border-gray-200">
                                    ${key}: <strong>${val}</strong></span>`;
                            }
                        }

                        let photosHtml = '';
                        if (ins.photos && ins.photos.length > 0) {
                            photosHtml = '<div class="flex gap-2 mt-2 overflow-x-auto pb-2">';
                            ins.photos.forEach(path => {
                                // Handle relative path
                                const url = path.startsWith('http') ? path : '../uploads/' + path;
                                photosHtml += `<a href="${url}" target="_blank"><img src="${url}" class="h-16 w-16 object-cover rounded-lg border border-gray-300 hover:scale-110 transition-transform"></a>`;
                            });
                            photosHtml += '</div>';
                        }

                        // Append to content... (Original code continues)
                        // This part is replacing existing logic in the specific block only


                        preContent.innerHTML = `
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <div class="mb-1"><span class="font-semibold text-gray-500 text-xs uppercase">Kondisi Fisik:</span></div>
                                    <div class="mb-2">${checklistHtml || '-'}</div>
                                    <div class="mb-1"><span class="font-semibold text-gray-500 text-xs uppercase">Kesimpulan:</span></div>
                                    <div class="font-bold text-gray-800 capitalize">${ins.condition_description.replace(/_/g, ' ')}</div>
                                </div>
                                <div>
                                    <div class="mb-1"><span class="font-semibold text-gray-500 text-xs uppercase">Catatan:</span></div>
                                    <p class="italic text-gray-600 mb-2">"${ins.notes || '-'}"</p>
                                    ${photosHtml ? '<div class="mb-1"><span class="font-semibold text-gray-500 text-xs uppercase">Foto Bukti:</span></div>' + photosHtml : ''}
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-t border-amber-200 text-xs text-amber-700 flex justify-between">
                                <span>Diinspeksi oleh: <strong>User #${ins.inspector_id}</strong></span>
                                <span>${ins.inspection_date}</span>
                            </div>
                        `;
                    } else {
                        preContent.innerHTML = '<span class="text-gray-500 italic">Tidak ada data inspeksi pra-peminjaman untuk transaksi ini.</span>';
                    }
                } catch (e) {
                    console.error(e);
                    preContent.innerHTML = '<span class="text-red-500">Gagal memuat data inspeksi.</span>';
                }

                // 3. Display Handover Evidence (Pre-Borrow Confirmation)
                const handoverPhoto = option.dataset.handoverPhoto;
                const handoverNotes = option.dataset.handoverNotes;

                if (handoverPhoto || handoverNotes) {
                    let hHtml = `
                    <div class="mt-4 pt-3 border-t border-amber-200 bg-amber-100/50 p-3 rounded-lg">
                        <h5 class="font-bold text-amber-900 text-xs uppercase mb-2 flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">verified</span>
                            Bukti Serah Terima (Handover)
                        </h5>
                    `;
                    if (handoverNotes) hHtml += `<p class="text-sm text-gray-800 italic mb-2">"${handoverNotes}"</p>`;
                    if (handoverPhoto) {
                        const url = handoverPhoto.startsWith('http') ? handoverPhoto : '../uploads/' + handoverPhoto;
                        hHtml += `
                        <div class="relative group w-fit">
                            <img src="${url}" class="h-40 rounded-lg border border-amber-300 shadow-sm object-cover">
                            <a href="${url}" target="_blank" class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center text-white transition-opacity rounded-lg">
                                <span class="material-symbols-outlined">visibility</span>
                            </a>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">*Foto kondisi saat barang diserahkan</p>
                        `;
                    }
                    hHtml += `</div>`;

                    // Append to preContent
                    preContent.innerHTML += hHtml;
                    preInfo.classList.remove('hidden');
                }

            } else {
                info.classList.add('hidden');
                preInfo.classList.add('hidden');
            }
        }
    </script>
</body>

</html>