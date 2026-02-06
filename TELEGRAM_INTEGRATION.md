# 🤖 Telegram Bot Integration - SarprasONE

## 📋 Overview
Integrasi Telegram Bot untuk sistem SarprasONE memberikan notifikasi otomatis melalui Telegram untuk berbagai event dalam sistem.

## 🎯 Fitur Utama

### 1. **Notifikasi Otomatis**
- ✅ Persetujuan peminjaman
- ❌ Penolakan peminjaman  
- 🔔 Pengingat pengembalian
- 📝 Update status pengaduan
- 🔧 Reminder maintenance (admin/operator)

### 2. **Interaksi via Bot**
- `/start` - Memulai bot dan melihat panduan
- `/link [user_id] [code]` - Menghubungkan akun Telegram
- `/status` - Cek status peminjaman aktif
- `/help` - Bantuan penggunaan bot
- `/info` - Informasi tentang bot

## 📁 File Structure

```
SarprasONE/
├── Aplikasi/
│   ├── src/
│   │   ├── config/
│   │   │   └── telegram_config.php          # Konfigurasi bot
│   │   └── helpers/
│   │       └── TelegramBot.php              # Class utama bot
│   └── public/
│       ├── admin/
│       │   └── telegram_setup.php           # Halaman setup admin
│       ├── api/
│       │   └── telegram/
│       │       └── webhook.php              # Webhook handler
│       └── user/
│           └── profile.php                  # Halaman link akun (updated)
└── database/
    └── telegram_schema.sql                  # Database schema
```

## 🔧 Setup & Installation

### 1. Database Setup

Jalankan SQL schema untuk menambah field Telegram ke tabel users:

```bash
mysql -u root -p sarpras_db < database/telegram_schema.sql
```

Atau via phpMyAdmin, copy paste isi file `telegram_schema.sql`.

### 2. Konfigurasi Bot

File config sudah terset di `src/config/telegram_config.php`:
- **Bot Token**: `8319765518:AAELJ5QvsZdCg1bi5iWKhkg5j2I175w4p-s`
- **Bot Username**: `@SarprasONE_Bot` (sesuaikan dengan bot Anda)

### 3. Setup Webhook (untuk Production)

#### Option A: Deploy ke Server Public
1. Upload project ke server dengan domain public
2. Akses: `http://yourdomain.com/SarprasONE/Aplikasi/public/admin/telegram_setup.php`
3. Masukkan webhook URL: `http://yourdomain.com/SarprasONE/Aplikasi/public/api/telegram/webhook.php`
4. Klik "Set Webhook"

#### Option B: Development dengan ngrok
```bash
# 1. Download ngrok dari https://ngrok.com/
# 2. Jalankan ngrok
ngrok http 80

# 3. Copy URL yang diberikan (misal: https://abc123.ngrok.io)
# 4. Set webhook URL di halaman setup:
https://abc123.ngrok.io/SarprasONE/Aplikasi/public/api/telegram/webhook.php
```

### 4. Test Bot

1. Buka Telegram
2. Cari bot Anda (misalnya `@SarprasONE_Bot`)
3. Kirim `/start` untuk memulai
4. Ikuti instruksi dari bot

## 👤 Cara User Menghubungkan Akun

### Langkah 1: Generate Kode Verifikasi
1. User login ke website
2. Buka halaman **Profil**
3. Scroll ke section **"Link Akun Telegram"**
4. Klik tombol **"Generate Kode Verifikasi"**
5. Salin kode verifikasi yang muncul

### Langkah 2: Link via Telegram
1. Buka Telegram
2. Cari bot: `@SarprasONE_Bot`
3. Kirim: `/start`
4. Kirim: `/link [user_id] [kode_verifikasi]`
   - Contoh: `/link 5 ABC123`
5. Tunggu konfirmasi dari bot

### Langkah 3: Verifikasi
- Refresh halaman profil di website
- Status akan berubah menjadi "Akun Terhubung"
- Notifikasi otomatis akan mulai dikirim

## 🔔 Implementasi Notifikasi

### Contoh: Notifikasi Persetujuan Peminjaman

Di file `admin/borrowings.php`, saat approve request:

```php
require_once __DIR__ . '/../../src/helpers/TelegramBot.php';

// ... existing code untuk approve ...

// Send Telegram notification
if ($approvalSuccess) {
    $telegramBot = new TelegramBot();
    $telegramBot->notifyBorrowingApproved($borrowingId);
}
```

### Contoh: Notifikasi Update Pengaduan

Di file `admin/complaints.php`, saat update status:

```php
require_once __DIR__ . '/../../src/helpers/TelegramBot.php';

// ... existing code untuk update status ...

// Send Telegram notification
if ($updateSuccess) {
    $telegramBot = new TelegramBot();
    $telegramBot->notifyComplaintUpdate($complaintId, $newStatus, $notes);
}
```

## 📚 API Reference

### TelegramBot Class Methods

#### Dasar
```php
$bot = new TelegramBot();
```

#### Kirim Pesan
```php
$bot->sendMessage($chatId, $message, $parseMode = 'HTML', $replyMarkup = null);
```

#### Kirim Foto
```php
$bot->sendPhoto($chatId, $photoUrl, $caption = '');
```

#### Link/Unlink User
```php
$bot->linkUserAccount($userId, $chatId, $username);
$bot->getUserChatId($userId);
```

#### Notifikasi Sistem
```php
// Peminjaman
$bot->notifyBorrowingApproved($borrowingId);
$bot->notifyBorrowingRejected($borrowingId, $reason);

// Pengembalian
$bot->notifyReturnReminder($borrowingId, $daysOverdue = 0);

// Pengaduan
$bot->notifyComplaintUpdate($complaintId, $newStatus, $notes);

// Maintenance
$bot->notifyMaintenanceDue($equipmentId, $recipientChatIds);
```

## 🎨 Customization

### Mengubah Pesan Notifikasi

Edit file `src/helpers/TelegramBot.php`, cari method yang relevan dan ubah formatnya:

```php
public function notifyBorrowingApproved($borrowingId) {
    // ...
    $message = "🎉 <b>Peminjaman Disetujui!</b>\n\n";
    $message .= "📦 Alat: {$borrowing['equipment_name']}\n";
    // ... customize disini ...
    
    return $this->sendMessage($borrowing['telegram_chat_id'], $message);
}
```

### Menambahkan Command Baru

Edit file `public/api/telegram/webhook.php`, tambahkan case baru di `handleCommand()`:

```php
case '/mycommand':
    $response = "Your custom response";
    $bot->sendMessage($chatId, $response);
    break;
```

## 🔒 Security

### Best Practices
1. ✅ Token disimpan di config file (jangan commit ke git public)
2. ✅ Verification code random + auto-expire setelah link
3. ✅ Validasi user_id sebelum mengirim notifikasi
4. ✅ HTTPS required untuk webhook di production

### Menonaktifkan Notifikasi

Untuk menonaktifkan sementara, edit `telegram_config.php`:

```php
define('TELEGRAM_NOTIFICATIONS_ENABLED', false);
```

## 🐛 Troubleshooting

### Bot tidak merespon
1. Cek webhook status di halaman setup
2. Pastikan webhook URL accessible dari internet
3. Cek log di `logs/telegram_webhook.log`

### Notifikasi tidak terkirim
1. Pastikan user sudah link akun Telegram
2. Cek `telegram_chat_id` di database
3. Test dengan halaman setup > Test Message

### Webhook error
1. Pastikan PHP curl extension enabled
2. Cek file permissions untuk webhook.php
3. Pastikan SSL certificate valid (untuk production)

## 📊 Testing Checklist

- [ ] Database schema sudah dijalankan
- [ ] Bot token sudah diset
- [ ] Webhook berhasil diatur
- [ ] User bisa generate kode verifikasi
- [ ] Link akun via `/link` command berhasil
- [ ] Notifikasi peminjaman approved terkirim
- [ ] Notifikasi peminjaman rejected terkirim
- [ ] Notifikasi pengaduan update terkirim
- [ ] Command `/status` menampilkan data yang benar
- [ ] Unlink akun berfungsi

## 📞 Support

Untuk bantuan lebih lanjut:
- Cek code di `src/helpers/TelegramBot.php`
- Review webhook handler di `public/api/telegram/webhook.php`
- Test di halaman admin: `admin/telegram_setup.php`

---

**Version**: 1.0  
**Last Updated**: 2026-01-24  
**Developed for**: SarprasONE School Infrastructure Management System
