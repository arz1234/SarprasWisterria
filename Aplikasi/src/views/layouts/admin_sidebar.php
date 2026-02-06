<?php
/**
 * Admin Sidebar Component
 * SarprasONE - School Infrastructure Management System
 */

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
    <ul class="sidebar-menu">
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/dashboard.php"
                class="<?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                📊 Dashboard
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/users.php"
                class="<?php echo $currentPage === 'users.php' ? 'active' : ''; ?>">
                👥 Manajemen User
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/categories.php"
                class="<?php echo $currentPage === 'categories.php' ? 'active' : ''; ?>">
                📁 Kategori Sarpras
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/equipment.php"
                class="<?php echo $currentPage === 'equipment.php' ? 'active' : ''; ?>">
                🔧 Data Alat/Sarpras
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/borrowings.php"
                class="<?php echo $currentPage === 'borrowings.php' ? 'active' : ''; ?>">
                📦 Peminjaman
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/returns.php"
                class="<?php echo $currentPage === 'returns.php' ? 'active' : ''; ?>">
                ↩️ Pengembalian
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/complaints.php"
                class="<?php echo $currentPage === 'complaints.php' ? 'active' : ''; ?>">
                📢 Pengaduan
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/pre_inspection.php"
                class="<?php echo $currentPage === 'pre_inspection.php' ? 'active' : ''; ?>">
                🔍 Inspeksi Pra-Pinjam
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/analytics.php"
                class="<?php echo $currentPage === 'analytics.php' ? 'active' : ''; ?>">
                📊 Analytics
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/maintenance_schedule.php"
                class="<?php echo $currentPage === 'maintenance_schedule.php' ? 'active' : ''; ?>">
                🔧 Jadwal Maintenance
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/maintenance_history.php"
                class="<?php echo $currentPage === 'maintenance_history.php' ? 'active' : ''; ?>">
                📋 Riwayat Maintenance
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/audit_trail.php"
                class="<?php echo $currentPage === 'audit_trail.php' ? 'active' : ''; ?>">
                🔍 Audit Trail
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/reports.php"
                class="<?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
                📈 Laporan
            </a>
        </li>
        <li>
            <a href="/SarprasONE/Aplikasi/public/admin/profile.php"
                class="<?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">
                👤 Profil & Password
            </a>
        </li>
    </ul>

    <!-- Theme Toggle -->
    <div class="theme-toggle-menu">
        <button id="theme-toggle" class="theme-toggle-btn" aria-label="Toggle theme">
            <span class="theme-icon">🌙</span>
            <span class="theme-text">Dark Mode</span>
        </button>
    </div>
</div>