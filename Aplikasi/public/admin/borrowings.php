<?php
/**
 * Admin - Borrowing Management (With Pre-Inspection)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';
require_once __DIR__ . '/../../src/models/Inspection.php';

requireAdminOrOperator();
$pageTitle = 'Manajemen Peminjaman';
$borrowingModel = new Borrowing();
$inspectionModel = new Inspection();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'approve_with_inspection') {
        // 1. Save Inspection
        $inspectionData = [
            'borrowing_id' => $_POST['id'],
            'equipment_id' => $_POST['equipment_id'],
            'inspector_id' => getCurrentUserId(),
            'condition_description' => $_POST['condition_summary'],
            'checklist_results' => $_POST['checklist'] ?? [],
            'notes' => $_POST['notes'] ?? '',
            'photos' => []
        ];

        // Handle Photo Upload
        if (!empty($_FILES['inspection_photo']['name'][0])) {
            $uploaded = uploadMultipleFiles($_FILES['inspection_photo'], 'inspections'); // Use helper
            if ($uploaded['success']) {
                $inspectionData['photos'] = $uploaded['paths'];
            }
        }

        $insResult = $inspectionModel->createInspection($inspectionData);

        if ($insResult['success']) {
            // 2. Approve Borrowing
            $borrowingModel->approve($_POST['id'], "Disetujui setelah inspeksi.");

            // 3. Handover (Activate)
            $photoPath = $inspectionData['photos'][0] ?? null;
            $borrowingModel->handover($_POST['id'], [
                'notes' => $_POST['condition_summary'] . " - " . ($_POST['notes'] ?? ''),
                'photo_path' => $photoPath
            ]);

            $_SESSION['success'] = 'Peminjaman disetujui, diinspeksi & diserahkan (Aktif).';
        } else {
            $_SESSION['error'] = 'Gagal menyimpan inspeksi: ' . $insResult['message'];
        }

    } elseif ($action === 'handover') {
        // Separate Handover Action for Approved Items
        // Handle Photo Upload
        $photoPath = null;
        if (!empty($_FILES['inspection_photo']['name'][0])) {
            $uploaded = uploadMultipleFiles($_FILES['inspection_photo'], 'inspections');
            if ($uploaded['success']) {
                $photoPath = $uploaded['paths'][0];
            }
        }

        $result = $borrowingModel->handover($_POST['id'], [
            'notes' => $_POST['condition_summary'] . " - " . ($_POST['notes'] ?? ''),
            'photo_path' => $photoPath
        ]);

        if ($result['success']) {
            $_SESSION['success'] = 'Barang berhasil diserahkan (Aktif).';
        } else {
            $_SESSION['error'] = $result['message'];
        }

    } elseif ($action === 'approve') {
        // Direct approve (Legacy/Fast) - Now stays as APPROVED (Ready for Handover)
        $result = $borrowingModel->approve($_POST['id'], sanitize($_POST['notes'] ?? ''));

        if ($result['success']) {
            $_SESSION['success'] = 'Peminjaman disetujui. Silakan lakukan Serah Terima.';
            $_SESSION['receipt_url'] = $result['receipt_url'] ?? null;
            $_SESSION['borrowing_id'] = $result['borrowing_id'] ?? null;
        } else {
            $_SESSION['error'] = $result['message'];
        }
    } elseif ($action === 'reject') {

        $borrowingModel->reject($_POST['id'], sanitize($_POST['reason']));
        $_SESSION['success'] = 'Peminjaman ditolak';
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch Data
$pending = $borrowingModel->getAll(['status' => 'pending']);
$approved = $borrowingModel->getAll(['status' => 'approved']);
$active = $borrowingModel->getAll(['status' => 'active']);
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
                <h2 class="text-xl font-bold text-[#181410]">Manajemen Peminjaman</h2>
            </div>
            <div class="flex items-center gap-2">
                <span class="bg-orange-100 text-orange-700 text-sm font-bold px-3 py-1 rounded-full">
                    <?php echo count($pending); ?> Menunggu
                </span>
                <span class="bg-green-100 text-green-700 text-sm font-bold px-3 py-1 rounded-full">
                    <?php echo count($active); ?> Aktif
                </span>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-6">

                <?php if (isset($_SESSION['success'])): ?>
                    <div
                        class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined">check_circle</span>
                            <?php echo $_SESSION['success']; ?>
                        </div>
                        <?php if (isset($_SESSION['receipt_url'])): ?>
                            <a href="<?php echo $_SESSION['receipt_url']; ?>" target="_blank"
                                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">print</span>
                                Print Receipt
                            </a>
                            <?php unset($_SESSION['receipt_url'], $_SESSION['borrowing_id']); ?>
                        <?php endif; ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center gap-2">
                        <span class="material-symbols-outlined">error</span>
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Pending Borrowings -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-900">Permintaan Peminjaman</h3>
                        <span class="text-sm text-gray-500">Periksa dan setujui permintaan</span>
                    </div>
                    <div class="p-6">
                        <?php if (empty($pending)): ?>
                            <div class="text-center py-10">
                                <span class="material-symbols-outlined text-4xl text-gray-300 mb-2">inbox</span>
                                <p class="text-gray-500">Tidak ada permintaan peminjaman baru.</p>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 gap-4">
                                <?php foreach ($pending as $item): ?>
                                    <div
                                        class="border border-gray-200 rounded-xl p-5 hover:border-blue-300 transition-all bg-white shadow-sm flex flex-col md:flex-row gap-4">
                                        <!-- Info Section -->
                                        <div class="flex-1 space-y-3">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <h4 class="font-bold text-lg text-gray-900">
                                                        <?php echo htmlspecialchars($item['equipment_name']); ?>
                                                    </h4>
                                                    <p class="text-sm text-gray-500 font-mono">
                                                        <?php echo $item['equipment_code']; ?>
                                                    </p>
                                                </div>
                                                <span
                                                    class="bg-blue-50 text-blue-700 text-xs font-bold px-3 py-1 rounded-full border border-blue-100">
                                                    <?php echo $item['quantity']; ?> Unit
                                                </span>
                                            </div>

                                            <div
                                                class="flex items-center gap-3 text-sm text-gray-600 bg-gray-50 p-3 rounded-lg">
                                                <div class="flex items-center gap-2">
                                                    <span class="material-symbols-outlined text-lg">person</span>
                                                    <span
                                                        class="font-semibold"><?php echo htmlspecialchars($item['borrower_name']); ?></span>
                                                </div>
                                                <span class="w-px h-4 bg-gray-300"></span>
                                                <div class="flex items-center gap-2">
                                                    <span class="material-symbols-outlined text-lg">calendar_today</span>
                                                    <span><?php echo formatDate($item['borrow_date']); ?> s/d
                                                        <?php echo formatDate($item['estimated_return_date']); ?></span>
                                                </div>
                                            </div>

                                            <div>
                                                <p class="text-xs text-gray-500 uppercase font-bold mb-1">Tujuan / Keperluan:
                                                </p>
                                                <p class="text-sm text-gray-800 italic">
                                                    "<?php echo htmlspecialchars($item['purpose']); ?>"</p>
                                            </div>
                                        </div>

                                        <!-- Actions Section -->
                                        <div
                                            class="flex flex-col gap-2 justify-center min-w-[200px] border-t md:border-t-0 md:border-l border-gray-100 md:pl-4 pt-4 md:pt-0">
                                            <button
                                                onclick="openInspectionModal(<?php echo htmlspecialchars(json_encode($item)); ?>)"
                                                class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-2.5 px-4 rounded-lg transition-colors flex items-center justify-center gap-2 shadow-lg shadow-orange-200">
                                                <span class="material-symbols-outlined">fact_check</span>
                                                Inspeksi & Setujui
                                            </button>

                                            <button onclick="showRejectForm(<?php echo $item['id']; ?>)"
                                                class="w-full bg-white border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2.5 px-4 rounded-lg transition-colors flex items-center justify-center gap-2">
                                                <span class="material-symbols-outlined">close</span>
                                                Tolak
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Reject Form (Hidden) -->
                                    <div id="reject-form-<?php echo $item['id']; ?>"
                                        class="hidden ml-4 mr-4 mb-4 p-4 bg-red-50 rounded-b-xl border border-t-0 border-red-100">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                            <label class="block text-sm font-bold text-red-800 mb-2">Alasan Penolakan:</label>
                                            <textarea name="reason" rows="2"
                                                class="w-full rounded-lg border-red-200 focus:border-red-500 focus:ring-red-500 mb-3"
                                                required placeholder="Contoh: Stok sedang maintenance..."></textarea>
                                            <div class="flex gap-2 justify-end">
                                                <button type="button" onclick="hideRejectForm(<?php echo $item['id']; ?>)"
                                                    class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800 font-bold">Batal</button>
                                                <button type="submit"
                                                    class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-6 rounded-lg text-sm">Konfirmasi
                                                    Tolak</button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Approved (Ready for Handover) -->
                <?php if (!empty($approved)): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-orange-200">
                        <div class="p-6 border-b border-orange-100 flex justify-between items-center bg-orange-50/50">
                            <h3 class="text-lg font-bold text-orange-800 flex items-center gap-2">
                                <span class="material-symbols-outlined">package_2</span>
                                Siap Diserahkan (Approved)
                            </h3>
                            <span class="text-sm text-orange-600">Lakukan cek fisik & serah terima</span>
                        </div>
                        <div class="p-6 grid grid-cols-1 gap-4">
                            <?php foreach ($approved as $item): ?>
                                <div
                                    class="border border-orange-100 rounded-xl p-5 hover:border-orange-300 transition-all bg-white shadow-sm flex flex-col md:flex-row gap-4">
                                    <!-- Info Section -->
                                    <div class="flex-1 space-y-3">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h4 class="font-bold text-lg text-gray-900">
                                                    <?php echo htmlspecialchars($item['equipment_name']); ?></h4>
                                                <p class="text-sm text-gray-500 font-mono">
                                                    <?php echo $item['equipment_code']; ?></p>
                                            </div>
                                            <span
                                                class="bg-orange-100 text-orange-700 text-xs font-bold px-3 py-1 rounded-full border border-orange-200">
                                                <?php echo $item['quantity']; ?> Unit
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-sm text-gray-600 bg-gray-50 p-3 rounded-lg">
                                            <div class="flex items-center gap-2">
                                                <span class="material-symbols-outlined text-lg">person</span>
                                                <span
                                                    class="font-semibold"><?php echo htmlspecialchars($item['borrower_name']); ?></span>
                                            </div>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500 uppercase font-bold mb-1">Catatan Approval:</p>
                                            <p class="text-sm text-gray-800 italic">
                                                "<?php echo htmlspecialchars($item['notes'] ?? '-'); ?>"</p>
                                        </div>
                                    </div>

                                    <!-- Actions Section -->
                                    <div
                                        class="flex flex-col gap-2 justify-center min-w-[200px] border-t md:border-t-0 md:border-l border-gray-100 md:pl-4 pt-4 md:pt-0">
                                        <button
                                            onclick="openInspectionModal(<?php echo htmlspecialchars(json_encode($item)); ?>, 'handover')"
                                            class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-2.5 px-4 rounded-lg transition-colors flex items-center justify-center gap-2 shadow-lg shadow-orange-100">
                                            <span class="material-symbols-outlined">handshake</span>
                                            Serah Terima
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Active Borrowings Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Sedang Dipinjam</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Peminjam
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Barang
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Durasi
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($active as $item): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-bold text-gray-900">
                                                <?php echo htmlspecialchars($item['borrower_name']); ?>
                                            </div>
                                            <div class="text-xs text-gray-500"><?php echo $item['borrower_email']; ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($item['equipment_name']); ?>
                                            </div>
                                            <div class="text-xs text-gray-500"><?php echo $item['equipment_code']; ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">
                                                <?php echo formatDate($item['borrow_date']); ?>
                                            </div>
                                            <div class="text-xs text-gray-500">s/d
                                                <?php echo formatDate($item['estimated_return_date']); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            // Check overdue
                                            $isOverdue = strtotime($item['estimated_return_date']) < time();
                                            if ($isOverdue) {
                                                echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Terlambat</span>';
                                            } else {
                                                echo '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Aktif</span>';
                                            }
                                            ?>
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

    <!-- INSPECTION MODAL -->
    <div id="inspectionModal"
        class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl w-full max-w-2xl shadow-2xl my-8 transform scale-95 transition-transform"
            id="modalContent">
            <form method="POST" enctype="multipart/form-data" id="inspectionForm">
                <input type="hidden" name="action" value="approve_with_inspection">
                <input type="hidden" name="id" id="modal_borrowing_id">
                <input type="hidden" name="equipment_id" id="modal_equipment_id">

                <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50 rounded-t-2xl">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Inspeksi Pra-Peminjaman</h3>
                        <p class="text-sm text-gray-500">Pastikan kondisi barang sebelum diserahkan</p>
                    </div>
                    <button type="button" onclick="closeInspectionModal()"
                        class="text-gray-400 hover:text-gray-600 transition-colors">
                        <span class="material-symbols-outlined text-2xl">close</span>
                    </button>
                </div>

                <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto">
                    <!-- Info Summary -->
                    <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 flex gap-4">
                        <div class="bg-white p-2 rounded-lg h-fit shadow-sm">
                            <span class="material-symbols-outlined text-blue-600 text-2xl">inventory_2</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-900" id="modal_equip_name">Loading...</h4>
                            <p class="text-sm text-gray-600 mb-1" id="modal_equip_code">Loading...</p>
                            <p class="text-xs text-blue-600 font-bold bg-blue-100 px-2 py-0.5 rounded inline-block">
                                Peminjam: <span id="modal_borrower">Loading...</span>
                            </p>
                        </div>
                    </div>

                    <!-- Condition Check -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-3 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-500 text-[18px]">checklist</span>
                            Checklist Kondisi Fisik
                        </label>
                        <div id="checklistContainer" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <!-- Checklist items injected via JS -->
                            <div class="animate-pulse h-10 bg-gray-100 rounded"></div>
                            <div class="animate-pulse h-10 bg-gray-100 rounded"></div>
                        </div>
                    </div>

                    <!-- Summary -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Kesimpulan Kondisi *</label>
                        <select name="condition_summary"
                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary" required>
                            <option value="baik">✅ BAIK - Siap Pakai</option>
                            <option value="rusak_ringan">⚠️ RUSAK RINGAN - Masih Bisa Dipakai (Ada Catatan)</option>
                        </select>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Catatan Tambahan</label>
                        <textarea name="notes" rows="2"
                            class="w-full rounded-lg border-gray-300 placeholder-gray-400 focus:border-primary focus:ring-primary"
                            placeholder="Misal: Lecet di bagian bawah, tutup baterai longgar..."></textarea>
                    </div>

                    <!-- Photo Evidence -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Foto Dokumentasi (Opsional)</label>
                        <div class="flex items-center justify-center w-full">
                            <label for="dropzone-file"
                                class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition-colors">
                                <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                    <span
                                        class="material-symbols-outlined text-gray-400 text-3xl mb-2">add_a_photo</span>
                                    <p class="text-sm text-gray-500"><span class="font-semibold">Klik untuk
                                            upload</span> atau drag & drop</p>
                                </div>
                                <input id="dropzone-file" name="inspection_photo[]" type="file" class="hidden" multiple
                                    accept="image/*" />
                            </label>
                        </div>
                    </div>
                </div>

                <div class="p-6 border-t border-gray-100 bg-gray-50 rounded-b-2xl flex justify-end gap-3">
                    <button type="button" onclick="closeInspectionModal()"
                        class="px-6 py-2.5 bg-white border border-gray-300 text-gray-700 font-bold rounded-xl hover:bg-gray-50 transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-6 py-2.5 bg-primary hover:bg-primary-dark text-white font-bold rounded-xl shadow-lg shadow-orange-200 transition-all transform hover:-translate-y-0.5">
                        Simpan & Setujui Peminjaman
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }

        function showRejectForm(id) {
            document.getElementById('reject-form-' + id).classList.remove('hidden');
        }

        function hideRejectForm(id) {
            document.getElementById('reject-form-' + id).classList.add('hidden');
        }

        // INSPECTION MODAL LOGIC
        async function openInspectionModal(data, type = 'approve_with_inspection') {
            const modal = document.getElementById('inspectionModal');
            const content = document.getElementById('modalContent');
            const form = document.getElementById('inspectionForm');

            // Set Action based on type
            form.querySelector('input[name="action"]').value = type;

            document.querySelector('#inspectionModal h3').textContent = type === 'handover' ? 'Cek Fisik & Serah Terima' : 'Inspeksi Pra-Peminjaman';
            document.querySelector('#inspectionForm button[type="submit"]').textContent = type === 'handover' ? 'Simpan & Serahkan Barang' : 'Simpan & Setujui Peminjaman';

            // Fill Data
            document.getElementById('modal_borrowing_id').value = data.id;
            document.getElementById('modal_equipment_id').value = data.equipment_id;
            document.getElementById('modal_equip_name').textContent = data.equipment_name;
            document.getElementById('modal_equip_code').textContent = data.equipment_code;
            document.getElementById('modal_borrower').textContent = data.borrower_name;

            // Load Checklist Template
            const checklistContainer = document.getElementById('checklistContainer');
            checklistContainer.innerHTML = '<div class="col-span-2 text-center text-gray-500 italic py-4">Memuat template inspeksi...</div>';

            modal.classList.remove('hidden');
            // Animate
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);

            try {
                // Fetch template from API
                const response = await fetch(`../api/get_template.php?equipment_id=${data.equipment_id}`);
                const template = await response.json();

                checklistContainer.innerHTML = '';

                if (template.items && template.items.length > 0) {
                    template.items.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'flex items-center p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors cursor-pointer select-none';
                        div.innerHTML = `
                            <input type="checkbox" name="checklist[${item}]" value="OK" checked 
                                class="w-5 h-5 text-primary border-gray-300 rounded focus:ring-primary cursor-pointer">
                            <span class="ml-3 text-sm font-medium text-gray-700">${item}</span>
                        `;
                        // Allow clicking div to toggle
                        div.onclick = function (e) {
                            if (e.target.type !== 'checkbox') {
                                const cb = div.querySelector('input');
                                cb.checked = !cb.checked;
                            }
                        };
                        checklistContainer.appendChild(div);
                    });
                } else {
                    checklistContainer.innerHTML = '<div class="col-span-2 text-blue-600 bg-blue-50 p-3 rounded-lg text-sm text-center">Gunakan inspeksi standar (Fisik, Fungsi, Kelengkapan)</div>';
                }
            } catch (e) {
                console.error(e);
                checklistContainer.innerHTML = '<div class="col-span-2 text-orange-600 bg-orange-50 p-3 rounded-lg text-sm text-center">Template otomatis tidak tersedia. Lakukan cek fisik manual.</div>';
            }
        }

        function closeInspectionModal() {
            const modal = document.getElementById('inspectionModal');
            const content = document.getElementById('modalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 200);
        }
    </script>
</body>

</html>