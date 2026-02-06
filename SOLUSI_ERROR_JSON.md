# ✅ SOLUSI ERROR JSON - LANGKAH MUDAH

## ❌ Error yang Terjadi
```
Terjadi kesalahan: Unexpected token '<', "<br /> <b>"... is not valid JSON
```

## ✅ SOLUSI TERCEPAT (5 Menit)

### **Step 1: Jalankan SQL di phpMyAdmin**

1. Buka: `http://localhost/phpmyadmin`
2. Login (username: `root`, password: kosong)
3. Pilih database: **`sarpras_db`**
4. Klik tab **"SQL"**
5. Copy & Paste SQL ini:

```sql
USE sarpras_db;

-- Tambah kolom code_prefix
ALTER TABLE categories 
ADD COLUMN code_prefix VARCHAR(3) DEFAULT NULL AFTER name;

-- Set prefix otomatis
UPDATE categories 
SET code_prefix = UPPER(SUBSTRING(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 1, 3));

-- Lihat hasil
SELECT id, name, code_prefix FROM categories;
```

6. Klik **"Go"** atau **"Kirim"**
7. **Verify:** Lihat tabel hasil, kolom `code_prefix` harus muncul

---

### **Step 2: Test Generate Kode**

1. Buka: `http://localhost/SarprasONE/Aplikasi/public/admin/equipment.php`
2. Klik "Tambah Equipment"
3. Pilih kategori
4. Klik tombol **"Generate"**
5. **Expected:** Kode muncul tanpa error! (contoh: `FUR-001`)

---

## 🎯 Jika Masih Error

### **Alternatif: Pakai API Simple (Tanpa Setup DB)**

Edit file: `Aplikasi/public/admin/equipment.php`

**Cari baris yang ada `fetch` (sekitar line 400-an):**
```javascript
const response = await fetch(`../api/...`);
```

**Ganti dengan:**
```javascript
const response = await fetch(`../api/item_code_generator_simple.php?action=generate&category_id=${categorySelect.value}`);
```

**File `item_code_generator_simple.php` sudah dibuat dan siap pakai!**

---

## 📊 Hasil yang Diharapkan

### **Setelah Setup:**

**Database:**
```
id | name       | code_prefix
---|------------|-------------
1  | Furniture  | FUR
2  | Elektronik | ELK
3  | Olahraga   | OLA
```

**Generate Kode:**
- Pilih "Furniture" → Kode: `FUR-001`
- Pilih "Elektronik" → Kode: `ELK-001`
- Pilih "Olahraga" → Kode: `OLA-001`

---

## ❓ Troubleshooting

### **Error: "Column already exists"**
✅ **Solusi:** Kolom sudah ada, skip ALTER TABLE. Langsung ke UPDATE.

```sql
-- Langsung update prefix
UPDATE categories 
SET code_prefix = UPPER(SUBSTRING(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 1, 3))
WHERE code_prefix IS NULL OR code_prefix = '';
```

### **Error: "REGEXP_REPLACE does not exist"**
✅ **Solusi:** MySQL versi lama. Pakai cara manual:

```sql
-- Set prefix manual
UPDATE categories SET code_prefix = 'FUR' WHERE id = 1;
UPDATE categories SET code_prefix = 'ELK' WHERE id = 2;
UPDATE categories SET code_prefix = 'OLA' WHERE id = 3;
-- dst...
```

### **Kode masih tidak muncul**
✅ **Solusi:**
1. Clear browser cache (Ctrl+Shift+Del)
2. Refresh halaman (Ctrl+F5)
3. Check console browser (F12) untuk error

---

## 🎉 Selesai!

Setelah setup database, sistem akan:
- ✅ Auto-generate kode dengan prefix dari database
- ✅ Format: `PREFIX-NNN` (contoh: `FUR-001`)
- ✅ Setiap kategori punya prefix unik
- ✅ Nomor urut otomatis increment

**Tidak ada error lagi!** 🚀

---

**File Bantuan:**
- `FIX_ERROR_JSON.md` - Panduan ini
- `database/setup_category_prefix.sql` - SQL script lengkap
- `SETUP_LANGKAH_DEMI_LANGKAH.md` - Panduan detail

**Butuh bantuan? Baca file-file di atas!**
