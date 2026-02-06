# 📱 QR Code System - Fitur Peminjaman dan Pengembalian

## 🎯 Overview

Sistem QR Code untuk memudahkan proses peminjaman dan pengembalian barang di SarprasONE. User dapat generate QR code setelah peminjaman disetujui, dan admin/operator dapat scan QR code tersebut menggunakan kamera web untuk auto-fill form pengembalian.

---

## ✨ Fitur Utama

### 1. **QR Code Generation untuk User**
- ✅ Setelah operator approve peminjaman, user bisa lihat QR code
- ✅ Modal QR code dengan informasi lengkap peminjaman
- ✅ Tombol download untuk save QR code sebagai file PNG
- ✅ QR code valid sampai tanggal pengembalian
- ✅ Validasi overdue - QR expired jika melewati tanggal kembali

### 2. **QR Scanner untuk Admin/Operator**
- ✅ Akses kamera web langsung dari browser
- ✅ Scan QR code peminjaman user
- ✅ Auto-fill form pengembalian berdasarkan data QR
- ✅ Validasi QR code melalui API
- ✅ Error handling jika QR tidak valid

---

## 🔄 Flow Process

![QR Flow Diagram](../../../.gemini/antigravity/brain/qr_flow_diagram.png)

### **Alur Peminjaman:**
1. User meminjam barang via UI
2. Operator approve peminjaman
3. Modal QR code otomatis muncul di halaman user
4. User dapat:
   - Melihat QR code
   - Download QR sebagai file PNG
   - Melihat detail peminjaman

### **Alur Pengembalian:**
1. User datang membawa/menunjukkan QR code
2. Admin/Operator buka halaman Returns
3. Klik tombol **"Scan QR"**
4. Browser minta izin akses kamera
5. Arahkan kamera ke QR code user
6. System validasi QR code
7. Form otomatis terisi dengan:
   - Nama peminjam
   - Nama barang
   - Jumlah yang dipinjam
8. Admin verify kondisi barang
9. Submit pengembalian

---

## 📂 File yang Dimodifikasi

### **User Side:**
- `public/user/borrowings.php`
  - Modal QR code dengan tombol download
  - JavaScript untuk download QR sebagai PNG
  - Display QR code dari API

### **Admin/Operator Side:**
- `public/admin/returns.php`
  - Tombol "Scan QR" di form pengembalian
  - Modal scanner dengan akses kamera
  - QR validation via API
  - Auto-fill form logic

- `public/operator/returns.php`
  - Sama seperti admin returns
  - Operator juga bisa scan QR

### **API:**
- `public/api/qrcode.php`
  - Action: `generate_borrowing` - Generate QR untuk borrowing
  - Action: `scan` - Validate scanned QR code
  - Return borrowing data untuk auto-fill

---

## 🛠️ Teknologi yang Digunakan

### **QR Scanner Library:**
```javascript
html5-qrcode
```
- CDN: `https://unpkg.com/html5-qrcode`
- Support: Chrome, Firefox, Safari, Edge
- Feature: Access device camera, decode QR code

### **QR Generator API:**
- Google Chart API
- URL: `https://chart.googleapis.com/chart`
- Format: PNG image
- Size: Configurable (default 350x350)

---

## 📱 Cara Menggunakan

### **Untuk User:**

1. **Setelah Peminjaman Disetujui:**
   - Buka halaman "Riwayat Peminjaman"
   - Cari peminjaman dengan status "Approved" atau "Active"
   - Klik tombol **"Tunjukkan QR"**

2. **Di Modal QR Code:**
   - Lihat QR code yang ter-generate
   - Baca informasi peminjaman
   - Klik **"Download QR"** untuk save sebagai file
   - QR code akan ter-download sebagai PNG

3. **Saat Pengembalian:**
   - Bawa QR code (print atau tampilkan di HP)
   - Tunjukkan ke admin/operator
   - Tunggu admin scan dan verify

### **Untuk Admin/Operator:**

1. **Buka Halaman Returns:**
   - Admin: `/admin/returns.php`
   - Operator: `/operator/returns.php`

2. **Scan QR Code:**
   - Klik tombol **"Scan QR"** di samping dropdown peminjaman
   - Izinkan akses kamera saat browser meminta
   - Arahkan kamera ke QR code user
   - Tunggu sampai ter-detect (otomatis)

3. **Verifikasi:**
   - Form otomatis terisi dengan data peminjaman
   - Cek kondisi barang
   - Isi detail pengembalian
   - Submit form

---

## 🔐 Security & Validation

### **QR Code Security:**
- ✅ QR code berisi data JSON ter-encode
- ✅ Validasi di server side melalui API
- ✅ Check borrowing_id exists dan valid
- ✅ Verify borrowing status (approved/active)
- ✅ Check overdue status

### **Scanner Security:**
- ✅ Hanya admin/operator yang bisa akses scanner
- ✅ Require user authentication
- ✅ API validation sebelum auto-fill
- ✅ Error handling untuk QR invalid

### **Data yang Di-encode di QR:**
```json
{
  "type": "borrowing",
  "borrowing_id": 123,
  "user_id": 45,
  "user_name": "John Doe",
  "equipment_id": 67,
  "equipment_name": "Laptop Dell",
  "equipment_code": "LP-001",
  "quantity": 1,
  "borrow_date": "2024-01-25",
  "return_date": "2024-02-01"
}
```

---

## 🎨 UI/UX Features

### **Modal QR Code (User):**
- Modern, clean design
- Large QR code (350x350px)
- Borrowing details display
- Clear instructions
- Download button with icon
- Close button

### **QR Scanner Modal (Admin):**
- Full-screen kamera preview
- Real-time scanning status
- Modern rounded design
- Clear error messages
- One-click close

### **Auto-Fill Animation:**
- Smooth transition saat form terisi
- Success alert dengan detail
- Visual feedback saat scan berhasil

---

## 🐛 Error Handling

### **Common Errors & Solutions:**

| Error | Cause | Solution |
|-------|-------|----------|
| "Gagal mengakses kamera" | Browser tidak diberi izin | Allow camera access di browser settings |
| "QR Code tidak valid" | QR bukan dari system | Pastikan scan QR dari SarprasONE |
| "QR Code expired" | Melewati tanggal kembali | Hubungi admin untuk proses manual |
| "Borrowing tidak ditemukan" | ID tidak ada di database | Generate QR baru atau hubungi admin |

---

## 📊 Browser Compatibility

| Browser | Version | Support |
|---------|---------|---------|
| Chrome | 60+ | ✅ Full Support |
| Firefox | 55+ | ✅ Full Support |
| Safari | 11+ | ✅ Full Support |
| Edge | 79+ | ✅ Full Support |
| Mobile Chrome | Latest | ✅ Full Support |
| Mobile Safari | Latest | ✅ Full Support |

**Note:** Semua browser harus support:
- getUserMedia API (camera access)
- HTML5 Canvas
- Promise/Async-Await

---

## 🚀 Future Enhancements

### **Planned Features:**
- [ ] Bulk QR generation untuk multiple borrowings
- [ ] QR code dengan logo SarprasONE
- [ ] Email QR code ke user setelah approval
- [ ] Print label dengan QR + borrowing details
- [ ] Scan history tracking
- [ ] Analytics dashboard untuk QR usage
- [ ] PWA support untuk QR scanner offline

---

## 📝 Testing Checklist

### **User Side:**
- [ ] QR code muncul setelah approval
- [ ] Download QR berhasil
- [ ] QR code valid dan readable
- [ ] Overdue validation bekerja
- [ ] Modal responsive di mobile

### **Admin Side:**
- [ ] Scanner dapat akses kamera
- [ ] QR detection bekerja
- [ ] Auto-fill form akurat
- [ ] Error handling proper
- [ ] Modal dapat ditutup dengan baik

### **API:**
- [ ] Generate borrowing QR berhasil
- [ ] Scan validation bekerja
- [ ] Return correct borrowing data
- [ ] Handle invalid QR gracefully
- [ ] Log scan activity

---

## 📞 Support

Jika ada masalah atau pertanyaan:
1. Check dokumentasi ini terlebih dahulu
2. Lihat console browser untuk error details
3. Check API logs untuk validation issues
4. Contact developer team

---

**Created by:** SarprasONE Development Team  
**Last Updated:** 25 Januari 2026  
**Version:** 1.0.0
