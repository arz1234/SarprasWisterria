<?php
/**
 * User - Browse & Borrow Equipment
 * SarprasONE - Haori Theme
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Equipment.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';
require_once __DIR__ . '/../../src/models/Category.php';
require_once __DIR__ . '/../../src/models/Consumable.php';

requireLogin();
$pageTitle = 'Cari Sarpras';
$equipmentModel = new Equipment();
$borrowingModel = new Borrowing();
$categoryModel = new Category();
$consumableModel = new Consumable();

// Handle borrow/usage request
$newBorrowingId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrow_equipment'])) {
    $equipType = $_POST['equipment_type'] ?? 'asset';

    // LOGIC: Consumable Request (Barang Habis Pakai)
    if ($equipType === 'consumable') {
        // Validate Role: Only Teacher/Admin allowed
        if (in_array($_SESSION['role'], ['user', 'siswa', 'student'])) {
            $_SESSION['error'] = 'Maaf, siswa tidak diperbolehkan mengajukan permintaan Barang Habis Pakai. Silakan hubungi Guru atau Petugas.';
        } else {
            // Process Consumable Request
            $result = $consumableModel->requestUsage([
                'user_id' => getCurrentUserId(),
                'equipment_id' => $_POST['equipment_id'],
                'quantity_used' => $_POST['quantity'],
                'purpose' => sanitize($_POST['purpose']),
                'usage_date' => $_POST['borrow_date'] // Use borrow_date as request date
            ]);

            if ($result['success']) {
                $_SESSION['success'] = $result['message'];
                // Consumables don't generate QR codes for borrowing in the same way, or maybe they do? 
                // Logic user: "sistem qE nya jika mau meminjam". 
                // Assuming we just show success for now.
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
    }
    // LOGIC: Asset Borrowing (Barang Pinjam)
    else {
        $result = $borrowingModel->create([
            'equipment_id' => $_POST['equipment_id'],
            'quantity' => $_POST['quantity'],
            'borrow_date' => $_POST['borrow_date'],
            'estimated_return_date' => $_POST['estimated_return_date'],
            'purpose' => sanitize($_POST['purpose'])
        ]);

        if ($result['success'] && isset($result['id'])) {
            $newBorrowingId = $result['id'];
            $_SESSION['show_qr_modal'] = $newBorrowingId;
            $_SESSION['success'] = $result['message'];
        } else {
            $_SESSION['error'] = $result['message'];
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Check if we need to show QR modal
$showQRModal = false;
$borrowingForQR = null;
if (isset($_SESSION['show_qr_modal'])) {
    $showQRModal = true;
    $newBorrowingId = $_SESSION['show_qr_modal'];
    $borrowingForQR = $borrowingModel->findById($newBorrowingId);
    unset($_SESSION['show_qr_modal']);
}

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Build filters array
$filters = [];
if ($search) {
    $filters['search'] = $search;
}

// Convert category name to category ID if provided
if ($category_filter) {
    $categories = $categoryModel->getAll();
    foreach ($categories as $cat) {
        if ($cat['name'] === $category_filter) {
            $filters['category_id'] = $cat['id'];
            break;
        }
    }
}

// Fetch available equipment with filters
$available = $equipmentModel->getAvailable($filters);
$categories = $categoryModel->getAll();

// Get user info
$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'user';
$role_display = $user_role === 'user' ? 'Pengguna' : ucfirst($user_role);
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras Corps</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#f20d0d",
                        "primary-dark": "#c00a0a",
                        "secondary": "#FFB100",
                        "background-dark": "#181111",
                        "surface-dark": "#2a1b1b",
                        "surface-darker": "#110808",
                    },
                    fontFamily: { "display": ["Spline Sans", "sans-serif"] },
                    backgroundImage: {
                        'seigaiha': "url(\"data:image/svg+xml,%3Csvg width='20' height='12' viewBox='0 0 20 12' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M9.8 12c0-5.52-4.48-10-10-10C-.2 2-.4 2-.6 2.02c.2-2.9 2.6-5.23 5.6-5.23 3.1 0 5.6 2.52 5.6 5.62 0 .76-.16 1.48-.44 2.14a5.57 5.57 0 0 1 4.84-2.14c3.1 0 5.6 2.52 5.6 5.62 0 1.25-.43 2.42-1.16 3.36a9.93 9.93 0 0 0-9.64.6zM9.8 2.2A4.77 4.77 0 0 0 .2 2C.2 4.63 2.34 6.78 5 6.78c2.65 0 4.8-2.14 4.8-4.78zm0 9.8c-2.43 0-4.63-.9-6.3-2.38-.4-.36-.78-.75-1.12-1.18.96 2.1 3.1 3.56 5.58 3.56h3.68zM20 12c0-4.68-3.14-8.63-7.43-9.65a4.77 4.77 0 0 0 4.23 2.85c2.65 0 4.8 2.15 4.8 4.8 0 .7-.16 1.37-.44 1.98zM.2 2c0 .1.02.2.02.3A9.9 9.9 0 0 0 9.8 12h.4a9.94 9.94 0 0 0 9.2-6.02A5.6 5.6 0 0 1 25 11.6c0 3.1-2.5 5.62-5.6 5.62a5.57 5.57 0 0 1-4.84-2.14 5.6 5.6 0 0 1-5.6-5.62c0-1.72.78-3.27 2-4.34A9.95 9.95 0 0 0 .2 2z' fill='%23392828' fill-opacity='0.2' fill-rule='evenodd'/%3E%3C/svg%3E\")",
                    },
                },
            },
        }
    </script>
</head>

<body class="font-display bg-background-dark text-white antialiased overflow-x-hidden">
    <div class="relative flex min-h-screen w-full flex-col">
        <div class="fixed inset-0 pointer-events-none z-0 bg-seigaiha opacity-100"></div>
        <div class="relative z-10 flex h-full flex-col">
            <!-- Navbar -->
            <?php include 'components/navbar.php'; ?>

            <main class="flex-1 flex justify-center py-6 px-4 md:px-8 lg:px-12">
                <div class="layout-content-container flex flex-col max-w-[1200px] flex-1 gap-8">
                    <!-- Hero Section with Search -->
                    <div
                        class="relative overflow-hidden rounded-2xl border border-[#392828] shadow-2xl bg-surface-dark group min-h-[320px]">
                        <div
                            class="absolute inset-0 bg-gradient-to-r from-black via-black/80 to-transparent z-10 pointer-events-none">
                        </div>
                        <div class="absolute inset-0 z-0">
                            <img src="https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920"
                                alt="Hero Background"
                                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                        </div>
                        <div class="relative z-20 flex flex-col justify-center px-6 md:px-12 py-10 min-h-[320px]">
                            <div class="flex flex-col gap-3 text-left max-w-2xl">
                                <h1
                                    class="text-white text-3xl md:text-5xl font-black leading-tight tracking-[-0.033em] drop-shadow-lg">
                                    Cari <span
                                        class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-orange-500">Sarpras</span>
                                </h1>
                                <h2
                                    class="text-gray-300 text-base md:text-lg font-normal leading-relaxed max-w-lg drop-shadow-md">
                                    Temukan dan pinjam peralatan yang Anda butuhkan
                                </h2>
                            </div>
                            <!-- Search Box -->
                            <div class="w-full max-w-[720px] z-10 mt-6">
                                <form action="" method="GET" class="relative flex w-full flex-col shadow-lg rounded-xl">
                                    <div
                                        class="flex w-full items-stretch rounded-xl bg-surface-darker/80 backdrop-blur-md overflow-hidden border border-[#392828]">
                                        <div class="flex items-center justify-center pl-4 pr-2 text-gray-400">
                                            <span class="material-symbols-outlined">search</span>
                                        </div>
                                        <input name="search"
                                            class="flex w-full min-w-0 flex-1 bg-transparent px-2 py-3 text-white placeholder:text-gray-500 focus:outline-0 text-base font-medium border-r border-[#392828]"
                                            placeholder="Cari peralatan..."
                                            value="<?php echo htmlspecialchars($search); ?>" />
                                        <select name="category"
                                            class="bg-transparent px-4 py-3 text-white focus:outline-0 text-sm font-medium border-r border-[#392828]">
                                            <option value="">Semua Kategori</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['name']; ?>" <?php echo $category_filter == $cat['name'] ? 'selected' : ''; ?>
                                                    class="bg-surface-dark">
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="p-1.5">
                                            <button type="submit"
                                                class="flex h-full items-center justify-center rounded-lg bg-primary px-6 text-white text-sm font-bold shadow-md hover:bg-primary-dark transition-colors">
                                                Cari
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Alert Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div
                            class="p-4 bg-green-900/20 border border-green-900/50 rounded-lg text-green-400 text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?php echo htmlspecialchars($_SESSION['success']);
                            unset($_SESSION['success']); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div
                            class="p-4 bg-red-900/20 border border-red-900/50 rounded-lg text-red-400 text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">error</span>
                            <span><?php echo htmlspecialchars($_SESSION['error']);
                            unset($_SESSION['error']); ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Equipment Grid -->
                    <div class="flex flex-col gap-6">
                        <div class="flex items-center justify-between px-2">
                            <h2 class="text-white text-2xl font-bold flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary">inventory_2</span>
                                Peralatan Tersedia
                            </h2>
                            <span class="text-sm text-gray-400"><?php echo count($available); ?> peralatan
                                ditemukan</span>
                        </div>

                        <?php if (empty($available)): ?>
                            <div class="bg-surface-dark border border-[#392828] rounded-xl p-12 text-center">
                                <span class="material-symbols-outlined text-6xl text-gray-600 mb-4 block">inventory_2</span>
                                <h3 class="text-xl font-bold text-white mb-2">Tidak ada peralatan tersedia</h3>
                                <p class="text-gray-400">Coba ubah filter pencarian Anda</p>
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                <?php foreach ($available as $item): ?>
                                    <div
                                        class="bg-surface-dark border border-[#392828] rounded-xl overflow-hidden hover:border-primary/30 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-primary/10 group">
                                        <div class="relative h-48 overflow-hidden">
                                            <?php if ($item['image']): ?>
                                                <img src="<?php echo getFileUrl($item['image']); ?>"
                                                    alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                            <?php else: ?>
                                                <div class="w-full h-full bg-surface-darker flex items-center justify-center">
                                                    <span
                                                        class="material-symbols-outlined text-6xl text-gray-600">inventory_2</span>
                                                </div>
                                            <?php endif; ?>
                                            <span
                                                class="absolute top-3 right-3 px-3 py-1 bg-green-900/30 text-green-400 text-xs font-bold rounded-full border border-green-900/50">
                                                <?php echo $item['available_stock']; ?> Tersedia
                                            </span>
                                        </div>
                                        <div class="p-6">
                                            <div class="text-primary text-sm font-bold mb-2">
                                                <?php echo htmlspecialchars($item['category_name']); ?>
                                            </div>
                                            <h3 class="text-white text-xl font-bold mb-2 line-clamp-1">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </h3>
                                            <p class="text-gray-400 text-sm mb-4">
                                                Kode: <?php echo htmlspecialchars($item['display_code']); ?>
                                            </p>
                                            <div class="flex items-center justify-between pt-4 border-t border-[#392828] mb-4">
                                                <div class="flex items-center gap-2 text-gray-400 text-sm">
                                                    <span class="material-symbols-outlined text-lg">location_on</span>
                                                    <span><?php echo htmlspecialchars($item['location']); ?></span>
                                                </div>
                                                <div class="text-primary font-bold text-sm">
                                                    <span class="material-symbols-outlined text-sm">inventory</span>
                                                    <?php echo $item['stock']; ?> Unit
                                                </div>
                                            </div>
                                            <!-- Condition Badge -->
                                            <div class="mb-4">
                                                <?php echo getConditionBadge($item['current_condition']); ?>
                                            </div>
                                            <!-- Dual Mode Buttons -->
                                            <div class="flex gap-2">
                                                <button
                                                    onclick="addToCart(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>', <?php echo $item['available_stock']; ?>)"
                                                    class="flex-1 flex items-center justify-center gap-2 rounded-lg bg-surface-darker border-2 border-primary/30 py-3 text-primary text-sm font-bold hover:bg-primary/10 transition-all">
                                                    <span class="material-symbols-outlined text-sm">add_shopping_cart</span>
                                                    <span>Tambah ke Cart</span>
                                                </button>
                                                <button
                                                    onclick="showBorrowForm(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>', <?php echo $item['available_stock']; ?>, '<?php echo $item['equipment_type'] ?? 'asset'; ?>')"
                                                    class="flex-1 flex items-center justify-center gap-2 rounded-lg bg-primary py-3 text-white text-sm font-bold shadow-[0_0_15px_rgba(242,13,13,0.3)] hover:bg-primary-dark hover:shadow-[0_0_25px_rgba(242,13,13,0.5)] transition-all">
                                                    <span
                                                        class="material-symbols-outlined text-sm"><?php echo ($item['equipment_type'] ?? 'asset') === 'consumable' ? 'inventory' : 'shopping_bag'; ?></span>
                                                    <span><?php echo ($item['equipment_type'] ?? 'asset') === 'consumable' ? 'Minta Barang' : 'Pinjam Langsung'; ?></span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>

            <!-- Footer -->
            <footer class="bg-surface-darker border-t border-[#392828] py-8 px-4 md:px-8 lg:px-12 mt-auto">
                <div class="max-w-[1200px] mx-auto text-center">
                    <div class="flex items-center justify-center gap-2 mb-4">
                        <span class="material-symbols-outlined text-primary text-2xl"
                            style="font-variation-settings: 'FILL' 1, 'wght' 700;">local_fire_department</span>
                        <h3 class="text-lg font-bold">Sarpras Wisteria</h3>
                    </div>
                    <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Sarpras Corps. All rights reserved.</p>
                </div>
            </footer>
        </div>
    </div>

    <!-- Borrow Modal (Per-Unit Selection) -->
    <div id="borrowModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div
            class="bg-surface-dark border border-[#392828] rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden flex flex-col">
            <div class="p-6 border-b border-[#392828]">
                <h3 class="text-2xl font-bold text-white">Pilih Unit untuk Dipinjam</h3>
                <p class="text-sm text-gray-400 mt-1" id="equipmentName"></p>
            </div>
            <div class="flex-1 overflow-y-auto p-6">
                <form method="POST" id="borrowForm">
                    <input type="hidden" name="borrow_equipment" value="1">
                    <input type="hidden" name="equipment_id" id="equipmentId">
                    <input type="hidden" name="equipment_type" id="equipmentType">
                    <input type="hidden" name="selected_units" id="selectedUnitsInput">

                    <div class="space-y-4">
                        <!-- Debug Info Panel -->
                        <div id="debugInfoPanel"
                            class="bg-blue-900/20 border border-blue-900/50 rounded-lg p-3 text-sm hidden">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="font-bold text-blue-400 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">bug_report</span>
                                    Debug Info
                                </h4>
                                <button onclick="document.getElementById('debugInfoPanel').classList.add('hidden')"
                                    class="text-gray-400 hover:text-white">
                                    <span class="material-symbols-outlined text-sm">close</span>
                                </button>
                            </div>
                            <div id="debugInfoContent" class="text-blue-300 space-y-1 font-mono text-xs"></div>
                        </div>

                        <!-- Filter & Sort Controls -->
                        <div id="unitsFilterPanel" class="bg-surface-darker border border-[#392828] rounded-lg p-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <label class="text-sm font-semibold text-white">Filter Kondisi:</label>
                                    <select id="conditionFilter" onchange="filterUnits()"
                                        class="px-3 py-2 bg-surface-dark border border-[#392828] rounded-lg text-white text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                                        <option value="all">Semua Kondisi</option>
                                        <option value="baik" selected>✅ Baik</option>
                                        <option value="rusak_ringan">⚠️ Rusak Ringan</option>
                                        <option value="rusak_berat">❌ Rusak Berat</option>
                                    </select>

                                    <!-- Debug Toggle -->
                                    <label class="flex items-center gap-2 text-xs text-gray-400 cursor-pointer">
                                        <input type="checkbox" id="showAllUnitsToggle" onchange="toggleShowAllUnits()"
                                            class="w-4 h-4 rounded border-gray-600 text-yellow-500 focus:ring-yellow-500">
                                        <span>Tampilkan semua unit (termasuk non-available)</span>
                                    </label>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm text-gray-400">Unit dipilih:</span>
                                    <span id="selectedCount"
                                        class="px-3 py-1 bg-primary/20 text-primary rounded-full text-sm font-bold">0</span>
                                </div>
                            </div>
                        </div>

                        <!-- Consumable Quantity Input (Visible only for Consumables) -->
                        <div id="consumableInputContainer"
                            class="hidden bg-surface-darker border border-[#392828] rounded-lg p-6 mb-4">
                            <label class="block text-sm font-semibold text-white mb-2">Jumlah Permintaan *</label>
                            <div class="flex items-center gap-4">
                                <input type="number" id="consumableQuantity" min="1" value="1"
                                    class="w-32 px-4 py-3 border border-[#392828] rounded-lg bg-surface-dark text-white focus:outline-none focus:ring-2 focus:ring-primary text-center font-bold text-lg">
                                <div class="text-sm">
                                    <p class="text-gray-400">Total Stok Tersedia</p>
                                    <p class="text-xl font-bold text-primary" id="consumableStockDisplay">0</p>
                                </div>
                            </div>
                            <p class="text-xs text-gray-400 mt-2">Masukkan jumlah barang habis pakai yang akan diminta.
                            </p>
                        </div>

                        <!-- Final Quantity Hidden Input -->
                        <input type="hidden" name="quantity" id="finalQuantity">

                        <!-- Units List -->
                        <div id="unitsListContainer" class="space-y-3">
                            <div class="text-center py-12 text-gray-400">
                                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4">
                                </div>
                                <p>Memuat daftar unit...</p>
                            </div>
                        </div>

                        <!-- Form Fields -->
                        <div class="border-t border-[#392828] pt-6 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-white mb-2">Tanggal Pinjam *</label>
                                    <input type="date" name="borrow_date" required min="<?php echo date('Y-m-d'); ?>"
                                        value="<?php echo date('Y-m-d'); ?>"
                                        class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                </div>
                                <div id="returnDateFieldWrapper">
                                    <label class="block text-sm font-semibold text-white mb-2">Estimasi Tanggal Kembali
                                        *</label>
                                    <input type="date" name="estimated_return_date" id="estimatedReturnDateInput"
                                        required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                        value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>"
                                        class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-white mb-2">Tujuan Peminjaman *</label>
                                <textarea name="purpose" required
                                    placeholder="Jelaskan untuk apa peralatan ini dipinjam..." rows="3"
                                    class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"></textarea>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="p-6 border-t border-[#392828] flex gap-3 bg-surface-darker">
                <button type="button" onclick="hideBorrowForm()"
                    class="flex-1 px-6 py-3 border-2 border-[#392828] rounded-lg text-gray-300 font-bold hover:bg-surface-dark transition-colors">
                    Batal
                </button>
                <button type="button" onclick="submitBorrowForm()"
                    class="flex-1 px-6 py-3 bg-primary rounded-lg text-white font-bold hover:bg-primary-dark transition-colors">
                    Ajukan Peminjaman
                </button>
            </div>
        </div>
    </div>

    <!-- QR Code Success Modal -->
    <div id="qrSuccessModal"
        class="<?php echo $showQRModal ? '' : 'hidden'; ?> fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-surface-dark border border-[#392828] rounded-2xl max-w-md w-full shadow-2xl">
            <div class="p-6 border-b border-[#392828] flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-white">📝 Pengajuan Peminjaman Terkirim!</h3>
                    <p class="text-sm text-gray-400 mt-1">Menunggu persetujuan admin • Download QR Code Anda</p>
                </div>
                <button onclick="closeQRSuccessModal()" class="text-gray-400 hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-3xl">close</span>
                </button>
            </div>
            <div class="p-6 text-center">
                <?php if ($showQRModal && $borrowingForQR): ?>
                    <div class="bg-surface-darker p-4 rounded-xl border-2 border-primary/30 mb-4">
                        <img id="qrCodeImageSuccess" src="" alt="QR Code" class="w-full max-w-[280px] h-auto mx-auto">
                        <div id="qrLoadingSuccess" class="text-center py-12">
                            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto"></div>
                            <p class="mt-4 text-gray-400">Generating QR Code...</p>
                        </div>

                        <!-- Borrowing Code Display -->
                        <div class="mt-4 text-center border-t border-[#392828] pt-4">
                            <p class="text-xs text-gray-500 mb-1">Kode Peminjaman</p>
                            <p
                                class="text-2xl font-bold text-white font-mono tracking-wider bg-surface-dark px-4 py-2 rounded-lg inline-block">
                                #BRW-<?php echo str_pad($borrowingForQR['id'], 5, '0', STR_PAD_LEFT); ?>
                            </p>
                            <p class="text-xs text-gray-400 mt-2">Catat kode ini untuk tracking peminjaman Anda</p>
                        </div>
                    </div>

                    <?php if (isset($borrowingForQR['is_multi_item_display']) && $borrowingForQR['is_multi_item_display']): ?>
                        <!-- Multi-Item List -->
                        <div class="bg-purple-900/20 border border-purple-900/50 rounded-xl p-4 mb-4 text-left">
                            <h4 class="font-bold text-purple-400 mb-3 flex items-center gap-2">
                                <span class="material-symbols-outlined">inventory_2</span>
                                Daftar Barang yang Dipinjam (<?php echo count($borrowingForQR['items']); ?> items)
                            </h4>
                            <div class="space-y-2 max-h-40 overflow-y-auto">
                                <?php foreach ($borrowingForQR['items'] as $item): ?>
                                    <div class="flex items-center justify-between bg-surface-darker/50 p-2 rounded-lg">
                                        <div class="flex-1">
                                            <p class="text-white text-sm font-semibold">
                                                <?php echo htmlspecialchars($item['equipment_name']); ?>
                                            </p>
                                            <p class="text-gray-400 text-xs">
                                                <?php echo htmlspecialchars($item['equipment_code']); ?>
                                            </p>
                                        </div>
                                        <span class="bg-primary/20 text-primary px-3 py-1 rounded-full text-xs font-bold">
                                            <?php echo $item['quantity']; ?>x
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Single Item Info -->
                        <div class="bg-gray-800/30 border border-gray-700/50 rounded-xl p-3 mb-4 text-left">
                            <p class="text-sm text-gray-400">Barang yang dipinjam:</p>
                            <p class="text-white font-bold">
                                <?php echo htmlspecialchars($borrowingForQR['equipment_name'] ?? 'N/A'); ?>
                            </p>
                            <p class="text-gray-400 text-xs">
                                <?php echo htmlspecialchars($borrowingForQR['equipment_code'] ?? 'N/A'); ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <div class="bg-blue-900/20 border border-blue-900/50 rounded-xl p-4 mb-4 text-left">
                        <h4 class="font-bold text-blue-400 mb-2 flex items-center gap-2">
                            <span class="material-symbols-outlined">info</span>
                            Informasi Penting
                        </h4>
                        <ul class="text-sm text-blue-300 space-y-1.5 ml-6 list-disc">
                            <li>QR Code ini untuk pengembalian barang</li>
                            <li>Download dan simpan QR Code</li>
                            <li>Tunjukkan QR saat mengembalikan barang</li>
                            <li>Admin akan scan QR untuk verifikasi</li>
                            <li>Mohon simpan kode QR ini jangan sampai hilang kalau hilang ada konsekuensinya</li>
                        </ul>
                    </div>
                    <div class="flex gap-3">
                        <button onclick="downloadQRCodeSuccess()"
                            class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-xl transition-colors inline-flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined">download</span>
                            Download QR
                        </button>
                        <button onclick="closeQRSuccessModal()"
                            class="flex-1 bg-surface-darker hover:bg-[#392828] text-gray-300 font-bold py-3 px-6 rounded-xl transition-colors">
                            Tutup
                        </button>
                    </div>
                    <input type="hidden" id="borrowingIdForQR" value="<?php echo $showQRModal ? $newBorrowingId : ''; ?>">
                <?php endif; ?>
            </div>
        </div>
    </div>


    <script>


        // ==========================================
        // PER-UNIT BORROWING FUNCTIONALITY
        // ==========================================
        const userRole = '<?php echo $user_role; ?>'; // Injected from PHP
        const forbiddenRoles = ['user', 'siswa', 'student'];
        let allUnits = [];
        let selectedUnits = [];
        let showAllUnits = false; // Debug mode toggle

        function toggleShowAllUnits() {
            showAllUnits = document.getElementById('showAllUnitsToggle').checked;
            console.log('Show all units mode:', showAllUnits ? 'ON' : 'OFF');
            renderUnits();
        }

        function updateDebugInfo() {
            const debugPanel = document.getElementById('debugInfoPanel');
            const debugContent = document.getElementById('debugInfoContent');

            const availableUnits = allUnits.filter(u => u.status === 'available');
            const borrowedUnits = allUnits.filter(u => u.status === 'borrowed');
            const maintenanceUnits = allUnits.filter(u => u.status === 'maintenance');
            const disposedUnits = allUnits.filter(u => u.status === 'disposed');
            const otherUnits = allUnits.filter(u => !['available', 'borrowed', 'maintenance', 'disposed'].includes(u.status));

            let html = `
                <div>📊 <strong>Total units di database:</strong> ${allUnits.length}</div>
                <div>✅ <strong>Available:</strong> ${availableUnits.length}</div>
                <div>📦 <strong>Borrowed:</strong> ${borrowedUnits.length}</div>
                <div>🔧 <strong>Maintenance:</strong> ${maintenanceUnits.length}</div>
                <div>🗑️ <strong>Disposed:</strong> ${disposedUnits.length}</div>
            `;

            if (otherUnits.length > 0) {
                html += `<div>⚠️ <strong>Status lain:</strong> ${otherUnits.length} (${otherUnits.map(u => u.status || 'NULL').join(', ')})</div>`;
            }

            html += `<div class="mt-2 pt-2 border-t border-blue-900/50">💡 Aktifkan checkbox "Tampilkan semua unit" untuk melihat semua unit termasuk yang sedang dipinjam/maintenance</div>`;

            debugContent.innerHTML = html;
            debugPanel.classList.remove('hidden');
        }

        async function showBorrowForm(id, name, stock, type = 'asset') {
            // Check logic for Consumables
            if (type === 'consumable') {
                if (forbiddenRoles.includes(userRole)) {
                    // Show error toast/alert for students
                    alert('⚠️ AKSES DITOLAK\n\nSiswa tidak diperbolehkan mengajukan permintaan Barang Habis Pakai.\nSilakan hubungi Guru atau Petugas.');
                    return;
                }

                // If allowed (Teacher), Setup form for Consumable
                document.getElementById('returnDateFieldWrapper').style.display = 'none';
                document.getElementById('estimatedReturnDateInput').removeAttribute('required');

                // Show Quantity Input, Hide Units
                document.getElementById('consumableInputContainer').classList.remove('hidden');
                document.getElementById('unitsListContainer').classList.add('hidden');
                document.getElementById('unitsFilterPanel').classList.add('hidden');

                // Set stock info
                document.getElementById('consumableStockDisplay').textContent = stock;
                document.getElementById('consumableQuantity').max = stock;
                document.getElementById('consumableQuantity').value = 1;

                // Change Modal Title
                document.querySelector('#borrowModal h3').textContent = 'Permintaan Barang Habis Pakai';
            } else {
                // If Asset, Reset form to Normal
                document.getElementById('returnDateFieldWrapper').style.display = 'block';
                document.getElementById('estimatedReturnDateInput').setAttribute('required', 'required');

                // Show Units, Hide Quantity Input
                document.getElementById('consumableInputContainer').classList.add('hidden');
                document.getElementById('unitsListContainer').classList.remove('hidden');
                document.getElementById('unitsFilterPanel').classList.remove('hidden');

                document.querySelector('#borrowModal h3').textContent = 'Pilih Unit untuk Dipinjam';

                // Fetch units from API only for Asset
                await loadEquipmentUnits(id);
            }

            document.getElementById('equipmentId').value = id;
            document.getElementById('equipmentType').value = type;
            document.getElementById('equipmentName').textContent = name;
            document.getElementById('borrowModal').classList.remove('hidden');

            // Reset
            allUnits = [];
            selectedUnits = [];
            updateSelectedCount();
        }

        async function loadEquipmentUnits(equipmentId) {
            const container = document.getElementById('unitsListContainer');
            container.innerHTML = `
                <div class="text-center py-12 text-gray-400">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4"></div>
                    <p>Memuat daftar unit...</p>
                </div>
            `;

            try {
                const response = await fetch(`../api/get_equipment_units.php?equipment_id=${equipmentId}`);
                const data = await response.json();

                console.log('=== Equipment Units Debug ===');
                console.log('Equipment ID:', equipmentId);
                console.log('API Response:', data);
                console.log('Total units from API:', data.units ? data.units.length : 0);
                console.log('Units data:', data.units);
                console.log('Debug info:', data.debug);

                if (data.success) {
                    // FIXED: Show ALL units, not just available ones
                    // Users can filter by condition using the dropdown
                    allUnits = data.units || [];

                    console.log('All units loaded:', allUnits.length);
                    console.log('Unit statuses:', allUnits.map(u => u.status));
                    console.log('Available units:', allUnits.filter(u => u.status === 'available').length);

                    // Show debug info panel
                    updateDebugInfo();

                    // Auto-select 'available' filter if there are available units
                    const availableUnits = allUnits.filter(u => u.status === 'available');
                    if (availableUnits.length > 0) {
                        // Default filter already set to 'baik' in HTML
                    }

                    renderUnits();
                } else {
                    console.error('API Error:', data.message);
                    container.innerHTML = `
                        <div class="text-center py-8 text-red-400">
                            <span class="material-symbols-outlined text-4xl mb-2 block">error</span>
                            <p>${data.message}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading units:', error);
                container.innerHTML = `
                    <div class="text-center py-8 text-red-400">
                        <span class="material-symbols-outlined text-4xl mb-2 block">error</span>
                        <p>Gagal memuat data unit</p>
                    </div>
                `;
            }
        }

        function renderUnits() {
            const container = document.getElementById('unitsListContainer');
            const filter = document.getElementById('conditionFilter').value;

            // First filter: only available units (not borrowed, maintenance, or disposed)
            // UNLESS showAllUnits debug mode is enabled
            let availableUnits = showAllUnits ? allUnits : allUnits.filter(u => u.status === 'available');

            console.log('=== Render Units Debug ===');
            console.log('Total units:', allUnits.length);
            console.log('Show all units mode:', showAllUnits);
            console.log('Available units (after status filter):', availableUnits.length);
            console.log('Filter condition:', filter);

            // Log non-available units
            const nonAvailable = allUnits.filter(u => u.status !== 'available');
            if (nonAvailable.length > 0) {
                console.log('Non-available units (filtered out):', nonAvailable.map(u => ({
                    id: u.id,
                    unit_number: u.unit_number,
                    status: u.status,
                    condition: u.current_condition
                })));
            }

            // Second filter: by condition
            let unitsToShow = availableUnits;
            if (filter !== 'all') {
                unitsToShow = availableUnits.filter(u => u.current_condition === filter);
                console.log(`Units after condition filter (${filter}):`, unitsToShow.length);
            }

            if (unitsToShow.length === 0) {
                let message = 'Tidak ada unit tersedia';
                if (availableUnits.length === 0) {
                    message = 'Tidak ada unit dengan status available di database';
                } else if (filter !== 'all') {
                    message = `Tidak ada unit available dengan kondisi "${filter}"`;
                }

                container.innerHTML = `
                    <div class="text-center py-8 text-gray-400">
                        <span class="material-symbols-outlined text-4xl mb-2 block">inventory_2</span>
                        <p>${message}</p>
                        ${allUnits.length > 0 && availableUnits.length === 0 ?
                        `<p class="text-sm mt-2 text-yellow-400">⚠️ Ada ${allUnits.length} unit di database tetapi semua berstatus non-available</p>
                             <p class="text-xs mt-1">Cek console browser untuk detail (F12)</p>`
                        : ''}
                    </div>
                `;
                return;
            }

            // Sort by condition: baik > rusak_ringan > rusak_berat
            const conditionOrder = { 'baik': 1, 'rusak_ringan': 2, 'rusak_berat': 3 };
            unitsToShow.sort((a, b) => conditionOrder[a.current_condition] - conditionOrder[b.current_condition]);

            container.innerHTML = unitsToShow.map(unit => {
                const isSelected = selectedUnits.includes(unit.id);
                const conditionInfo = getConditionInfo(unit.current_condition);

                return `
                    <div class="border border-[#392828] rounded-lg p-4 hover:border-primary/30 transition-all cursor-pointer ${isSelected ? 'bg-primary/10 border-primary' : 'bg-surface-darker'}"
                        onclick="toggleUnitSelection(${unit.id})">
                        <div class="flex items-center gap-4">
                            <input type="checkbox" ${isSelected ? 'checked' : ''} 
                                class="w-5 h-5 rounded border-gray-600 text-primary focus:ring-primary cursor-pointer"
                                onclick="event.stopPropagation(); toggleUnitSelection(${unit.id})">
                            <div class="flex-1">
                                <div class="flex items-center gap-3">
                                    <h4 class="text-white font-bold">Unit #${unit.unit_number}</h4>
                                    <span class="${conditionInfo.className} px-3 py-1 rounded-full text-xs font-bold border ${conditionInfo.borderClass}">
                                        ${conditionInfo.icon} ${conditionInfo.label}
                                    </span>
                                </div>
                                ${unit.notes ? `<p class="text-gray-400 text-sm mt-1">${unit.notes}</p>` : ''}
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500">Terakhir update</p>
                                <p class="text-sm text-gray-300">${formatDateShort(unit.updated_at)}</p>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function getConditionInfo(condition) {
            const info = {
                'baik': {
                    label: 'Baik',
                    icon: '✅',
                    className: 'bg-green-900/30 text-green-400',
                    borderClass: 'border-green-900/50'
                },
                'rusak_ringan': {
                    label: 'Rusak Ringan',
                    icon: '⚠️',
                    className: 'bg-yellow-900/30 text-yellow-400',
                    borderClass: 'border-yellow-900/50'
                },
                'rusak_berat': {
                    label: 'Rusak Berat',
                    icon: '❌',
                    className: 'bg-red-900/30 text-red-400',
                    borderClass: 'border-red-900/50'
                }
            };
            return info[condition] || info['baik'];
        }

        function toggleUnitSelection(unitId) {
            const index = selectedUnits.indexOf(unitId);
            if (index > -1) {
                selectedUnits.splice(index, 1);
            } else {
                selectedUnits.push(unitId);
            }
            updateSelectedCount();
            renderUnits();
        }

        function updateSelectedCount() {
            const countSpan = document.getElementById('selectedCount');
            if (countSpan) {
                countSpan.textContent = selectedUnits.length;
            }
        }

        function filterUnits() {
            renderUnits();
        }

        function formatDateShort(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
        }

        function submitBorrowForm() {
            const type = document.getElementById('equipmentType').value;
            const qtyInput = document.getElementById('finalQuantity');

            if (type === 'consumable') {
                const manualQty = document.getElementById('consumableQuantity').value;
                if (!manualQty || parseInt(manualQty) < 1) {
                    alert('Masukkan jumlah permintaan minimal 1!');
                    return;
                }
                const maxStock = parseInt(document.getElementById('consumableStockDisplay').textContent);
                if (parseInt(manualQty) > maxStock) {
                    alert('Jumlah permintaan melebihi stok tersedia!');
                    return;
                }
                qtyInput.value = manualQty;
            } else {
                if (selectedUnits.length === 0) {
                    alert('Pilih minimal 1 unit untuk dipinjam!');
                    return;
                }
                qtyInput.value = selectedUnits.length;
            }

            // Get submit button and add loading state
            const submitBtn = document.querySelector('button[onclick="submitBorrowForm()"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <span class="material-symbols-outlined animate-spin text-sm">progress_activity</span>
                    Memproses...
                `;
                submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
            }

            // Set selected units to hidden input
            document.getElementById('selectedUnitsInput').value = JSON.stringify(selectedUnits);

            // Submit the form
            document.getElementById('borrowForm').submit();
        }

        function hideBorrowForm() {
            document.getElementById('borrowModal').classList.add('hidden');
            allUnits = [];
            selectedUnits = [];
        }

        document.getElementById('borrowModal').addEventListener('click', function (e) {
            if (e.target === this) hideBorrowForm();
        });

        let currentQRDataSuccess = null;

        <?php if ($showQRModal && $newBorrowingId): ?>
            document.addEventListener('DOMContentLoaded', function () {
                generateBorrowingQR(<?php echo $newBorrowingId; ?>);
            });
        <?php endif; ?>

        function generateBorrowingQR(borrowingId) {
            const qrImage = document.getElementById('qrCodeImageSuccess');
            const qrLoading = document.getElementById('qrLoadingSuccess');
            if (qrImage) qrImage.style.display = 'none';
            if (qrLoading) qrLoading.style.display = 'block';

            fetch(`../api/qrcode.php?action=generate_borrowing&borrowing_id=${borrowingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (qrImage) {
                            qrImage.src = data.qr_url.replace('300x300', '350x350');
                            qrImage.style.display = 'block';
                        }
                        if (qrLoading) qrLoading.style.display = 'none';
                        currentQRDataSuccess = data;
                    } else {
                        alert('Gagal generate QR code: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error generating QR code');
                });
        }

        function downloadQRCodeSuccess() {
            const borrowingId = document.getElementById('borrowingIdForQR') ? document.getElementById('borrowingIdForQR').value : null;
            if (!currentQRDataSuccess || !borrowingId) {
                alert('QR Code belum siap untuk di-download');
                return;
            }
            const link = document.createElement('a');
            link.href = currentQRDataSuccess.qr_url;
            link.download = `Peminjaman_QR_${borrowingId}_${Date.now()}.png`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function closeQRSuccessModal() {
            const modal = document.getElementById('qrSuccessModal');
            if (modal) modal.classList.add('hidden');
            currentQRDataSuccess = null;
        }

        const qrSuccessModal = document.getElementById('qrSuccessModal');
        if (qrSuccessModal) {
            qrSuccessModal.addEventListener('click', function (e) {
                if (e.target === this) closeQRSuccessModal();
            });
        }

        // ==========================================
        // SHOPPING CART FUNCTIONALITY
        // ==========================================
        let cart = [];

        function addToCart(equipmentId, equipmentName, maxStock) {
            // Check if item already in cart
            const existingIndex = cart.findIndex(item => item.equipment_id === equipmentId);

            if (existingIndex !== -1) {
                // Item already in cart, increase quantity
                if (cart[existingIndex].quantity < maxStock) {
                    cart[existingIndex].quantity++;
                } else {
                    alert(`Maksimal stok untuk ${equipmentName} adalah ${maxStock}`);
                    return;
                }
            } else {
                // Add new item to cart
                cart.push({
                    equipment_id: equipmentId,
                    name: equipmentName,
                    quantity: 1,
                    max_stock: maxStock
                });
            }

            updateCartUI();

            // Show toast notification
            showToast(`${equipmentName} ditambahkan ke keranjang`);
        }

        function removeFromCart(equipmentId) {
            cart = cart.filter(item => item.equipment_id !== equipmentId);
            updateCartUI();
        }

        function updateQuantity(equipmentId, change) {
            const item = cart.find(i => i.equipment_id === equipmentId);
            if (!item) return;

            const newQty = item.quantity + change;

            if (newQty < 1) {
                removeFromCart(equipmentId);
            } else if (newQty <= item.max_stock) {
                item.quantity = newQty;
                updateCartUI();
            } else {
                alert(`Maksimal stok adalah ${item.max_stock}`);
            }
        }

        function updateCartUI() {
            const cartCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            const cartBadge = document.getElementById('cartBadge');
            const cartItemsContainer = document.getElementById('cartItems');
            const emptyCartMessage = document.getElementById('emptyCartMessage');

            // Update badge
            if (cartBadge) {
                cartBadge.textContent = cartCount;
                if (cartCount > 0) {
                    cartBadge.classList.remove('hidden');
                } else {
                    cartBadge.classList.add('hidden');
                }
            }

            // Update cart modal content
            if (cart.length === 0) {
                if (emptyCartMessage) emptyCartMessage.classList.remove('hidden');
                if (cartItemsContainer) cartItemsContainer.innerHTML = '';
            } else {
                if (emptyCartMessage) emptyCartMessage.classList.add('hidden');
                if (cartItemsContainer) {
                    cartItemsContainer.innerHTML = cart.map(item => `
                        <div class="flex items-center gap-4 bg-surface-darker p-4 rounded-lg border border-[#392828]">
                            <div class="flex-1">
                                <h4 class="text-white font-bold">${item.name}</h4>
                                <p class="text-sm text-gray-400">Stok tersedia: ${item.max_stock}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <button onclick="updateQuantity(${item.equipment_id}, -1)" 
                                    class="w-8 h-8 flex items-center justify-center bg-surface-dark border border-[#392828] rounded-lg text-white hover:bg-primary/20">
                                    <span class="material-symbols-outlined text-sm">remove</span>
                                </button>
                                <span class="text-white font-bold w-8 text-center">${item.quantity}</span>
                                <button onclick="updateQuantity(${item.equipment_id}, 1)" 
                                    class="w-8 h-8 flex items-center justify-center bg-surface-dark border border-[#392828] rounded-lg text-white hover:bg-primary/20">
                                    <span class="material-symbols-outlined text-sm">add</span>
                                </button>
                                <button onclick="removeFromCart(${item.equipment_id})" 
                                    class="ml-2 text-red-400 hover:text-red-300">
                                    <span class="material-symbols-outlined">delete</span>
                                </button>
                            </div>
                        </div>
                    `).join('');
                }
            }
        }

        function openCartModal() {
            document.getElementById('cartModal').classList.remove('hidden');
        }

        function closeCartModal() {
            document.getElementById('cartModal').classList.add('hidden');
        }

        function proceedToCheckout() {
            if (cart.length === 0) {
                alert('Keranjang kosong! Tambahkan barang terlebih dahulu.');
                return;
            }
            closeCartModal();
            document.getElementById('checkoutModal').classList.remove('hidden');
        }

        function closeCheckoutModal() {
            document.getElementById('checkoutModal').classList.add('hidden');
        }

        function submitMultiItemBorrowing() {
            if (cart.length === 0) {
                alert('Keranjang kosong!');
                return;
            }

            // Get submit button and add loading state
            const submitBtn = document.querySelector('button[onclick="submitMultiItemBorrowing()"]');
            const originalContent = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <span class="material-symbols-outlined animate-spin text-sm">progress_activity</span>
                Memproses...
            `;
            submitBtn.classList.add('opacity-75', 'cursor-not-allowed');

            // Set items as hidden inputs
            const form = document.getElementById('multiItemForm');
            const itemsContainer = document.getElementById('itemsInputContainer');
            itemsContainer.innerHTML = '';

            cart.forEach(item => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'items[]';
                input.value = JSON.stringify({
                    equipment_id: item.equipment_id,
                    quantity: item.quantity
                });
                itemsContainer.appendChild(input);
            });

            // Submit form
            form.submit();
        }

        function showToast(message) {
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-4 right-4 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-fade-in-up';
            toast.textContent = message;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        // Initialize cart UI on load
        updateCartUI();
    </script>

    <!-- Floating Cart Button -->
    <button onclick="openCartModal()"
        class="fixed bottom-6 right-6 bg-primary hover:bg-primary-dark text-white rounded-full w-16 h-16 flex items-center justify-center shadow-2xl z-40 transition-all hover:scale-110">
        <span class="material-symbols-outlined text-3xl">shopping_cart</span>
        <span id="cartBadge"
            class="hidden absolute -top-2 -right-2 bg-red-600 text-white text-xs font-bold rounded-full w-6 h-6 flex items-center justify-center">0</span>
    </button>

    <!-- Cart Modal -->
    <div id="cartModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div
            class="bg-surface-dark border border-[#392828] rounded-2xl max-w-2xl w-full max-h-[80vh] overflow-hidden flex flex-col">
            <div class="p-6 border-b border-[#392828] flex items-center justify-between">
                <h3 class="text-2xl font-bold text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">shopping_cart</span>
                    Keranjang Peminjaman
                </h3>
                <button onclick="closeCartModal()" class="text-gray-400 hover:text-white">
                    <span class="material-symbols-outlined text-3xl">close</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6">
                <div id="emptyCartMessage" class="text-center py-12 text-gray-400">
                    <span class="material-symbols-outlined text-6xl mb-4 block">shopping_cart</span>
                    <p>Keranjang kosong</p>
                    <p class="text-sm mt-2">Tambahkan barang untuk memulai peminjaman</p>
                </div>

                <div id="cartItems" class="space-y-3"></div>
            </div>

            <div class="p-6 border-t border-[#392828] flex gap-3">
                <button onclick="closeCartModal()"
                    class="flex-1 px-6 py-3 border-2 border-[#392828] rounded-lg text-gray-300 font-bold hover:bg-surface-darker transition">
                    Tutup
                </button>
                <button onclick="proceedToCheckout()"
                    class="flex-1 px-6 py-3 bg-primary rounded-lg text-white font-bold hover:bg-primary-dark transition">
                    Proses Peminjaman
                </button>
            </div>
        </div>
    </div>

    <!-- Checkout Modal (Multi-Item Borrowing Form) -->
    <div id="checkoutModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-surface-dark border border-[#392828] rounded-2xl max-w-2xl w-full max-h-[80vh] overflow-y-auto">
            <div class="p-6 border-b border-[#392828]">
                <h3 class="text-2xl font-bold text-white">Ajukan Peminjaman Multi-Item</h3>
            </div>

            <div class="p-6">
                <form id="multiItemForm" method="POST" action="submit_borrow_multi.php">
                    <input type="hidden" name="submit_multi_borrow" value="1">
                    <div id="itemsInputContainer"></div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-white mb-2">Tanggal Pinjam *</label>
                            <input type="date" name="borrow_date" required min="<?php echo date('Y-m-d'); ?>"
                                value="<?php echo date('Y-m-d'); ?>"
                                class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-white mb-2">Estimasi Tanggal Kembali
                                *</label>
                            <input type="date" name="estimated_return_date" required
                                min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>"
                                class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-white mb-2">Tujuan Peminjaman *</label>
                            <textarea name="purpose" required rows="4"
                                placeholder="Jelaskan untuk apa barang-barang ini dipinjam..."
                                class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                        </div>

                        <div class="flex gap-3 pt-4">
                            <button type="button" onclick="closeCheckoutModal()"
                                class="flex-1 px-6 py-3 border-2 border-[#392828] rounded-lg text-gray-300 font-bold hover:bg-surface-darker">
                                Kembali
                            </button>
                            <button type="button" onclick="submitMultiItemBorrowing()"
                                class="flex-1 px-6 py-3 bg-primary rounded-lg text-white font-bold hover:bg-primary-dark">
                                Ajukan Peminjaman
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Auto Open Modal script if triggered from QR / URL -->
    <?php
    if (isset($_GET['equipment_id'])) {
        $reqId = $_GET['equipment_id'];
        foreach ($available as $item) {
            if ($item['id'] == $reqId) {
                // Determine type safe string
                $eType = $item['equipment_type'] ?? 'asset';
                // Escape string for JS
                $jsName = htmlspecialchars($item['name'], ENT_QUOTES);
                $jsStock = (int) $item['available_stock'];

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Small delay to ensure everything is loaded
                        setTimeout(() => {
                            showBorrowForm($reqId, '$jsName', $jsStock, '$eType');
                        }, 500);
                    });
                </script>";
                break;
            }
        }
    }
    ?>
</body>

</html>