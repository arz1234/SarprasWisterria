<?php
/**
 * User Registration Page - Wisteria Forest Modern Design
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/config/helpers.php';
require_once __DIR__ . '/../src/models/User.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getCurrentUserRole();
    if ($role === 'Admin') {
        header('Location: /SarprasONE/Aplikasi/public/admin/dashboard.php');
    } elseif ($role === 'Operator') {
        header('Location: /SarprasONE/Aplikasi/public/operator/dashboard.php');
    } else {
        header('Location: /SarprasONE/Aplikasi/public/user/dashboard.php');
    }
    exit;
}

$userModel = new User();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($username)) {
        $errors[] = 'Username wajib diisi';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username minimal 3 karakter';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username hanya boleh mengandung huruf, angka, dan underscore';
    }

    if (empty($email)) {
        $errors[] = 'Email wajib diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid';
    }

    if (empty($fullName)) {
        $errors[] = 'Nama lengkap wajib diisi';
    } elseif (strlen($fullName) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter';
    }

    if (empty($password)) {
        $errors[] = 'Password wajib diisi';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password dan konfirmasi password tidak cocok';
    }

    // Check if username or email already exists
    if (empty($errors)) {
        $db = getDB();

        // Check username
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username sudah digunakan';
        }

        // Check email
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email sudah terdaftar';
        }
    }

    // Create user if no errors
    if (empty($errors)) {
        try {
            $data = [
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'full_name' => $fullName,
                'role' => 'User' // Default role for registration
            ];

            $result = $userModel->create($data);

            if ($result['success']) {
                $success = true;
                $_SESSION['success'] = 'Registrasi berhasil! Silakan login dengan akun Anda.';
                // Redirect to login after 2 seconds
                header('Refresh: 2; URL=/SarprasONE/Aplikasi/public/login.php');
            } else {
                $errors[] = $result['message'] ?? 'Gagal membuat akun';
            }
        } catch (Exception $e) {
            $errors[] = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Wisteria Sarpras - Registrasi</title>

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#f47b25",
                        "background-light": "#f8f7f5",
                        "background-dark": "#120d0b",
                        "wisteria": "#9d65ff",
                        "charcoal-glass": "rgba(24, 20, 17, 0.85)",
                        "gold-accent": "#d4af37"
                    },
                    fontFamily: {
                        "display": ["Plus Jakarta Sans", "sans-serif"]
                    }
                },
            },
        }
    </script>

    <style>
        .material-symbols-outlined {
            font-variation-settings: "FILL" 0, "wght" 400, "GRAD" 0, "opsz" 24
        }

        .hinokami-gradient {
            background: linear-gradient(135deg, #f47b25 0%, #e63946 100%);
            box-shadow: 0 0 15px rgba(244, 123, 37, 0.4);
            transition: all 0.3s ease
        }

        .hinokami-gradient:hover {
            box-shadow: 0 0 25px rgba(244, 123, 37, 0.7);
            filter: brightness(1.1)
        }

        .wisteria-bg {
            background: linear-gradient(rgba(18, 13, 11, 0.6), rgba(18, 13, 11, 0.8)), url('/SarprasONE/Aplikasi/public/assets/images/ubuyashiki-mansion.jpg');
            background-size: 110%;
            background-position: 60% center
        }

        .uroko-border {
            border: 1px solid #54453b;
            position: relative
        }

        .uroko-border::after {
            content: "";
            position: absolute;
            inset: 0;
            opacity: 0.05;
            pointer-events: none
        }

        .petal {
            position: absolute;
            background: #ffd1dc;
            border-radius: 150% 0 150% 0;
            opacity: 0.3;
            pointer-events: none;
            animation: float 8s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-20px) rotate(180deg);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="bg-background-light dark:bg-background-dark font-display min-h-screen relative overflow-hidden">
    <!-- Floating Petals -->
    <div class="absolute inset-0 z-0 pointer-events-none opacity-40">
        <div class="petal w-3 h-4 top-10 left-1/4 rotate-45" style="animation-delay: 0s;"></div>
        <div class="petal w-2 h-3 top-1/3 left-1/2 -rotate-12" style="animation-delay: 1s;"></div>
        <div class="petal w-4 h-5 top-2/3 left-10 rotate-90" style="animation-delay: 2s;"></div>
        <div class="petal w-3 h-4 top-1/4 right-1/4 rotate-12" style="animation-delay: 3s;"></div>
    </div>

    <div class="layout-container flex flex-col min-h-screen relative z-10">
        <!-- Header -->
        <header class="flex items-center justify-between px-10 py-6">
            <div class="flex items-center gap-3 text-white">
                <div class="size-8 text-primary">
                    <svg fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 4H17.3334V17.3334H30.6666V30.6666H44V44H4V4Z" fill="currentColor"></path>
                    </svg>
                </div>
                <h2 class="text-white text-xl font-bold leading-tight tracking-tight">Wisteria Sarpras</h2>
            </div>
            <div class="flex items-center gap-6">
                <a href="/SarprasONE/Aplikasi/public/login.php"
                    class="flex min-w-[84px] cursor-pointer items-center justify-center rounded-lg h-10 px-5 border border-white/20 text-white text-sm font-medium hover:bg-white/10 transition-colors">
                    <span class="truncate text-primary">Login</span>
                </a>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1 flex items-center justify-center px-6 lg:px-20 py-10 overflow-y-auto">
            <div class="max-w-[1200px] w-full grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <!-- Left: Hero -->
                <div class="hidden lg:flex flex-col items-start gap-8">
                    <div class="relative group">
                        <div
                            class="absolute -inset-4 bg-wisteria/20 blur-3xl rounded-full opacity-50 group-hover:opacity-100 transition duration-1000">
                        </div>
                        <div class="relative w-full aspect-square max-w-md bg-center bg-no-repeat bg-cover rounded-2xl border border-white/10 shadow-2xl overflow-hidden"
                            style='background-image: url("https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=800");'>
                            <div class="absolute inset-0 bg-gradient-to-t from-background-dark/80 to-transparent"></div>
                            <div class="absolute bottom-6 left-6 right-6">
                                <span
                                    class="px-3 py-1 bg-primary/20 text-primary text-xs font-bold uppercase tracking-widest rounded-full border border-primary/30">Join
                                    Us</span>
                                <h3 class="text-2xl font-bold text-white mt-2">Bergabung Bersama Kami</h3>
                            </div>
                        </div>
                    </div>
                    <div class="max-w-md">
                        <p class="text-gray-400 text-lg leading-relaxed">
                            Daftarkan diri Anda untuk mengakses sistem manajemen sarana dan prasarana sekolah yang
                            terintegrasi dan modern.
                        </p>
                    </div>
                </div>

                <!-- Right: Form -->
                <div class="flex justify-center lg:justify-end">
                    <div
                        class="w-full max-w-[500px] bg-charcoal-glass backdrop-blur-xl border border-gold-accent/30 rounded-xl p-8 shadow-2xl">

                        <!-- Success Message -->
                        <?php if ($success): ?>
                            <div
                                class="mb-6 p-4 bg-green-900/30 border border-green-500/50 rounded-lg text-green-200 text-sm animate-fade-in">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-green-400">check_circle</span>
                                    <div>
                                        <strong>Berhasil!</strong><br>
                                        Akun Anda telah dibuat. Redirecting...
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                            <div
                                class="mb-6 p-4 bg-red-900/30 border border-red-500/50 rounded-lg text-red-200 text-sm animate-fade-in">
                                <div class="flex items-start gap-2">
                                    <span class="material-symbols-outlined text-red-400">error</span>
                                    <div>
                                        <strong>Terjadi Kesalahan:</strong>
                                        <ul class="mt-2 ml-4 list-disc">
                                            <?php foreach ($errors as $error): ?>
                                                <li><?php echo htmlspecialchars($error); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!$success): ?>
                            <!-- Form Header -->
                            <div class="mb-6 text-center lg:text-left">
                                <h1 class="text-white text-3xl font-bold tracking-tight mb-2">
                                    Daftar <span class="text-primary">Akun Baru</span>
                                </h1>
                                <p class="text-gray-400 text-sm">Lengkapi data untuk memulai.</p>
                            </div>

                            <!-- Form -->
                            <form method="POST" action="" class="space-y-4">
                                <!-- Username -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-gray-300 text-sm font-medium px-1">Username</label>
                                    <div
                                        class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                        <input
                                            class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-3 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                            placeholder="Masukkan username" type="text" name="username" required
                                            pattern="[a-zA-Z0-9_]+" minlength="3"
                                            value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" />
                                        <div class="flex items-center px-4 text-gray-500">
                                            <span class="material-symbols-outlined">person</span>
                                        </div>
                                    </div>
                                    <small class="text-xs text-gray-500 px-1">Min 3 karakter, huruf/angka/_</small>
                                </div>

                                <!-- Email -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-gray-300 text-sm font-medium px-1">Email</label>
                                    <div
                                        class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                        <input
                                            class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-3 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                            placeholder="nama@email.com" type="email" name="email" required
                                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" />
                                        <div class="flex items-center px-4 text-gray-500">
                                            <span class="material-symbols-outlined">alternate_email</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Full Name -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-gray-300 text-sm font-medium px-1">Nama Lengkap</label>
                                    <div
                                        class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                        <input
                                            class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-3 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                            placeholder="Nama lengkap Anda" type="text" name="full_name" required
                                            minlength="3"
                                            value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" />
                                        <div class="flex items-center px-4 text-gray-500">
                                            <span class="material-symbols-outlined">badge</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Password -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-gray-300 text-sm font-medium px-1">Password</label>
                                    <div
                                        class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                        <input
                                            class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-3 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                            placeholder="Min. 6 karakter" type="password" name="password" id="password"
                                            required minlength="6" />
                                        <div class="flex items-center px-4 text-gray-500">
                                            <span class="material-symbols-outlined">lock</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Confirm Password -->
                                <div class="flex flex-col gap-2">
                                    <label class="text-gray-300 text-sm font-medium px-1">Konfirmasi Password</label>
                                    <div
                                        class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                        <input
                                            class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-3 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                            placeholder="Ulangi password" type="password" name="confirm_password"
                                            id="confirm_password" required minlength="6" />
                                        <div class="flex items-center px-4 text-gray-500">
                                            <span class="material-symbols-outlined">lock</span>
                                        </div>
                                    </div>
                                    <small class="text-xs px-1" id="passwordMatch"></small>
                                </div>

                                <!-- Terms -->
                                <div class="flex items-center gap-2 px-1">
                                    <input class="rounded border-gray-600 bg-transparent text-primary focus:ring-primary"
                                        id="terms" type="checkbox" required />
                                    <label class="text-sm text-gray-400" for="terms">Saya setuju dengan syarat &
                                        ketentuan</label>
                                </div>

                                <!-- Submit -->
                                <button
                                    class="w-full h-12 hinokami-gradient rounded-lg text-[#181411] font-bold text-base flex items-center justify-center gap-2 mt-4"
                                    type="submit">
                                    <span>DAFTAR SEKARANG</span>
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </button>
                            </form>

                            <!-- Login Link -->
                            <div class="mt-6 pt-6 border-t border-white/10 text-center">
                                <p class="text-sm text-gray-400">Sudah punya akun?
                                    <a href="/SarprasONE/Aplikasi/public/login.php"
                                        class="text-primary font-semibold hover:underline">Masuk disini</a>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="text-center">
                                <a href="/SarprasONE/Aplikasi/public/login.php"
                                    class="inline-flex justify-center items-center gap-2 py-3 px-6 rounded-lg hinokami-gradient text-[#181411] font-bold">
                                    Lanjut ke Login
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="px-10 py-6 text-center lg:text-left">
            <p class="text-gray-600 text-xs tracking-widest uppercase">
                © 2024 Wisteria Sarpras - Sistem Informasi Sarana & Prasarana Sekolah
            </p>
        </footer>
    </div>

    <!-- Background -->
    <div class="fixed inset-0 z-[-1] wisteria-bg"></div>
    <div class="fixed inset-0 z-[-1] bg-gradient-to-br from-transparent via-background-dark/20 to-wisteria/10"></div>

    <script>
        // Password match validation
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('passwordMatch');

        function checkPasswordMatch() {
            if (confirmPassword.value === '') {
                passwordMatch.textContent = '';
                return;
            }

            if (password.value === confirmPassword.value) {
                passwordMatch.textContent = '✅ Password cocok';
                passwordMatch.style.color = '#10b981';
                confirmPassword.setCustomValidity('');
            } else {
                passwordMatch.textContent = '❌ Password tidak cocok';
                passwordMatch.style.color = '#ef4444';
                confirmPassword.setCustomValidity('Password tidak cocok');
            }
        }

        password?.addEventListener('input', checkPasswordMatch);
        confirmPassword?.addEventListener('input', checkPasswordMatch);
    </script>
</body>

</html>