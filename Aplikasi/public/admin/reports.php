<?php
/**
 * Admin - Reports & Analytics (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireAdmin();
$pageTitle = 'Laporan & Analitik';
$reportModel = new Report();

$reportType = $_GET['type'] ?? 'asset_health';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$reportData = null;
if ($reportType === 'borrowing') {
    $reportData = $reportModel->getBorrowingReport($startDate, $endDate);
} elseif ($reportType === 'complaint') {
    $reportData = $reportModel->getComplaintReport(null, $startDate, $endDate);
} elseif ($reportType === 'asset_health') {
    $reportData = $reportModel->getAssetHealthReport();
}

// Params for export
$exportParams = [
    'type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate
];
$exportUrl = 'export_report.php?' . http_build_query($exportParams);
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
        @media print {

            aside,
            .no-print,
            #mobile-menu-btn {
                display: none !important;
            }

            body,
            main,
            .overflow-y-auto {
                overflow: visible !important;
                height: auto !important;
                background-color: white !important;
                display: block !important;
            }

            main {
                padding: 0 !important;
                margin: 0 !important;
            }

            header {
                position: static !important;
                border-bottom: 2px solid #000 !important;
                padding: 20px 0 !important;
                margin-bottom: 20px !important;
            }

            .bg-background-light {
                background-color: white !important;
            }

            .shadow-sm {
                box-shadow: none !important;
                border: 1px solid #ccc !important;
            }

            /* Force colors for printing charts/graphs if needed */
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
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
                <h2 class="text-xl font-bold text-[#181410]">Laporan & Analitik</h2>
            </div>
            <div class="flex items-center gap-3 no-print">
                <a href="<?php echo $exportUrl; ?>"
                    class="bg-green-600 hover:bg-green-700 text-white text-sm font-bold py-2 px-4 rounded-lg flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">table_view</span>
                    Export Excel
                </a>
                <button onclick="window.print()"
                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">print</span>
                    Print
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-6">

                <!-- Report Type Selection -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 no-print">
                    <form method="GET" class="flex gap-4 items-end flex-wrap">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Jenis Laporan</label>
                            <select name="type"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                <option value="asset_health" <?php echo $reportType === 'asset_health' ? 'selected' : ''; ?>>Asset Health Report</option>
                                <option value="borrowing" <?php echo $reportType === 'borrowing' ? 'selected' : ''; ?>>
                                    Laporan Peminjaman</option>
                                <option value="complaint" <?php echo $reportType === 'complaint' ? 'selected' : ''; ?>>
                                    Laporan Pengaduan</option>
                            </select>
                        </div>

                        <?php if ($reportType !== 'asset_health'): ?>
                            <div class="flex-1 min-w-[150px]">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Tanggal Mulai</label>
                                <input type="date" name="start_date"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    value="<?php echo $startDate; ?>">
                            </div>
                            <div class="flex-1 min-w-[150px]">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Tanggal Akhir</label>
                                <input type="date" name="end_date"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    value="<?php echo $endDate; ?>">
                            </div>
                        <?php endif; ?>

                        <button type="submit"
                            class="bg-primary hover:bg-primary-dark text-white font-bold py-2 px-6 rounded-lg transition-colors">
                            Generate Laporan
                        </button>
                    </form>
                </div>

                <!-- Asset Health Report -->
                <?php if ($reportType === 'asset_health' && $reportData): ?>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                            <div class="text-sm text-gray-500 mb-1">Baik</div>
                            <div class="text-2xl font-bold text-green-600">
                                <?php echo $reportData['summary']['good_condition']; ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                            <div class="text-sm text-gray-500 mb-1">Rusak Ringan</div>
                            <div class="text-2xl font-bold text-yellow-600">
                                <?php echo $reportData['summary']['minor_damage']; ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                            <div class="text-sm text-gray-500 mb-1">Rusak Berat</div>
                            <div class="text-2xl font-bold text-red-600">
                                <?php echo $reportData['summary']['major_damage']; ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                            <div class="text-sm text-gray-500 mb-1">Maintenance</div>
                            <div class="text-2xl font-bold text-blue-600">
                                <?php echo $reportData['summary']['maintenance']; ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                            <div class="text-sm text-gray-500 mb-1">Hilang</div>
                            <div class="text-2xl font-bold text-gray-600"><?php echo $reportData['summary']['lost']; ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                            <div class="text-sm text-gray-500 mb-1">Health Score</div>
                            <div class="text-2xl font-bold text-primary">
                                <?php echo $reportData['summary']['health_percentage']; ?>%
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($reportData['maintenance_needed'])): ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                            <div class="p-6 border-b border-gray-100">
                                <h3 class="text-lg font-bold text-gray-900">Equipment yang Perlu Maintenance</h3>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Kode</th>
                                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Nama</th>
                                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Kategori
                                            </th>
                                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Kondisi
                                            </th>
                                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Riwayat
                                                Kerusakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($reportData['maintenance_needed'] as $item): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-6 py-4 text-sm font-mono text-gray-600">
                                                    <?php echo htmlspecialchars($item['code']); ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </td>
                                                <td class="px-6 py-4 text-sm text-gray-600">
                                                    <?php echo htmlspecialchars($item['category_name']); ?>
                                                </td>
                                                <td class="px-6 py-4"><?php echo getConditionBadge($item['current_condition']); ?>
                                                </td>
                                                <td class="px-6 py-4"><span
                                                        class="bg-red-100 text-red-700 text-xs font-bold px-2 py-1 rounded"><?php echo $item['damage_history_count']; ?>
                                                        kali</span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Borrowing Report -->
                <?php if ($reportType === 'borrowing' && $reportData): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-bold text-gray-900">Laporan Peminjaman
                                (<?php echo formatDate($startDate); ?> - <?php echo formatDate($endDate); ?>)</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-2 gap-4 mb-6">
                                <div class="bg-blue-50 rounded-lg p-4">
                                    <div class="text-sm text-blue-600 mb-1">Total Peminjaman</div>
                                    <div class="text-3xl font-bold text-blue-700">
                                        <?php echo $reportData['statistics']['total']; ?>
                                    </div>
                                </div>
                                <div class="bg-green-50 rounded-lg p-4">
                                    <div class="text-sm text-green-600 mb-1">Total Quantity</div>
                                    <div class="text-3xl font-bold text-green-700">
                                        <?php echo $reportData['statistics']['total_quantity']; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                                Tanggal</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                                Peminjam</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                                Equipment</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Qty
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($reportData['data'] as $item): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 text-sm text-gray-600">
                                                    <?php echo formatDate($item['borrow_date']); ?>
                                                </td>
                                                <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                                                    <?php echo htmlspecialchars($item['borrower_name']); ?>
                                                </td>
                                                <td class="px-4 py-3 text-sm text-gray-600">
                                                    <?php echo htmlspecialchars($item['equipment_name']); ?>
                                                </td>
                                                <td class="px-4 py-3"><span
                                                        class="bg-blue-100 text-blue-700 text-xs font-bold px-2 py-1 rounded"><?php echo $item['quantity']; ?></span>
                                                </td>
                                                <td class="px-4 py-3"><?php echo getStatusBadge($item['status']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Complaint Report -->
                <?php if ($reportType === 'complaint' && $reportData): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-bold text-gray-900">Laporan Pengaduan
                                (<?php echo formatDate($startDate); ?> - <?php echo formatDate($endDate); ?>)</h3>
                        </div>
                        <div class="p-6">
                            <div class="bg-purple-50 rounded-lg p-4 mb-6">
                                <div class="text-sm text-purple-600 mb-1">Total Pengaduan</div>
                                <div class="text-3xl font-bold text-purple-700">
                                    <?php echo $reportData['statistics']['total']; ?>
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                                Tanggal</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Judul
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                                Pelapor</th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Lokasi
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status
                                            </th>
                                            <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                                Prioritas</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($reportData['data'] as $item): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 text-sm text-gray-600">
                                                    <?php echo formatDate($item['created_at']); ?>
                                                </td>
                                                <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                                                    <?php echo htmlspecialchars($item['title']); ?>
                                                </td>
                                                <td class="px-4 py-3 text-sm text-gray-600">
                                                    <?php echo htmlspecialchars($item['reporter_name']); ?>
                                                </td>
                                                <td class="px-4 py-3 text-sm text-gray-600">
                                                    <?php echo htmlspecialchars($item['location']); ?>
                                                </td>
                                                <td class="px-4 py-3"><?php echo getComplaintStatusBadge($item['status']); ?>
                                                </td>
                                                <td class="px-4 py-3"><?php echo getPriorityBadge($item['priority']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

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