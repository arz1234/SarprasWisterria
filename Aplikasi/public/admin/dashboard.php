<?php
/**
 * Admin Dashboard - Modern Design
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Report.php';
require_once __DIR__ . '/../../src/models/Complaint.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

// Require admin role
requireAdmin();

$pageTitle = 'Dashboard Admin';

// Get dashboard statistics
$reportModel = new Report();
$complaintModel = new Complaint();
$equipmentModel = new Equipment();

$stats = $reportModel->getDashboardStats();
$recentComplaints = $complaintModel->getRecent(5);
$currentUser = getCurrentUser();

// Get equipment stats for inventory
$db = getDB();
$inventoryStats = [];

// Get category-wise equipment availability - using Indonesian names
$categories = [
    'Projector' => 'Proyektor',
    'Laptop' => 'Laptop',
    'Speaker' => 'Speaker'
];

foreach ($categories as $key => $searchTerm) {
    $stmt = $db->prepare("SELECT 
        COALESCE(SUM(stock), 0) as total,
        COALESCE(SUM(CASE WHEN current_condition = 'baik' THEN stock ELSE 0 END), 0) as available
        FROM equipment 
        WHERE name LIKE ? AND deleted_at IS NULL");
    $stmt->execute(["%$searchTerm%"]);
    $result = $stmt->fetch();
    $total = $result['total'] ?: 1;
    $available = $result['available'] ?: 0;

    // ... existing stats fetching ...

    $inventoryStats[$key] = [
        'total' => $total,
        'available' => $available,
        'percentage' => $total > 0 ? round(($available / $total) * 100) : 0
    ];
}

// Tier 3.2: Analytics Data Fetching
// 1. Equipment per Location
$locStats = $db->query("
    SELECT l.name, COUNT(e.id) as count 
    FROM locations l 
    LEFT JOIN equipment e ON l.id = e.location_id 
    GROUP BY l.id, l.name
")->fetchAll(PDO::FETCH_ASSOC);

$locLabels = [];
$locData = [];
foreach ($locStats as $ls) {
    $locLabels[] = $ls['name'];
    $locData[] = $ls['count'];
}

// 2. Borrowings per Department (Using Users table filtering)
$deptStats = $db->query("
    SELECT d.name, COUNT(b.id) as count 
    FROM departments d
    JOIN users u ON d.id = u.department_id
    JOIN borrowings b ON u.id = b.user_id
    GROUP BY d.id, d.name
")->fetchAll(PDO::FETCH_ASSOC);

$deptLabels = [];
$deptData = [];
foreach ($deptStats as $ds) {
    if ($ds['count'] > 0) {
        $deptLabels[] = $ds['name'];
        $deptData[] = $ds['count'];
    }
}

?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras IBI</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                        "background-dark": "#23180f",
                    },
                    fontFamily: {
                        "display": ["Manrope", "sans-serif"],
                    },
                    borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "2xl": "1rem", "full": "9999px" },
                },
            },
        }
    </script>
    <style>
        .circular-chart {
            display: block;
            margin: 0 auto;
            max-width: 100%;
            max-height: 250px;
        }

        .circle-bg {
            fill: none;
            stroke: #f5f2f0;
            stroke-width: 3.8;
        }

        .circle {
            fill: none;
            stroke-width: 2.8;
            stroke-linecap: round;
            animation: progress 1s ease-out forwards;
        }

        @keyframes progress {
            0% {
                stroke-dasharray: 0 100;
            }
        }
    </style>
</head>

<body class="bg-background-light font-display text-[#181410] overflow-hidden h-screen flex">

    <!-- Sidebar -->
    <?php include __DIR__ . '/../../src/views/layouts/modern_admin_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <!-- Top Navigation -->
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <div class="flex items-center flex-1 gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-900" id="mobile-menu-btn">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h2 class="text-xl font-bold text-[#181410]">Dashboard</h2>
            </div>
            <div class="flex items-center gap-4">
                <button
                    class="relative p-2 text-gray-400 hover:text-primary hover:bg-primary-light rounded-lg transition-colors">
                    <span class="material-symbols-outlined">notifications</span>
                    <?php if ($stats['pending_complaints'] > 0): ?>
                        <span class="absolute top-2 right-2 size-2 bg-red-500 rounded-full border-2 border-white"></span>
                    <?php endif; ?>
                </button>
            </div>
        </header>

        <!-- Content Area -->
        <div class="flex-1 overflow-hidden flex flex-col lg:flex-row bg-[#FAFAFA]">
            <!-- Left Column: Stats & Recent Activity -->
            <div class="flex-1 overflow-y-auto p-6 lg:p-8">
                <div class="max-w-5xl mx-auto">

                    <!-- Statistics Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between mb-3">
                                <div class="bg-blue-50 rounded-lg p-2">
                                    <span class="material-symbols-outlined text-blue-600">inventory_2</span>
                                </div>
                                <span class="text-xs font-semibold text-gray-400">TOTAL</span>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?php echo $stats['total_equipment']; ?></h3>
                            <p class="text-sm text-gray-500 mt-1">Total Equipment</p>
                        </div>

                        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between mb-3">
                                <div class="bg-orange-50 rounded-lg p-2">
                                    <span class="material-symbols-outlined text-primary">calendar_month</span>
                                </div>
                                <span class="text-xs font-semibold text-gray-400">ACTIVE</span>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?php echo $stats['active_borrowings']; ?></h3>
                            <p class="text-sm text-gray-500 mt-1">Active Borrowings</p>
                        </div>

                        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between mb-3">
                                <div class="bg-red-50 rounded-lg p-2">
                                    <span class="material-symbols-outlined text-red-600">warning</span>
                                </div>
                                <span class="text-xs font-semibold text-gray-400">PENDING</span>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?php echo $stats['pending_complaints']; ?>
                            </h3>
                            <p class="text-sm text-gray-500 mt-1">Pending Complaints</p>
                        </div>

                        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between mb-3">
                                <div class="bg-green-50 rounded-lg p-2">
                                    <span class="material-symbols-outlined text-green-600">people</span>
                                </div>
                                <span class="text-xs font-semibold text-gray-400">USERS</span>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?php echo $stats['total_users']; ?></h3>
                            <p class="text-sm text-gray-500 mt-1">Active Users</p>
                        </div>
                    </div>


                    <!-- ANALYTICS CHARTS (Tier 3.2) -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-bold text-gray-900">Distribusi Aset per Lokasi</h3>
                                <span class="bg-primary/10 text-primary p-2 rounded-lg">
                                    <span class="material-symbols-outlined text-sm">location_on</span>
                                </span>
                            </div>
                            <div class="relative h-64">
                                <canvas id="locationChart"></canvas>
                            </div>
                        </div>
                        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="font-bold text-gray-900">Peminjaman per Departemen</h3>
                                <span class="bg-blue-50 text-blue-600 p-2 rounded-lg">
                                    <span class="material-symbols-outlined text-sm">domain</span>
                                </span>
                            </div>
                            <div class="relative h-64">
                                <canvas id="deptChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Complaints -->
                    <div class="mb-8">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-bold text-[#181410]">Recent Complaints</h2>
                            <a href="complaints.php"
                                class="text-primary text-sm font-semibold hover:text-primary-dark">View All</a>
                        </div>

                        <?php if (empty($recentComplaints)): ?>
                            <div class="bg-white rounded-xl p-8 text-center shadow-sm">
                                <span class="material-symbols-outlined text-gray-300 text-5xl mb-2">check_circle</span>
                                <p class="text-gray-500">No pending complaints</p>
                            </div>
                        <?php else: ?>
                            <div class="flex flex-col gap-3">
                                <?php foreach ($recentComplaints as $complaint):
                                    $priorityColors = [
                                        'high' => ['bg' => 'bg-red-50', 'text' => 'text-red-500', 'border' => 'border-l-red-500', 'badge' => 'bg-red-100 text-red-700'],
                                        'medium' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-500', 'border' => 'border-l-amber-400', 'badge' => 'bg-amber-100 text-amber-700'],
                                        'low' => ['bg' => 'bg-green-50', 'text' => 'text-green-600', 'border' => 'border-l-green-500', 'badge' => 'bg-green-100 text-green-700']
                                    ];
                                    $colors = $priorityColors[$complaint['priority']] ?? $priorityColors['low'];
                                    ?>
                                    <a href="complaints.php?view=<?php echo urlencode($complaint['id']); ?>"
                                        class="group block bg-white rounded-xl p-4 border-l-4 <?php echo $colors['border']; ?> shadow-sm hover:shadow-md transition-all focus:outline-none focus:ring-2 focus:ring-primary/30 focus:ring-offset-2">
                                        <div class="flex justify-between items-start gap-4">
                                            <div class="flex gap-3 flex-1">
                                                <div
                                                    class="size-10 rounded-lg <?php echo $colors['bg']; ?> flex items-center justify-center <?php echo $colors['text']; ?> shrink-0">
                                                    <span class="material-symbols-outlined text-xl">warning</span>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <h3
                                                            class="font-bold text-gray-900 group-hover:text-primary transition-colors truncate">
                                                            <?php echo htmlspecialchars($complaint['title']); ?>
                                                        </h3>
                                                        <span
                                                            class="<?php echo $colors['badge']; ?> text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wide whitespace-nowrap"><?php echo $complaint['priority']; ?></span>
                                                    </div>
                                                    <p class="text-sm text-gray-500 line-clamp-1">
                                                        <?php echo htmlspecialchars($complaint['description']); ?>
                                                    </p>
                                                    <div class="flex items-center gap-3 text-xs text-gray-400 font-medium mt-1">
                                                        <span class="flex items-center gap-1">
                                                            <span
                                                                class="material-symbols-outlined text-[14px]">location_on</span>
                                                            <?php echo htmlspecialchars($complaint['location']); ?>
                                                        </span>
                                                        <span class="flex items-center gap-1">
                                                            <span class="material-symbols-outlined text-[14px]">schedule</span>
                                                            <?php echo formatDate($complaint['created_at']); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            <span
                                                class="px-3 py-1 rounded-full bg-orange-50 text-orange-600 text-xs font-bold border border-orange-100 whitespace-nowrap">
                                                <?php echo ucfirst($complaint['status']); ?>
                                            </span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <!-- Right Column: Inventory Status -->
            <aside
                class="w-full lg:w-96 bg-white border-l border-[#f5f2f0] flex flex-col shrink-0 overflow-y-auto z-10">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold text-[#181410]">Inventory Status</h2>
                        <a class="text-primary text-sm font-semibold hover:text-primary-dark" href="equipment.php">View
                            All</a>
                    </div>

                    <!-- Inventory Cards -->
                    <div class="grid grid-cols-2 gap-4 mb-8">
                        <?php
                        $inventoryItems = [
                            ['name' => 'Projector', 'icon' => 'videocam', 'color' => 'text-primary'],
                            ['name' => 'Laptop', 'icon' => 'laptop_mac', 'color' => 'text-red-500'],
                            ['name' => 'Speaker', 'icon' => 'speaker', 'color' => 'text-primary']
                        ];

                        foreach ($inventoryItems as $item):
                            $stat = $inventoryStats[$item['name']] ?? ['total' => 0, 'available' => 0, 'percentage' => 0];
                            ?>
                            <div
                                class="col-span-1 bg-background-light rounded-xl p-4 flex flex-col items-center justify-center relative">
                                <div class="relative size-20 mb-3">
                                    <svg class="circular-chart <?php echo $item['color']; ?>" viewBox="0 0 36 36">
                                        <path class="circle-bg"
                                            d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831">
                                        </path>
                                        <path class="circle stroke-current"
                                            d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                                            stroke-dasharray="<?php echo $stat['percentage']; ?>, 100"></path>
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center flex-col">
                                        <span
                                            class="text-xs font-bold text-gray-900"><?php echo $stat['percentage']; ?>%</span>
                                    </div>
                                </div>
                                <h4 class="font-bold text-sm text-gray-800"><?php echo $item['name']; ?>s</h4>
                                <p class="text-[10px] text-gray-500">
                                    <?php echo $stat['available']; ?>/<?php echo $stat['total']; ?> Available
                                </p>
                                <?php if ($stat['percentage'] < 30): ?>
                                    <span class="absolute top-2 right-2 size-2 rounded-full bg-red-500 animate-pulse"></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-[#23180f] rounded-2xl p-5 text-white shadow-lg mb-6 relative overflow-hidden group">
                        <div
                            class="absolute -right-6 -top-6 w-24 h-24 bg-primary rounded-full opacity-20 group-hover:scale-110 transition-transform duration-500">
                        </div>
                        <h3 class="font-bold text-lg mb-1 relative z-10">Quick Actions</h3>
                        <p class="text-gray-400 text-xs mb-4 relative z-10">Manage equipment and borrowings</p>
                        <div class="space-y-2 relative z-10">
                            <a href="equipment.php"
                                class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-2 rounded-lg text-sm transition-colors flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-sm">add</span>
                                Add Equipment
                            </a>
                            <a href="borrowings.php"
                                class="w-full bg-white/10 hover:bg-white/20 text-white font-bold py-2 rounded-lg text-sm transition-colors flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-sm">calendar_month</span>
                                View Borrowings
                            </a>
                        </div>
                    </div>

                </div>
            </aside>
        </div>
    </main>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }

        // CHARTS CONFIGURATION
        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { family: 'Manrope', size: 11 }, usePointStyle: true }
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { display: false } },
                x: { grid: { display: false } }
            }
        };

        // 1. Location Chart (Pie/Doughnut)
        const ctxLoc = document.getElementById('locationChart').getContext('2d');
        new Chart(ctxLoc, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($locLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($locData); ?>,
                    backgroundColor: ['#ff7300', '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#6366f1'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: { ...chartOptions, scales: { x: { display:false }, y: { display:false } }, cutout: '70%' }
        });

        // 2. Department Chart (Bar)
        const ctxDept = document.getElementById('deptChart').getContext('2d');
        new Chart(ctxDept, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($deptLabels); ?>,
                datasets: [{
                    label: 'Jumlah Peminjaman',
                    data: <?php echo json_encode($deptData); ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 6,
                    barThickness: 20
                }]
            },
            options: chartOptions
        });
    </script>
</body>

</html>