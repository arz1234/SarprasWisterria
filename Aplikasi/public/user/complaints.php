<?php
/**
 * User - My Complaints
 * SarprasONE - Haori Theme
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Complaint.php';
require_once __DIR__ . '/../../src/models/Category.php';

requireLogin();
$pageTitle = 'Pengaduan';
$complaintModel = new Complaint();
$categoryModel = new Category();

// --- SMART COMPLAINT INTELLIGENCE (Backend Logic) ---
function analyzeComplaintSeverity($text)
{
    $dangerousKeywords = [
        'api', 'asap', 'hangus', 'meledak', 'percikan', 'terbakar', 
        'bau gosong', 'konslet', 'setrum', 'bahaya', 'panas', 'menyala'
    ];
    $text = strtolower($text);
    foreach ($dangerousKeywords as $keyword) {
        if (strpos($text, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

// --- HELPER FOR RENDER HTML FRAGMENTS (For AJAX) ---
function renderDesktopRow($complaint) {
    ob_start();
    ?>
    <tr class="hover:bg-surface-darker/50 transition-colors animate-fade-in-up">
        <td class="px-6 py-4 text-sm text-gray-300"><?php echo formatDate($complaint['created_at']); ?></td>
        <td class="px-6 py-4">
            <div class="font-semibold text-white"><?php echo htmlspecialchars($complaint['title']); ?></div>
        </td>
        <td class="px-6 py-4 text-sm text-gray-300"><?php echo htmlspecialchars($complaint['location']); ?></td>
        <td class="px-6 py-4"><?php echo getComplaintStatusBadge($complaint['status']); ?></td>
        <td class="px-6 py-4"><?php echo getPriorityBadge($complaint['priority']); ?></td>
    </tr>
    <?php
    return ob_get_clean();
}

function renderMobileCard($complaint) {
    ob_start();
    ?>
    <div class="bg-surface-dark border border-[#392828] rounded-xl p-4 animate-fade-in-up">
        <div class="flex items-start justify-between mb-3">
            <div class="flex-1">
                <h3 class="font-bold text-white mb-1"><?php echo htmlspecialchars($complaint['title']); ?></h3>
                <p class="text-sm text-gray-400"><?php echo htmlspecialchars($complaint['location']); ?></p>
            </div>
        </div>
        <div class="flex items-center gap-2 text-sm mb-2">
            <span class="text-gray-400">Tanggal:</span>
            <span class="font-semibold text-white"><?php echo formatDate($complaint['created_at']); ?></span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <?php echo getComplaintStatusBadge($complaint['status']); ?>
            <?php echo getPriorityBadge($complaint['priority']); ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = sanitize($_POST['description']);
    $priority = $_POST['priority'];
    $ai_note = "";

    // Apply Intelligence Logic
    if (analyzeComplaintSeverity($description)) {
        if ($priority !== 'high') {
            $priority = 'high';
            $ai_note = " [Auto-priority by AI: Dangerous content detected]";
        }
    }

    $data = [
        'title' => sanitize($_POST['title']),
        'description' => $description . $ai_note,
        'location' => sanitize($_POST['location']),
        'equipment_type' => sanitize($_POST['equipment_type']),
        'category_id' => $_POST['category_id'] ?? null,
        'priority' => $priority
    ];

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadFile($_FILES['photo'], 'complaints');
        if ($upload['success']) {
            $data['photo'] = $upload['path'];
        }
    }

    $result = $complaintModel->create($data);

    // --- AJAX HANDLING ---
    if (isset($_POST['is_ajax'])) {
        header('Content-Type: application/json');
        if ($result['success']) {
            $newComplaint = $complaintModel->findById($result['id']);
            $successMsg = $result['message'];
            if (!empty($ai_note)) {
                $successMsg .= " Sistem mendeteksi kondisi darurat dan menaikkan prioritas laporan ke TINGGI.";
            }

            echo json_encode([
                'success' => true,
                'message' => $successMsg,
                'html_desktop' => renderDesktopRow($newComplaint),
                'html_mobile' => renderMobileCard($newComplaint)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $result['message']
            ]);
        }
        exit;
    }
    // --- END AJAX HANDLING ---

    $_SESSION[$result['success'] ? 'success' : 'error'] = $result['message'];
    
    // Add specific AI feedback message if priority was upgraded
    if ($result['success'] && !empty($ai_note)) {
        $_SESSION['success'] .= " Sistem mendeteksi kondisi darurat dan menaikkan prioritas laporan ke TINGGI.";
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$myComplaints = $complaintModel->getByUser(getCurrentUserId());
$categories = $categoryModel->getAll();
// Force show form always for "Live Update" demo feel, or keep toggle logic?
// Keeping toggle logic but defaulting to show if list is empty or requested
$showForm = isset($_GET['action']) && $_GET['action'] === 'create';
// Optional: Auto-show form if empty? No, let's keep it standard.

$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html class="dark" lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?php echo $pageTitle; ?> - Sarpras Corps</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spline+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#f20d0d",
                        "primary-dark": "#c00a0a",
                        "secondary": "#FFB100",
                        "background-dark": "#181111",
                        "surface-dark": "#2a1b1b",
                        "surface-darker": "#110808",
                    },
                    fontFamily: { "display": ["Spline Sans", "sans-serif"] },
                    backgroundImage: {
                        'seigaiha': "url(\"data:image/svg+xml,%3Csvg width='20' height='12' viewBox='0 0 20 12' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M9.8 12c0-5.52-4.48-10-10-10C-.2 2-.4 2-.6 2.02c.2-2.9 2.6-5.23 5.6-5.23 3.1 0 5.6 2.52 5.6 5.62 0 .76-.16 1.48-.44 2.14a5.57 5.57 0 0 1 4.84-2.14c3.1 0 5.6 2.52 5.6 5.62 0 1.25-.43 2.42-1.16 3.36a9.93 9.93 0 0 0-9.64.6zM9.8 2.2A4.77 4.77 0 0 0 .2 2C.2 4.63 2.34 6.78 5 6.78c2.65 0 4.8-2.14 4.8-4.78zm0 9.8c-2.43 0-4.63-.9-6.3-2.38-.4-.36-.78-.75-1.12-1.18.96 2.1 3.1 3.56 5.58 3.56h3.68zM20 12c0-4.68-3.14-8.63-7.43-9.65a4.77 4.77 0 0 0 4.23 2.85c2.65 0 4.8 2.15 4.8 4.8 0 .7-.16 1.37-.44 1.98zM.2 2c0 .1.02.2.02.3A9.9 9.9 0 0 0 9.8 12h.4a9.94 9.94 0 0 0 9.2-6.02A5.6 5.6 0 0 1 25 11.6c0 3.1-2.5 5.62-5.6 5.62a5.57 5.57 0 0 1-4.84-2.14 5.6 5.6 0 0 1-5.6-5.62c0-1.72.78-3.27 2-4.34A9.95 9.95 0 0 0 .2 2z' fill='%23392828' fill-opacity='0.2' fill-rule='evenodd'/%3E%3C/svg%3E\")",
                    },
                    animation: {
                        'fade-in-up': 'fadeInUp 0.5s ease-out',
                    },
                    keyframes: {
                        fadeInUp: {
                            '0%': { opacity: '0', transform: 'translateY(10px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    }
                },
            },
        }
    </script>
</head>

<body class="font-display bg-background-dark text-white antialiased overflow-x-hidden">
    <div class="relative flex min-h-screen w-full flex-col">
        <div class="fixed inset-0 pointer-events-none z-0 bg-seigaiha opacity-100"></div>
        <div class="relative z-10 flex h-full flex-col">
            <?php include 'components/navbar.php'; ?>

            <main class="flex-1 flex justify-center py-6 px-4 md:px-8 lg:px-12">
                <div class="layout-content-container flex flex-col max-w-[1200px] flex-1 gap-8">
                    <!-- Page Header -->
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col gap-3">
                            <h1 class="text-white text-3xl md:text-4xl font-black leading-tight tracking-[-0.033em]">
                                <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-orange-500">Pengaduan</span> Saya
                            </h1>
                            <p class="text-gray-400 text-base">Laporkan masalah sarana dan prasarana</p>
                        </div>
                        <?php if (!$showForm): ?>
                            <a href="?action=create" class="hidden sm:inline-flex items-center gap-2 rounded-lg bg-primary px-6 py-3 text-white text-sm font-bold hover:bg-primary-dark transition-colors shadow-[0_0_15px_rgba(242,13,13,0.3)]">
                                <span class="material-symbols-outlined">add</span> Buat Pengaduan
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!$showForm): ?>
                        <a href="?action=create" class="sm:hidden flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-white text-sm font-bold hover:bg-primary-dark transition-colors shadow-[0_0_15px_rgba(242,13,13,0.3)]">
                            <span class="material-symbols-outlined">add</span> Buat Pengaduan
                        </a>
                    <?php endif; ?>

                    <!-- Alert Messages (PHP Session) -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="php-alert p-4 bg-green-900/20 border border-green-900/50 rounded-lg text-green-400 text-sm flex items-center gap-2">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Dynamic AJAX Alert -->
                    <div id="ajaxAlert" class="hidden p-4 rounded-lg text-sm flex items-center gap-2 mb-4"></div>

                    <!-- Complaint Form -->
                    <?php if ($showForm): ?>
                        <div class="bg-surface-dark border border-[#392828] rounded-xl p-6 relative overflow-hidden transition-all duration-300">
                            <!-- AI Detection Badge -->
                            <div id="ai-alert" class="hidden absolute top-0 left-0 right-0 bg-red-600/90 text-white px-6 py-2 text-sm font-bold flex items-center justify-between animate-pulse transition-all z-20">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined">warning</span>
                                    <span>AI Detection: Critical Safety Issue Found! Priority upgraded to HIGH.</span>
                                </div>
                            </div>
                            
                            <h3 class="text-xl font-bold text-white mb-6 mt-4">Buat Pengaduan Baru</h3>
                            <form id="complaintForm" method="POST" enctype="multipart/form-data" class="space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-white mb-2">Judul Pengaduan *</label>
                                    <input type="text" name="title" required placeholder="Ringkasan singkat masalah"
                                        class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-white mb-2">Deskripsi Detail *</label>
                                    <textarea name="description" id="complaintDesc" required rows="4"
                                        placeholder="Jelaskan masalah secara detail... (Sistem akan mendeteksi tingkat bahaya otomatis)"
                                        class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-300"></textarea>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Lokasi *</label>
                                        <select name="location" required
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                            <option value="">Pilih Lokasi...</option>
                                            <option value="Lab Komputer 1">Lab Komputer 1</option>
                                            <option value="Lab Komputer 2">Lab Komputer 2</option>
                                            <option value="Lab Komputer 3">Lab Komputer 3</option>
                                            <option value="Lab Bahasa">Lab Bahasa</option>
                                            <option value="Perpustakaan">Perpustakaan</option>
                                            <option value="Kantor Guru">Kantor Guru</option>
                                            <option value="Kantor TU">Kantor TU</option>
                                            <option value="Ruang Kelas X">Ruang Kelas X</option>
                                            <option value="Ruang Kelas XI">Ruang Kelas XI</option>
                                            <option value="Ruang Kelas XII">Ruang Kelas XII</option>
                                            <option value="Aula">Aula</option>
                                            <option value="Gudang">Gudang</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Jenis Sarpras</label>
                                        <input type="text" name="equipment_type" placeholder="Contoh: Proyektor, Kursi"
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Kategori</label>
                                        <select name="category_id"
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                            <option value="">Pilih kategori...</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-semibold text-white mb-2">Prioritas *</label>
                                        <select name="priority" id="prioritySelect" required
                                            class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all text-gray-300">
                                            <option value="low">Rendah</option>
                                            <option value="medium" selected>Sedang</option>
                                            <option value="high">Tinggi</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-white mb-2">Foto (Opsional)</label>
                                    <input type="file" name="photo" accept="image/*"
                                        class="w-full px-4 py-3 border border-[#392828] rounded-lg bg-surface-darker text-white focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                                </div>

                                <div class="flex gap-3 pt-4">
                                    <button type="submit" id="submitBtn"
                                        class="flex-1 sm:flex-none rounded-lg bg-primary px-6 py-3 text-white text-sm font-bold hover:bg-primary-dark transition-colors flex items-center justify-center gap-2">
                                        <span>Kirim Pengaduan</span>
                                        <span class="material-symbols-outlined text-[18px] hidden animate-spin" id="loadingSpinner">progress_activity</span>
                                    </button>
                                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>"
                                        class="flex-1 sm:flex-none text-center rounded-lg border-2 border-[#392828] px-6 py-3 text-gray-300 text-sm font-bold hover:bg-surface-darker transition-colors">
                                        Batal
                                    </a>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>

                    <!-- Complaints List -->
                    <div class="flex flex-col gap-6">
                        <h3 class="text-lg font-bold text-white">Riwayat Pengaduan</h3>

                        <!-- Empty State -->
                        <div id="emptyState" class="<?php echo empty($myComplaints) ? '' : 'hidden'; ?> bg-surface-dark border border-[#392828] rounded-xl p-12 text-center">
                            <span class="material-symbols-outlined text-6xl text-gray-600 mb-4 block">report_problem</span>
                            <h3 class="text-xl font-bold text-white mb-2">Belum ada pengaduan</h3>
                            <p class="text-gray-400">Laporkan masalah sarana dan prasarana yang Anda temukan</p>
                        </div>
                        
                        <!-- List Container (Always present but hidden if empty initially) -->
                        <div id="listContainer" class="<?php echo empty($myComplaints) ? 'hidden' : ''; ?>">
                             <!-- Desktop Table View -->
                            <div class="hidden lg:block bg-surface-dark border border-[#392828] rounded-xl overflow-hidden">
                                <div class="overflow-x-auto">
                                    <table class="w-full">
                                        <thead class="bg-surface-darker border-b border-[#392828]">
                                            <tr>
                                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Tanggal</th>
                                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Judul</th>
                                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Lokasi</th>
                                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                                <th class="px-6 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Prioritas</th>
                                            </tr>
                                        </thead>
                                        <tbody id="complaintsTableBody" class="divide-y divide-[#392828]">
                                            <?php foreach ($myComplaints as $complaint): ?>
                                                <?php echo renderDesktopRow($complaint); ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Mobile Card View -->
                            <div id="complaintsMobileList" class="lg:hidden space-y-4">
                                <?php foreach ($myComplaints as $complaint): ?>
                                    <?php echo renderMobileCard($complaint); ?>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </main>

            <?php include 'components/footer.php'; ?>
        </div>
    </div>

    <!-- MAIN SCRIPT: AI + AJAX -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Mobile Menu
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', () => {
                    document.getElementById('mobile-menu')?.classList.toggle('hidden');
                });
            }

            // --- AI Features ---
            const textarea = document.getElementById('complaintDesc');
            const titleInput = document.querySelector('input[name="title"]'); 
            const alertBox = document.getElementById('ai-alert');
            const prioritySelect = document.getElementById('prioritySelect');
            const dangerousKeywords = ['api', 'asap', 'hangus', 'meledak', 'percikan', 'terbakar', 'bau gosong', 'konslet', 'setrum', 'bahaya', 'panas', 'menyala'];

            // 1. Enter Key Navigation
            if (titleInput && textarea) {
                titleInput.addEventListener('keydown', function(event) {
                    if (event.key === 'Enter') {
                        event.preventDefault(); 
                        textarea.focus();
                        textarea.classList.add('ring-2', 'ring-primary', 'border-primary');
                        setTimeout(() => textarea.classList.remove('ring-2', 'ring-primary', 'border-primary'), 800);
                    }
                });
            }

            // 2. AI Danger Detection
            function checkDanger() {
                const textDesc = textarea ? textarea.value.toLowerCase() : '';
                const textTitle = titleInput ? titleInput.value.toLowerCase() : '';
                const combinedText = (textTitle + ' ' + textDesc);
                let dangerDetected = false;

                for (let word of dangerousKeywords) {
                    if (combinedText.includes(word)) {
                        dangerDetected = true;
                        break;
                    }
                }

                if (dangerDetected) {
                    if (alertBox) alertBox.classList.remove('hidden');
                    if (prioritySelect) prioritySelect.value = 'high';
                    if (textarea) { textarea.classList.add('border-red-500', 'bg-red-900/10'); textarea.classList.remove('border-[#392828]'); }
                    if (titleInput) { titleInput.classList.add('border-red-500', 'bg-red-900/10'); titleInput.classList.remove('border-[#392828]'); }
                    if (prioritySelect) prioritySelect.classList.add('bg-red-900', 'text-white', 'border-red-500');
                } else {
                    if (alertBox) alertBox.classList.add('hidden');
                    if (textarea) { textarea.classList.remove('border-red-500', 'bg-red-900/10'); textarea.classList.add('border-[#392828]'); }
                    if (titleInput) { titleInput.classList.remove('border-red-500', 'bg-red-900/10'); titleInput.classList.add('border-[#392828]'); }
                    if (prioritySelect) prioritySelect.classList.remove('bg-red-900', 'text-white', 'border-red-500');
                }
            }

            if (textarea) textarea.addEventListener('input', checkDanger);
            if (titleInput) titleInput.addEventListener('input', checkDanger);


            // --- AJAX LIVE UPDATE ---
            const form = document.getElementById('complaintForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const submitBtn = document.getElementById('submitBtn');
                    const spinner = document.getElementById('loadingSpinner');
                    const formData = new FormData(form);
                    formData.append('is_ajax', '1');

                    // Disable button
                    if(submitBtn) submitBtn.disabled = true;
                    if(spinner) spinner.classList.remove('hidden');

                    fetch('complaints.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        const ajaxAlert = document.getElementById('ajaxAlert');
                        
                        if (data.success) {
                            // Verify containers exist
                            const listContainer = document.getElementById('listContainer');
                            const emptyState = document.getElementById('emptyState');
                            const tableBody = document.getElementById('complaintsTableBody');
                            const mobileList = document.getElementById('complaintsMobileList');

                            // Show list, hide empty state
                            if(listContainer) listContainer.classList.remove('hidden');
                            if(emptyState) emptyState.classList.add('hidden');

                            // Prepend new items
                            if(tableBody) tableBody.insertAdjacentHTML('afterbegin', data.html_desktop);
                            if(mobileList) mobileList.insertAdjacentHTML('afterbegin', data.html_mobile);

                            // Show Success Alert
                            if(ajaxAlert) {
                                ajaxAlert.classList.remove('hidden', 'bg-red-900/20', 'border-red-900/50', 'text-red-400');
                                ajaxAlert.classList.add('bg-green-900/20', 'border', 'border-green-900/50', 'text-green-400');
                                ajaxAlert.innerHTML = `<span class="material-symbols-outlined">check_circle</span> <span>${data.message}</span>`;
                            }

                            // Reset form
                            form.reset();
                            // Reset AI visuals
                            checkDanger();

                        } else {
                            // Show Error Alert
                            if(ajaxAlert) {
                                ajaxAlert.classList.remove('hidden', 'bg-green-900/20', 'border-green-900/50', 'text-green-400');
                                ajaxAlert.classList.add('bg-red-900/20', 'border', 'border-red-900/50', 'text-red-400');
                                ajaxAlert.innerHTML = `<span class="material-symbols-outlined">error</span> <span>${data.message}</span>`;
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan sistem');
                    })
                    .finally(() => {
                        if(submitBtn) submitBtn.disabled = false;
                        if(spinner) spinner.classList.add('hidden');
                         // Hide alert after 5s
                         setTimeout(() => {
                            document.getElementById('ajaxAlert')?.classList.add('hidden');
                        }, 5000);
                    });
                });
            }
        });
    </script>
</body>
</html>