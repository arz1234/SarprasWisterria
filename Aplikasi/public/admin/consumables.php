<?php
/**
 * Admin - Consumables Management
 * Manage single-use/disposable items
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Consumable.php';

requireLogin();
requireOperator();

$pageTitle = "Barang Habis Pakai";
$consumableModel = new Consumable();


// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve':
                $result = $consumableModel->approveUsage($_POST['id'], getCurrentUserId());
                $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                break;

            case 'reject':
                $result = $consumableModel->rejectUsage($_POST['id'], getCurrentUserId(), $_POST['reason'] ?? null);
                $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                break;
        }
        header('Location: consumables.php');
        exit;
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'pending';
$filters = ['status' => $filter === 'all' ? null : $filter];

// Get data
$usageRequests = $consumableModel->getUsageRequests($filters);
$consumableItems = $consumableModel->getConsumableItems();
$stats = $consumableModel->getStats();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo $pageTitle; ?> - SarprasONE
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">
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
                        <h1 class="text-2xl font-bold text-gray-900">
                            <?php echo $pageTitle; ?>
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">Kelola permintaan barang sekali pakai / habis pakai</p>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto p-6">
                <!-- Alert Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div
                        class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg text-green-800 flex items-center gap-2">
                        <span class="material-symbols-outlined">check_circle</span>
                        <span>
                            <?php echo $_SESSION['success'];
                            unset($_SESSION['success']); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg text-red-800 flex items-center gap-2">
                        <span class="material-symbols-outlined">error</span>
                        <span>
                            <?php echo $_SESSION['error'];
                            unset($_SESSION['error']); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <!-- Pending -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Menunggu Approval</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">
                                    <?php echo $stats['pending'] ?? 0; ?>
                                </p>
                            </div>
                            <div class="bg-yellow-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-yellow-600 text-3xl">pending_actions</span>
                            </div>
                        </div>
                    </div>

                    <!-- Approved This Month -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Approved Bulan Ini</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">
                                    <?php echo $stats['approved_month'] ?? 0; ?>
                                </p>
                            </div>
                            <div class="bg-green-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-green-600 text-3xl">check_circle</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quantity Used This Month -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Qty Terpakai (Bulan Ini)</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">
                                    <?php echo $stats['qty_used_month'] ?? 0; ?>
                                </p>
                            </div>
                            <div class="bg-blue-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-blue-600 text-3xl">inventory</span>
                            </div>
                        </div>
                    </div>

                    <!-- Low Stock Items -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Stok Menipis</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">
                                    <?php echo $stats['low_stock'] ?? 0; ?>
                                </p>
                            </div>
                            <div class="bg-red-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-red-600 text-3xl">warning</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-xl border border-gray-200 p-4 mb-6">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-gray-400">filter_alt</span>
                        <span class="font-medium text-gray-700">Filter:</span>
                        <a href="?filter=pending"
                            class="px-4 py-2 rounded-lg <?php echo $filter === 'pending' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition-colors text-sm font-medium">
                            Pending (
                            <?php echo $stats['pending'] ?? 0; ?>)
                        </a>
                        <a href="?filter=approved"
                            class="px-4 py-2 rounded-lg <?php echo $filter === 'approved' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition-colors text-sm font-medium">
                            Approved
                        </a>
                        <a href="?filter=rejected"
                            class="px-4 py-2 rounded-lg <?php echo $filter === 'rejected' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition-colors text-sm font-medium">
                            Rejected
                        </a>
                        <a href="?filter=all"
                            class="px-4 py-2 rounded-lg <?php echo $filter === 'all' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition-colors text-sm font-medium">
                            Semua
                        </a>
                    </div>
                </div>

                <!-- Requests Table -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900">Daftar Permintaan</h2>
                    </div>

                    <?php if (empty($usageRequests)): ?>
                        <div class="p-12 text-center">
                            <span class="material-symbols-outlined text-gray-300 text-6xl">inbox</span>
                            <p class="text-gray-500 mt-4">Tidak ada permintaan
                                <?php echo $filter === 'all' ? '' : $filter; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">User
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Barang
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Jumlah
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tujuan
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">
                                            Tanggal</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($usageRequests as $request): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($request['user_name']); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($request['equipment_name']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <?php echo htmlspecialchars($request['code']); ?>
                                                </div>
                                                <?php if (!empty($request['consumable_type'])): ?>
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 mt-1 uppercase tracking-wider">
                                                        <?php echo htmlspecialchars($request['consumable_type']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <div class="text-xs text-gray-400 mt-1">Stok tersedia:
                                                    <?php echo $request['current_stock']; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span
                                                    class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                                    <?php echo $request['quantity_used']; ?> unit
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-700 max-w-xs">
                                                    <?php echo htmlspecialchars($request['purpose']); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-700">
                                                    <?php echo date('d M Y', strtotime($request['usage_date'])); ?>
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    <?php echo date('H:i', strtotime($request['created_at'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $statusColors = [
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'approved' => 'bg-green-100 text-green-800',
                                                    'rejected' => 'bg-red-100 text-red-800'
                                                ];
                                                $statusLabels = [
                                                    'pending' => 'Pending',
                                                    'approved' => 'Approved',
                                                    'rejected' => 'Rejected'
                                                ];
                                                ?>
                                                <span
                                                    class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?php echo $statusColors[$request['status']]; ?>">
                                                    <?php echo $statusLabels[$request['status']]; ?>
                                                </span>
                                                <?php if ($request['approver_name']): ?>
                                                    <div class="text-xs text-gray-500 mt-1">oleh
                                                        <?php echo htmlspecialchars($request['approver_name']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($request['status'] === 'pending'): ?>
                                                    <div class="flex gap-2">
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="action" value="approve">
                                                            <input type="hidden" name="id" value="<?php echo $request['id']; ?>">
                                                            <button type="submit"
                                                                onclick="return confirm('Setujui permintaan ini? Stok akan dikurangi.')"
                                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm font-medium">
                                                                <span class="material-symbols-outlined text-sm">check</span>
                                                                Approve
                                                            </button>
                                                        </form>
                                                        <button onclick="openRejectModal(<?php echo $request['id']; ?>)"
                                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors text-sm font-medium">
                                                            <span class="material-symbols-outlined text-sm">close</span>
                                                            Reject
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-gray-400 text-sm">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Consumable Items List -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden mt-6">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900">Daftar Barang Habis Pakai</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nama
                                        Barang</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Kode
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Stok
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Min.
                                        Stok</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($consumableItems as $item): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-gray-900">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="font-mono text-sm text-gray-600">
                                                <?php echo htmlspecialchars($item['code']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-lg font-semibold text-gray-900">
                                                <?php echo $item['stock']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm text-gray-600">
                                                <?php echo $item['min_stock']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <?php if ($item['stock'] <= $item['min_stock']): ?>
                                                <span
                                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                                    <span class="material-symbols-outlined text-sm">warning</span>
                                                    Stok Menipis
                                                </span>
                                            <?php else: ?>
                                                <span
                                                    class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                    Stok Cukup
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-xl p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Tolak Permintaan</h3>
            <form method="POST">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="id" id="rejectId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Alasan Penolakan</label>
                    <textarea name="reason" rows="4" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                        placeholder="Jelaskan alasan penolakan..."></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="button" onclick="closeRejectModal()"
                        class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium">
                        Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRejectModal(id) {
            document.getElementById('rejectId').value = id;
            document.getElementById('rejectModal').classList.remove('hidden');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
        }

        // Close modal on ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeRejectModal();
        });
    </script>
</body>

</html>