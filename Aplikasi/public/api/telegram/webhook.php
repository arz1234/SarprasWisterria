<?php
/**
 * Telegram Webhook Handler
 * SarprasONE - School Infrastructure Management System
 * 
 * This file handles incoming messages from Telegram Bot
 */

require_once __DIR__ . '/../../src/helpers/TelegramBot.php';
require_once __DIR__ . '/../../src/config/database.php';

// Get the incoming update from Telegram
$content = file_get_contents("php://input");
$update = json_decode($content, true);

// Log the update for debugging
file_put_contents(__DIR__ . '/../../logs/telegram_webhook.log', date('Y-m-d H:i:s') . " - " . $content . "\n", FILE_APPEND);

if (!$update) {
    http_response_code(200);
    exit;
}

$bot = new TelegramBot();
$message = $update['message'] ?? null;
$callbackQuery = $update['callback_query'] ?? null;

// Handle text messages
if ($message && isset($message['text'])) {
    $chatId = $message['chat']['id'];
    $text = $message['text'];
    $username = $message['from']['username'] ?? null;
    $firstName = $message['from']['first_name'] ?? '';

    // Handle commands
    if (strpos($text, '/') === 0) {
        handleCommand($bot, $chatId, $text, $username, $firstName);
    } else {
        // Handle regular text
        handleText($bot, $chatId, $text, $username);
    }
}

// Handle callback queries (inline button clicks)
if ($callbackQuery) {
    $chatId = $callbackQuery['message']['chat']['id'];
    $data = $callbackQuery['data'];
    $callbackId = $callbackQuery['id'];

    handleCallback($bot, $chatId, $data, $callbackId);
}

http_response_code(200);

/**
 * Handle bot commands
 */
function handleCommand($bot, $chatId, $command, $username, $firstName)
{
    $parts = explode(' ', $command);
    $cmd = strtolower($parts[0]);

    switch ($cmd) {
        case '/start':
            $welcome = "👋 <b>Selamat datang di SarprasONE Bot!</b>\n\n";
            $welcome .= "Halo {$firstName}! Saya adalah bot notifikasi untuk sistem manajemen sarana dan prasarana sekolah.\n\n";
            $welcome .= "<b>Fitur Bot:</b>\n";
            $welcome .= "🔔 Notifikasi otomatis untuk:\n";
            $welcome .= "  • Persetujuan/penolakan peminjaman\n";
            $welcome .= "  • Pengingat pengembalian\n";
            $welcome .= "  • Update pengaduan\n";
            $welcome .= "  • Jadwal maintenance\n\n";
            $welcome .= "<b>Perintah yang tersedia:</b>\n";
            $welcome .= "/link - Hubungkan akun dengan Telegram\n";
            $welcome .= "/status - Cek status peminjaman aktif\n";
            $welcome .= "/help - Tampilkan bantuan\n";
            $welcome .= "/info - Info tentang bot\n\n";
            $welcome .= "Silakan gunakan /link untuk menghubungkan akun Anda!";

            $keyboard = $bot->createReplyKeyboard([
                [['text' => '📱 Link Akun'], ['text' => '📊 Status']],
                [['text' => '❓ Help'], ['text' => 'ℹ️ Info']]
            ]);

            $bot->sendMessage($chatId, $welcome, 'HTML', $keyboard);
            break;

        case '/help':
            $help = "<b>📚 Panduan Penggunaan Bot</b>\n\n";
            $help .= "<b>1. Menghubungkan Akun</b>\n";
            $help .= "Gunakan perintah: /link [user_id] [verification_code]\n";
            $help .= "Contoh: /link 123 ABC123\n\n";
            $help .= "<b>2. Cek Status</b>\n";
            $help .= "Gunakan perintah: /status\n";
            $help .= "Untuk melihat peminjaman aktif Anda\n\n";
            $help .= "<b>3. Notifikasi Otomatis</b>\n";
            $help .= "Setelah akun terhubung, Anda akan menerima notifikasi untuk:\n";
            $help .= "• Peminjaman disetujui/ditolak\n";
            $help .= "• Pengingat pengembalian\n";
            $help .= "• Update pengaduan\n\n";
            $help .= "Butuh bantuan? Hubungi admin sistem.";

            $bot->sendMessage($chatId, $help);
            break;

        case '/info':
            $info = "<b>ℹ️ Tentang SarprasONE Bot</b>\n\n";
            $info .= "🤖 Nama: SarprasONE Notification Bot\n";
            $info .= "📦 Versi: 1.0\n";
            $info .= "🏫 Sistem: School Infrastructure Management\n\n";
            $info .= "Bot ini dibuat untuk memudahkan komunikasi antara sistem SarprasONE dengan pengguna melalui Telegram.\n\n";
            $info .= "Dikembangkan dengan ❤️ untuk kemudahan manajemen sarana prasarana sekolah.";

            $bot->sendMessage($chatId, $info);
            break;

        case '/link':
            // Expected format: /link [user_id] [verification_code]
            if (count($parts) < 3) {
                $msg = "❌ <b>Format salah!</b>\n\n";
                $msg .= "Gunakan: /link [user_id] [verification_code]\n\n";
                $msg .= "Dapatkan user_id dan kode verifikasi dari halaman profil Anda di website SarprasONE.\n\n";
                $msg .= "Contoh: /link 123 ABC123";
                $bot->sendMessage($chatId, $msg);
                break;
            }

            $userId = intval($parts[1]);
            $verificationCode = $parts[2];

            // Verify the code and link account
            $result = linkUserAccount($userId, $verificationCode, $chatId, $username);
            $bot->sendMessage($chatId, $result['message']);
            break;

        case '/status':
            $user = $bot->getUserByChatId($chatId);
            if (!$user) {
                $msg = "❌ Akun Anda belum terhubung!\n\n";
                $msg .= "Gunakan perintah /link untuk menghubungkan akun.";
                $bot->sendMessage($chatId, $msg);
                break;
            }

            $status = getUserBorrowingStatus($user['id']);
            $bot->sendMessage($chatId, $status);
            break;

        default:
            $msg = "❓ Perintah tidak dikenali.\n\n";
            $msg .= "Gunakan /help untuk melihat daftar perintah yang tersedia.";
            $bot->sendMessage($chatId, $msg);
    }
}

/**
 * Handle regular text messages
 */
function handleText($bot, $chatId, $text, $username)
{
    // Map button text to commands
    $commandMap = [
        '📱 Link Akun' => '/link',
        '📊 Status' => '/status',
        '❓ Help' => '/help',
        'ℹ️ Info' => '/info'
    ];

    if (isset($commandMap[$text])) {
        handleCommand($bot, $chatId, $commandMap[$text], $username, '');
    } else {
        $msg = "Maaf, saya tidak mengerti pesan Anda.\n\n";
        $msg .= "Gunakan /help untuk melihat daftar perintah.";
        $bot->sendMessage($chatId, $msg);
    }
}

/**
 * Handle callback queries (button clicks)
 */
function handleCallback($bot, $chatId, $data, $callbackId)
{
    // Answer callback query
    $bot->makeRequest('answerCallbackQuery', ['callback_query_id' => $callbackId]);

    // Handle different callback actions
    if (strpos($data, 'view_borrowing_') === 0) {
        $borrowingId = str_replace('view_borrowing_', '', $data);
        $details = getBorrowingDetails($borrowingId);
        $bot->sendMessage($chatId, $details);
    }
}

/**
 * Link user account with Telegram
 */
function linkUserAccount($userId, $verificationCode, $chatId, $username)
{
    try {
        $db = getDB();

        // Check if verification code is valid
        $stmt = $db->prepare("
            SELECT id, name, telegram_verification_code 
            FROM users 
            WHERE id = ? AND telegram_verification_code = ?
        ");
        $stmt->execute([$userId, $verificationCode]);
        $user = $stmt->fetch();

        if (!$user) {
            return [
                'success' => false,
                'message' => "❌ <b>Verifikasi gagal!</b>\n\nUser ID atau kode verifikasi salah. Pastikan Anda menggunakan kode yang benar dari halaman profil."
            ];
        }

        // Update user with Telegram info
        $stmt = $db->prepare("
            UPDATE users 
            SET telegram_chat_id = ?, 
                telegram_username = ?,
                telegram_verification_code = NULL
            WHERE id = ?
        ");
        $stmt->execute([$chatId, $username, $userId]);

        return [
            'success' => true,
            'message' => "✅ <b>Akun berhasil terhubung!</b>\n\nHalo {$user['name']}! Akun Telegram Anda telah terhubung dengan SarprasONE.\n\nAnda akan menerima notifikasi untuk semua aktivitas peminjaman, pengembalian, dan pengaduan."
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => "❌ Error: " . $e->getMessage()
        ];
    }
}

/**
 * Get user's borrowing status
 */
function getUserBorrowingStatus($userId)
{
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT b.*, e.name as equipment_name, e.code as equipment_code
            FROM borrowings b
            JOIN equipment e ON b.equipment_id = e.id
            WHERE b.user_id = ? AND b.status IN ('approved', 'active')
            ORDER BY b.borrow_date DESC
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        $borrowings = $stmt->fetchAll();

        if (empty($borrowings)) {
            return "📊 <b>Status Peminjaman</b>\n\nTidak ada peminjaman aktif saat ini.";
        }

        $message = "📊 <b>Status Peminjaman Aktif</b>\n\n";
        foreach ($borrowings as $b) {
            $statusEmoji = $b['status'] == 'approved' ? '✅' : '🔄';
            $message .= "{$statusEmoji} <b>{$b['equipment_name']}</b>\n";
            $message .= "   Kode: {$b['equipment_code']}\n";
            $message .= "   Jumlah: {$b['quantity']}\n";
            $message .= "   Tanggal pinjam: {$b['borrow_date']}\n";
            $message .= "   Harus kembali: {$b['return_date']}\n";
            $message .= "   Status: " . ucfirst($b['status']) . "\n\n";
        }

        return $message;
    } catch (PDOException $e) {
        return "❌ Error mengambil data: " . $e->getMessage();
    }
}

/**
 * Get borrowing details
 */
function getBorrowingDetails($borrowingId)
{
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT b.*, e.name as equipment_name, e.code as equipment_code, e.location
            FROM borrowings b
            JOIN equipment e ON b.equipment_id = e.id
            WHERE b.id = ?
        ");
        $stmt->execute([$borrowingId]);
        $b = $stmt->fetch();

        if (!$b) {
            return "❌ Data peminjaman tidak ditemukan.";
        }

        $message = "📋 <b>Detail Peminjaman</b>\n\n";
        $message .= "📦 Alat: {$b['equipment_name']}\n";
        $message .= "🔢 Kode: {$b['equipment_code']}\n";
        $message .= "📍 Lokasi: {$b['location']}\n";
        $message .= "🔢 Jumlah: {$b['quantity']}\n";
        $message .= "📅 Tanggal pinjam: {$b['borrow_date']}\n";
        $message .= "📅 Tanggal kembali: {$b['return_date']}\n";
        $message .= "📝 Tujuan: {$b['purpose']}\n";
        $message .= "📊 Status: " . ucfirst($b['status']);

        return $message;
    } catch (PDOException $e) {
        return "❌ Error: " . $e->getMessage();
    }
}
