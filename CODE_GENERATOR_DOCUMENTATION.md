# 📋 Dokumentasi Sistem Kode Equipment Otomatis

## 🎯 Overview

Sistem kode equipment otomatis untuk SarprasONE yang **TIDAK menggunakan auto increment**. Sistem ini menghasilkan kode unik berdasarkan kategori dan tahun dengan format terstruktur.

---

## 📝 Format Kode

### Format: `CAT-YYYY-XXXX`

- **CAT** = Prefix kategori (3 huruf uppercase)
- **YYYY** = Tahun (4 digit)
- **XXXX** = Nomor urut (4 digit, zero-padded)

### Contoh Kode:
```
ELK-2026-0001  → Equipment Elektronik tahun 2026, nomor urut 1
FUR-2026-0001  → Equipment Furniture tahun 2026, nomor urut 1
OLA-2026-0015  → Equipment Olahraga tahun 2026, nomor urut 15
LAB-2026-0123  → Equipment Laboratorium tahun 2026, nomor urut 123
```

---

## 🔧 Komponen Sistem

### 1. **CodeGenerator.php** (Helper Class)
Lokasi: `Aplikasi/src/helpers/CodeGenerator.php`

Class utama untuk generate dan validasi kode equipment.

#### Methods:

##### `generateEquipmentCode($categoryId)`
Generate kode otomatis berdasarkan kategori.

**Parameter:**
- `$categoryId` (int): ID kategori equipment

**Return:**
- `string`: Kode yang di-generate
- `null`: Jika gagal

**Contoh:**
```php
$generator = new CodeGenerator();
$code = $generator->generateEquipmentCode(1);
// Output: "ELK-2026-0001"
```

##### `validateManualCode($code)`
Validasi kode yang diinput manual.

**Parameter:**
- `$code` (string): Kode yang akan divalidasi

**Return:**
```php
[
    'success' => true/false,
    'message' => 'Pesan validasi'
]
```

**Contoh:**
```php
$result = $generator->validateManualCode('ELK-2026-0001');
if ($result['success']) {
    echo "Kode valid!";
}
```

##### `validateEquipmentCode($code)`
Check format kode (tanpa check database).

**Parameter:**
- `$code` (string): Kode yang akan dicek formatnya

**Return:**
- `bool`: true jika format valid

##### `isCodeExists($code)`
Check apakah kode sudah digunakan di database.

**Parameter:**
- `$code` (string): Kode yang akan dicek

**Return:**
- `bool`: true jika sudah ada

##### `generateBulkCodes($categoryId, $count)`
Generate multiple codes sekaligus.

**Parameter:**
- `$categoryId` (int): ID kategori
- `$count` (int): Jumlah kode (max 100)

**Return:**
```php
[
    'success' => true/false,
    'codes' => ['ELK-2026-0001', 'ELK-2026-0002', ...],
    'message' => 'Pesan error (jika gagal)'
]
```

##### `parseEquipmentCode($code)`
Extract informasi dari kode.

**Parameter:**
- `$code` (string): Kode equipment

**Return:**
```php
[
    'prefix' => 'ELK',
    'year' => '2026',
    'sequence' => '0001',
    'full_code' => 'ELK-2026-0001'
]
```

---

### 2. **Equipment.php** (Model - Updated)
Lokasi: `Aplikasi/src/models/Equipment.php`

Model Equipment sudah diupdate untuk menggunakan CodeGenerator.

#### Perubahan pada method `create()`:

**Sebelum:**
```php
// User harus input kode manual
$data['code'] = 'ELK-001'; // Manual input
```

**Sesudah:**
```php
// Kode auto-generate jika tidak disediakan
if (empty($data['code'])) {
    $data['code'] = $generator->generateEquipmentCode($data['category_id']);
}
```

**Cara Penggunaan:**

```php
$equipment = new Equipment();

// Opsi 1: Auto-generate kode (RECOMMENDED)
$result = $equipment->create([
    'name' => 'Proyektor Epson',
    'category_id' => 1,
    'location' => 'Lab Komputer',
    'stock' => 5,
    'description' => 'Proyektor untuk presentasi'
    // Tidak perlu 'code', akan auto-generate
]);

// Opsi 2: Manual input kode (dengan validasi)
$result = $equipment->create([
    'code' => 'ELK-2026-0001', // Manual
    'name' => 'Proyektor Epson',
    'category_id' => 1,
    'location' => 'Lab Komputer',
    'stock' => 5
]);
```

---

### 3. **API Endpoint**
Lokasi: `Aplikasi/public/api/code_generator.php`

REST API untuk testing dan integrasi frontend.

#### Endpoints:

##### GET `/api/code_generator.php?action=generate&category_id={id}`
Generate kode otomatis.

**Response:**
```json
{
    "success": true,
    "code": "ELK-2026-0001",
    "message": "Kode berhasil di-generate"
}
```

##### GET `/api/code_generator.php?action=validate&code={code}`
Validasi kode manual.

**Response:**
```json
{
    "success": true,
    "message": "Kode valid dan tersedia"
}
```

##### GET `/api/code_generator.php?action=parse&code={code}`
Parse informasi kode.

**Response:**
```json
{
    "success": true,
    "data": {
        "prefix": "ELK",
        "year": "2026",
        "sequence": "0001",
        "full_code": "ELK-2026-0001"
    }
}
```

##### GET `/api/code_generator.php?action=bulk&category_id={id}&count={n}`
Generate multiple codes.

**Response:**
```json
{
    "success": true,
    "codes": [
        "ELK-2026-0001",
        "ELK-2026-0002",
        "ELK-2026-0003"
    ]
}
```

---

### 4. **Test Page**
Lokasi: `Aplikasi/public/test_code_generator.html`

Halaman HTML untuk testing semua fitur CodeGenerator.

**Cara Akses:**
```
http://localhost/SarprasONE/Aplikasi/public/test_code_generator.html
```

**Fitur:**
- ✅ Generate kode otomatis
- ✅ Validasi kode manual
- ✅ Parse informasi kode
- ✅ Generate bulk codes
- ✅ UI modern dan interaktif

---

## 🚀 Cara Penggunaan

### A. Di Backend (PHP)

#### 1. Generate Kode Otomatis
```php
require_once 'src/helpers/CodeGenerator.php';

$generator = new CodeGenerator();
$code = $generator->generateEquipmentCode(1); // Category ID = 1
echo $code; // Output: ELK-2026-0001
```

#### 2. Validasi Kode Manual
```php
$result = $generator->validateManualCode('ELK-2026-0001');

if ($result['success']) {
    echo "Kode valid dan tersedia!";
} else {
    echo "Error: " . $result['message'];
}
```

#### 3. Create Equipment dengan Auto-Generate
```php
require_once 'src/models/Equipment.php';

$equipment = new Equipment();
$result = $equipment->create([
    'name' => 'Laptop Dell',
    'category_id' => 5, // Komputer
    'location' => 'Lab 1',
    'stock' => 10
    // Kode akan auto-generate: KOM-2026-0001
]);

if ($result['success']) {
    echo "Equipment created with code: " . $result['code'];
}
```

### B. Di Frontend (JavaScript)

#### 1. Generate Kode via AJAX
```javascript
async function generateCode(categoryId) {
    const response = await fetch(
        `api/code_generator.php?action=generate&category_id=${categoryId}`
    );
    const data = await response.json();
    
    if (data.success) {
        console.log('Generated code:', data.code);
        return data.code;
    }
}
```

#### 2. Validasi Kode Real-time
```javascript
async function validateCode(code) {
    const response = await fetch(
        `api/code_generator.php?action=validate&code=${code}`
    );
    const data = await response.json();
    
    return data.success;
}
```

---

## 📊 Contoh Penggunaan di Form Equipment

### HTML Form
```html
<form id="equipmentForm">
    <div class="form-group">
        <label>Kategori:</label>
        <select id="category" name="category_id" required>
            <option value="1">Elektronik</option>
            <option value="2">Furniture</option>
        </select>
    </div>
    
    <div class="form-group">
        <label>Kode Equipment:</label>
        <input type="text" id="code" name="code" readonly>
        <button type="button" onclick="autoGenerateCode()">
            🔄 Generate Otomatis
        </button>
    </div>
    
    <div class="form-group">
        <label>Nama Equipment:</label>
        <input type="text" name="name" required>
    </div>
    
    <!-- Form lainnya... -->
</form>
```

### JavaScript
```javascript
async function autoGenerateCode() {
    const categoryId = document.getElementById('category').value;
    
    if (!categoryId) {
        alert('Pilih kategori terlebih dahulu!');
        return;
    }
    
    const response = await fetch(
        `api/code_generator.php?action=generate&category_id=${categoryId}`
    );
    const data = await response.json();
    
    if (data.success) {
        document.getElementById('code').value = data.code;
    } else {
        alert('Gagal generate kode: ' + data.message);
    }
}

// Auto-generate saat kategori berubah
document.getElementById('category').addEventListener('change', autoGenerateCode);
```

---

## 🔐 Keamanan & Validasi

### 1. **Format Validation**
- Regex pattern: `/^[A-Z]{3}-\d{4}-\d{4}$/`
- Memastikan format selalu konsisten

### 2. **Uniqueness Check**
- Setiap kode dicek ke database sebelum digunakan
- Mencegah duplikasi kode

### 3. **Transaction Safety**
- Generate kode dalam transaction untuk mencegah race condition
- Atomic operation saat create equipment

### 4. **Error Handling**
- Semua method memiliki try-catch
- Error logging untuk debugging
- User-friendly error messages

---

## 📈 Keuntungan Sistem Ini

✅ **Tidak Bergantung Auto Increment**
- Kode tetap konsisten meski database di-reset
- Mudah migrasi antar database

✅ **Human-Readable**
- Format mudah dibaca dan diingat
- Informasi kategori dan tahun langsung terlihat

✅ **Scalable**
- Support hingga 9999 equipment per kategori per tahun
- Bisa extend dengan mudah

✅ **Traceable**
- Mudah tracking equipment berdasarkan kategori dan tahun
- Audit trail yang jelas

✅ **Flexible**
- Bisa auto-generate atau manual input
- Support bulk generation

---

## 🧪 Testing

### 1. Akses Test Page
```
http://localhost/SarprasONE/Aplikasi/public/test_code_generator.html
```

### 2. Test Scenarios

#### ✅ Test 1: Generate Kode Otomatis
1. Pilih kategori "Elektronik"
2. Klik "Generate Kode"
3. Expected: `ELK-2026-0001`

#### ✅ Test 2: Validasi Kode Valid
1. Input: `ELK-2026-0001`
2. Klik "Validasi Kode"
3. Expected: "Kode valid dan tersedia"

#### ✅ Test 3: Validasi Kode Invalid
1. Input: `INVALID-CODE`
2. Klik "Validasi Kode"
3. Expected: "Format kode tidak valid"

#### ✅ Test 4: Parse Kode
1. Input: `ELK-2026-0001`
2. Klik "Parse Kode"
3. Expected: Menampilkan prefix, year, sequence

#### ✅ Test 5: Bulk Generation
1. Pilih kategori "Furniture"
2. Input count: 5
3. Klik "Generate Bulk"
4. Expected: 5 kode sequential (FUR-2026-0001 s/d FUR-2026-0005)

---

## 🔄 Maintenance

### Reset Sequence Number (Jika Diperlukan)
Jika ingin reset nomor urut untuk tahun baru:

```sql
-- Tidak perlu reset! 
-- Sistem otomatis mulai dari 0001 untuk tahun baru
```

### Backup Codes
```sql
-- Export semua kode equipment
SELECT code, name, category_id, created_at 
FROM equipment 
ORDER BY code;
```

---

## 📞 Support

Jika ada pertanyaan atau issue:
1. Check test page untuk validasi
2. Check error log di server
3. Lihat contoh penggunaan di dokumentasi ini

---

## 📝 Changelog

### Version 1.0.0 (2026-01-21)
- ✅ Initial release
- ✅ CodeGenerator helper class
- ✅ Equipment model integration
- ✅ API endpoints
- ✅ Test page
- ✅ Complete documentation

---

**Dibuat untuk SarprasONE - School Infrastructure Management System**
