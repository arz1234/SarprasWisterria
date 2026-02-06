<?php
/**
 * Admin - Maintenance Management System (MMS)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Maintenance.php';
require_once __DIR__ . '/../../src/models/Equipment.php'; // For dropdowns

requireAdminOrOperator();
$pageTitle = 'Manajemen Maintenance';

$maintenanceModel = new Maintenance();
$equipmentModel = new Equipment(); // You might need to verify if this model exists and has getAll()
$db = getDB(); // Direct DB access for quick lists if models are limited

// Handle Form Submissions
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_schedule') {
        // Create Preventive Schedule
        $data = [
            'equipment_id' => $_POST['equipment_id'],
            'frequency_type' => $_POST['frequency_type'],
            'frequency_value' => $_POST['frequency_value'],
            'next_maintenance_date' => $_POST['next_maintenance_date'],
            'description' => $_POST['description']
        ];
        $res = $maintenanceModel->createSchedule($data);
        if ($res['success'])
            $message = $res['message'];
        else
            $error = $res['message'];
    } elseif ($action === 'start_maintenance') {
        // Start Maintenance (Log) - e.g. from Scanner or Manual
        $data = [
            'equipment_id' => $_POST['equipment_id'],
            'schedule_id' => !empty($_POST['schedule_id']) ? $_POST['schedule_id'] : null,
            'start_date' => date('Y-m-d'),
            'maintenance_type' => $_POST['maintenance_type'], // preventive/corrective
            'description' => $_POST['description'],
            'status' => 'in_progress'
        ];
        $res = $maintenanceModel->createLog($data);
        if ($res['success']) {
            $message = "Maintenance dimulai! Status alat diubah menjadi 'Maintenance'.";
            // Update equipment condition
            $equipmentModel->updateCondition($data['equipment_id'], 'maintenance', 'Maintenance dimulai');
        } else
            $error = $res['message'];
    } elseif ($action === 'complete_maintenance') {
        // Finish Maintenance
        $id = $_POST['log_id'];
        $completionDate = $_POST['completion_date'];
        $cost = $_POST['cost'];
        $notes = $_POST['notes'];

        $res = $maintenanceModel->updateLogStatus($id, 'completed', $completionDate, $cost, $notes);
        if ($res['success']) {
            // Update equipment condition back to 'baik'
            // Get log first to find equipment_id
            $log = $maintenanceModel->getLogById($id);
            if ($log) {
                $equipmentModel->updateCondition($log['equipment_id'], 'baik', 'Maintenance selesai', $_SESSION['user_id'] ?? null);
            }
            $message = "Maintenance selesai! Alat kembali ke status 'Baik'.";
        } else
            $error = $res['message'];
    } elseif ($action === 'progress_maintenance') {
        // Move from Scheduled to In Progress
        $id = $_POST['log_id'];
        $res = $maintenanceModel->updateLogStatus($id, 'in_progress');

        if ($res['success']) {
            $message = "Maintenance dimulai! Status diubah menjadi 'In Progress'.";

            // Juga update status alat ke 'maintenance' jika belum
            $log = $maintenanceModel->getLogById($id);
            if ($log) {
                $equipmentModel->updateCondition($log['equipment_id'], 'maintenance', 'Maintenance check-in dimulai (Progress)', getCurrentUserId());
            }
        } else {
            $error = $res['message'];
        }
    }
}

// Data Fetching
$activeTab = $_GET['tab'] ?? 'dashboard';
$stats = $maintenanceModel->getStats();

// Ensure stats is valid array with default values to prevent warnings
if (!is_array($stats)) {
    $stats = [
        'total_cost' => 0,
        'active_maintenance' => 0,
        'completed_this_month' => 0
    ];
}

$schedules = $maintenanceModel->getSchedules(['status' => 'upcoming']);
$logs = $maintenanceModel->getLogs();
$equipments = $db->query("SELECT id, code, name FROM equipment ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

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
                    colors: { "primary": "#ff7300", "primary-dark": "#e66800", "primary-light": "#fff1e5", "background-light": "#f8f7f5" },
                    fontFamily: { "display": ["Manrope", "sans-serif"] },
                },
            },
        }
    </script>
</head>

<body class="bg-background-light font-display text-[#181410] overflow-hidden h-screen flex">

    <?php include __DIR__ . '/../../src/views/layouts/modern_admin_sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <h2 class="text-xl font-bold text-[#181410]">Maintenance System</h2>
            <button onclick="document.getElementById('addScheduleModal').classList.remove('hidden')"
                class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">add</span> Buat Jadwal
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-6 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-8">

                <?php if ($message): ?>
                    <div class="bg-green-50 text-green-800 p-4 rounded-xl border border-green-200 flex items-center gap-3">
                        <span class="material-symbols-outlined">check_circle</span> <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-50 text-red-800 p-4 rounded-xl border border-red-200 flex items-center gap-3">
                        <span class="material-symbols-outlined">error</span> <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div
                        class="bg-white p-6 rounded-2xl shadow-sm border border-orange-100 relative overflow-hidden group">
                        <div
                            class="absolute right-0 top-0 w-24 h-24 bg-orange-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110">
                        </div>
                        <p class="text-gray-500 font-medium mb-1">Total Biaya (Bulan Ini)</p>
                        <h3 class="text-3xl font-bold text-gray-900">Rp
                            <?php echo number_format($stats['total_cost'] ?? 0, 0, ',', '.'); ?>
                        </h3>
                        <div class="mt-4 flex items-center gap-2 text-sm text-green-600 font-bold">
                            <span class="material-symbols-outlined text-[18px]">trending_up</span> Monitoring
                        </div>
                    </div>

                    <div
                        class="bg-white p-6 rounded-2xl shadow-sm border border-blue-100 relative overflow-hidden group">
                        <div
                            class="absolute right-0 top-0 w-24 h-24 bg-blue-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110">
                        </div>
                        <p class="text-gray-500 font-medium mb-1">Sedang Maintenance</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?php echo $stats['in_progress'] ?? 0; ?>
                            <span class="text-base font-normal text-gray-400">Unit</span>
                        </h3>
                        <div class="mt-4 text-sm text-blue-600 font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">build</span> Dalam Pengerjaan
                        </div>
                    </div>

                    <div
                        class="bg-white p-6 rounded-2xl shadow-sm border border-green-100 relative overflow-hidden group">
                        <div
                            class="absolute right-0 top-0 w-24 h-24 bg-green-50 rounded-bl-full -mr-4 -mt-4 transition-transform group-hover:scale-110">
                        </div>
                        <p class="text-gray-500 font-medium mb-1">Selesai (Bulan Ini)</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?php echo $stats['completed_this_month'] ?? 0; ?>
                            <span class="text-base font-normal text-gray-400">Tiket</span>
                        </h3>
                        <div class="mt-4 text-sm text-green-600 font-bold flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span> Completed
                        </div>
                    </div>
                </div>

                <!-- Maintenance Cost Chart -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">📊 Biaya Maintenance (6 Bulan Terakhir)</h3>
                            <p class="text-sm text-gray-500 mt-1">Tren biaya perbaikan & perawatan equipment</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-500">Total Keseluruhan</p>
                            <p class="text-2xl font-bold text-primary">
                                Rp <?php echo number_format($stats['total_cost'] ?? 0, 0, ',', '.'); ?>
                            </p>
                        </div>
                    </div>
                    <div class="relative h-80">
                        <canvas id="maintenanceChart"></canvas>
                    </div>
                </div>

                <script>
                    // Prepare data for chart
                    const monthlyData = <?php echo json_encode($stats['monthly_costs'] ?? []); ?>;

                    // Process data
                    const labels = monthlyData.map(item => {
                        const date = new Date(item.month + '-01');
                        return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
                    });

                    const costs = monthlyData.map(item => parseFloat(item.total_cost));

                    // Create chart
                    const ctx = document.getElementById('maintenanceChart').getContext('2d');
                    const maintenanceChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Biaya Maintenance (Rp)',
                                data: costs,
                                backgroundColor: 'rgba(255, 115, 0, 0.2)',
                                borderColor: '#ff7300',
                                borderWidth: 2,
                                borderRadius: 8,
                                barThickness: 50
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    padding: 12,
                                    titleFont: {
                                        size: 14,
                                        weight: 'bold'
                                    },
                                    bodyFont: {
                                        size: 13
                                    },
                                    callbacks: {
                                        label: function (context) {
                                            let label = context.dataset.label || '';
                                            if (label) {
                                                label += ': ';
                                            }
                                            label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                            return label;
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function (value) {
                                            return 'Rp ' + value.toLocaleString('id-ID');
                                        },
                                        font: {
                                            size: 11
                                        }
                                    },
                                    grid: {
                                        color: 'rgba(0, 0, 0, 0.05)'
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        font: {
                                            size: 11,
                                            weight: 'bold'
                                        }
                                    }
                                }
                            }
                        }
                    });
                </script>

                <!-- Tabs -->
                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                        <button onclick="switchTab('schedules')" id="tab-schedules"
                            class="tab-btn border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">calendar_month</span> Jadwal Rutin
                        </button>
                        <button onclick="switchTab('logs')" id="tab-logs"
                            class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">history</span> Riwayat & Log
                        </button>
                    </nav>
                </div>

                <!-- Content: Schedules -->
                <div id="content-schedules" class="tab-content">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Alat /
                                        Aset</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Frekuensi
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Jadwal
                                        Berikutnya</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Countdown
                                    </th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <?php foreach ($schedules as $s): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-bold text-gray-900">
                                                <?php echo htmlspecialchars($s['equipment_name']); ?>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                <?php echo htmlspecialchars($s['equipment_code']); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            Setiap <?php echo $s['frequency_value'] . ' ' . $s['frequency_type']; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                            <?php echo formatDate($s['next_maintenance_date']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                            $days = $s['days_until'];
                                            if ($days < 0)
                                                echo '<span class="px-2 py-1 text-xs font-bold bg-red-100 text-red-700 rounded-full">Telat ' . abs($days) . ' Hari</span>';
                                            elseif ($days == 0)
                                                echo '<span class="px-2 py-1 text-xs font-bold bg-orange-100 text-orange-700 rounded-full">HARI INI</span>';
                                            else
                                                echo '<span class="px-2 py-1 text-xs font-bold bg-green-100 text-green-700 rounded-full">' . $days . ' Hari Lagi</span>';
                                            ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <button
                                                onclick="startMaintenanceUI(<?php echo $s['id']; ?>, <?php echo $s['equipment_id']; ?>, '<?php echo $s['equipment_name']; ?>')"
                                                class="text-primary hover:text-primary-dark font-bold inline-flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[18px]">play_circle</span>
                                                Eksekusi
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php if (empty($schedules)): ?>
                            <div class="p-8 text-center text-gray-500">Belum ada jadwal maintenance preventif.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Content: Logs -->
                <div id="content-logs" class="tab-content hidden">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Tgl Mulai
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Alat</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Biaya</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo formatDate($log['start_date']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-bold text-gray-900">
                                                <?php echo htmlspecialchars($log['equipment_name']); ?>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                <?php echo htmlspecialchars($log['vendor_name'] ?? '-'); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 capitalize">
                                            <?php echo $log['maintenance_type']; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($log['status'] == 'completed'): ?>
                                                <span
                                                    class="px-2 py-1 text-xs font-bold bg-green-100 text-green-700 rounded-full">Selesai</span>
                                            <?php elseif ($log['status'] == 'in_progress'): ?>
                                                <span
                                                    class="px-2 py-1 text-xs font-bold bg-blue-100 text-blue-700 rounded-full animate-pulse">Sedang
                                                    Dikerjakan</span>
                                            <?php else: ?>
                                                <span
                                                    class="px-2 py-1 text-xs font-bold bg-gray-100 text-gray-700 rounded-full"><?php echo $log['status']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                            Rp <?php echo number_format($log['cost'], 0, ',', '.'); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <?php if ($log['status'] == 'scheduled'): ?>
                                                <form method="POST" class="inline"
                                                    onsubmit="return confirm('Mulai pengerjaan maintenance ini?');">
                                                    <input type="hidden" name="action" value="progress_maintenance">
                                                    <input type="hidden" name="log_id" value="<?php echo $log['id']; ?>">
                                                    <button type="submit"
                                                        class="text-blue-600 hover:text-blue-900 font-bold inline-flex items-center gap-1">
                                                        <span class="material-symbols-outlined text-[18px]">play_arrow</span>
                                                        Mulai
                                                    </button>
                                                </form>
                                                <span class="text-gray-300 mx-1">|</span>
                                            <?php endif; ?>

                                            <?php if ($log['status'] != 'completed'): ?>
                                                <button onclick="finishMaintenanceUI(<?php echo $log['id']; ?>)"
                                                    class="text-green-600 hover:text-green-900 font-bold inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[18px]">check</span> Selesaikan
                                                </button>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal: Add Schedule -->
    <div id="addScheduleModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-bold">Buat Jadwal Maintenance</h3>
                <button onclick="document.getElementById('addScheduleModal').classList.add('hidden')"
                    class="text-gray-400 hover:text-gray-600"><span
                        class="material-symbols-outlined">close</span></button>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="create_schedule">

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Pilih Alat *</label>
                    <select name="equipment_id"
                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary" required>
                        <?php foreach ($equipments as $e): ?>
                            <option value="<?php echo $e['id']; ?>"><?php echo $e['name'] . ' (' . $e['code'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Setiap *</label>
                        <input type="number" name="frequency_value" value="1" min="1"
                            class="w-full rounded-lg border-gray-300" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Satuan *</label>
                        <select name="frequency_type" class="w-full rounded-lg border-gray-300">
                            <option value="months">Bulan</option>
                            <option value="weeks">Minggu</option>
                            <option value="days">Hari</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Mulai Tanggal *</label>
                    <input type="date" name="next_maintenance_date" class="w-full rounded-lg border-gray-300" required>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300"></textarea>
                </div>

                <div class="pt-4">
                    <button type="submit"
                        class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-3 rounded-xl">Simpan
                        Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Start Maintenance -->
    <div id="startMaintenanceModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-bold">Mulai Pengerjaan</h3>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="start_maintenance">
                <input type="hidden" name="schedule_id" id="start_schedule_id">
                <input type="hidden" name="equipment_id" id="start_equipment_id">

                <div class="bg-orange-50 p-4 rounded-lg border border-orange-100 flex gap-3 text-orange-800 text-sm">
                    <span class="material-symbols-outlined">info</span>
                    Status alat ini akan diubah menjadi "Maintenance" dan tidak bisa dipinjam.
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Alat</label>
                    <input type="text" id="start_equipment_name"
                        class="w-full bg-gray-100 border-none rounded-lg text-gray-500" readonly>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Tipe</label>
                    <select name="maintenance_type" class="w-full rounded-lg border-gray-300">
                        <option value="preventive">Preventive (Rutin)</option>
                        <option value="corrective">Corrective (Perbaikan)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Keterangan Pengerjaan</label>
                    <textarea name="description" rows="3" class="w-full rounded-lg border-gray-300"
                        placeholder="Apa yang akan dikerjakan?"></textarea>
                </div>

                <button type="submit"
                    class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-3 rounded-xl mt-2">Mulai
                    Maintenance</button>
            </form>
            <div class="p-4 bg-gray-50 rounded-b-2xl text-center">
                <button type="button" onclick="document.getElementById('startMaintenanceModal').classList.add('hidden')"
                    class="text-gray-500 font-bold text-sm">Batal</button>
            </div>
        </div>
    </div>

    <!-- Modal: Finish Maintenance -->
    <div id="finishMaintenanceModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-bold text-green-700">Selesaikan Maintenance</h3>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="complete_maintenance">
                <input type="hidden" name="log_id" id="finish_log_id">

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Tanggal Selesai</label>
                    <input type="date" name="completion_date" value="<?php echo date('Y-m-d'); ?>"
                        class="w-full rounded-lg border-gray-300">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Biaya Perbaikan (Rp)</label>
                    <input type="number" name="cost" value="0" class="w-full rounded-lg border-gray-300">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Catatan Hasil</label>
                    <textarea name="notes" rows="3" class="w-full rounded-lg border-gray-300"
                        placeholder="Hasil perbaikan, sparepart yang diganti, dll..."></textarea>
                </div>

                <button type="submit"
                    class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-xl mt-2">Selesai &
                    Set Status 'Baik'</button>
            </form>
            <div class="p-4 bg-gray-50 rounded-b-2xl text-center">
                <button type="button"
                    onclick="document.getElementById('finishMaintenanceModal').classList.add('hidden')"
                    class="text-gray-500 font-bold text-sm">Batal</button>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.getElementById('content-' + tabName).classList.remove('hidden');

            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('border-primary', 'text-primary');
                el.classList.add('border-transparent', 'text-gray-500');
            });
            document.getElementById('tab-' + tabName).classList.remove('border-transparent', 'text-gray-500');
            document.getElementById('tab-' + tabName).classList.add('border-primary', 'text-primary');
        }

        function startMaintenanceUI(scheduleId, equipmentId, equipmentName) {
            document.getElementById('start_schedule_id').value = scheduleId;
            document.getElementById('start_equipment_id').value = equipmentId;
            document.getElementById('start_equipment_name').value = equipmentName;
            document.getElementById('startMaintenanceModal').classList.remove('hidden');
        }

        function finishMaintenanceUI(logId) {
            document.getElementById('finish_log_id').value = logId;
            document.getElementById('finishMaintenanceModal').classList.remove('hidden');
        }
    </script>
</body>

</html>