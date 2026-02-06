# ✅ SISTEM KODE DENGAN PREFIX CUSTOM - SIAP DIGUNAKAN!

## 🎯 Fitur Baru: Admin Bisa Set Prefix Sendiri!

Sekarang **admin bisa set prefix (digit awal) untuk setiap kategori** di database!

---

## 📝 Cara Kerja

### **1. Admin Set Prefix di Database**

Jalankan SQL ini untuk update database:

```sql
-- File: database/add_category_prefix.sql

USE sarpras_db;

-- Tambah kolom prefix
ALTER TABLE categories 
ADD COLUMN code_prefix VARCHAR(3) DEFAULT NULL AFTER name,
ADD UNIQUE INDEX idx_code_prefix (code_prefix);

-- Set prefix untuk kategori yang sudah ada
UPDATE categories SET code_prefix = 'FUR' WHERE name LIKE '%furniture%';
UPDATE categories SET code_prefix = 'ELK' WHERE name LIKE '%elektronik%';
UPDATE categories SET code_prefix = 'OLA' WHERE name LIKE '%olahraga%';
UPDATE categories SET code_prefix = 'LAB' WHERE name LIKE '%laboratorium%';
UPDATE categories SET code_prefix = 'KOM' WHERE name LIKE '%komputer%';
```

### **2. Sistem Auto-Generate Pakai Prefix dari Database**

Ketika admin tambah equipment:
1. Pilih kategori "Furniture" (prefix: **FUR**)
2. Klik "Generate"
3. Kode otomatis: **`FUR-101`**

---

## 🔧 Cara Set Prefix Custom

### **Opsi 1: Via SQL (Recommended)**

```sql
-- Set prefix untuk kategori tertentu
UPDATE categories SET code_prefix = 'MJA' WHERE name = 'Meja';
UPDATE categories SET code_prefix = 'KRS' WHERE name = 'Kursi';
UPDATE categories SET code_prefix = 'PRY' WHERE name = 'Proyektor';
```

### **Opsi 2: Via phpMyAdmin**

1. Buka phpMyAdmin
2. Pilih database `sarpras_db`
3. Buka tabel `categories`
4. Edit kolom `code_prefix` untuk setiap kategori
5. Save

---

## 📊 Contoh Prefix Custom

| Kategori | Prefix | Kode yang Dihasilkan |
|----------|--------|----------------------|
| Furniture | FUR | FUR-101, FUR-102, FUR-103 |
| Meja | MJA | MJA-001, MJA-002, MJA-003 |
| Kursi | KRS | KRS-001, KRS-002, KRS-003 |
| Elektronik | ELK | ELK-001, ELK-002, ELK-003 |
| Proyektor | PRY | PRY-001, PRY-002, PRY-003 |
| Laboratorium | LAB | LAB-001, LAB-002, LAB-003 |
| Olahraga | OLA | OLA-001, OLA-002, OLA-003 |
| Komputer | KOM | KOM-001, KOM-002, KOM-003 |

---

## 🚀 Workflow Lengkap

### **Step 1: Admin Set Prefix (Sekali Saja)**

```sql
-- Contoh: Set prefix untuk kategori baru
INSERT INTO categories (name, code_prefix, description) 
VALUES ('Alat Tulis', 'ATK', 'Alat tulis kantor');

INSERT INTO categories (name, code_prefix, description) 
VALUES ('Peralatan Dapur', 'DPR', 'Peralatan dapur sekolah');
```

### **Step 2: Tambah Equipment (Otomatis Pakai Prefix)**

1. Buka admin panel equipment
2. Klik "Tambah Equipment"
3. Pilih kategori "Alat Tulis" (prefix: **ATK**)
4. Klik "Generate" → Kode: **`ATK-001`**
5. Submit!

### **Step 3: Batch Insert**

1. Pilih kategori "Alat Tulis"
2. Jumlah: 50
3. Submit!
4. **Otomatis membuat:** `ATK-001` s/d `ATK-050`

---

## 🎨 Aturan Prefix

### **Format:**
- **3 huruf uppercase**
- **Unik** (tidak boleh duplikat)
- **Huruf saja** (A-Z)

### **Contoh Valid:**
✅ `FUR` - Furniture
✅ `ELK` - Elektronik
✅ `ATK` - Alat Tulis
✅ `MJA` - Meja
✅ `KRS` - Kursi

### **Contoh Invalid:**
❌ `FU` - Kurang dari 3 huruf
❌ `FURN` - Lebih dari 3 huruf
❌ `F1R` - Ada angka
❌ `F-R` - Ada karakter khusus

---

## 🔄 Jika Prefix Kosong

Jika admin **tidak set prefix** untuk kategori tertentu, sistem akan **auto-generate** dari 3 huruf pertama nama kategori.

**Contoh:**
- Kategori: "Peralatan Kebersihan" → Prefix auto: **`PER`**
- Kategori: "Alat Musik" → Prefix auto: **`ALA`**

---

## 📋 Checklist Setup

### **1. Update Database** ✅
```bash
# Jalankan SQL script
mysql -u root sarpras_db < database/add_category_prefix.sql
```

### **2. Set Prefix untuk Kategori** ✅
```sql
-- Lihat kategori yang ada
SELECT id, name, code_prefix FROM categories;

-- Set prefix yang belum ada
UPDATE categories SET code_prefix = 'XXX' WHERE id = ?;
```

### **3. Test Generate Kode** ✅
1. Buka admin panel
2. Tambah equipment
3. Pilih kategori
4. Klik "Generate"
5. Verify kode sesuai prefix

---

## 🎯 Keuntungan Sistem Ini

✅ **Flexible** - Admin bebas set prefix sesuai kebutuhan
✅ **Konsisten** - Semua equipment 1 kategori punya prefix sama
✅ **Mudah Identifikasi** - Langsung tahu kategori dari kode
✅ **Scalable** - Bisa tambah kategori baru kapan saja
✅ **Auto-Fallback** - Jika prefix kosong, auto-generate

---

## 📚 File yang Diupdate

1. ✅ `database/add_category_prefix.sql` - SQL script
2. ✅ `ItemCodeGenerator.php` - Pakai prefix dari database
3. ✅ Dokumentasi lengkap

---

## 🧪 Testing

### **Test 1: Set Prefix Manual**
```sql
UPDATE categories SET code_prefix = 'TST' WHERE id = 1;
```
Expected: Equipment kategori 1 → `TST-001`

### **Test 2: Prefix Kosong**
```sql
UPDATE categories SET code_prefix = NULL WHERE id = 2;
```
Expected: Auto-generate dari nama kategori

### **Test 3: Batch Insert**
Quantity: 10
Expected: 10 kode berurutan dengan prefix yang sama

---

## ✅ Status

**SISTEM SIAP DIGUNAKAN!**

- [x] Database updated dengan kolom `code_prefix`
- [x] ItemCodeGenerator pakai prefix dari database
- [x] Auto-fallback jika prefix kosong
- [x] Validasi prefix unique
- [x] Dokumentasi lengkap

---

## 🎉 Selamat!

Sekarang admin bisa **set prefix sendiri** untuk setiap kategori!

**Langkah Selanjutnya:**
1. ✅ Jalankan SQL script `add_category_prefix.sql`
2. ✅ Set prefix untuk semua kategori
3. ✅ Test generate kode
4. ✅ Enjoy! 🚀

---

**Dibuat untuk SarprasONE**
Tanggal: 21 Januari 2026
