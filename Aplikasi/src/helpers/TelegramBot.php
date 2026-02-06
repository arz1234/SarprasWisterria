<?php
/**
 * Telegram Bot Helper Class
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/telegram_config.php';
require_once __DIR__ . '/../config/database.php';

class TelegramBot
{
    private $botToken;
    private $apiUrl;
    private $db;

    public function __construct()
    {
        $this->botToken = TELEGRAM_BOT_TOKEN;
        $this->apiUrl = TELEGRAM_API_URL;
        $this->db = getDB();
    }

    /**
     * Send a message to a Telegram user
     */
    public function sendMessage($chatId, $message, $parseMode = 'HTML', $replyMarkup = null)
    {
        if (!TELEGRAM_NOTIFICATIONS_ENABLED) {
            return false;
        }

        $data = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => $parseMode
        ];

        if ($replyMarkup) {
            $data['reply_markup'] = json_encode($replyMarkup);
        }

        return $this->makeRequest('sendMessage', $data);
    }

    /**
     * Send a photo to a Telegram user
     */
    public function sendPhoto($chatId, $photoUrl, $caption = '')
    {
        if (!TELEGRAM_NOTIFICATIONS_ENABLED) {
            return false;
        }

        $data = [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $caption,
            'parse_mode' => 'HTML'
        ];

        return $this->makeRequest('sendPhoto', $data);
    }

    /**
     * Send a document to a Telegram user
     */
    public function sendDocument($chatId, $documentUrl, $caption = '')
    {
        if (!TELEGRAM_NOTIFICATIONS_ENABLED) {
            return false;
        }

        $data = [
            'chat_id' => $chatId,
            'document' => $documentUrl,
            'caption' => $caption,
            'parse_mode' => 'HTML'
        ];

        return $this->makeRequest('sendDocument', $data);
    }

    /**
     * Get bot info
     */
    public function getMe()
    {
        return $this->makeRequest('getMe');
    }

    /**
     * Set webhook
     */
    public function setWebhook($url)
    {
        $data = ['url' => $url];
        return $this->makeRequest('setWebhook', $data);
    }

    /**
     * Delete webhook (for polling)
     */
    public function deleteWebhook()
    {
        return $this->makeRequest('deleteWebhook');
    }

    /**
     * Get webhook info
     */
    public function getWebhookInfo()
    {
        return $this->makeRequest('getWebhookInfo');
    }

    /**
     * Get updates (for polling)
     */
    public function getUpdates($offset = 0, $limit = 100)
    {
        $data = [
            'offset' => $offset,
            'limit' => $limit,
            'timeout' => 30
        ];
        return $this->makeRequest('getUpdates', $data);
    }

    /**
     * Link Telegram chat ID to user account
     */
    public function linkUserAccount($userId, $chatId, $username = null)
    {
        try {
            // Check if user exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            if (!$stmt->fetch()) {
                return ['success' => false, 'message' => 'User not found'];
            }

            // Update or insert telegram_chat_id
            $stmt = $this->db->prepare("
                UPDATE users 
                SET telegram_chat_id = ?, telegram_username = ? 
                WHERE id = ?
            ");
            $stmt->execute([$chatId, $username, $userId]);

            return ['success' => true, 'message' => 'Telegram account linked successfully'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get user's Telegram chat ID
     */
    public function getUserChatId($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT telegram_chat_id FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return $result ? $result['telegram_chat_id'] : null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Get user by Telegram chat ID
     */
    public function getUserByChatId($chatId)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE telegram_chat_id = ?");
            $stmt->execute([$chatId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Send borrowing notification
     */
    public function notifyBorrowingApproved($borrowingId)
    {
        if (!TELEGRAM_NOTIFY_BORROWING)
            return false;

        try {
            $stmt = $this->db->prepare("
                SELECT b.*, u.name as user_name, u.telegram_chat_id, 
                       e.name as equipment_name, e.code as equipment_code
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                WHERE b.id = ?
            ");
            $stmt->execute([$borrowingId]);
            $borrowing = $stmt->fetch();

            if (!$borrowing || !$borrowing['telegram_chat_id']) {
                return false;
            }

            $message = "🎉 <b>Peminjaman Disetujui!</b>\n\n";
            $message .= "📦 Alat: {$borrowing['equipment_name']}\n";
            $message .= "🔢 Kode: {$borrowing['equipment_code']}\n";
            $message .= "🔢 Jumlah: {$borrowing['quantity']}\n";
            $message .= "📅 Tanggal Pinjam: {$borrowing['borrow_date']}\n";
            $message .= "📅 Estimasi Kembali: {$borrowing['return_date']}\n\n";
            $message .= "Silakan ambil alat di lokasi yang telah ditentukan.";

            return $this->sendMessage($borrowing['telegram_chat_id'], $message);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Send borrowing rejection notification
     */
    public function notifyBorrowingRejected($borrowingId, $reason)
    {
        if (!TELEGRAM_NOTIFY_BORROWING)
            return false;

        try {
            $stmt = $this->db->prepare("
                SELECT b.*, u.name as user_name, u.telegram_chat_id, 
                       e.name as equipment_name, e.code as equipment_code
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                WHERE b.id = ?
            ");
            $stmt->execute([$borrowingId]);
            $borrowing = $stmt->fetch();

            if (!$borrowing || !$borrowing['telegram_chat_id']) {
                return false;
            }

            $message = "❌ <b>Peminjaman Ditolak</b>\n\n";
            $message .= "📦 Alat: {$borrowing['equipment_name']}\n";
            $message .= "🔢 Kode: {$borrowing['equipment_code']}\n";
            $message .= "📝 Alasan: {$reason}\n\n";
            $message .= "Silakan hubungi admin untuk informasi lebih lanjut.";

            return $this->sendMessage($borrowing['telegram_chat_id'], $message);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Send return reminder
     */
    public function notifyReturnReminder($borrowingId, $daysOverdue = 0)
    {
        if (!TELEGRAM_NOTIFY_RETURNS)
            return false;

        try {
            $stmt = $this->db->prepare("
                SELECT b.*, u.name as user_name, u.telegram_chat_id, 
                       e.name as equipment_name, e.code as equipment_code
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                WHERE b.id = ?
            ");
            $stmt->execute([$borrowingId]);
            $borrowing = $stmt->fetch();

            if (!$borrowing || !$borrowing['telegram_chat_id']) {
                return false;
            }

            if ($daysOverdue > 0) {
                $message = "⚠️ <b>Pengembalian Terlambat!</b>\n\n";
                $message .= "📦 Alat: {$borrowing['equipment_name']}\n";
                $message .= "📅 Seharusnya dikembalikan: {$borrowing['return_date']}\n";
                $message .= "⏰ Terlambat: {$daysOverdue} hari\n\n";
                $message .= "Segera kembalikan alat untuk menghindari sanksi.";
            } else {
                $message = "🔔 <b>Pengingat Pengembalian</b>\n\n";
                $message .= "📦 Alat: {$borrowing['equipment_name']}\n";
                $message .= "📅 Tanggal pengembalian: {$borrowing['return_date']}\n\n";
                $message .= "Jangan lupa mengembalikan alat tepat waktu!";
            }

            return $this->sendMessage($borrowing['telegram_chat_id'], $message);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Send complaint status update notification
     */
    public function notifyComplaintUpdate($complaintId, $newStatus, $notes = '')
    {
        if (!TELEGRAM_NOTIFY_COMPLAINTS)
            return false;

        try {
            $stmt = $this->db->prepare("
                SELECT c.*, u.name as user_name, u.telegram_chat_id
                FROM complaints c
                JOIN users u ON c.user_id = u.id
                WHERE c.id = ?
            ");
            $stmt->execute([$complaintId]);
            $complaint = $stmt->fetch();

            if (!$complaint || !$complaint['telegram_chat_id']) {
                return false;
            }

            $statusEmoji = [
                'pending' => '⏳',
                'in_progress' => '🔧',
                'completed' => '✅',
                'closed' => '🔒'
            ];

            $message = "{$statusEmoji[$newStatus]} <b>Update Pengaduan</b>\n\n";
            $message .= "📋 Judul: {$complaint['title']}\n";
            $message .= "📍 Lokasi: {$complaint['location']}\n";
            $message .= "📊 Status: " . ucfirst(str_replace('_', ' ', $newStatus)) . "\n";
            if ($notes) {
                $message .= "💬 Catatan: {$notes}\n";
            }
            $message .= "\nTerima kasih atas laporan Anda!";

            return $this->sendMessage($complaint['telegram_chat_id'], $message);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Send maintenance notification to admin/operator
     */
    public function notifyMaintenanceDue($equipmentId, $recipientChatIds = [])
    {
        if (!TELEGRAM_NOTIFY_MAINTENANCE)
            return false;

        try {
            $stmt = $this->db->prepare("
                SELECT e.*, ms.next_maintenance_date
                FROM equipment e
                LEFT JOIN maintenance_schedules ms ON e.id = ms.equipment_id
                WHERE e.id = ?
            ");
            $stmt->execute([$equipmentId]);
            $equipment = $stmt->fetch();

            if (!$equipment) {
                return false;
            }

            $message = "🔧 <b>Jadwal Maintenance</b>\n\n";
            $message .= "📦 Alat: {$equipment['name']}\n";
            $message .= "🔢 Kode: {$equipment['code']}\n";
            $message .= "📅 Tanggal maintenance: {$equipment['next_maintenance_date']}\n\n";
            $message .= "Segera lakukan maintenance untuk menjaga kondisi alat.";

            // Send to all specified recipients
            $results = [];
            foreach ($recipientChatIds as $chatId) {
                $results[] = $this->sendMessage($chatId, $message);
            }

            return $results;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Make API request to Telegram
     */
    private function makeRequest($method, $data = [])
    {
        $url = $this->apiUrl . $method;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            return json_decode($response, true);
        }

        return false;
    }

    /**
     * Format message with user info
     */
    public function formatUserMessage($user, $title, $content)
    {
        $message = "👤 <b>{$title}</b>\n\n";
        $message .= "Pengguna: {$user['name']}\n";
        $message .= "Username: {$user['username']}\n\n";
        $message .= $content;
        return $message;
    }

    /**
     * Create inline keyboard
     */
    public function createInlineKeyboard($buttons)
    {
        return [
            'inline_keyboard' => $buttons
        ];
    }

    /**
     * Create reply keyboard
     */
    public function createReplyKeyboard($buttons, $resizeKeyboard = true, $oneTimeKeyboard = false)
    {
        return [
            'keyboard' => $buttons,
            'resize_keyboard' => $resizeKeyboard,
            'one_time_keyboard' => $oneTimeKeyboard
        ];
    }
}
