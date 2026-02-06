<?php
require_once __DIR__ . '/../../src/models/Room.php';

requireAdmin();
$pageTitle = 'Manajemen Ruangan';
$roomModel = new Room();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $data = [
            'name' => sanitize($_POST['name']),
            'location' => sanitize($_POST['location']),
            'pic' => sanitize($_POST['pic']),
            'description' => sanitize($_POST['description'])
        ];

        $result = $roomModel->create($data);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'update') {
        $data = [
            'name' => sanitize($_POST['name']),
            'location' => sanitize($_POST['location']),
            'pic' => sanitize($_POST['pic']),
            'description' => sanitize($_POST['description'])
        ];

        $result = $roomModel->update($_POST['id'], $data);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'delete') {
        $result = $roomModel->delete($_POST['id']);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

$rooms = $roomModel->getWithEquipmentCount();
$editRoom = null;
if (isset($_GET['edit'])) {
    $editRoom = $roomModel->findById($_GET['edit']);
}
?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>
        <?php echo $pageTitle; ?> - Sarpras IBI
    </title>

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
                <h2 class="text-xl font-bold text-[#181410]">Manajemen Ruangan</h2>
            </div>
            <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg shadow-sm flex items-center gap-2 transition-all">
                <span class="material-symbols-outlined text-[20px]">add</span>
                <span class="hidden sm:inline">Tambah Ruangan</span>
            </button>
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

                <!-- Rooms Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($rooms as $room): ?>
                        <div
                            class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow relative group">
                            <div class="flex justify-between items-start mb-4">
                                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center">
                                    <span class="material-symbols-outlined text-2xl">meeting_room</span>
                                </div>
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity flex gap-2">
                                    <a href="?edit=<?php echo $room['id']; ?>" class="text-blue-500 hover:text-blue-700">
                                        <span class="material-symbols-outlined">edit</span>
                                    </a>
                                    <form method="POST" onsubmit="return confirm('Yakin hapus ruangan ini?')"
                                        class="inline">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $room['id']; ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-700">
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <h3 class="font-bold text-lg text-gray-900 mb-1">
                                <?php echo htmlspecialchars($room['name']); ?>
                            </h3>
                            <p class="text-sm text-gray-500 mb-4 line-clamp-2 min-h-[40px]">
                                <?php echo htmlspecialchars($room['location'] ?: '-'); ?>
                                <br>
                                <span class="text-xs text-gray-400">PIC:
                                    <?php echo htmlspecialchars($room['pic'] ?: 'Belum ada'); ?>
                                </span>
                            </p>

                            <div class="flex items-center justify-between pt-4 border-t border-gray-50">
                                <span class="text-xs font-semibold text-gray-500">Total Aset</span>
                                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2 py-1 rounded">
                                    <?php echo $room['equipment_count']; ?> Item
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Add/Edit Modal -->
                <div id="addModal"
                    class="<?php echo $editRoom ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                    <div class="bg-white rounded-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-xl font-bold">
                                <?php echo $editRoom ? 'Edit Ruangan' : 'Tambah Ruangan Baru'; ?>
                            </h3>
                            <button onclick="window.location.href='rooms.php'"
                                class="text-gray-400 hover:text-gray-600">
                                <span class="material-symbols-outlined">close</span>
                            </button>
                        </div>
                        <form method="POST" class="p-6 space-y-4">
                            <input type="hidden" name="action" value="<?php echo $editRoom ? 'update' : 'create'; ?>">
                            <?php if ($editRoom): ?>
                                <input type="hidden" name="id" value="<?php echo $editRoom['id']; ?>">
                            <?php endif; ?>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Nama Ruangan *</label>
                                <input type="text" name="name"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    placeholder="Contoh: Lab Komputer 1" required
                                    value="<?php echo $editRoom['name'] ?? ''; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Lokasi Detail *</label>
                                <input type="text" name="location"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    placeholder="Contoh: Gedung A Lantai 2" required
                                    value="<?php echo $editRoom['location'] ?? ''; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Penanggung Jawab (PIC)</label>
                                <input type="text" name="pic"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    placeholder="Nama Guru / Staff" value="<?php echo $editRoom['pic'] ?? ''; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Deskripsi</label>
                                <textarea name="description" rows="3"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"><?php echo $editRoom['description'] ?? ''; ?></textarea>
                            </div>

                            <div class="flex gap-3 pt-4">
                                <button type="submit"
                                    class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors">
                                    <?php echo $editRoom ? 'Update' : 'Simpan'; ?>
                                </button>
                                <a href="rooms.php"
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