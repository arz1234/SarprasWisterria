<?php
/**
 * Modern Operator Sidebar Component
 * SarprasONE - Inventory System
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$user = getCurrentUser();

// Get pending complaints count
$db = Database::getInstance()->getConnection();
$pendingComplaintsQuery = "SELECT COUNT(*) as count FROM complaints WHERE status = 'pending'";
$pendingComplaintsCount = $db->query($pendingComplaintsQuery)->fetch()['count'] ?? 0;
?>
<aside
    class="fixed left-0 top-0 h-full w-64 bg-card-light dark:bg-card-dark border-r border-slate-200 dark:border-slate-800 z-50 hidden lg:flex flex-col">
    <div class="p-6 flex items-center gap-3">
        <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center text-white">
            <span class="material-icons-round">inventory_2</span>
        </div>
        <div>
            <h1 class="font-bold text-lg leading-tight">Sarpras<span class="text-primary">Log</span></h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Inventory System</p>
        </div>
    </div>

    <nav class="flex-1 px-4 py-4 space-y-1">
        <a class="flex items-center gap-3 px-4 py-3 <?php echo $currentPage === 'dashboard.php' ? 'bg-primary/10 text-primary' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?> rounded-xl font-medium transition-all"
            href="dashboard.php">
            <span class="material-icons-round">dashboard</span> Dashboard
        </a>
        <a class="flex items-center gap-3 px-4 py-3 <?php echo $currentPage === 'borrowings.php' ? 'bg-primary/10 text-primary' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?> rounded-xl font-medium transition-all"
            href="borrowings.php">
            <span class="material-icons-round">swap_horiz</span> Peminjaman
        </a>
        <a class="flex items-center gap-3 px-4 py-3 <?php echo $currentPage === 'returns.php' ? 'bg-primary/10 text-primary' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?> rounded-xl font-medium transition-all"
            href="returns.php">
            <span class="material-icons-round">keyboard_return</span> Pengembalian
        </a>
        <a class="flex items-center gap-3 px-4 py-3 <?php echo $currentPage === 'maintenance.php' ? 'bg-primary/10 text-primary' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?> rounded-xl font-medium transition-all"
            href="maintenance.php">
            <span class="material-icons-round">build</span> Maintenance
        </a>
        <a class="flex items-center gap-3 px-4 py-3 <?php echo $currentPage === 'complaints.php' ? 'bg-primary/10 text-primary' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?> rounded-xl font-medium transition-all relative"
            href="complaints.php">
            <span class="material-icons-round">report_problem</span> Pengaduan
            <?php if ($pendingComplaintsCount > 0): ?>
                <span
                    class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[20px] text-center">
                    <?php echo $pendingComplaintsCount; ?>
                </span>
            <?php endif; ?>
        </a>
        <div class="pt-4 pb-2 px-4 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
            Account</div>
        <a class="flex items-center gap-3 px-4 py-3 <?php echo $currentPage === 'profile.php' ? 'bg-primary/10 text-primary' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'; ?> rounded-xl font-medium transition-all"
            href="profile.php">
            <span class="material-icons-round">person</span> Profil Saya
        </a>
        <a class="flex items-center gap-3 px-4 py-3 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl font-medium transition-all"
            href="../logout.php">
            <span class="material-icons-round">logout</span> Logout
        </a>
    </nav>

    <div class="p-4 border-t border-slate-200 dark:border-slate-800">
        <div class="flex items-center gap-3 p-2 bg-slate-50 dark:bg-slate-800/50 rounded-2xl">
            <?php if ($user['profile_photo']): ?>
                <img alt="Operator Avatar" class="w-10 h-10 rounded-lg object-cover"
                    src="../uploads/profiles/<?php echo htmlspecialchars($user['profile_photo']); ?>" />
            <?php else: ?>
                <div class="w-10 h-10 rounded-lg bg-primary text-white flex items-center justify-center font-bold">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div class="overflow-hidden">
                <p class="text-sm font-semibold truncate">
                    <?php echo htmlspecialchars($user['full_name']); ?>
                </p>
                <p class="text-[10px] text-slate-500 uppercase tracking-tighter">System Operator</p>
            </div>
        </div>
    </div>
</aside>