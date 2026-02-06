# 🔧 FIX ERROR JSON - SOLUSI CEPAT

## ❌ Masalah
Error: "Unexpected token '<', "<br /> <b>"... is not valid JSON"

## ✅ Solusi

### **Opsi 1: Gunakan API Simple (TANPA Setup Database)**

Update JavaScript di `equipment.php`:

**GANTI baris ini:**
```javascript
const response = await fetch(`../api/item_code_generator.php?action=generate&category_id=${categorySelect.value}&item_name=${encodeURIComponent(itemName)}`);
```

**DENGAN:**
```javascript
const response = await fetch(`../api/item_code_generator_simple.php?action=generate&category_id=${categorySelect.value}`);
```

**File sudah dibuat:** `Aplikasi/public/api/item_code_generator_simple.php`

**Cara kerja:**
- Auto-generate prefix dari 3 huruf pertama nama kategori
- TIDAK perlu kolom `code_prefix` di database
- Langsung bisa dipakai!

---

### **Opsi 2: Setup Database Dulu (Recommended untuk Long-term)**

1. **Buka phpMyAdmin:** `http://localhost/phpmyadmin`
2. **Pilih database:** `sarpras_db`
3. **Klik tab SQL**
4. **Paste & Run SQL ini:**

```sql
USE sarpras_db;

-- Tambah kolom code_prefix
ALTER TABLE categories 
ADD COLUMN code_prefix VARCHAR(3) DEFAULT NULL AFTER name;

-- Set prefix otomatis dari nama kategori
UPDATE categories 
SET code_prefix = UPPER(SUBSTRING(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 1, 3))
WHERE code_prefix IS NULL;

-- Lihat hasil
SELECT id, name, code_prefix FROM categories;
```

5. **Klik "Go"**
6. **Verify:** Kolom `code_prefix` muncul di tabel categories

---

## 🚀 Quick Fix (Paling Cepat)

**Edit file:** `Aplikasi/public/admin/equipment.php`

**Cari baris sekitar line 403:**
```javascript
const response = await fetch(`../api/item_code_generator.php?action=generate&category_id=${categorySelect.value}&item_name=${encodeURIComponent(itemName)}`);
```

**Ganti jadi:**
```javascript
const response = await fetch(`../api/item_code_generator_simple.php?action=generate&category_id=${categorySelect.value}`);
```

**Save & Refresh browser!**

---

## ✅ Test

1. Buka admin panel equipment
2. Klik "Tambah Equipment"
3. Pilih kategori
4. Klik "Generate"
5. **Expected:** Kode muncul tanpa error! (contoh: `FUR-001`)

---

## 📊 Perbedaan 2 API

| Fitur | item_code_generator.php | item_code_generator_simple.php ✅ |
|-------|------------------------|----------------------------------|
| Perlu setup DB | ✅ Ya (kolom code_prefix) | ❌ Tidak |
| Prefix custom | ✅ Ya (admin set) | ❌ Auto dari nama |
| Langsung pakai | ❌ Perlu setup | ✅ Ya |
| Recommended | Long-term | Quick fix |

---

## 🎯 Rekomendasi

**Untuk sekarang:** Pakai `item_code_generator_simple.php` (langsung jalan)

**Nanti:** Setup database & pakai `item_code_generator.php` (lebih flexible)

---

**File yang sudah dibuat:**
- ✅ `Aplikasi/public/api/item_code_generator_simple.php` - API simple
- ✅ `database/setup_category_prefix.sql` - SQL setup (untuk nanti)

**Tinggal ganti 1 baris di JavaScript, langsung jalan!** 🚀
