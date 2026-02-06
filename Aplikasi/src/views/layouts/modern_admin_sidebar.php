<?php
/**
 * Admin Sidebar Component
 * Modern design for all admin pages with aesthetic animations
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$currentUser = getCurrentUser();
$stats = isset($reportModel) ? $reportModel->getDashboardStats() : ['pending_complaints' => 0];

function isActive($page)
{
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>

<style>
    /* Aesthetic Sidebar Animations */
    @keyframes slideDown {
        from {
            opacity: 0;
            max-height: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            max-height: 500px;
            transform: translateY(0);
        }
    }

    @keyframes slideUp {
        from {
            opacity: 1;
            max-height: 500px;
            transform: translateY(0);
        }

        to {
            opacity: 0;
            max-height: 0;
            transform: translateY(-10px);
        }
    }

    @keyframes fadeInSlide {
        from {
            opacity: 0;
            transform: translateX(-10px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @keyframes pulseGlow {

        0%,
        100% {
            box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.4);
        }

        50% {
            box-shadow: 0 0 0 8px rgba(249, 115, 22, 0);
        }
    }

    @keyframes shimmer {
        0% {
            background-position: -200% center;
        }

        100% {
            background-position: 200% center;
        }
    }

    /* Dropdown Animation Classes */
    .dropdown-menu {
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .dropdown-menu.opening {
        animation: slideDown 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }

    .dropdown-menu.closing {
        animation: slideUp 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }

    .dropdown-menu:not(.hidden) {
        max-height: 500px;
    }

    /* Menu Item Animations */
    .sidebar-nav-item {
        position: relative;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        animation: fadeInSlide 0.5s ease-out backwards;
    }

    .sidebar-nav-item:nth-child(1) {
        animation-delay: 0.05s;
    }

    .sidebar-nav-item:nth-child(2) {
        animation-delay: 0.1s;
    }

    .sidebar-nav-item:nth-child(3) {
        animation-delay: 0.15s;
    }

    .sidebar-nav-item:nth-child(4) {
        animation-delay: 0.2s;
    }

    .sidebar-nav-item:nth-child(5) {
        animation-delay: 0.25s;
    }

    .sidebar-nav-item:nth-child(6) {
        animation-delay: 0.3s;
    }

    .sidebar-nav-item:nth-child(7) {
        animation-delay: 0.35s;
    }

    /* Hover Effects */
    .sidebar-nav-item:hover {
        transform: translateX(4px);
    }

    .sidebar-nav-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 3px;
        height: 0;
        background: linear-gradient(to bottom, #f97316, #fb923c);
        border-radius: 0 3px 3px 0;
        transition: height 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sidebar-nav-item:hover::before {
        height: 70%;
    }

    /* Active State Glow */
    .sidebar-nav-item.active-item {
        background: linear-gradient(90deg, rgba(249, 115, 22, 0.1), transparent);
    }

    .sidebar-nav-item.active-item .active-indicator {
        animation: pulseGlow 2s infinite;
    }

    /* Icon Animations */
    .nav-icon {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sidebar-nav-item:hover .nav-icon {
        transform: scale(1.1) rotate(5deg);
    }

    .dropdown-icon {
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Submenu Item Animations */
    .submenu-item {
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        opacity: 0;
        transform: translateX(-10px);
    }

    .dropdown-menu:not(.hidden) .submenu-item {
        animation: fadeInSlide 0.3s ease-out forwards;
    }

    .dropdown-menu:not(.hidden) .submenu-item:nth-child(1) {
        animation-delay: 0.05s;
    }

    .dropdown-menu:not(.hidden) .submenu-item:nth-child(2) {
        animation-delay: 0.1s;
    }

    .dropdown-menu:not(.hidden) .submenu-item:nth-child(3) {
        animation-delay: 0.15s;
    }

    .dropdown-menu:not(.hidden) .submenu-item:nth-child(4) {
        animation-delay: 0.2s;
    }

    .dropdown-menu:not(.hidden) .submenu-item:nth-child(5) {
        animation-delay: 0.25s;
    }

    .submenu-item:hover {
        transform: translateX(5px);
        background: linear-gradient(90deg, rgba(249, 115, 22, 0.05), transparent);
    }

    .submenu-item:hover .nav-icon {
        color: #f97316 !important;
        transform: scale(1.15);
    }

    /* Badge Animation */
    .notification-badge {
        animation: pulseGlow 2s infinite;
    }

    /* Border Line Animation */
    .submenu-border-line {
        position: relative;
    }

    .submenu-border-line::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        width: 2px;
        height: 0;
        background: linear-gradient(to bottom, #f97316, #fb923c);
        transition: height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .dropdown-menu:not(.hidden) .submenu-border-line::before {
        height: 100%;
    }

    /* Logo Animation */
    @keyframes logoFloat {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-3px);
        }
    }

    .sidebar-logo {
        transition: all 0.3s ease;
    }

    .sidebar-logo:hover {
        animation: logoFloat 1s ease-in-out infinite;
    }

    /* Profile Section Hover */
    .profile-section {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .profile-section:hover {
        background: linear-gradient(90deg, rgba(249, 115, 22, 0.05), transparent);
        transform: scale(1.02);
    }

    /* Shimmer Effect for Active Items */
    .active-shimmer {
        background: linear-gradient(90deg,
                rgba(249, 115, 22, 0.1) 0%,
                rgba(251, 146, 60, 0.2) 50%,
                rgba(249, 115, 22, 0.1) 100%);
        background-size: 200% 100%;
        animation: shimmer 3s linear infinite;
    }

    /* Smooth Scrollbar */
    .sidebar-nav::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-nav::-webkit-scrollbar-thumb {
        background: rgba(249, 115, 22, 0.2);
        border-radius: 3px;
        transition: background 0.3s ease;
    }

    .sidebar-nav::-webkit-scrollbar-thumb:hover {
        background: rgba(249, 115, 22, 0.4);
    }
</style>
<!-- Sidebar -->
<aside class="w-64 h-full bg-white border-r border-[#f5f2f0] flex flex-col hidden md:flex shrink-0 z-20">
    <div class="p-6 flex items-center gap-3 sidebar-logo">
        <div class="bg-primary/10 rounded-lg p-2">
            <span class="material-symbols-outlined text-primary text-3xl">grid_view</span>
        </div>
        <div>
            <h1 class="text-lg font-bold leading-none tracking-tight">Sarpras IBI</h1>
            <span class="text-xs text-gray-500 font-medium">Admin Panel</span>
        </div>
    </div>

    <nav class="flex-1 px-4 space-y-1 mt-4 overflow-y-auto sidebar-nav">
        <!-- Dashboard -->
        <a class="sidebar-nav-item flex items-center gap-3 px-3 py-3 rounded-lg <?php echo isActive('dashboard.php') === 'active' ? 'bg-primary-light text-primary active-item active-shimmer' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative"
            href="dashboard.php">
            <?php if (isActive('dashboard.php') === 'active'): ?>
                <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
            <?php endif; ?>
            <span
                class="material-symbols-outlined nav-icon <?php echo isActive('dashboard.php') === 'active' ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">dashboard</span>
            <span class="font-medium text-sm">Dashboard</span>
        </a>

        <!-- Master Data - Dropdown Menu -->
        <?php
        $isMasterDataSection = in_array($currentPage, ['users.php', 'import_students.php', 'categories.php', 'locations.php', 'inspection_templates.php']);
        ?>
        <div class="relative sidebar-nav-item">
            <button onclick="toggleDropdown('masterdata-dropdown')"
                class="w-full flex items-center justify-between gap-3 px-3 py-3 rounded-lg <?php echo $isMasterDataSection ? 'bg-primary-light text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative">
                <?php if ($isMasterDataSection): ?>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
                <?php endif; ?>
                <div class="flex items-center gap-3">
                    <span
                        class="material-symbols-outlined <?php echo $isMasterDataSection ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">settings</span>
                    <span class="font-medium text-sm">Master Data</span>
                </div>
                <span id="masterdata-dropdown-icon"
                    class="material-symbols-outlined dropdown-icon text-sm transition-transform">
                    expand_more
                </span>
            </button>

            <!-- Dropdown Submenu -->
            <div id="masterdata-dropdown" class="dropdown-menu hidden mt-1 ml-4 space-y-1 pl-4 submenu-border-line">
                <a href="users.php"
                    class="submenu-item flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('users.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">people</span>
                    <span>Manajemen User</span>
                </a>

                <a href="import_students.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('import_students.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">upload_file</span>
                    <span>Import Siswa CSV</span>
                </a>

                <a href="categories.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('categories.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">category</span>
                    <span>Kategori Sarpras</span>
                </a>

                <a href="locations.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('locations.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">location_on</span>
                    <span>Lokasi & Ruangan</span>
                </a>

                <a href="inspection_templates.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('inspection_templates.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">fact_check</span>
                    <span>Template Inspeksi</span>
                </a>
            </div>
        </div>

        <!-- Data Alat/Sarpras - Dropdown Menu -->
        <?php
        $isEquipmentSection = in_array($currentPage, ['equipment.php', 'equipment_condition.php', 'consumables.php', 'disposals.php', 'stock_movements.php']);
        ?>
        <div class="relative sidebar-nav-item">
            <button onclick="toggleDropdown('equipment-dropdown')"
                class="w-full flex items-center justify-between gap-3 px-3 py-3 rounded-lg <?php echo $isEquipmentSection ? 'bg-primary-light text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative">
                <?php if ($isEquipmentSection): ?>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
                <?php endif; ?>
                <div class="flex items-center gap-3">
                    <span
                        class="material-symbols-outlined <?php echo $isEquipmentSection ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">inventory_2</span>
                    <span class="font-medium text-sm">Data Alat/Sarpras</span>
                </div>
                <span id="equipment-dropdown-icon"
                    class="material-symbols-outlined dropdown-icon text-sm transition-transform">
                    expand_more
                </span>
            </button>

            <!-- Dropdown Submenu -->
            <div id="equipment-dropdown" class="dropdown-menu hidden mt-1 ml-4 space-y-1 pl-4 submenu-border-line">
                <a href="equipment.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('equipment.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">list_alt</span>
                    <span>Semua Equipment</span>
                </a>

                <a href="equipment_condition.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('equipment_condition.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">filter_alt</span>
                    <span>Filter Kondisi</span>
                </a>

                <a href="consumables.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('consumables.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">analytics</span>
                    <span>Barang Habis Pakai</span>
                </a>

                <a href="disposals.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('disposals.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">delete_forever</span>
                    <span>Disposal (Afkir)</span>
                </a>

                <a href="stock_movements.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('stock_movements.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">history</span>
                    <span>Riwayat Stok</span>
                </a>
            </div>
        </div>

        <!-- Transaksi - Dropdown Menu -->
        <?php
        $isTransaksiSection = in_array($currentPage, ['borrowings.php', 'returns.php', 'complaints.php', 'lost_equipment.php', 'pre_inspection.php']);
        ?>
        <div class="relative sidebar-nav-item">
            <button onclick="toggleDropdown('transaksi-dropdown')"
                class="w-full flex items-center justify-between gap-3 px-3 py-3 rounded-lg <?php echo $isTransaksiSection ? 'bg-primary-light text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative">
                <?php if ($isTransaksiSection): ?>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
                <?php endif; ?>
                <div class="flex items-center gap-3">
                    <span
                        class="material-symbols-outlined <?php echo $isTransaksiSection ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">sync_alt</span>
                    <span class="font-medium text-sm">Transaksi</span>
                </div>
                <span id="transaksi-dropdown-icon"
                    class="material-symbols-outlined dropdown-icon text-sm transition-transform">
                    expand_more
                </span>
            </button>

            <!-- Dropdown Submenu -->
            <div id="transaksi-dropdown" class="dropdown-menu hidden mt-1 ml-4 space-y-1 pl-4 submenu-border-line">
                <a href="borrowings.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('borrowings.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">shopping_bag</span>
                    <span>Peminjaman</span>
                </a>

                <a href="returns.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('returns.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">assignment_return</span>
                    <span>Pengembalian</span>
                </a>

                <a href="complaints.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('complaints.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">warning</span>
                    <span>Pengaduan</span>
                    <?php if (isset($stats['pending_complaints']) && $stats['pending_complaints'] > 0): ?>
                        <span
                            class="notification-badge ml-auto bg-primary text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                            <?php echo $stats['pending_complaints']; ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="lost_equipment.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('lost_equipment.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">report_problem</span>
                    <span>Barang Hilang</span>
                </a>

                <a href="pre_inspection.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('pre_inspection.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">search</span>
                    <span>Inspeksi Pra-Pinjam</span>
                </a>
            </div>
        </div>

        <!-- Analytics -->
        <a class="sidebar-nav-item flex items-center gap-3 px-3 py-3 rounded-lg <?php echo isActive('analytics.php') === 'active' ? 'bg-primary-light text-primary active-item active-shimmer' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative"
            href="analytics.php">
            <?php if (isActive('analytics.php') === 'active'): ?>
                <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
            <?php endif; ?>
            <span
                class="material-symbols-outlined <?php echo isActive('analytics.php') === 'active' ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">analytics</span>
            <span class="font-medium text-sm">Analytics</span>
        </a>

        <!-- Maintenance - Dropdown Menu -->
        <?php
        $isMaintenanceSection = in_array($currentPage, ['maintenance_schedule.php', 'maintenance_history.php', 'audit_trail.php']);
        ?>
        <div class="relative sidebar-nav-item">
            <button onclick="toggleDropdown('maintenance-dropdown')"
                class="w-full flex items-center justify-between gap-3 px-3 py-3 rounded-lg <?php echo $isMaintenanceSection ? 'bg-primary-light text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative">
                <?php if ($isMaintenanceSection): ?>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
                <?php endif; ?>
                <div class="flex items-center gap-3">
                    <span
                        class="material-symbols-outlined <?php echo $isMaintenanceSection ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">build_circle</span>
                    <span class="font-medium text-sm">Maintenance</span>
                </div>
                <span id="maintenance-dropdown-icon"
                    class="material-symbols-outlined dropdown-icon text-sm transition-transform">
                    expand_more
                </span>
            </button>

            <!-- Dropdown Submenu -->
            <div id="maintenance-dropdown" class="dropdown-menu hidden mt-1 ml-4 space-y-1 pl-4 submenu-border-line">
                <a href="maintenance_schedule.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('maintenance_schedule.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">build</span>
                    <span>Jadwal Maintenance</span>
                </a>

                <a href="maintenance_history.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('maintenance_history.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">history</span>
                    <span>Riwayat Maintenance</span>
                </a>

                <a href="audit_trail.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('audit_trail.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">fact_check</span>
                    <span>Audit Trail</span>
                </a>
            </div>
        </div>

        <!-- System - Dropdown Menu -->
        <?php
        $isSystemSection = in_array($currentPage, ['reports.php', 'profile.php']);
        ?>
        <div class="relative sidebar-nav-item">
            <button onclick="toggleDropdown('system-dropdown')"
                class="w-full flex items-center justify-between gap-3 px-3 py-3 rounded-lg <?php echo $isSystemSection ? 'bg-primary-light text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors group relative">
                <?php if ($isSystemSection): ?>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary rounded-r-full"></div>
                <?php endif; ?>
                <div class="flex items-center gap-3">
                    <span
                        class="material-symbols-outlined <?php echo $isSystemSection ? 'text-primary' : 'text-gray-400 group-hover:text-primary'; ?> transition-colors">admin_panel_settings</span>
                    <span class="font-medium text-sm">System</span>
                </div>
                <span id="system-dropdown-icon"
                    class="material-symbols-outlined dropdown-icon text-sm transition-transform">
                    expand_more
                </span>
            </button>

            <!-- Dropdown Submenu -->
            <div id="system-dropdown" class="dropdown-menu hidden mt-1 ml-4 space-y-1 pl-4 submenu-border-line">
                <a href="reports.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('reports.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">assessment</span>
                    <span>Laporan</span>
                </a>

                <a href="profile.php"
                    class="flex items-center gap-2 px-3 py-2 rounded-lg <?php echo isActive('profile.php') === 'active' ? 'bg-primary/10 text-primary' : 'text-gray-600 hover:bg-gray-50'; ?> transition-colors text-sm">
                    <span class="material-symbols-outlined text-lg">settings</span>
                    <span>Profil & Password</span>
                </a>
            </div>
        </div>
    </nav>

    <div class="p-4 border-t border-gray-100">
        <div
            class="profile-section flex items-center gap-3 p-2 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
            <?php if (!empty($currentUser['profile_photo'])): ?>
                <img src="<?php echo getProfilePhotoUrl($currentUser['profile_photo']); ?>"
                    alt="<?php echo htmlspecialchars($currentUser['full_name']); ?>"
                    class="size-10 rounded-full object-cover border-2 border-primary/20 shrink-0">
            <?php else: ?>
                <div
                    class="bg-gradient-to-br from-primary to-orange-600 rounded-full size-10 shrink-0 flex items-center justify-center text-white font-bold text-lg">
                    <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div class="overflow-hidden flex-1">
                <p class="text-sm font-bold text-gray-900 truncate">
                    <?php echo htmlspecialchars($currentUser['full_name']); ?>
                </p>
                <p class="text-xs text-gray-500 truncate">
                    <?php echo getRoleLabel($currentUser['role']); ?>
                </p>
            </div>
            <a href="/SarprasONE/Aplikasi/public/logout.php" class="text-gray-400 hover:text-red-600 transition-colors">
                <span class="material-symbols-outlined text-sm">logout</span>
            </a>
        </div>
    </div>
</aside>

<script>
    // Toggle dropdown menu with smooth animations
    function toggleDropdown(id) {
        const dropdown = document.getElementById(id);
        const icon = document.getElementById(id + '-icon');

        if (dropdown.classList.contains('hidden')) {
            // Opening animation
            dropdown.classList.remove('hidden', 'closing');
            dropdown.classList.add('opening');
            icon.style.transform = 'rotate(180deg)';

            // Remove opening class after animation
            setTimeout(() => {
                dropdown.classList.remove('opening');
            }, 400);
        } else {
            // Closing animation
            dropdown.classList.add('closing');
            icon.style.transform = 'rotate(0deg)';

            // Add hidden class after animation
            setTimeout(() => {
                dropdown.classList.add('hidden');
                dropdown.classList.remove('closing');
            }, 300);
        }
    }

    // Auto-open dropdown if on respective section
    document.addEventListener('DOMContentLoaded', function () {
        const currentPage = '<?php echo $currentPage; ?>';

        // Master Data dropdown
        const masterDataPages = ['users.php', 'import_students.php', 'categories.php', 'locations.php', 'inspection_templates.php']; if (masterDataPages.includes(currentPage)) {
            const dropdown = document.getElementById('masterdata-dropdown');
            const icon = document.getElementById('masterdata-dropdown-icon');
            dropdown.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        }

        // Equipment dropdown
        const equipmentPages = ['equipment.php', 'equipment_condition.php', 'consumables.php', 'disposals.php', 'stock_movements.php'];
        if (equipmentPages.includes(currentPage)) {
            const dropdown = document.getElementById('equipment-dropdown');
            const icon = document.getElementById('equipment-dropdown-icon');
            dropdown.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        }

        // Transaksi dropdown
        const transaksiPages = ['borrowings.php', 'returns.php', 'complaints.php', 'lost_equipment.php', 'pre_inspection.php'];
        if (transaksiPages.includes(currentPage)) {
            const dropdown = document.getElementById('transaksi-dropdown');
            const icon = document.getElementById('transaksi-dropdown-icon');
            dropdown.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        }

        // Maintenance dropdown
        const maintenancePages = ['maintenance_schedule.php', 'maintenance_history.php', 'audit_trail.php'];
        if (maintenancePages.includes(currentPage)) {
            const dropdown = document.getElementById('maintenance-dropdown');
            const icon = document.getElementById('maintenance-dropdown-icon');
            dropdown.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        }

        // System dropdown
        const systemPages = ['reports.php', 'profile.php'];
        if (systemPages.includes(currentPage)) {
            const dropdown = document.getElementById('system-dropdown');
            const icon = document.getElementById('system-dropdown-icon');
            dropdown.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        }
    });
</script>