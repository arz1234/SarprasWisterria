# SarprasONE - School Infrastructure Management System
## TIER 1 Implementation

![Version](https://img.shields.io/badge/version-1.0.0-blue)
![PHP](https://img.shields.io/badge/PHP-8.0+-purple)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange)

### 📋 Deskripsi

SarprasONE adalah sistem manajemen sarana dan prasarana sekolah yang komprehensif dengan fokus pada **Asset Condition Tracking** sebagai pengganti sistem denda. Sistem ini dirancang untuk membantu sekolah dalam mengelola peminjaman, pengembalian, dan kondisi aset dengan lebih efektif.

### ✨ Fitur Utama TIER 1

#### 🔐 Autentikasi & Manajemen Akun
- Login multi-role (Admin, Operator, Pengguna)
- Logout
- CRUD User (Admin only)
- Ubah Password

#### 📊 Manajemen Data Master
- CRUD Kategori Sarpras
- CRUD Data Alat/Equipment (dengan kondisi tracking)
- Melihat daftar sarpras tersedia

#### 📦 Manajemen Peminjaman
- Melihat sarpras yang bisa dipinjam
- Mengajukan peminjaman
- Riwayat peminjaman
- Approve/Reject peminjaman (Admin/Operator)
- **Pencegahan Double Booking**
- **Update Stok Otomatis**

#### ↩️ Manajemen Pengembalian & Kondisi Alat
- Mencatat pengembalian sarpras
- **Inspeksi & Pencatatan Kondisi Alat** (Baik/Rusak Ringan/Rusak Berat/Hilang)
- Input laporan kerusakan detail dengan foto
- Riwayat pengembalian & kondisi alat

#### 📢 Manajemen Pengaduan
- Mengajukan pengaduan
- Riwayat pengaduan
- Ubah status pengaduan
- Tambah catatan/tindak lanjut

#### 📈 Laporan & Analitik
- Laporan Peminjaman (dengan filter tanggal)
- Laporan Pengaduan (dengan filter status)
- **Asset Health Report** (kondisi alat, alat sering rusak, maintenance tracking)

---

## 🚀 Instalasi & Setup

### Persyaratan Sistem

- **Web Server**: Apache 2.4+
- **PHP**: 8.0 atau lebih tinggi
- **Database**: MySQL 5.7+ atau MariaDB 10.3+
- **XAMPP**: Recommended untuk development

### Langkah Instalasi

#### 1. Clone/Download Project

```bash
# Letakkan di folder htdocs XAMPP
cd C:\ApacheXampp\htdocs
# Pastikan folder bernama SarprasONE
```

#### 2. Setup Database

1. Buka **phpMyAdmin** (http://localhost/phpmyadmin)
2. Import database schema:
   ```sql
   # Jalankan file: database/schema.sql
   ```
3. Import seed data:
   ```sql
   # Jalankan file: database/seed.sql
   ```

Atau via command line:
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

#### 3. Konfigurasi Database

Edit file `Aplikasi/src/config/database.php` jika diperlukan:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'sarpras_db');
define('DB_USER', 'root');
define('DB_PASS', '');  // Sesuaikan dengan password MySQL Anda
```

#### 4. Set Permissions

Pastikan folder `Aplikasi/public/uploads/` memiliki write permission:

```bash
chmod -R 755 Aplikasi/public/uploads/
```

Di Windows (XAMPP), biasanya sudah otomatis.

#### 5. Akses Aplikasi

Buka browser dan akses:
```
http://localhost/SarprasONE/Aplikasi/public/login.php
```

---

## 👥 Akun Demo

### Admin
- **Username**: `admin`
- **Password**: `admin123`
- **Akses**: Full access ke semua fitur

### Operator/Petugas
- **Username**: `operator1`
- **Password**: `admin123`
- **Akses**: Peminjaman, pengembalian, pengaduan

### Pengguna Umum
- **Username**: `user1`
- **Password**: `admin123`
- **Akses**: Browse sarpras, pinjam, pengaduan

---

## 📁 Struktur Folder

```
SarprasONE/
├── Aplikasi/
│   ├── public/                 # Public files (entry point)
│   │   ├── css/
│   │   │   └── style.css      # Main stylesheet
│   │   ├── js/
│   │   │   └── main.js        # Main JavaScript
│   │   ├── uploads/           # File uploads (photos)
│   │   ├── login.php          # Login page
│   │   ├── logout.php         # Logout handler
│   │   ├── admin/             # Admin pages
│   │   ├── operator/          # Operator pages
│   │   └── user/              # User pages
│   │
│   └── src/
│       ├── config/            # Configuration files
│       │   ├── database.php   # Database connection
│       │   ├── auth.php       # Authentication
│       │   ├── constants.php  # App constants
│       │   └── helpers.php    # Helper functions
│       │
│       ├── models/            # Data models
│       │   ├── User.php
│       │   ├── Category.php
│       │   ├── Equipment.php
│       │   ├── Borrowing.php
│       │   ├── Return.php
│       │   ├── Complaint.php
│       │   └── Report.php
│       │
│       └── views/
│           └── layouts/       # Reusable layouts
│               ├── header.php
│               ├── footer.php
│               ├── admin_sidebar.php
│               ├── operator_sidebar.php
│               └── user_sidebar.php
│
└── database/
    ├── schema.sql             # Database structure
    └── seed.sql               # Sample data
```

---

## 🔧 Fitur Teknis

### Security Features
- ✅ Password hashing (bcrypt)
- ✅ CSRF token protection
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ Input sanitization
- ✅ Session management with timeout
- ✅ Role-based access control

### Asset Condition Tracking
- ✅ Kondisi alat saat pengembalian (Baik/Rusak/Hilang)
- ✅ Foto dokumentasi kerusakan
- ✅ Riwayat kondisi per alat
- ✅ Statistik kerusakan
- ✅ Rekomendasi maintenance

### Double Booking Prevention
- ✅ Cek ketersediaan real-time
- ✅ Validasi tanggal peminjaman
- ✅ Stok otomatis update

### Activity Logging
- ✅ Login/logout tracking
- ✅ CRUD operations logging
- ✅ Borrowing & return logging
- ✅ IP address & user agent tracking

---

## 📊 Database Schema

### Main Tables
- `users` - User management
- `categories` - Equipment categories
- `equipment` - Asset master data
- `borrowings` - Borrowing requests
- `returns` - Return records
- `condition_history` - Asset condition tracking
- `complaints` - User complaints
- `complaint_notes` - Follow-up notes
- `activity_logs` - System audit trail

### Views
- `v_available_equipment` - Available stock calculation
- `v_active_borrowings` - Active borrowing details
- `v_equipment_damage_stats` - Damage frequency statistics

---

## 🎨 UI/UX Features

- ✨ Modern gradient design
- 📱 Fully responsive (mobile, tablet, desktop)
- 🎭 Smooth animations
- 🎨 Color-coded status badges
- 📊 Statistics cards
- 🖼️ Image preview for uploads
- ⚡ Real-time form validation
- 🔔 Flash messages & alerts

---

## 📖 User Guide

### Untuk Admin

1. **Manajemen User**: Tambah, edit, hapus user dengan role berbeda
2. **Manajemen Kategori**: Organisir sarpras berdasarkan kategori
3. **Manajemen Equipment**: Input data alat dengan kondisi awal
4. **Approve Peminjaman**: Review dan setujui/tolak permintaan peminjaman
5. **Catat Pengembalian**: Inspeksi kondisi alat saat dikembalikan
6. **Kelola Pengaduan**: Update status dan tambah tindak lanjut
7. **Lihat Laporan**: Asset Health Report untuk perencanaan maintenance

### Untuk Operator

1. **Approve Peminjaman**: Setujui/tolak permintaan
2. **Catat Pengembalian**: Inspeksi dan catat kondisi
3. **Kelola Pengaduan**: Update status pengaduan

### Untuk Pengguna

1. **Browse Sarpras**: Lihat sarpras yang tersedia
2. **Ajukan Peminjaman**: Pilih alat, tentukan tanggal, jelaskan tujuan
3. **Lihat Riwayat**: Cek status peminjaman Anda
4. **Buat Pengaduan**: Laporkan kerusakan atau masalah sarpras

---

## 🐛 Troubleshooting

### Database Connection Error
```
Solution: Periksa kredensial database di config/database.php
```

### Upload Folder Permission Error
```
Solution: Set write permission untuk folder public/uploads/
chmod -R 755 Aplikasi/public/uploads/
```

### Session Timeout
```
Solution: Ubah SESSION_TIMEOUT di config/constants.php
Default: 3600 seconds (1 hour)
```

### Blank Page / 500 Error
```
Solution: 
1. Enable error reporting di php.ini
2. Cek error log Apache
3. Pastikan semua file PHP tidak ada syntax error
```

---

## 📝 Changelog

### Version 1.0.0 (TIER 1)
- ✅ Complete authentication system
- ✅ Multi-role user management
- ✅ Equipment CRUD with condition tracking
- ✅ Borrowing workflow with double booking prevention
- ✅ Return management with condition inspection
- ✅ Complaint management system
- ✅ Asset Health reporting
- ✅ Activity logging
- ✅ Modern responsive UI

---

## 👨‍💻 Developer

**Project**: SarprasONE TIER 1  
**Technology Stack**: PHP 8, MySQL, Vanilla CSS/JS  
**Architecture**: MVC Pattern  
**Security**: OWASP Best Practices  

---

## 📄 License

This project is developed for educational purposes as part of school infrastructure management system implementation.

---

## 🙏 Acknowledgments

- TIER 1 requirements specification
- Modern web design principles
- PHP best practices
- Security-first development approach

---

## 📞 Support

Untuk pertanyaan atau bantuan:
1. Cek dokumentasi di folder `Dokumentasi/`
2. Review kode di folder `Aplikasi/src/`
3. Periksa database schema di `database/schema.sql`

---

**Happy Managing! 🎉**
