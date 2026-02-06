<?php
/**
 * Operator - Borrowings Management
 * SarprasONE - Modern Inventory Design
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';

requireOperator();
$pageTitle = 'Manajemen Peminjaman';
$borrowingModel = new Borrowing();

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $result = $borrowingModel->approve($_POST['id'], sanitize($_POST['notes'] ?? ''));
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
    } elseif ($action === 'reject') {
        $result = $borrowingModel->reject($_POST['id'], sanitize($_POST['reason']));
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
    }

    header('Location: ' . $_SERVER['PHP_SELF'] . '?status=' . $_GET['status'] ?? 'pending');
    exit;
}

// Get filter
$status = $_GET['status'] ?? 'pending';
$borrowings = $borrowingModel->getByStatus($status);
$currentUser = getCurrentUser();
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
                <h2 class="text-2xl font-bold">📦 Data Peminjaman</h2>
                <p class="text-slate-500 dark:text-slate-400">Monitoring status peminjaman aset (Read Only)</p>
            </div>
            <div class="flex items-center gap-3">
                <button
                    class="p-2.5 rounded-xl bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 transition-all"
                    onclick="document.documentElement.classList.toggle('dark')">
                    <span class="material-icons-round text-xl">dark_mode</span>
                </button>
            </div>
        </header>

        <?php displayAlert(); ?>

        <!-- Status Filter Tabs -->
        <div class="flex gap-2 mb-6 overflow-x-auto pb-2">
            <a href="?status=pending"
                class="px-6 py-3 rounded-xl font-semibold transition-all whitespace-nowrap <?php echo $status === 'pending' ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?>">
                Pending
            </a>
            <a href="?status=approved"
                class="px-6 py-3 rounded-xl font-semibold transition-all whitespace-nowrap <?php echo $status === 'approved' ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?>">
                Disetujui
            </a>
            <a href="?status=active"
                class="px-6 py-3 rounded-xl font-semibold transition-all whitespace-nowrap <?php echo $status === 'active' ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?>">
                Aktif
            </a>
            <a href="?status=returned"
                class="px-6 py-3 rounded-xl font-semibold transition-all whitespace-nowrap <?php echo $status === 'returned' ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?>">
                Dikembalikan
            </a>
            <a href="?status=rejected"
                class="px-6 py-3 rounded-xl font-semibold transition-all whitespace-nowrap <?php echo $status === 'rejected' ? 'bg-primary text-white shadow-lg shadow-primary/20' : 'bg-card-light dark:bg-card-dark border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?>">
                Ditolak
            </a>
        </div>

        <!-- Borrowings Table -->
        <div
            class="bg-card-light dark:bg-card-dark rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr
                            class="bg-slate-50 dark:bg-slate-800/50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-6 py-4">ID</th>
                            <th class="px-6 py-4">Peminjam</th>
                            <th class="px-6 py-4">Equipment</th>
                            <th class="px-6 py-4">Qty</th>
                            <th class="px-6 py-4">Tanggal Pinjam</th>
                            <th class="px-6 py-4">Est. Kembali</th>
                            <th class="px-6 py-4">Tujuan</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Info</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                        <?php if (empty($borrowings)): ?>
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <span
                                            class="material-icons-round text-6xl text-slate-300 dark:text-slate-700">inbox</span>
                                        <p class="text-slate-500 dark:text-slate-400 font-medium">Tidak ada peminjaman
                                            dengan status "<?php echo ucfirst($status); ?>"</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($borrowings as $borrowing): ?>
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs">#<?php echo $borrowing['id']; ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center font-bold text-xs">
                                                <?php echo strtoupper(substr($borrowing['borrower_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <p class="font-semibold">
                                                    <?php echo htmlspecialchars($borrowing['borrower_name']); ?>
                                                </p>
                                                <p class="text-[10px] text-slate-400">
                                                    <?php echo htmlspecialchars($borrowing['borrower_email']); ?>
                                                </p>
                                                <!-- Add Role Badge if Teacher -->
                                                <?php if (strpos(strtolower($borrowing['purpose']), 'barang bekas') !== false || strpos(strtolower($borrowing['purpose']), 'afkir') !== false): ?>
                                                    <span
                                                        class="inline-block mt-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-purple-100 text-purple-700 uppercase tracking-wide border border-purple-200">
                                                        Guru: Request Afkir
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium"><?php echo htmlspecialchars($borrowing['equipment_name']); ?></p>
                                        <p class="text-[10px] text-slate-400">
                                            <?php echo htmlspecialchars($borrowing['equipment_code']); ?>
                                        </p>
                                    </td>
                                    <td class="px-6 py-4 font-bold"><?php echo $borrowing['quantity']; ?></td>
                                    <td class="px-6 py-4 text-xs">
                                        <?php echo date('d/m/Y', strtotime($borrowing['borrow_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-xs">
                                        <?php echo date('d/m/Y', strtotime($borrowing['estimated_return_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 max-w-xs truncate text-xs"
                                        title="<?php echo htmlspecialchars($borrowing['purpose']); ?>">
                                        <?php echo htmlspecialchars($borrowing['purpose']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                        $badgeColors = [
                                            'pending' => 'orange',
                                            'approved' => 'blue',
                                            'active' => 'green',
                                            'returned' => 'slate',
                                            'rejected' => 'red'
                                        ];
                                        $color = $badgeColors[$borrowing['status']] ?? 'slate';
                                        ?>
                                        <span
                                            class="px-2 py-1 bg-<?php echo $color; ?>-100 dark:bg-<?php echo $color; ?>-900/30 text-<?php echo $color; ?>-600 dark:text-<?php echo $color; ?>-400 rounded-md text-[10px] font-bold uppercase">
                                            <?php echo ucfirst($borrowing['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <?php if ($borrowing['status'] === 'pending'): ?>
                                            <div class="flex items-center justify-end gap-2">
                                                <button onclick="openModal('reject', <?php echo $borrowing['id']; ?>)"
                                                    class="p-2 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg transition-colors"
                                                    title="Tolak">
                                                    <span class="material-icons-round text-lg">close</span>
                                                </button>
                                                <button onclick="openModal('approve', <?php echo $borrowing['id']; ?>)"
                                                    class="p-2 bg-green-50 hover:bg-green-100 text-green-600 rounded-lg transition-colors"
                                                    title="Setujui">
                                                    <span class="material-icons-round text-lg">check</span>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <button class="text-slate-400 cursor-default" title="View Only">
                                                <span class="material-icons-round text-lg">visibility</span>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>

<!-- Approval/Rejection Modal -->
<div id="actionModal"
    class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div
        class="bg-card-light dark:bg-card-dark rounded-2xl w-full max-w-sm shadow-2xl p-6 transform transition-all scale-100 border border-slate-200 dark:border-slate-800">
        <h3 class="text-lg font-bold mb-4" id="modalTitle">Konfirmasi</h3>

        <form method="POST">
            <input type="hidden" name="id" id="modalId">
            <input type="hidden" name="action" id="modalAction">

            <div id="rejectReasonField" class="hidden mb-4">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Alasan Penolakan</label>
                <textarea name="reason" rows="3"
                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 focus:ring-primary focus:border-primary"></textarea>
            </div>

            <div id="approveNotesField" class="hidden mb-4">
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Catatan
                    (Opsional)</label>
                <textarea name="notes" rows="3"
                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 focus:ring-primary focus:border-primary"></textarea>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('actionModal').classList.add('hidden')"
                    class="flex-1 py-2.5 rounded-xl font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700 transition-all">
                    Batal
                </button>
                <button type="submit" id="modalSubmitBtn"
                    class="flex-1 py-2.5 rounded-xl font-bold text-white transition-all shadow-lg hover:shadow-xl">
                    Konfirmasi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(action, id) {
        document.getElementById('actionModal').classList.remove('hidden');
        document.getElementById('modalId').value = id;
        document.getElementById('modalAction').value = action;

        const submitBtn = document.getElementById('modalSubmitBtn');
        const title = document.getElementById('modalTitle');

        if (action === 'reject') {
            title.textContent = 'Tolak Peminjaman?';
            document.getElementById('rejectReasonField').classList.remove('hidden');
            document.getElementById('approveNotesField').classList.add('hidden');
            submitBtn.classList.remove('bg-green-500', 'hover:bg-green-600', 'shadow-green-500/20');
            submitBtn.classList.add('bg-red-500', 'hover:bg-red-600', 'shadow-red-500/20');
            submitBtn.textContent = 'Tolak';
        } else {
            title.textContent = 'Setujui Peminjaman?';
            document.getElementById('rejectReasonField').classList.add('hidden');
            document.getElementById('approveNotesField').classList.remove('hidden');
            submitBtn.classList.remove('bg-red-500', 'hover:bg-red-600', 'shadow-red-500/20');
            submitBtn.classList.add('bg-green-500', 'hover:bg-green-600', 'shadow-green-500/20');
            submitBtn.textContent = 'Setujui';
        }
    }
</script>
</body>

</html>
</body>

</html>