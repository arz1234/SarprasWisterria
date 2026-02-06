# 🚀 LANGKAH-LANGKAH SETUP - IKUTI INI!

## ✅ Step 1: Buka phpMyAdmin

1. Buka browser
2. Ketik: `http://localhost/phpmyadmin`
3. Login (biasanya username: `root`, password: kosong)

---

## ✅ Step 2: Pilih Database

1. Di sidebar kiri, klik database **`sarpras_db`**
2. Klik tab **"SQL"** di bagian atas

---

## ✅ Step 3: Copy SQL Script

1. Buka file: `database/setup_category_prefix.sql`
2. **Copy SEMUA isi file** (Ctrl+A, Ctrl+C)

Atau copy dari sini:

```sql
USE sarpras_db;

-- Tambah kolom code_prefix
ALTER TABLE categories 
ADD COLUMN IF NOT EXISTS code_prefix VARCHAR(3) DEFAULT NULL AFTER name;

ALTER TABLE categories 
ADD UNIQUE INDEX IF NOT EXISTS idx_code_prefix (code_prefix);

-- Set prefix untuk kategori
UPDATE categories SET code_prefix = 'FUR' WHERE LOWER(name) LIKE '%furniture%' OR LOWER(name) LIKE '%mebel%' OR LOWER(name) LIKE '%kursi%' OR LOWER(name) LIKE '%meja%';
UPDATE categories SET code_prefix = 'ELK' WHERE LOWER(name) LIKE '%elektronik%' OR LOWER(name) LIKE '%listrik%';
UPDATE categories SET code_prefix = 'OLA' WHERE LOWER(name) LIKE '%olahraga%' OR LOWER(name) LIKE '%sport%';
UPDATE categories SET code_prefix = 'LAB' WHERE LOWER(name) LIKE '%laboratorium%' OR LOWER(name) LIKE '%lab%';
UPDATE categories SET code_prefix = 'KOM' WHERE LOWER(name) LIKE '%komputer%' OR LOWER(name) LIKE '%laptop%';

-- Auto-generate untuk yang belum ada
UPDATE categories 
SET code_prefix = UPPER(SUBSTRING(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 1, 3))
WHERE code_prefix IS NULL OR code_prefix = '';

-- Lihat hasil
SELECT id, name, code_prefix FROM categories ORDER BY id;
```

---

## ✅ Step 4: Paste & Jalankan

1. **Paste** SQL di kotak SQL (Ctrl+V)
2. Klik tombol **"Go"** atau **"Kirim"**
3. Tunggu sampai selesai (muncul pesan sukses)

---

## ✅ Step 5: Verifikasi

Setelah SQL berhasil, Anda akan melihat tabel hasil seperti ini:

```
id | name          | code_prefix
---|---------------|-------------
1  | Furniture     | FUR
2  | Elektronik    | ELK
3  | Olahraga      | OLA
4  | Laboratorium  | LAB
5  | Komputer      | KOM
```

**Jika sudah muncul kolom `code_prefix` → BERHASIL!** ✅

---

## ✅ Step 6: Test Generate Kode

1. Buka: `http://localhost/SarprasONE/Aplikasi/public/admin/equipment.php`
2. Klik "Tambah Equipment"
3. Pilih kategori "Furniture"
4. Klik tombol **"Generate"**
5. Kode otomatis muncul: **`FUR-001`** ✅

---

## 🎯 Jika Ingin Ubah Prefix

### **Via phpMyAdmin:**

1. Buka tabel `categories`
2. Klik "Browse"
3. Edit kolom `code_prefix`
4. Ubah sesuai keinginan (3 huruf uppercase)
5. Save

### **Via SQL:**

```sql
-- Contoh: Ubah prefix Furniture jadi "MBL"
UPDATE categories SET code_prefix = 'MBL' WHERE name = 'Furniture';

-- Contoh: Tambah kategori baru dengan prefix
INSERT INTO categories (name, code_prefix, description) 
VALUES ('Alat Tulis', 'ATK', 'Alat tulis kantor');
```

---

## ❓ Troubleshooting

### **Error: "Duplicate entry"**
**Solusi:** Prefix sudah dipakai kategori lain. Gunakan prefix berbeda.

### **Error: "Column already exists"**
**Solusi:** Kolom sudah ada, skip step ALTER TABLE. Langsung ke UPDATE.

### **Prefix tidak muncul**
**Solusi:** 
1. Refresh phpMyAdmin (F5)
2. Cek lagi tabel categories
3. Jalankan: `SELECT * FROM categories;`

---

## ✅ Checklist

- [ ] phpMyAdmin dibuka
- [ ] Database `sarpras_db` dipilih
- [ ] SQL script di-copy
- [ ] SQL script di-paste & jalankan
- [ ] Kolom `code_prefix` muncul di tabel categories
- [ ] Test generate kode di admin panel
- [ ] Kode muncul dengan prefix yang benar (contoh: FUR-001)

---

## 🎉 Selesai!

Jika semua checklist ✅, sistem sudah siap digunakan!

**Sekarang admin bisa set prefix sendiri untuk setiap kategori!** 🚀

---

**Butuh bantuan?** Baca file `PREFIX_CUSTOM_READY.md` untuk dokumentasi lengkap.
