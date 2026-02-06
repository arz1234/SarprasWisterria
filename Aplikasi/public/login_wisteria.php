<?php
/**
 * Login Page - Wisteria Forest Modern Design
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/config/auth.php';
require_once __DIR__ . '/../src/config/helpers.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirectToDashboard();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CRITICAL: Do NOT sanitize password! Only sanitize username
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; // Password must NOT be modified
    $csrfToken = $_POST['csrf_token'] ?? '';

    // DEBUG: Log login attempt (remove in production)
    error_log("LOGIN ATTEMPT - Username: " . $username . ", Password length: " . strlen($password));

    // Verify CSRF token
    if (!verifyCSRFToken($csrfToken)) {
        $_SESSION['error'] = 'Invalid request. Please try again.';
        error_log("LOGIN FAILED - CSRF token invalid");
    } elseif (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Username dan password wajib diisi';
        error_log("LOGIN FAILED - Empty username or password");
    } else {
        // Attempt login
        error_log("CALLING login() function with username: " . $username);
        $loginResult = login($username, $password);
        error_log("login() returned: " . ($loginResult ? "TRUE" : "FALSE"));

        if ($loginResult) {
            error_log("LOGIN SUCCESS - User: " . $username);

            // Check if there's a redirect URL
            if (isset($_SESSION['redirect_after_login'])) {
                $redirectUrl = $_SESSION['redirect_after_login'];
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirectUrl);
                exit;
            }

            // Redirect to dashboard based on role
            redirectToDashboard();
        } else {
            error_log("LOGIN FAILED - Invalid credentials for: " . $username);
            $_SESSION['error'] = 'Username atau password salah';
        }
    }
}
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Wisteria Sarpras - Login Portal</title>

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
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    backgroundImage: {
                        'uroko-pattern': "url('https://www.transparenttextures.com/patterns/cubes.png')",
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
            background: linear-gradient(rgba(18, 13, 11, 0.6), rgba(18, 13, 11, 0.8)), url(https://images.unsplash.com/photo-1542332213-31f87348057f?auto=format&fit=crop&q=80&w=2070);
            background-size: cover;
            background-position: center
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
            background-image: url(https://lh3.googleusercontent.com/aida-public/AB6AXuASbLFJxzczypsGiBdtjDRC_TNaDIOyE2ws64zIzlBITdUyGQKMJ7gviEaMyp73tu914ppQoKlqA4xqZYpfPG59I3CtM2Y6c8x8g8WR7HtBf1pNKCKHw3Qnn7zhufp-MXcq_6-Ed7W3XzhJ15Y6fVGkoM0-S2cHdM21IqbmUujqJLHQy13zbQ4Nyuy7Kt2G-wOv0dqIzq3kavC0RluUUdKWIntJTOp8Kf9ddPs6tGwmx21jMdrTU-IlohGmwldRF_pBisFoU5EVwZY);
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
    <!-- Floating Petals Decorative Layer -->
    <div class="absolute inset-0 z-0 pointer-events-none opacity-40">
        <div class="petal w-3 h-4 top-10 left-1/4 rotate-45" style="animation-delay: 0s;"></div>
        <div class="petal w-2 h-3 top-1/3 left-1/2 -rotate-12" style="animation-delay: 1s;"></div>
        <div class="petal w-4 h-5 top-2/3 left-10 rotate-90" style="animation-delay: 2s;"></div>
        <div class="petal w-3 h-4 top-1/4 right-1/4 rotate-12" style="animation-delay: 3s;"></div>
        <div class="petal w-2 h-3 bottom-10 right-1/2 rotate-45" style="animation-delay: 4s;"></div>
    </div>

    <div class="layout-container flex flex-col min-h-screen relative z-10">
        <!-- Header / Nav -->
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
                <a href="/SarprasONE/Aplikasi/public/register.php"
                    class="flex min-w-[84px] cursor-pointer items-center justify-center rounded-lg h-10 px-5 border border-white/20 text-white text-sm font-medium hover:bg-white/10 transition-colors">
                    <span class="truncate text-primary">Daftar</span>
                </a>
            </div>
        </header>

        <!-- Main Content Grid -->
        <main class="flex-1 flex items-center justify-center px-6 lg:px-20 py-10">
            <div class="max-w-[1200px] w-full grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <!-- Left Side: Hero Illustration -->
                <div class="hidden lg:flex flex-col items-start gap-8">
                    <div class="relative group">
                        <!-- Glow effect -->
                        <div
                            class="absolute -inset-4 bg-wisteria/20 blur-3xl rounded-full opacity-50 group-hover:opacity-100 transition duration-1000">
                        </div>
                        <div class="relative w-full aspect-square max-w-md bg-center bg-no-repeat bg-cover rounded-2xl border border-white/10 shadow-2xl overflow-hidden"
                            style='background-image: url("https://images.unsplash.com/photo-1497366216548-37526070297c?w=800");'>
                            <div class="absolute inset-0 bg-gradient-to-t from-background-dark/80 to-transparent"></div>
                            <div class="absolute bottom-6 left-6 right-6">
                                <span
                                    class="px-3 py-1 bg-primary/20 text-primary text-xs font-bold uppercase tracking-widest rounded-full border border-primary/30">Sarpras
                                    System</span>
                                <h3 class="text-2xl font-bold text-white mt-2">Menjaga Warisan, Membangun Masa Depan
                                </h3>
                            </div>
                        </div>
                    </div>
                    <div class="max-w-md">
                        <p class="text-gray-400 text-lg leading-relaxed">
                            Akses sistem infrastruktur sekolah dengan aman. Kelola sarana dan prasarana dengan efisien
                            dan transparan.
                        </p>
                    </div>
                </div>

                <!-- Right Side: Login Form -->
                <div class="flex justify-center lg:justify-end">
                    <div
                        class="w-full max-w-[440px] bg-charcoal-glass backdrop-blur-xl border border-gold-accent/30 rounded-xl p-8 shadow-2xl">

                        <!-- Alert Messages -->
                        <?php if (isset($_SESSION['error'])): ?>
                            <div
                                class="mb-6 p-4 bg-red-900/30 border border-red-500/50 rounded-lg text-red-200 text-sm animate-fade-in">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-red-400">error</span>
                                    <span><?php echo htmlspecialchars($_SESSION['error']);
                                    unset($_SESSION['error']); ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['success'])): ?>
                            <div
                                class="mb-6 p-4 bg-green-900/30 border border-green-500/50 rounded-lg text-green-200 text-sm animate-fade-in">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-green-400">check_circle</span>
                                    <span><?php echo htmlspecialchars($_SESSION['success']);
                                    unset($_SESSION['success']); ?></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Form Header -->
                        <div class="mb-8 text-center lg:text-left">
                            <h1 class="text-white text-3xl font-bold tracking-tight mb-2">
                                Selamat Datang di <span class="text-primary">Wisteria Sarpras</span>
                            </h1>
                            <p class="text-gray-400 text-sm">Silakan masukkan kredensial Anda untuk mengakses sistem.
                            </p>
                        </div>

                        <!-- Login Fields -->
                        <form method="POST" action="" class="space-y-5">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                            <!-- Username Field -->
                            <div class="flex flex-col gap-2">
                                <label class="text-gray-300 text-sm font-medium px-1">Username</label>
                                <div
                                    class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                    <input
                                        class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-4 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                        placeholder="Masukkan username" type="text" name="username" id="username"
                                        required autofocus
                                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" />
                                    <div class="flex items-center px-4 text-gray-500">
                                        <span class="material-symbols-outlined">person</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Password Field -->
                            <div class="flex flex-col gap-2">
                                <div class="flex justify-between items-center px-1">
                                    <label class="text-gray-300 text-sm font-medium">Password</label>
                                </div>
                                <div
                                    class="flex w-full items-stretch rounded-lg uroko-border overflow-hidden bg-[#27201b]">
                                    <input
                                        class="flex-1 bg-transparent border-none text-white placeholder:text-gray-500 py-4 px-4 focus:ring-1 focus:ring-primary/50 text-base"
                                        placeholder="Masukkan password" type="password" name="password" id="password"
                                        required />
                                    <div class="flex items-center px-4 text-gray-500 cursor-pointer hover:text-white transition-colors"
                                        onclick="togglePassword()">
                                        <span class="material-symbols-outlined" id="eye-icon">visibility</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Remember Me -->
                            <div class="flex items-center gap-2 px-1">
                                <input class="rounded border-gray-600 bg-transparent text-primary focus:ring-primary"
                                    id="remember" type="checkbox" />
                                <label class="text-sm text-gray-400" for="remember">Ingat perangkat ini</label>
                            </div>

                            <!-- Submit Button -->
                            <button
                                class="w-full h-14 hinokami-gradient rounded-lg text-[#181411] font-bold text-lg flex items-center justify-center gap-2 mt-4"
                                type="submit">
                                <span>MASUK PORTAL</span>
                                <span class="material-symbols-outlined">bolt</span>
                            </button>
                        </form>

                        <!-- Footer Links -->
                        <div class="mt-10 pt-6 border-t border-white/10 flex flex-col items-center gap-4">
                            <p class="text-sm text-gray-400">Belum memiliki akses?</p>
                            <a href="/SarprasONE/Aplikasi/public/register.php"
                                class="text-white font-semibold hover:text-primary transition-colors flex items-center gap-1">
                                DAFTAR AKUN BARU
                                <span class="material-symbols-outlined text-sm">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Page Footer -->
        <footer class="px-10 py-6 text-center lg:text-left">
            <p class="text-gray-600 text-xs tracking-widest uppercase">
                © 2024 Wisteria Sarpras - Sistem Informasi Sarana & Prasarana Sekolah
            </p>
        </footer>
    </div>

    <!-- Background Wisteria Overlay -->
    <div class="fixed inset-0 z-[-1] wisteria-bg"></div>
    <div class="fixed inset-0 z-[-1] bg-gradient-to-br from-transparent via-background-dark/20 to-wisteria/10"></div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.textContent = 'visibility_off';
            } else {
                passwordInput.type = 'password';
                eyeIcon.textContent = 'visibility';
            }
        }
    </script>
</body>

</html>