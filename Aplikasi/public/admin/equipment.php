<?php
/**
 * Admin - Equipment Management (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Equipment.php';
require_once __DIR__ . '/../../src/models/Category.php';
require_once __DIR__ . '/../../src/models/Room.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireAdmin();
$pageTitle = 'Manajemen Equipment';
$db = getDB();
$equipmentModel = new Equipment();
$categoryModel = new Category();
$roomModel = new Room();
$reportModel = new Report();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        // Check if batch insert (quantity > 1)
        $quantity = (int) ($_POST['quantity'] ?? 1);

        if ($action === 'create' && $quantity > 1) {
            // Batch insert
            // Lookup room name for legacy 'location' field
            $roomName = '';
            if (!empty($_POST['room_id'])) {
                $room = $roomModel->findById($_POST['room_id']);
                $roomName = $room['name'] ?? '';
            }

            $data = [
                'name' => sanitize($_POST['name']),
                'category_id' => $_POST['category_id'],
                'room_id' => $_POST['room_id'],
                'location' => $roomName, // Legacy support
                'current_condition' => $_POST['current_condition'],
                'description' => sanitize($_POST['description']),
                'equipment_type' => $_POST['equipment_type'] ?? 'asset',
                'consumable_type' => !empty($_POST['consumable_type']) ? sanitize($_POST['consumable_type']) : null
            ];

            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['image'], 'equipment');
                if ($upload['success']) {
                    $data['image'] = $upload['path'];
                }
            }

            $result = $equipmentModel->createBatch($data, $quantity);
        } else {
            // Single insert or update
            // Lookup room name for legacy 'location' field
            $roomName = '';
            if (!empty($_POST['room_id'])) {
                $room = $roomModel->findById($_POST['room_id']);
                $roomName = $room['name'] ?? '';
            }

            $data = [
                'code' => sanitize($_POST['code']),
                'name' => sanitize($_POST['name']),
                'category_id' => $_POST['category_id'],
                'room_id' => $_POST['room_id'],
                'location' => $roomName, // Legacy support
                'stock' => $_POST['stock'] ?? 1,
                'current_condition' => $_POST['current_condition'],
                'description' => sanitize($_POST['description']),
                'equipment_type' => $_POST['equipment_type'] ?? 'asset',
                'consumable_type' => !empty($_POST['consumable_type']) ? sanitize($_POST['consumable_type']) : null
            ];

            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload = uploadFile($_FILES['image'], 'equipment');
                if ($upload['success']) {
                    $data['image'] = $upload['path'];
                }
            }

            if ($action === 'create') {
                $result = $equipmentModel->create($data);
            } else {
                $result = $equipmentModel->update($_POST['id'], $data);
            }
        }

        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'delete') {
        $result = $equipmentModel->delete($_POST['id']);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'bulk_delete') {
        $ids = $_POST['ids'] ?? [];
        if (empty($ids)) {
            $_SESSION['error'] = 'Tidak ada item yang dipilih';
        } else {
            $successCount = 0;
            $failCount = 0;
            foreach ($ids as $id) {
                $result = $equipmentModel->delete($id);
                if ($result['success']) {
                    $successCount++;
                } else {
                    $failCount++;
                }
            }
            $_SESSION['success'] = "Berhasil menghapus $successCount item." . ($failCount > 0 ? " Gagal menghapus $failCount item." : "");
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'import_csv') {
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Gagal upload file CSV';
            header('Location: equipment.php?tab=import');
            exit;
        }

        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');

        if (!$handle) {
            $_SESSION['error'] = 'Gagal membaca file CSV';
            header('Location: equipment.php?tab=import');
            exit;
        }

        // Skip header row
        $header = fgetcsv($handle);

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        while (($data = fgetcsv($handle)) !== FALSE) {
            // Expected format: code,name,category_id,room_id,stock,current_condition,description
            if (count($data) < 7) {
                $errorCount++;
                $errors[] = "Baris tidak lengkap: " . implode(',', $data);
                continue;
            }

            // Get room name for legacy location field  
            $roomName = '';
            if (!empty($data[3])) {
                $room = $roomModel->findById(trim($data[3]));
                $roomName = $room['name'] ?? '';
            }

            $result = $equipmentModel->create([
                'code' => sanitize(trim($data[0])),
                'name' => sanitize(trim($data[1])),
                'category_id' => (int) $data[2],
                'room_id' => !empty($data[3]) ? (int) $data[3] : null,
                'location' => $roomName,
                'stock' => (int) $data[4],
                'current_condition' => trim($data[5]),
                'description' => sanitize(trim($data[6]))
            ]);

            if ($result['success']) {
                $successCount++;
            } else {
                $errorCount++;
                $errors[] = $data[0] . ': ' . $result['message'];
            }
        }

        fclose($handle);

        if ($successCount > 0) {
            $_SESSION['success'] = "Berhasil import $successCount barang" . ($errorCount > 0 ? ", $errorCount gagal" : '');
        }
        if ($errorCount > 0 && $successCount == 0) {
            $_SESSION['error'] = "Semua import gagal. Error: " . implode('; ', array_slice($errors, 0, 3));
        }

        header('Location: equipment.php?tab=import');
        exit;
    }
}

$activeTab = $_GET['tab'] ?? 'grid';

$equipment = $equipmentModel->getAllGrouped();
$categories = $categoryModel->getAll();
$rooms = $roomModel->getAll();
$locations = $db->query("SELECT * FROM locations WHERE is_active = 1 ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$editEquipment = null;
if (isset($_GET['edit'])) {
    $editEquipment = $equipmentModel->findById($_GET['edit']);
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
                <h2 class="text-xl font-bold text-[#181410]">Manajemen Equipment</h2>
            </div>
            <div class="flex items-center gap-2">
                <a href="equipment_condition.php"
                    class="bg-blue-100 hover:bg-blue-200 text-blue-700 text-sm font-bold py-2 px-4 rounded-lg shadow-sm flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">filter_alt</span>
                    <span class="hidden sm:inline">Filter Kondisi</span>
                </a>
                <button onclick="toggleSelectionMode()" id="selectModeBtn"
                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg shadow-sm flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">checklist</span>
                    <span class="hidden sm:inline">Pilih Item</span>
                </button>
                <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                    class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg shadow-sm items-center gap-2 transition-all hidden sm:flex">
                    <span class="material-symbols-outlined text-[20px]">add</span>
                    Tambah Equipment
                </button>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto">

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-4">
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- TABS -->
                <div class="flex space-x-1 bg-gray-200 p-1 rounded-xl mb-6 w-fit">
                    <a href="?tab=grid"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all <?php echo $activeTab === 'grid' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        <span
                            class="material-symbols-outlined text-[18px] inline-block mr-1 align-text-bottom">apps</span>
                        Daftar Barang
                    </a>
                    <a href="?tab=import"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all <?php echo $activeTab === 'import' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        <span
                            class="material-symbols-outlined text-[18px] inline-block mr-1 align-text-bottom">upload_file</span>
                        Import CSV
                    </a>
                </div>

                <?php if ($activeTab === 'grid'): ?>
                    <!-- Equipment Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        <?php foreach ($equipment as $item): ?>
                            <div
                                class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                                <div class="aspect-square bg-gray-100 relative">
                                    <?php if ($item['image']): ?>
                                        <img src="<?php echo getFileUrl($item['image']); ?>"
                                            alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                                            <span class="material-symbols-outlined text-6xl">inventory_2</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="absolute top-2 right-2">
                                        <?php
                                        $conditionColors = [
                                            'baik' => 'bg-green-500',
                                            'rusak_ringan' => 'bg-yellow-500',
                                            'rusak_berat' => 'bg-red-500',
                                            'maintenance' => 'bg-blue-500'
                                        ];
                                        ?>
                                        <span
                                            class="<?php echo $conditionColors[$item['current_condition']] ?? 'bg-gray-500'; ?> text-white text-xs font-bold px-2 py-1 rounded-full">
                                            <?php echo ucfirst(str_replace('_', ' ', $item['current_condition'])); ?>
                                        </span>
                                    </div>
                                    <div class="absolute top-2 left-2 hidden selection-checkbox z-20">
                                        <input type="checkbox" name="selected_items[]" value="<?php echo $item['id']; ?>"
                                            class="w-5 h-5 rounded border-gray-300 text-primary focus:ring-primary cursor-pointer"
                                            onchange="updateSelectionUI()">
                                    </div>
                                </div>
                                <div class="p-4 relative">
                                    <!-- Overlay click target for selection mode -->
                                    <div class="absolute inset-0 z-10 hidden selection-overlay cursor-pointer"
                                        onclick="toggleItemSelection(this, <?php echo $item['id']; ?>)"></div>
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-1">
                                            <h3 class="font-bold text-gray-900 mb-1">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </h3>
                                            <p class="text-xs text-gray-500 font-mono">
                                                <?php echo htmlspecialchars($item['code']); ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <span class="bg-primary/10 text-primary text-sm font-bold px-2 py-1 rounded block">
                                                <?php echo $item['stock']; ?> Unit
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500 mb-3">
                                        <span class="material-symbols-outlined text-[14px]">category</span>
                                        <?php echo htmlspecialchars($item['category_name']); ?>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-gray-500 mb-3">
                                        <span class="material-symbols-outlined text-[14px]">location_on</span>
                                        <?php echo htmlspecialchars($item['location']); ?>
                                    </div>
                                    <div class="flex flex-col gap-2 relative z-10">
                                        <?php if ($item['is_batch']): ?>
                                            <button
                                                onclick="openBatchModal('<?php echo $item['batch_prefix']; ?>', '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['item_count']; ?>)"
                                                class="w-full bg-purple-50 hover:bg-purple-100 text-purple-600 text-xs font-bold py-2 px-3 rounded-lg text-center transition-colors cursor-pointer flex items-center justify-center gap-1 border border-purple-200">
                                                <span class="material-symbols-outlined text-[16px]">view_list</span>
                                                Kelola <?php echo $item['item_count']; ?> Unit
                                            </button>
                                        <?php endif; ?>

                                        <div class="flex gap-2">
                                            <a href="?edit=<?php echo $item['id']; ?>"
                                                class="flex-1 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-bold py-2 px-3 rounded-lg text-center transition-colors cursor-pointer border border-blue-200">
                                                Edit
                                            </a>
                                            <form method="POST" class="flex-1">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                <button type="submit"
                                                    onclick="return confirm('Yakin ingin menghapus equipment <?php echo htmlspecialchars($item['name']); ?>?')"
                                                    class="w-full bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold py-2 px-3 rounded-lg transition-colors cursor-pointer border border-red-200">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Bulk Action Floating Bar -->
                    <div id="bulkActionBar"
                        class="fixed bottom-6 left-1/2 transform -translate-x-1/2 bg-white rounded-xl shadow-2xl border border-gray-200 p-4 z-40 hidden flex items-center gap-6 animate-slide-up w-[90%] max-w-2xl">
                        <div class="flex items-center gap-3">
                            <span class="bg-gray-900 text-white text-xs font-bold px-3 py-1 rounded-full"
                                id="selectedCount">0</span>
                            <span class="font-bold text-gray-700 text-sm">Item Dipilih</span>
                        </div>
                        <div class="flex-1"></div>
                        <div class="flex items-center gap-2">
                            <button onclick="toggleSelectionMode()"
                                class="text-gray-500 hover:text-gray-700 font-bold text-sm px-3 py-2 rounded-lg hover:bg-gray-100 transition-colors">
                                Batal
                            </button>
                            <form method="POST" id="bulkDeleteForm" onsubmit="return confirmBulkDelete()">
                                <input type="hidden" name="action" value="bulk_delete">
                                <!-- Selected IDs will be injected here -->
                                <div id="bulkDeleteIds"></div>
                                <button type="submit"
                                    class="bg-red-500 hover:bg-red-600 text-white font-bold text-sm px-4 py-2 rounded-lg shadow-sm flex items-center gap-2 transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                    Hapus Terpilih
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- CONTENT: IMPORT CSV -->
                <?php if ($activeTab === 'import'): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-bold text-gray-900">Import Barang Dari CSV</h3>
                            <p class="text-sm text-gray-500 mt-1">Upload file CSV untuk menambahkan banyak barang sekaligus
                            </p>
                        </div>
                        <div class="p-6">
                            <!-- CSV Template Download -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                <div class="flex items-start gap-3">
                                    <span class="material-symbols-outlined text-blue-600 text-2xl">info</span>
                                    <div class="flex-1">
                                        <h4 class="font-bold text-blue-900 mb-2">Format CSV Yang Benar</h4>
                                        <p class="text-sm text-blue-800 mb-3">
                                            File CSV harus memiliki header berikut (urutan harus sesuai):
                                        </p>
                                        <code
                                            class="block bg-white border border-blue-200 rounded p-2 text-xs font-mono text-blue-900 mb-3">
                                                            code,name,category_id,room_id,stock,current_condition,description
                                                        </code>
                                        <p class="text-sm text-blue-800 mb-2">
                                            <strong>category_id:</strong> Lihat di menu Kategori<br>
                                            <strong>room_id:</strong> Lihat di menu Ruangan<br>
                                            <strong>current_condition:</strong> baik, rusak_ringan, rusak_berat, maintenance
                                        </p>
                                        <a href="templates/equipment_import_template.csv" download
                                            class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">download</span>
                                            Download Template CSV
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Upload Form -->
                            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                                <input type="hidden" name="action" value="import_csv">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Pilih File CSV</label>
                                    <input type="file" name="csv_file" accept=".csv" required
                                        class="w-full border border-gray-300 rounded-lg p-3 focus:border-primary focus:ring-primary">
                                    <p class="text-xs text-gray-500 mt-1">Format file: .csv • Maksimal ukuran: 2MB</p>
                                </div>
                                <div class="flex gap-3">
                                    <button type="submit"
                                        class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors inline-flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[20px]">upload</span>
                                        Upload & Import
                                    </button>
                                </div>
                            </form>

                            <!-- Example Preview -->
                            <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h4 class="font-bold text-gray-900 mb-2 text-sm">Contoh Isi CSV:</h4>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs font-mono">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="px-2 py-1 border">code</th>
                                                <th class="px-2 py-1 border">name</th>
                                                <th class="px-2 py-1 border">category_id</th>
                                                <th class="px-2 py-1 border">room_id</th>
                                                <th class="px-2 py-1 border">stock</th>
                                                <th class="px-2 py-1 border">current_condition</th>
                                                <th class="px-2 py-1 border">description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="bg-white">
                                                <td class="px-2 py-1 border">PROJ-001</td>
                                                <td class="px-2 py-1 border">Proyektor Epson</td>
                                                <td class="px-2 py-1 border">1</td>
                                                <td class="px-2 py-1 border">5</td>
                                                <td class="px-2 py-1 border">3</td>
                                                <td class="px-2 py-1 border">baik</td>
                                                <td class="px-2 py-1 border">Proyektor ruang kelas</td>
                                            </tr>
                                            <tr class="bg-white">
                                                <td class="px-2 py-1 border">CHAIR-101</td>
                                                <td class="px-2 py-1 border">Kursi Lipat</td>
                                                <td class="px-2 py-1 border">2</td>
                                                <td class="px-2 py-1 border">3</td>
                                                <td class="px-2 py-1 border">50</td>
                                                <td class="px-2 py-1 border">baik</td>
                                                <td class="px-2 py-1 border">Kursi aula</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <style>
                    @keyframes slide-up {
                        from {
                            transform: translate(-50%, 100%);
                            opacity: 0;
                        }

                        to {
                            transform: translate(-50%, 0);
                            opacity: 1;
                        }
                    }

                    .animate-slide-up {
                        animation: slide-up 0.3s ease-out forwards;
                    }
                </style>

                <!-- Script for Selection Logic -->
                <script>
                    let isSelectionMode = false;

                    function toggleSelectionMode() {
                        isSelectionMode = !isSelectionMode;
                        const checkboxes = document.querySelectorAll('.selection-checkbox');
                        const overlays = document.querySelectorAll('.selection-overlay');
                        const btnText = document.querySelector('#selectModeBtn span.hidden');
                        const bulkBar = document.getElementById('bulkActionBar');

                        if (isSelectionMode) {
                            checkboxes.forEach(el => el.classList.remove('hidden'));
                            overlays.forEach(el => el.classList.remove('hidden'));
                            if (btnText) btnText.textContent = 'Selesai';
                            document.getElementById('selectModeBtn').classList.add('bg-blue-100', 'text-blue-700');
                        } else {
                            checkboxes.forEach(el => {
                                el.classList.add('hidden');
                                el.querySelector('input').checked = false;
                            });
                            overlays.forEach(el => el.classList.add('hidden'));
                            if (btnText) btnText.textContent = 'Pilih Item';
                            document.getElementById('selectModeBtn').classList.remove('bg-blue-100', 'text-blue-700');
                            bulkBar.classList.add('hidden');
                        }
                        updateSelectionUI();
                    }

                    function toggleItemSelection(overlay, id) {
                        const checkbox = overlay.closest('.bg-white').querySelector('input[type="checkbox"]');
                        checkbox.checked = !checkbox.checked;
                        updateSelectionUI();
                    }

                    function updateSelectionUI() {
                        const selectedCheckboxes = document.querySelectorAll('input[name="selected_items[]"]:checked');
                        const count = selectedCheckboxes.length;
                        const bulkBar = document.getElementById('bulkActionBar');

                        document.getElementById('selectedCount').textContent = count;

                        if (count > 0) {
                            bulkBar.classList.remove('hidden');
                        } else {
                            bulkBar.classList.add('hidden');
                        }
                    }

                    function confirmBulkDelete() {
                        const selectedCheckboxes = document.querySelectorAll('input[name="selected_items[]"]:checked');
                        const count = selectedCheckboxes.length;

                        if (count === 0) return false;

                        if (confirm(`Yakin ingin menghapus ${count} item yang dipilih? Tindakan ini tidak dapat dibatalkan.`)) {
                            const idsContainer = document.getElementById('bulkDeleteIds');
                            idsContainer.innerHTML = '';
                            selectedCheckboxes.forEach(cb => {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'ids[]';
                                input.value = cb.value;
                                idsContainer.appendChild(input);
                            });
                            return true;
                        }
                        return false;
                    }
                </script>

                <!-- Add/Edit Modal -->
                <div id="addModal"
                    class="<?php echo $editEquipment ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                    <div class="bg-white rounded-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-xl font-bold">
                                <?php echo $editEquipment ? 'Edit Equipment' : 'Tambah Equipment Baru'; ?>
                            </h3>
                            <button onclick="window.location.href='equipment.php'"
                                class="text-gray-400 hover:text-gray-600">
                                <span class="material-symbols-outlined">close</span>
                            </button>
                        </div>
                        <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                            <input type="hidden" name="action"
                                value="<?php echo $editEquipment ? 'update' : 'create'; ?>">
                            <?php if ($editEquipment): ?>
                                <input type="hidden" name="id" value="<?php echo $editEquipment['id']; ?>">
                            <?php endif; ?>

                            <div class="grid grid-cols-2 gap-4">
                                <div class="col-span-2">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Kode Equipment *</label>
                                    <div class="flex gap-2">
                                        <input type="text" name="code" id="equipment_code"
                                            class="flex-1 rounded-lg border-gray-300 focus:border-primary focus:ring-primary font-mono"
                                            placeholder="Auto-generate atau input manual (XXX-YYYY-NNNN)"
                                            value="<?php echo $editEquipment['code'] ?? ''; ?>">
                                        <?php if (!$editEquipment): ?>
                                            <button type="button" onclick="autoGenerateCode()" id="generate_btn"
                                                class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                                                <span class="material-symbols-outlined text-[20px]">autorenew</span>
                                                Generate
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php if (!$editEquipment): ?>
                                            💡 Klik "Generate" untuk membuat kode otomatis (Format: XXX-NNN, contoh:
                                            FUR-101)
                                        <?php else: ?>
                                            Kode tidak dapat diubah saat edit
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Nama Equipment *</label>
                                    <div class="flex gap-2">
                                        <input type="text" name="name" id="equipment_name"
                                            class="flex-1 rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            required value="<?php echo $editEquipment['name'] ?? ''; ?>">
                                        <?php if (!$editEquipment): ?>
                                            <button type="button" onclick="detectWithAI()"
                                                class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                                                <span class="material-symbols-outlined text-[20px]">psychology</span>
                                                AI Detect
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div id="ai_feedback" class="hidden text-xs mt-2 p-2 rounded-lg">
                                        <!-- AI feedback akan muncul di sini -->
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        💡 Ketik nama lalu tekan <strong>Enter</strong> atau klik "<strong>AI
                                            Detect</strong>" untuk auto-fill
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Kategori *</label>
                                    <select name="category_id" id="category_select"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        required <?php echo !$editEquipment ? 'onchange="autoGenerateCode()"' : ''; ?>>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>" <?php echo ($editEquipment['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($cat['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Lokasi / Ruangan
                                            *</label>
                                        <div class="flex gap-2">
                                            <select name="room_id" id="room_select"
                                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                                required>
                                                <option value="">Pilih Ruangan</option>
                                                <?php foreach ($rooms as $room): ?>
                                                    <?php
                                                    // Auto select logic: check room_id first, fallback to matching name in location string
                                                    $selected = '';
                                                    if ($editEquipment) {
                                                        if (isset($editEquipment['room_id']) && $editEquipment['room_id'] == $room['id']) {
                                                            $selected = 'selected';
                                                        } elseif (empty($editEquipment['room_id']) && $editEquipment['location'] == $room['name']) {
                                                            $selected = 'selected';
                                                        }
                                                    }
                                                    ?>
                                                    <option value="<?php echo $room['id']; ?>" <?php echo $selected; ?>>
                                                        <?php echo htmlspecialchars($room['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <a href="rooms.php" target="_blank"
                                                class="bg-gray-100 hover:bg-gray-200 text-gray-600 p-2 rounded-lg flex items-center justify-center transition-colors"
                                                title="Kelola Ruangan">
                                                <span class="material-symbols-outlined">settings</span>
                                            </a>
                                        </div>
                                        <input type="hidden" name="location" id="hidden_location" value="">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <?php if (!$editEquipment): ?>
                                        <div>
                                            <label class="block text-sm font-bold text-gray-700 mb-2">Jumlah Item *</label>
                                            <input type="number" name="quantity" id="quantity_input"
                                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                                required min="1" max="100" value="1" oninput="debouncedUpdateQuantity()">
                                            <p class="text-xs text-gray-500 mt-1" id="quantity_info">
                                                1 item = 1 kode unik. Untuk batch (contoh: 40 kursi), masukkan 40
                                            </p>
                                        </div>
                                    <?php else: ?>
                                        <div>
                                            <label class="block text-sm font-bold text-gray-700 mb-2">Stok *</label>
                                            <input type="number" name="stock"
                                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                                required min="0" value="<?php echo $editEquipment['stock'] ?? 1; ?>">
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Kondisi *</label>
                                        <select name="current_condition"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            required>
                                            <option value="baik" <?php echo ($editEquipment['current_condition'] ?? 'baik') === 'baik' ? 'selected' : ''; ?>>Baik</option>
                                            <option value="rusak_ringan" <?php echo ($editEquipment['current_condition'] ?? '') === 'rusak_ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                                            <option value="rusak_berat" <?php echo ($editEquipment['current_condition'] ?? '') === 'rusak_berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                                            <option value="maintenance" <?php echo ($editEquipment['current_condition'] ?? '') === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                            <option value="hilang" <?php echo ($editEquipment['current_condition'] ?? '') === 'hilang' ? 'selected' : ''; ?>>Hilang</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Tipe Equipment
                                            *</label>
                                        <select name="equipment_type" id="equipment_type"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                            onchange="toggleConsumableField()" required>
                                            <option value="asset" <?php echo ($editEquipment['equipment_type'] ?? 'asset') === 'asset' ? 'selected' : ''; ?>>Asset (Barang Pinjam)</option>
                                            <option value="consumable" <?php echo ($editEquipment['equipment_type'] ?? '') === 'consumable' ? 'selected' : ''; ?>>Consumable (Habis Pakai)
                                            </option>
                                        </select>
                                        <p class="text-xs text-gray-500 mt-1">Asset: dapat dipinjam. Consumable: sekali
                                            pakai</p>
                                    </div>
                                    <div id="consumable_type_field"
                                        style="display: <?php echo ($editEquipment['equipment_type'] ?? 'asset') === 'consumable' ? 'block' : 'none'; ?>;">
                                        <label class="block text-sm font-bold text-gray-700 mb-2">Jenis Barang Habis
                                            Pakai</label>
                                        <select name="consumable_type" id="consumable_type"
                                            class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                            <option value="">- Pilih Jenis -</option>
                                            <option value="Pulpen" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Pulpen' ? 'selected' : ''; ?>>Pulpen</option>
                                            <option value="Pensil" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Pensil' ? 'selected' : ''; ?>>Pensil</option>
                                            <option value="Spidol" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Spidol' ? 'selected' : ''; ?>>Spidol</option>
                                            <option value="Kertas" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Kertas' ? 'selected' : ''; ?>>Kertas</option>
                                            <option value="Tinta Printer" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Tinta Printer' ? 'selected' : ''; ?>>Tinta Printer</option>
                                            <option value="Baterai" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Baterai' ? 'selected' : ''; ?>>Baterai</option>
                                            <option value="Tisu" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Tisu' ? 'selected' : ''; ?>>Tisu</option>
                                            <option value="Penghapus" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Penghapus' ? 'selected' : ''; ?>>Penghapus</option>
                                            <option value="Penggaris" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Penggaris' ? 'selected' : ''; ?>>Penggaris</option>
                                            <option value="Staples" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Staples' ? 'selected' : ''; ?>>Staples</option>
                                            <option value="Lem" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Lem' ? 'selected' : ''; ?>>Lem</option>
                                            <option value="Lainnya" <?php echo ($editEquipment['consumable_type'] ?? '') === 'Lainnya' ? 'selected' : ''; ?>>Lainnya</option>
                                        </select>
                                        <p class="text-xs text-gray-500 mt-1">Pilih jenis barang consumable</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Deskripsi</label>
                                    <textarea name="description" rows="3"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"><?php echo $editEquipment['description'] ?? ''; ?></textarea>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Foto Equipment</label>
                                    <input type="file" name="image"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        accept="image/*">
                                    <?php if ($editEquipment && $editEquipment['image']): ?>
                                        <img src="<?php echo getFileUrl($editEquipment['image']); ?>" alt="Current"
                                            class="mt-2 max-w-xs rounded-lg">
                                    <?php endif; ?>
                                </div>

                                <div class="flex gap-3 pt-4">
                                    <button type="submit"
                                        class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors">
                                        <?php echo $editEquipment ? 'Update Equipment' : 'Tambah Equipment'; ?>
                                    </button>
                                    <a href="equipment.php"
                                        class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 px-6 rounded-lg text-center transition-colors">
                                        Batal
                                    </a>
                                </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Condition Pop-up Modal -->
    <div id="conditionModal"
        class="fixed inset-0 bg-black/60 flex items-center justify-center z-[60] hidden backdrop-blur-sm transition-all duration-300 opacity-0 transform scale-95">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="p-6 text-center border-b border-gray-100">
                <div
                    class="w-16 h-16 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <span class="material-symbols-outlined text-3xl">fact_check</span>
                </div>
                <h3 class="text-xl font-bold text-gray-900">Kondisi Barang</h3>
                <p class="text-sm text-gray-500 mt-1">Bagaimana kondisi fisik barang saat ini?</p>
            </div>

            <div class="p-6 grid grid-cols-2 gap-4">
                <button onclick="selectCondition('baru', 'baik')" type="button"
                    class="group relative p-4 rounded-xl border-2 border-gray-100 hover:border-green-500 hover:bg-green-50 transition-all text-left">
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="material-symbols-outlined text-green-500 text-3xl group-hover:scale-110 transition-transform">new_releases</span>
                        <div
                            class="w-4 h-4 rounded-full border-2 border-gray-300 group-hover:border-green-500 group-hover:bg-green-500 transition-colors">
                        </div>
                    </div>
                    <div class="font-bold text-gray-900 group-hover:text-green-700">Baru</div>
                    <div class="text-xs text-gray-500 mt-1">Kondisi sempurna, belum pernah dipakai</div>
                </button>

                <button onclick="selectCondition('bekas', 'baik')" type="button"
                    class="group relative p-4 rounded-xl border-2 border-gray-100 hover:border-blue-500 hover:bg-blue-50 transition-all text-left">
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="material-symbols-outlined text-blue-500 text-3xl group-hover:scale-110 transition-transform">inventory</span>
                        <div
                            class="w-4 h-4 rounded-full border-2 border-gray-300 group-hover:border-blue-500 group-hover:bg-blue-500 transition-colors">
                        </div>
                    </div>
                    <div class="font-bold text-gray-900 group-hover:text-blue-700">Bekas / Layak</div>
                    <div class="text-xs text-gray-500 mt-1">Pernah dipakai, fungsi normal</div>
                </button>

                <button onclick="selectCondition('rusak_ringan', 'rusak_ringan')" type="button"
                    class="group relative p-4 rounded-xl border-2 border-gray-100 hover:border-yellow-500 hover:bg-yellow-50 transition-all text-left">
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="material-symbols-outlined text-yellow-500 text-3xl group-hover:scale-110 transition-transform">build</span>
                        <div
                            class="w-4 h-4 rounded-full border-2 border-gray-300 group-hover:border-yellow-500 group-hover:bg-yellow-500 transition-colors">
                        </div>
                    </div>
                    <div class="font-bold text-gray-900 group-hover:text-yellow-700">Rusak Ringan</div>
                    <div class="text-xs text-gray-500 mt-1">Perlu perbaikan minor / maintenance</div>
                </button>

                <button onclick="selectCondition('rusak_berat', 'rusak_berat')" type="button"
                    class="group relative p-4 rounded-xl border-2 border-gray-100 hover:border-red-500 hover:bg-red-50 transition-all text-left">
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="material-symbols-outlined text-red-500 text-3xl group-hover:scale-110 transition-transform">delete_forever</span>
                        <div
                            class="w-4 h-4 rounded-full border-2 border-gray-300 group-hover:border-red-500 group-hover:bg-red-500 transition-colors">
                        </div>
                    </div>
                    <div class="font-bold text-gray-900 group-hover:text-red-700">Rusak Berat</div>
                    <div class="text-xs text-gray-500 mt-1">Tidak berfungsi, perlu penggantian</div>
                </button>
            </div>

            <div class="p-4 bg-gray-50 border-t border-gray-100 text-center">
                <button onclick="closeConditionModal()" type="button"
                    class="text-gray-500 hover:text-gray-700 font-medium text-sm">
                    Batal, kembali ke form
                </button>
            </div>
        </div>
    </div>

    <!-- Batch Management Modal -->
    <div id="batchModal"
        class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-[70] p-4 backdrop-blur-sm transition-all duration-300 opacity-0 transform scale-95">
        <div class="bg-white rounded-2xl w-full max-w-4xl shadow-2xl flex flex-col max-h-[90vh]">
            <div class="p-6 border-b border-gray-100 flex items-center justify-between shrink-0">
                <div>
                    <h3 class="text-xl font-bold text-gray-900" id="batchModalTitle">Kelola Unit Batch</h3>
                    <p class="text-sm text-gray-500 mt-1">Kelola kondisi setiap unit secara individual</p>
                </div>
                <button onclick="closeBatchModal()"
                    class="text-gray-400 hover:text-gray-600 p-2 hover:bg-gray-100 rounded-full transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-0">
                <div id="batchLoading" class="text-center py-12 hidden">
                    <div
                        class="animate-spin w-10 h-10 border-4 border-primary border-t-transparent rounded-full mx-auto mb-4">
                    </div>
                    <p class="text-gray-500 font-medium">Memuat data unit...</p>
                </div>

                <table class="w-full text-sm text-left hidden" id="batchTable">
                    <thead class="bg-gray-50 text-gray-500 font-semibold sticky top-0 z-10 box-shadow-sm">
                        <tr>
                            <th class="px-6 py-3">Kode Unit</th>
                            <th class="px-6 py-3">Nama Unit</th>
                            <th class="px-6 py-3">Kondisi Saat Ini</th>
                            <th class="px-6 py-3 text-center">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100" id="batchTableBody">
                        <!-- Content will be injected via JS -->
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-gray-100 bg-gray-50 flex justify-end shrink-0">
                <button onclick="closeBatchModal()"
                    class="bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 font-bold py-2 px-6 rounded-lg transition-colors shadow-sm">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }

        // ==============================================
        // CONSUMABLE TYPE TOGGLE
        // ==============================================
        function toggleConsumableField() {
            const equipmentType = document.getElementById('equipment_type').value;
            const consumableField = document.getElementById('consumable_type_field');
            const consumableSelect = document.getElementById('consumable_type');

            if (equipmentType === 'consumable') {
                consumableField.style.display = 'block';
                consumableSelect.required = false; // Optional for consumable
            } else {
                consumableField.style.display = 'none';
                consumableSelect.required = false;
                consumableSelect.value = ''; // Clear selection
            }
        }

        // ==============================================
        // BATCH MANAGEMENT LOGIC
        // ==============================================

        function openBatchModal(prefix, name, count) {
            const modal = document.getElementById('batchModal');
            const title = document.getElementById('batchModalTitle');
            const listContainer = document.getElementById('batchTableBody');
            const table = document.getElementById('batchTable');
            const loading = document.getElementById('batchLoading');

            // Set Title
            title.textContent = `Kelola Unit: ${name}`;

            // Show Modal
            modal.classList.remove('hidden');
            loading.classList.remove('hidden');
            table.classList.add('hidden');

            // Animate In
            setTimeout(() => {
                modal.classList.remove('opacity-0', 'scale-95');
                modal.classList.add('opacity-100', 'scale-100');
            }, 10);

            // Fetch Data
            fetch(`../api/get_batch_details.php?prefix=${prefix}`)
                .then(response => response.json())
                .then(data => {
                    loading.classList.add('hidden');
                    if (data.success) {
                        renderBatchTable(data.items);
                        table.classList.remove('hidden');
                    } else {
                        alert('Gagal memuat data: ' + data.message);
                        closeBatchModal();
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Terjadi kesalahan saat memuat data');
                    closeBatchModal();
                });
        }

        function closeBatchModal() {
            const modal = document.getElementById('batchModal');
            modal.classList.remove('opacity-100', 'scale-100');
            modal.classList.add('opacity-0', 'scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);

            // Refresh parent page to update global counts
            // Optional: location.reload(); 
        }

        function renderBatchTable(items) {
            const tbody = document.getElementById('batchTableBody');
            tbody.innerHTML = '';

            items.forEach(item => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-gray-50 transition-colors group';

                // Color badge logic
                let badgeClass = 'bg-gray-100 text-gray-600';
                if (item.current_condition === 'baik') badgeClass = 'bg-green-100 text-green-700';
                if (item.current_condition === 'rusak_ringan') badgeClass = 'bg-yellow-100 text-yellow-700';
                if (item.current_condition === 'rusak_berat') badgeClass = 'bg-red-100 text-red-700';

                tr.innerHTML = `
                    <td class="px-6 py-4 font-mono text-xs font-bold text-gray-600">${item.code}</td>
                    <td class="px-6 py-4 font-medium text-gray-900">${item.name}</td>
                    <td class="px-6 py-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${badgeClass}">
                            ${item.current_condition.replace('_', ' ').toUpperCase()}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <div class="flex items-center justify-center gap-1 opacity-100">
                            <!-- Quick Condition -->
                            <button onclick="updateUnitCondition(${item.id}, 'baik', this)" class="p-1 rounded bg-green-50 hover:bg-green-100 text-green-600 transition-colors" title="Set Baik">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                            </button>
                            <button onclick="updateUnitCondition(${item.id}, 'rusak_ringan', this)" class="p-1 rounded bg-yellow-50 hover:bg-yellow-100 text-yellow-600 transition-colors" title="Set Rusak Ringan">
                                <span class="material-symbols-outlined text-[18px]">build</span>
                            </button>
                            <button onclick="updateUnitCondition(${item.id}, 'rusak_berat', this)" class="p-1 rounded bg-red-50 hover:bg-red-100 text-red-600 transition-colors" title="Set Rusak Berat">
                                <span class="material-symbols-outlined text-[18px]">cancel</span>
                            </button>
                             <button onclick="updateUnitCondition(${item.id}, 'maintenance', this)" class="p-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-600 transition-colors" title="Set Maintenance">
                                <span class="material-symbols-outlined text-[18px]">engineering</span>
                            </button>

                            <a href="disposals.php?create_for=${item.id}" target="_blank" class="p-1 rounded bg-orange-50 hover:bg-orange-100 text-orange-600 transition-colors" title="Ajukan Disposal (Afkir)">
                                <span class="material-symbols-outlined text-[18px]">delete_forever</span>
                            </a>
                            
                            <!-- Divider -->
                            <div class="h-5 w-px bg-gray-300 mx-2"></div>

                            <!-- Management -->
                            <a href="?edit=${item.id}" class="p-1 rounded bg-blue-50 hover:bg-blue-100 text-blue-600 transition-colors" title="Edit Detail Item">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                            </a>
                            <form method="POST" class="inline-block" onsubmit="return confirm('Yakin ingin menghapus item ${item.code}? item ini akan dihapus permanen.')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="${item.id}">
                                <button type="submit" class="p-1 rounded bg-red-50 hover:bg-red-100 text-red-600 transition-colors" title="Hapus Item Ini">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                </button>
                            </form>
                        </div>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function updateUnitCondition(id, condition, btn) {
            // Show loading state on button
            const originalIcon = btn.innerHTML;
            btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full"></span>';
            btn.disabled = true;

            fetch('../api/update_condition.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, condition })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Update UI Row directly without reload
                        const row = btn.closest('tr');
                        const badge = row.querySelector('td:nth-child(3) span');

                        let badgeClass = 'bg-gray-100 text-gray-600';
                        if (condition === 'baik') badgeClass = 'bg-green-100 text-green-700';
                        if (condition === 'rusak_ringan') badgeClass = 'bg-yellow-100 text-yellow-700';
                        if (condition === 'rusak_berat') badgeClass = 'bg-red-100 text-red-700';
                        if (condition === 'maintenance') badgeClass = 'bg-blue-100 text-blue-700';

                        badge.className = `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${badgeClass}`;
                        badge.textContent = condition.replace('_', ' ').toUpperCase();

                        // Show success feedback toast (optional)
                    } else {
                        alert('Gagal update: ' + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Connection error');
                })
                .finally(() => {
                    btn.innerHTML = originalIcon;
                    btn.disabled = false;
                });
        }

        // ==============================================
        // CONDITION MODAL LOGIC
        // ==============================================

        let isConditionSelected = false;

        // Intercept Form Submission
        const equipmentForm = document.querySelector('form[method="POST"]');
        if (equipmentForm) {
            equipmentForm.addEventListener('submit', function (e) {
                // Determine if we are creating or updating
                const actionInput = this.querySelector('input[name="action"]');
                const isDelete = actionInput && actionInput.value === 'delete';
                const isUpdate = actionInput && actionInput.value === 'update';

                // If deleting, allow
                if (isDelete) return;

                // If we already selected condition via modal, allow submit
                if (isConditionSelected) return;

                // Only intercept for CREATE action (adding items) as requested by user
                if (isUpdate) return;

                // Stop default submission
                e.preventDefault();

                // Show Condition Modal
                showConditionModal();
            });
        }

        function showConditionModal() {
            const modal = document.getElementById('conditionModal');
            modal.classList.remove('hidden');
            // Animation handling
            setTimeout(() => {
                modal.classList.remove('opacity-0', 'scale-95');
                modal.classList.add('opacity-100', 'scale-100');
            }, 10);
        }

        function closeConditionModal() {
            const modal = document.getElementById('conditionModal');
            modal.classList.remove('opacity-100', 'scale-100');
            modal.classList.add('opacity-0', 'scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        function selectCondition(type, dbValue) {
            const form = document.querySelector('form[method="POST"]');
            const conditionSelect = form.querySelector('select[name="current_condition"]');
            const descriptionArea = form.querySelector('textarea[name="description"]');

            if (conditionSelect) {
                conditionSelect.value = dbValue;
            }

            if (descriptionArea) {
                // Clean existing tags if any
                let desc = descriptionArea.value;
                desc = desc.replace('[BARU] ', '').replace('[BEKAS] ', '');

                if (type === 'baru') {
                    descriptionArea.value = '[BARU] ' + desc;
                } else if (type === 'bekas') {
                    descriptionArea.value = '[BEKAS] ' + desc;
                } else {
                    descriptionArea.value = desc;
                }
            }

            isConditionSelected = true;
            closeConditionModal();

            // Short delay for visual feedback then submit
            setTimeout(() => {
                if (form.requestSubmit) {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }, 300);
        }

        // ==============================================
        // AI SMART DETECTION SYSTEM
        // ==============================================

        // Enable Enter key on equipment name input
        const equipmentNameInput = document.getElementById('equipment_name');
        if (equipmentNameInput) {
            equipmentNameInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    detectWithAI();
                }
            });
        }

        // AI Detection Function
        async function detectWithAI() {
            const nameInput = document.getElementById('equipment_name');
            const feedback = document.getElementById('ai_feedback');
            const categorySelect = document.getElementById('category_select');
            const locationInput = document.querySelector('input[name="location"]');

            const name = nameInput.value.trim();

            if (!name) {
                showAIFeedback('⚠️ Masukkan nama equipment terlebih dahulu', 'warning');
                return;
            }

            // Show loading
            showAIFeedback('🤖 AI sedang menganalisis... <span class="inline-block animate-spin">⏳</span>', 'info');

            try {
                const response = await fetch('../api/detect_equipment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: name })
                });

                const data = await response.json();
                console.log('AI Response:', data);

                if (data.detected) {
                    // Auto-fill form
                    if (categorySelect && data.suggestions.category_id) {
                        categorySelect.value = data.suggestions.category_id;
                        // Trigger change event to auto-generate code
                        categorySelect.dispatchEvent(new Event('change'));
                    }

                    if (locationInput && data.suggestions.location) {
                        locationInput.value = data.suggestions.location;
                    }

                    // Show success feedback
                    const sugText = `<strong>${data.keyword}</strong> terdeteksi!<br>
                        📁 Kategori: <strong>${data.suggestions.category_name}</strong><br>
                        📍 Lokasi: <strong>${data.suggestions.location}</strong>`;
                    showAIFeedback('✅ ' + sugText, 'success');

                    // Auto-generate code after 500ms
                    setTimeout(() => {
                        if (typeof autoGenerateCode === 'function') {
                            autoGenerateCode();
                        }
                    }, 500);

                } else {
                    showAIFeedback('⚠️ ' + data.message + ' Silakan isi manual.', 'warning');
                }

            } catch (error) {
                console.error('AI Error:', error);
                showAIFeedback('❌ Terjadi kesalahan saat menghubungi AI', 'error');
            }
        }

        // Show AI Feedback
        function showAIFeedback(message, type) {
            const feedback = document.getElementById('ai_feedback');
            if (!feedback) return;

            const colors = {
                'success': 'bg-green-50 border-green-200 text-green-800',
                'error': 'bg-red-50 border-red-200 text-red-800',
                'warning': 'bg-yellow-50 border-yellow-200 text-yellow-800',
                'info': 'bg-blue-50 border-blue-200 text-blue-800'
            };

            feedback.className = `text-xs mt-2 p-3 rounded-lg border-2 ${colors[type] || colors.info}`;
            feedback.innerHTML = message;
            feedback.classList.remove('hidden');
        }

        // ==============================================
        // AUTO GENERATE CODE (EXISTING)
        // ==============================================
        async function autoGenerateCode() {
            const categorySelect = document.getElementById('category_select');
            const quantityInput = document.getElementById('quantity_input');
            const codeInput = document.getElementById('equipment_code');
            const quantityInfo = document.getElementById('quantity_info');

            if (!categorySelect.value) {
                // Jangan alert jika dipanggil dari quantity change, cukup return
                return;
            }

            const quantity = quantityInput ? parseInt(quantityInput.value) : 1;
            const isBatch = quantity > 1;

            // Update button text
            const generateBtn = document.querySelector('button[onclick="autoGenerateCode()"]');
            if (generateBtn) {
                if (isBatch) {
                    // Change to purple/batch style if desired, or just text
                    generateBtn.innerHTML = '<span class="material-symbols-outlined text-[20px]">library_add</span> Generate Batch';
                } else {
                    generateBtn.innerHTML = '<span class="material-symbols-outlined text-[20px]">autorenew</span> Generate';
                }
            }

            // Show loading state
            const originalValue = codeInput.value;
            codeInput.value = 'Generating...';
            codeInput.disabled = true;

            try {
                let url = `../api/item_code_generator.php?action=${isBatch ? 'batch' : 'generate'}&category_id=${categorySelect.value}`;

                if (isBatch) {
                    url += `&count=${quantity}`;
                }

                const response = await fetch(url);
                const text = await response.text();

                try {
                    const data = JSON.parse(text);

                    if (data.success) {
                        if (isBatch) {
                            const firstCode = data.codes[0];
                            const lastCode = data.codes[data.codes.length - 1];
                            codeInput.value = `${firstCode} - ${lastCode}`;
                            if (quantityInfo) {
                                quantityInfo.innerHTML = `✅ Akan membuat ${quantity} item dari <b>${firstCode}</b> sampai <b>${lastCode}</b>`;
                                quantityInfo.className = "text-xs text-green-600 mt-1 font-bold";
                            }
                        } else {
                            codeInput.value = data.code;
                            if (quantityInfo) {
                                quantityInfo.innerHTML = `1 item = 1 kode unik. Untuk batch (contoh: 40 kursi), masukkan 40`;
                                quantityInfo.className = "text-xs text-gray-500 mt-1";
                            }
                            showNotification('✅ Kode: ' + data.code, 'success');
                        }
                    } else {
                        codeInput.value = originalValue;
                        showNotification('❌ ' + data.message, 'error');
                    }
                } catch (e) {
                    console.error("Server Error Response:", text);
                    codeInput.value = originalValue;

                    // Fallback to simple API if robust fails (temporary fail-safe)
                    console.log("Falling back to simple generator...");
                    fallbackToSimpleGenerator(categorySelect.value, codeInput);
                }

            } catch (error) {
                codeInput.value = originalValue;
                showNotification('❌ Network Error', 'error');
                console.error(error);
            } finally {
                codeInput.disabled = isBatch; // Keep disabled if batch to prevent manual edit of range
                if (!isBatch) codeInput.disabled = false;
            }
        }

        async function fallbackToSimpleGenerator(categoryId, codeInput) {
            try {
                const response = await fetch(`../api/item_code_generator_simple.php?action=generate&category_id=${categoryId}`);
                const data = await response.json();
                if (data.success) {
                    codeInput.value = data.code;
                    showNotification('✅ Kode: ' + data.code, 'success');
                }
            } catch (e) {
                showNotification('❌ Gagal generate kode via fallback', 'error');
            }
        }

        let debounceTimer;
        function debouncedUpdateQuantity() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                const quantityInput = document.getElementById('quantity_input');
                if (quantityInput && quantityInput.value > 0) {
                    autoGenerateCode();
                }
            }, 500);
        }

        function updateQuantityInfo() {
            debouncedUpdateQuantity();
        }

        // Show notification
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white font-bold ${type === 'success' ? 'bg-green-500' : 'bg-red-500'
                }`;
            notification.textContent = message;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                notification.style.transition = 'opacity 0.3s';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Validate code format on input
        const codeInput = document.getElementById('equipment_code');
        if (codeInput) {
            codeInput.addEventListener('blur', function () {
                const code = this.value.trim();

                if (!code) return;

                // Skip validation for batch code ranges (e.g., "FUR-001-001 - 040")
                if (code.includes(' - ') || code.includes(' s/d ')) return;

                // Validate format: XXX-NNN (individual) or XXX-NNN-MMM (batch)
                const pattern = /^[A-Z]{3}-\d{3}(-\d{3})?$/;
                if (!pattern.test(code)) {
                    showNotification('⚠️ Format kode tidak valid. Gunakan format: XXX-NNN (contoh: FUR-001) atau XXX-NNN-MMM (batch)', 'error');
                }
            });
        }
    </script>
</body>

</html>