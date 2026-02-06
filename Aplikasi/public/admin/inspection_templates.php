<?php
/**
 * Admin - Inspection Templates Management
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';

requireAdmin();
$pageTitle = 'Template Inspeksi';
$db = getDB();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $name = sanitize($_POST['name']);
        $categoryId = !empty($_POST['category_id']) ? $_POST['category_id'] : null;

        // Convert comma separated string to JSON array
        $items = array_map('trim', explode(',', $_POST['items_str']));
        $jsonItems = json_encode($items);

        if ($action === 'create') {
            $stmt = $db->prepare("INSERT INTO inspection_templates (name, category_id, checklist_items) VALUES (?, ?, ?)");
            if ($stmt->execute([$name, $categoryId, $jsonItems])) {
                $_SESSION['success'] = 'Template berhasil dibuat';
            } else {
                $_SESSION['error'] = 'Gagal membuat template';
            }
        } elseif ($action === 'update') {
            $id = $_POST['id'];
            $stmt = $db->prepare("UPDATE inspection_templates SET name = ?, category_id = ?, checklist_items = ? WHERE id = ?");
            if ($stmt->execute([$name, $categoryId, $jsonItems, $id])) {
                $_SESSION['success'] = 'Template berhasil diperbarui';
            } else {
                $_SESSION['error'] = 'Gagal memperbarui template';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $db->prepare("DELETE FROM inspection_templates WHERE id = ?");
        if ($stmt->execute([$id])) {
            $_SESSION['success'] = 'Template berhasil dihapus';
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch Templates
$stmt = $db->query("SELECT t.*, c.name as category_name 
                    FROM inspection_templates t 
                    LEFT JOIN categories c ON t.category_id = c.id 
                    ORDER BY t.created_at DESC");
$templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Categories for Dropdown
$stmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                <h2 class="text-xl font-bold text-[#181410]">Template Inspeksi</h2>
            </div>
            <button onclick="openModal()"
                class="bg-primary hover:bg-primary-dark text-white font-bold py-2 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <span class="material-symbols-outlined">add</span>
                Buat Template
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-5xl mx-auto space-y-6">

                <?php if (isset($_SESSION['success'])): ?>
                    <div
                        class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center gap-2">
                        <span class="material-symbols-outlined">check_circle</span>
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($templates as $t):
                        $items = json_decode($t['checklist_items'], true);
                        if (!is_array($items))
                            $items = [];
                        ?>
                        <div
                            class="bg-white rounded-xl shadow-sm hover:shadow-md transition-shadow border border-gray-100 p-5 flex flex-col h-full">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="font-bold text-lg text-gray-900 line-clamp-1">
                                        <?php echo htmlspecialchars($t['name']); ?>
                                    </h3>
                                    <?php if ($t['category_name']): ?>
                                        <span
                                            class="inline-block bg-blue-50 text-blue-700 text-xs px-2 py-0.5 rounded font-medium mt-1">
                                            <?php echo htmlspecialchars($t['category_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span
                                            class="inline-block bg-gray-100 text-gray-500 text-xs px-2 py-0.5 rounded font-medium mt-1">
                                            General / Default
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="relative group">
                                    <button class="text-gray-400 hover:text-gray-600">
                                        <span class="material-symbols-outlined">more_vert</span>
                                    </button>
                                    <div
                                        class="hidden group-hover:block absolute right-0 top-6 w-32 bg-white shadow-lg rounded-lg border border-gray-100 z-10">
                                        <button onclick="editTemplate(<?php echo htmlspecialchars(json_encode($t)); ?>)"
                                            class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Edit</button>
                                        <form method="POST" onsubmit="return confirm('Hapus template ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                            <button type="submit"
                                                class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-50">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="flex-1">
                                <p class="text-xs font-bold text-gray-500 uppercase mb-2">Checklist Items:</p>
                                <ul class="space-y-1">
                                    <?php foreach (array_slice($items, 0, 5) as $item): ?>
                                        <li class="text-sm text-gray-600 flex items-center gap-2">
                                            <span
                                                class="material-symbols-outlined text-[16px] text-green-500">check_small</span>
                                            <?php echo htmlspecialchars($item); ?>
                                        </li>
                                    <?php endforeach; ?>
                                    <?php if (count($items) > 5): ?>
                                        <li class="text-xs text-gray-400 italic pl-6">+
                                            <?php echo count($items) - 5; ?> more items...
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>
        </div>
    </main>

    <!-- FORM MODAL -->
    <div id="templateModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl w-full max-w-lg shadow-2xl">
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="id" id="formId">

                <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50 rounded-t-xl">
                    <h3 class="text-lg font-bold text-gray-900" id="modalTitle">Buat Template Baru</h3>
                    <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Nama Template</label>
                        <input type="text" name="name" id="name" required
                            class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Kategori (Opsional)</label>
                        <select name="category_id" id="category_id"
                            class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary">
                            <option value="">-- Gunakan untuk Semua / Default --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?php echo $c['id']; ?>">
                                    <?php echo htmlspecialchars($c['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Jika dipilih, template ini akan otomatis muncul saat
                            inspeksi barang kategori ini.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Item Checklist (Pisahkan dengan
                            koma)</label>
                        <textarea name="items_str" id="items_str" rows="4" required
                            class="w-full rounded-lg border-gray-300 focus:ring-primary focus:border-primary"
                            placeholder="Contoh: Layar, Keyboard, Baterai, Charger"></textarea>
                        <p class="text-xs text-gray-500 mt-1">Item-item yang harus diperiksa kondisinya.</p>
                    </div>
                </div>

                <div class="p-4 border-t border-gray-100 bg-gray-50 rounded-b-xl flex justify-end gap-2">
                    <button type="button" onclick="closeModal()"
                        class="px-4 py-2 text-gray-600 font-bold hover:bg-gray-100 rounded-lg">Batal</button>
                    <button type="submit"
                        class="px-4 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary-dark">Simpan
                        Template</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('templateModal');
        const title = document.getElementById('modalTitle');
        const action = document.getElementById('formAction');
        const idInput = document.getElementById('formId');
        const nameInput = document.getElementById('name');
        const catInput = document.getElementById('category_id');
        const itemsInput = document.getElementById('items_str');

        function openModal() {
            modal.classList.remove('hidden');
            title.textContent = 'Buat Template Baru';
            action.value = 'create';
            idInput.value = '';
            nameInput.value = '';
            catInput.value = '';
            itemsInput.value = '';
        }

        function editTemplate(data) {
            modal.classList.remove('hidden');
            title.textContent = 'Edit Template';
            action.value = 'update';
            idInput.value = data.id;
            nameInput.value = data.name;
            catInput.value = data.category_id || '';

            // Convert JSON array back to comma string
            try {
                const items = JSON.parse(data.checklist_items);
                itemsInput.value = items.join(', ');
            } catch (e) {
                itemsInput.value = '';
            }
        }

        function closeModal() {
            modal.classList.add('hidden');
        }

        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }
    </script>
</body>

</html>