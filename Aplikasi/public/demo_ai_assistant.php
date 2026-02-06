<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🤖 AI Smart Equipment Assistant - DEMO</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .demo-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .input-group {
            margin-bottom: 25px;
        }

        .input-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }

        .input-group input[type="text"] {
            width: 100%;
            padding: 15px 20px;
            font-size: 18px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            transition: all 0.3s;
        }

        .input-group input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .ai-indicator {
            display: none;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            margin-top: 10px;
        }

        .ai-indicator.show {
            display: flex;
        }

        .ai-icon {
            font-size: 24px;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .suggestions {
            display: none;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        .suggestions.show {
            display: block;
        }

        .suggestion-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 15px;
            background: white;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .suggestion-label {
            font-weight: 600;
            color: #666;
        }

        .suggestion-value {
            color: #667eea;
            font-weight: 700;
        }

        .try-keywords {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }

        .try-keywords h3 {
            color: #856404;
            margin-bottom: 15px;
        }

        .keyword-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .chip {
            background: white;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid transparent;
        }

        .chip:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 8px;
        }

        .badge-individual {
            background: #d4edda;
            color: #155724;
        }

        .badge-batch {
            background: #cce5ff;
            color: #004085;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🤖 AI Smart Equipment Assistant</h1>
            <p>Ketik nama barang dan lihat keajaiban AI!</p>
        </div>

        <div class="demo-card">
            <div class="input-group">
                <label for="equipment_name">🔍 Nama Equipment / Barang:</label>
                <input type="text" id="equipment_name"
                    placeholder="Contoh: Laptop Dell, Proyektor EPSON, Kursi Kayu, Kamera Canon..." autocomplete="off">

                <div class="ai-indicator" id="ai_indicator">
                    <span class="ai-icon">🤖</span>
                    <span id="ai_message">Mendeteksi...</span>
                </div>
            </div>

            <div class="suggestions" id="suggestions">
                <h3 style="margin-bottom: 15px; color: #333;">✨ Saran Otomatis dari AI:</h3>
                <div class="suggestion-item">
                    <span class="suggestion-label">📁 Kategori:</span>
                    <span class="suggestion-value" id="sug_category">-</span>
                </div>
                <div class="suggestion-item">
                    <span class="suggestion-label">📏 Satuan:</span>
                    <span class="suggestion-value" id="sug_unit">-</span>
                </div>
                <div class="suggestion-item">
                    <span class="suggestion-label">📍 Lokasi:</span>
                    <span class="suggestion-value" id="sug_location">-</span>
                </div>
                <div class="suggestion-item">
                    <span class="suggestion-label">🔍 Mode Tracking:</span>
                    <span class="suggestion-value" id="sug_tracking">-</span>
                </div>
                <div class="suggestion-item">
                    <span class="suggestion-label">💰 Harga Referensi:</span>
                    <span class="suggestion-value" id="sug_price">-</span>
                </div>
            </div>

            <div class="try-keywords">
                <h3>💡 Coba Ketik Salah Satu:</h3>
                <div class="keyword-chips" id="keyword_chips">
                    <div class="chip" onclick="tryKeyword('Laptop Dell')">💻 Laptop Dell</div>
                    <div class="chip" onclick="tryKeyword('Proyektor Epson')">📽️ Proyektor Epson</div>
                    <div class="chip" onclick="tryKeyword('Kursi Kelas')">🪑 Kursi Kelas</div>
                    <div class="chip" onclick="tryKeyword('Kamera Canon')">📷 Kamera Canon</div>
                    <div class="chip" onclick="tryKeyword('Mikroskop')">🔬 Mikroskop</div>
                    <div class="chip" onclick="tryKeyword('Gitar Yamaha')">🎸 Gitar Yamaha</div>
                    <div class="chip" onclick="tryKeyword('Bola Voli Mikasa')">⚽ Bola Voli</div>
                    <div class="chip" onclick="tryKeyword('Tablet iPad')">📱 Tablet iPad</div>
                    <div class="chip" onclick="tryKeyword('Speaker JBL')">🔊 Speaker JBL</div>
                    <div class="chip" onclick="tryKeyword('LED TV Samsung')">📺 LED TV</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let debounceTimer;
        const input = document.getElementById('equipment_name');
        const aiIndicator = document.getElementById('ai_indicator');
        const aiMessage = document.getElementById('ai_message');
        const suggestions = document.getElementById('suggestions');

        input.addEventListener('input', function () {
            const value = this.value.trim();

            // Hide suggestions immediately when input is cleared
            if (!value) {
                suggestions.classList.remove('show');
                aiIndicator.classList.remove('show');
                return;
            }

            // Show AI thinking
            aiIndicator.classList.add('show');
            aiMessage.textContent = 'AI sedang berpikir...';

            // Debounce API call (wait 500ms after user stops typing)
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                detectEquipment(value);
            }, 500);
        });

        function detectEquipment(name) {
            fetch('/SarprasONE/Aplikasi/public/api/detect_equipment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ name: name })
            })
                .then(response => response.json())
                .then(data => {
                    console.log('AI Response:', data);

                    if (data.detected) {
                        // Show success message
                        aiMessage.textContent = data.message;

                        // Fill suggestions
                        const sug = data.suggestions;
                        document.getElementById('sug_category').textContent = sug.category_name || '-';
                        document.getElementById('sug_unit').textContent = `${sug.unit_name} (${sug.unit_abbr})` || '-';
                        document.getElementById('sug_location').textContent = sug.location || '-';

                        const trackingBadge = sug.tracking_type === 'individual'
                            ? '<span class="badge badge-individual">Individual Tracking</span>'
                            : '<span class="badge badge-batch">Batch Tracking</span>';
                        document.getElementById('sug_tracking').innerHTML = sug.tracking_type + ' ' + trackingBadge;

                        document.getElementById('sug_price').textContent = sug.min_price > 0
                            ? 'Rp ' + new Intl.NumberFormat('id-ID').format(sug.min_price)
                            : '-';

                        // Show suggestions
                        suggestions.classList.add('show');
                    } else {
                        aiMessage.textContent = '❌ ' + data.message;
                        suggestions.classList.remove('show');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    aiMessage.textContent = '⚠️ Terjadi kesalahan';
                    suggestions.classList.remove('show');
                });
        }

        function tryKeyword(keyword) {
            input.value = keyword;
            input.focus();
            detectEquipment(keyword);
        }
    </script>
</body>

</html>