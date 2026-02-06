<?php
/**
 * Telegram Bot Setup & Management Page
 * SarprasONE - School Infrastructure Management System
 */

session_start();
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/helpers/TelegramBot.php';

requireAdmin();

$bot = new TelegramBot();
$message = '';
$messageType = '';

// Handle webhook setup
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'set_webhook':
            $webhookUrl = $_POST['webhook_url'] ?? TELEGRAM_WEBHOOK_URL;
            $result = $bot->setWebhook($webhookUrl);
            if ($result && $result['ok']) {
                $message = 'Webhook berhasil diatur!';
                $messageType = 'success';
            } else {
                $message = 'Gagal mengatur webhook: ' . ($result['description'] ?? 'Unknown error');
                $messageType = 'error';
            }
            break;

        case 'delete_webhook':
            $result = $bot->deleteWebhook();
            if ($result && $result['ok']) {
                $message = 'Webhook berhasil dihapus!';
                $messageType = 'success';
            } else {
                $message = 'Gagal menghapus webhook.';
                $messageType = 'error';
            }
            break;

        case 'test_message':
            $testChatId = $_POST['test_chat_id'] ?? '';
            if ($testChatId) {
                $testMsg = "🧪 <b>Test Message from SarprasONE</b>\n\n";
                $testMsg .= "Ini adalah pesan test dari sistem SarprasONE.\n";
                $testMsg .= "Jika Anda menerima pesan ini, berarti bot berhasil terhubung!\n\n";
                $testMsg .= "Waktu: " . date('Y-m-d H:i:s');

                $result = $bot->sendMessage($testChatId, $testMsg);
                if ($result && $result['ok']) {
                    $message = 'Pesan test berhasil dikirim!';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal mengirim pesan test.';
                    $messageType = 'error';
                }
            }
            break;
    }
}

// Get bot info
$botInfo = $bot->getMe();
$webhookInfo = $bot->getWebhookInfo();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram Bot Setup - SarprasONE</title>
    <link rel="stylesheet" href="../css/admin-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .card h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }

        .info-item label {
            display: block;
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-item .value {
            font-size: 16px;
            color: #333;
            font-weight: 500;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.active {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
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
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .code-block {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            border: 1px solid #e0e0e0;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 500;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <a href="dashboard.php" class="back-link">← Kembali ke Dashboard</a>

        <div class="header">
            <h1>🤖 Telegram Bot Setup</h1>
            <p>Konfigurasi dan kelola Telegram Bot untuk notifikasi sistem</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Bot Information -->
        <div class="card">
            <h2>📊 Informasi Bot</h2>
            <?php if ($botInfo && $botInfo['ok']): ?>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Bot Name</label>
                        <div class="value">
                            <?= htmlspecialchars($botInfo['result']['first_name']) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Username</label>
                        <div class="value">@
                            <?= htmlspecialchars($botInfo['result']['username']) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Bot ID</label>
                        <div class="value">
                            <?= htmlspecialchars($botInfo['result']['id']) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Status</label>
                        <div class="value">
                            <?= $botInfo['result']['can_join_groups'] ? '<span class="status-badge active">Active</span>' : '<span class="status-badge inactive">Inactive</span>' ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <p style="color: #dc3545;">⚠️ Tidak dapat terhubung ke bot. Pastikan token sudah benar.</p>
            <?php endif; ?>
        </div>

        <!-- Webhook Information -->
        <div class="card">
            <h2>🔗 Status Webhook</h2>
            <?php if ($webhookInfo && $webhookInfo['ok']): ?>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Webhook URL</label>
                        <div class="value" style="word-break: break-all; font-size: 13px;">
                            <?= !empty($webhookInfo['result']['url']) ? htmlspecialchars($webhookInfo['result']['url']) : '<em>Tidak diatur</em>' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Status</label>
                        <div class="value">
                            <?= !empty($webhookInfo['result']['url']) ? '<span class="status-badge active">Active</span>' : '<span class="status-badge inactive">Not Set</span>' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Pending Updates</label>
                        <div class="value">
                            <?= $webhookInfo['result']['pending_update_count'] ?? 0 ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Last Error</label>
                        <div class="value">
                            <?= !empty($webhookInfo['result']['last_error_message']) ? htmlspecialchars($webhookInfo['result']['last_error_message']) : '<em>Tidak ada error</em>' ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Webhook Setup -->
        <div class="card">
            <h2>⚙️ Pengaturan Webhook</h2>
            <form method="POST">
                <input type="hidden" name="action" value="set_webhook">
                <div class="form-group">
                    <label>Webhook URL</label>
                    <input type="url" name="webhook_url" value="<?= htmlspecialchars(TELEGRAM_WEBHOOK_URL) ?>"
                        placeholder="https://yourdomain.com/api/telegram/webhook.php">
                    <small style="color: #666; margin-top: 5px; display: block;">
                        ⚠️ Untuk development lokal, gunakan tools seperti ngrok untuk expose localhost ke internet.
                    </small>
                </div>
                <button type="submit" class="btn btn-primary">🔗 Set Webhook</button>
            </form>

            <form method="POST" style="margin-top: 20px;">
                <input type="hidden" name="action" value="delete_webhook">
                <button type="submit" class="btn btn-danger">🗑️ Delete Webhook</button>
            </form>
        </div>

        <!-- Test Message -->
        <div class="card">
            <h2>🧪 Test Pesan</h2>
            <form method="POST">
                <input type="hidden" name="action" value="test_message">
                <div class="form-group">
                    <label>Chat ID Tujuan</label>
                    <input type="text" name="test_chat_id" placeholder="Masukkan Telegram Chat ID" required>
                    <small style="color: #666; margin-top: 5px; display: block;">
                        💡 Dapatkan Chat ID dengan mengirim pesan ke bot, lalu cek di webhook log.
                    </small>
                </div>
                <button type="submit" class="btn btn-success">📤 Kirim Test Message</button>
            </form>
        </div>

        <!-- Integration Guide -->
        <div class="card">
            <h2>📚 Panduan Integrasi</h2>

            <h3 style="margin-top: 20px; margin-bottom: 10px;">1. Token Telegram Bot</h3>
            <div class="code-block">
                Token:
                <?= htmlspecialchars(TELEGRAM_BOT_TOKEN) ?>
            </div>

            <h3 style="margin-top: 20px; margin-bottom: 10px;">2. Setup untuk Development (ngrok)</h3>
            <div class="code-block">
                # Download ngrok dari https://ngrok.com/<br>
                # Jalankan ngrok untuk expose port 80<br>
                ngrok http 80<br>
                <br>
                # Copy URL yang diberikan (misal: https://abc123.ngrok.io)<br>
                # Gunakan URL tersebut + path webhook:<br>
                https://abc123.ngrok.io/SarprasONE/Aplikasi/public/api/telegram/webhook.php
            </div>

            <h3 style="margin-top: 20px; margin-bottom: 10px;">3. Cara User Menghubungkan Akun</h3>
            <ol style="margin-left: 20px; line-height: 1.8;">
                <li>User membuka halaman Profil di website</li>
                <li>Klik tombol "Link Telegram Account"</li>
                <li>Copy kode verifikasi yang muncul</li>
                <li>Buka bot di Telegram dan kirim: <code>/link [user_id] [kode_verifikasi]</code></li>
                <li>Akun terhubung dan siap menerima notifikasi!</li>
            </ol>

            <h3 style="margin-top: 20px; margin-bottom: 10px;">4. Fitur Notifikasi</h3>
            <ul style="margin-left: 20px; line-height: 1.8;">
                <li>✅ Notifikasi persetujuan peminjaman</li>
                <li>❌ Notifikasi penolakan peminjaman</li>
                <li>🔔 Pengingat pengembalian</li>
                <li>📝 Update status pengaduan</li>
                <li>🔧 Reminder maintenance (untuk admin/operator)</li>
            </ul>
        </div>
    </div>
</body>

</html>