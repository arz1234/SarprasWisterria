# 🔢 Panduan Sistem Kode Equipment - 2 Pilihan

## 📊 Perbedaan 2 Sistem Kode

### **Sistem 1: CodeGenerator (Batch/Kategori)**
Format: `CAT-YYYY-XXXX`
Contoh: `FUR-2026-0001`

**Cocok untuk:**
- Equipment yang dibeli dalam batch
- Tracking berdasarkan tahun pembelian
- Inventory management general

**Contoh Penggunaan:**
```
FUR-2026-0001 = 40 Kursi Siswa (batch 2026)
FUR-2026-0002 = 20 Meja Guru (batch 2026)
```

---

### **Sistem 2: ItemCodeGenerator (Individual Item)** ⭐ RECOMMENDED
Format: `CAT-NNN`
Contoh: `FUR-101`

**Cocok untuk:**
- Tracking individual item
- Equipment yang perlu nomor unik per-item
- Maintenance tracking per-item

**Contoh Penggunaan:**
```
FUR-101 = Kursi Siswa #1
FUR-102 = Kursi Siswa #2
FUR-103 = Kursi Siswa #3
...
FUR-140 = Kursi Siswa #40
```

---

## 🎯 **Rekomendasi: Gunakan Sistem 2 (ItemCodeGenerator)**

Berdasarkan kebutuhan Anda, saya rekomendasikan **ItemCodeGenerator** karena:

✅ **Lebih sederhana** - Format `FUR-101` lebih mudah diingat
✅ **Per-item tracking** - Setiap kursi punya nomor unik
✅ **Status independent** - Kursi rusak tetap `FUR-101`, cuma statusnya berubah
✅ **Maintenance friendly** - Mudah track riwayat per-item

---

## 📝 Cara Kerja Sistem 2 (ItemCodeGenerator)

### **Scenario: Beli 40 Kursi Siswa**

#### Step 1: Generate Kode Batch
```php
$generator = new ItemCodeGenerator();

// Generate 40 kode untuk kursi
$result = $generator->generateBatchCodes(
    2,              // category_id = Furniture
    'Kursi Siswa',  // item name
    40              // quantity
);

// Output:
// FUR-101, FUR-102, FUR-103, ..., FUR-140
```

#### Step 2: Insert ke Database
```php
$equipment = new Equipment();

foreach ($result['codes'] as $index => $code) {
    $equipment->create([
        'code' => $code,
        'name' => 'Kursi Siswa #' . ($index + 1),
        'category_id' => 2,
        'location' => 'Kelas 10A',
        'stock' => 1,  // 1 item per kode
        'current_condition' => 'baik'
    ]);
}
```

#### Step 3: Tracking Individual Item

**Database:**
```
ID  | Code    | Name              | Stock | Condition
----|---------|-------------------|-------|-------------
1   | FUR-101 | Kursi Siswa #1    | 1     | baik
2   | FUR-102 | Kursi Siswa #2    | 1     | baik
3   | FUR-103 | Kursi Siswa #3    | 1     | rusak_ringan  ← Kursi ini rusak
4   | FUR-104 | Kursi Siswa #4    | 1     | baik
...
40  | FUR-140 | Kursi Siswa #40   | 1     | baik
```

**Jika Kursi #3 Rusak:**
- Kode tetap: `FUR-103`
- Status berubah: `baik` → `rusak_ringan`
- Bisa track riwayat maintenance untuk kursi ini

---

## 🔄 Migrasi dari Sistem 1 ke Sistem 2

Jika Anda sudah pakai Sistem 1, bisa migrasi:

```php
// Update Equipment model untuk pakai ItemCodeGenerator
require_once __DIR__ . '/../helpers/ItemCodeGenerator.php';

// Di method create()
$generator = new ItemCodeGenerator();

if (empty($data['code'])) {
    $data['code'] = $generator->generateItemCode(
        $data['category_id'],
        $data['name']
    );
}
```

---

## 📊 Contoh Kode untuk Berbagai Kategori

### **Furniture (FUR)**
```
FUR-101 = Kursi Siswa #1
FUR-102 = Kursi Siswa #2
FUR-201 = Meja Guru #1
FUR-202 = Meja Guru #2
```

### **Elektronik (ELK)**
```
ELK-001 = Proyektor #1
ELK-002 = Proyektor #2
ELK-101 = Laptop #1
ELK-102 = Laptop #2
```

### **Laboratorium (LAB)**
```
LAB-001 = Mikroskop #1
LAB-002 = Mikroskop #2
LAB-101 = Tabung Reaksi Set #1
```

---

## 🎨 Prefix yang Lebih Spesifik (Opsional)

Anda bisa custom prefix berdasarkan nama item:

```php
// Kursi Kayu -> KKY (Kursi Kayu + Y dari category)
// Meja Besi -> MBF (Meja Besi + F dari Furniture)

$code = $generator->generateItemCode(2, 'Kursi Kayu');
// Output: KKY-001

$code = $generator->generateItemCode(2, 'Meja Besi');
// Output: MBF-001
```

---

## ❓ FAQ - Pertanyaan Umum

### **Q: Kalau kursi rusak, kodenya berubah?**
**A:** TIDAK! Kode tetap sama, yang berubah hanya STATUS.

Contoh:
- Awal: `FUR-101` status `baik`
- Rusak: `FUR-101` status `rusak_ringan`
- Diperbaiki: `FUR-101` status `baik` lagi

### **Q: Kalau kursi hilang, bagaimana?**
**A:** Kode tetap ada di database, status jadi `hilang`.

```
FUR-103 | Kursi Siswa #3 | stock: 0 | status: hilang
```

### **Q: Kalau beli kursi baru lagi, mulai dari nomor berapa?**
**A:** Lanjut dari nomor terakhir.

Contoh:
- Sudah ada: FUR-101 s/d FUR-140
- Beli 10 lagi: FUR-141 s/d FUR-150

### **Q: Bisa hapus equipment?**
**A:** Bisa, TAPI hanya jika:
- ✅ Tidak pernah dipinjam
- ❌ Pernah dipinjam = TIDAK BISA DIHAPUS (untuk audit trail)

**Solusi:** Ubah status jadi `hilang` atau `rusak_berat`

### **Q: Perbedaan stock di Sistem 1 vs Sistem 2?**

**Sistem 1 (Batch):**
```
FUR-2026-0001 | Kursi Siswa | stock: 40
```
40 kursi dalam 1 kode

**Sistem 2 (Individual):**
```
FUR-101 | Kursi Siswa #1  | stock: 1
FUR-102 | Kursi Siswa #2  | stock: 1
...
FUR-140 | Kursi Siswa #40 | stock: 1
```
40 kursi = 40 kode berbeda

---

## 🚀 Implementasi di Admin Panel

### **Update equipment.php untuk pakai ItemCodeGenerator**

```php
// Di bagian atas file
require_once __DIR__ . '/../../src/helpers/ItemCodeGenerator.php';

// Di form, tambah field quantity untuk batch
<div class="form-group">
    <label>Jumlah Item (untuk batch)</label>
    <input type="number" name="quantity" value="1" min="1">
    <small>Jika lebih dari 1, akan generate kode otomatis untuk setiap item</small>
</div>

// Di backend processing
if ($_POST['quantity'] > 1) {
    // Batch insert
    $generator = new ItemCodeGenerator();
    $result = $generator->generateBatchCodes(
        $_POST['category_id'],
        $_POST['name'],
        $_POST['quantity']
    );
    
    foreach ($result['codes'] as $index => $code) {
        $equipmentModel->create([
            'code' => $code,
            'name' => $_POST['name'] . ' #' . ($index + 1),
            'category_id' => $_POST['category_id'],
            'location' => $_POST['location'],
            'stock' => 1,
            'current_condition' => 'baik'
        ]);
    }
} else {
    // Single insert (existing code)
}
```

---

## 📋 Kesimpulan

### **Pilih Sistem 2 (ItemCodeGenerator) jika:**
✅ Perlu track individual item
✅ Maintenance per-item penting
✅ Format sederhana lebih disukai
✅ Tidak perlu info tahun di kode

### **Pilih Sistem 1 (CodeGenerator) jika:**
✅ Equipment dibeli dalam batch besar
✅ Perlu info tahun pembelian di kode
✅ Tracking berdasarkan tahun penting
✅ Stock management lebih ke batch

---

## 🎯 Rekomendasi Final

Untuk SarprasONE, saya **SANGAT REKOMENDASIKAN Sistem 2 (ItemCodeGenerator)** karena:

1. **Lebih cocok untuk sekolah** - Setiap kursi/meja punya nomor unik
2. **Mudah maintenance** - "Kursi FUR-103 rusak" lebih jelas
3. **Audit trail lebih baik** - Bisa track riwayat per-item
4. **Format lebih sederhana** - `FUR-101` vs `FUR-2026-0001`

---

**Mau pakai yang mana?** 
Saya bisa update sistem sesuai pilihan Anda! 🚀
