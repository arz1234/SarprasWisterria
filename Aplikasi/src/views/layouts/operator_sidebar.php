<?php
/**
 * Operator Sidebar Component
 * SarprasONE - Simplified for Operator Role
 */

$currentPage = basename($_SERVER['PHP_SELF']);
$user = getCurrentUser();
?>
<aside class="sidebar-operator">
        <div class="sidebar-header">
                <div class="logo">
                        <span class="logo-icon">🔧</span>
                        <span class="logo-text">Sarpras<span class="logo-highlight">ONE</span></span>
                </div>
                <div class="user-badge">
                        <span class="badge-operator">OPERATOR</span>
                </div>
        </div>

        <nav class="sidebar-nav">
                <ul class="nav-menu">
                        <li class="nav-item">
                                <a href="/SarprasONE/Aplikasi/public/operator/dashboard.php"
                                        class="nav-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                                        <span class="nav-icon">📊</span>
                                        <span class="nav-text">Dashboard</span>
                                </a>
                        </li>

                        <li class="nav-item">
                                <a href="/SarprasONE/Aplikasi/public/operator/borrowings.php"
                                        class="nav-link <?php echo $currentPage === 'borrowings.php' ? 'active' : ''; ?>">
                                        <span class="nav-icon">📦</span>
                                        <span class="nav-text">Peminjaman</span>
                                        <?php if (isset($stats) && $stats['pending_borrowings'] > 0): ?>
                                                <span class="badge-count"><?php echo $stats['pending_borrowings']; ?></span>
                                        <?php endif; ?>
                                </a>
                        </li>

                        <li class="nav-item">
                                <a href="/SarprasONE/Aplikasi/public/operator/returns.php"
                                        class="nav-link <?php echo $currentPage === 'returns.php' ? 'active' : ''; ?>">
                                        <span class="nav-icon">↩️</span>
                                        <span class="nav-text">Pengembalian</span>
                                </a>
                        </li>

                        <li class="nav-item">
                                <a href="/SarprasONE/Aplikasi/public/operator/complaints.php"
                                        class="nav-link <?php echo $currentPage === 'complaints.php' ? 'active' : ''; ?>">
                                        <span class="nav-icon">📢</span>
                                        <span class="nav-text">Pengaduan</span>
                                        <?php if (isset($stats) && $stats['pending_complaints'] > 0): ?>
                                                <span class="badge-count"><?php echo $stats['pending_complaints']; ?></span>
                                        <?php endif; ?>
                                </a>
                        </li>

                        <li class="nav-divider"></li>

                        <li class="nav-item">
                                <a href="/SarprasONE/Aplikasi/public/operator/profile.php"
                                        class="nav-link <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">
                                        <span class="nav-icon">👤</span>
                                        <span class="nav-text">Profil Saya</span>
                                </a>
                        </li>

                        <li class="nav-item">
                                <a href="/SarprasONE/Aplikasi/public/logout.php" class="nav-link logout-link">
                                        <span class="nav-icon">🚪</span>
                                        <span class="nav-text">Logout</span>
                                </a>
                        </li>
                </ul>
        </nav>

        <div class="sidebar-footer">
                <div class="user-info">
                        <?php if ($user['profile_photo']): ?>
                                <img src="/SarprasONE/Aplikasi/public/uploads/profiles/<?php echo htmlspecialchars($user['profile_photo']); ?>"
                                        alt="Profile" class="user-avatar">
                        <?php else: ?>
                                <div class="user-avatar-placeholder">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                </div>
                        <?php endif; ?>
                        <div class="user-details">
                                <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                <div class="user-role">Operator</div>
                        </div>
                </div>
        </div>
</aside>

<style>
        /* Operator Sidebar - Blue Theme */
        .sidebar-operator {
                width: 260px;
                height: 100vh;
                background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
                color: #fff;
                display: flex;
                flex-direction: column;
                position: fixed;
                left: 0;
                top: 0;
                box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
                z-index: 1000;
        }

        .sidebar-header {
                padding: 1.5rem;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                font-size: 1.5rem;
                font-weight: 700;
                margin-bottom: 0.5rem;
        }

        .logo-icon {
                font-size: 2rem;
        }

        .logo-highlight {
                color: #60a5fa;
        }

        .user-badge {
                margin-top: 0.5rem;
        }

        .badge-operator {
                display: inline-block;
                padding: 0.25rem 0.75rem;
                background: rgba(96, 165, 250, 0.2);
                border: 1px solid #60a5fa;
                border-radius: 12px;
                font-size: 0.75rem;
                font-weight: 600;
                color: #60a5fa;
        }

        .sidebar-nav {
                flex: 1;
                overflow-y: auto;
                padding: 1rem 0;
        }

        .nav-menu {
                list-style: none;
                padding: 0;
                margin: 0;
        }

        .nav-item {
                margin: 0.25rem 0.75rem;
        }

        .nav-link {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                padding: 0.75rem 1rem;
                color: rgba(255, 255, 255, 0.8);
                text-decoration: none;
                border-radius: 8px;
                transition: all 0.3s ease;
                position: relative;
        }

        .nav-link:hover {
                background: rgba(255, 255, 255, 0.1);
                color: #fff;
        }

        .nav-link.active {
                background: rgba(96, 165, 250, 0.2);
                color: #fff;
                font-weight: 600;
        }

        .nav-icon {
                font-size: 1.25rem;
                width: 24px;
                text-align: center;
        }

        .nav-text {
                flex: 1;
        }

        .badge-count {
                background: #ef4444;
                color: #fff;
                padding: 0.125rem 0.5rem;
                border-radius: 10px;
                font-size: 0.75rem;
                font-weight: 600;
        }

        .nav-divider {
                height: 1px;
                background: rgba(255, 255, 255, 0.1);
                margin: 0.75rem 1.5rem;
        }

        .logout-link {
                color: #fca5a5;
        }

        .logout-link:hover {
                background: rgba(239, 68, 68, 0.1);
                color: #ef4444;
        }

        .sidebar-footer {
                padding: 1rem;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-info {
                display: flex;
                align-items: center;
                gap: 0.75rem;
        }

        .user-avatar,
        .user-avatar-placeholder {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                object-fit: cover;
        }

        .user-avatar-placeholder {
                background: #60a5fa;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 700;
                font-size: 1.125rem;
        }

        .user-details {
                flex: 1;
                min-width: 0;
        }

        .user-name {
                font-weight: 600;
                font-size: 0.875rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
        }

        .user-role {
                font-size: 0.75rem;
                color: rgba(255, 255, 255, 0.6);
        }

        /* Scrollbar styling */
        .sidebar-nav::-webkit-scrollbar {
                width: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-track {
                background: rgba(255, 255, 255, 0.05);
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
                background: rgba(255, 255, 255, 0.2);
                border-radius: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb:hover {
                background: rgba(255, 255, 255, 0.3);
        }
</style>