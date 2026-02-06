# 🔧 Business Logic untuk Kerusakan (Damage Management)

## 📋 Overview

Sistem SarprasONE memiliki **business logic yang komprehensif** untuk mengelola kerusakan peralatan/sarana prasarana sekolah. Proses kerusakan terintegrasi dengan sistem peminjaman (borrowing) dan pengembalian (returns).

---

## 🎯 Flow Utama Business Logic

### **Alur Lengkap:**

```
Peminjaman → Pengembalian → Inspeksi Kondisi → Rekam Kerusakan → Update Status Equipment
```

---

## 📊 Tingkat Kondisi (Condition Levels)

Sistem menggunakan **5 tingkat kondisi** untuk equipment:

| Kondisi | Enum Value | Keterangan | Status Peminjaman |
|---------|-----------|------------|-------------------|
| ✅ Baik | `baik` | Peralatan dalam kondisi normal | ✅ Bisa dipinjam |
| ⚠️ Rusak Ringan | `rusak_ringan` | Kerusakan minor, masih bisa digunakan | ⚠️ Admin decide |
| ❌ Rusak Berat | `rusak_berat` | Kerusakan parah, tidak bisa digunakan | ❌ Tidak bisa dipinjam |
| 🔍 Hilang | `hilang` | Peralatan hilang | ❌ Stock berkurang |
| 🔧 Maintenance | `maintenance` | Sedang dalam perbaikan | ❌ Sementara tidak tersedia |

---

## 🔄 Business Logic Flow Detail

### **1️⃣ Saat Pengembalian (Return Process)**

**File:** `src/models/Return.php` → Method: `recordReturn()`

#### **Step-by-step:**

```php
1. USER mengembalikan equipment
2. OPERATOR/ADMIN melakukan inspeksi
3. SISTEM mencatat kondisi equipment saat dikembalikan:
   - Baik ✅
   - Rusak Ringan ⚠️
   - Rusak Berat ❌
   - Hilang 🔍
```

#### **Data yang Dicatat:**

Tabel: `returns`

| Field | Type | Keterangan | Mandatory |
|-------|------|------------|-----------|
| `borrowing_id` | INT | ID peminjaman terkait | ✅ YES |
| `return_date` | DATE | Tanggal pengembalian | ✅ YES |
| `returned_quantity` | INT | Jumlah yang dikembalikan | ✅ YES |
| `condition_on_return` | ENUM | Kondisi saat dikembalikan | ✅ YES |
| `damage_description` | TEXT | Deskripsi detail kerusakan | ⚠️ If damaged |
| `damage_photo` | VARCHAR(255) | Foto dokumentasi kerusakan | ⚠️ If damaged |
| `damage_category` | VARCHAR(100) | Kategori kerusakan | ⚠️ If damaged |
| `inspected_by` | INT | ID user yang inspeksi | ✅ YES |
| `notes` | TEXT | Catatan tambahan | ❌ OPTIONAL |

#### **Validasi:**

```php
✅ Borrowing harus ada
✅ Borrowing belum pernah dikembalikan (status != 'returned')
✅ Returned quantity <= borrowed quantity
✅ Jika condition != 'baik', wajib ada damage_description
```

---

### **2️⃣ Update Equipment Condition**

**File:** `src/models/Return.php` (line 143-155)

#### **Logic:**

```php
IF (condition_on_return != 'baik') {
    // 1. Insert ke condition_history
    INSERT INTO condition_history (
        equipment_id,
        return_id,
        previous_condition,
        new_condition,
        description,
        photo,
        recorded_by
    )
    
    // 2. Update equipment current_condition
    UPDATE equipment 
    SET current_condition = new_condition 
    WHERE id = equipment_id;
}
```

#### **Key Points:**

- ✅ **Otomatis:** Kondisi equipment diupdate otomatis saat pengembalian
- 📊 **History Tracking:** Semua perubahan kondisi dicatat di `condition_history`
- 🔒 **Audit Trail:** Siapa yang mencatat, kapan, dan bukti foto

---

### **3️⃣ Impact terhadap Stock & Borrowing**

#### **Update Borrowing Status:**

```php
UPDATE borrowings 
SET status = 'returned', 
    actual_return_date = [return_date]
WHERE id = borrowing_id;
```

#### **Impact terhadap Available Stock:**

Equipment dengan kondisi **rusak_berat** atau **hilang** → **Tidak bisa dipinjam lagi**

**View:** `v_available_equipment`

```sql
SELECT 
    e.stock - COALESCE(borrowed_qty, 0) as available_stock
FROM equipment e
WHERE current_condition IN ('baik', 'rusak_ringan')  -- Hanya yang masih layak
```

---

## 📈 Analytics & Reporting

### **1️⃣ Damage Statistics (Per Equipment)**

**View:** `v_equipment_damage_stats`

```sql
SELECT 
    e.id,
    e.code,
    e.name,
    COUNT(r.id) as total_returns,
    SUM(CASE WHEN r.condition_on_return != 'baik' THEN 1 ELSE 0 END) as damage_count,
    SUM(CASE WHEN r.condition_on_return = 'rusak_ringan' THEN 1 ELSE 0 END) as minor_damage_count,
    SUM(CASE WHEN r.condition_on_return = 'rusak_berat' THEN 1 ELSE 0 END) as major_damage_count,
    SUM(CASE WHEN r.condition_on_return = 'hilang' THEN 1 ELSE 0 END) as lost_count
FROM equipment e
GROUP BY e.id;
```

**Use Case:**
- ✅ Identifikasi equipment yang **sering rusak**
- ✅ Damage rate calculation
- ✅ Rekomendasi penggantian equipment

---

### **2️⃣ Damage Trend (Monthly)**

**View:** `v_damage_trend_monthly`

**File:** `public/api/analytics/damage_trend.php`

```sql
SELECT 
    DATE_FORMAT(return_date, '%Y-%m') as month,
    SUM(CASE WHEN condition_on_return = 'rusak_ringan' THEN 1 ELSE 0 END) as rusak_ringan,
    SUM(CASE WHEN condition_on_return = 'rusak_berat' THEN 1 ELSE 0 END) as rusak_berat,
    SUM(CASE WHEN condition_on_return = 'hilang' THEN 1 ELSE 0 END) as hilang
FROM returns
GROUP BY month
ORDER BY month DESC
LIMIT 12;
```

**Use Case:**
- 📊 Chart tren kerusakan bulanan
- 📈 Analisis pola kerusakan
- 🎯 Prediksi maintenance schedule

---

### **3️⃣ Category Damage Stats**

**View:** `v_category_damage_stats`

```sql
SELECT 
    c.name as category_name,
    COUNT(r.id) as total_returns,
    SUM(CASE WHEN r.condition_on_return != 'Baik' THEN 1 ELSE 0 END) as damaged_count,
    ROUND(damaged_count * 100.0 / total_returns, 2) as damage_rate
FROM categories c
JOIN equipment e ON c.id = e.category_id
JOIN returns r ON ...
GROUP BY c.id
ORDER BY damage_rate DESC;
```

**Use Case:**
- 📊 Kategori mana yang paling sering rusak
- 💰 Budget planning untuk replacement
- 🎯 Focus area untuk improvement

---

## 🔐 Permission & Access Control

### **Yang Bisa Melakukan Inspeksi:**

| Role | Create Damage Report | View Damage Stats | Export Report |
|------|---------------------|-------------------|---------------|
| Admin | ✅ YES | ✅ YES | ✅ YES |
| Operator | ✅ YES | ✅ YES | ❌ NO |
| User/Teacher | ❌ NO | ⚠️ Own only | ❌ NO |
| Student | ❌ NO | ❌ NO | ❌ NO |

---

## 🖼️ Photo Upload Logic

**File:** `public/admin/returns.php`, `public/operator/returns.php`

### **Upload Flow:**

```php
1. User upload foto kerusakan (optional tapi recommended)
2. Foto divalidasi:
   - Format: JPG, JPEG, PNG
   - Max size: 5MB
   - Dimensi: recommended 1920x1080
3. Foto disimpan ke:
   - Local: /uploads/damage_photos/
   - Cloud: Cloudinary (jika enabled)
4. Path disimpan ke database (damage_photo field)
```

### **Security:**

- ✅ File type validation
- ✅ File size limit
- ✅ Rename dengan unique ID
- ✅ Folder permission check
- 🔒 Access control via RBAC

---

## 🎯 Best Practices

### **1️⃣ Saat Inspeksi Pengembalian:**

```
✅ DO:
- Periksa kondisi equipment dengan teliti
- Ambil foto jika ada kerusakan
- Tulis deskripsi detail (lokasi, jenis kerusakan)
- Tentukan kategori kerusakan yang tepat

❌ DON'T:
- Jangan skip inspeksi meski terlihat baik
- Jangan terima pengembalian tanpa dokumentasi jika rusak
- Jangan lupa update actual_return_date
```

### **2️⃣ Damage Description (Best Format):**

```
Format Recommended:
====================
Lokasi Kerusakan: [bagian yang rusak]
Jenis Kerusakan: [patah/pecah/hilang/dll]
Penyebab: [jika diketahui]
Tingkat: [ringan/berat]

Contoh:
"Kursi kaki patah di bagian depan kanan, kemungkinan karena beban berlebih. 
Masih bisa digunakan tapi perlu diperbaiki segera."
```

### **3️⃣ Damage Categories:**

Standar kategori yang digunakan:

- 🔧 **Fisik** - Patah, pecah, retak, sobek
- ⚡ **Fungsional** - Tidak berfungsi, error, rusak mesin
- 💧 **Lingkungan** - Karat, korosi, jamur, basah
- 👤 **User Damage** - Kesalahan user, vandalisme
- ⏰ **Usia** - Aus karena pemakaian normal
- ❓ **Lainnya** - Kerusakan tidak terkategori

---

## 🔄 Integration dengan Sistem Lain

### **1️⃣ Borrowing System:**

```
Kerusakan → Borrowing Status 'returned' → Stock tersedia lagi
```

### **2️⃣ Maintenance System:**

```
Rusak Ringan → Create Maintenance Job → Status 'maintenance' → Repair → Status 'baik'
```

### **3️⃣ Complaint System:**

```
User Report Complaint → Admin Verify → Jika real damage → Create Return/Damage Record
```

### **4️⃣ Audit Log:**

```php
logActivity(
    getCurrentUserId(), 
    'RECORD_RETURN', 
    'Mencatat pengembalian: [equipment] (Kondisi: [condition])'
);
```

---

## 📱 UI/UX Implementation

### **Admin/Operator Returns Page:**

**File:** `public/admin/returns.php`, `public/operator/returns.php`

#### **Form Components:**

```html
1. Select Borrowing (bisa scan barcode)
2. Return Date Picker
3. Returned Quantity Input
4. Condition Dropdown:
   - ✓ Baik (tidak ada kerusakan)
   - ⚠ Rusak Ringan
   - ❌ Rusak Berat  
   - 🔍 Hilang

5. Conditional Fields (tampil jika != Baik):
   - Deskripsi Kerusakan (textarea)
   - Kategori Kerusakan (dropdown)
   - Foto Kerusakan (file upload)

6. Notes (optional)
7. Submit Button
```

#### **Validation JavaScript:**

```javascript
// Jika condition != 'baik', wajib isi damage_description
if (condition !== 'baik' && !damage_description) {
    alert('Deskripsi kerusakan wajib diisi!');
    return false;
}

// Recommended: wajib upload foto jika rusak berat
if (condition === 'rusak_berat' && !damage_photo) {
    if (!confirm('Tidak ada foto kerusakan. Lanjutkan?')) {
        return false;
    }
}
```

---

## 🧪 Testing Checklist

### **Scenario Testing:**

- [ ] ✅ Pengembalian dengan kondisi baik
- [ ] ✅ Pengembalian dengan rusak ringan + foto
- [ ] ✅ Pengembalian dengan rusak berat + deskripsi detail
- [ ] ✅ Pengembalian dengan status hilang (qty berkurang)
- [ ] ✅ View damage statistics di dashboard
- [ ] ✅ Export damage report
- [ ] ✅ Chart damage trend tampil dengan benar
- [ ] ✅ Condition history tercatat
- [ ] ✅ Equipment current_condition terupdate
- [ ] ✅ Stock tidak tersedia untuk equipment rusak berat

---

## 🚀 Future Enhancements (Roadmap)

### **Tier 3+ Features:**

1. **AI Damage Detection**
   - Upload foto → AI analisis tingkat kerusakan
   - Auto-suggest damage category

2. **Damage Cost Calculation**
   - Estimate biaya perbaikan
   - Track total loss value

3. **User Damage Scoring**
   - Track user yang sering merusak equipment
   - Penalty system (deposit, suspension)

4. **Preventive Maintenance**
   - Predict damage dari usage pattern
   - Schedule maintenance sebelum rusak berat

5. **Integration dengan Insurance**
   - Auto claim untuk equipment hilang/rusak berat
   - Track insurance coverage

---

## 📞 Support & Documentation

**Related Files:**
- Model: `src/models/Return.php`
- API: `public/api/analytics/damage_trend.php`
- Admin UI: `public/admin/returns.php`
- Operator UI: `public/operator/returns.php`
- Database Schema: `database/schema.sql`

**Related Tables:**
- `returns` - Main damage records
- `condition_history` - Condition change tracking
- `equipment` - Current condition status
- `borrowings` - Link to borrowing

**Related Views:**
- `v_equipment_damage_stats` - Per-equipment statistics
- `v_damage_trend_monthly` - Monthly trend
- `v_category_damage_stats` - Category-based stats

---

## ✅ Summary

**Business Logic Kerusakan di SarprasONE:**

1. ✅ **Terintegrasi** dengan borrowing & return flow
2. ✅ **Multi-level** condition tracking (5 levels)
3. ✅ **Otomatis** update equipment status
4. ✅ **Komprehensif** damage documentation (description + photo + category)
5. ✅ **Analytics** dengan views & charts
6. ✅ **Audit Trail** lengkap via condition_history
7. ✅ **RBAC** permission untuk setiap role
8. ✅ **Validation** pada setiap step

**Flow Sederhana:**
```
Peminjam kembalikan → Operator inspeksi → Catat kondisi → Sistem auto-update → 
Analytics terupdate → Report tersedia
```

---

**Last Updated:** 2026-02-04
**Version:** 1.0
**Author:** SarprasONE Development Team
