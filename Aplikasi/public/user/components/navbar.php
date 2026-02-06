<?php
// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);
$navUser = getCurrentUser();
$user_name = $navUser['full_name'] ?? 'User';
$user_role = $navUser['role'] ?? 'user';
$role_display = $user_role === 'user' ? 'Pengguna' : ucfirst($user_role);
$navPhoto = !empty($navUser['profile_photo']) ? getProfilePhotoUrl($navUser['profile_photo']) : null;
?>
<!-- Navbar -->
<header
    class="flex items-center justify-between whitespace-nowrap border-b border-solid border-b-[#392828] bg-surface-dark/95 backdrop-blur-md px-6 py-4 sticky top-0 z-50 shadow-lg shadow-black/40">
    <div class="flex items-center gap-4 lg:gap-8">
        <div class="flex items-center gap-3 text-white group cursor-pointer">
            <div class="size-8 text-primary animate-pulse">
                <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1, 'wght' 700;">
                    local_fire_department
                </span>
            </div>
            <h2 class="text-white text-xl font-bold leading-tight tracking-[-0.015em] hidden sm:block">Sarpras Corps
            </h2>
        </div>
        <div class="hidden md:flex items-center gap-6">
            <a class="<?php echo $current_page === 'dashboard.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                href="dashboard.php">Dashboard</a>
            <a class="<?php echo $current_page === 'browse.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                href="browse.php">Cari Sarpras</a>
            <a class="<?php echo $current_page === 'borrowings.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                href="borrowings.php">Peminjaman</a>
            <a class="<?php echo $current_page === 'complaints.php' ? 'text-white after:scale-x-100' : 'text-gray-400 after:scale-x-0'; ?> hover:text-white transition-colors text-sm font-medium leading-normal relative after:content-[''] after:absolute after:w-full after:h-0.5 after:bottom-[-4px] after:left-0 after:bg-primary after:transition-transform hover:after:scale-x-100"
                href="complaints.php">Pengaduan</a>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <div class="hidden md:flex items-center gap-3 pl-4 border-l border-[#392828]">
            <div class="text-right">
                <p class="text-sm font-bold text-white">
                    <?php echo htmlspecialchars($user_name); ?>
                </p>
                <p class="text-xs text-primary font-medium">
                    <?php echo htmlspecialchars($role_display); ?>
                </p>
            </div>
            <a href="profile.php"
                class="relative overflow-hidden rounded-full size-10 ring-2 ring-[#392828] cursor-pointer hover:ring-primary transition-all flex items-center justify-center bg-surface-darker">
                <?php if ($navPhoto): ?>
                    <img src="<?php echo $navPhoto; ?>" alt="Profile" class="w-full h-full object-cover">
                <?php else: ?>
                    <span class="material-symbols-outlined text-gray-400">person</span>
                <?php endif; ?>
            </a>
        </div>
        <a href="/SarprasONE/Aplikasi/public/logout.php"
            class="hidden md:flex cursor-pointer items-center justify-center overflow-hidden rounded-full size-10 bg-red-900/20 text-red-400 hover:bg-red-900/30 transition-colors border border-red-900/50"
            title="Logout">
            <span class="material-symbols-outlined text-[24px]">logout</span>
        </a>
        <button class="md:hidden text-white" id="mobile-menu-btn">
            <span class="material-symbols-outlined">menu</span>
        </button>
    </div>
</header>

<!-- Mobile Menu -->
<div id="mobile-menu" class="hidden md:hidden bg-surface-dark border-b border-[#392828] px-6 py-4">
    <nav class="flex flex-col gap-3">
        <a class="<?php echo $current_page === 'dashboard.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
            href="dashboard.php">Dashboard</a>
        <a class="<?php echo $current_page === 'browse.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
            href="browse.php">Cari Sarpras</a>
        <a class="<?php echo $current_page === 'borrowings.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
            href="borrowings.php">Peminjaman</a>
        <a class="<?php echo $current_page === 'complaints.php' ? 'text-primary font-bold' : 'text-gray-400'; ?> text-sm font-medium leading-normal py-2"
            href="complaints.php">Pengaduan</a>
        <a class="text-gray-400 text-sm font-medium leading-normal py-2" href="profile.php">Profil</a>
        <a class="text-red-400 text-sm font-medium leading-normal py-2"
            href="/SarprasONE/Aplikasi/public/logout.php">Logout</a>
    </nav>
</div>

<script>
    // Mobile menu toggle
    document.getElementById('mobile-menu-btn')?.addEventListener('click', function () {
        const mobileMenu = document.getElementById('mobile-menu');
        mobileMenu.classList.toggle('hidden');
    });
</script>