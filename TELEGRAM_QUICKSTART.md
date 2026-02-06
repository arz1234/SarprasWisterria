# 🚀 Quick Start - Telegram Bot Integration

## ⚡ Setup Cepat (5 Menit)

### 1. Setup Database
```bash
# Buka phpMyAdmin, pilih database sarpras_db
# Import file ini:
database/setup_telegram.sql
```

### 2. Akses Halaman Setup
```
URL: http://localhost/SarprasONE/Aplikasi/public/admin/telegram_setup.php
Login sebagai: admin
```

### 3. Untuk Development (Local Testing)
Karena Telegram webhook membutuhkan HTTPS dan public URL, gunakan **ngrok**:

```bash
# Download ngrok: https://ngrok.com/download
# Install dan jalankan:
ngrok http 80

# Copy URL yang muncul, misal: https://abc123.ngrok-free.app
# Di halaman setup, set webhook URL:
https://abc123.ngrok-free.app/SarprasONE/Aplikasi/public/api/telegram/webhook.php
```

### 4. Test Bot
1. Buka Telegram
2. Cari: `@YourBotUsername` (sesuai username bot Anda) 
3. Kirim: `/start`
4. Bot akan merespon!

### 5. Link User Account
1. Login sebagai user biasa
2. Buka halaman **Profil**
3. Klik **"Generate Kode Verifikasi"**
4. Di Telegram, kirim: `/link [user_id] [kode]`
5. Selesai! Notifikasi mulai aktif!

---

## 📝 Token Bot Anda

```
Bot Token: 8319765518:AAELJ5QvsZdCg1bi5iWKhkg5j2I175w4p-s
```

⚠️ **PENTING**: Jangan share token ini ke publik!

---

## 🎯 Fitur yang Sudah Bisa Digunakan

✅ `/start` - Mulai bot  
✅ `/help` - Bantuan  
✅ `/link` - Hubungkan akun  
✅ `/status` - Cek peminjaman aktif  
✅ Notifikasi persetujuan peminjaman  
✅ Notifikasi penolakan peminjaman  
✅ Notifikasi update pengaduan  
✅ Pengingat pengembalian  

---

## 📚 Dokumentasi Lengkap

Lihat file: `TELEGRAM_INTEGRATION.md`

---

## 🆘  Butuh Bantuan?

**Umum:**
- Cek logs di: `Aplikasi/logs/telegram_webhook.log`
- Test webhook di halaman admin setup

**Bot tidak merespon?**
1. Pastikan webhook sudah diset (cek di halaman setup)
2. Pastikan ngrok masih running (jika development)
3. Cek webhook info di halaman setup

**Notifikasi tidak terkirim?**
1. Pastikan user sudah link akun Telegram
2. Cek di halaman profil user, status harus "Akun Terhubung"
3. Test kirim pesan manual di halaman setup

---

Created: 2026-01-24
