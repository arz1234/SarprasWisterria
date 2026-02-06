# 💡 Contoh Penggunaan Praktis - Code Generator

## Scenario 1: Tambah Equipment Baru (Auto-Generate)

### Admin Panel - Cara Termudah ✅

1. **Login sebagai Admin**
   ```
   http://localhost/SarprasONE/Aplikasi/public/admin/equipment.php
   ```

2. **Klik "Tambah Equipment"**

3. **Pilih Kategori: "Elektronik"**
   - Kode otomatis muncul: `ELK-2026-0001`

4. **Isi Data:**
   ```
   Nama: Proyektor Epson EB-X41
   Lokasi: Lab Komputer 1
   Stok: 3
   Kondisi: Baik
   Deskripsi: Proyektor untuk presentasi
   ```

5. **Submit** → Equipment tersimpan dengan kode `ELK-2026-0001`

---

## Scenario 2: Bulk Import Equipment

### Menggunakan Bulk Generation API

```php
<?php
require_once 'src/helpers/CodeGenerator.php';
require_once 'src/models/Equipment.php';

$generator = new CodeGenerator();
$equipment = new Equipment();

// Generate 10 kode untuk kategori Furniture
$result = $generator->generateBulkCodes(2, 10); // category_id = 2

if ($result['success']) {
    $codes = $result['codes'];
    // Output: ['FUR-2026-0001', 'FUR-2026-0002', ..., 'FUR-2026-0010']
    
    // Data furniture yang akan diimport
    $furnitureData = [
        ['name' => 'Meja Guru', 'location' => 'Ruang Guru', 'stock' => 20],
        ['name' => 'Kursi Siswa', 'location' => 'Kelas 10A', 'stock' => 40],
        ['name' => 'Lemari Arsip', 'location' => 'Ruang TU', 'stock' => 5],
        // ... 7 item lagi
    ];
    
    // Insert dengan kode yang sudah di-generate
    foreach ($furnitureData as $index => $data) {
        $equipment->create([
            'code' => $codes[$index],
            'name' => $data['name'],
            'category_id' => 2,
            'location' => $data['location'],
            'stock' => $data['stock'],
            'current_condition' => 'baik'
        ]);
    }
    
    echo "✅ Berhasil import 10 furniture dengan kode otomatis!";
}
?>
```

---

## Scenario 3: Validasi Kode Manual

### User Input Kode Manual dengan Validasi

```php
<?php
require_once 'src/helpers/CodeGenerator.php';

$generator = new CodeGenerator();

// User input kode manual
$userCode = $_POST['code']; // Contoh: "ELK-2026-0001"

// Validasi
$validation = $generator->validateManualCode($userCode);

if ($validation['success']) {
    // Kode valid, lanjutkan create equipment
    $equipment->create([
        'code' => $userCode,
        'name' => 'Laptop Dell',
        'category_id' => 5,
        // ...
    ]);
    
    echo "✅ Equipment berhasil dibuat dengan kode: $userCode";
} else {
    // Kode tidak valid
    echo "❌ Error: " . $validation['message'];
    // Possible errors:
    // - "Format kode tidak valid. Gunakan format: XXX-YYYY-NNNN"
    // - "Kode sudah digunakan. Silakan gunakan kode lain."
}
?>
```

---

## Scenario 4: Parse Informasi dari Kode

### Extract Info dari Kode Equipment

```php
<?php
require_once 'src/helpers/CodeGenerator.php';

$generator = new CodeGenerator();

// Parse kode
$code = "ELK-2026-0123";
$info = $generator->parseEquipmentCode($code);

if (!empty($info)) {
    echo "Prefix: " . $info['prefix'];      // ELK
    echo "Year: " . $info['year'];          // 2026
    echo "Sequence: " . $info['sequence'];  // 0123
    echo "Full Code: " . $info['full_code']; // ELK-2026-0123
    
    // Bisa digunakan untuk:
    // - Filtering equipment by year
    // - Grouping by category
    // - Analytics
}
?>
```

---

## Scenario 5: AJAX Auto-Generate di Form

### Real-time Code Generation

```html
<!-- Form HTML -->
<form id="equipmentForm">
    <select id="category" name="category_id" onchange="generateCode()">
        <option value="">Pilih Kategori</option>
        <option value="1">Elektronik</option>
        <option value="2">Furniture</option>
    </select>
    
    <input type="text" id="code" name="code" readonly>
    <button type="button" onclick="generateCode()">🔄 Generate Kode</button>
    
    <input type="text" name="name" placeholder="Nama Equipment">
    <!-- ... -->
</form>

<script>
async function generateCode() {
    const categoryId = document.getElementById('category').value;
    const codeInput = document.getElementById('code');
    
    if (!categoryId) {
        alert('Pilih kategori dulu!');
        return;
    }
    
    // Show loading
    codeInput.value = 'Generating...';
    
    try {
        const response = await fetch(
            `api/code_generator.php?action=generate&category_id=${categoryId}`
        );
        const data = await response.json();
        
        if (data.success) {
            codeInput.value = data.code;
            console.log('✅ Generated:', data.code);
        } else {
            alert('Error: ' + data.message);
        }
    } catch (error) {
        alert('Network error: ' + error.message);
    }
}
</script>
```

---

## Scenario 6: Migration dari Sistem Lama

### Convert Kode Lama ke Format Baru

```php
<?php
require_once 'src/helpers/CodeGenerator.php';
require_once 'src/models/Equipment.php';

$generator = new CodeGenerator();
$equipment = new Equipment();

// Ambil semua equipment dengan kode lama
$oldEquipment = $equipment->getAll();

foreach ($oldEquipment as $item) {
    // Generate kode baru
    $newCode = $generator->generateEquipmentCode($item['category_id']);
    
    // Update equipment dengan kode baru
    $equipment->update($item['id'], [
        'code' => $newCode,
        'name' => $item['name'],
        'category_id' => $item['category_id'],
        'location' => $item['location'],
        'stock' => $item['stock'],
        'current_condition' => $item['current_condition']
    ]);
    
    echo "✅ Updated: {$item['code']} → $newCode\n";
}

echo "Migration completed!";
?>
```

---

## Scenario 7: Generate Report dengan Kode

### Laporan Equipment per Kategori & Tahun

```php
<?php
require_once 'src/config/database.php';

$db = getDB();

// Query equipment grouped by category and year
$sql = "
    SELECT 
        SUBSTRING(code, 1, 3) as category_prefix,
        SUBSTRING(code, 5, 4) as year,
        COUNT(*) as total_equipment,
        SUM(stock) as total_stock
    FROM equipment
    WHERE code REGEXP '^[A-Z]{3}-[0-9]{4}-[0-9]{4}$'
    GROUP BY category_prefix, year
    ORDER BY year DESC, category_prefix
";

$stmt = $db->query($sql);
$results = $stmt->fetchAll();

echo "📊 Equipment Report by Category & Year\n";
echo "=====================================\n";

foreach ($results as $row) {
    echo sprintf(
        "%s | %s | Equipment: %d | Stock: %d\n",
        $row['category_prefix'],
        $row['year'],
        $row['total_equipment'],
        $row['total_stock']
    );
}

// Output:
// ELK | 2026 | Equipment: 15 | Stock: 45
// FUR | 2026 | Equipment: 30 | Stock: 120
// LAB | 2026 | Equipment: 8 | Stock: 24
?>
```

---

## Scenario 8: API Integration untuk Mobile App

### REST API untuk Mobile App

```javascript
// Mobile App (React Native / Flutter)

class EquipmentService {
    static async generateCode(categoryId) {
        const response = await fetch(
            `${API_BASE_URL}/api/code_generator.php?action=generate&category_id=${categoryId}`
        );
        const data = await response.json();
        return data;
    }
    
    static async validateCode(code) {
        const response = await fetch(
            `${API_BASE_URL}/api/code_generator.php?action=validate&code=${code}`
        );
        const data = await response.json();
        return data;
    }
    
    static async createEquipment(equipmentData) {
        // Auto-generate code if not provided
        if (!equipmentData.code) {
            const codeResult = await this.generateCode(equipmentData.category_id);
            if (codeResult.success) {
                equipmentData.code = codeResult.code;
            }
        }
        
        // Create equipment via API
        const response = await fetch(`${API_BASE_URL}/api/equipment.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(equipmentData)
        });
        
        return await response.json();
    }
}

// Usage
const result = await EquipmentService.createEquipment({
    name: 'Proyektor',
    category_id: 1,
    location: 'Lab 1',
    stock: 5
    // Code will be auto-generated: ELK-2026-0001
});

console.log('Created with code:', result.code);
```

---

## Scenario 9: Barcode/QR Code Integration

### Generate QR Code dari Equipment Code

```php
<?php
require_once 'vendor/autoload.php'; // QR Code library
use Endroid\QrCode\QrCode;

require_once 'src/helpers/CodeGenerator.php';

$generator = new CodeGenerator();

// Generate equipment code
$code = $generator->generateEquipmentCode(1); // ELK-2026-0001

// Create QR Code
$qrCode = new QrCode($code);
$qrCode->setSize(300);
$qrCode->setMargin(10);

// Save QR Code image
$qrCode->writeFile("uploads/qrcodes/{$code}.png");

echo "✅ QR Code generated for: $code";
echo "<img src='uploads/qrcodes/{$code}.png'>";

// Bisa di-print dan ditempel di equipment fisik
// Scan QR → Langsung tahu kode equipment
?>
```

---

## Scenario 10: Scheduled Task - Auto Archive

### Cron Job untuk Archive Equipment Lama

```php
<?php
// cron_archive_old_equipment.php
// Run: php cron_archive_old_equipment.php

require_once 'src/config/database.php';

$db = getDB();
$currentYear = date('Y');
$archiveYear = $currentYear - 5; // Archive equipment > 5 tahun

// Find equipment from old years
$sql = "
    SELECT * FROM equipment
    WHERE SUBSTRING(code, 5, 4) < ?
    AND current_condition IN ('rusak_berat', 'hilang')
";

$stmt = $db->prepare($sql);
$stmt->execute([$archiveYear]);
$oldEquipment = $stmt->fetchAll();

foreach ($oldEquipment as $item) {
    // Move to archive table
    $db->prepare("
        INSERT INTO equipment_archive 
        SELECT * FROM equipment WHERE id = ?
    ")->execute([$item['id']]);
    
    // Delete from main table
    $db->prepare("DELETE FROM equipment WHERE id = ?")->execute([$item['id']]);
    
    echo "📦 Archived: {$item['code']} - {$item['name']}\n";
}

echo "✅ Archive completed!";
?>
```

---

## Tips & Best Practices

### ✅ DO's

1. **Selalu gunakan auto-generate** untuk konsistensi
2. **Validasi kode manual** sebelum insert
3. **Log semua generate activity** untuk audit
4. **Backup database** sebelum migration
5. **Test di development** dulu sebelum production

### ❌ DON'Ts

1. **Jangan hardcode kode** di aplikasi
2. **Jangan skip validasi** saat manual input
3. **Jangan ubah format** tanpa migration plan
4. **Jangan delete kode** yang sudah digunakan
5. **Jangan bypass CodeGenerator** saat create

---

## Troubleshooting

### Problem: "Kode sudah digunakan"
**Solution:** Gunakan auto-generate atau pilih kode lain

### Problem: "Format kode tidak valid"
**Solution:** Gunakan format XXX-YYYY-NNNN (contoh: ELK-2026-0001)

### Problem: "Gagal generate kode"
**Solution:** Check kategori exists di database

### Problem: "Nomor urut loncat"
**Solution:** Normal, karena ada delete/failed insert

---

**Semua scenario sudah siap digunakan!** 🚀

Pilih scenario yang sesuai dengan kebutuhan Anda.
