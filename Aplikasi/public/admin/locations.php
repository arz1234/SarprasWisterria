<?php
/**
 * Admin - Locations & Departments Management
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';

requireAdmin();
$pageTitle = 'Lokasi & Departemen';
$db = getDB();
$activeTab = $_GET['tab'] ?? 'locations';

// ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- LOCATION ACTIONS ---
    if ($action === 'create_location') {
        $stmt = $db->prepare("INSERT INTO locations (name, code, description, operating_hours_start, operating_hours_end, manager_id) VALUES (?, ?, ?, ?, ?, ?)");
        $managerId = !empty($_POST['manager_id']) ? $_POST['manager_id'] : null;
        if ($stmt->execute([$_POST['name'], $_POST['code'], $_POST['description'], $_POST['start'], $_POST['end'], $managerId])) {
            $_SESSION['success'] = "Lokasi baru berhasil ditambahkan.";
        } else {
            $_SESSION['error'] = "Gagal menambah lokasi.";
        }
        header("Location: locations.php?tab=locations");
        exit;
    }

    if ($action === 'delete_location') {
        if ($db->prepare("DELETE FROM locations WHERE id = ?")->execute([$_POST['id']])) {
            $_SESSION['success'] = "Lokasi berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus lokasi.";
        }
        header("Location: locations.php?tab=locations");
        exit;
    }

    // --- DEPARTMENT ACTIONS ---
    if ($action === 'create_dept') {
        $stmt = $db->prepare("INSERT INTO departments (name, head_of_department_id) VALUES (?, ?)");
        $headId = !empty($_POST['head_id']) ? $_POST['head_id'] : null;
        if ($stmt->execute([$_POST['name'], $headId])) {
            $_SESSION['success'] = "Departemen baru berhasil ditambahkan.";
        } else {
            $_SESSION['error'] = "Gagal menambah departemen.";
        }
        header("Location: locations.php?tab=departments");
        exit;
    }

    if ($action === 'delete_dept') {
        if ($db->prepare("DELETE FROM departments WHERE id = ?")->execute([$_POST['id']])) {
            $_SESSION['success'] = "Departemen berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus departemen.";
        }
        header("Location: locations.php?tab=departments");
        exit;
    }
}

// FETCH DATA
$locations = $db->query("SELECT l.*, u.full_name as manager_name FROM locations l LEFT JOIN users u ON l.manager_id = u.id ORDER BY l.name ASC")->fetchAll(PDO::FETCH_ASSOC);
$departments = $db->query("SELECT d.*, u.full_name as head_name FROM departments d LEFT JOIN users u ON d.head_of_department_id = u.id ORDER BY d.name ASC")->fetchAll(PDO::FETCH_ASSOC);
$teachers = $db->query("SELECT id, full_name, role FROM users WHERE role IN ('teacher', 'admin', 'operator', 'petugas') ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Lokasi & Ruangan - Sarpras IBI</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: { colors: { "primary": "#ff7300", "primary-dark": "#e66800", "primary-light": "#fff1e5", "background-light": "#f8f7f5" }, fontFamily: { "display": ["Manrope", "sans-serif"] } },
            },
        }
    </script>
</head>

<body class="bg-background-light font-display text-[#181410] overflow-hidden h-screen flex">
    <?php include __DIR__ . '/../../src/views/layouts/modern_admin_sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <h2 class="text-xl font-bold text-[#181410]">Manajemen Lokasi & Departemen</h2>

            <?php if ($activeTab === 'locations'): ?>
                <button onclick="document.getElementById('modalLocation').classList.remove('hidden')"
                    class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg flex items-center gap-2">
                    <span class="material-symbols-outlined">add_location</span> Tambah Lokasi
                </button>
            <?php else: ?>
                <button onclick="document.getElementById('modalDept').classList.remove('hidden')"
                    class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg flex items-center gap-2">
                    <span class="material-symbols-outlined">domain_add</span> Tambah Departemen
                </button>
            <?php endif; ?>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-6xl mx-auto">

                <!-- TABS -->
                <div class="flex space-x-1 bg-gray-200 p-1 rounded-xl mb-6 w-fit">
                    <a href="?tab=locations"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all <?php echo $activeTab === 'locations' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        Lokasi / Ruangan
                    </a>
                    <a href="?tab=departments"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all <?php echo $activeTab === 'departments' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        Departemen / Jurusan
                    </a>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 text-green-800 p-4 rounded-lg mb-4">
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <!-- LOCATIONS TAB -->
                <?php if ($activeTab === 'locations'): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($locations as $loc): ?>
                            <div
                                class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="font-bold text-lg text-gray-900">
                                        <?php echo htmlspecialchars($loc['name']); ?>
                                    </h3>
                                    <span class="bg-gray-100 text-gray-600 text-xs font-mono px-2 py-1 rounded">
                                        <?php echo $loc['code']; ?>
                                    </span>
                                </div>
                                <div class="text-xs text-primary font-bold mb-2">
                                    <span class="material-symbols-outlined text-[14px] align-middle">person</span>
                                    PJ: <?php echo htmlspecialchars($loc['manager_name'] ?? 'Belum ada'); ?>
                                </div>
                                <p class="text-sm text-gray-500 mb-4">
                                    <?php echo htmlspecialchars($loc['description'] ?? 'Tidak ada deskripsi'); ?>
                                </p>

                                <div class="flex items-center gap-2 text-xs text-gray-500 mb-4">
                                    <span class="material-symbols-outlined text-[16px]">schedule</span>
                                    <?php echo substr($loc['operating_hours_start'], 0, 5) . ' - ' . substr($loc['operating_hours_end'], 0, 5); ?>
                                </div>

                                <form method="POST" class="mt-auto pt-4 border-t border-gray-100 flex justify-end">
                                    <input type="hidden" name="action" value="delete_location">
                                    <input type="hidden" name="id" value="<?php echo $loc['id']; ?>">
                                    <button type="submit" onclick="return confirm('Hapus lokasi ini?')"
                                        class="text-red-500 text-xs font-bold hover:text-red-700">Hapus</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- DEPARTMENTS TAB -->
                <?php if ($activeTab === 'departments'): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase font-bold text-xs">
                                <tr>
                                    <th class="px-6 py-4">Nama Departemen</th>
                                    <th class="px-6 py-4">Kepala Dept.</th>
                                    <th class="px-6 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($departments as $dept): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 font-bold text-gray-900">
                                            <?php echo htmlspecialchars($dept['name']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            <?php echo htmlspecialchars($dept['head_name'] ?? '-'); ?>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="delete_dept">
                                                <input type="hidden" name="id" value="<?php echo $dept['id']; ?>">
                                                <button type="submit" onclick="return confirm('Hapus departemen?')"
                                                    class="text-red-500 hover:text-red-700 font-bold text-xs">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <!-- Modal Location -->
    <div id="modalLocation" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-lg font-bold mb-4">Tambah Lokasi Baru</h3>
            <form method="POST">
                <input type="hidden" name="action" value="create_location">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold mb-1">Nama Lokasi</label>
                        <input type="text" name="name" required class="w-full rounded-lg border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-1">Kode (Unik)</label>
                        <input type="text" name="code" required class="w-full rounded-lg border-gray-300 uppercase"
                            placeholder="LAB-01">
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-1">Deskripsi</label>
                        <textarea name="description" class="w-full rounded-lg border-gray-300"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-1">Penanggung Jawab (PJ)</label>
                        <select name="manager_id" class="w-full rounded-lg border-gray-300">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo $t['id']; ?>">
                                    <?php echo $t['full_name']; ?> (<?php echo ucfirst($t['role']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold mb-1">Jam Buka</label>
                            <input type="time" name="start" value="07:00" class="w-full rounded-lg border-gray-300">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-1">Jam Tutup</label>
                            <input type="time" name="end" value="16:00" class="w-full rounded-lg border-gray-300">
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modalLocation').classList.add('hidden')"
                        class="px-4 py-2 text-gray-600 font-bold">Batal</button>
                    <button type="submit" class="bg-primary text-white px-4 py-2 rounded-lg font-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Dept -->
    <div id="modalDept" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl max-w-md w-full p-6">
            <h3 class="text-lg font-bold mb-4">Tambah Departemen</h3>
            <form method="POST">
                <input type="hidden" name="action" value="create_dept">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold mb-1">Nama Departemen</label>
                        <input type="text" name="name" required class="w-full rounded-lg border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-1">Kepala Dept. (Opsional)</label>
                        <select name="head_id" class="w-full rounded-lg border-gray-300">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo $t['id']; ?>">
                                    <?php echo $t['full_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modalDept').classList.add('hidden')"
                        class="px-4 py-2 text-gray-600 font-bold">Batal</button>
                    <button type="submit" class="bg-primary text-white px-4 py-2 rounded-lg font-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>

</body>

</html>