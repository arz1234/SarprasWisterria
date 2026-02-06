# Informasi Login Guru - SarprasONE

## Kredensial Login Guru

Akun guru telah berhasil dibuat dan dikonfigurasi dengan lengkap. Anda dapat login menggunakan salah satu dari kredensial berikut:

### Opsi 1: Login dengan Username
- **Username**: `guru`
- **Password**: `guru123`

### Opsi 2: Login dengan NIP
- **NIP**: `GR001`
- **Password**: `guru123`

## Fitur yang Tersedia untuk Guru

### 1. Dashboard Guru
- Lokasi: `/SarprasONE/Aplikasi/public/teacher/dashboard.php`
- Fitur:
  - Statistik peminjaman aktif
  - Statistik peminjaman pending
  - Akses cepat ke Barang Bekas/Afkir
  - Riwayat barang yang pernah dipinjam
  - Kategori fasilitas sekolah

### 2. Barang Bekas / Afkir
- Lokasi: `/SarprasONE/Aplikasi/public/teacher/scrap.php`
- Fitur:
  - Melihat daftar barang rusak ringan dan rusak berat
  - Mengajukan penggunaan barang bekas untuk:
    - Kanibalisme sparepart (perbaikan alat lain)
    - Bahan praktek bongkar pasang siswa
    - Proyek daur ulang / kreativitas
  - Status persetujuan pengajuan

### 3. Fitur Umum (Sama dengan User)
- Cari Sarpras
- Riwayat Peminjaman
- Pengaduan

## Barang Bekas yang Tersedia

Saat ini tersedia 4 barang bekas untuk dimanfaatkan:

1. **Proyektor Rusak (Lampu Mati)** - Rusak Berat
   - Stock: 2 unit
   - Cocok untuk kanibal sparepart

2. **Keyboard Komputer (Beberapa Tombol Rusak)** - Rusak Ringan
   - Stock: 5 unit
   - Cocok untuk praktek perbaikan

3. **Mouse Optik (Sensor Rusak)** - Rusak Ringan
   - Stock: 3 unit
   - Bisa dibongkar untuk pembelajaran

4. **Monitor LCD (Layar Retak)** - Rusak Berat
   - Stock: 1 unit
   - Komponen elektronik masih bisa dimanfaatkan

## Perubahan Sistem yang Dilakukan

### 1. Database
- ✓ Ditambahkan role `teacher` ke enum users.role
- ✓ User `guru` dibuat dengan NIP GR001
- ✓ Barang bekas sample telah ditambahkan

### 2. Konfigurasi
- ✓ Konstanta `ROLE_TEACHER` ditambahkan ke `constants.php`
- ✓ Fungsi helper `isTeacher()` dan `requireTeacher()` ditambahkan ke `auth.php`
- ✓ Login function diupdate untuk menyimpan NIP dan NIS ke session
- ✓ Redirect dashboard untuk teacher role

### 3. File yang Diupdate
- `src/config/constants.php` - Tambah ROLE_TEACHER
- `src/config/auth.php` - Tambah helper functions dan NIP/NIS session
- `public/teacher/dashboard.php` - Perbaiki role check
- `public/teacher/scrap.php` - Perbaiki role check dan query

## Cara Menggunakan

1. **Login**
   - Buka `/SarprasONE/Aplikasi/public/login.php`
   - Masukkan username `guru` atau NIP `GR001`
   - Masukkan password `guru123`
   - Klik "MASUK PORTAL"

2. **Akses Barang Bekas**
   - Setelah login, klik card "Barang Bekas / Afkir" di dashboard
   - Lihat daftar barang rusak yang tersedia
   - Klik "Ajukan Pakai" pada barang yang diinginkan
   - Isi tujuan penggunaan
   - Kirim pengajuan
   - Tunggu persetujuan dari admin/operator

## Troubleshooting

Jika mengalami masalah login:
1. Pastikan menggunakan password `guru123` (case-sensitive)
2. Coba gunakan username `guru` bukan NIP
3. Periksa apakah user aktif dengan menjalankan:
   ```bash
   php check_users_login.php
   ```

## Catatan Penting

- Password default: `guru123` (sebaiknya diganti setelah login pertama)
- Role: `teacher` (berbeda dengan `user` biasa)
- NIP: `GR001` (bisa digunakan untuk login)
- Semua fitur telah diuji dan berfungsi dengan baik
