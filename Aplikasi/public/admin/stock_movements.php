<?php
/**
 * Admin - Stock Movements Log
 * View all stock changes history
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';

requireLogin();
requireOperator();

$pageTitle = "Riwayat Pergerakan Stok";
$db = getDB();


// Get filters
$equipmentFilter = $_GET['equipment_id'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$reasonFilter = $_GET['reason'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Initial values
$movements = [];
$allEquipment = [];
$stats = [
    'total_in' => 0,
    'total_out' => 0,
    'this_month_in' => 0,
    'this_month_out' => 0
];

try {
    // Build query
    $sql = "SELECT sm.*, e.name as equipment_name, e.code, u.full_name as created_by_name
            FROM stock_movements sm
            LEFT JOIN equipment e ON sm.equipment_id = e.id
            LEFT JOIN users u ON sm.created_by = u.id
            WHERE 1=1";

    $params = [];

    if ($equipmentFilter) {
        $sql .= " AND sm.equipment_id = ?";
        $params[] = $equipmentFilter;
    }

    if ($typeFilter) {
        $sql .= " AND sm.movement_type = ?";
        $params[] = $typeFilter;
    }

    if ($reasonFilter) {
        $sql .= " AND sm.reason = ?";
        $params[] = $reasonFilter;
    }

    if ($dateFrom) {
        $sql .= " AND DATE(sm.created_at) >= ?";
        $params[] = $dateFrom;
    }

    if ($dateTo) {
        $sql .= " AND DATE(sm.created_at) <= ?";
        $params[] = $dateTo;
    }

    $sql .= " ORDER BY sm.created_at DESC LIMIT 200";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $movements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get all equipment for filter
    $allEquipment = $db->query("SELECT id, name, code FROM equipment ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

    // Get statistics
    $res = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE movement_type = 'in'");
    if ($res) $stats['total_in'] = $res->fetchColumn();
    
    $res = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE movement_type = 'out'");
    if ($res) $stats['total_out'] = $res->fetchColumn();
    
    $res = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE movement_type = 'in' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    if ($res) $stats['this_month_in'] = $res->fetchColumn();
    
    $res = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM stock_movements WHERE movement_type = 'out' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    if ($res) $stats['this_month_out'] = $res->fetchColumn();

} catch (PDOException $e) {
    // Table might not exist yet, ignore errors and show empty state
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - SarprasONE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            DEFAULT: '#ff7300',
                            light: '#fff5eb',
                            dark: '#e66800',
                        }
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <?php include __DIR__ . '/../../src/views/layouts/modern_admin_sidebar.php'; ?>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white border-b border-gray-200 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900"><?php echo $pageTitle; ?></h1>
                        <p class="text-sm text-gray-500 mt-1">Log semua perubahan stok equipment</p>
                    </div>
                    <button onclick="window.print()" 
                            class="inline-flex items-center gap-2 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium">
                        <span class="material-symbols-outlined">print</span>
                        Print
                    </button>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <!-- Total In -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Masuk (All Time)</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo number_format($stats['total_in'] ?? 0); ?></p>
                            </div>
                            <div class="bg-green-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-green-600 text-3xl">arrow_downward</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Out -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Keluar (All Time)</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo number_format($stats['total_out'] ?? 0); ?></p>
                            </div>
                            <div class="bg-red-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-red-600 text-3xl">arrow_upward</span>
                            </div>
                        </div>
                    </div>

                    <!-- This Month In -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Masuk Bulan Ini</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo number_format($stats['this_month_in'] ?? 0); ?></p>
                            </div>
                            <div class="bg-blue-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-blue-600 text-3xl">add_circle</span>
                            </div>
                        </div>
                    </div>

                    <!-- This Month Out -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Keluar Bulan Ini</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo number_format($stats['this_month_out'] ?? 0); ?></p>
                            </div>
                            <div class="bg-orange-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-orange-600 text-3xl">remove_circle</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
                    <form method="GET" class="space-y-4">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="material-symbols-outlined text-gray-400">filter_alt</span>
                            <span class="font-medium text-gray-700">Filter Pencarian:</span>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Equipment</label>
                                <select name="equipment_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                    <option value="">Semua Equipment</option>
                                    <?php foreach ($allEquipment as $eq): ?>
                                        <option value="<?php echo $eq['id']; ?>" <?php echo $equipmentFilter == $eq['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($eq['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Pergerakan</label>
                                <select name="type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                    <option value="">Semua</option>
                                    <option value="in" <?php echo $typeFilter === 'in' ? 'selected' : ''; ?>>Masuk</option>
                                    <option value="out" <?php echo $typeFilter === 'out' ? 'selected' : ''; ?>>Keluar</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Alasan</label>
                                <select name="reason" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                    <option value="">Semua</option>
                                    <option value="purchase" <?php echo $reasonFilter === 'purchase' ? 'selected' : ''; ?>>Pembelian</option>
                                    <option value="donation" <?php echo $reasonFilter === 'donation' ? 'selected' : ''; ?>>Donasi</option>
                                    <option value="usage" <?php echo $reasonFilter === 'usage' ? 'selected' : ''; ?>>Pemakaian</option>
                                    <option value="disposal" <?php echo $reasonFilter === 'disposal' ? 'selected' : ''; ?>>Disposal</option>
                                    <option value="maintenance" <?php echo $reasonFilter === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    <option value="adjustment" <?php echo $reasonFilter === 'adjustment' ? 'selected' : ''; ?>>Penyesuaian</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Dari Tanggal</label>
                                <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Sampai Tanggal</label>
                                <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                            </div>
                        </div>
                        
                        <div class="flex gap-3">
                            <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors font-medium text-sm">
                                Terapkan Filter
                            </button>
                            <a href="stock_movements.php" class="px-6 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium text-sm">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Movements Table -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900">Riwayat Pergerakan (Latest 200)</h2>
                    </div>

                    <?php if (empty($movements)): ?>
                        <div class="p-12 text-center">
                            <span class="material-symbols-outlined text-gray-300 text-6xl">inbox</span>
                            <p class="text-gray-500 mt-4">Tidak ada pergerakan stok dengan filter yang dipilih</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Waktu</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Equipment</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tipe</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Jumlah</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Alasan</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Stok</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Oleh</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($movements as $movement): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-900"><?php echo date('d M Y', strtotime($movement['created_at'])); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo date('H:i:s', strtotime($movement['created_at'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="font-medium text-gray-900"><?php echo htmlspecialchars($movement['equipment_name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($movement['code']); ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($movement['movement_type'] === 'in'): ?>
                                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                        <span class="material-symbols-outlined text-sm">arrow_downward</span>
                                                        Masuk
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                        <span class="material-symbols-outlined text-sm">arrow_upward</span>
                                                        Keluar
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="text-lg font-bold <?php echo $movement['movement_type'] === 'in' ? 'text-green-600' : 'text-red-600'; ?>">
                                                    <?php echo $movement['movement_type'] === 'in' ? '+' : '-'; ?>
                                                    <?php echo $movement['quantity']; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $reasonLabels = [
                                                    'purchase' => ['Pembelian', 'bg-blue-100 text-blue-800'],
                                                    'donation' => ['Donasi', 'bg-purple-100 text-purple-800'],
                                                    'usage' => ['Pemakaian', 'bg-orange-100 text-orange-800'],
                                                    'disposal' => ['Disposal', 'bg-red-100 text-red-800'],
                                                    'maintenance' => ['Maintenance', 'bg-yellow-100 text-yellow-800'],
                                                    'adjustment' => ['Penyesuaian', 'bg-gray-100 text-gray-800']
                                                ];
                                                $reason = $reasonLabels[$movement['reason']] ?? ['Unknown', 'bg-gray-100 text-gray-800'];
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $reason[1]; ?>">
                                                    <?php echo $reason[0]; ?>
                                                </span>
                                                <?php if ($movement['reference_type']): ?>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        Ref: <?php echo $movement['reference_type']; ?> #<?php echo $movement['reference_id']; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-sm text-gray-500"><?php echo $movement['previous_stock']; ?></span>
                                                    <span class="material-symbols-outlined text-gray-400 text-sm">arrow_forward</span>
                                                    <span class="text-sm font-semibold text-gray-900"><?php echo $movement['new_stock']; ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($movement['created_by_name']); ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($movement['notes']): ?>
                                                    <div class="text-sm text-gray-600 max-w-xs" title="<?php echo htmlspecialchars($movement['notes']); ?>">
                                                        <?php echo htmlspecialchars(substr($movement['notes'], 0, 40)) . (strlen($movement['notes']) > 40 ? '...' : ''); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Info -->
                <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex gap-2">
                        <span class="material-symbols-outlined text-blue-600">info</span>
                        <div class="text-sm text-blue-800">
                            <p class="font-medium">Informasi</p>
                            <ul class="mt-2 space-y-1 list-disc list-inside">
                                <li>Menampilkan maksimal 200 record terbaru</li>
                                <li>Gunakan filter untuk mempersempit pencarian</li>
                                <li>Data ini adalah log audit yang tidak bisa diubah</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            
            body {
                background: white;
            }
            
            main {
                overflow: visible !important;
            }
        }
    </style>
</body>

</html>
