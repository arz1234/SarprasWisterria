<?php
/**
 * Admin - Complaint Management (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Complaint.php';
require_once __DIR__ . '/../../src/models/Report.php';

requireAdminOrOperator();
$pageTitle = 'Manajemen Pengaduan';
$complaintModel = new Complaint();
$reportModel = new Report();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $result = $complaintModel->updateStatus($_POST['id'], $_POST['status']);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
    } elseif ($action === 'add_note') {
        $result = $complaintModel->addNote($_POST['complaint_id'], sanitize($_POST['note']));
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$statusFilter = $_GET['status'] ?? '';
$filters = [];
if (!empty($statusFilter) && $statusFilter !== 'all') {
    $filters['status'] = $statusFilter;
}
$complaints = $complaintModel->getAll($filters);
$viewComplaint = null;
if (isset($_GET['view'])) {
    $viewComplaint = $complaintModel->findById($_GET['view']);
    $notes = $complaintModel->getNotes($_GET['view']);
}
?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras IBI</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

    <!-- Tailwind CSS -->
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

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <!-- Top Navigation -->
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <div class="flex items-center flex-1 gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-900" id="mobile-menu-btn">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h2 class="text-xl font-bold text-[#181410]">Manajemen Pengaduan</h2>
            </div>
            <div class="flex items-center gap-4">
                <?php if (!isset($_GET['view'])): ?>
                    <button
                        class="hidden sm:flex bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg shadow-sm shadow-primary/30 items-center gap-2 transition-all active:scale-95">
                        <span class="material-symbols-outlined text-[20px]">filter_list</span>
                        Filter
                    </button>
                <?php else: ?>
                    <a href="complaints.php"
                        class="hidden sm:flex bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg items-center gap-2 transition-all">
                        <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                        Kembali
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <!-- Content Area -->
        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-6xl mx-auto">

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-4">
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4">
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <?php if ($viewComplaint): ?>
                    <!-- Complaint Detail View -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 border-b border-gray-100">
                            <div class="flex items-start justify-between mb-4">
                                <div>
                                    <h3 class="text-2xl font-bold text-gray-900 mb-2">
                                        <?php echo htmlspecialchars($viewComplaint['title']); ?>
                                    </h3>
                                    <div class="flex items-center gap-3 text-sm text-gray-500">
                                        <span class="flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[18px]">person</span>
                                            <?php echo htmlspecialchars($viewComplaint['reporter_name']); ?>
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[18px]">schedule</span>
                                            <?php echo formatDateTime($viewComplaint['created_at']); ?>
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[18px]">location_on</span>
                                            <?php echo htmlspecialchars($viewComplaint['location']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <?php
                                    $priorityColors = [
                                        'high' => 'bg-red-100 text-red-700',
                                        'medium' => 'bg-amber-100 text-amber-700',
                                        'low' => 'bg-green-100 text-green-700'
                                    ];
                                    $statusColors = [
                                        'pending' => 'bg-orange-50 text-orange-600 border-orange-100',
                                        'in_progress' => 'bg-blue-50 text-blue-600 border-blue-100',
                                        'completed' => 'bg-green-50 text-green-600 border-green-100',
                                        'closed' => 'bg-gray-100 text-gray-600 border-gray-200'
                                    ];
                                    ?>
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide <?php echo $priorityColors[$viewComplaint['priority']] ?? $priorityColors['low']; ?>">
                                        <?php echo $viewComplaint['priority']; ?>
                                    </span>
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-bold border <?php echo $statusColors[$viewComplaint['status']] ?? $statusColors['pending']; ?>">
                                        <?php echo ucfirst($viewComplaint['status']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="prose max-w-none">
                                <p class="text-gray-700">
                                    <?php echo nl2br(htmlspecialchars($viewComplaint['description'])); ?>
                                </p>
                            </div>

                            <?php if ($viewComplaint['photo']): ?>
                                <div class="mt-4">
                                    <img src="<?php echo getFileUrl($viewComplaint['photo']); ?>" alt="Foto Pengaduan"
                                        class="max-w-md rounded-lg shadow-md">
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Update Status -->
                        <div class="p-6 bg-gray-50 border-b border-gray-100">
                            <h4 class="font-bold text-gray-900 mb-3">Update Status</h4>
                            <form method="POST" class="flex gap-3 items-center">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="id" value="<?php echo $viewComplaint['id']; ?>">
                                <select name="status"
                                    class="flex-1 max-w-xs rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                    <option value="pending" <?php echo $viewComplaint['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $viewComplaint['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="completed" <?php echo $viewComplaint['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="closed" <?php echo $viewComplaint['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                                <button type="submit"
                                    class="bg-primary hover:bg-primary-dark text-white font-bold py-2 px-6 rounded-lg transition-colors">
                                    Update
                                </button>
                            </form>
                        </div>

                        <!-- Notes -->
                        <div class="p-6">
                            <h4 class="font-bold text-gray-900 mb-4">Catatan & Tindak Lanjut</h4>

                            <?php if (!empty($notes)): ?>
                                <div class="space-y-3 mb-4">
                                    <?php foreach ($notes as $note): ?>
                                        <div class="bg-gray-50 rounded-lg p-4">
                                            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                                                <span
                                                    class="font-semibold text-gray-900"><?php echo htmlspecialchars($note['author_name']); ?></span>
                                                <span>•</span>
                                                <span><?php echo formatDateTime($note['created_at']); ?></span>
                                            </div>
                                            <p class="text-gray-700"><?php echo nl2br(htmlspecialchars($note['note'])); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST">
                                <input type="hidden" name="action" value="add_note">
                                <input type="hidden" name="complaint_id" value="<?php echo $viewComplaint['id']; ?>">
                                <textarea name="note" rows="3"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary mb-3"
                                    placeholder="Tambahkan catatan atau tindak lanjut..." required></textarea>
                                <button type="submit"
                                    class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition-colors">
                                    Tambah Catatan
                                </button>
                            </form>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Complaints List -->
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-gray-900">Daftar Pengaduan</h3>
                            <span class="text-sm text-gray-500"><?php echo count($complaints); ?> pengaduan</span>
                        </div>

                        <!-- Filter Chips -->
                        <div class="flex gap-2 mb-6 overflow-x-auto pb-2">
                            <a href="?status=all"
                                class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition-colors <?php echo (empty($statusFilter) || $statusFilter === 'all') ? 'bg-[#181410] text-white' : 'bg-white text-gray-600 border border-gray-200 hover:border-primary hover:text-primary'; ?>">
                                Semua
                            </a>
                            <a href="?status=pending"
                                class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition-colors <?php echo $statusFilter === 'pending' ? 'bg-[#181410] text-white' : 'bg-white text-gray-600 border border-gray-200 hover:border-primary hover:text-primary'; ?>">
                                Pending
                            </a>
                            <a href="?status=in_progress"
                                class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition-colors <?php echo $statusFilter === 'in_progress' ? 'bg-[#181410] text-white' : 'bg-white text-gray-600 border border-gray-200 hover:border-primary hover:text-primary'; ?>">
                                In Progress
                            </a>
                            <a href="?status=completed"
                                class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition-colors <?php echo $statusFilter === 'completed' ? 'bg-[#181410] text-white' : 'bg-white text-gray-600 border border-gray-200 hover:border-primary hover:text-primary'; ?>">
                                Completed
                            </a>
                        </div>
                    </div>

                    <!-- Complaints Feed -->
                    <div class="flex flex-col gap-4">
                        <?php foreach ($complaints as $complaint):
                            $priorityColors = [
                                'high' => ['bg' => 'bg-red-50', 'text' => 'text-red-500', 'border' => 'border-l-red-500', 'badge' => 'bg-red-100 text-red-700'],
                                'medium' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-500', 'border' => 'border-l-amber-400', 'badge' => 'bg-amber-100 text-amber-700'],
                                'low' => ['bg' => 'bg-green-50', 'text' => 'text-green-600', 'border' => 'border-l-green-500', 'badge' => 'bg-green-100 text-green-700']
                            ];
                            $colors = $priorityColors[$complaint['priority']] ?? $priorityColors['low'];

                            $statusColors = [
                                'pending' => 'bg-orange-50 text-orange-600 border-orange-100',
                                'in_progress' => 'bg-blue-50 text-blue-600 border-blue-100',
                                'completed' => 'bg-green-50 text-green-600 border-green-100',
                                'closed' => 'bg-gray-100 text-gray-600 border-gray-200'
                            ];
                            ?>
                            <div class="group bg-white rounded-xl p-5 border-l-4 <?php echo $colors['border']; ?> shadow-sm hover:shadow-md transition-all cursor-pointer"
                                onclick="window.location.href='?view=<?php echo $complaint['id']; ?>'">
                                <div class="flex justify-between items-start gap-4">
                                    <div class="flex gap-4 flex-1">
                                        <div
                                            class="size-12 rounded-lg <?php echo $colors['bg']; ?> flex items-center justify-center <?php echo $colors['text']; ?> shrink-0">
                                            <span class="material-symbols-outlined text-xl">warning</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 mb-1">
                                                <h3
                                                    class="font-bold text-gray-900 group-hover:text-primary transition-colors truncate">
                                                    <?php echo htmlspecialchars($complaint['title']); ?>
                                                </h3>
                                                <span
                                                    class="<?php echo $colors['badge']; ?> text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wide whitespace-nowrap"><?php echo $complaint['priority']; ?></span>
                                            </div>
                                            <p class="text-sm text-gray-500 line-clamp-2 mb-2">
                                                <?php echo htmlspecialchars($complaint['description']); ?>
                                            </p>
                                            <div class="flex items-center gap-4 text-xs text-gray-400 font-medium">
                                                <span class="flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[14px]">person</span>
                                                    <?php echo htmlspecialchars($complaint['reporter_name']); ?>
                                                </span>
                                                <span class="flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[14px]">location_on</span>
                                                    <?php echo htmlspecialchars($complaint['location']); ?>
                                                </span>
                                                <span class="flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[14px]">schedule</span>
                                                    <?php echo formatDate($complaint['created_at']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <span
                                        class="px-3 py-1 rounded-full text-xs font-bold border <?php echo $statusColors[$complaint['status']] ?? $statusColors['pending']; ?> whitespace-nowrap">
                                        <?php echo ucfirst($complaint['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }
    </script>
</body>

</html>