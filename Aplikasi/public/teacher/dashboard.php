<?php
/**
 * Teacher Dashboard - Sarpras IBI
 * Extended from User Dashboard
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';
require_once __DIR__ . '/../../src/models/Complaint.php';

// Ensure user is logged in
requireLogin();

// Ensure user has 'teacher' role
if (!isTeacher() && !isAdmin()) {
    header('Location: /SarprasONE/Aplikasi/public/login.php');
    exit;
}

$pageTitle = 'Dashboard Guru';
$borrowingModel = new Borrowing();
$complaintModel = new Complaint();

$user_id = getCurrentUserId();
$user_name = $_SESSION['full_name'] ?? 'Guru';

// Create MySQLi connection for custom queries
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset(DB_CHARSET);

// Fetch teacher's borrowings
$myBorrowings = $borrowingModel->getByUser($user_id);
$myComplaints = $complaintModel->getByUser($user_id);

// Count by status
$activeBorrowings = array_filter($myBorrowings, function ($b) {
    return in_array($b['status'], ['approved', 'active']);
});
$pendingBorrowings = array_filter($myBorrowings, function ($b) {
    return $b['status'] === 'pending';
});

// Calculate "Barang Habis Pakai / Used Items" if applicable?
// User asked for "barang bekas pakai". Literal translation is "Used Goods" or "Second-hand goods".
// However, in school context, it might mean "Barang Habis Pakai" (Consumables) or "Barang Rusak" (Damaged Goods) or simply items they have borrowed that are now 'used'.
// Given the context of "Dashboard Teacher has 'barang bekas pakai'", I will assume they want a section showing items they have previously used/borrowed (History), OR a specific category of items available for teachers.
// Let's implement a "Riwayat Peminjaman Selesai" (Returned Items) section as "Barang Bekas Pakai" (Items used by me).
// OR, if "Barang Bekas Pakai" refers to a specific stock category (e.g. Scrapped Equipment available for parts?), that would be different.
// I will assume "History of Used Items" for now.
$returnedBorrowings = array_filter($myBorrowings, function ($b) {
    return $b['status'] === 'returned';
});

// Fetch categories
$categoriesQuery = $conn->query("SELECT c.*, COUNT(e.id) as equipment_count FROM categories c LEFT JOIN equipment e ON c.id = e.category_id GROUP BY c.id ORDER BY c.name ASC");

// Category icon mapping
$categoryIcons = [
    'Alat Laboratorium' => 'science',
    'Perangkat TIK' => 'computer',
    'Alat Olahraga' => 'sports_soccer',
    'Buku dan Referensi' => 'menu_book',
    'Furniture' => 'chair',
    'Perlengkapan Ruang' => 'meeting_room',
    'Alat Musik' => 'music_note'
];

// Fetch available equipment (Standard)
$availableEquipment = $conn->query("
    SELECT e.*, c.name as category_name,
    (e.stock - COALESCE((SELECT SUM(b.quantity) FROM borrowings b WHERE b.equipment_id = e.id AND b.status IN ('approved', 'active')), 0)) as available_stock
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    WHERE e.current_condition = 'baik' AND e.stock > 0
    ORDER BY e.created_at DESC LIMIT 6
");

?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>
        <?php echo $pageTitle; ?> - Sarpras IBI
    </title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: { "primary": "#ff7300", "primary-hover": "#e66800", "background-light": "#f8f7f5", "background-dark": "#23180f" },
                    fontFamily: { "display": ["Manrope", "sans-serif"] },
                    boxShadow: { 'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)', 'hover': '0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1)' }
                },
            },
        }
    </script>
</head>

<body class="bg-background-light font-display text-[#181410] antialiased">
    <div class="relative flex h-auto min-h-screen w-full flex-col overflow-x-hidden">

        <!-- Navbar -->
        <header
            class="sticky top-0 z-50 flex items-center justify-between border-b border-[#e7e0da] bg-white px-6 py-3 lg:px-10">
            <div class="flex items-center gap-4">
                <div class="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <span class="material-symbols-outlined text-3xl">school</span>
                </div>
                <h2 class="text-xl font-bold tracking-tight">Portal Guru</h2>
            </div>
            <div class="hidden md:flex flex-1 justify-center gap-8">
                <nav class="flex items-center gap-9">
                    <a class="text-primary font-bold border-b-2 border-primary pb-0.5" href="dashboard.php">Beranda</a>
                    <a class="text-gray-500 font-medium hover:text-primary transition-colors"
                        href="../user/browse.php">Cari Sarpras</a>
                    <a class="text-gray-500 font-medium hover:text-primary transition-colors"
                        href="../user/borrowings.php">Riwayat Peminjaman</a>
                    <a class="text-gray-500 font-medium hover:text-primary transition-colors"
                        href="../user/complaints.php">Pengaduan</a>
                </nav>
            </div>
            <div class="flex items-center gap-4">
                <span class="hidden md:block text-sm font-bold text-gray-700">Halo,
                    <?php echo htmlspecialchars($user_name); ?>
                </span>
                <a href="/SarprasONE/Aplikasi/public/logout.php"
                    class="flex size-10 items-center justify-center rounded-full bg-red-50 text-red-600 hover:bg-red-100"><span
                        class="material-symbols-outlined">logout</span></a>
            </div>
        </header>

        <main class="flex flex-col items-center">

            <!-- Welcome Hero -->
            <div class="w-full max-w-[1280px] p-4 lg:p-8">
                <div class="relative flex min-h-[300px] flex-col gap-6 overflow-hidden rounded-2xl bg-cover bg-center p-8 md:p-12 justify-center"
                    style='background-image: linear-gradient(135deg, rgba(82, 107, 255, 0.9) 0%, rgba(30, 30, 30, 0.8) 100%), url("https://images.unsplash.com/photo-1544717305-2782549b5136?w=1920");'>
                    <div class="z-10 text-white max-w-2xl">
                        <h1 class="text-3xl md:text-5xl font-black mb-4">Selamat Datang, Bapak/Ibu Guru</h1>
                        <p class="text-white/90 text-lg">Kelola peminjaman alat peraga dan fasilitas kelas dengan mudah.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Stats & Quick Actions -->
            <div class="w-full max-w-[1100px] px-6 py-4 grid grid-cols-1 md:grid-co ls-3 gap-6">
                <!-- Active Borrowings -->
                <div
                    class="bg-white p-6 rounded-xl border border-gray-100 shadow-soft flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Sedang Dipinjam</p>
                        <h3 class="text-3xl font-bold text-primary mt-1">
                            <?php echo count($activeBorrowings); ?>
                        </h3>
                        <p class="text-xs text-gray-400 mt-2">Alat/Fasilitas Aktif</p>
                    </div>
                    <div class="bg-orange-50 p-3 rounded-full text-primary">
                        <span class="material-symbols-outlined">inventory_2</span>
                    </div>
                </div>

                <!-- Pending -->
                <div
                    class="bg-white p-6 rounded-xl border border-gray-100 shadow-soft flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Menunggu Persetujuan</p>
                        <h3 class="text-3xl font-bold text-yellow-500 mt-1">
                            <?php echo count($pendingBorrowings); ?>
                        </h3>
                        <p class="text-xs text-gray-400 mt-2">Permintaan Pengajuan</p>
                    </div>
                    <div class="bg-yellow-50 p-3 rounded-full text-yellow-600">
                        <span class="material-symbols-outlined">pending_actions</span>
                    </div>
                </div>

                <!-- Complaint/Report Damage (Quick Action) -->
                <a href="../user/complaints.php"
                    class="bg-white p-6 rounded-xl border border-gray-100 shadow-soft flex items-center justify-between hover:border-red-200 hover:shadow-lg transition-all group cursor-pointer">
                    <div>
                        <p class="text-gray-500 text-sm font-medium group-hover:text-red-600 transition-colors">Ada
                            Kerusakan?</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-1 group-hover:text-red-600 transition-colors">
                            Lapor
                        </h3>
                        <p class="text-xs text-gray-400 mt-2">Buat Pengaduan Baru</p>
                    </div>
                    <div class="bg-red-50 p-3 rounded-full text-red-600 group-hover:bg-red-100 transition-colors">
                        <span class="material-symbols-outlined">report_problem</span>
                    </div>
                </a>

                <!-- Scrap/Afkir Items (New Feature) -->
                <a href="scrap.php"
                    class="bg-white p-6 rounded-xl border border-gray-100 shadow-soft flex items-center justify-between hover:border-red-200 hover:shadow-lg transition-all group cursor-pointer">
                    <div>
                        <p class="text-gray-500 text-sm font-medium group-hover:text-red-600 transition-colors">Barang
                            Bekas / Afkir</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-1 group-hover:text-red-600 transition-colors">
                            Cari
                        </h3>
                        <p class="text-xs text-gray-400 mt-2">Gunakan Barang Rusak</p>
                    </div>
                    <div
                        class="bg-gray-50 p-3 rounded-full text-gray-600 group-hover:bg-red-50 group-hover:text-red-600 transition-colors">
                        <span class="material-symbols-outlined">recycling</span>
                    </div>
                </a>
            </div>

            <!-- Barang Bekas Pakai (Riwayat) Section -->
            <div class="w-full max-w-[1100px] px-6 py-8">
                <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600">history_edu</span>
                    Barang Bekas Pakai (Riwayat Anda)
                </h2>

                <?php if (empty($returnedBorrowings)): ?>
                    <div class="p-8 text-center bg-gray-50 rounded-xl border border-gray-100 border-dashed">
                        <p class="text-gray-500">Belum ada barang yang selesai Anda gunakan.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php
                        // Show last 4 returned items
                        $scount = 0;
                        foreach ($returnedBorrowings as $rb):
                            if ($scount++ >= 4)
                                break;
                            ?>
                            <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm flex gap-4 items-center">
                                <div class="size-12 bg-gray-100 rounded-lg flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-gray-400">check_circle</span>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900 line-clamp-1">
                                        <?php echo htmlspecialchars($rb['equipment_name']); ?>
                                    </h4>
                                    <p class="text-xs text-gray-500">Dikembalikan:
                                        <?php echo date('d M Y', strtotime($rb['actual_return_date'])); ?>
                                    </p>
                                    <div
                                        class="mt-1 inline-block bg-green-50 text-green-700 text-[10px] font-bold px-2 py-0.5 rounded border border-green-100">
                                        Selesai Digunakan
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Categories -->
            <div class="w-full max-w-[1100px] px-6 py-8">
                <h2 class="text-[#181410] text-[22px] font-bold leading-tight tracking-[-0.015em] pb-6">Kategori
                    Fasilitas</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <?php
                    $categoriesQuery->data_seek(0); // Reset pointer
                    while ($category = $categoriesQuery->fetch_assoc()):
                        $icon = $categoryIcons[$category['name']] ?? 'category';
                        ?>
                        <a class="group flex flex-col items-center justify-center gap-4 rounded-xl border border-gray-100 bg-white p-6 shadow-soft transition-all duration-300 hover:-translate-y-1 hover:border-primary/30 hover:shadow-hover"
                            href="../user/browse.php?category=<?php echo urlencode($category['name']); ?>">
                            <div
                                class="flex size-16 items-center justify-center rounded-full bg-orange-50 text-primary group-hover:bg-primary group-hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-[32px]">
                                    <?php echo $icon; ?>
                                </span>
                            </div>
                            <div class="text-center">
                                <span class="text-base font-bold text-[#181410] group-hover:text-primary transition-colors">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </span>
                                <div class="text-xs text-gray-500 mt-1">
                                    <?php echo $category['equipment_count']; ?> Item
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>

        </main>
    </div>
</body>

</html>
<?php $conn->close(); ?>