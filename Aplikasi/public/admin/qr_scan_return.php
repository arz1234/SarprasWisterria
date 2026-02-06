<?php
/**
 * QR Scan Return - Scan QR Code untuk Proses Pengembalian
 * SarprasONE - School Infrastructure Management System
 */

require_once '../../src/config/database.php';
require_once '../../src/config/auth.php';
require_once '../../src/models/Borrowing.php';
require_once '../../src/models/Equipment.php';
require_once '../../src/models/Return.php';
require_once '../../src/helpers/QRCodeGenerator.php';

// Only admin and operator can access
requireLogin();
if (!in_array(getUserRole(), ['admin', 'operator'])) {
    header('Location: ../unauthorized.php');
    exit;
}

$db = getDB();
$borrowingModel = new Borrowing();
$equipmentModel = new Equipment();
$returnModel = new ReturnModel();
$qrGenerator = new QRCodeGenerator();

$pageTitle = "QR Scan Return";
$currentPage = "qr_scan_return";

// Handle QR Scan Decode
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'decode_qr') {
        $qrData = $_POST['qr_data'] ?? '';

        try {
            $decoded = $qrGenerator->decodeQRData($qrData);

            if (!$decoded || !isset($decoded['borrowing_id'])) {
                throw new Exception('Invalid QR Code format');
            }

            $borrowingId = $decoded['borrowing_id'];
            $borrowing = $borrowingModel->findById($borrowingId);

            if (!$borrowing) {
                throw new Exception('Borrowing not found');
            }

            if ($borrowing['status'] === STATUS_RETURNED) {
                throw new Exception('This borrowing has already been returned');
            }

            // Get equipment details
            $equipment = $equipmentModel->findById($borrowing['equipment_id']);

            echo json_encode([
                'success' => true,
                'borrowing' => $borrowing,
                'equipment' => $equipment
            ]);

        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }

    if ($_POST['action'] === 'process_return') {
        $returnData = [
            'borrowing_id' => $_POST['borrowing_id'],
            'return_date' => $_POST['return_date'],
            'returned_quantity' => $_POST['returned_quantity'],
            'condition_on_return' => $_POST['condition_on_return'],
            'damage_description' => $_POST['damage_description'] ?? null,
            'damage_category' => $_POST['damage_category'] ?? null,
            'inspected_by' => getCurrentUserId(),
            'notes' => $_POST['notes'] ?? null
        ];

        // Handle photo upload
        if (isset($_FILES['damage_photo']) && $_FILES['damage_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../../public/uploads/damage_photos/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extension = pathinfo($_FILES['damage_photo']['name'], PATHINFO_EXTENSION);
            $filename = 'damage_' . time() . '_' . uniqid() . '.' . $extension;
            $uploadPath = $uploadDir . $filename;

            if (move_uploaded_file($_FILES['damage_photo']['tmp_name'], $uploadPath)) {
                $returnData['damage_photo'] = '/uploads/damage_photos/' . $filename;
            }
        }

        $result = $returnModel->recordReturn($returnData);
        echo json_encode($result);
        exit;
    }
}

include '../../src/views/header.php';
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">📷 QR Scan Return</h1>
                    <p class="mt-2 text-sm text-gray-600">Scan QR Code dari bukti peminjaman untuk memproses
                        pengembalian</p>
                </div>
                <a href="returns.php"
                    class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                    <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Back to Manual Return
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

            <!-- Left: QR Scanner -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold mb-4">📸 Scan QR Code</h2>

                <div class="space-y-4">
                    <!-- Scanner Container -->
                    <div id="qr-scanner-container" class="relative bg-black rounded-lg overflow-hidden"
                        style="height: 400px;">
                        <video id="qr-video" class="w-full h-full object-cover"></video>
                        <div id="qr-overlay" class="absolute inset-0 flex items-center justify-center">
                            <div class="text-center text-white p-6 bg-black bg-opacity-50 rounded-lg">
                                <svg class="w-16 h-16 mx-auto mb-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                </svg>
                                <p class="text-lg font-semibold">Ready to Scan</p>
                                <p class="text-sm mt-2">Click "Start Scanner" below</p>
                            </div>
                        </div>
                        <canvas id="qr-canvas" style="display: none;"></canvas>
                    </div>

                    <!-- Scanner Controls -->
                    <div class="flex space-x-4">
                        <button id="start-scanner"
                            class="flex-1 bg-orange-500 text-white px-4 py-3 rounded-lg font-semibold hover:bg-orange-600 transition">
                            <svg class="inline-block w-5 h-5 mr-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Start Scanner
                        </button>
                        <button id="stop-scanner"
                            class="flex-1 bg-gray-500 text-white px-4 py-3 rounded-lg font-semibold hover:bg-gray-600 transition"
                            style="display: none;">
                            <svg class="inline-block w-5 h-5 mr-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                            </svg>
                            Stop Scanner
                        </button>
                    </div>

                    <!-- Manual Input Option -->
                    <div class="border-t pt-4">
                        <p class="text-sm text-gray-600 mb-2">Atau masukkan data QR secara manual:</p>
                        <div class="flex space-x-2">
                            <input type="text" id="manual-qr-input" placeholder="Paste QR data here..."
                                class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                            <button id="decode-manual"
                                class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 transition">
                                Decode
                            </button>
                        </div>
                    </div>

                    <!-- Scan Result -->
                    <div id="scan-result" class="hidden mt-4 p-4 bg-green-50 border border-green-200 rounded-lg">
                        <p class="text-green-800 font-semibold">✓ QR Code Detected!</p>
                        <p class="text-sm text-green-700 mt-1">Loading borrowing details...</p>
                    </div>

                    <!-- Scan Error -->
                    <div id="scan-error" class="hidden mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <p class="text-red-800 font-semibold">✗ Error</p>
                        <p class="text-sm text-red-700 mt-1" id="error-message"></p>
                    </div>
                </div>
            </div>

            <!-- Right: Return Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold mb-4">📝 Return Details</h2>

                <form id="return-form" class="space-y-4" style="display: none;">

                    <!-- Borrowing Info (Read-only) -->
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h3 class="font-semibold text-blue-900 mb-2">Borrowing Information</h3>
                        <div class="grid grid-cols-2 gap-2 text-sm">
                            <div><span class="text-gray-600">Borrowing ID:</span> <span id="info-borrowing-id"
                                    class="font-medium"></span></div>
                            <div><span class="text-gray-600">Borrower:</span> <span id="info-borrower"
                                    class="font-medium"></span></div>
                            <div><span class="text-gray-600">Equipment:</span> <span id="info-equipment"
                                    class="font-medium"></span></div>
                            <div><span class="text-gray-600">Quantity:</span> <span id="info-quantity"
                                    class="font-medium"></span></div>
                            <div><span class="text-gray-600">Borrow Date:</span> <span id="info-borrow-date"
                                    class="font-medium"></span></div>
                            <div><span class="text-gray-600">Due Date:</span> <span id="info-due-date"
                                    class="font-medium"></span></div>
                        </div>
                    </div>

                    <input type="hidden" id="borrowing_id" name="borrowing_id">

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Return Date *</label>
                        <input type="date" name="return_date" id="return_date" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Returned Quantity *</label>
                        <input type="number" name="returned_quantity" id="returned_quantity" min="1" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Condition on Return *</label>
                        <select name="condition_on_return" id="condition_on_return" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                            <option value="">-- Select Condition --</option>
                            <option value="baik">✓ Baik (tidak ada kerusakan)</option>
                            <option value="rusak_ringan">⚠ Rusak Ringan</option>
                            <option value="rusak_berat">❌ Rusak Berat</option>
                            <option value="hilang">🔍 Hilang</option>
                        </select>
                    </div>

                    <!-- Damage Fields (conditional) -->
                    <div id="damage-fields" style="display: none;">
                        <div class="border-t pt-4">
                            <h3 class="font-semibold text-red-700 mb-3">⚠️ Damage Documentation</h3>

                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Damage Description *</label>
                                <textarea name="damage_description" id="damage_description" rows="3"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                                    placeholder="Jelaskan kondisi kerusakan secara detail..."></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Damage Category</label>
                                <select name="damage_category" id="damage_category"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                                    <option value="">-- Select Category --</option>
                                    <option value="Fisik">Fisik (patah, pecah, retak)</option>
                                    <option value="Fungsional">Fungsional (tidak berfungsi)</option>
                                    <option value="Lingkungan">Lingkungan (karat, korosi)</option>
                                    <option value="User Damage">User Damage (kesalahan penggunaan)</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Damage Photo</label>
                                <input type="file" name="damage_photo" id="damage_photo" accept="image/*"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                                <p class="text-xs text-gray-500 mt-1">Max 5MB. Recommended for rusak berat.</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Notes (Optional)</label>
                        <textarea name="notes" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                            placeholder="Additional notes..."></textarea>
                    </div>

                    <div class="flex space-x-4 pt-4 border-t">
                        <button type="submit"
                            class="flex-1 bg-green-500 text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-600 transition">
                            ✓ Process Return
                        </button>
                        <button type="button" id="cancel-return"
                            class="flex-1 bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400 transition">
                            Cancel
                        </button>
                    </div>
                </form>

                <!-- Empty State -->
                <div id="empty-state" class="text-center py-12">
                    <svg class="w-24 h-24 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                    </svg>
                    <p class="text-gray-500 text-lg">Scan QR Code to load borrowing details</p>
                    <p class="text-gray-400 text-sm mt-2">The return form will appear here after successful scan</p>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Include jsQR Library -->
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>

<script>
    // QR Scanner Implementation
    const video = document.getElementById('qr-video');
    const canvas = document.getElementById('qr-canvas');
    const overlay = document.getElementById('qr-overlay');
    const startBtn = document.getElementById('start-scanner');
    const stopBtn = document.getElementById('stop-scanner');
    const manualInput = document.getElementById('manual-qr-input');
    const decodeManualBtn = document.getElementById('decode-manual');
    const scanResult = document.getElementById('scan-result');
    const scanError = document.getElementById('scan-error');
    const returnForm = document.getElementById('return-form');
    const emptyState = document.getElementById('empty-state');
    const damageFields = document.getElementById('damage-fields');
    const conditionSelect = document.getElementById('condition_on_return');

    let stream = null;
    let scanning = false;

    // Set default return date to today
    document.getElementById('return_date').valueAsDate = new Date();

    // Start Scanner
    startBtn.addEventListener('click', async () => {
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' }
            });

            video.srcObject = stream;
            video.setAttribute("playsinline", true);
            video.play();

            overlay.style.display = 'none';
            startBtn.style.display = 'none';
            stopBtn.style.display = 'block';
            scanning = true;

            requestAnimationFrame(tick);

        } catch (err) {
            showError('Camera access denied or not available: ' + err.message);
        }
    });

    // Stop Scanner
    stopBtn.addEventListener('click', () => {
        stopScanning();
    });

    function stopScanning() {
        scanning = false;
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        video.srcObject = null;
        overlay.style.display = 'flex';
        startBtn.style.display = 'block';
        stopBtn.style.display = 'none';
    }

    // QR Scanning Loop
    function tick() {
        if (!scanning) return;

        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, imageData.width, imageData.height, {
                inversionAttempts: "dontInvert",
            });

            if (code) {
                stopScanning();
                processQRCode(code.data);
                return;
            }
        }

        requestAnimationFrame(tick);
    }

    // Manual Decode
    decodeManualBtn.addEventListener('click', () => {
        const qrData = manualInput.value.trim();
        if (qrData) {
            processQRCode(qrData);
        } else {
            showError('Please enter QR data');
        }
    });

    // Process QR Code
    async function processQRCode(qrData) {
        scanResult.classList.remove('hidden');
        scanError.classList.add('hidden');

        try {
            const formData = new FormData();
            formData.append('action', 'decode_qr');
            formData.append('qr_data', qrData);

            const response = await fetch('qr_scan_return.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                loadBorrowingData(result.borrowing, result.equipment);
                scanResult.classList.add('hidden');
            } else {
                throw new Error(result.message);
            }

        } catch (error) {
            scanResult.classList.add('hidden');
            showError(error.message);
        }
    }

    // Load Borrowing Data into Form
    function loadBorrowingData(borrowing, equipment) {
        // Fill info panel
        document.getElementById('info-borrowing-id').textContent = borrowing.id;
        document.getElementById('info-borrower').textContent = borrowing.borrower_name;
        document.getElementById('info-equipment').textContent = equipment.name;
        document.getElementById('info-quantity').textContent = borrowing.quantity;
        document.getElementById('info-borrow-date').textContent = borrowing.borrow_date;
        document.getElementById('info-due-date').textContent = borrowing.estimated_return_date;

        // Fill form
        document.getElementById('borrowing_id').value = borrowing.id;
        document.getElementById('returned_quantity').value = borrowing.quantity;
        document.getElementById('returned_quantity').max = borrowing.quantity;

        // Show form, hide empty state
        emptyState.style.display = 'none';
        returnForm.style.display = 'block';
    }

    // Condition Change - Show/Hide Damage Fields
    conditionSelect.addEventListener('change', function () {
        if (this.value === 'baik') {
            damageFields.style.display = 'none';
            document.getElementById('damage_description').removeAttribute('required');
        } else {
            damageFields.style.display = 'block';
            document.getElementById('damage_description').setAttribute('required', 'required');
        }
    });

    // Form Submission
    document.getElementById('return-form').addEventListener('submit', async (e) => {
        e.preventDefault();

        const condition = conditionSelect.value;
        const damageDesc = document.getElementById('damage_description').value;

        if (condition !== 'baik' && !damageDesc.trim()) {
            alert('Deskripsi kerusakan wajib diisi untuk kondisi rusak/hilang!');
            return;
        }

        if (condition === 'rusak_berat' && !document.getElementById('damage_photo').files[0]) {
            if (!confirm('Tidak ada foto kerusakan. Lanjutkan tanpa foto?')) {
                return;
            }
        }

        const formData = new FormData(e.target);
        formData.append('action', 'process_return');

        try {
            const response = await fetch('qr_scan_return.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                alert('✓ Pengembalian berhasil dicatat!');
                window.location.href = 'returns.php';
            } else {
                throw new Error(result.message);
            }

        } catch (error) {
            alert('Error: ' + error.message);
        }
    });

    // Cancel Return
    document.getElementById('cancel-return').addEventListener('click', () => {
        if (confirm('Cancel return process?')) {
            returnForm.style.display = 'none';
            emptyState.style.display = 'block';
            returnForm.reset();
            manualInput.value = '';
        }
    });

    // Show Error
    function showError(message) {
        scanError.classList.remove('hidden');
        document.getElementById('error-message').textContent = message;
        setTimeout(() => {
            scanError.classList.add('hidden');
        }, 5000);
    }
</script>

<?php include '../../src/views/footer.php'; ?>