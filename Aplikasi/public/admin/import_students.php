<?php
/**
 * Admin - Import Students from CSV
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/User.php';

requireAdmin();

$pageTitle = 'Import Data Siswa';
$userModel = new User();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'import_csv' && isset($_FILES['csv_file'])) {
        $file = $_FILES['csv_file'];

        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error'] = 'Error uploading file';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($fileExtension !== 'csv') {
            $_SESSION['error'] = 'File harus berformat CSV';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        // Process CSV
        $handle = fopen($file['tmp_name'], 'r');
        if ($handle === false) {
            $_SESSION['error'] = 'Tidak dapat membaca file CSV';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }

        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];

        $row = 0;
        $headers = [];

        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            $row++;

            // First row is header
            if ($row === 1) {
                $headers = array_map('trim', $data);

                // Validate headers
                $requiredHeaders = ['nis', 'username', 'full_name', 'email', 'password', 'class'];
                foreach ($requiredHeaders as $required) {
                    if (!in_array($required, $headers)) {
                        $_SESSION['error'] = "Header '{$required}' tidak ditemukan di CSV";
                        fclose($handle);
                        header('Location: ' . $_SERVER['PHP_SELF']);
                        exit;
                    }
                }
                continue;
            }

            // Skip empty rows
            if (empty(array_filter($data))) {
                continue;
            }

            // Map data to associative array
            $student = array_combine($headers, $data);

            // Trim all values
            $student = array_map('trim', $student);

            // Validate required fields
            if (empty($student['nis']) || empty($student['username']) || empty($student['full_name'])) {
                $results['failed']++;
                $results['errors'][] = "Baris {$row}: NIS, Username, dan Nama Lengkap wajib diisi";
                continue;
            }

            // Prepare user data
            $userData = [
                'nis' => $student['nis'],
                'username' => $student['username'],
                'full_name' => $student['full_name'],
                'email' => !empty($student['email']) ? $student['email'] : null,
                'role' => 'user', // Default role untuk siswa
                'password' => !empty($student['password']) ? password_hash($student['password'], PASSWORD_BCRYPT) : password_hash($student['nis'], PASSWORD_BCRYPT), // Default password = NIS
                'class_name' => !empty($student['class']) ? $student['class'] : null,
                'phone' => !empty($student['phone']) ? $student['phone'] : null,
                'address' => !empty($student['address']) ? $student['address'] : null,
                'is_active' => 1
            ];

            try {
                $db = getDB();

                // Check if NIS or Username already exists
                $stmt = $db->prepare("SELECT id FROM users WHERE nis = ? OR username = ?");
                $stmt->execute([$userData['nis'], $userData['username']]);

                if ($stmt->fetch()) {
                    $results['failed']++;
                    $results['errors'][] = "Baris {$row}: NIS '{$userData['nis']}' atau Username '{$userData['username']}' sudah terdaftar";
                    continue;
                }

                // Insert user
                $stmt = $db->prepare("
                    INSERT INTO users (nis, username, full_name, email, password, role, class_name, phone, address, is_active, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");

                $stmt->execute([
                    $userData['nis'],
                    $userData['username'],
                    $userData['full_name'],
                    $userData['email'],
                    $userData['password'],
                    $userData['role'],
                    $userData['class_name'],
                    $userData['phone'],
                    $userData['address'],
                    $userData['is_active']
                ]);

                $results['success']++;

                // Log activity
                logActivity(getCurrentUserId(), 'IMPORT_STUDENT', "Import siswa: {$userData['full_name']} (NIS: {$userData['nis']})");

            } catch (PDOException $e) {
                $results['failed']++;
                $results['errors'][] = "Baris {$row}: Database error - " . $e->getMessage();
            }
        }

        fclose($handle);

        // Set session message
        $message = "Import selesai! Berhasil: {$results['success']}, Gagal: {$results['failed']}";

        if ($results['success'] > 0) {
            $_SESSION['success'] = $message;
        } else {
            $_SESSION['error'] = $message;
        }

        if (!empty($results['errors'])) {
            $_SESSION['import_errors'] = $results['errors'];
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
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
                <h2 class="text-xl font-bold text-[#181410]">📊 Import Data Siswa</h2>
            </div>
            <a href="users.php"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold py-2 px-4 rounded-lg transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                Kembali
            </a>
        </header>

        <div class="flex-1 overflow-y-auto p-6 lg:p-8 bg-[#FAFAFA]">
            <div class="max-w-5xl mx-auto">

                <!-- Success/Error Messages -->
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

                <!-- Import Errors -->
                <?php if (isset($_SESSION['import_errors'])): ?>
                    <div class="mb-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <h3 class="font-semibold text-yellow-900 mb-2">⚠️ Detail Error:</h3>
                        <div class="max-h-60 overflow-y-auto">
                            <ul class="list-disc list-inside text-sm text-yellow-800 space-y-1">
                                <?php foreach ($_SESSION['import_errors'] as $error): ?>
                                    <li>
                                        <?php echo htmlspecialchars($error); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php unset($_SESSION['import_errors']); ?>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    <!-- Upload Section -->
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">upload_file</span>
                            Upload File CSV
                        </h2>

                        <form method="POST" enctype="multipart/form-data" class="space-y-4">
                            <input type="hidden" name="action" value="import_csv">

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">
                                    Pilih File CSV *
                                </label>
                                <div class="flex items-center justify-center w-full">
                                    <label for="csv_file"
                                        class="flex flex-col items-center justify-center w-full h-40 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100 transition-colors">
                                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                            <span
                                                class="material-symbols-outlined text-5xl text-gray-400 mb-2">cloud_upload</span>
                                            <p class="mb-2 text-sm text-gray-500"><span class="font-semibold">Click to
                                                    upload</span> atau drag and drop</p>
                                            <p class="text-xs text-gray-500">CSV file (MAX. 2MB)</p>
                                        </div>
                                        <input id="csv_file" name="csv_file" type="file" accept=".csv" required
                                            class="hidden" onchange="updateFileName(this)" />
                                    </label>
                                </div>
                                <p id="file-name" class="mt-2 text-sm text-gray-600 italic"></p>
                            </div>

                            <button type="submit"
                                class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-3 px-4 rounded-lg transition-colors shadow-sm flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined">upload</span>
                                Upload & Import
                            </button>
                        </form>
                    </div>

                    <!-- Instructions Section -->
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                            <span class="material-symbols-outlined text-blue-500">info</span>
                            Panduan Import
                        </h2>

                        <div class="space-y-4">
                            <div>
                                <h3 class="font-semibold text-gray-900 mb-2">📋 Format CSV:</h3>
                                <p class="text-sm text-gray-600 mb-2">File CSV harus memiliki header berikut:</p>
                                <code class="block bg-gray-100 p-2 rounded text-xs font-mono overflow-x-auto">
                                    nis,username,full_name,email,password,class,phone,address
                                </code>
                            </div>

                            <div>
                                <h3 class="font-semibold text-gray-900 mb-2">✅ Kolom Wajib:</h3>
                                <ul class="text-sm text-gray-600 list-disc list-inside space-y-1">
                                    <li><strong>nis</strong>: Nomor Induk Siswa (unik)</li>
                                    <li><strong>username</strong>: Username untuk login (unik)</li>
                                    <li><strong>full_name</strong>: Nama lengkap siswa</li>
                                </ul>
                            </div>

                            <div>
                                <h3 class="font-semibold text-gray-900 mb-2">📝 Kolom Opsional:</h3>
                                <ul class="text-sm text-gray-600 list-disc list-inside space-y-1">
                                    <li><strong>email</strong>: Email siswa</li>
                                    <li><strong>password</strong>: Password (default: NIS)</li>
                                    <li><strong>class</strong>: Kelas (contoh: XII RPL 1)</li>
                                    <li><strong>phone</strong>: Nomor telepon</li>
                                    <li><strong>address</strong>: Alamat lengkap</li>
                                </ul>
                            </div>

                            <div class="border-t pt-4">
                                <a href="download_template.php?type=student"
                                    class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white font-bold rounded-lg transition-colors w-full justify-center gap-2">
                                    <span class="material-symbols-outlined">download</span>
                                    Download Template CSV
                                </a>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Example Section -->
                <div class="mt-6 bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-green-500">description</span>
                        Contoh Format CSV
                    </h2>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-semibold text-gray-900">nis</th>
                                    <th class="px-4 py-2 text-left font-semibold text-gray-900">username</th>
                                    <th class="px-4 py-2 text-left font-semibold text-gray-900">full_name</th>
                                    <th class="px-4 py-2 text-left font-semibold text-gray-900">email</th>
                                    <th class="px-4 py-2 text-left font-semibold text-gray-900">password</th>
                                    <th class="px-4 py-2 text-left font-semibold text-gray-900">class</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr>
                                    <td class="px-4 py-2 font-mono">1234567890</td>
                                    <td class="px-4 py-2 font-mono">budi.santoso</td>
                                    <td class="px-4 py-2">Budi Santoso</td>
                                    <td class="px-4 py-2">budi@gmail.com</td>
                                    <td class="px-4 py-2 font-mono">password123</td>
                                    <td class="px-4 py-2">XII RPL 1</td>
                                </tr>
                                <tr class="bg-gray-50">
                                    <td class="px-4 py-2 font-mono">0987654321</td>
                                    <td class="px-4 py-2 font-mono">siti.nurhaliza</td>
                                    <td class="px-4 py-2">Siti Nurhaliza</td>
                                    <td class="px-4 py-2">siti@gmail.com</td>
                                    <td class="px-4 py-2 font-mono">siti2024</td>
                                    <td class="px-4 py-2">XII TKJ 2</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-2 font-mono">1122334455</td>
                                    <td class="px-4 py-2 font-mono">ahmad.dahlan</td>
                                    <td class="px-4 py-2">Ahmad Dahlan</td>
                                    <td class="px-4 py-2">ahmad@gmail.com</td>
                                    <td class="px-4 py-2 font-mono"></td>
                                    <td class="px-4 py-2">XI MM 3</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <p class="text-sm text-blue-800">
                            <strong>💡 Tips:</strong> Kolom password kosong akan menggunakan NIS sebagai password
                            default.
                            Siswa dapat mengubah password setelah login pertama kali.
                        </p>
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

        function updateFileName(input) {
            const fileName = input.files[0]?.name || '';
            const fileNameDisplay = document.getElementById('file-name');

            if (fileName) {
                fileNameDisplay.textContent = '📄 File dipilih: ' + fileName;
                fileNameDisplay.classList.add('text-green-600', 'font-semibold');
            } else {
                fileNameDisplay.textContent = '';
            }
        }
    </script>
</body>

</html>