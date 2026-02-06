<?php
/**
 * Haori Theme Configuration
 * Shared configuration for all user pages
 */

// Get user info
$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'user';
$role_display = $user_role === 'user' ? 'Pengguna' : ucfirst($user_role);

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>
        <?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Sarpras Corps
    </title>
    <meta name="description" content="Portal manajemen sarana dan prasarana">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <!-- Tailwind Config -->
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#f20d0d",
                        "primary-dark": "#c00a0a",
                        "secondary": "#FFB100",
                        "background-light": "#f8f5f5",
                        "background-dark": "#181111",
                        "surface-dark": "#2a1b1b",
                        "surface-darker": "#110808",
                    },
                    fontFamily: {
                        "display": ["Spline Sans", "sans-serif"]
                    },
                    backgroundImage: {
                        'seigaiha': "url(\"data:image/svg+xml,%3Csvg width='20' height='12' viewBox='0 0 20 12' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M9.8 12c0-5.52-4.48-10-10-10C-.2 2-.4 2-.6 2.02c.2-2.9 2.6-5.23 5.6-5.23 3.1 0 5.6 2.52 5.6 5.62 0 .76-.16 1.48-.44 2.14a5.57 5.57 0 0 1 4.84-2.14c3.1 0 5.6 2.52 5.6 5.62 0 1.25-.43 2.42-1.16 3.36a9.93 9.93 0 0 0-9.64.6zM9.8 2.2A4.77 4.77 0 0 0 .2 2C.2 4.63 2.34 6.78 5 6.78c2.65 0 4.8-2.14 4.8-4.78zm0 9.8c-2.43 0-4.63-.9-6.3-2.38-.4-.36-.78-.75-1.12-1.18.96 2.1 3.1 3.56 5.58 3.56h3.68zM20 12c0-4.68-3.14-8.63-7.43-9.65a4.77 4.77 0 0 0 4.23 2.85c2.65 0 4.8 2.15 4.8 4.8 0 .7-.16 1.37-.44 1.98zM.2 2c0 .1.02.2.02.3A9.9 9.9 0 0 0 9.8 12h.4a9.94 9.94 0 0 0 9.2-6.02A5.6 5.6 0 0 1 25 11.6c0 3.1-2.5 5.62-5.6 5.62a5.57 5.57 0 0 1-4.84-2.14 5.6 5.6 0 0 1-5.6-5.62c0-1.72.78-3.27 2-4.34A9.95 9.95 0 0 0 .2 2z' fill='%23392828' fill-opacity='0.2' fill-rule='evenodd'/%3E%3C/svg%3E\")",
                    },
                },
            },
        }
    </script>

    <style>
        @keyframes shimmer {
            0% {
                transform: translateX(-100%);
            }

            100% {
                transform: translateX(100%);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }
    </style>
</head>

<body class="font-display bg-background-dark text-white antialiased overflow-x-hidden">
    <div class="relative flex min-h-screen w-full flex-col">
        <!-- Background Pattern Layer -->
        <div class="fixed inset-0 pointer-events-none z-0 bg-seigaiha opacity-100"></div>

        <div class="relative z-10 flex h-full flex-col">
            <!-- Navbar -->
            <header
                class="flex items-center justify-between whitespace-nowrap border-b border-solid border-b-[#392828] bg-surface-dark/95 backdrop-blur-md px-6 py-4 sticky top-0 z-50 shadow-lg shadow-black/40">
                <div class="flex items-center gap-4 lg:gap-8">
                    <div class="flex items-center gap-3 text-white group cursor-pointer">
                        <div class="size-8 text-primary animate-pulse">
                            <span class="material-symbols-outlined text-4xl"
                                style="font-variation-settings: 'FILL' 1, 'wght' 700;">
                                local_fire_department
                            </span>
                        </div>
                        <h2 class="text-white text-xl font-bold leading-tight tracking-[-0.015em] hidden sm:block">
                            Sarpras Corps</h2>
                    </div>
                    <div class="hidden md:flex items-center gap-6">
                        <a class="<?php echo $current_page === 'dashboard.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                            href="dashboard.php">Dashboard</a>
                        <a class="<?php echo $current_page === 'browse.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                            href="browse.php">Cari Sarpras</a>
                        <a class="<?php echo $current_page === 'borrowings.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                            href="borrowings.php">Peminjaman</a>
                        <a class="<?php echo $current_page === 'complaints.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                            href="complaints.php">Pengaduan</a>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <div class="hidden md:flex items-center gap-3 pl-4 border-l border-[#392828]">
                        <div class="text-right">
                            <p class="text-sm font-bold text-white">
                                <?php echo htmlspecialchars($user_name); ?>
                            </p>
                            <p class="text-xs text-primary font-medium">
                                <?php echo htmlspecialchars($role_display); ?>
                            </p>
                        </div>
                        <a href="profile.php"
                            class="bg-center bg-no-repeat aspect-square bg-cover rounded-full size-10 ring-2 ring-[#392828] cursor-pointer hover:ring-primary transition-all flex items-center justify-center bg-surface-darker">
                            <span class="material-symbols-outlined text-gray-400">person</span>
                        </a>
                    </div>
                    <a href="/SarprasONE/Aplikasi/public/logout.php"
                        class="hidden md:flex cursor-pointer items-center justify-center overflow-hidden rounded-full size-10 bg-red-900/20 text-red-400 hover:bg-red-900/30 transition-colors border border-red-900/50"
                        title="Logout">
                        <span class="material-symbols-outlined text-[24px]">logout</span>
                    </a>
                    <button class="md:hidden text-white" id="mobile-menu-btn">
                        <span class="material-symbols-outlined">menu</span>
                    </button>
                </div>
            </header>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden bg-surface-dark border-b border-[#392828] px-6 py-4">
                <nav class="flex flex-col gap-3">
                    <a class="<?php echo $current_page === 'dashboard.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
                        href="dashboard.php">Dashboard</a>
                    <a class="<?php echo $current_page === 'browse.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
                        href="browse.php">Cari Sarpras</a>
                    <a class="<?php echo $current_page === 'borrowings.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
                        href="borrowings.php">Peminjaman</a>
                    <a class="<?php echo $current_page === 'complaints.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
                        href="complaints.php">Pengaduan</a>
                    <a class="text-gray-400 text-sm font-medium leading-normal py-2" href="profile.php">Profil</a>
                    <a class="text-red-400 text-sm font-medium leading-normal py-2"
                        href="/SarprasONE/Aplikasi/public/logout.php">Logout</a>
                </nav>
            </div>

            <main class="flex-1 flex justify-center py-6 px-4 md:px-8 lg:px-12">