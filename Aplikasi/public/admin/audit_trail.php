<?php
/**
 * Admin - Audit Trail (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';

requireAdmin();
$pageTitle = 'Audit Trail';

// Filters
$filterUser = $_GET['user'] ?? '';
$filterAction = $_GET['action'] ?? '';
$filterDate = $_GET['date'] ?? '';

$db = getDB();
try {
    $sql = "SELECT al.*, u.full_name as user_name, u.role as user_role
            FROM activity_logs al 
            LEFT JOIN users u ON al.user_id = u.id 
            WHERE 1=1";

    $params = [];

    if ($filterUser) {
        $sql .= " AND u.full_name LIKE ?";
        $params[] = "%$filterUser%";
    }

    if ($filterAction) {
        $sql .= " AND al.action = ?";
        $params[] = $filterAction;
    }

    if ($filterDate) {
        $sql .= " AND DATE(al.created_at) = ?";
        $params[] = $filterDate;
    }

    $sql .= " ORDER BY al.created_at DESC LIMIT 200";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $audits = $stmt->fetchAll();

    // Get unique actions for filter
    $stmtActions = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
    $actions = $stmtActions->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    $audits = [];
    $actions = [];
    $error = $e->getMessage();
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
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#9333ea",
                        "primary-dark": "#7e22ce",
                        "primary-light": "#f3e8ff",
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
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary text-3xl">fact_check</span>
                    <div>
                        <h2 class="text-xl font-bold text-[#181410]">Audit Trail</h2>
                        <p class="text-xs text-gray-500">Log semua aktivitas sistem</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-6">

                <?php if (isset($error)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                        Error: <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Cari User</label>
                            <input type="text" name="user" value="<?php echo htmlspecialchars($filterUser); ?>"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                placeholder="Nama user...">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Action</label>
                            <select name="action"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                <option value="">Semua Action</option>
                                <?php foreach ($actions as $act): ?>
                                    <option value="<?php echo htmlspecialchars($act); ?>" <?php echo $filterAction === $act ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($act); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Tanggal</label>
                            <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                        </div>
                        <div class="flex items-end gap-2">
                            <button type="submit"
                                class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-2.5 px-4 rounded-lg">
                                Filter
                            </button>
                            <a href="audit_trail.php"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 px-4 rounded-lg">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
                        <div class="text-sm text-gray-500">Total Logs</div>
                        <div class="text-2xl font-bold text-gray-900"><?php echo count($audits); ?></div>
                    </div>
                    <div class="bg-blue-50 rounded-lg border border-blue-100 p-4">
                        <div class="text-sm text-blue-600">Login Activity</div>
                        <div class="text-2xl font-bold text-blue-700">
                            <?php echo count(array_filter($audits, fn($a) => $a['action'] === 'LOGIN')); ?>
                        </div>
                    </div>
                    <div class="bg-green-50 rounded-lg border border-green-100 p-4">
                        <div class="text-sm text-green-600">Borrowing Activity</div>
                        <div class="text-2xl font-bold text-green-700">
                            <?php echo count(array_filter($audits, fn($a) => strpos($a['action'], 'BORROWING') !== false)); ?>
                        </div>
                    </div>
                    <div class="bg-purple-50 rounded-lg border border-purple-100 p-4">
                        <div class="text-sm text-purple-600">Equipment Activity</div>
                        <div class="text-2xl font-bold text-purple-700">
                            <?php echo count(array_filter($audits, fn($a) => strpos($a['action'], 'EQUIPMENT') !== false)); ?>
                        </div>
                    </div>
                </div>

                <!-- Audit Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Log Aktivitas Sistem (<?php echo count($audits); ?>
                            records)</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">User</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Action
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">
                                        Description</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">IP Address
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($audits)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                            Tidak ada log aktivitas
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($audits as $item): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                <?php echo date('d/m/Y H:i:s', strtotime($item['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="font-semibold text-gray-900">
                                                    <?php echo htmlspecialchars($item['user_name'] ?? 'System'); ?></div>
                                                <div class="text-xs text-gray-500">
                                                    <?php echo htmlspecialchars($item['user_role'] ?? '-'); ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $actionColors = [
                                                    'LOGIN' => 'bg-blue-100 text-blue-700',
                                                    'LOGOUT' => 'bg-gray-100 text-gray-700',
                                                    'CREATE_' => 'bg-green-100 text-green-700',
                                                    'UPDATE_' => 'bg-yellow-100 text-yellow-700',
                                                    'DELETE_' => 'bg-red-100 text-red-700',
                                                    'APPROVE_' => 'bg-green-100 text-green-700',
                                                    'REJECT_' => 'bg-red-100 text-red-700',
                                                    'SUBMIT_' => 'bg-purple-100 text-purple-700',
                                                ];
                                                $action = $item['action'] ?? 'UNKNOWN';
                                                $color = 'bg-gray-100 text-gray-700';
                                                foreach ($actionColors as $prefix => $c) {
                                                    if (strpos($action, $prefix) === 0) {
                                                        $color = $c;
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <span class="<?php echo $color; ?> text-xs font-bold px-3 py-1 rounded-full">
                                                    <?php echo htmlspecialchars($action); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600 max-w-md truncate">
                                                <?php echo htmlspecialchars($item['description'] ?? '-'); ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm font-mono text-gray-500">
                                                <?php echo htmlspecialchars($item['ip_address'] ?? '-'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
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