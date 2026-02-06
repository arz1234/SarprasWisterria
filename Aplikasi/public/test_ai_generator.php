<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🤖 Test AI Assistant + Auto Generate Kode</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .test-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            font-size: 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 15px 0;
            display: none;
        }

        .alert.show {
            display: block;
        }

        .alert-success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }

        .alert-info {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            color: #0c5460;
        }

        .alert-warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
        }

        .alert-danger {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }

        .result-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            display: none;
        }

        .result-box.show {
            display: block;
        }

        .result-item {
            padding: 10px 15px;
            background: white;
            border-radius: 6px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-individual {
            background: #d4edda;
            color: #155724;
        }

        .badge-batch {
            background: #cce5ff;
            color: #004085;
        }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 3px solid rgba(255, 255, 255, .3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🤖 AI Assistant + Code Generator Test</h1>
            <p>Test sistem AI dan auto-generate kode equipment</p>
        </div>

        <!-- STEP 1: Test AI Detection -->
        <div class="test-card">
            <h2>📝 STEP 1: Input Nama Equipment</h2>
            <p style="margin-bottom: 20px; color: #666;">Ketik nama equipment lalu tekan tombol atau Enter untuk AI
                mendeteksi</p>

            <form id="aiForm" onsubmit="return false;">
                <div class="form-group">
                    <label>Nama Equipment:</label>
                    <input type="text" id="equipment_name"
                        placeholder="Contoh: Laptop Dell, Proyektor EPSON, Kursi Kelas..." autofocus>
                </div>

                <button type="button" class="btn btn-primary" onclick="detectWithAI()">
                    🤖 Deteksi dengan AI
                </button>
            </form>

            <div id="aiAlert" class="alert"></div>

            <div id="aiResult" class="result-box">
                <h3 style="margin-bottom: 15px;">✨ Hasil Deteksi AI:</h3>
                <div class="result-item">
                    <span><strong>Kategori:</strong></span>
                    <span id="ai_category">-</span>
                </div>
                <div class="result-item">
                    <span><strong>Satuan:</strong></span>
                    <span id="ai_unit">-</span>
                </div>
                <div class="result-item">
                    <span><strong>Lokasi:</strong></span>
                    <span id="ai_location">-</span>
                </div>
                <div class="result-item">
                    <span><strong>Mode Tracking:</strong></span>
                    <span id="ai_tracking">-</span>
                </div>
            </div>
        </div>

        <!-- STEP 2: Test Code Generator -->
        <div class="test-card">
            <h2>🔢 STEP 2: Generate Kode Equipment</h2>
            <p style="margin-bottom: 20px; color: #666;">Pilih kategori untuk auto-generate kode</p>

            <div class="form-group">
                <label>Pilih Kategori:</label>
                <select id="category_select">
                    <option value="">-- Pilih Kategori --</option>
                </select>
            </div>

            <button type="button" class="btn btn-success" onclick="generateCode()">
                🎯 Generate Kode
            </button>

            <div id="codeAlert" class="alert"></div>

            <div id="codeResult" class="result-box">
                <h3 style="margin-bottom: 15px;">🎉 Kode Berhasil di-Generate:</h3>
                <div class="result-item">
                    <span><strong>Kode Equipment:</strong></span>
                    <span id="generated_code" style="font-size: 24px; color: #667eea; font-weight: 700;">-</span>
                </div>
                <div class="result-item">
                    <span><strong>Prefix:</strong></span>
                    <span id="code_prefix">-</span>
                </div>
                <div class="result-item">
                    <span><strong>Nomor Urut:</strong></span>
                    <span id="code_number">-</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load categories on page load
        window.onload = function () {
            loadCategories();

            // Enable Enter key to trigger AI
            document.getElementById('equipment_name').addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    detectWithAI();
                }
            });
        };

        // Load categories from database
        async function loadCategories() {
            try {
                const response = await fetch('/SarprasONE/Aplikasi/public/api/get_categories.php');
                const categories = await response.json();

                const select = document.getElementById('category_select');
                categories.forEach(cat => {
                    const option = document.createElement('option');
                    option.value = cat.id;
                    option.textContent = `${cat.name} (${cat.prefix})`;
                    select.appendChild(option);
                });
            } catch (error) {
                console.error('Error loading categories:', error);
            }
        }

        // STEP 1: AI Detection
        async function detectWithAI() {
            const name = document.getElementById('equipment_name').value.trim();
            const alert = document.getElementById('aiAlert');
            const result = document.getElementById('aiResult');

            if (!name) {
                showAlert(alert, 'warning', '⚠️ Masukkan nama equipment terlebih dahulu!');
                return;
            }

            // Show loading
            showAlert(alert, 'info', '🤖 AI sedang menganalisis... <span class="spinner"></span>');
            result.classList.remove('show');

            try {
                const response = await fetch('/SarprasONE/Aplikasi/public/api/detect_equipment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: name })
                });

                const data = await response.json();
                console.log('AI Response:', data);

                if (data.detected) {
                    showAlert(alert, 'success', '✅ ' + data.message);

                    // Show results
                    document.getElementById('ai_category').textContent = data.suggestions.category_name;
                    document.getElementById('ai_unit').textContent = `${data.suggestions.unit_name} (${data.suggestions.unit_abbr})`;
                    document.getElementById('ai_location').textContent = data.suggestions.location;

                    const trackingBadge = data.suggestions.tracking_type === 'individual'
                        ? '<span class="badge badge-individual">Individual</span>'
                        : '<span class="badge badge-batch">Batch</span>';
                    document.getElementById('ai_tracking').innerHTML = data.suggestions.tracking_type + ' ' + trackingBadge;

                    result.classList.add('show');

                    // Auto-select category
                    document.getElementById('category_select').value = data.suggestions.category_id;

                } else {
                    showAlert(alert, 'warning', '⚠️ ' + data.message);
                    result.classList.remove('show');
                }

            } catch (error) {
                console.error('Error:', error);
                showAlert(alert, 'danger', '❌ Terjadi kesalahan saat menghubungi AI');
            }
        }

        // STEP 2: Generate Code
        async function generateCode() {
            const categoryId = document.getElementById('category_select').value;
            const alert = document.getElementById('codeAlert');
            const result = document.getElementById('codeResult');

            if (!categoryId) {
                showAlert(alert, 'warning', '⚠️ Pilih kategori terlebih dahulu!');
                return;
            }

            // Show loading
            showAlert(alert, 'info', '🔄 Generating kode... <span class="spinner"></span>');
            result.classList.remove('show');

            try {
                const response = await fetch('/SarprasONE/Aplikasi/public/api/generate_code.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ category_id: parseInt(categoryId) })
                });

                const data = await response.json();
                console.log('Code Response:', data);

                if (data.success) {
                    showAlert(alert, 'success', '✅ Kode berhasil di-generate!');

                    // Show results
                    document.getElementById('generated_code').textContent = data.code;
                    document.getElementById('code_prefix').textContent = data.prefix;
                    document.getElementById('code_number').textContent = data.number;

                    result.classList.add('show');

                } else {
                    showAlert(alert, 'danger', '❌ ' + (data.message || 'Gagal generate kode'));
                }

            } catch (error) {
                console.error('Error:', error);
                showAlert(alert, 'danger', '❌ Terjadi kesalahan saat generate kode');
            }
        }

        function showAlert(element, type, message) {
            element.className = 'alert alert-' + type + ' show';
            element.innerHTML = message;
        }
    </script>
</body>

</html>