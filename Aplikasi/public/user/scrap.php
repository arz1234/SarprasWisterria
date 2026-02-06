<?php
/**
 * Scrap/Used Equipment for Teachers
 * Sarpras IBI
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';

requireLogin();

// Ensure teacher role
if (!isTeacher() && !isAdmin()) {
    header('Location: /SarprasONE/Aplikasi/public/login.php');
    exit;
}

$pageTitle = 'Barang Bekas / Afkir';
$borrowingModel = new Borrowing();
$user_id = getCurrentUserId();
$user_name = $_SESSION['full_name'];

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset(DB_CHARSET);

// Handle Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['equipment_id'])) {
    $equipment_id = $_POST['equipment_id'];
    $reason = $_POST['reason'] ?? 'Penggunaan barang bekas untuk praktek/kegiatan';

    // Create specific borrowing for scrap
    // Start date = now, End date = +7 days (default)
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+7 days'));

    $data = [
        'user_id' => $user_id,
        'equipment_id' => $equipment_id,
        'quantity' => 1,
        'borrow_date' => $startDate,
        'return_date' => $endDate,
        'purpose' => "PENGGUNAAN BARANG BEKAS: " . $reason,
        'status' => 'pending'
    ];

    // Manual insert since Borrowing model might have business logic for 'good' items
    $stmt = $conn->prepare("INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, return_date, purpose, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssss", $data['user_id'], $data['equipment_id'], $data['quantity'], $data['borrow_date'], $data['return_date'], $data['purpose'], $data['status']);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Pengajuan penggunaan barang bekas berhasil dikirim.';
    } else {
        $_SESSION['error'] = 'Gagal mengajukan: ' . $conn->error;
    }

    header('Location: scrap.php');
    exit;
}

// Fetch Scrap Items (Rusak Berat / Rusak Ringan)
// Filters: Condition is 'rusak_ringan' or 'rusak_berat' AND stock > 0
$query = "
    SELECT e.*, c.name as category_name
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    WHERE e.current_condition IN ('rusak_ringan', 'rusak_berat') 
    AND e.stock > 0
    ORDER BY e.updated_at DESC
";
$scrapItems = $conn->query($query);
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras Corps</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Material Symbols -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet">

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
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
                        "giyu-red": "#5a1e28",
                        "giyu-green": "#3d5a38",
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
</head>

<body class="font-display bg-background-dark text-white antialiased overflow-x-hidden">
    <!-- Background Pattern Layer -->
    <div class="fixed inset-0 pointer-events-none z-0 bg-seigaiha opacity-100"></div>

    <div class="relative z-10 flex h-full flex-col min-h-screen">
        <!-- Navbar -->
        <header
            class="flex items-center justify-between whitespace-nowrap border-b border-solid border-b-[#392828] bg-surface-dark/95 backdrop-blur-md px-6 py-4 sticky top-0 z-50">
            <div class="flex items-center gap-4">
                <a href="dashboard.php"
                    class="flex size-10 items-center justify-center rounded-lg bg-[#392828] text-gray-400 hover:bg-primary hover:text-white transition-all">
                    <span class="material-symbols-outlined text-2xl">arrow_back</span>
                </a>
                <div class="flex flex-col">
                    <h2 class="text-xl font-bold text-white leading-tight">Barang Bekas (Afkir)</h2>
                    <p class="text-xs text-primary font-bold">Portal Guru</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <span
                    class="hidden md:block text-sm font-bold text-white"><?php echo htmlspecialchars($user_name); ?></span>
            </div>
        </header>

        <main class="flex-1 flex justify-center py-6 px-4 md:px-8">
            <div class="w-full max-w-[1200px]">

                <!-- Info Banner -->
                <div
                    class="bg-surface-dark border border-red-900/50 rounded-xl p-6 mb-8 flex gap-4 items-start relative overflow-hidden group">
                    <div class="absolute inset-0 bg-gradient-to-r from-red-900/20 to-transparent"></div>
                    <div
                        class="bg-red-900/30 p-3 rounded-lg text-red-400 shrink-0 relative z-10 border border-red-500/20">
                        <span class="material-symbols-outlined text-3xl">recycling</span>
                    </div>
                    <div class="relative z-10">
                        <h3 class="font-bold text-white text-lg flex items-center gap-2">
                            Pemanfaatan Barang Bekas & Afkir
                            <span
                                class="px-2 py-0.5 rounded text-[10px] bg-red-600/20 text-red-500 border border-red-600/30">Limited
                                Access</span>
                        </h3>
                        <p class="text-gray-400 mt-2 leading-relaxed text-sm">
                            Halaman ini memuat daftar barang dengan kondisi <strong class="text-red-400">Rusak
                                Ringan</strong> atau <strong class="text-red-400">Rusak Berat</strong>.
                            Guru dapat mengajukan penggunaan untuk:
                        </p>
                        <ul class="list-disc list-inside mt-2 text-gray-400 text-sm ml-2 space-y-1">
                            <li>Kanibalisme sparepart (perbaikan alat lain)</li>
                            <li>Bahan praktek bongkar pasang siswa</li>
                            <li>Proyek daur ulang / kreativitas</li>
                        </ul>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div
                        class="mb-6 bg-green-900/30 border border-green-500/50 text-green-200 px-4 py-3 rounded-lg flex items-center gap-2">
                        <span class="material-symbols-outlined">check_circle</span>
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if ($scrapItems->num_rows === 0): ?>
                    <div class="text-center py-12 bg-surface-dark rounded-xl border border-[#392828]">
                        <span class="material-symbols-outlined text-gray-600 text-6xl mb-4">inventory_2</span>
                        <h3 class="text-xl font-bold text-white">Tidak Ada Barang Bekas</h3>
                        <p class="text-gray-500 mt-2">Saat ini tidak ada barang dengan kondisi rusak/afkir yang tersedia.
                        </p>
                        <a href="dashboard.php" class="inline-block mt-6 text-primary font-bold hover:underline">Kembali ke
                            Dashboard</a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php while ($item = $scrapItems->fetch_assoc()): ?>
                            <div
                                class="bg-surface-dark rounded-xl border border-[#392828] overflow-hidden hover:border-red-500/50 hover:shadow-lg hover:shadow-red-900/20 transition-all group relative flex flex-col h-full">
                                <!-- Status Badge -->
                                <div
                                    class="absolute top-3 right-3 z-20 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide border backdrop-blur-md
                                    <?php echo $item['current_condition'] === 'rusak berat' ? 'bg-red-900/80 text-white border-red-500' : 'bg-yellow-900/80 text-yellow-200 border-yellow-500'; ?>">
                                    <?php echo str_replace('_', ' ', $item['current_condition']); ?>
                                </div>

                                <div class="relative h-48 overflow-hidden bg-black">
                                    <?php if ($item['image']): ?>
                                        <img src="/SarprasONE/Aplikasi/public/uploads/equipment/<?php echo $item['image']; ?>"
                                            class="w-full h-full object-cover opacity-80 group-hover:opacity-100 transition-opacity">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center bg-surface-darker">
                                            <span class="material-symbols-outlined text-5xl text-gray-700">broken_image</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="absolute inset-0 bg-gradient-to-t from-surface-dark to-transparent"></div>
                                </div>

                                <div class="p-5 flex-1 flex flex-col">
                                    <div class="text-xs text-red-400 font-bold uppercase mb-1">
                                        <?php echo htmlspecialchars($item['category_name']); ?>
                                    </div>
                                    <h3 class="text-lg font-bold text-white mb-2 leading-tight">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </h3>
                                    <div class="flex items-center gap-2 mb-4">
                                        <div
                                            class="px-2 py-1 bg-[#1a1515] rounded text-xs text-gray-400 border border-[#392828] font-mono">
                                            Code: <?php echo htmlspecialchars($item['code']); ?>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-400 mb-4 line-clamp-2 flex-1">
                                        <?php echo htmlspecialchars($item['description'] ?? 'Tidak ada deskripsi'); ?>
                                    </p>

                                    <div class="mt-auto border-t border-[#392828] pt-4 flex items-center justify-between">
                                        <div class="text-sm">
                                            <span class="text-gray-500">Stok:</span>
                                            <span class="font-bold text-white"><?php echo $item['stock']; ?></span>
                                        </div>
                                        <button
                                            onclick="openRequestModal(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')"
                                            class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-bold transition-all shadow hover:shadow-red-600/30 flex items-center gap-2">
                                            <span>Ajukan</span>
                                            <span class="material-symbols-outlined text-sm">send</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- Request Modal -->
    <div id="requestModal"
        class="hidden fixed inset-0 z-[60] bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div
            class="bg-surface-dark border border-[#392828] rounded-2xl w-full max-w-md shadow-2xl p-6 transform transition-all scale-100">
            <h3 class="text-xl font-bold text-white mb-1">Ajukan Penggunaan</h3>
            <p class="text-sm text-gray-400 mb-6" id="modalItemName">Barang...</p>

            <form method="POST">
                <input type="hidden" name="equipment_id" id="modalItemId">

                <div class="mb-5">
                    <label class="block text-sm font-bold text-gray-300 mb-2">Tujuan Penggunaan</label>
                    <textarea name="reason" rows="3" required
                        class="w-full rounded-lg bg-[#181111] border-[#392828] text-white focus:border-red-500 focus:ring-red-500 placeholder:text-gray-600"
                        placeholder="Contoh: Untuk praktek siswa kelas X TKJ (Kanibal Sparepart)"></textarea>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-xl transition-colors">
                        Kirim Pengajuan
                    </button>
                    <button type="button" onclick="closeRequestModal()"
                        class="flex-1 bg-surface-darker hover:bg-[#392828] text-gray-300 font-bold py-3 px-4 rounded-xl transition-colors border border-[#392828]">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRequestModal(id, name) {
            document.getElementById('modalItemId').value = id;
            document.getElementById('modalItemName').textContent = name;
            document.getElementById('requestModal').classList.remove('hidden');
        }

        function closeRequestModal() {
            document.getElementById('requestModal').classList.add('hidden');
        }
    </script>
</body>

</html>
<?php $conn->close(); ?>