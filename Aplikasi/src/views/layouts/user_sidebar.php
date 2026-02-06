<?php
/**
 * User Sidebar Component
 * SarprasONE
 */

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar">
        <ul class="sidebar-menu">
                <li><a href="/SarprasONE/Aplikasi/public/user/dashboard.php"
                                class="<?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">📊 Dashboard</a>
                </li>
                <li><a href="/SarprasONE/Aplikasi/public/user/browse.php"
                                class="<?php echo $currentPage === 'browse.php' ? 'active' : ''; ?>">🔍 Cari Sarpras</a>
                </li>
                <li><a href="/SarprasONE/Aplikasi/public/user/borrowings.php"
                                class="<?php echo $currentPage === 'borrowings.php' ? 'active' : ''; ?>">📦 Peminjaman
                                Saya</a></li>
                <li><a href="/SarprasONE/Aplikasi/public/user/complaints.php"
                                class="<?php echo $currentPage === 'complaints.php' ? 'active' : ''; ?>">📢 Pengaduan
                                Saya</a></li>
                <li><a href="/SarprasONE/Aplikasi/public/user/profile.php"
                                class="<?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">👤 Profil &
                                Password</a></li>
        </ul>

        <!-- Theme Toggle -->
        <div class="theme-toggle-menu">
                <button id="theme-toggle" class="theme-toggle-btn" aria-label="Toggle theme">
                        <span class="theme-icon">🌙</span>
                        <span class="theme-text">Dark Mode</span>
                </button>
        </div>
</div>