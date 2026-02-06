# Cara Menambahkan Akun Guru Baru

## Metode 1: Menggunakan Script (Termudah)

### Langkah-langkah:

1. **Buka file `add_teacher.php`** di folder `Aplikasi`

2. **Edit bagian konfigurasi** (baris 13-21):
   ```php
   $newTeacher = [
       'username' => 'pak_budi',           // Ganti dengan username yang diinginkan
       'password' => 'budi123',            // Ganti dengan password
       'full_name' => 'Budi Santoso, S.Pd', // Nama lengkap guru
       'email' => 'budi@sekolah.sch.id',   // Email guru
       'nip' => 'GR002',                   // NIP guru (untuk login)
       'phone' => '081234567890',          // Nomor telepon (opsional)
       'address' => 'Jl. Pendidikan No. 123' // Alamat (opsional)
   ];
   ```

3. **Jalankan script** melalui terminal:
   ```bash
   php add_teacher.php
   ```

4. **Simpan informasi login** yang ditampilkan di layar

### Contoh Output:
```
✅ BERHASIL! Akun guru baru telah dibuat.

========================================
   INFORMASI LOGIN
========================================
ID User      : 10
Username     : pak_budi
NIP          : GR002
Password     : budi123
Nama Lengkap : Budi Santoso, S.Pd
Email        : budi@sekolah.sch.id
Role         : teacher
Status       : Aktif
========================================
```

## Metode 2: Melalui Admin Panel (Jika Tersedia)

1. Login sebagai **Admin**
2. Buka menu **Users** atau **Manajemen Pengguna**
3. Klik **Tambah User Baru**
4. Isi form dengan data guru:
   - Username
   - Password
   - Nama Lengkap
   - Email
   - NIP
   - **Role: Pilih "Teacher" atau "Guru"**
5. Klik **Simpan**

## Metode 3: Manual via Database

Jika ingin menambahkan langsung ke database:

```sql
INSERT INTO users (
    username, 
    password, 
    full_name, 
    email, 
    nip, 
    role, 
    is_active
) VALUES (
    'nama_username',                                    -- Username
    '$2y$10$...',                                       -- Password (harus di-hash dulu!)
    'Nama Lengkap Guru',                               -- Nama lengkap
    'email@sekolah.sch.id',                            -- Email
    'GR003',                                            -- NIP
    'teacher',                                          -- Role (HARUS 'teacher')
    1                                                   -- Status aktif
);
```

⚠️ **PENTING**: Password harus di-hash menggunakan `password_hash()` di PHP!

## Tips Penamaan

### Username
- Gunakan format yang konsisten, contoh:
  - `pak_budi`, `bu_siti`, `guru_matematika`
  - `budi.santoso`, `siti.nurhaliza`
  - Hindari spasi dan karakter khusus

### NIP
- Gunakan format yang konsisten, contoh:
  - `GR001`, `GR002`, `GR003` (untuk guru)
  - `196801012000031001` (NIP resmi)
  - Pastikan unik untuk setiap guru

### Password Default
- Gunakan password yang mudah diingat tapi aman
- Contoh: `guru123`, `nama123`, `nip123`
- **Instruksikan guru untuk mengganti password setelah login pertama**

## Validasi Otomatis

Script `add_teacher.php` akan otomatis:
- ✅ Mengecek apakah username sudah digunakan
- ✅ Mengecek apakah NIP sudah digunakan
- ✅ Meng-hash password dengan aman
- ✅ Set role sebagai 'teacher'
- ✅ Mengaktifkan akun otomatis

## Daftar Guru yang Sudah Ada

Saat ini ada 2 akun guru:

1. **Guru Pertama**
   - Username: `guru`
   - NIP: `GR001`
   - Password: `guru123`
   - Nama: Ibu Guru

2. **Pak Budi** (Baru ditambahkan)
   - Username: `pak_budi`
   - NIP: `GR002`
   - Password: `budi123`
   - Nama: Budi Santoso, S.Pd

## Troubleshooting

### Error: "Username sudah digunakan"
- Ganti username dengan yang lain
- Cek daftar user yang ada di database

### Error: "NIP sudah digunakan"
- Ganti NIP dengan yang lain
- Pastikan NIP unik untuk setiap guru

### Guru tidak bisa login
- Pastikan password benar (case-sensitive)
- Pastikan role = 'teacher' (bukan 'user')
- Pastikan is_active = 1

### Tidak bisa akses halaman teacher
- Pastikan role di database adalah 'teacher'
- Logout dan login ulang
- Clear browser cache

## Keamanan

⚠️ **Penting untuk Keamanan:**

1. **Jangan share password** ke orang lain
2. **Ganti password default** setelah login pertama
3. **Gunakan password yang kuat** (minimal 8 karakter, kombinasi huruf & angka)
4. **Simpan informasi login** di tempat yang aman
5. **Hapus file `add_teacher.php`** setelah selesai menambahkan semua guru (opsional)

## Hak Akses Guru

Guru memiliki akses ke:
- ✅ Dashboard Guru
- ✅ Cari Sarpras
- ✅ Peminjaman Barang
- ✅ Barang Bekas/Afkir (khusus guru)
- ✅ Pengaduan
- ✅ Riwayat Peminjaman

Guru **TIDAK** bisa:
- ❌ Akses Admin Panel
- ❌ Mengelola User
- ❌ Approve/Reject Peminjaman
- ❌ Mengelola Equipment
- ❌ Melihat Laporan Admin
