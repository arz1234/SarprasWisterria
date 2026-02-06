# 📱 QR Code System Documentation
**SarprasONE - Borrowing & Equipment Management**

---

## 🎯 Overview

Sistem QR Code SarprasONE terdiri dari **2 tipe QR Code**:

### 1. **Equipment QR Code** 🏷️
- Untuk informasi alat/sarpras
- Di-scan untuk:
  - Browse info detail
  - Verifikasi inventory
  - Quick access ke equipment data

### 2. **Borrowing QR Code** 📱
- Untuk proses pengembalian
- User tunjukkan ke Admin/Operator
- Auto-fill data peminjaman & user

---

## 🔄 Flow Lengkap: Dari Pinjam sampai Kembali

### **A. Peminjaman (Borrowing)**
1. User browse alat di `browse.php` atau scan Equipment QR
2. User request peminjaman
3. Admin approve peminjaman
4. Status berubah jadi **"Approved"**

### **B. Pengembalian (Return)**
1. User buka **Riwayat Peminjaman** (`borrowings.php`)
2. User lihat peminjaman dengan status "Approved"
3. User klik tombol **"Tunjukkan QR untuk Pengembalian"**
4. Modal muncul dengan **Borrowing QR Code**
5. User tunjukkan HP ke Admin/Operator
6. Admin scan dengan **Admin QR Scanner** (`admin/qr_scanner.php`)
7. System detect **Borrowing QR** → tampilkan data peminjaman
8. Admin klik **"Proses Pengembalian"**
9. Redirect ke halaman return dengan data pre-filled
10. Admin verifikasi kondisi barang
11. Proses pengembalian selesai ✅

---

## 📂 File Structure

```
SarprasONE/
├── src/
│   └── helpers/
│       └── QRCodeGenerator.php         # Core QR generator class
├── public/
│   ├── api/
│   │   └── qrcode.php                  # QR Code API endpoint
│   ├── admin/
│   │   ├── qr_scanner.php              # Admin QR scanner (multi-purpose)
│   │   ├── qrcode_manager.php          # Equipment QR management
│   │   └── equipment.php               # Equipment with QR buttons
│   ├── user/
│   │   ├── qr_scanner.php              # User QR scanner (browse)
│   │   └── borrowings.php              # User borrowings dengan QR pengembalian
│   └── scanner/
│       └── qr_scanner.php              # Universal scanner
└── database/
    └── qrcode_schema.sql               # Database schema
```

---

## 🔑 QR Data Format

### **Equipment QR Code**
```json
{
  "type": "equipment",
  "id": 5,
  "code": "LAB-001",
  "name": "Mikroskop Binokuler",
  "category_id": 2,
  "location": "Lab Biologi",
  "stock": 10
}
```

### **Borrowing QR Code**
```json
{
  "type": "borrowing",
  "borrowing_id": 123,
  "user_id": 5,
  "user_name": "John Doe",
  "equipment_id": 7,
  "equipment_code": "TIK-001",
  "equipment_name": "Proyektor LCD",
  "borrowed_at": "2024-01-15 10:00:00",
  "return_date": "2024-01-20"
}
```

---

## 🛠️ API Endpoints

### Base URL: `/public/api/qrcode.php`

#### 1. **Generate Equipment QR**
```
GET/POST ?action=generate&equipment_id=5
```
**Response:**
```json
{
  "success": true,
  "qr_url": "https://api.qrserver.com/...",
  "qr_data": "{...}",
  "message": "QR code generated successfully"
}
```

#### 2. **Generate Borrowing QR**
```
GET/POST ?action=generate_borrowing&borrowing_id=123
```
**Response:**
```json
{
  "success": true,
  "qr_url": "https://api.qrserver.com/...",
  "qr_data": "{...}",
  "message": "Borrowing QR code generated successfully"
}
```

#### 3. **Scan QR Code**
```
POST ?action=scan
Body: qr_data={json_string}&scan_type=return
```
**Response (Equipment):**
```json
{
  "success": true,
  "type": "equipment",
  "equipment": {...},
  "message": "QR code scanned successfully"
}
```

**Response (Borrowing):**
```json
{
  "success": true,
  "type": "borrowing",
  "borrowing": {...},
  "message": "Valid borrowing QR code"
}
```

---

## 👥 User Roles & Access

### **User (Regular)**
✅ Browse equipment dengan QR scanner  
✅ Generate Borrowing QR untuk pengembalian  
✅ Tunjukkan QR ke admin  
❌ Tidak bisa scan Borrowing QR  

### **Admin/Operator**
✅ Scan Equipment QR  
✅ Scan Borrowing QR dari user  
✅ Generate equipment QR codes  
✅ Manage QR codes  
✅ Access QR Scanner dengan 3 mode:
   - Cek Info
   - Peminjaman
   - **Pengembalian**

---

## 🎨 UI Components

### **User: Borrowing QR Modal**
**File:** `user/borrowings.php`

**Features:**
- Modal popup dengan QR code besar
- Instruksi step-by-step
- Info peminjaman (alat, user, tanggal)
- Auto-generate saat klik tombol
- Responsive mobile-friendly

**Trigger:**
- Tombol "Tunjukkan QR untuk Pengembalian" (Desktop)
- Tombol dengan icon QR (Mobile)
- Hanya muncul untuk status "Approved"

### **Admin: QR Scanner**
**File:** `admin/qr_scanner.php`

**Features:**
- 3 mode selector:
  - Cek Info
  - Peminjaman
  - **Pengembalian**
- Camera scanner dengan html5-qrcode
- Auto-detect QR type
- Different display untuk Equipment vs Borrowing
- Action buttons sesuai mode

**Detection Logic:**
```javascript
if (data.type === 'borrowing') {
    showBorrowingResult(data.borrowing);
    // Show: Peminjam, Alat, Status
    // Button: "Proses Pengembalian"
} else {
    showResult(data.equipment);
    // Show: Equipment details
    // Button: Sesuai mode
}
```

---

## 💡 Usage Examples

### **Example 1: User Generate Borrowing QR**
```php
// user/borrowings.php
require_once '../../src/helpers/QRCodeGenerator.php';

// Show button for approved borrowings
if ($item['status'] === 'approved'):
?>
    <button onclick="showBorrowingQR(<?= $item['id'] ?>, '<?= $item['equipment_name'] ?>')">
        Tunjukkan QR untuk Pengembalian
    </button>
<?php endif; ?>

// JavaScript
function showBorrowingQR(borrowingId, equipmentName) {
    fetch(`../api/qrcode.php?action=generate_borrowing&borrowing_id=${borrowingId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show QR code image
                qrImage.src = data.qr_url;
                modal.classList.remove('hidden');
            }
        });
}
```

### **Example 2: Admin Scan Borrowing QR**
```php
// admin/qr_scanner.php
// Admin scans QR code dari user

// API detects type automatically
fetch('../api/qrcode.php?action=scan', {
    method: 'POST',
    body: `qr_data=${qrData}&scan_type=return`
})
.then(response => response.json())
.then(data => {
    if (data.type === 'borrowing') {
        // Show borrowing details
        showBorrowingResult(data.borrowing);
        
        // Button action
        function processReturnFromBorrowing() {
            window.location.href = 
                `returns.php?borrowing_id=${borrowing.id}&from_qr=borrowing`;
        }
    }
});
```

---

## 🔐 Validation Rules

### **Borrowing QR Validation**
```php
// QRCodeGenerator::validateBorrowingQR()

✅ Valid jika:
- QR data valid JSON
- Type = "borrowing"
- Borrowing exists di database
- Status = "approved"
- Belum returned

❌ Invalid jika:
- QR format salah
- Type bukan "borrowing"
- Borrowing tidak ditemukan
- Status bukan "approved"
- Sudah di-return (status = "returned")
```

---

## 📊 Database Schema

### **Equipment Table** (Updated)
```sql
ALTER TABLE equipment 
ADD COLUMN has_qr_code TINYINT(1) DEFAULT 0,
ADD COLUMN qr_generated_at DATETIME DEFAULT NULL;
```

### **QR Scan History**
```sql
CREATE TABLE qr_scan_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    scan_type VARCHAR(50) NOT NULL, -- 'check', 'borrow', 'return'
    scanned_by INT DEFAULT NULL,
    scan_location VARCHAR(255),
    scan_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id),
    FOREIGN KEY (scanned_by) REFERENCES users(id)
);
```

---

## 🎯 Benefits

### **Untuk User:**
1. ✅ Tidak perlu mengisi form manual
2. ✅ Proses pengembalian lebih cepat
3. ✅ Cukup tunjukkan HP ke admin
4. ✅ Data otomatis terisi

### **Untuk Admin:**
1. ✅ Verifikasi identitas user lebih mudah
2. ✅ Tidak ada kesalahan input data
3. ✅ Tracking otomatis via scan history
4. ✅ Efficiency meningkat

### **Untuk System:**
1. ✅ Audit trail lengkap
2. ✅ Data consistency terjaga
3. ✅ Integration dengan existing flow
4. ✅ Scalable untuk future features

---

## 🚀 Future Enhancements

1. **Offline QR Support**
   - Generate QR codes offline
   - Sync when online

2. **Multiple Item Return**
   - Scan multiple QR codes
   - Batch return process

3. **QR Analytics**
   - Scan frequency
   - Popular items
   - Return patterns

4. **Custom QR Designs**
   - School logo di QR
   - Color QR codes
   - Custom styling

---

## 🐛 Troubleshooting

### **QR Code tidak muncul**
- Cek internet connection (QR generated online)
- Cek borrowing status = "approved"
- Clear browser cache

### **Scanner tidak bisa scan**
- Allow camera permission di browser
- Pastikan QR code clear & tidak blur
- Cek lighting (butuh cahaya cukup)

### **Wrong QR detected**
- Pastikan scan QR dari SarprasONE
- Type QR harus "borrowing" untuk pengembalian
- Cek QR expiry jika ada

---

**Version:** 2.0  
**Last Updated:** 2026-01-24  
**Developed for:** SarprasONE School Infrastructure Management System
