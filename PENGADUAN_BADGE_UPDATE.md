# Update: Badge Notifikasi Pengaduan di Sidebar

## Perubahan yang Dilakukan

### 1. File: `operator_sidebar_modern.php`
- **Ditambahkan**: Query untuk menghitung jumlah pengaduan dengan status 'pending'
- **Ditambahkan**: Badge notifikasi merah di menu "Pengaduan" yang menampilkan jumlah pengaduan pending
- **Lokasi**: Badge muncul di sebelah kanan teks "Pengaduan"

### 2. File: `dashboard.php`
- **Ditambahkan**: Query yang sama untuk menghitung pengaduan pending
- **Ditambahkan**: Badge notifikasi di sidebar yang embedded di dashboard

## Fitur Badge Notifikasi

### Tampilan
- **Warna**: Background merah (`bg-red-500`) dengan teks putih
- **Bentuk**: Rounded pill (`rounded-full`)
- **Posisi**: Di sebelah kanan menu "Pengaduan" menggunakan `ml-auto`
- **Ukuran**: Text xs dengan padding minimal

### Logika
- Badge **hanya muncul** jika ada pengaduan dengan status 'pending' (`$pendingComplaintsCount > 0`)
- Menampilkan **angka** jumlah pengaduan pending
- **Real-time**: Angka akan update setiap kali halaman di-refresh

### Query Database
```php
$pendingComplaintsQuery = "SELECT COUNT(*) as count FROM complaints WHERE status = 'pending'";
$pendingComplaintsCount = $db->query($pendingComplaintsQuery)->fetch()['count'] ?? 0;
```

## Halaman yang Terpengaruh

Karena semua halaman operator menggunakan `operator_sidebar_modern.php`, badge akan muncul di:
- ✅ Dashboard (`dashboard.php`)
- ✅ Peminjaman (`borrowings.php`)
- ✅ Pengembalian (`returns.php`)
- ✅ Pengaduan (`complaints.php`)
- ✅ Profil (`profile.php`)

## Cara Kerja

1. Saat halaman operator dimuat, sistem akan query database untuk menghitung pengaduan pending
2. Jika ada pengaduan pending (count > 0), badge merah dengan angka akan muncul
3. Operator dapat langsung klik menu "Pengaduan" untuk melihat detail
4. Badge berfungsi sebagai **visual indicator** untuk pengaduan yang perlu ditangani

## Screenshot Referensi

Sesuai dengan screenshot yang diberikan user, badge menampilkan angka "1" di menu Pengaduan, menunjukkan ada 1 pengaduan pending yang perlu ditangani.

---

**Tanggal Update**: 2026-01-22
**Status**: ✅ Selesai diimplementasikan
