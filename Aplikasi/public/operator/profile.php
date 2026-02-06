<?php
/**
 * Operator Profile & Password
 * SarprasONE - Modern Design
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/User.php';

requireOperator();
$pageTitle = 'Profil & Password';
$userModel = new User();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'update_profile':
            $result = $userModel->updateProfile(getCurrentUserId(), [
                'full_name' => $_POST['full_name'],
                'email' => $_POST['email']
            ]);
            $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;

        case 'upload_photo':
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $result = $userModel->uploadProfilePhoto(getCurrentUserId(), $_FILES['profile_photo']);
                $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
            }
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;

        case 'delete_photo':
            $result = $userModel->deleteProfilePhoto(getCurrentUserId());
            $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;

        case 'change_password':
            $result = $userModel->changePassword(
                getCurrentUserId(),
                $_POST['old_password'],
                $_POST['new_password']
            );
            $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
    }
}

$currentUser = getCurrentUser();
$photoUrl = !empty($currentUser['profile_photo'])
    ? '/SarprasONE/Aplikasi/public/uploads/profiles/' . $currentUser['profile_photo']
    : null;
?>
<!DOCTYPE html>
<html lang="id" class="light">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - SarprasONE</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#f97316",
                        "background-light": "#f8fafc",
                        "background-dark": "#0f172a",
                        "card-light": "#ffffff",
                        "card-dark": "#1e293b",
                    },
                    fontFamily: {
                        display: ["Plus Jakarta Sans", "sans-serif"],
                        sans: ["Plus Jakarta Sans", "sans-serif"],
                    },
                },
            },
        };
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }

        .dark .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #334155;
        }
    </style>
</head>

<body
    class="bg-background-light dark:bg-background-dark text-slate-900 dark:text-slate-100 min-h-screen transition-colors duration-200">

    <!-- Sidebar -->
    <?php include __DIR__ . '/../../src/views/layouts/operator_sidebar_modern.php'; ?>

    <!-- Main Content -->
    <main class="lg:ml-64 p-4 lg:p-8">
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-bold">👤 Profil & Pengaturan</h2>
                <p class="text-slate-500 dark:text-slate-400">Kelola informasi profil dan keamanan akun Anda</p>
            </div>
            <div class="flex items-center gap-3">
                <button
                    class="p-2.5 rounded-xl bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all"
                    onclick="document.documentElement.classList.toggle('dark')">
                    <span class="material-icons-round text-xl">dark_mode</span>
                </button>
            </div>
        </header>

        <?php if (isset($_SESSION['success'])): ?>
            <div
                class="mb-6 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-6 py-4 rounded-2xl">
                <?php echo $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div
                class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-6 py-4 rounded-2xl">
                <?php echo $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Profile Photo -->
            <div class="lg:col-span-1">
                <div
                    class="bg-card-light dark:bg-card-dark rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm p-6">
                    <div class="text-center">
                        <div class="relative inline-block mb-6">
                            <?php if ($photoUrl): ?>
                                <img src="<?php echo $photoUrl; ?>" alt="Profile"
                                    class="w-40 h-40 rounded-full object-cover border-4 border-primary/20">
                            <?php else: ?>
                                <div
                                    class="w-40 h-40 rounded-full bg-gradient-to-br from-primary to-orange-600 flex items-center justify-center text-white text-5xl font-bold border-4 border-primary/20">
                                    <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <h3 class="text-xl font-bold mb-2"><?php echo htmlspecialchars($currentUser['full_name']); ?>
                        </h3>
                        <span
                            class="inline-block px-4 py-1.5 bg-primary/10 text-primary rounded-full text-sm font-semibold uppercase tracking-wider">
                            <?php echo $currentUser['role'] === 'operator' ? 'OPERATOR/PETUGAS' : strtoupper($currentUser['role']); ?>
                        </span>

                        <form method="POST" enctype="multipart/form-data" class="mt-6">
                            <input type="hidden" name="action" value="upload_photo">
                            <label class="block cursor-pointer">
                                <div
                                    class="bg-primary hover:bg-orange-600 text-white px-6 py-3 rounded-xl font-semibold transition-all inline-flex items-center gap-2">
                                    <span class="material-icons-round">photo_camera</span>
                                    <span>Pilih Foto</span>
                                </div>
                                <input type="file" name="profile_photo" accept="image/*" class="hidden"
                                    onchange="this.form.submit()">
                            </label>
                        </form>

                        <?php if ($photoUrl): ?>
                            <form method="POST" class="mt-3">
                                <input type="hidden" name="action" value="delete_photo">
                                <button type="submit" class="text-red-600 hover:text-red-700 text-sm font-semibold"
                                    onclick="return confirm('Hapus foto profil?')">
                                    <span class="material-icons-round text-sm">delete</span> Hapus Foto
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Forms -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Profile Information -->
                <div
                    class="bg-card-light dark:bg-card-dark rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 dark:border-slate-800">
                        <h3 class="text-lg font-bold flex items-center gap-2">
                            <span class="material-icons-round text-primary">person</span>
                            Informasi Profil
                        </h3>
                    </div>
                    <div class="p-6">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="update_profile">

                            <div>
                                <label class="block text-sm font-semibold mb-2">Username</label>
                                <input type="text"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl"
                                    value="<?php echo htmlspecialchars($currentUser['username']); ?>" disabled>
                                <small class="text-slate-500 text-xs mt-1 block">Username tidak dapat diubah</small>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Nama Lengkap *</label>
                                <input type="text" name="full_name"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-primary focus:border-primary"
                                    value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Email</label>
                                <input type="email" name="email"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-primary focus:border-primary"
                                    value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>">
                            </div>

                            <button type="submit"
                                class="bg-primary hover:bg-orange-600 text-white px-6 py-3 rounded-xl font-semibold transition-all inline-flex items-center gap-2">
                                <span class="material-icons-round">save</span>
                                Simpan Perubahan
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div
                    class="bg-card-light dark:bg-card-dark rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 dark:border-slate-800">
                        <h3 class="text-lg font-bold flex items-center gap-2">
                            <span class="material-icons-round text-primary">lock</span>
                            Ubah Password
                        </h3>
                    </div>
                    <div class="p-6">
                        <form method="POST" id="passwordForm" class="space-y-4">
                            <input type="hidden" name="action" value="change_password">

                            <div>
                                <label class="block text-sm font-semibold mb-2">Password Lama *</label>
                                <input type="password" name="old_password"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-primary focus:border-primary"
                                    required>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Password Baru *</label>
                                <input type="password" name="new_password" id="newPassword"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-primary focus:border-primary"
                                    required minlength="6">
                                <small class="text-slate-500 text-xs mt-1 block">Minimal 6 karakter</small>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Konfirmasi Password Baru *</label>
                                <input type="password" name="confirm_password" id="confirmPassword"
                                    class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl focus:ring-primary focus:border-primary"
                                    required minlength="6">
                            </div>

                            <button type="submit"
                                class="bg-primary hover:bg-orange-600 text-white px-6 py-3 rounded-xl font-semibold transition-all inline-flex items-center gap-2">
                                <span class="material-icons-round">vpn_key</span>
                                Ubah Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Password validation
        document.getElementById('passwordForm').addEventListener('submit', function (e) {
            const newPass = document.getElementById('newPassword').value;
            const confirmPass = document.getElementById('confirmPassword').value;

            if (newPass !== confirmPass) {
                e.preventDefault();
                alert('Password baru dan konfirmasi password tidak sama!');
            }
        });
    </script>

</body>

</html>