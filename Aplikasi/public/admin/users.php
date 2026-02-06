<?php
/**
 * Admin - User Management & Requests
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/User.php';

requireAdmin();
$pageTitle = 'Manajemen User';
$userModel = new User();
$db = getDB();

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // USER MANAGEMENT ACTIONS
    if ($action === 'create') {
        $result = $userModel->create([
            'username' => sanitize($_POST['username']),
            'nip' => sanitize($_POST['nip']),
            'nis' => sanitize($_POST['nis']),
            'password' => $_POST['password'],
            'full_name' => sanitize($_POST['full_name']),
            'email' => sanitize($_POST['email']),
            'role' => $_POST['role'],
            'is_active' => $_POST['is_active'] ?? 1
        ]);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'update') {
        $id = $_POST['id'];
        $username = $_POST['username'] ?? null;

        // If username is null (e.g. disabled field), fetch existing
        if (!$username) {
            $existing = $userModel->findById($id);
            $username = $existing['username'];
        }

        $result = $userModel->update($id, [
            'username' => sanitize($username),
            'nip' => sanitize($_POST['nip']),
            'nis' => sanitize($_POST['nis']),
            'full_name' => sanitize($_POST['full_name']),
            'email' => sanitize($_POST['email']),
            'role' => $_POST['role'],
            'is_active' => $_POST['is_active'] ?? 0,
            'password' => !empty($_POST['password']) ? $_POST['password'] : null
        ]);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'delete') {
        $result = $userModel->delete($_POST['id']);
        $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if ($action === 'import_csv') {
        if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Gagal upload file CSV';
            header('Location: users.php?tab=import');
            exit;
        }

        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, 'r');

        if (!$handle) {
            $_SESSION['error'] = 'Gagal membaca file CSV';
            header('Location: users.php?tab=import');
            exit;
        }

        // Skip header row
        $header = fgetcsv($handle);

        $successCount = 0;
        $errorCount = 0;
        $errors = [];

        while (($data = fgetcsv($handle)) !== FALSE) {
            // Expected format: username,nip,nis,password,full_name,email,role,is_active
            if (count($data) < 8) {
                $errorCount++;
                $errors[] = "Baris tidak lengkap: " . implode(',', $data);
                continue;
            }

            $result = $userModel->create([
                'username' => sanitize(trim($data[0])),
                'nip' => sanitize(trim($data[1])),
                'nis' => sanitize(trim($data[2])),
                'password' => trim($data[3]),
                'full_name' => sanitize(trim($data[4])),
                'email' => sanitize(trim($data[5])),
                'role' => trim($data[6]),
                'is_active' => (int) $data[7]
            ]);

            if ($result['success']) {
                $successCount++;
            } else {
                $errorCount++;
                $errors[] = $data[0] . ': ' . $result['message'];
            }
        }

        fclose($handle);

        if ($successCount > 0) {
            $_SESSION['success'] = "Berhasil import $successCount user" . ($errorCount > 0 ? ", $errorCount gagal" : '');
        }
        if ($errorCount > 0 && $successCount == 0) {
            $_SESSION['error'] = "Semua import gagal. Error: " . implode('; ', array_slice($errors, 0, 3));
        }

        header('Location: users.php?tab=import');
        exit;
    }

    // REQUEST ACTIONS (Password Reset)
    if ($action === 'approve') {
        $id = $_POST['id'];
        $stmt = $db->prepare("SELECT * FROM admin_requests WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($req && $req['request_type'] === 'password_reset') {
            $data = json_decode($req['request_data'], true);
            if (isset($data['new_password_hash'])) {
                // Update User Password
                $upd = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($upd->execute([$data['new_password_hash'], $req['user_id']])) {
                    $db->prepare("UPDATE admin_requests SET status = 'approved' WHERE id = ?")->execute([$id]);
                    $_SESSION['success'] = 'Permintaan disetujui, password user diperbarui.';
                } else {
                    $_SESSION['error'] = 'Gagal memperbarui password user.';
                }
            }
        }
        header('Location: users.php?tab=requests');
        exit;
    }

    if ($action === 'reject') {
        $db->prepare("UPDATE admin_requests SET status = 'rejected' WHERE id = ?")->execute([$_POST['id']]);
        $_SESSION['success'] = 'Permintaan ditolak.';
        header('Location: users.php?tab=requests');
        exit;
    }
}

// Fetch Data
$users = $userModel->getAll();
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = $userModel->findById($_GET['edit']);
}

// Fetch Pending Requests
$stmt = $db->query("SELECT r.*, u.full_name, u.role, u.username 
                    FROM admin_requests r 
                    JOIN users u ON r.user_id = u.id 
                    WHERE r.status = 'pending' 
                    ORDER BY r.created_at ASC");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pendingCount = count($requests);

// Determine Active Tab
$activeTab = $_GET['tab'] ?? 'users';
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
                extend: { colors: { "primary": "#ff7300", "primary-dark": "#e66800", "primary-light": "#fff1e5", "background-light": "#f8f7f5" }, fontFamily: { "display": ["Manrope", "sans-serif"] } },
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
                <h2 class="text-xl font-bold text-[#181410]">Manajemen User</h2>
            </div>
            <?php if ($activeTab === 'users'): ?>
                <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                    class="bg-primary hover:bg-primary-dark text-white text-sm font-bold py-2 px-4 rounded-lg shadow-sm items-center gap-2 transition-all hidden sm:flex">
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                    Tambah User
                </button>
            <?php endif; ?>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-7xl mx-auto">

                <?php if (isset($_SESSION['success'])): ?>
                    <div
                        class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined">check_circle</span>
                        <?php echo $_SESSION['success'];
                        unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div
                        class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined">error</span>
                        <?php echo $_SESSION['error'];
                        unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- TABS -->
                <div class="flex space-x-1 bg-gray-200 p-1 rounded-xl mb-6 w-fit">
                    <a href="?tab=users"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all <?php echo $activeTab === 'users' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        <span
                            class="material-symbols-outlined text-[18px] inline-block mr-1 align-text-bottom">group</span>
                        Daftar User
                    </a>
                    <a href="?tab=import"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all <?php echo $activeTab === 'import' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        <span
                            class="material-symbols-outlined text-[18px] inline-block mr-1 align-text-bottom">upload_file</span>
                        Import CSV
                    </a>
                    <a href="?tab=requests"
                        class="px-6 py-2 rounded-lg text-sm font-bold transition-all flex items-center gap-2 <?php echo $activeTab === 'requests' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-600 hover:text-gray-900'; ?>">
                        <span class="material-symbols-outlined text-[18px]">lock_reset</span>
                        Permintaan Password
                        <?php if ($pendingCount > 0): ?>
                            <span
                                class="bg-red-500 text-white text-[10px] px-2 py-0.5 rounded-full"><?php echo $pendingCount; ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <!-- CONTENT: USERS LIST -->
                <?php if ($activeTab === 'users'): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-bold text-gray-900">Total User (<?php echo count($users); ?>)</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">User</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Email</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Role</th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Status
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-bold text-gray-700 uppercase">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($users as $user): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div
                                                        class="bg-gradient-to-br from-primary to-orange-600 rounded-full size-10 shrink-0 flex items-center justify-center text-white font-bold">
                                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <p class="font-semibold text-gray-900">
                                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                                        </p>
                                                        <p class="text-sm text-gray-500">
                                                            <?php
                                                            if (!empty($user['nip']))
                                                                echo 'NIP: ' . htmlspecialchars($user['nip']) . ' • ';
                                                            if (!empty($user['nis']))
                                                                echo 'NIS: ' . htmlspecialchars($user['nis']) . ' • ';
                                                            echo '@' . htmlspecialchars($user['username']);
                                                            ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                <?php echo htmlspecialchars($user['email'] ?? '-'); ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php $roleColors = ['admin' => 'bg-purple-100 text-purple-700', 'operator' => 'bg-blue-100 text-blue-700', 'teacher' => 'bg-teal-100 text-teal-700', 'user' => 'bg-gray-100 text-gray-700']; ?>
                                                <span
                                                    class="<?php echo $roleColors[$user['role']] ?? 'bg-gray-100 text-gray-700'; ?> text-xs font-bold px-3 py-1 rounded-full uppercase">
                                                    <?php echo getRoleLabel($user['role']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span
                                                    class="<?php echo $user['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'; ?> text-xs font-bold px-3 py-1 rounded-full">
                                                    <?php echo $user['is_active'] ? 'Aktif' : 'Nonaktif'; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex gap-2">
                                                    <a href="?edit=<?php echo $user['id']; ?>"
                                                        class="bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-bold py-2 px-3 rounded-lg transition-colors">Edit</a>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit"
                                                            onclick="return confirm('Yakin ingin menghapus user?')"
                                                            class="bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold py-2 px-3 rounded-lg transition-colors">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- CONTENT: REQUESTS LIST -->
                <?php if ($activeTab === 'requests'): ?>
                    <?php if (empty($requests)): ?>
                        <div class="bg-white rounded-xl shadow-sm p-10 text-center border dashed border-gray-300">
                            <span class="material-symbols-outlined text-4xl text-gray-300 mb-2">inbox</span>
                            <p class="text-gray-500 font-medium">Tidak ada permintaan pending saat ini.</p>
                            <p class="text-xs text-gray-400">Permintaan reset password dari siswa akan muncul disini.</p>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 gap-4">
                            <?php foreach ($requests as $req): ?>
                                <div
                                    class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex items-center justify-between">
                                    <div class="flex items-start gap-4">
                                        <div class="bg-orange-100 text-orange-600 p-3 rounded-lg">
                                            <span class="material-symbols-outlined">lock_reset</span>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2 mb-1">
                                                <h3 class="font-bold text-gray-900 text-lg">
                                                    <?php echo htmlspecialchars($req['full_name']); ?>
                                                </h3>
                                                <span
                                                    class="bg-gray-100 text-gray-600 px-2 py-0.5 rounded text-xs font-bold uppercase"><?php echo $req['role']; ?></span>
                                            </div>
                                            <p class="text-sm text-gray-500 mb-1">Username: <span
                                                    class="font-mono bg-gray-50 px-1 rounded"><?php echo $req['username']; ?></span>
                                            </p>
                                            <p class="text-xs text-gray-400 mt-2 flex items-center gap-1">
                                                <span class="material-symbols-outlined text-[14px]">schedule</span>
                                                Dibuat: <?php echo date('d M Y H:i', strtotime($req['created_at'])); ?>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="id" value="<?php echo $req['id']; ?>">
                                            <button type="submit"
                                                onclick="return confirm('Setujui permintaan ini? Password user akan langsung berubah.')"
                                                class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg flex items-center justify-center gap-2 transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">check</span> Setujui
                                            </button>
                                        </form>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="id" value="<?php echo $req['id']; ?>">
                                            <button type="submit" onclick="return confirm('Tolak permintaan ini?')"
                                                class="w-full bg-white border border-red-200 text-red-600 hover:bg-red-50 font-bold py-2 px-4 rounded-lg flex items-center justify-center gap-2 transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">close</span> Tolak
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- CONTENT: IMPORT CSV --><?php if ($activeTab === 'import'): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="p-6 border-b border-gray-100">
                            <h3 class="text-lg font-bold text-gray-900">Import User Dari CSV</h3>
                            <p class="text-sm text-gray-500 mt-1">Upload file CSV untuk menambahkan banyak user sekaligus
                            </p>
                        </div>
                        <div class="p-6">
                            <!-- CSV Template Download -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                <div class="flex items-start gap-3">
                                    <span class="material-symbols-outlined text-blue-600 text-2xl">info</span>
                                    <div class="flex-1">
                                        <h4 class="font-bold text-blue-900 mb-2">Format CSV Yang Benar</h4>
                                        <p class="text-sm text-blue-800 mb-3">
                                            File CSV harus memiliki header berikut (urutan harus sesuai):
                                        </p>
                                        <code
                                            class="block bg-white border border-blue-200 rounded p-2 text-xs font-mono text-blue-900 mb-3">
                                                    username,nip,nis,password,full_name,email,role,is_active
                                                </code>
                                        <p class="text-sm text-blue-800 mb-2">
                                            <strong>Role options:</strong> admin, operator, teacher, user<br>
                                            <strong>is_active:</strong> 1 (aktif) atau 0 (nonaktif)
                                        </p>
                                        <a href="templates/user_import_template.csv" download
                                            class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-2 px-4 rounded-lg transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">download</span>
                                            Download Template CSV
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Upload Form -->
                            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                                <input type="hidden" name="action" value="import_csv">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Pilih File CSV</label>
                                    <input type="file" name="csv_file" accept=".csv" required
                                        class="w-full border border-gray-300 rounded-lg p-3 focus:border-primary focus:ring-primary">
                                    <p class="text-xs text-gray-500 mt-1">Format file: .csv • Maksimal ukuran: 2MB</p>
                                </div>
                                <div class="flex gap-3">
                                    <button type="submit"
                                        class="bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors inline-flex items-center gap-2">
                                        <span class="material-symbols-outlined text-[20px]">upload</span>
                                        Upload & Import
                                    </button>
                                </div>
                            </form>

                            <!-- Example Preview -->
                            <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                                <h4 class="font-bold text-gray-900 mb-2 text-sm">Contoh Isi CSV:</h4>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs font-mono">
                                        <thead class="bg-gray-200">
                                            <tr>
                                                <th class="px-2 py-1 border">username</th>
                                                <th class="px-2 py-1 border">nip</th>
                                                <th class="px-2 py-1 border">nis</th>
                                                <th class="px-2 py-1 border">password</th>
                                                <th class="px-2 py-1 border">full_name</th>
                                                <th class="px-2 py-1 border">email</th>
                                                <th class="px-2 py-1 border">role</th>
                                                <th class="px-2 py-1 border">is_active</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="bg-white">
                                                <td class="px-2 py-1 border">john_doe</td>
                                                <td class="px-2 py-1 border">123456</td>
                                                <td class="px-2 py-1 border"></td>
                                                <td class="px-2 py-1 border">password123</td>
                                                <td class="px-2 py-1 border">John Doe</td>
                                                <td class="px-2 py-1 border">john@email.com</td>
                                                <td class="px-2 py-1 border">teacher</td>
                                                <td class="px-2 py-1 border">1</td>
                                            </tr>
                                            <tr class="bg-white">
                                                <td class="px-2 py-1 border">jane_smith</td>
                                                <td class="px-2 py-1 border"></td>
                                                <td class="px-2 py-1 border">789012</td>
                                                <td class="px-2 py-1 border">student123</td>
                                                <td class="px-2 py-1 border">Jane Smith</td>
                                                <td class="px-2 py-1 border">jane@email.com</td>
                                                <td class="px-2 py-1 border">user</td>
                                                <td class="px-2 py-1 border">1</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Add/Edit Modal (Users) -->
                <div id="addModal"
                    class="<?php echo $editUser ? '' : 'hidden'; ?> fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
                    <div class="bg-white rounded-xl max-w-lg w-full">
                        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-xl font-bold"><?php echo $editUser ? 'Edit User' : 'Tambah User Baru'; ?>
                            </h3>
                            <button onclick="window.location.href='users.php'"
                                class="text-gray-400 hover:text-gray-600">
                                <span class="material-symbols-outlined">close</span>
                            </button>
                        </div>
                        <form method="POST" class="p-6 space-y-4">
                            <input type="hidden" name="action" value="<?php echo $editUser ? 'update' : 'create'; ?>">
                            <?php if ($editUser): ?> <input type="hidden" name="id"
                                    value="<?php echo $editUser['id']; ?>"> <?php endif; ?>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Username *</label>
                                <input type="text" name="username"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    required value="<?php echo $editUser['username'] ?? ''; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">NIP (Khusus Guru/Staf)</label>
                                <input type="text" name="nip"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    placeholder="Nomor Induk Pegawai" value="<?php echo $editUser['nip'] ?? ''; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">NIS (Khusus Siswa)</label>
                                <input type="text" name="nis"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    placeholder="Nomor Induk Siswa" value="<?php echo $editUser['nis'] ?? ''; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Password
                                    <?php echo $editUser ? '(Opsional)' : '*'; ?></label>
                                <input type="password" name="password"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    <?php echo $editUser ? '' : 'required'; ?> minlength="6">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Nama Lengkap *</label>
                                <input type="text" name="full_name"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    required value="<?php echo $editUser['full_name'] ?? ''; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Email</label>
                                <input type="email" name="email"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    value="<?php echo $editUser['email'] ?? ''; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Role *</label>
                                <select name="role"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary"
                                    required>
                                    <option value="admin" <?php echo ($editUser['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                    <option value="operator" <?php echo ($editUser['role'] ?? '') === 'operator' ? 'selected' : ''; ?>>Operator</option>
                                    <option value="teacher" <?php echo ($editUser['role'] ?? '') === 'teacher' ? 'selected' : ''; ?>>Guru</option>
                                    <option value="user" <?php echo ($editUser['role'] ?? '') === 'user' ? 'selected' : ''; ?>>Siswa/User</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Status</label>
                                <select name="is_active"
                                    class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary">
                                    <option value="1" <?php echo ($editUser['is_active'] ?? 1) == 1 ? 'selected' : ''; ?>>
                                        Aktif</option>
                                    <option value="0" <?php echo ($editUser['is_active'] ?? 1) == 0 ? 'selected' : ''; ?>>
                                        Nonaktif</option>
                                </select>
                            </div>
                            <div class="flex gap-3 pt-4">
                                <button type="submit"
                                    class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-6 rounded-lg transition-colors"><?php echo $editUser ? 'Update User' : 'Tambah User'; ?></button>
                                <a href="users.php"
                                    class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 px-6 rounded-lg text-center transition-colors">Batal</a>
                            </div>
                        </form>
                    </div>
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