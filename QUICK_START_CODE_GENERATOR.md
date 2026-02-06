# 🚀 Quick Start - Kode Equipment Otomatis

## ✅ Apa yang Sudah Dibuat?

### 1. **CodeGenerator Helper** ✅
- File: `Aplikasi/src/helpers/CodeGenerator.php`
- Generate kode otomatis format: `CAT-YYYY-XXXX`
- Validasi kode manual
- Support bulk generation

### 2. **Equipment Model Updated** ✅
- File: `Aplikasi/src/models/Equipment.php`
- Auto-generate kode jika tidak disediakan
- Validasi kode manual dengan format check

### 3. **API Endpoint** ✅
- File: `Aplikasi/public/api/code_generator.php`
- REST API untuk generate & validasi kode

### 4. **Admin UI Updated** ✅
- File: `Aplikasi/public/admin/equipment.php`
- Tombol "Generate" untuk auto-generate kode
- Auto-generate saat kategori berubah
- Validasi real-time

### 5. **Test Page** ✅
- File: `Aplikasi/public/test_code_generator.html`
- Testing semua fitur CodeGenerator

---

## 🎯 Cara Menggunakan

### A. Di Halaman Admin Equipment

1. **Buka halaman admin equipment:**
   ```
   http://localhost/SarprasONE/Aplikasi/public/admin/equipment.php
   ```

2. **Klik "Tambah Equipment"**

3. **Pilih Kategori** (contoh: Elektronik)

4. **Klik tombol "Generate"** → Kode otomatis muncul: `ELK-2026-0001`

5. **Atau input manual** dengan format: `XXX-YYYY-NNNN`

6. **Isi data lainnya** dan submit

✅ **Kode akan otomatis di-generate jika field kosong!**

---

### B. Testing dengan Test Page

1. **Buka test page:**
   ```
   http://localhost/SarprasONE/Aplikasi/public/test_code_generator.html
   ```

2. **Test 4 fitur:**
   - ✅ Generate kode otomatis
   - ✅ Validasi kode manual
   - ✅ Parse informasi kode
   - ✅ Generate bulk codes

---

## 📝 Format Kode

```
ELK-2026-0001
│   │    │
│   │    └─ Nomor urut (4 digit)
│   └────── Tahun (4 digit)
└────────── Prefix kategori (3 huruf)
```

### Contoh Kode per Kategori:

| Kategori | Prefix | Contoh Kode |
|----------|--------|-------------|
| Elektronik | ELK | ELK-2026-0001 |
| Furniture | FUR | FUR-2026-0001 |
| Olahraga | OLA | OLA-2026-0001 |
| Laboratorium | LAB | LAB-2026-0001 |
| Komputer | KOM | KOM-2026-0001 |

---

## 🔧 Cara Kerja

### 1. **Auto-Generate (Recommended)**
```php
// Di backend, kode kosong = auto-generate
$equipment->create([
    'name' => 'Proyektor',
    'category_id' => 1,
    // 'code' tidak perlu diisi
    // Akan auto-generate: ELK-2026-0001
]);
```

### 2. **Manual Input (Optional)**
```php
// Bisa juga input manual
$equipment->create([
    'code' => 'ELK-2026-0001', // Manual
    'name' => 'Proyektor',
    'category_id' => 1
]);
```

---

## ⚡ Fitur Utama

✅ **Tidak Pakai Auto Increment** - Kode independent dari database ID

✅ **Human-Readable** - Format mudah dibaca dan diingat

✅ **Auto-Generate** - Klik tombol, kode langsung muncul

✅ **Manual Input** - Bisa input manual dengan validasi

✅ **Real-time Validation** - Check format dan duplikasi

✅ **Bulk Generation** - Generate banyak kode sekaligus

✅ **Year-based** - Nomor urut reset setiap tahun baru

---

## 🧪 Testing

### Test 1: Generate Kode Otomatis
1. Pilih kategori "Elektronik"
2. Klik "Generate"
3. Expected: `ELK-2026-0001`

### Test 2: Validasi Format
1. Input: `INVALID-CODE`
2. Expected: Error "Format tidak valid"

### Test 3: Check Duplikasi
1. Input kode yang sudah ada
2. Expected: Error "Kode sudah digunakan"

---

## 📚 Dokumentasi Lengkap

Lihat file: **CODE_GENERATOR_DOCUMENTATION.md**

---

## 🎉 Selesai!

Sistem kode equipment otomatis sudah siap digunakan!

**Tidak perlu lagi:**
- ❌ Input kode manual setiap kali
- ❌ Khawatir duplikasi kode
- ❌ Bergantung pada auto increment database

**Sekarang:**
- ✅ Klik "Generate" → Kode otomatis muncul
- ✅ Format konsisten dan terstruktur
- ✅ Mudah tracking berdasarkan kategori & tahun

---

**Dibuat untuk SarprasONE**
Tanggal: 21 Januari 2026
