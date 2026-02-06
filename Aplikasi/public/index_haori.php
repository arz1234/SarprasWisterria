<?php
require_once '../src/config/database.php';

// Fetch active hero images
$heroQuery = "SELECT * FROM hero_images WHERE is_active = 1 ORDER BY display_order ASC";
$heroResult = $conn->query($heroQuery);
$heroImages = [];
if ($heroResult) {
    while ($row = $heroResult->fetch_assoc()) {
        $heroImages[] = $row;
    }
}

// Fetch featured equipment
$featuredQuery = "
    SELECT e.*, c.name as category_name, fe.display_order
    FROM featured_equipment fe
    JOIN equipment e ON fe.equipment_id = e.id
    JOIN categories c ON e.category_id = c.id
    WHERE fe.is_active = 1
    ORDER BY fe.display_order ASC
    LIMIT 6
";
$featuredResult = $conn->query($featuredQuery);
$featuredEquipment = [];
if ($featuredResult) {
    while ($row = $featuredResult->fetch_assoc()) {
        $featuredEquipment[] = $row;
    }
}

// Fetch statistics
$statsQuery = "
    SELECT 
        (SELECT COUNT(*) FROM equipment) as total_equipment,
        (SELECT COUNT(*) FROM borrowings WHERE status = 'approved' OR status = 'active') as active_borrowings,
        (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users,
        (SELECT COUNT(*) FROM equipment WHERE current_condition = 'baik') as good_condition
";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sarpras Corps - Portal Manajemen Sarana & Prasarana</title>
    <meta name="description"
        content="Sistem manajemen sarana dan prasarana sekolah yang modern dan efisien dengan desain terinspirasi dari Demon Slayer">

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
                transform: translateY(-20px);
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
                        <a class="text-white hover:text-primary transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:scale-x-0 after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                            href="#home">Beranda</a>
                        <a class="text-gray-400 hover:text-white transition-colors text-sm font-medium leading-normal"
                            href="#categories">Kategori</a>
                        <a class="text-gray-400 hover:text-white transition-colors text-sm font-medium leading-normal"
                            href="#equipment">Peralatan</a>
                        <a class="text-gray-400 hover:text-white transition-colors text-sm font-medium leading-normal"
                            href="#stats">Statistik</a>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <a href="login.php"
                        class="px-6 py-2 bg-surface-darker border border-[#392828] text-gray-300 text-sm font-bold rounded-lg hover:bg-[#392828] hover:text-white hover:border-gray-500 transition-all">
                        Login
                    </a>
                    <a href="register.php"
                        class="px-6 py-2 bg-primary text-white text-sm font-bold rounded-lg transition-all hover:bg-primary-dark shadow-[0_0_15px_rgba(242,13,13,0.5)] hover:shadow-[0_0_25px_rgba(242,13,13,0.7)]">
                        Daftar
                    </a>
                </div>
            </header>

            <main class="flex-1">
                <!-- Hero Section -->
                <section id="home" class="relative overflow-hidden min-h-[600px] flex items-center">
                    <!-- Decorative gradient overlay -->
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-black via-black/80 to-transparent z-10 pointer-events-none">
                    </div>

                    <!-- Hero Image -->
                    <div class="absolute inset-0 z-0">
                        <?php if (!empty($heroImages)): ?>
                            <img src="<?php echo htmlspecialchars($heroImages[0]['image_path']); ?>" alt="Hero Background"
                                class="w-full h-full object-cover">
                        <?php else: ?>
                            <img src="https://images.unsplash.com/photo-1497366216548-37526070297c?w=1920"
                                alt="Default Hero" class="w-full h-full object-cover">
                        <?php endif; ?>
                    </div>

                    <!-- Content Container -->
                    <div class="relative z-20 container mx-auto px-6 md:px-12 py-20">
                        <div class="max-w-3xl fade-in-up">
                            <div
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-primary/20 border border-primary/30 backdrop-blur-sm mb-6">
                                <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                                <span class="text-primary text-sm font-bold uppercase tracking-wider">Sistem
                                    Terpadu</span>
                            </div>

                            <h1
                                class="text-5xl md:text-7xl font-black leading-tight tracking-[-0.033em] drop-shadow-lg mb-6">
                                Selamat Datang di<br />
                                <span
                                    class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-orange-500">Sarpras
                                    Corps</span>
                            </h1>

                            <p class="text-gray-300 text-lg md:text-xl leading-relaxed mb-8 drop-shadow-md">
                                Sistem manajemen sarana dan prasarana sekolah yang modern, efisien, dan mudah digunakan.
                                Kelola inventaris dengan lebih terorganisir.
                            </p>

                            <div class="flex flex-wrap gap-4">
                                <a href="register.php"
                                    class="group/btn relative flex min-w-[160px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-12 px-6 bg-primary text-white text-base font-bold tracking-wide transition-all hover:bg-primary-dark shadow-[0_0_15px_rgba(242,13,13,0.5)] hover:shadow-[0_0_25px_rgba(242,13,13,0.7)]">
                                    <span
                                        class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></span>
                                    <span class="material-symbols-outlined mr-2">person_add</span>
                                    <span>Mulai Sekarang</span>
                                </a>
                                <a href="#equipment"
                                    class="flex min-w-[160px] cursor-pointer items-center justify-center rounded-lg h-12 px-6 bg-surface-darker border border-[#392828] text-gray-300 text-base font-bold tracking-wide hover:bg-[#392828] hover:text-white hover:border-gray-500 transition-all">
                                    <span class="material-symbols-outlined mr-2">explore</span>
                                    <span>Jelajahi</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Categories Section with Haori Patterns -->
                <section id="categories" class="py-16 px-4 md:px-8 lg:px-12">
                    <div class="max-w-[1200px] mx-auto">
                        <div class="text-center mb-12 fade-in-up">
                            <h2 class="text-4xl md:text-5xl font-bold mb-4 flex items-center justify-center gap-3">
                                <span class="material-symbols-outlined text-primary text-5xl">category</span>
                                Kategori Haori
                            </h2>
                            <p class="text-gray-400 text-lg">Pilih kategori peralatan yang Anda butuhkan</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                            <!-- Tanjiro Card - General Supplies -->
                            <div
                                class="group relative overflow-hidden rounded-xl aspect-[3/4] cursor-pointer ring-2 ring-[#392828] hover:ring-green-500/50 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-green-500/20">
                                <div class="absolute inset-0 pattern-tanjiro"></div>
                                <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-transparent">
                                </div>
                                <div class="absolute inset-0 flex flex-col justify-end p-6 z-10">
                                    <div
                                        class="size-14 rounded-full bg-surface-darker/80 backdrop-blur flex items-center justify-center mb-4 border-2 border-[#392828] group-hover:border-green-500 transition-colors">
                                        <span
                                            class="material-symbols-outlined text-green-500 text-3xl">inventory_2</span>
                                    </div>
                                    <h3
                                        class="text-white text-2xl font-bold leading-tight group-hover:text-green-400 transition-colors mb-2">
                                        Perlengkapan Umum</h3>
                                    <p class="text-gray-400 text-sm font-medium">124 Item Tersedia</p>
                                </div>
                                <div
                                    class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="material-symbols-outlined text-white/50 text-3xl">arrow_outward</span>
                                </div>
                            </div>

                            <!-- Zenitsu Card - Electronics -->
                            <div
                                class="group relative overflow-hidden rounded-xl aspect-[3/4] cursor-pointer ring-2 ring-[#392828] hover:ring-secondary/50 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-secondary/20">
                                <div class="absolute inset-0 pattern-zenitsu"></div>
                                <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-transparent">
                                </div>
                                <div class="absolute inset-0 flex flex-col justify-end p-6 z-10">
                                    <div
                                        class="size-14 rounded-full bg-surface-darker/80 backdrop-blur flex items-center justify-center mb-4 border-2 border-[#392828] group-hover:border-secondary transition-colors">
                                        <span class="material-symbols-outlined text-secondary text-3xl">bolt</span>
                                    </div>
                                    <h3
                                        class="text-white text-2xl font-bold leading-tight group-hover:text-secondary transition-colors mb-2">
                                        Elektronik</h3>
                                    <p class="text-gray-400 text-sm font-medium">42 Item Tersedia</p>
                                </div>
                                <div
                                    class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="material-symbols-outlined text-white/50 text-3xl">arrow_outward</span>
                                </div>
                            </div>

                            <!-- Giyu Card - Cleaning Tools -->
                            <div
                                class="group relative overflow-hidden rounded-xl aspect-[3/4] cursor-pointer ring-2 ring-[#392828] hover:ring-red-400/50 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-red-400/20">
                                <div class="absolute inset-0 pattern-giyu"></div>
                                <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-transparent">
                                </div>
                                <div class="absolute inset-0 flex flex-col justify-end p-6 z-10">
                                    <div
                                        class="size-14 rounded-full bg-surface-darker/80 backdrop-blur flex items-center justify-center mb-4 border-2 border-[#392828] group-hover:border-red-400 transition-colors">
                                        <span
                                            class="material-symbols-outlined text-red-400 text-3xl">cleaning_services</span>
                                    </div>
                                    <h3
                                        class="text-white text-2xl font-bold leading-tight group-hover:text-red-300 transition-colors mb-2">
                                        Alat Kebersihan</h3>
                                    <p class="text-gray-400 text-sm font-medium">38 Item Tersedia</p>
                                </div>
                                <div
                                    class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="material-symbols-outlined text-white/50 text-3xl">arrow_outward</span>
                                </div>
                            </div>

                            <!-- Nezuko Card - Sports Equipment -->
                            <div
                                class="group relative overflow-hidden rounded-xl aspect-[3/4] cursor-pointer ring-2 ring-[#392828] hover:ring-pink-400/50 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-pink-400/20">
                                <div class="absolute inset-0 pattern-nezuko"></div>
                                <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-transparent">
                                </div>
                                <div class="absolute inset-0 flex flex-col justify-end p-6 z-10">
                                    <div
                                        class="size-14 rounded-full bg-surface-darker/80 backdrop-blur flex items-center justify-center mb-4 border-2 border-[#392828] group-hover:border-pink-400 transition-colors">
                                        <span
                                            class="material-symbols-outlined text-pink-400 text-3xl">sports_soccer</span>
                                    </div>
                                    <h3
                                        class="text-white text-2xl font-bold leading-tight group-hover:text-pink-300 transition-colors mb-2">
                                        Peralatan Olahraga</h3>
                                    <p class="text-gray-400 text-sm font-medium">56 Item Tersedia</p>
                                </div>
                                <div
                                    class="absolute top-4 right-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="material-symbols-outlined text-white/50 text-3xl">arrow_outward</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Featured Equipment Section -->
                <section id="equipment" class="py-16 px-4 md:px-8 lg:px-12 bg-surface-dark/30">
                    <div class="max-w-[1200px] mx-auto">
                        <div class="text-center mb-12">
                            <h2 class="text-4xl md:text-5xl font-bold mb-4 flex items-center justify-center gap-3">
                                <span class="material-symbols-outlined text-primary text-5xl">new_releases</span>
                                Peralatan Unggulan
                            </h2>
                            <p class="text-gray-400 text-lg">Koleksi peralatan terbaru dan terpopuler</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php if (!empty($featuredEquipment)): ?>
                                <?php foreach ($featuredEquipment as $equipment): ?>
                                    <div
                                        class="bg-surface-dark border border-[#392828] rounded-xl overflow-hidden hover:border-primary/30 transition-all hover:-translate-y-2 hover:shadow-2xl hover:shadow-primary/10 group">
                                        <div class="relative h-48 overflow-hidden">
                                            <?php if ($equipment['image']): ?>
                                                <img src="<?php echo htmlspecialchars($equipment['image']); ?>"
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
                                                <?php
                                                $conditionLabels = [
                                                    'baik' => 'Tersedia',
                                                    'rusak_ringan' => 'Rusak Ringan',
                                                    'rusak_berat' => 'Rusak Berat',
                                                    'maintenance' => 'Maintenance',
                                                    'hilang' => 'Hilang'
                                                ];
                                                echo $conditionLabels[$equipment['current_condition']] ?? 'Unknown';
                                                ?>
                                            </span>
                                        </div>

                                        <div class="p-6">
                                            <div class="text-primary text-sm font-bold mb-2">
                                                <?php echo htmlspecialchars($equipment['category_name']); ?>
                                            </div>
                                            <h3 class="text-white text-xl font-bold mb-2">
                                                <?php echo htmlspecialchars($equipment['name']); ?>
                                            </h3>
                                            <p class="text-gray-400 text-sm mb-4">
                                                Kode:
                                                <?php echo htmlspecialchars($equipment['code']); ?>
                                            </p>

                                            <div class="flex items-center justify-between pt-4 border-t border-[#392828]">
                                                <div class="flex items-center gap-2 text-gray-400 text-sm">
                                                    <span class="material-symbols-outlined text-lg">location_on</span>
                                                    <span>
                                                        <?php echo htmlspecialchars($equipment['location']); ?>
                                                    </span>
                                                </div>
                                                <div class="text-primary font-bold">
                                                    <span class="material-symbols-outlined text-sm">inventory</span>
                                                    <?php echo $equipment['stock']; ?> Unit
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <!-- Placeholder cards -->
                                <?php for ($i = 0; $i < 6; $i++): ?>
                                    <div class="bg-surface-dark border border-[#392828] rounded-xl overflow-hidden">
                                        <div class="h-48 bg-surface-darker flex items-center justify-center">
                                            <span class="material-symbols-outlined text-6xl text-gray-600">inventory_2</span>
                                        </div>
                                        <div class="p-6">
                                            <div class="text-primary text-sm font-bold mb-2">Kategori</div>
                                            <h3 class="text-white text-xl font-bold mb-2">Peralatan
                                                <?php echo $i + 1; ?>
                                            </h3>
                                            <p class="text-gray-400 text-sm mb-4">Kode: EQ-00
                                                <?php echo $i + 1; ?>
                                            </p>
                                            <div class="flex items-center justify-between pt-4 border-t border-[#392828]">
                                                <div class="text-gray-400 text-sm">Lokasi</div>
                                                <div class="text-primary font-bold">10 Unit</div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </div>

                        <div class="text-center mt-12">
                            <a href="user/browse.php"
                                class="inline-flex items-center gap-2 px-8 py-3 bg-primary text-white font-bold rounded-lg hover:bg-primary-dark transition-all shadow-[0_0_15px_rgba(242,13,13,0.5)] hover:shadow-[0_0_25px_rgba(242,13,13,0.7)]">
                                <span>Lihat Semua Peralatan</span>
                                <span class="material-symbols-outlined">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </section>

                <!-- Statistics Section -->
                <section id="stats" class="py-16 px-4 md:px-8 lg:px-12">
                    <div class="max-w-[1200px] mx-auto">
                        <div class="text-center mb-12">
                            <h2 class="text-4xl md:text-5xl font-bold mb-4">Statistik Sistem</h2>
                            <p class="text-gray-400 text-lg">Data real-time sistem manajemen kami</p>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
                            <div
                                class="bg-surface-dark border border-[#392828] p-8 rounded-xl text-center hover:border-primary/30 transition-all group">
                                <div
                                    class="text-5xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo number_format($stats['total_equipment'] ?? 0); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Total Peralatan</div>
                            </div>

                            <div
                                class="bg-surface-dark border border-[#392828] p-8 rounded-xl text-center hover:border-primary/30 transition-all group">
                                <div
                                    class="text-5xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo number_format($stats['active_borrowings'] ?? 0); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Peminjaman Aktif</div>
                            </div>

                            <div
                                class="bg-surface-dark border border-[#392828] p-8 rounded-xl text-center hover:border-primary/30 transition-all group">
                                <div
                                    class="text-5xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo number_format($stats['total_users'] ?? 0); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Pengguna Terdaftar</div>
                            </div>

                            <div
                                class="bg-surface-dark border border-[#392828] p-8 rounded-xl text-center hover:border-primary/30 transition-all group">
                                <div
                                    class="text-5xl font-black text-white mb-2 group-hover:scale-110 transition-transform">
                                    <?php echo number_format($stats['good_condition'] ?? 0); ?>
                                </div>
                                <div class="text-gray-400 text-sm uppercase tracking-wider">Kondisi Baik</div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- CTA Section -->
                <section class="py-20 px-4 md:px-8 lg:px-12 bg-surface-dark/30">
                    <div class="max-w-[800px] mx-auto text-center">
                        <h2 class="text-4xl md:text-5xl font-bold mb-6">Siap Bergabung?</h2>
                        <p class="text-gray-400 text-lg mb-8">
                            Mulai kelola sarana dan prasarana sekolah Anda dengan sistem yang modern dan efisien
                        </p>

                        <div class="flex flex-wrap gap-4 justify-center">
                            <a href="register.php"
                                class="group/btn relative flex min-w-[180px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-14 px-8 bg-primary text-white text-lg font-bold tracking-wide transition-all hover:bg-primary-dark shadow-[0_0_15px_rgba(242,13,13,0.5)] hover:shadow-[0_0_25px_rgba(242,13,13,0.7)]">
                                <span
                                    class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover/btn:animate-[shimmer_1.5s_infinite]"></span>
                                <span>Daftar Sekarang</span>
                            </a>
                            <a href="login.php"
                                class="flex min-w-[180px] cursor-pointer items-center justify-center rounded-lg h-14 px-8 bg-surface-darker border-2 border-[#392828] text-gray-300 text-lg font-bold tracking-wide hover:bg-[#392828] hover:text-white hover:border-gray-500 transition-all">
                                <span>Login</span>
                            </a>
                        </div>
                    </div>
                </section>
            </main>

            <!-- Footer -->
            <footer class="bg-surface-darker border-t border-[#392828] py-12 px-4 md:px-8 lg:px-12">
                <div class="max-w-[1200px] mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                        <div>
                            <div class="flex items-center gap-2 mb-4">
                                <span class="material-symbols-outlined text-primary text-3xl"
                                    style="font-variation-settings: 'FILL' 1, 'wght' 700;">
                                    local_fire_department
                                </span>
                                <h3 class="text-xl font-bold">Sarpras Corps</h3>
                            </div>
                            <p class="text-gray-400 text-sm">
                                Sistem manajemen sarana dan prasarana sekolah yang modern dan efisien.
                            </p>
                        </div>

                        <div>
                            <h4 class="font-bold mb-4">Quick Links</h4>
                            <div class="space-y-2">
                                <a href="#home"
                                    class="block text-gray-400 hover:text-primary transition-colors text-sm">Beranda</a>
                                <a href="#categories"
                                    class="block text-gray-400 hover:text-primary transition-colors text-sm">Kategori</a>
                                <a href="#equipment"
                                    class="block text-gray-400 hover:text-primary transition-colors text-sm">Peralatan</a>
                                <a href="#stats"
                                    class="block text-gray-400 hover:text-primary transition-colors text-sm">Statistik</a>
                            </div>
                        </div>

                        <div>
                            <h4 class="font-bold mb-4">Akun</h4>
                            <div class="space-y-2">
                                <a href="login.php"
                                    class="block text-gray-400 hover:text-primary transition-colors text-sm">Login</a>
                                <a href="register.php"
                                    class="block text-gray-400 hover:text-primary transition-colors text-sm">Daftar</a>
                            </div>
                        </div>

                        <div>
                            <h4 class="font-bold mb-4">Kontak</h4>
                            <div class="space-y-2 text-sm text-gray-400">
                                <p class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-lg">email</span>
                                    info@sarpras.sch.id
                                </p>
                                <p class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-lg">phone</span>
                                    (021) 1234-5678
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-8 border-t border-[#392828] text-center text-gray-500 text-sm">
                        <p>&copy;
                            <?php echo date('Y'); ?> Sarpras Corps. All rights reserved.
                        </p>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script>
        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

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

        document.querySelectorAll('section').forEach(section => {
            observer.observe(section);
        });
    </script>
</body>

</html>