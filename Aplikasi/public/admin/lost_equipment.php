<?php
/**
 * Lost Equipment Management (Corrected UI)
 * SarprasONE - Admin Panel
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

requireAdmin();
$pageTitle = 'Barang Hilang';
$equipmentModel = new Equipment();

// Handle Mark as Lost
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark_lost') {
        $id = $_POST['id'];
        $notes = sanitize($_POST['notes']);

        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE equipment SET current_condition = 'hilang', notes = CONCAT(COALESCE(notes, ''), '\nDilaporkan hilang: ', ?), lost_at = NOW(), compensation_status = 'pending' WHERE id = ?");
            $stmt->execute([$notes . ' [' . date('Y-m-d H:i') . ']', $id]);

            logActivity(getCurrentUserId(), 'EQUIPMENT_LOST', "Menandai equipment ID {$id} sebagai hilang");
            $_SESSION['success'] = 'Equipment berhasil ditandai sebagai hilang';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Gagal menandai equipment: ' . $e->getMessage();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($_POST['action'] === 'mark_found') {
        $id = $_POST['id'];
        $new_condition = $_POST['new_condition'];

        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE equipment SET current_condition = ?, notes = CONCAT(COALESCE(notes, ''), '\nDitemukan kembali: ', ?), lost_at = NULL, compensation_status = NULL WHERE id = ?");
            $stmt->execute([$new_condition, date('Y-m-d H:i'), $id]);

            logActivity(getCurrentUserId(), 'EQUIPMENT_FOUND', "Equipment ID {$id} ditemukan kembali dengan kondisi {$new_condition}");
            $_SESSION['success'] = 'Equipment berhasil ditandai ditemukan';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Gagal update equipment: ' . $e->getMessage();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($_POST['action'] === 'mark_compensated') {
        $id = $_POST['id'];
        $compensation_amount = floatval($_POST['compensation_amount'] ?? 0);
        $compensation_notes = sanitize($_POST['compensation_notes'] ?? '');

        try {
            $db = getDB();
            $stmt = $db->prepare("UPDATE equipment SET compensation_status = 'compensated', compensation_amount = ?, compensation_date = NOW(), notes = CONCAT(COALESCE(notes, ''), '\nGanti rugi: Rp ', ?, ' - ', ?) WHERE id = ?");
            $stmt->execute([$compensation_amount, number_format($compensation_amount, 0, ',', '.'), $compensation_notes, $id]);

            logActivity(getCurrentUserId(), 'EQUIPMENT_COMPENSATED', "Equipment ID {$id} telah diganti rugi sebesar Rp " . number_format($compensation_amount, 0, ',', '.'));
            $_SESSION['success'] = 'Konfirmasi ganti rugi berhasil dicatat';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Gagal mencatat ganti rugi: ' . $e->getMessage();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}


// Fetch all lost equipment
// Fetch all lost equipment with Borrower details
$db = getDB();
$sql = "SELECT e.*, c.name as category_name, 
               u.full_name as borrower_name, u.role as borrower_role, u.profile_photo as borrower_photo
        FROM equipment e 
        LEFT JOIN categories c ON e.category_id = c.id 
        LEFT JOIN borrowings b ON e.id = b.equipment_id AND b.status IN ('active', 'approved')
        LEFT JOIN users u ON b.user_id = u.id
        WHERE e.current_condition = 'hilang' 
        ORDER BY e.updated_at DESC";
$stmt = $db->query($sql);
$lostItems = $stmt->fetchAll();

// Get total lost items count
$totalLost = count($lostItems);

// Fetch active equipment for the report modal
$stmt = $db->query("SELECT id, code, name, location, image FROM equipment WHERE current_condition != 'hilang' AND deleted_at IS NULL ORDER BY name ASC");
$activeItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <style>
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 24px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>

<body class="bg-background-light font-display text-[#181410] overflow-hidden h-screen flex">

    <?php include __DIR__ . '/../../src/views/layouts/modern_admin_sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <div class="flex items-center flex-1 gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-900" id="mobile-menu-btn">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-red-500 text-3xl">error</span>
                    <div>
                        <h2 class="text-xl font-bold text-[#181410]">Barang Hilang</h2>
                        <p class="text-xs text-gray-500 hidden md:block">Lacak dan kelola inventaris yang dilaporkan
                            hilang</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="hidden md:block text-right mr-2">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Total Kehilangan</div>
                    <div class="text-2xl font-bold text-red-600"><?php echo $totalLost; ?> <span
                            class="text-sm font-normal text-gray-400">Item</span></div>
                </div>
                <button onclick="showLostModal()"
                    class="bg-red-500 hover:bg-red-600 text-white text-sm font-bold py-2 px-4 rounded-lg shadow-sm flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">report_problem</span>
                    Lapor Hilang
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto">

                <?php if (isset($_SESSION['success'])): ?>
                    <div
                        class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-green-600">check_circle</span>
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div
                        class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-red-600">error</span>
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Search Filter -->
                <div
                    class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
                    <div class="relative w-full md:w-96">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">search</span>
                        <input type="text" id="searchInput" placeholder="Cari barang hilang (kode, nama, lokasi)..."
                            class="pl-10 pr-4 py-2.5 w-full rounded-lg border-gray-200 focus:border-primary focus:ring-primary bg-gray-50 focus:bg-white transition-all text-sm">
                    </div>
                    <div class="flex items-center gap-2 text-sm text-gray-500">
                        <span class="material-symbols-outlined text-gray-400 text-[18px]">info</span>
                        <span>Data diurutkan berdasarkan tanggal terbaru</span>
                    </div>
                </div>

                <!-- Content -->
                <?php if (empty($lostItems)): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-16 text-center">
                        <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-6">
                            <span class="material-symbols-outlined text-green-500 text-5xl">inventory_2</span>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Semua Aman!</h3>
                        <p class="text-gray-500 max-w-sm mx-auto">Tidak ada barang yang dilaporkan hilang saat ini.
                            Inventaris dalam kondisi baik dan terkendali.</p>
                    </div>
                <?php else: ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full" id="lostTable">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                                            Barang & Lokasi</th>
                                        <th
                                            class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                                            Peminjam / Pelapor</th>
                                        <th
                                            class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                                            Keterangan</th>
                                        <th
                                            class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                                            Status Ganti Rugi</th>
                                        <th
                                            class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                                            Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($lostItems as $item): ?>
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center gap-3">
                                                    <div
                                                        class="size-10 shrink-0 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 flex items-center justify-center">
                                                        <?php if ($item['image']): ?>
                                                            <img class="w-full h-full object-cover"
                                                                src="<?php echo getFileUrl($item['image']); ?>" alt="">
                                                        <?php else: ?>
                                                            <span class="material-symbols-outlined text-gray-400">image</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <div class="font-bold text-gray-900 text-sm">
                                                            <?php echo htmlspecialchars($item['name']); ?>
                                                        </div>
                                                        <div
                                                            class="text-xs text-gray-500 font-mono bg-gray-100 px-1.5 py-0.5 rounded inline-block mt-0.5">
                                                            <?php echo htmlspecialchars($item['code']); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="mt-2 text-xs text-gray-500 flex items-center gap-2">
                                                    <div class="flex items-center gap-1">
                                                        <span
                                                            class="material-symbols-outlined text-gray-400 text-[14px]">category</span>
                                                        <?php echo htmlspecialchars($item['category_name'] ?? '-'); ?>
                                                    </div>
                                                    <span class="text-gray-300">|</span>
                                                    <div class="flex items-center gap-1">
                                                        <span
                                                            class="material-symbols-outlined text-gray-400 text-[14px]">location_on</span>
                                                        <?php echo htmlspecialchars($item['location']); ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($item['borrower_name']): ?>
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-8 h-8 rounded-full bg-gray-200 overflow-hidden flex-shrink-0">
                                                            <?php if (!empty($item['borrower_photo'])): ?>
                                                                <img src="<?php echo getFileUrl($item['borrower_photo']); ?>"
                                                                    alt="Profile" class="w-full h-full object-cover">
                                                            <?php else: ?>
                                                                <span
                                                                    class="material-symbols-outlined text-gray-400 text-lg w-full h-full flex items-center justify-center">person</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-bold text-gray-900">
                                                                <?php echo htmlspecialchars($item['borrower_name']); ?>
                                                            </div>
                                                            <div class="text-xs text-gray-500 capitalize">
                                                                <?php echo htmlspecialchars($item['borrower_role'] ?? 'User'); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="flex items-center gap-2 text-gray-500">
                                                        <span class="material-symbols-outlined text-[18px]">warehouse</span>
                                                        <span class="text-sm">Gudang / Tidak Diketahui</span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-600 max-w-xs break-words">
                                                    <?php
                                                    $notes = $item['notes'];
                                                    if (preg_match('/Dilaporkan hilang: (.*?)(\[|$)/s', $notes, $matches)) {
                                                        echo '<span class="italic text-red-600">"' . htmlspecialchars(trim($matches[1])) . '"</span>';
                                                    } else {
                                                        echo htmlspecialchars($notes ?: 'Tidak ada keterangan');
                                                    }
                                                    ?>
                                                </div>
                                                <div class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                                                    <?php echo date('d M Y, H:i', strtotime($item['updated_at'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $compensationStatus = $item['compensation_status'] ?? 'pending';
                                                if ($compensationStatus === 'compensated'):
                                                    ?>
                                                    <span
                                                        class="bg-green-100 text-green-700 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1 w-fit">
                                                        <span class="material-symbols-outlined text-[14px]">check_circle</span>
                                                        Sudah Ganti Rugi
                                                    </span>
                                                    <?php if ($item['compensation_amount']): ?>
                                                        <div class="text-xs text-gray-500 mt-1">
                                                            Rp <?php echo number_format($item['compensation_amount'], 0, ',', '.'); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span
                                                        class="bg-yellow-100 text-yellow-700 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1 w-fit">
                                                        <span class="material-symbols-outlined text-[14px]">schedule</span> Belum
                                                        Ganti Rugi
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                                <div class="flex gap-2 justify-end">
                                                    <?php if ($compensationStatus !== 'compensated'): ?>
                                                        <button
                                                            onclick="showCompensationModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')"
                                                            class="bg-orange-50 hover:bg-orange-100 text-orange-600 hover:text-orange-700 text-xs font-bold py-2 px-3 rounded-lg transition-colors inline-flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-[16px]">payments</span>
                                                            Konfirmasi Ganti Rugi
                                                        </button>
                                                    <?php endif; ?>
                                                    <button
                                                        onclick="showFoundModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')"
                                                        class="bg-green-50 hover:bg-green-100 text-green-600 hover:text-green-700 text-xs font-bold py-2 px-3 rounded-lg transition-colors inline-flex items-center gap-1">
                                                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                                        Ditemukan
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Report Lost Modal -->
    <div id="lostModal"
        class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all opacity-0">
        <div class="bg-white rounded-xl max-w-lg w-full shadow-2xl transform scale-95 transition-all"
            id="lostModalContent">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50 rounded-t-xl">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Lapor Barang Hilang</h3>
                    <p class="text-xs text-gray-500">Laporkan barang yang hilang dari inventaris</p>
                </div>
                <button onclick="hideLostModal()"
                    class="text-gray-400 hover:text-gray-600 bg-white hover:bg-gray-200 p-1.5 rounded-lg transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form method="POST" class="p-6">
                <input type="hidden" name="action" value="mark_lost">

                <div class="mb-5 relative">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Cari Barang *</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">search</span>
                        <input type="text" id="itemSearch" placeholder="Ketik nama atau kode barang..."
                            class="w-full pl-10 pr-4 py-2.5 rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 transition-all text-sm"
                            autocomplete="off">
                    </div>

                    <div id="searchResults"
                        class="hidden absolute w-full bg-white mt-1 rounded-lg shadow-xl border border-gray-100 max-h-60 overflow-y-auto z-10">
                        <!-- Items populated by JS -->
                    </div>

                    <input type="hidden" name="id" id="selectedItemId" required>
                    <div id="selectedItemDisplay"
                        class="hidden mt-3 p-3 bg-red-50 border border-red-100 rounded-lg flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="bg-white p-1.5 rounded-lg border border-red-100 shadow-sm">
                                <span class="material-symbols-outlined text-red-500">inventory_2</span>
                            </div>
                            <div>
                                <div class="font-bold text-gray-900 text-sm" id="selectedItemName"></div>
                                <div class="text-xs text-gray-500" id="selectedItemCode"></div>
                            </div>
                        </div>
                        <button type="button" onclick="clearSelection()"
                            class="text-xs text-red-600 font-bold hover:underline bg-white px-2 py-1 rounded border border-red-100">Ganti</button>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Kronologi / Keterangan *</label>
                    <textarea name="notes" rows="3" required
                        placeholder="Jelaskan bagaimana dan kapan barang diketahui hilang..."
                        class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 text-sm"></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="hideLostModal()"
                        class="flex-1 px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-lg transition-colors text-sm">
                        Batal
                    </button>
                    <button type="submit" disabled id="submitLostBtn"
                        class="flex-1 px-4 py-2.5 bg-red-600 hover:bg-red-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white font-bold rounded-lg transition-all shadow-sm text-sm">
                        Laporkan Hilang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Compensation Modal -->
    <div id="compensationModal"
        class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all opacity-0">
        <div class="bg-white rounded-xl max-w-md w-full shadow-2xl transform scale-95 transition-all"
            id="compensationModalContent">
            <div class="p-6 border-b border-gray-100 bg-orange-50 rounded-t-xl">
                <div class="flex items-center gap-3 mb-1">
                    <div class="p-2 bg-orange-100 text-orange-600 rounded-full">
                        <span class="material-symbols-outlined">payments</span>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Konfirmasi Ganti Rugi</h3>
                </div>
                <p class="text-xs text-gray-600 mt-1">Konfirmasi bahwa ganti rugi telah diterima</p>
            </div>

            <form method="POST" class="p-6">
                <input type="hidden" name="action" value="mark_compensated">
                <input type="hidden" name="id" id="compensationItemId">

                <div class="mb-4">
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 mb-4">
                        <span class="text-[10px] text-gray-500 uppercase font-bold tracking-wider">Barang</span>
                        <div class="font-bold text-gray-900 text-base" id="compensationItemName"></div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Jumlah Ganti Rugi (Rp) *</label>
                    <input type="number" name="compensation_amount" required min="0" step="1000"
                        class="w-full rounded-lg border-gray-300 focus:border-orange-500 focus:ring-orange-500"
                        placeholder="Contoh: 500000">
                    <p class="text-xs text-gray-500 mt-1">Masukkan nominal ganti rugi yang telah diterima</p>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Catatan (Opsional)</label>
                    <textarea name="compensation_notes" rows="2"
                        class="w-full rounded-lg border-gray-300 focus:border-orange-500 focus:ring-orange-500 text-sm"
                        placeholder="Catatan tambahan mengenai ganti rugi..."></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="hideCompensationModal()"
                        class="flex-1 px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-lg transition-colors text-sm">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-bold rounded-lg transition-all shadow-sm text-sm">
                        Konfirmasi Ganti Rugi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Found Modal -->
    <div id="foundModal"
        class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all opacity-0">
        <div class="bg-white rounded-xl max-w-md w-full shadow-2xl transform scale-95 transition-all"
            id="foundModalContent">
            <div class="p-6 border-b border-gray-100 bg-green-50 rounded-t-xl">
                <div class="flex items-center gap-3 mb-1">
                    <div class="p-2 bg-green-100 text-green-600 rounded-full">
                        <span class="material-symbols-outlined">check_circle</span>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Barang Ditemukan</h3>
                </div>
                <!-- <p class="text-xs text-gray-600 ml-12">Konfirmasi penemuan barang.</p> -->
            </div>

            <form method="POST" class="p-6">
                <input type="hidden" name="action" value="mark_found">
                <input type="hidden" name="id" id="foundItemId">

                <div class="mb-6">
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 mb-4">
                        <span class="text-[10px] text-gray-500 uppercase font-bold tracking-wider">Barang</span>
                        <div class="font-bold text-gray-900 text-base" id="foundItemName"></div>
                    </div>

                    <label class="block text-sm font-bold text-gray-700 mb-3">Kondisi Saat Ditemukan *</label>
                    <div class="space-y-2">
                        <label
                            class="flex items-center gap-3 p-3 border border-gray-200 rounded-lg cursor-pointer hover:border-green-500 hover:bg-green-50 transition-all group">
                            <input type="radio" name="new_condition" value="baik"
                                class="text-green-600 focus:ring-green-500" checked>
                            <span class="flex-1 font-medium text-sm group-hover:text-green-700">Baik (Layak
                                Pakai)</span>
                            <span class="material-symbols-outlined text-green-500 text-[20px]">thumb_up</span>
                        </label>
                        <label
                            class="flex items-center gap-3 p-3 border border-gray-200 rounded-lg cursor-pointer hover:border-yellow-500 hover:bg-yellow-50 transition-all group">
                            <input type="radio" name="new_condition" value="rusak_ringan"
                                class="text-yellow-600 focus:ring-yellow-500">
                            <span class="flex-1 font-medium text-sm group-hover:text-yellow-700">Rusak Ringan</span>
                            <span class="material-symbols-outlined text-yellow-500 text-[20px]">build</span>
                        </label>
                        <label
                            class="flex items-center gap-3 p-3 border border-gray-200 rounded-lg cursor-pointer hover:border-red-500 hover:bg-red-50 transition-all group">
                            <input type="radio" name="new_condition" value="rusak_berat"
                                class="text-red-600 focus:ring-red-500">
                            <span class="flex-1 font-medium text-sm group-hover:text-red-700">Rusak Berat</span>
                            <span class="material-symbols-outlined text-red-500 text-[20px]">delete</span>
                        </label>
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="hideFoundModal()"
                        class="flex-1 px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-lg transition-colors text-sm">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition-all shadow-sm text-sm">
                        Konfirmasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Data needed for JS search -->
    <script>
        const activeItems = <?php echo json_encode($activeItems); ?>;
    </script>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }

        // Search functionality for Table
        const searchInput = document.getElementById('searchInput');
        const lostTable = document.getElementById('lostTable');
        if (searchInput && lostTable) {
            searchInput.addEventListener('keyup', function () {
                const filter = this.value.toLowerCase();
                const rows = lostTable.getElementsByTagName('tr');

                // Start from 1 to skip header
                for (let i = 1; i < rows.length; i++) {
                    const row = rows[i];
                    const text = row.textContent || row.innerText;
                    if (text.toLowerCase().indexOf(filter) > -1) {
                        row.style.display = "";
                    } else {
                        row.style.display = "none";
                    }
                }
            });
        }

        // --- LOST MODAL LOGIC ---
        const lostModal = document.getElementById('lostModal');
        const lostModalContent = document.getElementById('lostModalContent');

        function showLostModal() {
            lostModal.classList.remove('hidden');
            setTimeout(() => {
                lostModal.classList.remove('opacity-0');
                lostModalContent.classList.remove('scale-95');
                lostModalContent.classList.add('scale-100');
            }, 10);
            document.getElementById('itemSearch').focus();
        }

        function hideLostModal() {
            lostModal.classList.add('opacity-0');
            lostModalContent.classList.remove('scale-100');
            lostModalContent.classList.add('scale-95');
            setTimeout(() => {
                lostModal.classList.add('hidden');
            }, 300);

            // Reset form
            document.querySelector('#lostModal form').reset();
            clearSelection();
        }

        // Custom Item Search Logic
        const itemSearch = document.getElementById('itemSearch');
        const searchResults = document.getElementById('searchResults');

        if (itemSearch) {
            itemSearch.addEventListener('input', function () {
                const query = this.value.toLowerCase().trim();
                if (query.length < 2) {
                    searchResults.classList.add('hidden');
                    return;
                }

                // Filter active items
                const results = activeItems.filter(item =>
                    item.name.toLowerCase().includes(query) ||
                    item.code.toLowerCase().includes(query)
                ).slice(0, 10); // Limit to 10

                displaySearchResults(results);
            });

            // Hide dropdown when clicking outside
            document.addEventListener('click', function (e) {
                if (!itemSearch.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.classList.add('hidden');
                }
            });
        }

        function displaySearchResults(results) {
            searchResults.innerHTML = '';
            if (results.length === 0) {
                searchResults.innerHTML = '<div class="p-3 text-sm text-gray-500 text-center">Tidak ada barang ditemukan</div>';
                searchResults.classList.remove('hidden');
                return;
            }

            results.forEach(item => {
                const div = document.createElement('div');
                div.className = 'p-3 hover:bg-gray-50 cursor-pointer border-b border-gray-50 last:border-0 flex justify-between items-center transition-colors';
                div.innerHTML = `
                    <div>
                        <div class="font-bold text-gray-800 text-sm">${item.name}</div>
                        <div class="text-xs text-gray-500 font-mono">${item.code}</div>
                    </div>
                    <div class="text-xs bg-gray-100 px-2 py-1 rounded text-gray-600">${item.location}</div>
                `;
                div.onclick = () => selectItem(item);
                searchResults.appendChild(div);
            });

            searchResults.classList.remove('hidden');
        }

        function selectItem(item) {
            document.getElementById('selectedItemId').value = item.id;
            document.getElementById('selectedItemName').textContent = item.name;
            document.getElementById('selectedItemCode').textContent = item.code;

            document.getElementById('itemSearch').classList.add('hidden');
            document.getElementById('searchResults').classList.add('hidden');
            document.getElementById('selectedItemDisplay').classList.remove('hidden');

            document.getElementById('submitLostBtn').disabled = false;
        }

        function clearSelection() {
            document.getElementById('selectedItemId').value = '';
            document.getElementById('itemSearch').value = '';
            document.getElementById('itemSearch').classList.remove('hidden');
            document.getElementById('selectedItemDisplay').classList.add('hidden');
            document.getElementById('submitLostBtn').disabled = true;
            document.getElementById('itemSearch').focus();
        }

        // --- FOUND MODAL LOGIC ---
        const foundModal = document.getElementById('foundModal');
        const foundModalContent = document.getElementById('foundModalContent');

        function showFoundModal(id, name) {
            document.getElementById('foundItemId').value = id;
            document.getElementById('foundItemName').textContent = name;

            foundModal.classList.remove('hidden');
            setTimeout(() => {
                foundModal.classList.remove('opacity-0');
                foundModalContent.classList.remove('scale-95');
                foundModalContent.classList.add('scale-100');
            }, 10);
        }

        function hideFoundModal() {
            foundModal.classList.add('opacity-0');
            foundModalContent.classList.remove('scale-100');
            foundModalContent.classList.add('scale-95');
            setTimeout(() => {
                foundModal.classList.add('hidden');
            }, 300);
        }

        // --- COMPENSATION MODAL LOGIC ---
        const compensationModal = document.getElementById('compensationModal');
        const compensationModalContent = document.getElementById('compensationModalContent');

        function showCompensationModal(id, name) {
            document.getElementById('compensationItemId').value = id;
            document.getElementById('compensationItemName').textContent = name;

            compensationModal.classList.remove('hidden');
            setTimeout(() => {
                compensationModal.classList.remove('opacity-0');
                compensationModalContent.classList.remove('scale-95');
                compensationModalContent.classList.add('scale-100');
            }, 10);
        }

        function hideCompensationModal() {
            compensationModal.classList.add('opacity-0');
            compensationModalContent.classList.remove('scale-100');
            compensationModalContent.classList.add('scale-95');
            setTimeout(() => {
                compensationModal.classList.add('hidden');
            }, 300);
        }

        // Close modals on outside click
        window.onclick = function (event) {
            if (event.target == lostModal) {
                hideLostModal();
            }
            if (event.target == foundModal) {
                hideFoundModal();
            }
            if (event.target == compensationModal) {
                hideCompensationModal();
            }
        }
    </script>
</body>

</html>