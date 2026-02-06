<?php
/**
 * Operator Dashboard - Modern Inventory & Logistics Focus
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Report.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';

requireOperator();
$pageTitle = 'Operator Dashboard';
$reportModel = new Report();
$borrowingModel = new Borrowing();
$stats = $reportModel->getDashboardStats();

// Initialize DB Connection FIRST
$db = Database::getInstance()->getConnection();

// Get pending complaints count
$pendingComplaintsQuery = "SELECT COUNT(*) as count FROM complaints WHERE status = 'pending'";
$pendingComplaintsCount = $db->query($pendingComplaintsQuery)->fetch()['count'] ?? 0;

// Get urgent borrowings (due in next 48 hours)
$urgentQuery = "SELECT b.*, u.full_name as borrower_name, u.email as borrower_email, 
                e.name as equipment_name, e.code as equipment_code
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                WHERE b.status = 'active' 
                AND b.estimated_return_date <= DATE_ADD(CURDATE(), INTERVAL 2 DAY)
                ORDER BY b.estimated_return_date ASC
                LIMIT 5";
$urgentBorrowings = $db->query($urgentQuery)->fetchAll();

// Get recent activity logs
$logsQuery = "SELECT al.*, u.full_name as user_name 
              FROM activity_logs al
              LEFT JOIN users u ON al.user_id = u.id
              ORDER BY al.created_at DESC
              LIMIT 5";
$recentLogs = $db->query($logsQuery)->fetchAll();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id" class="light">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - SarprasONE</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#f97316",
                        "background-light": "#f8fafc",
                        "background-dark": "#0f172a",
                        "card-light": "#ffffff",
                        "card-dark": "#1e293b",
                    },
                    fontFamily: {
                        display: ["Plus Jakarta Sans", "sans-serif"],
                        sans: ["Plus Jakarta Sans", "sans-serif"],
                    },
                    borderRadius: {
                        DEFAULT: "0.75rem",
                    },
                },
            },
        };
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #334155;
        }
    </style>
</head>

<body
    class="bg-background-light dark:bg-background-dark text-slate-900 dark:text-slate-100 min-h-screen transition-colors duration-200">

    <!-- Sidebar -->
    <aside
        class="fixed left-0 top-0 h-full w-64 bg-card-light dark:bg-card-dark border-r border-slate-200 dark:border-slate-800 z-50 hidden lg:flex flex-col">
        <div class="p-6 flex items-center gap-3">
            <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center text-white">
                <span class="material-icons-round">inventory_2</span>
            </div>
            <div>
                <h1 class="font-bold text-lg leading-tight">Sarpras<span class="text-primary">Log</span></h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Inventory System</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-4 space-y-1">
            <a class="flex items-center gap-3 px-4 py-3 bg-primary/10 text-primary rounded-xl font-medium"
                href="dashboard.php">
                <span class="material-icons-round">dashboard</span> Dashboard
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition-all"
                href="borrowings.php">
                <span class="material-icons-round">swap_horiz</span> Peminjaman
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition-all"
                href="returns.php">
                <span class="material-icons-round">keyboard_return</span> Pengembalian
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition-all relative"
                href="complaints.php">
                <span class="material-icons-round">report_problem</span> Pengaduan
                <?php if ($pendingComplaintsCount > 0): ?>
                    <span
                        class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                        <?php echo $pendingComplaintsCount; ?>
                    </span>
                <?php endif; ?>
            </a>
            <div
                class="pt-4 pb-2 px-4 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                Account</div>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition-all"
                href="profile.php">
                <span class="material-icons-round">person</span> Profil Saya
            </a>
            <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl transition-all"
                href="../logout.php">
                <span class="material-icons-round">logout</span> Logout
            </a>
        </nav>

        <div class="p-4 border-t border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-3 p-2 bg-slate-50 dark:bg-slate-800/50 rounded-2xl">
                <?php if ($currentUser['profile_photo']): ?>
                    <img alt="Operator Avatar" class="w-10 h-10 rounded-lg object-cover"
                        src="../uploads/profiles/<?php echo htmlspecialchars($currentUser['profile_photo']); ?>" />
                <?php else: ?>
                    <div class="w-10 h-10 rounded-lg bg-primary text-white flex items-center justify-center font-bold">
                        <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <div class="overflow-hidden">
                    <p class="text-sm font-semibold truncate"><?php echo htmlspecialchars($currentUser['full_name']); ?>
                    </p>
                    <p class="text-[10px] text-slate-500 uppercase tracking-tighter">System Operator</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="lg:ml-64 p-4 lg:p-8">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-bold">Operator Dashboard</h2>
                <p class="text-slate-500 dark:text-slate-400">Inventory Management & Logistics Hub</p>
            </div>
            <div class="flex items-center gap-3">
                <button
                    class="p-2.5 rounded-xl bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all"
                    onclick="document.documentElement.classList.toggle('dark')">
                    <span class="material-icons-round text-xl">dark_mode</span>
                </button>
                <div class="relative">
                    <?php if ($stats['pending_borrowings'] > 0): ?>
                        <span
                            class="absolute top-0 right-0 w-2 h-2 bg-red-500 rounded-full border-2 border-background-light dark:border-background-dark"></span>
                    <?php endif; ?>
                    <button
                        class="p-2.5 rounded-xl bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all">
                        <span class="material-icons-round text-xl">notifications</span>
                    </button>
                </div>
                <a href="borrowings.php"
                    class="flex items-center gap-2 bg-primary hover:bg-orange-600 text-white px-5 py-2.5 rounded-xl font-semibold transition-all shadow-lg shadow-primary/20">
                    <span class="material-icons-round text-xl">add</span>
                    <span>Process Request</span>
                </a>
            </div>
        </header>

        <!-- Quick Scan & Real-time Availability -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <div
                class="lg:col-span-2 bg-card-light dark:bg-card-dark rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden relative">
                <div class="absolute -right-16 -top-16 w-64 h-64 bg-primary/5 rounded-full blur-3xl"></div>
                <div class="relative z-10">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-bold flex items-center gap-2">
                            <span class="material-icons-round text-primary">qr_code_scanner</span>
                            Quick Scan / Input Asset
                        </h3>
                        <span
                            class="text-xs font-semibold text-primary bg-primary/10 px-3 py-1 rounded-full uppercase tracking-wider">Returns
                            & Processing</span>
                    </div>
                    <form action="returns.php" method="GET" class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1 relative">
                            <input
                                class="w-full bg-slate-50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-700 rounded-2xl py-4 pl-12 focus:ring-primary focus:border-primary placeholder:text-slate-400 transition-all"
                                placeholder="Scan Barcode or Enter Asset ID (e.g. LAB-001)" type="text" name="search"
                                autofocus />
                            <span
                                class="material-icons-round absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">search</span>
                        </div>
                        <button type="submit"
                            class="bg-primary text-white px-8 py-4 rounded-2xl font-bold flex items-center justify-center gap-2 hover:bg-orange-600 transition-all">
                            Process <span class="material-icons-round">arrow_forward</span>
                        </button>
                    </form>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <p class="text-xs text-slate-500 dark:text-slate-400 w-full mb-1">Quick Filters:</p>
                        <a href="returns.php?filter=return"
                            class="text-xs font-semibold px-4 py-2 bg-slate-100 dark:bg-slate-800 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">#ReturnItem</a>
                        <a href="returns.php?filter=maintenance"
                            class="text-xs font-semibold px-4 py-2 bg-slate-100 dark:bg-slate-800 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">#Maintenance</a>
                        <a href="returns.php?filter=damaged"
                            class="text-xs font-semibold px-4 py-2 bg-slate-100 dark:bg-slate-800 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">#Damaged</a>
                    </div>
                </div>
            </div>

            <div
                class="bg-card-light dark:bg-card-dark rounded-3xl p-6 border border-slate-200 dark:border-slate-800 shadow-sm">
                <h3 class="text-lg font-bold mb-6 flex items-center gap-2">
                    <span class="material-icons-round text-primary">analytics</span>
                    Real-time Availability
                </h3>
                <div class="space-y-6">
                    <?php
                    // Get equipment availability
                    $availQuery = "SELECT c.name, COUNT(e.id) as total, 
                              SUM(CASE WHEN e.current_condition = 'baik' AND e.stock > 0 THEN e.stock ELSE 0 END) as available
                              FROM categories c
                              LEFT JOIN equipment e ON c.id = e.category_id
                              GROUP BY c.id
                              ORDER BY total DESC
                              LIMIT 3";
                    $availability = $db->query($availQuery)->fetchAll();

                    foreach ($availability as $item):
                        $percentage = $item['total'] > 0 ? ($item['available'] / ($item['total'] * 10)) * 100 : 0;
                        ?>
                        <div>
                            <div class="flex justify-between text-sm mb-2">
                                <span class="font-medium"><?php echo htmlspecialchars($item['name']); ?></span>
                                <span class="text-primary font-bold"><?php echo $item['available']; ?> /
                                    <?php echo $item['total'] * 10; ?></span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                <div class="h-full bg-primary rounded-full"
                                    style="width: <?php echo min($percentage, 100); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Urgent Borrowings & Recent Logs -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            <div
                class="xl:col-span-2 bg-card-light dark:bg-card-dark rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold flex items-center gap-2">
                            <span class="material-icons-round text-orange-500">warning</span>
                            Peminjaman Mendekati Deadline
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">Items due in the next 48 hours</p>
                    </div>
                    <a href="borrowings.php?status=active"
                        class="text-sm font-semibold text-primary hover:underline">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr
                                class="bg-slate-50 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-6 py-4">Borrower</th>
                                <th class="px-6 py-4">Asset Info</th>
                                <th class="px-6 py-4">Deadline</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                            <?php if (empty($urgentBorrowings)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-500">
                                        <span class="material-icons-round text-4xl mb-2">check_circle</span>
                                        <p>No urgent items at the moment</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($urgentBorrowings as $borrowing):
                                    $daysLeft = (strtotime($borrowing['estimated_return_date']) - time()) / 86400;
                                    $urgencyClass = $daysLeft < 1 ? 'orange' : 'blue';
                                    $urgencyLabel = $daysLeft < 1 ? 'URGENT' : 'WARNING';
                                    ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div
                                                    class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center font-bold text-xs">
                                                    <?php echo strtoupper(substr($borrowing['borrower_name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <p class="font-semibold">
                                                        <?php echo htmlspecialchars($borrowing['borrower_name']); ?>
                                                    </p>
                                                    <p class="text-[10px] text-slate-400">
                                                        <?php echo htmlspecialchars($borrowing['borrower_email']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="font-medium"><?php echo htmlspecialchars($borrowing['equipment_name']); ?>
                                            </p>
                                            <p class="text-[10px] text-slate-400">ID:
                                                <?php echo htmlspecialchars($borrowing['equipment_code']); ?>
                                            </p>
                                        </td>
                                        <td
                                            class="px-6 py-4 <?php echo $daysLeft < 1 ? 'text-orange-600 dark:text-orange-400' : 'text-slate-600 dark:text-slate-400'; ?> font-bold">
                                            <?php echo date('d M, H:i', strtotime($borrowing['estimated_return_date'])); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="px-2 py-1 bg-<?php echo $urgencyClass; ?>-100 dark:bg-<?php echo $urgencyClass; ?>-900/30 text-<?php echo $urgencyClass; ?>-600 dark:text-<?php echo $urgencyClass; ?>-400 rounded-md text-[10px] font-bold uppercase">
                                                <?php echo $urgencyLabel; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="returns.php?borrowing_id=<?php echo $borrowing['id']; ?>"
                                                class="p-2 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg text-slate-400 inline-block">
                                                <span class="material-icons-round text-lg">arrow_forward</span>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                class="bg-card-light dark:bg-card-dark rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
                <div class="p-6 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-lg font-bold">Recent Inventory Logs</h3>
                </div>
                <div class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-6 max-h-[400px]">
                    <?php foreach ($recentLogs as $log):
                        $iconMap = [
                            'RECORD_RETURN' => ['icon' => 'keyboard_return', 'color' => 'green'],
                            'APPROVE_BORROWING' => ['icon' => 'outbound', 'color' => 'blue'],
                            'REJECT_BORROWING' => ['icon' => 'close', 'color' => 'red'],
                            'UPDATE_EQUIPMENT' => ['icon' => 'build', 'color' => 'orange'],
                            'LOGIN' => ['icon' => 'login', 'color' => 'slate'],
                        ];
                        $logInfo = $iconMap[$log['action']] ?? ['icon' => 'info', 'color' => 'slate'];
                        ?>
                        <div class="flex gap-4">
                            <div
                                class="flex-shrink-0 w-10 h-10 rounded-full bg-<?php echo $logInfo['color']; ?>-500/10 flex items-center justify-center text-<?php echo $logInfo['color']; ?>-600">
                                <span class="material-icons-round text-xl"><?php echo $logInfo['icon']; ?></span>
                            </div>
                            <div>
                                <p class="text-sm font-semibold"><?php echo htmlspecialchars($log['description']); ?></p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    <?php echo $log['user_name'] ? 'by ' . htmlspecialchars($log['user_name']) : 'System'; ?>
                                </p>
                                <span class="text-[10px] text-slate-400 uppercase font-bold mt-2 block">
                                    <?php echo timeAgo($log['created_at']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <footer
            class="mt-8 pt-8 border-t border-slate-200 dark:border-slate-800 flex flex-col md:flex-row justify-between items-center text-xs text-slate-500 gap-4">
            <div class="flex items-center gap-6">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                    <span>System Online</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="material-icons-round text-sm">cloud_done</span>
                    <span>Database Synced (<?php echo date('H:i'); ?>)</span>
                </div>
            </div>
            <p>© 2026 SarprasONE Logistics Manager. Built for School Excellence.</p>
        </footer>
    </main>

</body>

</html>

<?php
function timeAgo($datetime)
{
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60)
        return $diff . ' seconds ago';
    if ($diff < 3600)
        return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400)
        return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800)
        return floor($diff / 86400) . ' days ago';

    return date('d M Y', $time);
}
?>