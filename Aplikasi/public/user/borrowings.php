<?php
/**
 * User - My Borrowings
 * SarprasONE - Haori Theme
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';
require_once __DIR__ . '/../../src/helpers/QRCodeGenerator.php';

requireLogin();
$pageTitle = 'Riwayat Peminjaman';
$borrowingModel = new Borrowing();

// Handle Report Lost
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_lost'])) {
    $bId = $_POST['borrowing_id'];
    $notes = sanitize($_POST['notes']);
    
    $res = $borrowingModel->reportLost($bId, $notes);
    if ($res['success']) {
        $_SESSION['success'] = $res['message'];
    } else {
        $_SESSION['error'] = $res['message'];
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$myBorrowings = $borrowingModel->getByUser(getCurrentUserId());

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
    <title><?php echo $pageTitle; ?> - Sarpras Wisteria</title>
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
            <?php include 'components/navbar.php'; ?>

            <main class="flex-1 flex justify-center py-6 px-4 md:px-8 lg:px-12">
                <div class="layout-content-container flex flex-col max-w-[1200px] flex-1 gap-8">
                    <!-- Page Header -->
                    <div class="flex flex-col gap-3">
                        <h1 class="text-white text-3xl md:text-4xl font-black leading-tight tracking-[-0.033em]">
                            Riwayat <span
                                class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-orange-500">Peminjaman</span>
                        </h1>
                        <p class="text-gray-400 text-base">Lihat semua riwayat peminjaman peralatan Anda</p>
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

                    <!-- Search Box -->
                    <div class="bg-surface-dark border border-[#392828] rounded-xl p-4 mb-4">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary">search</span>
                            <input type="text" id="searchInput"
                                placeholder="Cari kode peminjaman (contoh: #BRW-00001)..."
                                class="flex-1 bg-surface-darker border border-[#392828] rounded-lg px-4 py-2 text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                                onkeyup="filterBorrowings()">
                        </div>
                        <p class="text-xs text-gray-500 mt-2">💡 Tip: Kode peminjaman ada di QR code modal setelah
                            submit peminjaman</p>
                    </div>

                    <!-- Borrowings List -->
                    <?php if (empty($myBorrowings)): ?>
                        <div class="bg-surface-dark border border-[#392828] rounded-xl p-12 text-center">
                            <span class="material-symbols-outlined text-6xl text-gray-600 mb-4 block">history</span>
                            <h3 class="text-xl font-bold text-white mb-2">Belum ada riwayat peminjaman</h3>
                            <p class="text-gray-400 mb-6">Mulai pinjam peralatan yang Anda butuhkan</p>
                            <a href="browse.php"
                                class="inline-flex items-center gap-2 rounded-lg bg-primary px-6 py-3 text-white text-sm font-bold hover:bg-primary-dark transition-colors shadow-[0_0_15px_rgba(242,13,13,0.3)]">
                                <span class="material-symbols-outlined">search</span>
                                Cari Sarpras
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Desktop Table View -->
                        <div class="hidden lg:block bg-surface-dark border border-[#392828] rounded-xl overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-surface-darker border-b border-[#392828]">
                                        <tr>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Kode</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Equipment</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Jumlah</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Tgl Pinjam</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Est. Kembali</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Tgl Kembali</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                Status</th>
                                            <th
                                                class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">
                                                QR Code</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#392828]">
                                        <?php foreach ($myBorrowings as $index => $item): ?>
                                            <tr class="hover:bg-surface-darker/50 transition-colors borrowing-row"
                                                data-borrowing-code="#BRW-<?php echo str_pad($item['id'], 5, '0', STR_PAD_LEFT); ?>">
                                                <td class="px-6 py-4">
                                                    <div class="font-mono font-bold text-primary text-sm">
                                                        #BRW-<?php echo str_pad($item['id'], 5, '0', STR_PAD_LEFT); ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="font-semibold text-white">
                                                        <?php echo htmlspecialchars($item['equipment_name']); ?>
                                                    </div>
                                                    <div class="text-sm text-gray-400"><?php echo $item['equipment_code']; ?>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-300">
                                                    <?php if (!empty($item['is_multi_display'])): ?>
                                                        <!-- Multi-Item Borrowing -->
                                                        <button onclick="toggleMultiItems(<?php echo $index; ?>)"
                                                            class="inline-flex items-center gap-1 text-secondary hover:text-orange-500 transition-colors">
                                                            <span class="material-symbols-outlined text-sm">shopping_cart</span>
                                                            <span class="font-bold"><?php echo $item['quantity']; ?> Barang</span>
                                                            <span class="material-symbols-outlined text-sm expand-icon"
                                                                id="expand-multi-icon-<?php echo $index; ?>">expand_more</span>
                                                        </button>
                                                    <?php elseif ($item['quantity'] > 1 && !empty($item['units'])): ?>
                                                        <!-- Per-Unit Borrowing (Same Equipment, Multiple Units) -->
                                                        <button onclick="toggleUnits(<?php echo $index; ?>)"
                                                            class="inline-flex items-center gap-1 text-primary hover:text-primary-dark transition-colors">
                                                            <span class="font-bold"><?php echo $item['quantity']; ?></span>
                                                            <span class="material-symbols-outlined text-sm expand-icon"
                                                                id="expand-icon-<?php echo $index; ?>">expand_more</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <?php echo $item['quantity']; ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-300">
                                                    <?php echo formatDate($item['borrow_date']); ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-300">
                                                    <?php echo formatDate($item['estimated_return_date']); ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-300">
                                                    <?php echo $item['actual_return_date'] ? formatDate($item['actual_return_date']) : '-'; ?>
                                                </td>
                                                <td class="px-6 py-4"><?php echo getStatusBadge($item['status']); ?></td>
                                                <td class="px-6 py-4">
                                                    <?php
                                                    if ($item['status'] === 'approved' || $item['status'] === 'active'):
                                                        $returnDate = new DateTime($item['estimated_return_date']);
                                                        $today = new DateTime();
                                                        $today->setTime(0, 0, 0);
                                                        $isOverdue = $returnDate < $today;
                                                        ?>
                                                        <div class="flex flex-col gap-2 items-start">
                                                            <?php if ($isOverdue): ?>
                                                                <div class="inline-flex flex-col items-start gap-1">
                                                                    <button disabled
                                                                        class="inline-flex items-center gap-1 px-3 py-2 bg-gray-800 text-gray-500 text-xs font-bold rounded-lg cursor-not-allowed opacity-60">
                                                                        <span class="material-symbols-outlined text-[18px]">qr_code</span>
                                                                        QR Expired
                                                                    </button>
                                                                    <span class="text-[10px] text-red-400 font-semibold">⚠️ Overdue -
                                                                        Hubungi Admin</span>
                                                                </div>
                                                            <?php else: ?>
                                                                <button
                                                                    onclick="showBorrowingQR(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['equipment_name']); ?>')"
                                                                    class="inline-flex items-center gap-1 px-3 py-2 bg-purple-900/30 hover:bg-purple-900/50 text-purple-400 text-xs font-bold rounded-lg transition-colors border border-purple-900/50">
                                                                    <span class="material-symbols-outlined text-[18px]">qr_code</span>
                                                                    Tunjukkan QR
                                                                </button>
                                                            <?php endif; ?>
                                                            
                                                            <button onclick="showReportLostModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['equipment_name'], ENT_QUOTES); ?>')" 
                                                                class="inline-flex items-center gap-1 px-3 py-2 bg-red-900/30 hover:bg-red-900/50 text-red-400 text-xs font-bold rounded-lg transition-colors border border-red-900/50">
                                                                <span class="material-symbols-outlined text-[18px]">report_problem</span>
                                                                Lapor Hilang
                                                            </button>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-xs text-gray-500">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <!-- Expandable Units Row -->
                                            <?php if ($item['quantity'] > 1 && !empty($item['units'])): ?>
                                                <tr class="units-row hidden" id="units-row-<?php echo $index; ?>">
                                                    <td colspan="8" class="px-6 py-0">
                                                        <div class="bg-surface-darker border border-[#392828] rounded-lg p-4 my-2">
                                                            <h4 class="text-sm font-bold text-primary mb-3 flex items-center gap-2">
                                                                <span class="material-symbols-outlined text-sm">inventory_2</span>
                                                                Unit yang Dipinjam (<?php echo count($item['units']); ?> unit)
                                                            </h4>
                                                            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                                                                <?php foreach ($item['units'] as $unit): ?>
                                                                    <div class="bg-surface-dark border border-[#392828] rounded-lg p-3">
                                                                        <div class="flex items-center gap-2 mb-1">
                                                                            <span
                                                                                class="material-symbols-outlined text-primary text-sm">tag</span>
                                                                            <span class="font-bold text-white text-sm">Unit
                                                                                #<?php echo $unit['unit_number']; ?></span>
                                                                        </div>
                                                                        <?php if ($unit['current_condition']): ?>
                                                                            <div class="text-xs text-gray-400 mt-1">
                                                                                Kondisi: <span
                                                                                    class="text-<?php echo $unit['current_condition'] === 'baik' ? 'green' : ($unit['current_condition'] === 'rusak_ringan' ? 'yellow' : 'red'); ?>-400 font-semibold">
                                                                                    <?php echo ucfirst(str_replace('_', ' ', $unit['current_condition'])); ?>
                                                                                </span>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                            
                                            <!-- Expandable Multi-Item Row -->
                                            <?php if (!empty($item['is_multi_display']) && !empty($item['child_items'])): ?>
                                                <tr class="multi-items-row hidden" id="multi-items-row-<?php echo $index; ?>">
                                                    <td colspan="8" class="px-6 py-0">
                                                        <div class="bg-surface-darker border border-[#392828] rounded-lg p-4 my-2">
                                                            <h4 class="text-sm font-bold text-secondary mb-3 flex items-center gap-2">
                                                                <span class="material-symbols-outlined text-sm">shopping_cart</span>
                                                                Barang yang Dipinjam (<?php echo count($item['child_items']); ?> item)
                                                            </h4>
                                                            <div class="space-y-2">
                                                                <?php foreach ($item['child_items'] as $childIndex => $childItem): ?>
                                                                    <div class="bg-surface-dark border border-[#392828] rounded-lg p-3">
                                                                        <div class="flex items-start justify-between">
                                                                            <div class="flex-1">
                                                                                <div class="flex items-center gap-2 mb-1">
                                                                                    <span class="material-symbols-outlined text-primary text-sm">inventory_2</span>
                                                                                    <span class="font-bold text-white"><?php echo htmlspecialchars($childItem['equipment_name']); ?></span>
                                                                                </div>
                                                                                <div class="text-xs text-gray-400"><?php echo $childItem['equipment_code']; ?></div>
                                                                            </div>
                                                                            <div class="text-right">
                                                                                <div class="text-sm text-gray-300">Qty: <span class="font-bold text-white"><?php echo $childItem['quantity']; ?></span></div>
                                                                            </div>
                                                                        </div>
                                                                        
                                                                        <!-- If this child item has multiple units, show them -->
                                                                        <?php if ($childItem['quantity'] > 1 && !empty($childItem['units'])): ?>
                                                                            <div class="mt-2 pt-2 border-t border-[#392828]">
                                                                                <div class="text-xs text-gray-400 mb-2 font-semibold">Units:</div>
                                                                                <div class="grid grid-cols-3 gap-2">
                                                                                    <?php foreach ($childItem['units'] as $unit): ?>
                                                                                        <div class="bg-surface-darker border border-[#392828] rounded px-2 py-1 text-xs">
                                                                                            <div class="font-bold text-white">Unit #<?php echo $unit['unit_number']; ?></div>
                                                                                            <?php if ($unit['current_condition']): ?>
                                                                                                <div class="text-gray-400"><?php echo ucfirst(str_replace('_', ' ', $unit['current_condition'])); ?></div>
                                                                                            <?php endif; ?>
                                                                                        </div>
                                                                                    <?php endforeach; ?>
                                                                                </div>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Mobile Card View -->
                        <div class="lg:hidden space-y-4">
                            <?php foreach ($myBorrowings as $index => $item): ?>
                                <div class="bg-surface-dark border border-[#392828] rounded-xl p-4 borrowing-card"
                                    data-borrowing-code="#BRW-<?php echo str_pad($item['id'], 5, '0', STR_PAD_LEFT); ?>">
                                    <!-- Borrowing Code Badge -->
                                    <div class="mb-3 inline-block">
                                        <span
                                            class="bg-primary/20 text-primary px-3 py-1 rounded-full text-xs font-mono font-bold">
                                            #BRW-<?php echo str_pad($item['id'], 5, '0', STR_PAD_LEFT); ?>
                                        </span>
                                    </div>

                                    <div class="flex items-start justify-between mb-3">
                                        <div class="flex-1">
                                            <h3 class="font-bold text-white mb-1">
                                                <?php echo htmlspecialchars($item['equipment_name']); ?>
                                            </h3>
                                            <p class="text-sm text-gray-400"><?php echo $item['equipment_code']; ?></p>
                                        </div>
                                        <?php echo getStatusBadge($item['status']); ?>
                                    </div>
                                    <div class="grid grid-cols-2 gap-3 text-sm">
                                        <div>
                                            <span class="text-gray-400">Jumlah:</span>
                                            <?php if ($item['quantity'] > 1 && !empty($item['units'])): ?>
                                                <button onclick="toggleUnitsMobile(<?php echo $index; ?>)"
                                                    class="inline-flex items-center gap-1 text-primary hover:text-primary-dark transition-colors ml-1">
                                                    <span class="font-bold"><?php echo $item['quantity']; ?></span>
                                                    <span class="material-symbols-outlined text-sm"
                                                        id="expand-icon-mobile-<?php echo $index; ?>">expand_more</span>
                                                </button>
                                            <?php else: ?>
                                                <span class="font-semibold text-white ml-1"><?php echo $item['quantity']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <span class="text-gray-400">Tgl Pinjam:</span>
                                            <span
                                                class="font-semibold text-white ml-1"><?php echo formatDate($item['borrow_date']); ?></span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400">Est. Kembali:</span>
                                            <span
                                                class="font-semibold text-white ml-1"><?php echo formatDate($item['estimated_return_date']); ?></span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400">Tgl Kembali:</span>
                                            <span
                                                class="font-semibold text-white ml-1"><?php echo $item['actual_return_date'] ? formatDate($item['actual_return_date']) : '-'; ?></span>
                                        </div>
                                    </div>

                                    <!-- Expandable Units List (Mobile) -->
                                    <?php if ($item['quantity'] > 1 && !empty($item['units'])): ?>
                                        <div class="hidden mt-4 pt-4 border-t border-[#392828]"
                                            id="units-mobile-<?php echo $index; ?>">
                                            <h4 class="text-xs font-bold text-primary mb-2 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-sm">inventory_2</span>
                                                Unit yang Dipinjam (<?php echo count($item['units']); ?>)
                                            </h4>
                                            <div class="grid grid-cols-2 gap-2">
                                                <?php foreach ($item['units'] as $unit): ?>
                                                    <div class="bg-surface-darker border border-[#392828] rounded-lg p-2">
                                                        <div class="flex items-center gap-1 mb-1">
                                                            <span class="material-symbols-outlined text-primary text-xs">tag</span>
                                                            <span class="font-bold text-white text-xs">Unit
                                                                #<?php echo $unit['unit_number']; ?></span>
                                                        </div>
                                                        <?php if ($unit['current_condition']): ?>
                                                            <div class="text-[10px] text-gray-400">
                                                                <?php echo ucfirst(str_replace('_', ' ', $unit['current_condition'])); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php
                                    if ($item['status'] === 'approved' || $item['status'] === 'active'):
                                        $returnDate = new DateTime($item['estimated_return_date']);
                                        $today = new DateTime();
                                        $today->setTime(0, 0, 0);
                                        $isOverdue = $returnDate < $today;
                                        ?>
                                        <div class="grid grid-cols-2 gap-2 mt-3">
                                            <?php if ($isOverdue): ?>
                                                <div class="col-span-2 text-center p-3 bg-red-900/20 border border-red-900/50 rounded-lg">
                                                    <div class="text-red-400 font-bold text-sm mb-1">⚠️ QR Code Tidak Berlaku</div>
                                                    <div class="text-red-400 text-xs">Overdue. Hubungi Admin.</div>
                                                </div>
                                            <?php else: ?>
                                                <button
                                                    onclick="showBorrowingQR(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['equipment_name']); ?>')"
                                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-purple-900/30 hover:bg-purple-900/50 text-purple-400 text-sm font-bold rounded-lg transition-colors border border-purple-900/50">
                                                    <span class="material-symbols-outlined text-[20px]">qr_code</span>
                                                    QR Code
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button onclick="showReportLostModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['equipment_name'], ENT_QUOTES); ?>')"
                                                class="<?php echo $isOverdue ? 'col-span-2' : ''; ?> inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-red-900/30 hover:bg-red-900/50 text-red-400 text-sm font-bold rounded-lg transition-colors border border-red-900/50">
                                                <span class="material-symbols-outlined text-[20px]">report_problem</span>
                                                Lapor Hilang
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>

            <?php include 'components/footer.php'; ?>
        </div>
    </div>

    <div id="qrModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-surface-dark border border-[#392828] rounded-2xl max-w-md w-full shadow-2xl">
            <div class="p-6 border-b border-[#392828] flex items-center justify-between">
                <div>
                    <h3 class="text-xl font-bold text-white" id="qrModalTitle">QR Code Pengembalian</h3>
                    <p class="text-sm text-gray-400 mt-1">Tunjukkan ke Admin/Operator</p>
                </div>
                <button onclick="closeQRModal()" class="text-gray-400 hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-3xl">close</span>
                </button>
            </div>
            <div class="p-6 text-center">
                <div class="bg-surface-darker p-4 rounded-xl border-2 border-purple-900/50 mb-4">
                    <img id="qrCodeImage" src="" alt="QR Code" class="w-full max-w-[280px] h-auto mx-auto">
                </div>
                <div class="bg-purple-900/20 border border-purple-900/50 rounded-xl p-4 mb-4 text-left">
                    <h4 class="font-bold text-purple-400 mb-2 flex items-center gap-2">
                        <span class="material-symbols-outlined">info</span>
                        Cara Penggunaan:
                    </h4>
                    <ol class="text-sm text-purple-300 space-y-2 ml-6 list-decimal">
                        <li>Tunjukkan QR Code ini ke Admin/Operator</li>
                        <li>Admin akan scan QR Code dengan scanner mereka</li>
                        <li>Admin verifikasi kondisi barang</li>
                        <li>Proses pengembalian selesai ✅</li>
                    </ol>
                </div>
                <div id="borrowingInfo" class="text-left text-sm space-y-2 mb-4"></div>
                <div class="flex gap-3">
                    <button onclick="downloadQRCode()"
                        class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-xl transition-colors inline-flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined">download</span>
                        Download QR
                    </button>
                    <button onclick="closeQRModal()"
                        class="flex-1 bg-surface-darker hover:bg-[#392828] text-gray-300 font-bold py-3 px-6 rounded-xl transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Lost Modal -->
    <div id="reportLostModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-surface-dark border border-[#392828] rounded-2xl max-w-md w-full shadow-2xl transform scale-100 transition-all">
            <form method="POST" class="p-6">
                <input type="hidden" name="report_lost" value="1">
                <input type="hidden" name="borrowing_id" id="lostBorrowingId">
                
                <div class="text-center mb-6">
                    <div class="bg-red-900/20 p-4 rounded-full inline-flex items-center justify-center mb-4 border border-red-900/50">
                        <span class="material-symbols-outlined text-4xl text-red-500">warning</span>
                    </div>
                    <h3 class="text-xl font-bold text-white">Lapor Kehilangan</h3>
                    <p class="text-sm text-gray-400 mt-2">Laporkan bahwa barang pinjaman ini hilang?</p>
                    <p class="text-sm font-bold text-white mt-1" id="lostEquipmentName"></p>
                </div>
                
                <div class="mb-6">
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Kronologi / Keterangan</label>
                    <textarea name="notes" required rows="3" 
                        class="w-full bg-surface-darker border border-[#392828] rounded-lg px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-red-500 text-sm"
                        placeholder="Jelaskan kapan dan bagaimana barang hilang..."></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="document.getElementById('reportLostModal').classList.add('hidden')"
                        class="flex-1 bg-surface-darker hover:bg-[#392828] text-gray-300 font-bold py-3 px-6 rounded-xl transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-xl transition-colors shadow-lg shadow-red-900/20">
                        Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>


        let currentBorrowingId = null;
        let currentQRData = null;

        function showBorrowingQR(borrowingId, equipmentName) {
            currentBorrowingId = borrowingId;
            const modal = document.getElementById('qrModal');
            const qrImage = document.getElementById('qrCodeImage');
            const borrowingInfo = document.getElementById('borrowingInfo');

            qrImage.src = '';
            borrowingInfo.innerHTML = '<div class="text-center py-4"><span class="text-gray-400">Generating QR Code...</span></div>';
            modal.classList.remove('hidden');

            fetch(`../api/qrcode.php?action=generate_borrowing&borrowing_id=${borrowingId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        qrImage.src = data.qr_url.replace('300x300', '350x350');
                        currentQRData = data;

                        const qrData = JSON.parse(data.qr_data);
                        borrowingInfo.innerHTML = `
                            <div class="bg-surface-darker border border-[#392828] rounded-lg p-3 space-y-1.5">
                                <div class="flex items-start gap-2">
                                    <span class="material-symbols-outlined text-primary text-[18px]">inventory_2</span>
                                    <div class="flex-1">
                                        <div class="text-gray-400 text-xs">Alat:</div>
                                        <div class="font-bold text-white">${qrData.equipment_name}</div>
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="material-symbols-outlined text-primary text-[18px]">person</span>
                                    <div class="flex-1">
                                        <div class="text-gray-400 text-xs">Peminjam:</div>
                                        <div class="font-semibold text-white">${qrData.user_name}</div>
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="material-symbols-outlined text-primary text-[18px]">event</span>
                                    <div class="flex-1">
                                        <div class="text-gray-400 text-xs">Est. Pengembalian:</div>
                                        <div class="font-semibold text-white">${formatDate(qrData.return_date)}</div>
                                    </div>
                                </div>
                            </div>
                        `;
                    } else {
                        alert('Gagal generate QR code: ' + data.message);
                        closeQRModal();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error generating QR code');
                    closeQRModal();
                });
        }

        function downloadQRCode() {
            if (!currentQRData || !currentBorrowingId) {
                alert('QR Code belum siap untuk di-download');
                return;
            }
            const link = document.createElement('a');
            link.href = currentQRData.qr_url;
            link.download = `Peminjaman_QR_${currentBorrowingId}_${Date.now()}.png`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        function closeQRModal() {
            document.getElementById('qrModal').classList.add('hidden');
            currentBorrowingId = null;
            currentQRData = null;
        }

        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            const options = { year: 'numeric', month: 'short', day: 'numeric' };
            return date.toLocaleDateString('id-ID', options);
        }

        // Toggle units details
        function toggleUnits(index) {
            const unitsRow = document.getElementById(`units-row-${index}`);
            const expandIcon = document.getElementById(`expand-icon-${index}`);

            if (unitsRow.classList.contains('hidden')) {
                unitsRow.classList.remove('hidden');
                expandIcon.textContent = 'expand_less';
            } else {
                unitsRow.classList.add('hidden');
                expandIcon.textContent = 'expand_more';
            }
        }

        // Toggle units details for mobile
        function toggleUnitsMobile(index) {
            const unitsDiv = document.getElementById(`units-mobile-${index}`);
            const expandIcon = document.getElementById(`expand-icon-mobile-${index}`);

            if (unitsDiv.classList.contains('hidden')) {
                unitsDiv.classList.remove('hidden');
                expandIcon.textContent = 'expand_less';
            } else {
                unitsDiv.classList.add('hidden');
                expandIcon.textContent = 'expand_more';
            }
        }

        // Toggle multi-item details
        function toggleMultiItems(index) {
            const multiItemsRow = document.getElementById(`multi-items-row-${index}`);
            const expandIcon = document.getElementById(`expand-multi-icon-${index}`);
            
            if (multiItemsRow.classList.contains('hidden')) {
                multiItemsRow.classList.remove('hidden');
                expandIcon.textContent = 'expand_less';
            } else {
                multiItemsRow.classList.add('hidden');
                expandIcon.textContent = 'expand_more';
            }
        }

        // Show Report Lost Modal Function
        function showReportLostModal(borrowingId, equipmentName) {
            document.getElementById('lostBorrowingId').value = borrowingId;
            document.getElementById('lostEquipmentName').textContent = equipmentName;
            document.getElementById('reportLostModal').classList.remove('hidden');
        }

        document.getElementById('qrModal').addEventListener('click', function (e) {
            if (e.target === this) closeQRModal();
        });

        // Filter Borrowings by Code
        function filterBorrowings() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toUpperCase().trim();

            // Filter desktop table rows
            const rows = document.querySelectorAll('.borrowing-row');
            rows.forEach(row => {
                const code = row.getAttribute('data-borrowing-code').toUpperCase();
                if (code.includes(filter)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            // Filter mobile cards
            const cards = document.querySelectorAll('.borrowing-card');
            cards.forEach(card => {
                const code = card.getAttribute('data-borrowing-code').toUpperCase();
                if (code.includes(filter)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>

</html>