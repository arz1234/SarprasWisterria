<?php
/**
 * Admin - Profile & Password (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/User.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireLogin();
$pageTitle = 'Profil & Password';
$userModel = new User();
$reportModel = new Report();
$currentUser = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $result = $userModel->update($currentUser['id'], [
            'username' => $currentUser['username'],
            'full_name' => sanitize($_POST['full_name']),
            'email' => sanitize($_POST['email']),
            'role' => $currentUser['role'],
            'is_active' => $currentUser['is_active'],
            'nip' => $currentUser['nip'],
            'nis' => $currentUser['nis']
        ]);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'change_password') {
        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            $_SESSION['error'] = 'Password baru dan konfirmasi tidak cocok';
        } else {
            $result = $userModel->changePassword($currentUser['id'], $_POST['current_password'], $_POST['new_password']);
            $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'upload_photo') {
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $result = $userModel->uploadProfilePhoto($currentUser['id'], $_FILES['profile_photo']);
            $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        } else {
            $_SESSION['error'] = 'Tidak ada file yang diupload';
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'delete_photo') {
        $result = $userModel->deleteProfilePhoto($currentUser['id']);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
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
                <h2 class="text-xl font-bold text-[#181410]">Profil & Password</h2>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-4xl mx-auto space-y-6">

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Info -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center gap-6 mb-6">
                        <?php if (!empty($currentUser['profile_photo'])): ?>
                            <img src="<?php echo getProfilePhotoUrl($currentUser['profile_photo']); ?>" alt="Profile Photo"
                                class="size-24 rounded-full object-cover border-4 border-primary/20 shrink-0">
                        <?php else: ?>
                            <div
                                class="bg-gradient-to-br from-primary to-orange-600 rounded-full size-24 shrink-0 flex items-center justify-center text-white font-bold text-4xl">
                                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3 class="text-2xl font-bold text-gray-900">
                                <?php echo htmlspecialchars($currentUser['full_name']); ?>
                            </h3>
                            <p class="text-gray-600">@<?php echo htmlspecialchars($currentUser['username']); ?></p>
                            <span
                                class="inline-block mt-2 bg-purple-100 text-purple-700 text-xs font-bold px-3 py-1 rounded-full uppercase">
                                <?php echo getRoleLabel($currentUser['role']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Upload Foto Profil -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Upload Foto Profil</h3>
                        <p class="text-sm text-gray-500 mt-1">Foto profil akan ditampilkan di seluruh sistem</p>
                    </div>
                    <div class="p-6">
                        <form method="POST" enctype="multipart/form-data" id="photoUploadForm">
                            <input type="hidden" name="action" value="upload_photo">

                            <!-- Current Photo Preview -->
                            <div class="mb-6">
                                <label class="block text-sm font-bold text-gray-700 mb-3">Foto Saat Ini</label>
                                <div class="flex items-center gap-4">
                                    <?php if (!empty($currentUser['profile_photo'])): ?>
                                        <img src="<?php echo getProfilePhotoUrl($currentUser['profile_photo']); ?>"
                                            alt="Current Photo"
                                            class="size-32 rounded-lg object-cover border-2 border-gray-200"
                                            id="currentPhotoPreview">
                                        <div>
                                            <p class="text-sm text-gray-600 mb-2">Foto profil aktif</p>
                                            <form method="POST" class="inline"
                                                onsubmit="return confirm('Yakin ingin menghapus foto profil?')">
                                                <input type="hidden" name="action" value="delete_photo">
                                                <button type="submit"
                                                    class="text-red-600 hover:text-red-700 text-sm font-semibold flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-base">delete</span>
                                                    Hapus Foto
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div
                                            class="size-32 rounded-lg bg-gray-100 flex items-center justify-center border-2 border-dashed border-gray-300">
                                            <span
                                                class="material-symbols-outlined text-gray-400 text-5xl">account_circle</span>
                                        </div>
                                        <p class="text-sm text-gray-500">Belum ada foto profil</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Upload New Photo -->
                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-3">Upload Foto Baru</label>
                                <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-primary transition-colors cursor-pointer"
                                    id="dropZone">
                                    <input type="file" name="profile_photo" id="profilePhotoInput"
                                        accept="image/jpeg,image/jpg,image/png,image/gif" class="hidden">
                                    <div id="uploadPrompt">
                                        <span
                                            class="material-symbols-outlined text-primary text-5xl mb-3 block">cloud_upload</span>
                                        <p class="text-gray-700 font-semibold mb-1">Klik atau drag & drop foto di sini
                                        </p>
                                        <p class="text-sm text-gray-500">JPG, PNG, atau GIF (Maks. 2MB)</p>
                                    </div>
                                    <div id="fileInfo" class="hidden">
                                        <img id="previewImage" class="mx-auto mb-3 max-h-32 rounded-lg">
                                        <p id="fileName" class="text-sm font-semibold text-gray-700"></p>
                                        <p id="fileSize" class="text-xs text-gray-500"></p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex gap-3">
                                <button type="submit"
                                    class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors flex items-center gap-2"
                                    id="uploadBtn" disabled>
                                    <span class="material-symbols-outlined text-sm">upload</span>
                                    Upload Foto
                                </button>
                                <button type="button"
                                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-3 px-6 rounded-lg transition-colors"
                                    id="cancelBtn" style="display: none;">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Update Profile Form -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Update Profil</h3>
                    </div>
                    <form method="POST" class="p-6 space-y-4">
                        <input type="hidden" name="action" value="update_profile">

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Username</label>
                            <input type="text" value="<?php echo htmlspecialchars($currentUser['username']); ?>"
                                class="w-full rounded-lg border-gray-300 bg-gray-50" disabled>
                            <p class="text-xs text-gray-500 mt-1">Username tidak dapat diubah</p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Nama Lengkap *</label>
                            <input type="text" name="full_name"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                required value="<?php echo htmlspecialchars($currentUser['full_name']); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Email</label>
                            <input type="email" name="email"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>">
                        </div>

                        <button type="submit"
                            class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors">
                            Update Profil
                        </button>
                    </form>
                </div>

                <!-- Change Password Form -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Ubah Password</h3>
                    </div>
                    <form method="POST" class="p-6 space-y-4">
                        <input type="hidden" name="action" value="change_password">

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Password Saat Ini *</label>
                            <input type="password" name="current_password"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                required>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Password Baru *</label>
                            <input type="password" name="new_password"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                required minlength="6">
                            <p class="text-xs text-gray-500 mt-1">Minimal 6 karakter</p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Konfirmasi Password Baru *</label>
                            <input type="password" name="confirm_password"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                required minlength="6">
                        </div>

                        <button type="submit"
                            class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-lg transition-colors">
                            Ubah Password
                        </button>
                    </form>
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

        // Profile Photo Upload
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('profilePhotoInput');
        const uploadPrompt = document.getElementById('uploadPrompt');
        const fileInfo = document.getElementById('fileInfo');
        const previewImage = document.getElementById('previewImage');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const uploadBtn = document.getElementById('uploadBtn');
        const cancelBtn = document.getElementById('cancelBtn');

        // Click to upload
        dropZone.addEventListener('click', () => {
            fileInput.click();
        });

        // File input change
        fileInput.addEventListener('change', (e) => {
            handleFile(e.target.files[0]);
        });

        // Drag and drop
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-primary', 'bg-primary-light');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-primary', 'bg-primary-light');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-primary', 'bg-primary-light');
            handleFile(e.dataTransfer.files[0]);
        });

        // Cancel button
        cancelBtn.addEventListener('click', () => {
            fileInput.value = '';
            uploadPrompt.classList.remove('hidden');
            fileInfo.classList.add('hidden');
            uploadBtn.disabled = true;
            cancelBtn.style.display = 'none';
        });

        function handleFile(file) {
            if (!file) return;

            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('Format file tidak didukung. Gunakan JPG, PNG, atau GIF');
                return;
            }

            // Validate file size (2MB)
            const maxSize = 2 * 1024 * 1024;
            if (file.size > maxSize) {
                alert('Ukuran file terlalu besar. Maksimal 2MB');
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImage.src = e.target.result;
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);

                uploadPrompt.classList.add('hidden');
                fileInfo.classList.remove('hidden');
                uploadBtn.disabled = false;
                cancelBtn.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
    </script>
</body>

</html>