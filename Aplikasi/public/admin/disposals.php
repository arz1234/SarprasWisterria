<?php
/**
 * Admin - Equipment Disposals Management
 * Manage equipment write-off/disposal
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Disposal.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

requireLogin();
requireOperator();

$pageTitle = "Disposal (Afkir)";
$disposalModel = new Disposal();
$equipmentModel = new Equipment();


// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'equipment_id' => $_POST['equipment_id'],
                    'quantity' => $_POST['quantity'],
                    'disposal_type' => $_POST['disposal_type'],
                    'disposal_date' => $_POST['disposal_date'],
                    'reason' => $_POST['reason'],
                    'condition_description' => $_POST['condition_description'] ?? null,
                    'estimated_value' => $_POST['estimated_value'] ?? 0,
                    'disposal_method' => $_POST['disposal_method'],
                    'notes' => $_POST['notes'] ?? null,
                    'photo' => $_FILES['photo'] ?? null
                ];
                $result = $disposalModel->create($data);
                $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                break;

            case 'approve':
                $result = $disposalModel->approve($_POST['id'], getCurrentUserId());
                $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                break;

            case 'delete':
                $result = $disposalModel->delete($_POST['id']);
                $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
                break;
        }
        header('Location: disposals.php');
        exit;
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'pending';
$filters = [];
if ($filter === 'pending') {
    $filters['pending'] = true;
} elseif ($filter === 'approved') {
    $filters['approved'] = true;
}

// Get data
$disposals = $disposalModel->getAll($filters);
$allEquipment = $equipmentModel->getAll();
$stats = $disposalModel->getStats();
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
                        <p class="text-sm text-gray-500 mt-1">Kelola pemusnahan barang rusak / tidak layak pakai</p>
                    </div>
                    <button onclick="openCreateModal()"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors font-medium">
                        <span class="material-symbols-outlined">add</span>
                        Buat Disposal Baru
                    </button>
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
                    <!-- Total Disposals -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Disposal</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">
                                    <?php echo $stats['total'] ?? 0; ?>
                                </p>
                            </div>
                            <div class="bg-gray-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-gray-600 text-3xl">delete_forever</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Approval -->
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

                    <!-- This Month -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Disposal Bulan Ini</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">
                                    <?php echo $stats['this_month'] ?? 0; ?>
                                </p>
                            </div>
                            <div class="bg-blue-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-blue-600 text-3xl">event</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Value Lost -->
                    <div class="bg-white rounded-xl p-6 border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Nilai Kerugian</p>
                                <p class="text-2xl font-bold text-gray-900 mt-2">Rp
                                    <?php echo number_format($stats['total_value'] ?? 0, 0, ',', '.'); ?>
                                </p>
                            </div>
                            <div class="bg-red-100 rounded-full p-3">
                                <span class="material-symbols-outlined text-red-600 text-3xl">trending_down</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Disposal by Type -->
                <?php if (!empty($stats['by_type'])): ?>
                    <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Disposal by Type</h3>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <?php
                            $typeLabels = [
                                'damaged' => ['Rusak', 'bg-red-100 text-red-800'],
                                'obsolete' => ['Usang', 'bg-gray-100 text-gray-800'],
                                'lost' => ['Hilang', 'bg-yellow-100 text-yellow-800'],
                                'expired' => ['Kadaluarsa', 'bg-orange-100 text-orange-800']
                            ];
                            foreach ($stats['by_type'] as $type): ?>
                                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                    <div>
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $typeLabels[$type['disposal_type']][1]; ?>">
                                            <?php echo $typeLabels[$type['disposal_type']][0]; ?>
                                        </span>
                                        <p class="text-2xl font-bold text-gray-900 mt-2">
                                            <?php echo $type['count']; ?>
                                        </p>
                                        <p class="text-xs text-gray-500">Total:
                                            <?php echo $type['total_qty']; ?> unit
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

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
                        <a href="?filter=all"
                            class="px-4 py-2 rounded-lg <?php echo $filter === 'all' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition-colors text-sm font-medium">
                            Semua
                        </a>
                    </div>
                </div>

                <!-- Disposals Table -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-900">Daftar Disposal</h2>
                    </div>

                    <?php if (empty($disposals)): ?>
                        <div class="p-12 text-center">
                            <span class="material-symbols-outlined text-gray-300 text-6xl">inbox</span>
                            <p class="text-gray-500 mt-4">Tidak ada disposal
                                <?php echo $filter === 'all' ? '' : $filter; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">
                                            Equipment</th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Qty
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Type
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Alasan
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Nilai
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Metode
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($disposals as $disposal): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($disposal['equipment_name']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <?php echo htmlspecialchars($disposal['code']); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="text-lg font-semibold text-gray-900">
                                                    <?php echo $disposal['quantity']; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $typeColors = [
                                                    'damaged' => 'bg-red-100 text-red-800',
                                                    'obsolete' => 'bg-gray-100 text-gray-800',
                                                    'lost' => 'bg-yellow-100 text-yellow-800',
                                                    'expired' => 'bg-orange-100 text-orange-800'
                                                ];
                                                $typeLabels = [
                                                    'damaged' => 'Rusak',
                                                    'obsolete' => 'Usang',
                                                    'lost' => 'Hilang',
                                                    'expired' => 'Kadaluarsa'
                                                ];
                                                ?>
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $typeColors[$disposal['disposal_type']]; ?>">
                                                    <?php echo $typeLabels[$disposal['disposal_type']]; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-700 max-w-xs">
                                                    <?php echo htmlspecialchars(substr($disposal['reason'], 0, 50)) . (strlen($disposal['reason']) > 50 ? '...' : ''); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="font-medium text-gray-900">Rp
                                                    <?php echo number_format($disposal['estimated_value'], 0, ',', '.'); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $methodLabels = [
                                                    'destroy' => 'Musnahkan',
                                                    'recycle' => 'Daur Ulang',
                                                    'donate' => 'Donasi',
                                                    'sell' => 'Jual'
                                                ];
                                                ?>
                                                <span class="text-sm text-gray-600">
                                                    <?php echo $methodLabels[$disposal['disposal_method']]; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($disposal['approved_by']): ?>
                                                    <span
                                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                        Approved
                                                    </span>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        <?php echo date('d M Y', strtotime($disposal['approved_at'])); ?>
                                                    </div>
                                                    <div class="text-xs text-gray-500">oleh
                                                        <?php echo htmlspecialchars($disposal['approver_name']); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span
                                                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                                        Pending
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if (!$disposal['approved_by']): ?>
                                                    <div class="flex gap-2">
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="action" value="approve">
                                                            <input type="hidden" name="id" value="<?php echo $disposal['id']; ?>">
                                                            <button type="submit"
                                                                onclick="return confirm('Setujui disposal ini? Stok akan dikurangi PERMANENT.')"
                                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm font-medium">
                                                                <span class="material-symbols-outlined text-sm">check</span>
                                                                Approve
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $disposal['id']; ?>">
                                                            <button type="submit" onclick="return confirm('Hapus disposal ini?')"
                                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors text-sm font-medium">
                                                                <span class="material-symbols-outlined text-sm">delete</span>
                                                            </button>
                                                        </form>
                                                        <button
                                                            onclick="viewDetail(<?php echo htmlspecialchars(json_encode($disposal)); ?>)"
                                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
                                                            <span class="material-symbols-outlined text-sm">visibility</span>
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <button
                                                        onclick="viewDetail(<?php echo htmlspecialchars(json_encode($disposal)); ?>)"
                                                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors text-sm font-medium">
                                                        <span class="material-symbols-outlined text-sm">visibility</span>
                                                        Detail
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Create Modal -->
    <div id="createModal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 overflow-y-auto">
        <div class="bg-white rounded-xl p-6 max-w-2xl w-full mx-4 my-8">
            <h3 class="text-xl font-semibold text-gray-900 mb-6">Buat Disposal Baru</h3>
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="create">

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Equipment <span
                                class="text-red-500">*</span></label>
                        <select name="equipment_id" required onchange="updateStock(this)"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                            <option value="">Pilih Equipment</option>
                            <?php foreach ($allEquipment as $eq): ?>
                                <option value="<?php echo $eq['id']; ?>" data-stock="<?php echo $eq['stock']; ?>">
                                    <?php echo htmlspecialchars($eq['name']); ?> -
                                    <?php echo $eq['code']; ?> (Stok:
                                    <?php echo $eq['stock']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p id="stockInfo" class="text-sm text-gray-500 mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jumlah <span
                                class="text-red-500">*</span></label>
                        <input type="number" name="quantity" min="1" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Disposal</label>
                        <input type="date" name="disposal_date" value="<?php echo date('Y-m-d'); ?>"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Disposal <span
                                class="text-red-500">*</span></label>
                        <select name="disposal_type" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                            <option value="damaged">Rusak Total</option>
                            <option value="obsolete">Usang/Kadaluarsa</option>
                            <option value="lost">Hilang</option>
                            <option value="expired">Masa Pakai Habis</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Metode Disposal</label>
                        <select name="disposal_method"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                            <option value="destroy">Musnahkan</option>
                            <option value="recycle">Daur Ulang</option>
                            <option value="donate">Donasi</option>
                            <option value="sell">Jual</option>
                        </select>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Alasan Disposal <span
                                class="text-red-500">*</span></label>
                        <textarea name="reason" rows="3" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                            placeholder="Jelaskan mengapa barang ini harus di-disposal..."></textarea>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi Kondisi</label>
                        <textarea name="condition_description" rows="2"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                            placeholder="Deskripsikan kondisi barang secara detail..."></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Estimasi Nilai (Rp)</label>
                        <input type="number" name="estimated_value" min="0" step="1000"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                            placeholder="0">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Foto Bukti</label>
                        <input type="file" name="photo" accept="image/*"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Catatan Tambahan</label>
                        <textarea name="notes" rows="2"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary"
                            placeholder="Catatan lain yang perlu dicatat..."></textarea>
                    </div>
                </div>

                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeCreateModal()"
                        class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors font-medium">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-colors font-medium">
                        Buat Disposal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail Modal -->
    <div id="detailModal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 overflow-y-auto">
        <div class="bg-white rounded-xl p-6 max-w-2xl w-full mx-4 my-8">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-semibold text-gray-900">Detail Disposal</h3>
                <button onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div id="detailContent"></div>
        </div>
    </div>

    <script>
        function openCreateModal() {
            document.getElementById('createModal').classList.remove('hidden');
        }

        function closeCreateModal() {
            document.getElementById('createModal').classList.add('hidden');
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }

        function updateStock(select) {
            const option = select.options[select.selectedIndex];
            const stock = option.getAttribute('data-stock');
            const info = document.getElementById('stockInfo');
            if (stock) {
                info.textContent = `Stok tersedia: ${stock} unit`;
                info.className = 'text-sm text-blue-600 mt-1 font-medium';
            }
        }

        function viewDetail(disposal) {
            const typeLabels = {
                'damaged': 'Rusak Total',
                'obsolete': 'Usang/Kadaluarsa',
                'lost': 'Hilang',
                'expired': 'Masa Pakai Habis'
            };
            const methodLabels = {
                'destroy': 'Musnahkan',
                'recycle': 'Daur Ulang',
                'donate': 'Donasi',
                'sell': 'Jual'
            };

            const content = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm font-medium text-gray-600">Equipment</label>
                            <p class="text-gray-900 font-medium">${disposal.equipment_name}</p>
                            <p class="text-sm text-gray-500">${disposal.code}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-600">Jumlah</label>
                            <p class="text-2xl font-bold text-gray-900">${disposal.quantity} unit</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-600">Tipe</label>
                            <p class="text-gray-900">${typeLabels[disposal.disposal_type]}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-600">Metode</label>
                            <p class="text-gray-900">${methodLabels[disposal.disposal_method]}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-600">Estimasi Nilai</label>
                            <p class="text-gray-900 font-semibold">Rp ${new Intl.NumberFormat('id-ID').format(disposal.estimated_value)}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-600">Tanggal</label>
                            <p class="text-gray-900">${new Date(disposal.disposal_date).toLocaleDateString('id-ID')}</p>
                        </div>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-600">Alasan</label>
                        <p class="text-gray-900 mt-1">${disposal.reason}</p>
                    </div>
                    ${disposal.condition_description ? `
                        <div>
                            <label class="text-sm font-medium text-gray-600">Deskripsi Kondisi</label>
                            <p class="text-gray-900 mt-1">${disposal.condition_description}</p>
                        </div>
                    ` : ''}
                    ${disposal.notes ? `
                        <div>
                            <label class="text-sm font-medium text-gray-600">Catatan</label>
                            <p class="text-gray-900 mt-1">${disposal.notes}</p>
                        </div>
                    ` : ''}
                    <div class="pt-4 border-t">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm font-medium text-gray-600">Dibuat oleh</label>
                                <p class="text-gray-900">${disposal.created_by_name}</p>
                            </div>
                            ${disposal.approved_by ? `
                                <div>
                                    <label class="text-sm font-medium text-gray-600">Disetujui oleh</label>
                                    <p class="text-gray-900">${disposal.approver_name}</p>
                                    <p class="text-sm text-gray-500">${new Date(disposal.approved_at).toLocaleString('id-ID')}</p>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('detailContent').innerHTML = content;
            document.getElementById('detailModal').classList.remove('hidden');
        }

        // ESC to close modals
        document.addEventListener('keydown', function (e) {
            closeDetailModal();
        }
        });

        // Auto open create modal if triggered from other page
        document.addEventListener('DOMContentLoaded', function () {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('create_for')) {
                const equipId = urlParams.get('create_for');
                openCreateModal();
                const select = document.querySelector('select[name="equipment_id"]');
                if (select) {
                    select.value = equipId;
                    // If using a custom select library/searchable select logic, we might need to trigger it here
                    // For now assuming native select (or search logic will handle pre-selected value)
                }
            }
        });
    </script>
</body>

</html>