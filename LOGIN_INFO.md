# SarprasONE - Informasi Login

## Akun Default

Berikut adalah akun-akun default yang tersedia di sistem SarprasONE:

### 1. **Admin (Owner)**
- **Username**: `admin`
- **Password**: `admin123`
- **Email**: admin@sekolah.sch.id
- **Role**: Administrator
- **Akses**: Full access ke semua fitur sistem

### 2. **Operator 1**
- **Username**: `operator1`
- **Password**: `admin123`
- **Email**: operator@sekolah.sch.id
- **Role**: Operator Sarpras
- **Akses**: Mengelola peminjaman, pengembalian, dan pengaduan

### 3. **Operator 2**
- **Username**: `operator2`
- **Password**: `admin123`
- **Email**: dewi@sekolah.sch.id
- **Role**: Operator Sarpras
- **Nama**: Dewi Lestari

### 4. **Operator 3**
- **Username**: `operator3`
- **Password**: `admin123`
- **Email**: eko@sekolah.sch.id
- **Role**: Operator Sarpras
- **Nama**: Eko Prasetyo

### 5. **User 1**
- **Username**: `user1`
- **Password**: `admin123`
- **Email**: budi@sekolah.sch.id
- **Role**: User
- **Nama**: Budi Santoso

### 6. **User 2**
- **Username**: `user2`
- **Password**: `admin123`
- **Email**: siti@sekolah.sch.id
- **Role**: User
- **Nama**: Siti Nurhaliza

### 7. **User 3**
- **Username**: `user3`
- **Password**: `admin123`
- **Email**: ahmad@sekolah.sch.id
- **Role**: User
- **Nama**: Ahmad Rizki

---

## Catatan Keamanan

⚠️ **PENTING**: Segera ubah password default setelah login pertama kali untuk keamanan sistem!

---

## URL Akses

- **Landing Page**: `http://localhost/SarprasONE/Aplikasi/public/`
- **Login**: `http://localhost/SarprasONE/Aplikasi/public/login.php`
- **Register**: `http://localhost/SarprasONE/Aplikasi/public/register.php`

---

## Fitur Berdasarkan Role

### Admin
✅ Manajemen Pengguna
✅ Manajemen Kategori
✅ Manajemen Equipment
✅ Approval Peminjaman
✅ Manajemen Pengembalian
✅ Manajemen Pengaduan
✅ Laporan & Analytics
✅ Audit Trail
✅ Landing Page Settings

### Operator
✅ Manajemen Equipment
✅ Approval Peminjaman
✅ Manajemen Pengembalian
✅ Manajemen Pengaduan
✅ Laporan

### User
✅ Browse Equipment
✅ Ajukan Peminjaman
✅ Riwayat Peminjaman
✅ Ajukan Pengaduan
✅ Profil User

---

## Perubahan Terbaru

### ✨ Kategori Dinamis di Dashboard
Kategori di halaman utama user sekarang ditampilkan secara **dinamis** dari database, dengan fitur:
- Menampilkan semua kategori yang ada di database
- Menampilkan jumlah item per kategori
- Icon yang sesuai untuk setiap kategori
- Hover effect yang smooth
- Responsive untuk mobile dan desktop

### Kategori yang Tersedia
1. **Alat Laboratorium** - Peralatan untuk kegiatan praktikum laboratorium
2. **Buku dan Referensi** - Buku pelajaran, referensi, dan perpustakaan
3. **Perangkat TIK** - Komputer, laptop, proyektor, dan perangkat teknologi
4. **Furniture** - Meja, kursi, lemari, dan perabotan sekolah
5. **Perlengkapan Ruang** - Perlengkapan kelas dan ruang sekolah
6. **Alat Olahraga** - Peralatan untuk kegiatan olahraga dan ekstrakurikuler
7. **Alat Musik** - Instrumen musik dan peralatan seni

---

## Troubleshooting

### Kategori tidak muncul?
1. Pastikan database sudah di-import dengan benar
2. Periksa koneksi database di `src/config/database.php`
3. Pastikan tabel `categories` memiliki data

### Tidak bisa login?
1. Periksa username dan password (case-sensitive)
2. Pastikan akun dalam status aktif (`is_active = 1`)
3. Clear browser cache dan cookies

### Error saat akses halaman?
1. Pastikan Apache dan MySQL sudah running
2. Periksa error log di `C:\ApacheXampp\apache\logs\error.log`
3. Pastikan semua file PHP tidak ada syntax error

---

**Dibuat**: 2026-01-16
**Versi**: 1.0
