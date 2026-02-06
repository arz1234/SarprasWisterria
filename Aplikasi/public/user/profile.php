<?php
/**
 * Profile & Change Password
 * SarprasONE - Haori Theme
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/User.php';

requireLogin();
$pageTitle = 'Profil';
$userModel = new User();
$currentUser = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'update_profile':
            // Handle disabled inputs (e.g. for students) which are not sent in POST
            $fullName = $_POST['full_name'] ?? $currentUser['full_name'];
            $email = $_POST['email'] ?? $currentUser['email'];

            $result = $userModel->updateProfile(getCurrentUserId(), [
                'full_name' => $fullName,
                'email' => $email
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

        case 'request_password_change':
            if ($currentUser['role'] !== 'siswa') {
                $_SESSION['error'] = 'Aksi tidak diizinkan.';
            } else {
                $db = getDB();
                $newPass = $_POST['new_password'];
                $hashed = password_hash($newPass, PASSWORD_DEFAULT);

                // Check pending first
                $check = $db->prepare("SELECT id FROM admin_requests WHERE user_id = ? AND status = 'pending' AND request_type = 'password_reset'");
                $check->execute([getCurrentUserId()]);

                if ($check->rowCount() > 0) {
                    $_SESSION['error'] = 'Anda masih memiliki permintaan perubahan password yang belum diproses.';
                } else {
                    $stmt = $db->prepare("INSERT INTO admin_requests (user_id, request_type, request_data, status) VALUES (?, 'password_reset', ?, 'pending')");
                    $payload = json_encode(['new_password_hash' => $hashed]);

                    if ($stmt->execute([getCurrentUserId(), $payload])) {
                        $_SESSION['success'] = 'Permintaan perubahan password berhasil dikirim ke Admin.';
                    } else {
                        $_SESSION['error'] = 'Gagal mengirim permintaan.';
                    }
                }
            }
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;

        case 'generate_telegram_code':
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET telegram_verification_code = 'GENERATE' WHERE id = ?");
            $stmt->execute([getCurrentUserId()]);
            $stmt = $db->prepare("SELECT telegram_verification_code FROM users WHERE id = ?");
            $stmt->execute([getCurrentUserId()]);
            $result = $stmt->fetch();
            $_SESSION['success'] = 'Kode verifikasi berhasil dibuat! Gunakan kode ini untuk menghubungkan akun Telegram Anda.';
            $_SESSION['telegram_code'] = $result['telegram_verification_code'];
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;

        case 'unlink_telegram':
            $db = getDB();
            $stmt = $db->prepare("UPDATE users SET telegram_chat_id = NULL, telegram_username = NULL, telegram_linked_at = NULL WHERE id = ?");
            $stmt->execute([getCurrentUserId()]);
            $_SESSION['success'] = 'Akun Telegram berhasil diputus!';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
    }
}

$currentUser = getCurrentUser();
$photoUrl = !empty($currentUser['profile_photo'])
    ? getProfilePhotoUrl($currentUser['profile_photo'])
    : null;

$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'user';
$role_display = $user_role === 'user' ? 'Pengguna' : ucfirst($user_role);
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras Corps</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#f20d0d",
                        "primary-dark": "#c00a0a",
                        "secondary": "#FFB100",
                        "background-dark": "#181111",
                        "surface-dark": "#2a1b1b",
                        "surface-darker": "#110808",
                    },
                    fontFamily: { "display": ["Spline Sans", "sans-serif"] },
                    backgroundImage: {
                        'seigaiha': "url(\"data:image/svg+xml,%3Csvg width='20' height='12' viewBox='0 0 20 12' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M9.8 12c0-5.52-4.48-10-10-10C-.2 2-.4 2-.6 2.02c.2-2.9 2.6-5.23 5.6-5.23 3.1 0 5.6 2.52 5.6 5.62 0 .76-.16 1.48-.44 2.14a5.57 5.57 0 0 1 4.84-2.14c3.1 0 5.6 2.52 5.6 5.62 0 1.25-.43 2.42-1.16 3.36a9.93 9.93 0 0 0-9.64.6zM9.8 2.2A4.77 4.77 0 0 0 .2 2C.2 4.63 2.34 6.78 5 6.78c2.65 0 4.8-2.14 4.8-4.78zm0 9.8c-2.43 0-4.63-.9-6.3-2.38-.4-.36-.78-.75-1.12-1.18.96 2.1 3.1 3.56 5.58 3.56h3.68zM20 12c0-4.68-3.14-8.63-7.43-9.65a4.77 4.77 0 0 0 4.23 2.85c2.65 0 4.8 2.15 4.8 4.8 0 .7-.16 1.37-.44 1.98zM.2 2c0 .1.02.2.02.3A9.9 9.9 0 0 0 9.8 12h.4a9.94 9.94 0 0 0 9.2-6.02A5.6 5.6 0 0 1 25 11.6c0 3.1-2.5 5.62-5.6 5.62a5.57 5.57 0 0 1-4.84-2.14 5.6 5.6 0 0 1-5.6-5.62c0-1.72.78-3.27 2-4.34A9.95 9.95 0 0 0 .2 2z' fill='%23392828' fill-opacity='0.2' fill-rule='evenodd'/%3E%3C/svg%3E\")",
                    },
                },
            },
        }
    </script>
</head>

<body class="font-display bg-background-dark text-white antialiased overflow-x-hidden">
    <div class="relative flex min-h-screen w-full flex-col">
        <div class="fixed inset-0 pointer-events-none z-0 bg-seigaiha opacity-100"></div>
        <div class="relative z-10 flex h-full flex-col">
            <?php include 'components/navbar.php'; ?>

            <main class="flex-1 flex justify-center py-6 px-4 md:px-8 lg:px-12">
                <div class="layout-content-container flex flex-col max-w-[1200px] flex-1 gap-8">
                    <!-- Page Header -->
                    <div class="flex flex-col gap-3">
                        <h1 class="text-white text-3xl md:text-4xl font-black leading-tight tracking-[-0.033em]">
                            Profil & <span
                                class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-orange-500">Pengaturan</span>
                        </h1>
                        <p class="text-gray-400 text-base">Kelola informasi profil dan keamanan akun Anda</p>
                    </div>

                    <!-- Alert Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div
                            class="p-4 bg-green-900/20 border border-green-900/50 rounded-lg text-green-400 text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?php echo htmlspecialchars($_SESSION['success']);
                            unset($_SESSION['success']); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div
                            class="p-4 bg-red-900/20 border border-red-900/50 rounded-lg text-red-400 text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">error</span>
                            <span><?php echo htmlspecialchars($_SESSION['error']);
                            unset($_SESSION['error']); ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Profile Content -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <!-- Left Column: Profile Photo -->
                        <div class="lg:col-span-1">
                            <div class="bg-surface-dark border border-[#392828] rounded-xl p-6 text-center">
                                <div class="mb-4">
                                    <?php if ($photoUrl): ?>
                                        <img src="<?php echo $photoUrl; ?>" alt="Profile Photo"
                                            class="w-32 h-32 rounded-full mx-auto object-cover border-4 border-[#392828]">
                                    <?php else: ?>
                                        <div
                                            class="w-32 h-32 rounded-full mx-auto bg-gradient-to-br from-primary to-orange-600 flex items-center justify-center text-white text-4xl font-bold border-4 border-[#392828]">
                                            <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <h3 class="text-xl font-bold text-white mb-1">
                                    <?php echo htmlspecialchars($currentUser['full_name']); ?>
                                </h3>
                                <span
                                    class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase bg-primary/20 text-primary border border-primary/30">
                                    <?php echo getRoleLabel($currentUser['role']); ?>
                                </span>

                                <form method="POST" enctype="multipart/form-data" id="photoForm" class="mt-6">
                                    <input type="hidden" name="action" value="upload_photo">
                                    <input type="file" id="profilePhotoInput" name="profile_photo" accept="image/*"
                                        class="hidden" onchange="previewPhoto(this)">
                                    <label for="profilePhotoInput"
                                        class="cursor-pointer inline-flex items-center gap-2 rounded-lg bg-surface-darker px-4 py-2 text-sm font-bold text-gray-300 hover:bg-[#392828] transition-colors border border-[#392828]">
                                        <span class="material-symbols-outlined text-[20px]">photo_camera</span>
                                        Pilih Foto
                                    </label>

                                    <div id="photoPreview" class="hidden mt-4">
                                        <img id="previewImage" src="" alt="Preview"
                                            class="w-32 h-32 rounded-lg mx-auto object-cover">
                                        <div class="flex gap-2 mt-3 justify-center">
                                            <button type="submit"
                                                class="rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:bg-primary-dark transition-colors">
                                                Upload
                                            </button>
                                            <button type="button" onclick="cancelPreview()"
                                                class="rounded-lg border-2 border-[#392828] px-4 py-2 text-sm font-bold text-gray-300 hover:bg-surface-darker transition-colors">
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <?php if ($photoUrl): ?>
                                    <form method="POST" class="mt-3">
                                        <input type="hidden" name="action" value="delete_photo">
                                        <button type="submit" onclick="return confirm('Hapus foto profil?')"
                                            class="text-sm text-red-400 hover:text-red-300 font-medium">
                                            Hapus Foto
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Right Column: Forms -->
                        <div class="lg:col-span-2 space-y-6">
                            <!-- Profile Information -->
                            <div class="bg-surface-dark border border-[#392828] rounded-xl p-6">
                                <h3 class="text-lg font-bold text-white mb-4">Informasi Profil</h3>
                                <form method="POST" class="space-y-4">
                                    <input type="hidden" name="action" value="update_profile">

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Username /
                                            NIS</label>
                                        <input type="text"
                                            value="<?php echo htmlspecialchars($currentUser['username']); ?>" disabled
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-gray-500">
                                        <small class="text-xs text-gray-500 mt-1 block">Username tidak dapat
                                            diubah</small>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Nama Lengkap
                                            *</label>
                                        <?php if ($currentUser['role'] === 'siswa'): ?>
                                            <input type="text" required
                                                value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" disabled
                                                class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-gray-500 cursor-not-allowed">
                                            <small class="text-xs text-yellow-500 mt-1 block">
                                                <span class="material-symbols-outlined text-[12px] align-middle">lock</span>
                                                Siswa tidak dapat mengubah nama secara langsung. Hubungi admin untuk
                                                perubahan.
                                            </small>
                                        <?php else: ?>
                                            <input type="text" name="full_name" required
                                                value="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                                                class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                        <?php endif; ?>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Email</label>
                                        <input type="email" name="email"
                                            value="<?php echo htmlspecialchars($currentUser['email'] ?? ''); ?>"
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                    </div>

                                    <button type="submit"
                                        class="rounded-lg bg-primary px-6 py-3 text-white text-sm font-bold hover:bg-primary-dark transition-colors">
                                        Simpan Perubahan
                                    </button>
                                </form>
                            </div>


                            <div class="bg-surface-dark border border-[#392828] rounded-xl p-6">
                                <h3 class="text-lg font-bold text-white mb-4">
                                    <?php echo $currentUser['role'] === 'siswa' ? 'Ajukan Perubahan Password' : 'Ubah Password'; ?>
                                </h3>

                                <form method="POST" id="passwordForm" class="space-y-4">
                                    <?php if ($currentUser['role'] === 'siswa'): ?>
                                        <input type="hidden" name="action" value="request_password_change">
                                        <div class="bg-yellow-900/20 border border-yellow-900/50 rounded-lg p-4 mb-4">
                                            <div class="flex items-start gap-2">
                                                <span class="material-symbols-outlined text-yellow-400 mt-0.5">info</span>
                                                <p class="text-sm text-yellow-300">
                                                    Sebagai siswa, Anda tidak dapat mengubah password secara langsung.
                                                    Silakan masukkan password baru yang diinginkan, dan admin akan meninjau
                                                    permintaan Anda.
                                                </p>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="change_password">
                                        <div>
                                            <label class="block text-sm font-semibold text-white mb-2">Password Lama
                                                *</label>
                                            <input type="password" name="old_password" required
                                                class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                        </div>
                                    <?php endif; ?>

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Password Baru
                                            *</label>
                                        <input type="password" name="new_password" required minlength="6"
                                            id="newPassword"
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                        <small class="text-xs text-gray-500 mt-1 block">Minimal 6 karakter</small>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Konfirmasi Password
                                            Baru *</label>
                                        <input type="password" name="confirm_password" required minlength="6"
                                            id="confirmPassword"
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                    </div>

                                    <button type="submit"
                                        class="rounded-lg bg-primary px-6 py-3 text-white text-sm font-bold hover:bg-primary-dark transition-colors">
                                        <?php echo $currentUser['role'] === 'siswa' ? 'Kirim Permintaan' : 'Ubah Password'; ?>
                                    </button>
                                </form>
                            </div>

                            <!-- Telegram Account Linking -->
                            <div class="bg-surface-dark border border-[#392828] rounded-xl p-6">
                                <div class="flex items-center gap-2 mb-4">
                                    <span class="material-symbols-outlined text-blue-400">send</span>
                                    <h3 class="text-lg font-bold text-white">Link Akun Telegram</h3>
                                </div>

                                <?php if (!empty($currentUser['telegram_chat_id'])): ?>
                                    <div class="bg-green-900/20 border border-green-900/50 rounded-lg p-4 mb-4">
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="material-symbols-outlined text-green-400">check_circle</span>
                                            <span class="font-bold text-green-400">Akun Terhubung!</span>
                                        </div>
                                        <p class="text-sm text-green-300 mb-2">
                                            Telegram:
                                            <?php echo htmlspecialchars($currentUser['telegram_username'] ?? 'N/A'); ?>
                                        </p>
                                        <p class="text-xs text-green-400">
                                            Terhubung pada:
                                            <?php echo $currentUser['telegram_linked_at'] ? date('d M Y, H:i', strtotime($currentUser['telegram_linked_at'])) : '-'; ?>
                                        </p>
                                    </div>

                                    <p class="text-sm text-gray-400 mb-4">
                                        ✅ Anda akan menerima notifikasi untuk peminjaman, pengembalian, dan pengaduan
                                        melalui Telegram Bot.
                                    </p>

                                    <form method="POST"
                                        onsubmit="return confirm('Yakin ingin memutus koneksi dengan Telegram?')">
                                        <input type="hidden" name="action" value="unlink_telegram">
                                        <button type="submit"
                                            class="rounded-lg border-2 border-red-900/50 px-4 py-2 text-sm font-bold text-red-400 hover:bg-red-900/20 transition-colors">
                                            🔗 Putus Koneksi
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="bg-blue-900/20 border border-blue-900/50 rounded-lg p-4 mb-4">
                                        <p class="text-sm text-blue-300 mb-3">
                                            📱 Hubungkan akun Anda dengan Telegram untuk menerima notifikasi otomatis!
                                        </p>
                                        <ul class="text-xs text-blue-300 space-y-1 ml-4 list-disc">
                                            <li>Notifikasi persetujuan/penolakan peminjaman</li>
                                            <li>Pengingat pengembalian</li>
                                            <li>Update status pengaduan</li>
                                        </ul>
                                    </div>

                                    <?php if (isset($_SESSION['telegram_code'])): ?>
                                        <div class="bg-yellow-900/20 border-2 border-yellow-600/50 rounded-lg p-5 mb-4">
                                            <p class="font-bold text-yellow-400 mb-2">🔐 Kode Verifikasi Anda:</p>
                                            <div
                                                class="bg-surface-darker border-2 border-yellow-600/50 rounded-lg p-4 text-center mb-3">
                                                <span class="text-3xl font-mono font-black text-yellow-400 tracking-widest">
                                                    <?php echo htmlspecialchars($_SESSION['telegram_code']); ?>
                                                </span>
                                            </div>
                                            <p class="text-sm text-yellow-300 mb-3"><strong>Cara menghubungkan:</strong></p>
                                            <ol class="text-xs text-yellow-300 space-y-1.5 ml-4 list-decimal">
                                                <li>Buka Telegram dan cari bot: <strong>@SarprasONE_Bot</strong></li>
                                                <li>Kirim perintah: <code
                                                        class="bg-yellow-900/30 px-2 py-1 rounded">/start</code></li>
                                                <li>Kirim perintah: <code
                                                        class="bg-yellow-900/30 px-2 py-1 rounded">/link <?php echo getCurrentUserId(); ?>                                         <?php echo $_SESSION['telegram_code']; ?></code>
                                                </li>
                                                <li>Tunggu konfirmasi dari bot!</li>
                                            </ol>
                                        </div>
                                        <?php unset($_SESSION['telegram_code']); ?>
                                    <?php endif; ?>

                                    <form method="POST">
                                        <input type="hidden" name="action" value="generate_telegram_code">
                                        <button type="submit"
                                            class="rounded-lg bg-blue-600 px-6 py-3 text-white text-sm font-bold hover:bg-blue-700 transition-colors">
                                            <span
                                                class="material-symbols-outlined text-[18px] inline-block mr-1">link</span>
                                            <?php echo isset($_SESSION['telegram_code']) ? 'Generate Kode Baru' : 'Generate Kode Verifikasi'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <?php include 'components/footer.php'; ?>
        </div>
    </div>

    <script>
        document.getElementById('mobile-menu-btn')?.addEventListener('click', function () {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });

        function previewPhoto(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file terlalu besar! Maksimal 2MB');
                    input.value = '';
                    return;
                }
                if (!file.type.match('image.*')) {
                    alert('File harus berupa gambar!');
                    input.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('previewImage').src = e.target.result;
                    document.getElementById('photoPreview').classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        }

        function cancelPreview() {
            document.getElementById('profilePhotoInput').value = '';
            document.getElementById('photoPreview').classList.add('hidden');
        }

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