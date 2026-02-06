<?php
/**
 * Admin - Landing Page Settings (Modern Design)
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';

requireAdmin();
$pageTitle = 'Pengaturan Landing Page';

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach ($_POST as $key => $value) {
            $stmt = $db->prepare("INSERT INTO landing_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $value, $value]);
        }
        $_SESSION['success'] = 'Pengaturan berhasil disimpan';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Gagal menyimpan pengaturan';
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

try {
    $stmt = $db->query("SELECT setting_key, setting_value FROM landing_settings");
    $settingsData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $settings = [];
    foreach ($settingsData as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    $settings = [];
}
?>
<!DOCTYPE html>
<html class="light" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras IBI</title>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />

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

    <main class="flex-1 flex flex-col h-full overflow-hidden relative">
        <header class="h-16 bg-white border-b border-[#f5f2f0] flex items-center justify-between px-6 shrink-0 z-10">
            <div class="flex items-center flex-1 gap-4">
                <button class="md:hidden text-gray-500 hover:text-gray-900" id="mobile-menu-btn">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <h2 class="text-xl font-bold text-[#181410]">Pengaturan Landing Page</h2>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-4xl mx-auto space-y-6">

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Konfigurasi Landing Page</h3>
                    </div>
                    <form method="POST" class="p-6 space-y-4">

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Judul Website</label>
                            <input type="text" name="site_title"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                value="<?php echo htmlspecialchars($settings['site_title'] ?? 'SarprasONE'); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Deskripsi Website</label>
                            <textarea name="site_description" rows="3"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Hero Title</label>
                            <input type="text" name="hero_title"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                value="<?php echo htmlspecialchars($settings['hero_title'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Hero Subtitle</label>
                            <textarea name="hero_subtitle" rows="2"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"><?php echo htmlspecialchars($settings['hero_subtitle'] ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Kontak Email</label>
                            <input type="email" name="contact_email"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Kontak Telepon</label>
                            <input type="text" name="contact_phone"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Alamat</label>
                            <textarea name="address" rows="2"
                                class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit"
                            class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors">
                            Simpan Pengaturan
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </main>

    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function () {
                document.querySelector('aside').classList.toggle('hidden');
            });
        }
    </script>
</body>

</html>