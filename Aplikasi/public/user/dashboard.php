<?php
/**
 * User Dashboard - Sarpras Corps (Demon Slayer Theme)
 * SarprasONE - Modern Infrastructure Management
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';
require_once __DIR__ . '/../../src/models/Complaint.php';

requireLogin();
$pageTitle = 'Dashboard';
$borrowingModel = new Borrowing();
$complaintModel = new Complaint();

$user_id = getCurrentUserId();
$user_name = $_SESSION['full_name'] ?? 'User';

// Create MySQLi connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset(DB_CHARSET);

// Fetch user statistics
$myBorrowings = $borrowingModel->getByUser($user_id);
$myComplaints = $complaintModel->getByUser($user_id);

// Count by status
$activeBorrowings = array_filter($myBorrowings, function ($b) {
    return in_array($b['status'], ['approved', 'active']);
});
$pendingBorrowings = array_filter($myBorrowings, function ($b) {
    return $b['status'] === 'pending';
});

// Fetch categories with equipment count
$categoriesQuery = $conn->query("
    SELECT c.*, COUNT(e.id) as equipment_count
    FROM categories c
    LEFT JOIN equipment e ON c.id = e.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
    LIMIT 4
");

// Fetch available equipment (GROUPED BY BATCH) with accurate stock calculation
$availableEquipment = $conn->query("
    SELECT 
        MIN(e.id) as id,
        CASE 
            WHEN COUNT(DISTINCT e.id) > 1 THEN SUBSTRING_INDEX(MIN(e.name), ' #', 1)
            ELSE MIN(e.name)
        END as name,
        MIN(e.category_id) as category_id,
        MIN(c.name) as category_name,
        MIN(e.location) as location,
        SUM(e.stock) as stock,
        MIN(e.current_condition) as current_condition,
        MIN(e.image) as image,
        MIN(e.description) as description,
        MAX(e.created_at) as created_at,
        COUNT(DISTINCT e.id) as item_count,
        MIN(e.code) as display_code,
        MAX(e.code) as end_code,
        SUBSTRING_INDEX(MIN(e.code), '-', 2) as batch_prefix,
        (SUM(e.stock) - COALESCE(SUM(CASE WHEN b.status IN ('approved', 'active') THEN b.quantity ELSE 0 END), 0)) as available_stock
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    LEFT JOIN borrowings b ON b.equipment_id = e.id AND b.status IN ('approved', 'active')
    WHERE e.current_condition = 'baik' AND e.stock > 0
    GROUP BY SUBSTRING_INDEX(e.code, '-', 2)
    HAVING available_stock > 0
    ORDER BY created_at DESC
    LIMIT 6
");
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Sarpras Corps - Dashboard</title>
    <meta name="description" content="Portal manajemen sarana dan prasarana dengan tema Demon Slayer">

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
                        "tanjiro-green": "#1a472a",
                        "zenitsu-yellow": "#e4a100",
                        "giyu-red": "#5a1e28",
                        "giyu-green": "#3d5a38",
                        "nezuko-pink": "#ff6b9d",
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

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-10px);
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

        .animate-float {
            animation: float 3s ease-in-out infinite;
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        /* Tanjiro Checkered Pattern */
        .pattern-tanjiro {
            background-color: #1a472a;
            background-size: 40px 40px;
            background-image:
                linear-gradient(45deg, #000 25%, transparent 25%, transparent 50%, #000 50%, #000 75%, transparent 75%, transparent),
                linear-gradient(45deg, #000 25%, transparent 25%, transparent 50%, #000 50%, #000 75%, transparent 75%, transparent);
            background-position: 0 0, 20px 20px;
        }

        /* Zenitsu Triangle Pattern */
        .pattern-zenitsu {
            background-color: #e4a100;
            background-image: repeating-linear-gradient(60deg, rgba(255, 255, 255, 0.3) 0, rgba(255, 255, 255, 0.3) 10px, transparent 10px, transparent 20px);
        }

        /* Giyu Half Pattern */
        .pattern-giyu {
            background: linear-gradient(90deg, #5a1e28 0%, #5a1e28 50%, #3d5a38 50%, #3d5a38 100%);
        }

        /* Nezuko Hexagon Pattern */
        .pattern-nezuko {
            background-color: #ff6b9d;
            background-image:
                linear-gradient(30deg, #ff4081 12%, transparent 12.5%, transparent 87%, #ff4081 87.5%, #ff4081),
                linear-gradient(150deg, #ff4081 12%, transparent 12.5%, transparent 87%, #ff4081 87.5%, #ff4081),
                linear-gradient(30deg, #ff4081 12%, transparent 12.5%, transparent 87%, #ff4081 87.5%, #ff4081),
                linear-gradient(150deg, #ff4081 12%, transparent 12.5%, transparent 87%, #ff4081 87.5%, #ff4081);
            background-size: 20px 35px;
            background-position: 0 0, 0 0, 10px 18px, 10px 18px;
        }
    </style>
</head>

<body class="font-display bg-background-dark text-white antialiased overflow-x-hidden">
    <div class="relative flex min-h-screen w-full flex-col">
        <!-- Background Pattern Layer -->
        <div class="fixed inset-0 pointer-events-none z-0 bg-seigaiha opacity-100"></div>

        <div class="relative z-10 flex h-full flex-col">
            <!-- Navbar -->
            <?php include 'components/navbar.php'; ?>

            <main class="flex-1 flex justify-center py-6 px-4 md:px-8 lg:px-12">
                <div class="layout-content-container flex flex-col max-w-[1200px] flex-1 gap-8">
                    <!-- Hero Section -->
                    <div
                        class="relative overflow-hidden rounded-2xl border border-[#392828] shadow-2xl bg-surface-dark group min-h-[380px]">
                        <!-- Decorative gradient overlay -->
                        <div
                            class="absolute inset-0 bg-gradient-to-r from-black via-black/80 to-transparent z-10 pointer-events-none">
                        </div>

                        <!-- Hero Image -->
                        <div class="absolute inset-0 z-0">
                            <img src="/SarprasONE/Aplikasi/public/assets/images/ubuyashiki-mansion.jpg"
                                alt="Hero Background"
                                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                        </div>

                        <!-- Content Container -->
                        <div class="relative z-20 flex flex-col justify-center px-6 md:px-12 py-10 min-h-[380px]">
                            <div class="flex flex-col gap-3 text-left max-w-2xl">
                                <div
                                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/20 border border-primary/30 w-fit backdrop-blur-sm">
                                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                                    <span class="text-primary text-xs font-bold uppercase tracking-wider">Portal
                                        Aktif</span>
                                </div>
                                <h1
                                    class="text-white text-4xl md:text-6xl font-black leading-tight tracking-[-0.033em] drop-shadow-lg">
                                    Selamat Datang,<br /><span
                                        class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-orange-500"><?php echo htmlspecialchars($user_name); ?></span>
                                </h1>
                                <h2
                                    class="text-gray-300 text-base md:text-lg font-normal leading-relaxed max-w-lg drop-shadow-md">
                                    Sistem peminjaman sarana dan prasarana siap untuk misi Anda berikutnya.
                                </h2>
                            </div>
                            <div class="flex flex-wrap gap-4 mt-8">
                                <a href="browse.php"
                                    class="group/btn relative flex min-w-[160px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-12 px-6 bg-primary text-white text-base font-bold tracking-wide transition-all hover:bg-primary-dark shadow-[0_0_15px_rgba(242,13,13,0.5)] hover:shadow-[0_0_25px_rgba(242,13,13,0.7)]">
                                    <span
                                        class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></span>
                                    <span class="material-symbols-outlined mr-2">search</span>
                                    <span>Cari Sarpras</span>
                                </a>
                                <a href="borrowings.php"
                                    class="group/btn flex min-w-[160px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-12 px-6 bg-surface-darker border border-[#392828] text-gray-300 text-base font-bold tracking-wide hover:bg-[#392828] hover:text-white hover:border-gray-500 transition-all">
                                    <span class="material-symbols-outlined mr-2">history</span>
                                    <span>Riwayat</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- TEACHER EXCLUSIVE SECTION -->
                    <?php if (isTeacher()): ?>
                        <div class="flex flex-col gap-6 animate-float" style="animation-duration: 4s;">
                            <div
                                class="p-6 rounded-2xl border border-red-500/30 bg-gradient-to-r from-red-900/40 to-black/60 shadow-[0_0_20px_rgba(255,0,0,0.15)] flex flex-col md:flex-row items-center justify-between gap-6 relative overflow-hidden group">
                                <!-- Background pattern -->
                                <div class="absolute inset-0 pattern-giyu opacity-10"></div>

                                <div class="flex items-center gap-4 relative z-10">
                                    <div
                                        class="size-14 rounded-full bg-red-600/20 border border-red-500/50 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-red-500 text-3xl">recycling</span>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2 mb-1">
                                            <span
                                                class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-600 text-white uppercase tracking-wider">Akses
                                                Guru</span>
                                            <span
                                                class="text-primary text-xs font-bold uppercase tracking-wider flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">lock_open</span>
                                                Terbuka
                                            </span>
                                        </div>
                                        <h3 class="text-xl font-bold text-white">Barang Bekas & Afkir</h3>
                                        <p class="text-gray-400 text-sm max-w-lg">
                                            Akses khusus untuk mengajukan penggunaan barang yang sudah tidak layak pakai
                                            (afkir) untuk keperluan praktek atau kanibalisme sparepart.
                                        </p>
                                    </div>
                                </div>

                                <a href="scrap.php"
                                    class="relative z-10 whitespace-nowrap px-6 py-3 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl transition-all shadow-lg hover:shadow-red-600/40 flex items-center gap-2 group-hover:scale-105">
                                    <span>Lihat Barang Afkir</span>
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Categories Section with Haori Patterns -->
                    <div class="flex flex-col gap-6">
                        <div class="flex items-center justify-between px-2">
                            <h2 class="text-white text-2xl font-bold flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary">category</span>
                                Kategori
                            </h2>
                            <a class="text-gray-400 hover:text-primary text-sm font-medium flex items-center transition-colors"
                                href="browse.php">
                                Lihat Semua <span
                                    class="material-symbols-outlined text-sm ml-1">arrow_forward_ios</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <?php
                            $patterns = ['pattern-tanjiro', 'pattern-zenitsu', 'pattern-giyu', 'pattern-nezuko'];
                            $colors = ['green-500', 'secondary', 'red-400', 'pink-400'];
                            $icons = ['inventory_2', 'bolt', 'cleaning_services', 'sports_soccer'];
                            $index = 0;

                            while ($category = $categoriesQuery->fetch_assoc()):
                                $pattern = $patterns[$index % 4];
                                $color = $colors[$index % 4];
                                $icon = $icons[$index % 4];
                                $index++;
                                ?>
                                <!-- Category Card -->
                                <a href="browse.php?category=<?php echo urlencode($category['name']); ?>"
                                    class="group relative overflow-hidden rounded-xl aspect-[3/4] cursor-pointer ring-2 ring-[#392828] hover:ring-<?php echo $color; ?>/50 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-<?php echo $color; ?>/20">
                                    <div class="absolute inset-0 <?php echo $pattern; ?>"></div>
                                    <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-transparent">
                                    </div>
                                    <div class="absolute inset-0 flex flex-col justify-end p-6 z-10">
                                        <h3
                                            class="text-white text-xl font-bold leading-tight group-hover:text-<?php echo $color; ?> transition-colors mb-2">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </h3>
                                        <p class="text-gray-400 text-sm font-medium">
                                            <?php echo $category['equipment_count']; ?> Item
                                        </p>
                                    </div>
                                    <div
                                        class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <span class="material-symbols-outlined text-white/50 text-3xl">arrow_outward</span>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <!-- Featured Equipment Section -->
                    <div class="flex flex-col gap-6">
                        <div class="flex items-center justify-between px-2">
                            <h2 class="text-white text-2xl font-bold flex items-center gap-2">
                                <span class="material-symbols-outlined text-primary">new_releases</span>
                                Peralatan Unggulan
                            </h2>
                            <a class="text-gray-400 hover:text-primary text-sm font-medium flex items-center transition-colors"
                                href="browse.php">
                                Lihat Semua <span
                                    class="material-symbols-outlined text-sm ml-1">arrow_forward_ios</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php while ($equipment = $availableEquipment->fetch_assoc()): ?>
                                <!-- Equipment Card -->
                                <div
                                    class="bg-surface-dark border border-[#392828] rounded-xl overflow-hidden hover:border-primary/30 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-primary/10 group">
                                    <div class="relative h-48 overflow-hidden">
                                        <?php if ($equipment['image']): ?>
                                            <img src="<?php echo getFileUrl($equipment['image']); ?>"
                                                alt="<?php echo htmlspecialchars($equipment['name']); ?>"
                                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                        <?php else: ?>
                                            <div class="w-full h-full bg-surface-darker flex items-center justify-center">
                                                <span
                                                    class="material-symbols-outlined text-6xl text-gray-600">inventory_2</span>
                                            </div>
                                        <?php endif; ?>

                                        <span
                                            class="absolute top-3 right-3 px-3 py-1 bg-green-900/30 text-green-400 text-xs font-bold rounded-full border border-green-900/50">
                                            <?php echo $equipment['available_stock']; ?> Tersedia
                                        </span>
                                    </div>

                                    <div class="p-6">
                                        <div class="text-primary text-sm font-bold mb-2">
                                            <?php echo htmlspecialchars($equipment['category_name']); ?>
                                        </div>
                                        <h3 class="text-white text-xl font-bold mb-2 line-clamp-1">
                                            <?php echo htmlspecialchars($equipment['name']); ?>
                                        </h3>
                                        <p class="text-gray-400 text-sm mb-4">
                                            Kode: <?php echo htmlspecialchars($equipment['display_code']); ?>
                                        </p>

                                        <div class="flex items-center justify-between pt-4 border-t border-[#392828] mb-4">
                                            <div class="flex items-center gap-2 text-gray-400 text-sm">
                                                <span class="material-symbols-outlined text-lg">location_on</span>
                                                <span><?php echo htmlspecialchars($equipment['location']); ?></span>
                                            </div>
                                            <div class="text-primary font-bold text-sm">
                                                <span class="material-symbols-outlined text-sm">inventory</span>
                                                <?php echo $equipment['stock']; ?> Unit
                                            </div>
                                        </div>

                                        <a href="browse.php?id=<?php echo $equipment['id']; ?>"
                                            class="w-full flex items-center justify-center gap-2 rounded-lg bg-primary py-3 text-white text-sm font-bold shadow-[0_0_15px_rgba(242,13,13,0.3)] hover:bg-primary-dark hover:shadow-[0_0_25px_rgba(242,13,13,0.5)] transition-all">
                                            <span class="material-symbols-outlined">add_shopping_cart</span>
                                            <span>Pinjam Sekarang</span>
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <!-- Statistics Section -->
                    <div class="flex flex-col gap-6">
                        <h2 class="text-white text-2xl font-bold flex items-center gap-2 px-2">
                            <span class="material-symbols-outlined text-primary">analytics</span>
                            Statistik Anda
                        </h2>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div
                                class="bg-surface-dark border border-[#392828] p-6 rounded-xl hover:border-primary/30 transition-all group">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="size-12 rounded-full bg-primary/20 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-primary text-2xl">inventory_2</span>
                                    </div>
                                </div>
                                <div
                                    class="text-4xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo count($myBorrowings); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Total Peminjaman</div>
                            </div>

                            <div
                                class="bg-surface-dark border border-[#392828] p-6 rounded-xl hover:border-green-500/30 transition-all group">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="size-12 rounded-full bg-green-900/20 flex items-center justify-center">
                                        <span
                                            class="material-symbols-outlined text-green-500 text-2xl">check_circle</span>
                                    </div>
                                </div>
                                <div
                                    class="text-4xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo count($activeBorrowings); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Peminjaman Aktif</div>
                            </div>

                            <div
                                class="bg-surface-dark border border-[#392828] p-6 rounded-xl hover:border-yellow-500/30 transition-all group">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="size-12 rounded-full bg-yellow-900/20 flex items-center justify-center">
                                        <span class="material-symbols-outlined text-yellow-500 text-2xl">pending</span>
                                    </div>
                                </div>
                                <div
                                    class="text-4xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo count($pendingBorrowings); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Menunggu Approval</div>
                            </div>

                            <div
                                class="bg-surface-dark border border-[#392828] p-6 rounded-xl hover:border-blue-500/30 transition-all group">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="size-12 rounded-full bg-blue-900/20 flex items-center justify-center">
                                        <span
                                            class="material-symbols-outlined text-blue-500 text-2xl">report_problem</span>
                                    </div>
                                </div>
                                <div
                                    class="text-4xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo count($myComplaints); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Pengaduan Saya</div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>

            <!-- Footer -->
            <footer class="bg-surface-darker border-t border-[#392828] py-8 px-4 md:px-8 lg:px-12 mt-auto">
                <div class="max-w-[1200px] mx-auto text-center">
                    <div class="flex items-center justify-center gap-2 mb-4">
                        <span class="material-symbols-outlined text-primary text-2xl"
                            style="font-variation-settings: 'FILL' 1, 'wght' 700;">
                            local_fire_department
                        </span>
                        <h3 class="text-lg font-bold">Sarpras Corps</h3>
                    </div>
                    <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Sarpras Corps. All rights reserved.</p>
                </div>
            </footer>
        </div>
    </div>

    <script>


        // Fade in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in-up');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.grid').forEach(grid => {
            observer.observe(grid);
        });
    </script>
</body>

</html>
<?php $conn->close(); ?>