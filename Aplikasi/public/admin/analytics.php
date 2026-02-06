<?php
/**
 * Admin - Predictive & Prescriptive Analytics Dashboard
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Report.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

requireAdmin();
$pageTitle = 'Predictive Analytics Dashboard';
$reportModel = new Report();
$db = Database::getInstance()->getConnection();

// --- 1. DATA GATHERING FOR ANALYTICS ---

// A. KPI Cards Data
$stmt = $db->query("SELECT COUNT(*) as total FROM equipment");
$totalEquipment = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Assets in good condition %
$stmt = $db->query("SELECT 
    COUNT(*) as total, 
    SUM(CASE WHEN current_condition = 'baik' THEN 1 ELSE 0 END) as good 
    FROM equipment");
$conditionStats = $stmt->fetch(PDO::FETCH_ASSOC);
$goodConditionPct = $conditionStats['total'] > 0 ? round(($conditionStats['good'] / $conditionStats['total']) * 100, 1) : 0;

// Maintenance Cost YoY (Current Year vs Previous Year)
$currentYear = date('Y');
$stmt = $db->query("SELECT SUM(cost) as total FROM maintenance_history WHERE YEAR(performed_date) = $currentYear");
$maintenanceCostYear = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Assets Needing Maintenance (Damaged or Maintenance status)
$stmt = $db->query("SELECT COUNT(*) as total FROM equipment WHERE current_condition IN ('rusak_ringan', 'rusak_berat', 'maintenance')");
$assetsNeedingMaintenance = $stmt->fetch(PDO::FETCH_ASSOC)['total'];


// B. PREDICTIVE ANALYTICS LOGIC

// 1. Predict Failure Rate (Based on equipment age & past maintenance frequency)
// Logic: Items with > 2 maintenance records in last year OR older than 5 years are "High Risk"
$stmt = $db->query("
    SELECT * FROM v_equipment_damage_stats
    ORDER BY damage_count DESC
    LIMIT 10
");
$highRiskAssets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Predict Optimal Maintenance Schedule
// Logic: Items with high borrowing status but no recent maintenance (last 6 months)
$stmt = $db->query("
    SELECT e.name, e.code, e.location, COUNT(b.id) as borrow_count
    FROM equipment e
    LEFT JOIN borrowings b ON e.id = b.equipment_id AND b.borrow_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    LEFT JOIN maintenance_history mh ON e.id = mh.equipment_id AND mh.performed_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    WHERE mh.id IS NULL
    GROUP BY e.id
    ORDER BY borrow_count DESC
    LIMIT 5
");
$maintenanceRecommendations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Forecast Borrowing Demand (Simple Moving Average)
// Get last 6 months borrowing data
$stmt = $db->query("
    SELECT DATE_FORMAT(borrow_date, '%Y-%m') as month, COUNT(*) as count
    FROM borrowings
    WHERE borrow_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$historicalDemand = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for chart & simple forecast
$chartLabels = [];
$chartData = [];
$totalDemand = 0;
$countMonths = 0;

foreach ($historicalDemand as $data) {
    $chartLabels[] = date('M Y', strtotime($data['month'] . '-01'));
    $chartData[] = (int) $data['count'];
    $totalDemand += (int) $data['count'];
    $countMonths++;
}

// Predict next month (Average + Trend Adjustment - simplified as Average for MVP)
$predictedDemand = $countMonths > 0 ? ceil($totalDemand / $countMonths) : 0;
// Add prediction to chart data
$chartLabels[] = 'Next Month (Pred)';
$chartData[] = $predictedDemand;


// C. PRESCRIPTIVE RECOMMENDATIONS ENGINE
$recommendations = [];

// Recommendation 1: Maintenance
foreach ($maintenanceRecommendations as $item) {
    if ($item['borrow_count'] > 5) {
        $recommendations[] = [
            'type' => 'maintenance',
            'severity' => 'high',
            'message' => "Alat <strong>{$item['name']}</strong> ({$item['code']}) sudah dipinjam {$item['borrow_count']} kali dalam 6 bulan terakhir tanpa maintenance.",
            'action' => "Jadwalkan maintenance preventif segera."
        ];
    }
}

// Recommendation 2: High Risk / Replacement
foreach ($highRiskAssets as $item) {
    if ($item['damage_count'] > 2) {
        $recommendations[] = [
            'type' => 'risk',
            'severity' => 'critical',
            'message' => "Alat <strong>{$item['name']}</strong> ({$item['code']}) sering rusak ({$item['damage_count']}x dalam setahun).",
            'action' => "Pertimbangkan penggantian unit baru."
        ];
    }
}

// Recommendation 3: Stock Levels (Mocked logic for now as 'min_stock' isn't in schema, using random check)
$stmt = $db->query("SELECT name, stock FROM equipment WHERE stock < 2 ORDER BY stock ASC LIMIT 3");
$lowStockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($lowStockItems as $item) {
    $recommendations[] = [
        'type' => 'stock',
        'severity' => 'medium',
        'message' => "Stok <strong>{$item['name']}</strong> tinggal {$item['stock']} unit.",
        'action' => "Rencanakan pengadaan untuk menghindari kehabisan stok."
    ];
}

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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
                <h2 class="text-xl font-bold text-[#181410]">Predictive & Prescriptive Analytics</h2>
            </div>
            <div class="text-sm font-medium text-gray-500">
                AI Insight Engine v1.0
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-6">

                <!-- 1. EXECUTIVE KPI CARDS -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-blue-500">
                        <div class="flex flex-col">
                            <span class="text-gray-500 text-sm font-medium">Total Assets</span>
                            <span class="text-3xl font-bold text-gray-900 mt-2"><?php echo $totalEquipment; ?></span>
                            <span class="text-blue-600 text-xs font-semibold mt-1">Recorded Items</span>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-green-500">
                        <div class="flex flex-col">
                            <span class="text-gray-500 text-sm font-medium">Assets in Good Condition</span>
                            <span class="text-3xl font-bold text-gray-900 mt-2"><?php echo $goodConditionPct; ?>%</span>
                            <span class="text-green-600 text-xs font-semibold mt-1">Operational Efficiency</span>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-orange-500">
                        <div class="flex flex-col">
                            <span class="text-gray-500 text-sm font-medium">Need Maintenance</span>
                            <span
                                class="text-3xl font-bold text-gray-900 mt-2"><?php echo $assetsNeedingMaintenance; ?></span>
                            <span class="text-orange-600 text-xs font-semibold mt-1">Action Required</span>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm p-6 border-l-4 border-red-500">
                        <div class="flex flex-col">
                            <span class="text-gray-500 text-sm font-medium">Maintenance Cost (YTD)</span>
                            <span class="text-3xl font-bold text-gray-900 mt-2">Rp
                                <?php echo number_format($maintenanceCostYear / 1000000, 1, ',', '.'); ?>M</span>
                            <span class="text-red-600 text-xs font-semibold mt-1">Est. Rp
                                <?php echo number_format($maintenanceCostYear, 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- 2. PRESCRIPTIVE RECOMMENDATIONS -->
                <div class="bg-gradient-to-r from-[#23180f] to-[#3a2a1d] rounded-2xl p-6 shadow-lg text-white">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-white/10 p-2 rounded-lg backdrop-blur-sm animate-pulse">
                            <span class="material-symbols-outlined text-primary">auto_awesome</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold">Prescriptive Recommendations</h3>
                            <p class="text-white/60 text-sm">Automated insights based on historical patterns</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php if (empty($recommendations)): ?>
                            <div class="col-span-full text-center py-6 bg-white/5 rounded-xl border border-white/10">
                                <span class="material-symbols-outlined text-3xl text-green-400 mb-2">check_circle</span>
                                <p class="text-white/80 font-medium">System Optimal - No urgent actions required.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recommendations as $rec):
                                $bgClass = $rec['severity'] === 'critical' ? 'bg-red-500/20 border-red-500/30' :
                                    ($rec['severity'] === 'high' ? 'bg-orange-500/20 border-orange-500/30' : 'bg-blue-500/20 border-blue-500/30');
                                $icon = $rec['type'] === 'maintenance' ? 'build' :
                                    ($rec['type'] === 'stock' ? 'inventory_2' : 'warning');
                                $title = $rec['type'] === 'maintenance' ? 'Maintenance Advice' :
                                    ($rec['type'] === 'stock' ? 'Stock Alert' : 'Risk Warning');
                                ?>
                                <div class="backdrop-blur-sm rounded-xl p-4 border <?php echo $bgClass; ?> flex flex-col">
                                    <div class="flex justify-between items-start mb-3">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="material-symbols-outlined text-sm opacity-70"><?php echo $icon; ?></span>
                                            <span
                                                class="text-xs font-bold uppercase tracking-wider opacity-70"><?php echo $title; ?></span>
                                        </div>
                                        <?php if ($rec['severity'] === 'high' || $rec['severity'] === 'critical'): ?>
                                            <span
                                                class="px-2 py-0.5 bg-white/10 rounded text-[10px] font-bold text-white">URGENT</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-sm font-medium mb-3 flex-1 leading-relaxed">
                                        <?php echo $rec['message']; ?>
                                    </p>
                                    <div class="mt-auto pt-3 border-t border-white/10">
                                        <div class="flex items-start gap-2 text-primary-light">
                                            <span class="material-symbols-outlined text-xs mt-0.5">lightbulb</span>
                                            <span class="text-xs font-semibold italic"><?php echo $rec['action']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 3. DETAILED CHARTS SECTION -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                    <!-- Asset Health Distribution -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3
                            class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-6 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">pie_chart</span>
                            Asset Health Distribution
                        </h3>
                        <div class="relative h-64">
                            <canvas id="healthChart"></canvas>
                        </div>
                    </div>

                    <!-- Usage & Demand Forecast -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3
                            class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-6 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">trending_up</span>
                            Borrowing Demand Forecast
                        </h3>
                        <div class="relative h-64">
                            <canvas id="forecastChart"></canvas>
                        </div>
                    </div>

                    <!-- Maintenance Cost Trend -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                        <h3
                            class="text-sm font-bold text-gray-900 uppercase tracking-wide mb-6 flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">monitoring</span>
                            Top Damaged Assets (High Risk)
                        </h3>
                        <!-- Table for Top Damaged -->
                        <div class="overflow-y-auto h-64 pr-2">
                            <?php if (empty($highRiskAssets)): ?>
                                <p class="text-center text-gray-400 text-sm mt-10">No failure data recorded yet.</p>
                            <?php else: ?>
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 text-gray-500 font-medium">
                                        <tr>
                                            <th class="px-2 py-2 text-left">Asset</th>
                                            <th class="px-2 py-2 text-center">Failures</th>
                                            <th class="px-2 py-2 text-right">Risk Score</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach ($highRiskAssets as $asset):
                                            $riskScore = min(100, $asset['damage_count'] * 20);
                                            ?>
                                            <tr>
                                                <td class="px-2 py-3">
                                                    <div class="font-bold text-gray-800"><?php echo $asset['name']; ?></div>
                                                    <div class="text-xs text-gray-400"><?php echo $asset['code']; ?></div>
                                                </td>
                                                <td class="px-2 py-3 text-center"><?php echo $asset['damage_count']; ?>
                                                </td>
                                                <td class="px-2 py-3 text-right">
                                                    <span
                                                        class="inline-block px-2 py-1 rounded text-xs font-bold <?php echo $riskScore > 50 ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-700'; ?>">
                                                        <?php echo $riskScore; ?>%
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- 4. MAINTENANCE SCHEDULE RECOMMENDATION -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wide flex items-center gap-2">
                            <span class="material-symbols-outlined text-gray-400">schedule</span>
                            Predicted Maintenance Schedule
                        </h3>
                        <span class="text-xs font-medium bg-blue-50 text-blue-600 px-2 py-1 rounded">Next 30 Days</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php if (empty($maintenanceRecommendations)): ?>
                            <div class="col-span-full text-center py-6 text-gray-400 text-sm">
                                No specific maintenance schedules recommended at this time.
                            </div>
                        <?php else: ?>
                            <?php foreach ($maintenanceRecommendations as $item): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition-colors">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <h4 class="font-bold text-gray-800"><?php echo $item['name']; ?></h4>
                                            <p class="text-xs text-gray-500 mb-2"><?php echo $item['location']; ?></p>
                                        </div>
                                        <div class="bg-blue-50 text-blue-600 p-1 rounded">
                                            <span class="material-symbols-outlined text-base">calendar_add_on</span>
                                        </div>
                                    </div>
                                    <div class="mt-2 space-y-1">
                                        <div class="flex justify-between text-xs">
                                            <span class="text-gray-500">Usage Load:</span>
                                            <span class="font-bold text-gray-700"><?php echo $item['borrow_count']; ?>
                                                borrowings</span>
                                        </div>
                                        <div class="flex justify-between text-xs">
                                            <span class="text-gray-500">Recommended Date:</span>
                                            <span class="font-bold text-primary">ASAP (Predicted)</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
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

        // --- CHARTS CONFIGURATION ---

        // 1. Asset Health Chart
        const healthCtx = document.getElementById('healthChart').getContext('2d');
        new Chart(healthCtx, {
            type: 'doughnut',
            data: {
                labels: ['Good Condition', 'Minor Damage', 'Major Damage', 'Lost'],
                datasets: [{
                    data: [
                        <?php
                        // Query for exact numbers for the chart
                        $stmt = $db->query("SELECT 
                            SUM(CASE WHEN current_condition = 'baik' THEN 1 ELSE 0 END) as c1,
                            SUM(CASE WHEN current_condition = 'rusak_ringan' THEN 1 ELSE 0 END) as c2,
                            SUM(CASE WHEN current_condition = 'rusak_berat' THEN 1 ELSE 0 END) as c3,
                            SUM(CASE WHEN current_condition = 'hilang' THEN 1 ELSE 0 END) as c4
                            FROM equipment");
                        $counts = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo "{$counts['c1']}, {$counts['c2']}, {$counts['c3']}, {$counts['c4']}";
                        ?>
                    ],
                    backgroundColor: ['#22c55e', '#f59e0b', '#ef4444', '#64748b'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            usePointStyle: true,
                            font: { family: 'Manrope', size: 11 }
                        }
                    }
                },
                cutout: '70%'
            }
        });

        // 2. Forecasting Chart
        const forecastCtx = document.getElementById('forecastChart').getContext('2d');
        const forecastLabels = <?php echo json_encode($chartLabels); ?>;
        const forecastData = <?php echo json_encode($chartData); ?>;

        new Chart(forecastCtx, {
            type: 'line',
            data: {
                labels: forecastLabels,
                datasets: [{
                    label: 'Actual Borrowings',
                    data: forecastData, // Note: Last data point is prediction, ideally we split them but for simplistic view we join
                    borderColor: '#ff7300',
                    backgroundColor: 'rgba(255, 115, 0, 0.1)',
                    tension: 0.3,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#ff7300',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [2, 4] }
                    },
                    x: {
                        grid: { display: false }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += context.parsed.y;
                                    if (context.dataIndex === forecastLabels.length - 1) {
                                        label += ' (Predicted)';
                                    }
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>