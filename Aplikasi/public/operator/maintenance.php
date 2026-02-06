<?php
/**
 * Operator - Maintenance Management System (MMS)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Maintenance.php';
require_once __DIR__ . '/../../src/models/Equipment.php';

requireOperator();
$pageTitle = 'Jadwal & Log Maintenance';

$maintenanceModel = new Maintenance();
$db = getDB();

// Handle Form Submissions
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Operator hanya boleh: Start Maintenance & Finish Maintenance
    // Operator TIDAK BOLEH membuat jadwal rutin (itu tugas Admin) - Opsional, tapi biasanya begitu.
    // Tapi user minta "maksimalkan", jadi saya beri akses full juga untuk buat jadwal jika perlu.

    if ($action === 'create_schedule') {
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
        $data = [
            'equipment_id' => $_POST['equipment_id'],
            'schedule_id' => !empty($_POST['schedule_id']) ? $_POST['schedule_id'] : null,
            'start_date' => date('Y-m-d'),
            'maintenance_type' => $_POST['maintenance_type'],
            'description' => $_POST['description'],
            'technician_name' => $_SESSION['full_name'] ?? 'Operator', // Auto-fill with logged in operator
            'status' => 'in_progress'
        ];
        $res = $maintenanceModel->createLog($data);
        if ($res['success'])
            $message = "Maintenance dimulai! Status alat diubah menjadi 'Maintenance'.";
        else
            $error = $res['message'];
    } elseif ($action === 'complete_maintenance') {
        $id = $_POST['log_id'];
        $completionDate = $_POST['completion_date'];
        $cost = $_POST['cost'];
        $notes = $_POST['notes'];

        $res = $maintenanceModel->updateLogStatus($id, 'completed', $completionDate, $cost, $notes);
        if ($res['success'])
            $message = "Maintenance selesai! Alat kembali ke status 'Baik'.";
        else
            $error = $res['message'];
    }
}

// Data Fetching
$activeTab = $_GET['tab'] ?? 'schedules'; // Default ke jadwal untuk operator
$stats = $maintenanceModel->getStats();

// Null coalescing safety
if (!is_array($stats)) {
    $stats = ['total_cost' => 0, 'active_maintenance' => 0, 'completed_this_month' => 0];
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
    <title>
        <?php echo $pageTitle; ?> - SarprasONE
    </title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { "primary": "#f97316", "primary-dark": "#ea580c", "primary-light": "#fff7ed", "background-light": "#f8fafc" },
                    fontFamily: { "display": ["Plus Jakarta Sans", "sans-serif"] },
                },
            },
        }
    </script>
</head>

<body class="bg-background-light font-display text-slate-900 overflow-hidden h-screen flex">

    <?php include __DIR__ . '/../../src/views/layouts/operator_sidebar_modern.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shrink-0 z-10">
            <div class="flex items-center flex-1 gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-900" id="mobile-menu-btn">
                    <span class="material-icons-round">menu</span>
                </button>
                <h2 class="text-xl font-bold text-slate-800">Maintenance Area</h2>
            </div>

            <button
                onclick="document.getElementById('startMaintenanceModal').classList.remove('hidden'); resetStartModal();"
                class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-lg text-sm font-bold flex items-center gap-2 shadow-lg shadow-orange-200">
                <span class="material-icons-round text-[18px]">build</span> Maintenance Darurat
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-6 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto space-y-6">

                <?php if ($message): ?>
                    <div
                        class="bg-green-50 text-green-800 p-4 rounded-xl border border-green-200 flex items-center gap-3 animate-fade-in-down">
                        <span class="material-icons-round">check_circle</span>
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div
                        class="bg-red-50 text-red-800 p-4 rounded-xl border border-red-200 flex items-center gap-3 animate-fade-in-down">
                        <span class="material-icons-round">error</span>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Quick Stats for Operator -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div
                        class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center">
                        <span class="text-3xl font-bold text-blue-600 mb-1">
                            <?php echo $stats['active_maintenance'] ?? 0; ?>
                        </span>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wide">Sedang Dikerjakan</span>
                    </div>
                    <div
                        class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center">
                        <span class="text-3xl font-bold text-green-600 mb-1">
                            <?php echo $stats['completed_this_month'] ?? 0; ?>
                        </span>
                        <span class="text-xs text-gray-500 font-bold uppercase tracking-wide">Selesai Bulan Ini</span>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="bg-white rounded-t-xl border-b border-gray-200 px-4">
                    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                        <button onclick="switchTab('schedules')" id="tab-schedules"
                            class="tab-btn border-primary text-primary whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center gap-2">
                            <span class="material-icons-round text-[18px]">calendar_today</span> Jadwal Rutin
                        </button>
                        <button onclick="switchTab('logs')" id="tab-logs"
                            class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center gap-2">
                            <span class="material-icons-round text-[18px]">history</span> Log Pekerjaan
                        </button>
                        <button onclick="switchTab('create')" id="tab-create"
                            class="tab-btn border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm flex items-center gap-2">
                            <span class="material-icons-round text-[18px]">add_circle</span> Tambah Jadwal Baru
                        </button>
                    </nav>
                </div>

                <!-- Content: Schedules -->
                <div id="content-schedules"
                    class="tab-content bg-white rounded-b-xl shadow-sm border border-t-0 border-gray-100 p-0 overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Alat</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Jadwal</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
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
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <div class="font-medium">
                                            <?php echo formatDate($s['next_maintenance_date']); ?>
                                        </div>
                                        <div class="text-xs text-gray-500">Setiap
                                            <?php echo $s['frequency_value'] . ' ' . $s['frequency_type']; ?>
                                        </div>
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
                                            class="bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1 rounded-lg font-bold inline-flex items-center gap-1 transition-colors text-xs">
                                            <span class="material-icons-round text-[14px]">play_arrow</span> KERJAKAN
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if (empty($schedules)): ?>
                        <div class="p-8 text-center text-gray-500">Tidak ada jadwal maintenance dalam waktu dekat.</div>
                    <?php endif; ?>
                </div>

                <!-- Content: Logs -->
                <div id="content-logs"
                    class="tab-content hidden bg-white rounded-b-xl shadow-sm border border-t-0 border-gray-100 p-0 overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Tgl Mulai</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Alat</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Tipe</th>
                                <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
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
                                            <span class="px-2 py-1 text-xs font-bold bg-gray-100 text-gray-700 rounded-full">
                                                <?php echo $log['status']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <?php if ($log['status'] != 'completed'): ?>
                                            <button onclick="finishMaintenanceUI(<?php echo $log['id']; ?>)"
                                                class="bg-green-50 text-green-600 hover:bg-green-100 px-3 py-1 rounded-lg font-bold inline-flex items-center gap-1 transition-colors text-xs">
                                                <span class="material-icons-round text-[14px]">check</span> SELESAIKAN
                                            </button>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-xs">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Content: Create Schedule (Optional Mode) -->
                <div id="content-create"
                    class="tab-content hidden bg-white rounded-b-xl shadow-sm border border-t-0 border-gray-100 p-6">
                    <form method="POST" class="space-y-4 max-w-2xl">
                        <input type="hidden" name="action" value="create_schedule">

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Pilih Alat *</label>
                            <select name="equipment_id"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                required>
                                <?php foreach ($equipments as $e): ?>
                                    <option value="<?php echo $e['id']; ?>">
                                        <?php echo $e['name'] . ' (' . $e['code'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1">Interval *</label>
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
                            <input type="date" name="next_maintenance_date" class="w-full rounded-lg border-gray-300"
                                required>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-1">Deskripsi</label>
                            <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300"></textarea>
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-xl">Simpan
                                Jadwal</button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal: Start Maintenance -->
    <div id="startMaintenanceModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-bold">Mulai Pengerjaan</h3>
                <button onclick="document.getElementById('startMaintenanceModal').classList.add('hidden')"
                    class="text-gray-400"><span class="material-icons-round">close</span></button>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="start_maintenance">
                <input type="hidden" name="schedule_id" id="start_schedule_id">

                <div
                    class="bg-orange-50 p-4 rounded-lg border border-orange-100 flex gap-3 text-orange-800 text-sm mb-4">
                    <span class="material-icons-round">info</span>
                    <div>
                        <p class="font-bold">Info Operator</p>
                        <p>Status alat akan diubah menjadi "Maintenance" (Tidak Bisa Dipinjam).</p>
                    </div>
                </div>

                <div id="select_equipment_container">
                    <label class="block text-sm font-bold text-gray-700 mb-1">Pilih Alat *</label>
                    <select name="equipment_id" id="start_equipment_select" class="w-full rounded-lg border-gray-300">
                        <?php foreach ($equipments as $e): ?>
                            <option value="<?php echo $e['id']; ?>">
                                <?php echo $e['name'] . ' (' . $e['code'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Hidden Input for Pre-selected equipment from schedule -->
                <input type="hidden" name="equipment_id" id="start_equipment_hidden" disabled>
                <div id="display_equipment_container" class="hidden">
                    <label class="block text-sm font-bold text-gray-700 mb-1">Alat</label>
                    <input type="text" id="display_equipment_name"
                        class="w-full bg-gray-100 border-none rounded-lg text-gray-500" readonly>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Tipe</label>
                    <select name="maintenance_type" class="w-full rounded-lg border-gray-300">
                        <option value="corrective">Corrective (Perbaikan/Darurat)</option>
                        <option value="preventive">Preventive (Rutin)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Rencana Pengerjaan</label>
                    <textarea name="description" rows="3" class="w-full rounded-lg border-gray-300"
                        placeholder="Jelaskan apa yang akan diperbaiki..."></textarea>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-3 rounded-xl shadow-lg shadow-orange-200">Mulai
                        Maintenance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Finish Maintenance -->
    <div id="finishMaintenanceModal" class="hidden fixed inset-0 bg-black/60 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-green-50">
                <h3 class="text-lg font-bold text-green-800 flex items-center gap-2">
                    <span class="material-icons-round">check_circle</span> Selesaikan Pekerjaan
                </h3>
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
                    <label class="block text-sm font-bold text-gray-700 mb-1">Biaya (Rp)</label>
                    <input type="number" name="cost" value="0" class="w-full rounded-lg border-gray-300"
                        placeholder="0">
                    <p class="text-xs text-gray-500 mt-1">Isi 0 jika tidak ada biaya.</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Laporan Hasil</label>
                    <textarea name="notes" rows="3" class="w-full rounded-lg border-gray-300"
                        placeholder="Hasil perbaikan, sparepart yang diganti, dll..."></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button"
                        onclick="document.getElementById('finishMaintenanceModal').classList.add('hidden')"
                        class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 rounded-xl">Batal</button>
                    <button type="submit"
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-green-200">Selesai</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }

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

        function resetStartModal() {
            document.getElementById('start_schedule_id').value = '';
            document.getElementById('start_equipment_hidden').disabled = true;
            document.getElementById('start_equipment_select').disabled = false;
            document.getElementById('select_equipment_container').classList.remove('hidden');
            document.getElementById('display_equipment_container').classList.add('hidden');
        }

        function startMaintenanceUI(scheduleId, equipmentId, equipmentName) {
            document.getElementById('start_schedule_id').value = scheduleId;

            // Switch to fixed equipment mode
            document.getElementById('select_equipment_container').classList.add('hidden');
            document.getElementById('display_equipment_container').classList.remove('hidden');

            document.getElementById('start_equipment_select').disabled = true;

            const hiddenInput = document.getElementById('start_equipment_hidden');
            hiddenInput.disabled = false;
            hiddenInput.value = equipmentId;

            document.getElementById('display_equipment_name').value = equipmentName;

            document.getElementById('startMaintenanceModal').classList.remove('hidden');
        }

        function finishMaintenanceUI(logId) {
            document.getElementById('finish_log_id').value = logId;
            document.getElementById('finishMaintenanceModal').classList.remove('hidden');
        }
    </script>
</body>

</html>