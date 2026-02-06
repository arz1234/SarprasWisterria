<?php
/**
 * Equipment Damage Filter & Visual Enhancement
 * Features: Filter by condition, visual alerts, statistics
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

requireAdmin();
$pageTitle = 'Status Kondisi Equipment';

$db = getDB();
$equipmentModel = new Equipment();

// Get filter
$filter = $_GET['condition'] ?? 'all';

// Build query based on filter
$sql = "SELECT e.*, c.name as category_name 
        FROM equipment e 
        LEFT JOIN categories c ON e.category_id = c.id 
        WHERE e.deleted_at IS NULL";

if ($filter !== 'all') {
    $sql .= " AND e.current_condition = :condition";
}

$sql .= " ORDER BY 
    CASE e.current_condition
        WHEN 'rusak_berat' THEN 1
        WHEN 'hilang' THEN 2
        WHEN 'rusak_ringan' THEN 3
        WHEN 'maintenance' THEN 4
        WHEN 'baik' THEN 5
    END,
    e.name ASC";

$stmt = $db->prepare($sql);
if ($filter !== 'all') {
    $stmt->bindParam(':condition', $filter);
}
$stmt->execute();
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = $db->query("
    SELECT 
        current_condition,
        COUNT(*) as count,
        SUM(stock) as total_stock
    FROM equipment 
    WHERE deleted_at IS NULL
    GROUP BY current_condition
")->fetchAll(PDO::FETCH_ASSOC);

$statsMap = ['baik' => 0, 'rusak_ringan' => 0, 'rusak_berat' => 0, 'maintenance' => 0, 'hilang' => 0];
foreach ($stats as $stat) {
    $statsMap[$stat['current_condition']] = [
        'count' => $stat['count'],
        'stock' => $stat['total_stock']
    ];
}
?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>
        <?php echo $pageTitle; ?> - Sarpras IBI
    </title>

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
                <h2 class="text-xl font-bold text-[#181410]">📊 Status Kondisi Equipment</h2>
            </div>
            <a href="equipment.php"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                Kembali
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto">

                <!-- Statistics Cards -->
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
                    <a href="?condition=baik"
                        class="bg-white p-4 rounded-xl shadow-sm border-2 <?php echo $filter === 'baik' ? 'border-green-500 ring-2 ring-green-500/20' : 'border-gray-100 hover:border-green-300'; ?> transition-all cursor-pointer group">
                        <div class="flex items-center justify-between mb-2">
                            <span class="material-symbols-outlined text-green-500 text-3xl">check_circle</span>
                            <span class="text-sm text-gray-500">Baik</span>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">
                            <?php echo $statsMap['baik']['count'] ?? 0; ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Stock:
                            <?php echo $statsMap['baik']['stock'] ?? 0; ?> unit
                        </div>
                    </a>

                    <a href="?condition=rusak_ringan"
                        class="bg-white p-4 rounded-xl shadow-sm border-2 <?php echo $filter === 'rusak_ringan' ? 'border-yellow-500 ring-2 ring-yellow-500/20' : 'border-gray-100 hover:border-yellow-300'; ?> transition-all cursor-pointer group">
                        <div class="flex items-center justify-between mb-2">
                            <span class="material-symbols-outlined text-yellow-500 text-3xl">build</span>
                            <span class="text-sm text-gray-500">Rusak Ringan</span>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">
                            <?php echo $statsMap['rusak_ringan']['count'] ?? 0; ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Stock:
                            <?php echo $statsMap['rusak_ringan']['stock'] ?? 0; ?> unit
                        </div>
                    </a>

                    <a href="?condition=rusak_berat"
                        class="bg-white p-4 rounded-xl shadow-sm border-2 <?php echo $filter === 'rusak_berat' ? 'border-red-500 ring-2 ring-red-500/20' : 'border-gray-100 hover:border-red-300'; ?> transition-all cursor-pointer group">
                        <div class="flex items-center justify-between mb-2">
                            <span class="material-symbols-outlined text-red-500 text-3xl">report_problem</span>
                            <span class="text-sm text-gray-500">Rusak Berat</span>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">
                            <?php echo $statsMap['rusak_berat']['count'] ?? 0; ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Stock:
                            <?php echo $statsMap['rusak_berat']['stock'] ?? 0; ?> unit
                        </div>
                    </a>

                    <a href="?condition=maintenance"
                        class="bg-white p-4 rounded-xl shadow-sm border-2 <?php echo $filter === 'maintenance' ? 'border-blue-500 ring-2 ring-blue-500/20' : 'border-gray-100 hover:border-blue-300'; ?> transition-all cursor-pointer group">
                        <div class="flex items-center justify-between mb-2">
                            <span class="material-symbols-outlined text-blue-500 text-3xl">handyman</span>
                            <span class="text-sm text-gray-500">Maintenance</span>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">
                            <?php echo $statsMap['maintenance']['count'] ?? 0; ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Stock:
                            <?php echo $statsMap['maintenance']['stock'] ?? 0; ?> unit
                        </div>
                    </a>

                    <a href="?condition=hilang"
                        class="bg-white p-4 rounded-xl shadow-sm border-2 <?php echo $filter === 'hilang' ? 'border-gray-500 ring-2 ring-gray-500/20' : 'border-gray-100 hover:border-gray-300'; ?> transition-all cursor-pointer group">
                        <div class="flex items-center justify-between mb-2">
                            <span class="material-symbols-outlined text-gray-500 text-3xl">search_off</span>
                            <span class="text-sm text-gray-500">Hilang</span>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">
                            <?php echo $statsMap['hilang']['count'] ?? 0; ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Stock:
                            <?php echo $statsMap['hilang']['stock'] ?? 0; ?> unit
                        </div>
                    </a>
                </div>

                <!-- Current Filter Label -->
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-900">
                        <?php
                        $filterLabels = [
                            'all' => 'Semua Equipment',
                            'baik' => '✅ Equipment dalam Kondisi Baik',
                            'rusak_ringan' => '⚠️ Equipment Rusak Ringan - Perlu Perbaikan',
                            'rusak_berat' => '🚨 Equipment Rusak Berat - Prioritas Tinggi!',
                            'maintenance' => '🔧 Equipment dalam Maintenance',
                            'hilang' => '❌ Equipment Hilang'
                        ];
                        echo $filterLabels[$filter] ?? 'Semua Equipment';
                        ?>
                    </h3>
                    <?php if ($filter !== 'all'): ?>
                        <a href="?condition=all"
                            class="text-sm text-blue-600 hover:text-blue-700 font-semibold flex items-center gap-1">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                            Reset Filter
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Equipment Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                        Equipment
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                        Kategori
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Stock
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Kondisi
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php
                                $conditionStyles = [
                                    'baik' => ['bg' => 'bg-green-50', 'text' => 'text-green-900', 'badge' => 'bg-green-100 text-green-700', 'icon' => 'check_circle', 'icon_color' => 'text-green-600'],
                                    'rusak_ringan' => ['bg' => 'bg-yellow-50', 'text' => 'text-yellow-900', 'badge' => 'bg-yellow-100 text-yellow-700', 'icon' => 'build', 'icon_color' => 'text-yellow-600'],
                                    'rusak_berat' => ['bg' => 'bg-red-50', 'text' => 'text-red-900', 'badge' => 'bg-red-100 text-red-700', 'icon' => 'report_problem', 'icon_color' => 'text-red-600'],
                                    'maintenance' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-900', 'badge' => 'bg-blue-100 text-blue-700', 'icon' => 'handyman', 'icon_color' => 'text-blue-600'],
                                    'hilang' => ['bg' => 'bg-gray-50', 'text' => 'text-gray-900', 'badge' => 'bg-gray-100 text-gray-700', 'icon' => 'search_off', 'icon_color' => 'text-gray-600']
                                ];
                                ?>
                                <?php foreach ($equipment as $item): ?>
                                    <?php
                                    $condition = $item['current_condition'];
                                    $style = $conditionStyles[$condition] ?? $conditionStyles['baik'];
                                    ?>
                                    <tr class="hover:bg-gray-50 <?php echo $style['bg']; ?> transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="material-symbols-outlined <?php echo $style['icon_color']; ?> text-2xl">
                                                    <?php echo $style['icon']; ?>
                                                </span>
                                                <div>
                                                    <p class="font-semibold <?php echo $style['text']; ?>">
                                                        <?php echo htmlspecialchars($item['name']); ?>
                                                    </p>
                                                    <p class="text-xs text-gray-500 font-mono">
                                                        <?php echo htmlspecialchars($item['code']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600">
                                            <?php echo htmlspecialchars($item['category_name'] ?? '-'); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm font-bold text-gray-900">
                                                <?php echo $item['stock']; ?> unit
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="<?php echo $style['badge']; ?> text-xs font-bold px-3 py-1 rounded-full">
                                                <?php echo ucfirst(str_replace('_', ' ', $condition)); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <a href="equipment.php?edit=<?php echo $item['id']; ?>"
                                                class="text-blue-600 hover:text-blue-700 font-semibold text-sm flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[18px]">edit</span>
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($equipment)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center">
                                            <span class="material-symbols-outlined text-gray-300 text-5xl mb-2">
                                                inventory_2
                                            </span>
                                            <p class="text-gray-500 font-medium">Tidak ada equipment dengan kondisi ini
                                            </p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }
    </script>
</body>

</html>