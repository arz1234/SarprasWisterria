<?php
/**
 * Admin - Category Management (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Category.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireAdmin();
$pageTitle = 'Manajemen Kategori';
$categoryModel = new Category();
$reportModel = new Report();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $data = [
            'name' => sanitize($_POST['name']),
            'description' => sanitize($_POST['description']),
            'prefix' => sanitize($_POST['code_prefix'])
        ];

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], 'categories');
            if ($upload['success']) {
                $data['image'] = $upload['path'];
            }
        }

        $result = $categoryModel->create($data);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'update') {
        $data = [
            'name' => sanitize($_POST['name']),
            'description' => sanitize($_POST['description']),
            'prefix' => sanitize($_POST['code_prefix'])
        ];

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['image'], 'categories');
            if ($upload['success']) {
                $data['image'] = $upload['path'];
            }
        }

        $result = $categoryModel->update($_POST['id'], $data);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'delete') {
        $result = $categoryModel->delete($_POST['id']);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

$categories = $categoryModel->getWithEquipmentCount();
$editCategory = null;
if (isset($_GET['edit'])) {
    $editCategory = $categoryModel->findById($_GET['edit']);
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
                <h2 class="text-xl font-bold text-[#181410]">Manajemen Kategori</h2>
            </div>
            <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg shadow-sm items-center gap-2 transition-all hidden sm:flex">
                <span class="material-symbols-outlined text-[20px]">add</span>
                Tambah Kategori
            </button>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-5xl mx-auto">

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

                <!-- Categories Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($categories as $cat): ?>
                        <div
                            class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                            <!-- Category Image -->
                            <div class="aspect-video bg-gray-100 relative">
                                <?php if (!empty($cat['image'])): ?>
                                    <img src="<?php echo getFileUrl($cat['image']); ?>"
                                        alt="<?php echo htmlspecialchars($cat['name']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-gray-400">
                                        <span class="material-symbols-outlined text-6xl">folder</span>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute top-2 right-2">
                                    <span class="bg-blue-100 text-blue-700 text-xs font-bold px-3 py-1 rounded-full">
                                        <?php echo $cat['equipment_count']; ?> alat
                                    </span>
                                </div>
                            </div>
                            <div class="p-4">
                                <h3 class="font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($cat['name']); ?></h3>
                                <div class="mb-2">
                                    <span
                                        class="bg-purple-100 text-purple-700 text-xs font-bold px-2 py-0.5 rounded border border-purple-200"
                                        title="Prefix Kode Alat">
                                        <?php echo htmlspecialchars($cat['prefix'] ?? '???'); ?>
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 mb-4 line-clamp-2">
                                    <?php echo htmlspecialchars($cat['description'] ?? 'Tidak ada deskripsi'); ?>
                                </p>
                                <div class="flex gap-2 relative z-10">
                                    <a href="?edit=<?php echo $cat['id']; ?>"
                                        class="flex-1 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-bold py-2 px-3 rounded-lg text-center transition-colors cursor-pointer">
                                        Edit
                                    </a>
                                    <form method="POST" class="flex-1">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                        <button type="submit"
                                            onclick="return confirm('Yakin ingin menghapus kategori <?php echo htmlspecialchars($cat['name']); ?>?')"
                                            class="w-full bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold py-2 px-3 rounded-lg transition-colors cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Add/Edit Modal -->
                    <div id="addModal"
                        class="<?php echo $editCategory ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                        <div class="bg-white rounded-xl max-w-lg w-full">
                            <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                                <h3 class="text-xl font-bold">
                                    <?php echo $editCategory ? 'Edit Kategori' : 'Tambah Kategori Baru'; ?>
                                </h3>
                                <button onclick="window.location.href='categories.php'"
                                    class="text-gray-400 hover:text-gray-600">
                                    <span class="material-symbols-outlined">close</span>
                                </button>
                            </div>
                            <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                                <input type="hidden" name="action"
                                    value="<?php echo $editCategory ? 'update' : 'create'; ?>">
                                <?php if ($editCategory): ?>
                                    <input type="hidden" name="id" value="<?php echo $editCategory['id']; ?>">
                                <?php endif; ?>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Nama Kategori *</label>
                                    <input type="text" name="name"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        required value="<?php echo $editCategory['name'] ?? ''; ?>">
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Prefix Kode (3 Huruf)
                                        *</label>
                                    <input type="text" name="code_prefix"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary uppercase"
                                        maxlength="3" placeholder="Contoh: TIK" required
                                        value="<?php echo $editCategory['prefix'] ?? ''; ?>">
                                    <p class="text-xs text-gray-500 mt-1">Digunakan untuk awal kode barang (misal:
                                        TIK-001)
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Foto Kategori</label>
                                    <input type="file" name="image"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                        accept="image/*">
                                    <?php if ($editCategory && !empty($editCategory['image'])): ?>
                                        <img src="<?php echo getFileUrl($editCategory['image']); ?>" alt="Current"
                                            class="mt-2 max-w-xs rounded-lg">
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Deskripsi</label>
                                    <textarea name="description" rows="3"
                                        class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"><?php echo $editCategory['description'] ?? ''; ?></textarea>
                                </div>

                                <div class="flex gap-3 pt-4">
                                    <button type="submit"
                                        class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors">
                                        <?php echo $editCategory ? 'Update Kategori' : 'Tambah Kategori'; ?>
                                    </button>
                                    <a href="categories.php"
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