# 📝 PANDUAN: Cara Menambahkan Unit Equipment

## Masalah yang Terdeteksi
Modal "Pilih Unit untuk Dipinjam" hanya menampilkan 1 unit padahal seharusnya menampilkan semua unit yang tersedia di database.

## Root Cause
**Database hanya memiliki 1 unit** untuk equipment tersebut (contoh: PC STREAMING).  
Kode aplikasi sudah benar, yang perlu dilakukan adalah **menambahkan unit melalui Admin Panel**.

---

## ✅ SOLUSI: Menambahkan Unit Melalui Admin Panel

### **Step 1: Login sebagai Admin**
1. Login ke `/SarprasONE/Aplikasi/public/login.php`
2. Gunakan akun admin

### **Step 2: Akses Menu Equipment**
1. Klik menu **"Data Alat/Sarpras"** di sidebar
2. Pilih **"Semua Equipment"**
3. Cari equipment yang ingin ditambahkan unitnya (contoh: PC STREAMING)

### **Step 3: Buka Batch Management**
1. Klik tombol **"Kelola Unit"** atau **"Batch Management"** pada equipment
2. Modal akan terbuka menampilkan daftar unit yang ada

### **Step 4: Tambah Unit Baru**
1. Klik tombol **"+ Tambah Unit"**
2. Isi form:
   - **Unit Number**: Nomor unit (auto-increment: #2, #3, #4, dst)
   - **Kondisi**: Pilih kondisi (Baik, Rusak Ringan, Rusak Berat)
   - **Status**: Pilih "Available"
   - **Notes** (opsional): Catatan tentang unit ini
   - **Purchase Date** (opsional): Tanggal pembelian
   - **Purchase Price** (opsional): Harga pembelian

3. Klik **"Simpan"**

### **Step 5: Verifikasi**
1. Refresh halaman atau tutup modal
2. Buka kembali Batch Management
3. Pastikan unit baru muncul dalam daftar
4.  Coba akses dari **user/browse.php** dan klik "Pinjam Langsung"
5. Modal seharusnya sekarang menampilkan semua unit yang telah ditambahkan

---

## 📊 Contoh: Menambahkan 5 Unit PC STREAMING

Jika ingin PC STREAMING memiliki 5 unit:

**Equipment Master:**
- Code: TIK-XXX
- Name: PC STREAMING  
- Stock: 5
- Tracking Type: **individual**

**Units yang perlu ditambahkan:**
1. Unit #1 - Kondisi: Baik (sudah ada)
2. Unit #2 - Kondisi: Baik ← **TAMBAHKAN**
3. Unit #3 - Kondisi: Baik ← **TAMBAHKAN**
4. Unit #4 - Kondisi: Baik ← **TAMBAHKAN**
5. Unit #5 - Kondisi: Baik ← **TAMBAHKAN**

---

## 🔧 Alternatif: Tambah Unit via SQL (Advanced)

Jika admin ingin menambahkan unit secara batch via SQL:

```sql
-- Ambil equipment ID untuk PC STREAMING
SET @equipment_id = (SELECT id FROM equipment WHERE name = 'PC STREAMING' LIMIT 1);

-- Tambahkan Unit #2
INSERT INTO equipment_units (
    equipment_id, 
    unit_number, 
    current_condition, 
    status, 
    notes, 
    created_at, 
    updated_at
) VALUES (
    @equipment_id,
    2,                  -- Unit #2
    'baik',             -- Kondisi
    'available',        -- Status
    'PC Streaming - Unit 2',
    NOW(),
    NOW()
);

-- Tambahkan Unit #3
INSERT INTO equipment_units (equipment_id, unit_number, current_condition, status, notes, created_at, updated_at)
VALUES (@equipment_id, 3, 'baik', 'available', 'PC Streaming - Unit 3', NOW(), NOW());

-- Tambahkan Unit #4
INSERT INTO equipment_units (equipment_id, unit_number, current_condition, status, notes, created_at, updated_at)
VALUES (@equipment_id, 4, 'baik', 'available', 'PC Streaming - Unit 4', NOW(), NOW());

-- Tambahkan Unit #5
INSERT INTO equipment_units (equipment_id, unit_number, current_condition, status, notes, created_at, updated_at)
VALUES (@equipment_id, 5, 'baik', 'available', 'PC Streaming - Unit 5', NOW(), NOW());

-- Verifikasi
SELECT 
    eu.id,
    eu.unit_number,
    e.name as equipment_name,
    eu.current_condition,
    eu.status,
    eu.notes
FROM equipment_units eu
JOIN equipment e ON eu.equipment_id = e.id
WHERE e.name = 'PC STREAMING'
ORDER BY eu.unit_number;
```

---

## ✅ Hasil yang Diharapkan

Setelah menambahkan unit, modal "Pilih Unit untuk Dipinjam" akan menampilkan:

```
Pilih Unit untuk Dipinjam
PC STREAMING

Filter Kondisi: [Semua Kondisi ▼]     Unit dipilih: 0

☑ Unit #1     ✅ Baik     Terakhir update: 4 Feb
☑ Unit #2     ✅ Baik     Terakhir update: 5 Feb
☑ Unit #3     ✅ Baik     Terakhir update: 5 Feb
☑ Unit #4     ✅ Baik     Terakhir update: 5 Feb
☑ Unit #5     ✅ Baik     Terakhir update: 5 Feb
```

---

## 🛠 Troubleshooting

### Masalah: Modal masih hanya menampilkan 1 unit setelah menambahkan

**Solusi:**
1. Clear browser cache (Ctrl + Shift + Del)
2. Hard refresh (Ctrl + F5)
3. Cek database apakah unit sudah masuk:
   ```sql
   SELECT * FROM equipment_units WHERE equipment_id = X;
   ```

### Masalah: Tombol "Kelola Unit" tidak muncul

**Penyebab:** Equipment tracking_type masih 'batch'

**Solusi:** 
1. Edit equipment
2. Ubah Tracking Type menjadi **"Individual"**
3. Simpan
4. Tombol "Kelola Unit" seharusnya muncul

---

## 📞 Support

Jika masih mengalami masalah:
1. Screenshoot halaman admin equipment
2. Screenshoot hasil query: `SELECT * FROM equipment WHERE name = 'PC STREAMING';`
3. Screenshoot hasil query: `SELECT * FROM equipment_units WHERE equipment_id = X;`

---

**Update:** 5 Februari 2026
**Status:** ✅ Aplikasi berfungsi normal, admin perlu menambahkan unit
