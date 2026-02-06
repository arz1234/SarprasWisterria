# 📘 PANDUAN SETUP DATABASE SARPRASONE DI LARAGON

## 🎯 Langkah-Langkah Setup Database dari Nol

### 1️⃣ Start Laragon
1. Buka **Laragon**
2. Klik **Start All** untuk menjalankan Apache danMySQL
3. Tunggu sampai statusnya **hijau/running**

### 2️⃣ Akses phpMyAdmin
**Cara A - Via Laragon Menu:**
1. Klik kanan icon **Laragon** di system tray
2. Pilih **MySQL** → **phpMyAdmin**
3. Browser akan membuka phpMyAdmin

**Cara B - Via Browser Langsung:**
```
http://localhost/phpmyadmin
```

### 3️⃣ Import Database

**Di phpMyAdmin:**

1. **Klik tab "SQL"** di bagian atas
2. **Copy seluruh isi file:** `database/FULL_SETUP_LARAGON.sql`
3. **Paste** ke kotak SQL
4. **Klik "Go"** atau tekan **Ctrl + Enter**
5. Tunggu sampai selesai (biasanya 2-5 detik)

**ATAU - Import via File:**

1. Klik **"Import"** di menu atas
2. Klik **"Choose File"**
3. Pilih file: `C:\ApacheXampp\htdocs\SarprasONE\database\FULL_SETUP_LARAGON.sql`
4. Klik **"Go"**
5. Tunggu proses selesai

### 4️⃣ Verifikasi Database

Setelah import selesai, cek:

1. **Database `sarpras_db` sudah ada** di daftar kiri
2. Klik database `sarpras_db`
3. Pastikan ada **14 tables**:
   - ✅ users
   - ✅ categories
   - ✅ equipment
   - ✅ borrowings
   - ✅ returns
   - ✅ condition_history
   - ✅ complaints
   - ✅ complaint_notes
   - ✅ activity_logs
   - ✅ landing_page_settings
   - ✅ landing_features
   - ✅ telegram_notifications
   - ✅ 3 views (v_available_equipment, v_active_borrowings, v_equipment_damage_stats)

4Click table **users**, pilih **"Browse"**
5. Pastikan ada **6 users** dengan role berbeda

### 5️⃣ Login ke Aplikasi

Sekarang buka aplikasi di browser:

```
http://localhost/SarprasONE/Aplikasi/public/login.php
```

**Kredensial Login:**

| Role | Username | Password |
|------|----------|----------|
| **Admin** | `admin` | `admin123` |
| **Admin 2** | `adminsarpras` | `admin1234` |
| **Operator** | `operator` | `admin123` |
| **User** | `user` | `admin123` |
| **User 2** | `budi` | `admin123` |
| **User 3** | `siti` | `admin123` |

### 6️⃣ Troubleshooting

**Jika ada error "Connection refused":**
- Pastikan MySQL di Laragon sudah **Start** (hijau)
- Cek port MySQL di Laragon (default: 3306)

**Jika database sudah ada sebelumnya:**
- Script akan **DROP dan CREATE ulang** database
- Semua data lama akan **hilang** (di-replace dengan data fresh)

**Jika login masih gagal:**
1. Buka: `http://localhost/SarprasONE/Aplikasi/public/debug_login.php`
2. Lihat status database dan users
3. Test login di halaman debug tersebut

---

## 📊 Data Yang Sudah Tersedia

Setelah setup, database sudah berisi:

- **6 Users** (2 admin, 1 operator, 3 user)
- **7 Categories** equipment dengan prefix (LAB, BK, TIK, FUR, PLR, OR, MUS)
- **27 Equipment** items dari berbagai kategori
- **4 Borrowings** (2 active, 2 pending)
- **4 Complaints** dengan berbagai status
- **6 Activity Logs**
- **6 Landing Page Features**
- **1 Landing Page Settings** (bisa diedit di admin panel)

---

## ✅ Selesai!

Database sudah siap digunakan. Silakan login dan mulai menggunakan sistem!

**File yang di-generate:**
- `database/FULL_SETUP_LARAGON.sql` - Main setup file
- `login.php` - Sudah diperbaiki (password tidak di-sanitize)
- `auth.php` - Sudah ada detailed logging

**Tools Debug (untuk troubleshooting):**
- `debug_login.php` - List semua users + test passwords
- `test_login_real.php` - Test login step-by-step
- `repair_database.php` - Repair corrupt database

---

🎉 **Selamat! SarprasONE sudah siap digunakan!**
