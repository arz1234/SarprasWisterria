# 📘 PANDUAN LENGKAP: Individual Item Tracking System
## SarprasONE v2.0 - Professional Asset Management

---

## 🎯 **APA YANG BARU?**

### **SEBELUM (Sistem Lama):**
```
Equipment: Kursi Kelas
Stock: 40
Status: Baik
```
❌ **Masalah:**
- Tidak bisa track kursi mana yang rusak
- Tidak tahu kursi mana yang sedang dipinjam
- Kondisi semua kursi dianggap sama

### **SESUDAH (Sistem Baru):**
```
Equipment: Kursi Kelas
├─ Item #1: Asset Tag FUR-001-001 | Kondisi: Baik | Tersedia
├─ Item #2: Asset Tag FUR-001-002 | Kondisi: Rusak Ringan | Tersedia
├─ Item #3: Asset Tag FUR-001-003 | Kondisi: Baik | Dipinjam
└─ ... (37 items lagi)
```
✅ **Keunggulan:**
- Setiap kursi punya ID unik
- Track kondisi per kursi
- Tahu kursi mana yang sedang dipinjam
- Bisa track history per item

---

## 📊 **STRUKTUR DATABASE BARU**

### **1. Tabel `units` (Satuan)**
| Column | Type | Description | Example |
|--------|------|-------------|---------|
| id | INT | Primary key | 1 |
| name | VARCHAR(50) | Nama satuan | "Buah" |
| abbreviation | VARCHAR(10) | Singkatan | "pcs" |

**Data Default:**
- Buah (pcs)
- Set (set)
- Unit (unit)
- Paket (pkt)
- Pasang (pair)
- Lusin (dozen)
- Box (box)

### **2. Tabel `equipment_items` (Individual Items)**
| Column | Type | Description |
|--------|------|-------------|
| id | INT | Primary key |
| equipment_id | INT | Link ke equipment master |
| **asset_tag** | VARCHAR(50) | **Tag unik per item** |
| serial_number | VARCHAR(100) | Serial number dari pabrik |
| current_condition | ENUM | Kondisi item ini |
| is_available | BOOLEAN | Tersedia untuk dipinjam? |
| location | VARCHAR | Lokasi spesifik item |
| purchase_date | DATE | Tanggal beli |
| purchase_price | DECIMAL | Harga beli |

### **3. Tabel `borrowing_items` (Detail Peminjaman)**
| Column | Type | Description |
|--------|------|-------------|
| borrowing_id | INT | Link ke borrowings |
| equipment_item_id | INT | Item spesifik yang dipinjam |
| condition_before | ENUM | Kondisi sebelum dipinjam |
| condition_after | ENUM | Kondisi saat dikembalikan |

### **4. Modifikasi Tabel `equipment`**
**Kolom Baru:**
- `unit_id` → Link ke tabel units
- `tracking_type` → 'batch' atau 'individual'

---

## 🔄 **DUA MODE TRACKING**

### **Mode 1: BATCH TRACKING (Seperti Sekarang)**
**Cocok untuk:** Barang yang identik dan tidak perlu track individual
**Contoh:** Pensil, Kertas, Alat tulis kecil

```sql
INSERT INTO equipment (code, name, tracking_type, stock)
VALUES ('ATK-001', 'Pensil 2B', 'batch', 100);
```

### **Mode 2: INDIVIDUAL TRACKING (BARU!)**
**Cocok untuk:** Barang dengan nilai tinggi atau perlu monitoring ketat
**Contoh:** Laptop, Proyektor, Kursi, Meja

```sql
-- 1. Buat equipment master
INSERT INTO equipment (code, name, tracking_type, unit_id)
VALUES ('TIK-010', 'Laptop Dell', 'individual', 3);

-- 2. Tambah individual items
INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, purchase_price)
VALUES 
(10, 'TIK-010-LAP001', 'DELL12345A', 15000000),
(10, 'TIK-010-LAP002', 'DELL12345B', 15000000),
(10, 'TIK-010-LAP003', 'DELL12345C', 15000000);
```

---

## 💡 **CONTOH KASUS NYATA**

### **Kasus 1: 40 Kursi Kelas dengan Kondisi Berbeda**

```sql
-- Step 1: Buat master equipment
INSERT INTO equipment (code, name, category_id, unit_id, tracking_type, location)
VALUES ('FUR-050', 'Kursi Kelas Standard', 4, 1, 'individual', 'Kelas');

-- Step 2: Generate 40 asset tags
-- Contoh manual untuk 5 kursi:
INSERT INTO equipment_items (equipment_id, asset_tag, current_condition, location) VALUES
(LAST_INSERT_ID(), 'FUR-050-001', 'baik', 'Kelas 3A'),
(LAST_INSERT_ID(), 'FUR-050-002', 'baik', 'Kelas 3A'),
(LAST_INSERT_ID(), 'FUR-050-003', 'rusak_ringan', 'Kelas 3B'),
(LAST_INSERT_ID(), 'FUR-050-004', 'baik', 'Kelas 3B'),
(LAST_INSERT_ID(), 'FUR-050-005', 'rusak_berat', 'Gudang');
-- ... dst sampai 40
```

**Hasil:**
```
Equipment: Kursi Kelas Standard (40 unit)
├─ Kondisi Baik: 35 kursi
├─ Rusak Ringan: 3 kursi  → Bisa dipinjam tapi ada catatan
├─ Rusak Berat: 2 kursi   → Tidak bisa dipinjam
└─ Yang Tersedia: 38 kursi
```

### **Kasus 2: Peminjaman Laptop Spesifik**

```sql
-- User mau pinjam laptop, sistem cari yang available
SELECT * FROM equipment_items 
WHERE equipment_id = (SELECT id FROM equipment WHERE code LIKE 'TIK-010%')
AND is_available = 1 
AND current_condition = 'baik'
LIMIT 1;

-- Hasil: TIK-010-LAP001 (Serial: DELL12345A)

-- Buat borrowing dengan item spesifik
INSERT INTO borrowings (user_id, equipment_id, equipment_item_id, quantity, ...)
VALUES (5, 10, 102, 1, ...);

-- Record di borrowing_items
INSERT INTO borrowing_items (borrowing_id, equipment_item_id, condition_before)
VALUES (LAST_INSERT_ID(), 102, 'baik');

-- Update availability
UPDATE equipment_items SET is_available = 0 WHERE id = 102;
```

### **Kasus 3: Pengembalian dengan Kerusakan**

```sql
-- Saat dikembalikan, catat kondisi setelah pemakaian
UPDATE borrowing_items 
SET condition_after = 'rusak_ringan'
WHERE borrowing_id = 25 AND equipment_item_id = 102;

-- Update kondisi item
UPDATE equipment_items 
SET current_condition = 'rusak_ringan',
    is_available = 1
WHERE id = 102;

-- Sistem bisa generate laporan: "Laptop TIK-010-LAP001 rusak saat dipinjam oleh [User]"
```

---

## 📈 **VIEWS UNTUK REPORTING**

### **1. v_equipment_with_items**
Lihat equipment dengan summary items-nya:

```sql
SELECT * FROM v_equipment_with_items;
```

**Output:**
| name | individual_items_count | available_items_count | good_condition_count |
|------|----------------------|---------------------|---------------------|
| Laptop Dell | 10 | 7 | 9 |
| Kursi Kelas | 40 | 38 | 35 |

### **2. v_available_items**
Lihat semua item yang bisa dipinjam:

```sql
SELECT * FROM v_available_items WHERE equipment_name LIKE '%Laptop%';
```

### **3. v_active_borrowings_detailed**
Lihat peminjaman aktif dengan detail items:

```sql
SELECT * FROM v_active_borrowings_detailed;
```

---

## 🎨 **IMPLEMENTASI DI UI**

### **Admin: Tambah Equipment**

```
[ Form Tambah Equipment ]

Nama: [Proyektor EPSON EB-X41]
Kategori: [Perangkat TIK ▼]
**Satuan: [Unit ▼]**
**Tracking Mode: ⚪ Batch (Stock)  ⦿ Individual (Per Item)**

[Jika Individual]
Jumlah Item: [3]
Generate Asset Tags: [✓] Auto  [ ] Manual

Preview Tags:
- TIK-011-PROJ001
- TIK-011-PROJ002
- TIK-011-PROJ003

[Simpan]
```

### **User: Pinjam Equipment**

```
[ Form Peminjaman ]

Equipment: Proyektor EPSON
Stock Tersedia: 2 dari 3 unit

**Pilih Item Spesifik:**
⦿ TIK-011-PROJ001 (Kondisi: Baik) ✓
○ TIK-011-PROJ002 (Kondisi: Rusak Ringan) ⚠
✗ TIK-011-PROJ003 (Sedang dipinjam oleh Budi)

[Ajukan Peminjaman]
```

---

## 🔍 **QUERY BERGUNA**

### **Cek Item yang Sering Rusak**
```sql
SELECT ei.asset_tag, e.name, 
       COUNT(bi.id) as borrow_count,
       SUM(CASE WHEN bi.condition_after != 'baik' THEN 1 ELSE 0 END) as damage_count
FROM equipment_items ei
JOIN equipment e ON ei.equipment_id = e.id
LEFT JOIN borrowing_items bi ON ei.id = bi.equipment_item_id
GROUP BY ei.id
HAVING damage_count > 0
ORDER BY damage_count DESC;
```

### **Laporan Nilai Aset**
```sql
SELECT e.name, 
       COUNT(ei.id) as total_items,
       SUM(ei.purchase_price) as total_value,
       AVG(ei.purchase_price) as avg_price
FROM equipment e
JOIN equipment_items ei ON e.id = ei.equipment_id
GROUP BY e.id;
```

---

## ✅ **KEUNTUNGAN SISTEM BARU**

1. ✅ **Akuntabilitas Jelas** - Tahu siapa yang pinjam item mana
2. ✅ **Track Kondisi Real** - Setiap item kondisinya tercatat
3. ✅ **Laporan Detail** - Bisa analisis per item
4. ✅ **Asset Valuation** - Hitung nilai aset per item
5. ✅ **Maintenance History** - Track service tiap item
6. ✅ **Responsibility** - User tanggung jawab item spesifik
7. ✅ **Audit Ready** - Sesuai standar perusahaan

---

## 🚀 **NEXT STEPS**

1. Update UI untuk support individual tracking
2. Generate asset tags otomatis
3. Barcode/QR scanner untuk asset tags
4. Mobile app untuk scan & borrow
5. Asset depreciation tracking

---

Dibuat dengan ❤️ untuk SarprasONE v2.0
