# ⚡ Quick Reference: Business Logic Kerusakan

## 🎯 TL;DR (Too Long; Didn't Read)

**Sistem kerusakan di SarprasONE:**
1. ✅ Terintegrasi dengan proses pengembalian (returns)
2. ✅ 5 tingkat kondisi: Baik, Rusak Ringan, Rusak Berat, Hilang, Maintenance
3. ✅ Otomatis update stock & availability
4. ✅ Dokumentasi lengkap: foto + deskripsi + kategori
5. ✅ Analytics & reporting built-in

---

## 📋 Cheat Sheet

### **Kondisi Equipment**

| Status | Enum | Bisa Dipinjam? | Action |
|--------|------|----------------|--------|
| ✅ Baik | `baik` | ✅ YES | Normal usage |
| ⚠️ Rusak Ringan | `rusak_ringan` | ⚠️ MAYBE | Admin decision |
| ❌ Rusak Berat | `rusak_berat` | ❌ NO | Send to maintenance |
| 🔍 Hilang | `hilang` | ❌ NO | User penalty |
| 🔧 Maintenance | `maintenance` | ❌ NO | Wait for repair |

### **Field yang Wajib Diisi**

**Semua Kondisi:**
```php
✅ borrowing_id
✅ return_date
✅ returned_quantity
✅ condition_on_return
✅ inspected_by
```

**Jika Rusak/Hilang (condition != 'baik'):**
```php
✅ damage_description  // WAJIB
⚠️ damage_photo        // Recommended
⚠️ damage_category     // Recommended
❌ notes               // Optional
```

---

## 🔧 Code Snippets

### **1. Record Pengembalian Baik**
```php
$data = [
    'borrowing_id' => 1,
    'return_date' => date('Y-m-d'),
    'returned_quantity' => 1,
    'condition_on_return' => 'baik',
    'inspected_by' => getCurrentUserId()
];

$returnModel->recordReturn($data);
```

### **2. Record Pengembalian Rusak**
```php
$data = [
    'borrowing_id' => 2,
    'return_date' => date('Y-m-d'),
    'returned_quantity' => 1,
    'condition_on_return' => 'rusak_ringan',
    'damage_description' => 'Kursi kaki goyang, baut kendor',
    'damage_photo' => '/uploads/damage_photos/img123.jpg',
    'damage_category' => 'Fisik',
    'inspected_by' => getCurrentUserId()
];

$returnModel->recordReturn($data);
```

### **3. Get Damage Stats**
```php
$stats = $returnModel->getDamageStatistics([
    'start_date' => '2024-01-01',
    'end_date' => '2024-12-31'
]);

// Output: ['baik' => 50, 'rusak_ringan' => 10, 'rusak_berat' => 5]
```

### **4. Query Equipment Damage History**
```sql
SELECT * FROM v_equipment_damage_stats 
WHERE damage_count > 0 
ORDER BY damage_count DESC 
LIMIT 10;
```

### **5. Query Monthly Trend**
```sql
SELECT * FROM v_damage_trend_monthly 
ORDER BY month DESC 
LIMIT 12;
```

---

## 📊 Database Tables

### **Main Table: `returns`**
```sql
id, borrowing_id, return_date, returned_quantity,
condition_on_return, damage_description, damage_photo,
damage_category, inspected_by, notes, created_at
```

### **Tracking Table: `condition_history`**
```sql
id, equipment_id, return_id, previous_condition,
new_condition, description, photo, recorded_by, recorded_at
```

### **Important Views:**
- `v_equipment_damage_stats` - Per-equipment statistics
- `v_damage_trend_monthly` - Monthly trends
- `v_category_damage_stats` - Category-based stats

---

## 🎨 UI Components

### **Return Form (returns.php)**

**HTML Structure:**
```html
<form id="returnForm">
    <select name="borrowing_id">...</select>
    <input type="date" name="return_date">
    <input type="number" name="returned_quantity">
    
    <select name="condition_on_return" id="conditionSelect">
        <option value="baik">✓ Baik</option>
        <option value="rusak_ringan">⚠ Rusak Ringan</option>
        <option value="rusak_berat">❌ Rusak Berat</option>
        <option value="hilang">🔍 Hilang</option>
    </select>
    
    <!-- Conditional Fields (show if condition != 'baik') -->
    <div id="damageFields" style="display:none;">
        <textarea name="damage_description" required></textarea>
        <select name="damage_category">
            <option value="Fisik">Fisik</option>
            <option value="Fungsional">Fungsional</option>
            <option value="Lingkungan">Lingkungan</option>
            <option value="User Damage">User Damage</option>
        </select>
        <input type="file" name="damage_photo" accept="image/*">
    </div>
    
    <button type="submit">Submit Return</button>
</form>
```

**JavaScript Validation:**
```javascript
document.getElementById('conditionSelect').addEventListener('change', function() {
    const damageFields = document.getElementById('damageFields');
    
    if (this.value === 'baik') {
        damageFields.style.display = 'none';
        damageFields.querySelectorAll('input, textarea').forEach(el => {
            el.removeAttribute('required');
        });
    } else {
        damageFields.style.display = 'block';
        document.querySelector('[name="damage_description"]').setAttribute('required', 'required');
    }
});

// Form submission validation
document.getElementById('returnForm').addEventListener('submit', function(e) {
    const condition = document.querySelector('[name="condition_on_return"]').value;
    const description = document.querySelector('[name="damage_description"]').value;
    
    if (condition !== 'baik' && !description.trim()) {
        e.preventDefault();
        alert('Deskripsi kerusakan wajib diisi!');
        return false;
    }
    
    // Recommended: photo for major damage
    if (condition === 'rusak_berat') {
        const photo = document.querySelector('[name="damage_photo"]').files[0];
        if (!photo && !confirm('Tidak ada foto. Lanjutkan?')) {
            e.preventDefault();
            return false;
        }
    }
});
```

---

## 🔐 Permission Matrix

| Action | Admin | Operator | Teacher | Student |
|--------|-------|----------|---------|---------|
| Record Return | ✅ | ✅ | ❌ | ❌ |
| View All Damage | ✅ | ⚠️ | ❌ | ❌ |
| Export Report | ✅ | ❌ | ❌ | ❌ |
| View Analytics | ✅ | ✅ | ❌ | ❌ |
| Upload Photo | ✅ | ✅ | ❌ | ❌ |

---

## 📈 Analytics Queries

### **Top 10 Most Damaged Equipment**
```sql
SELECT code, name, damage_count 
FROM v_equipment_damage_stats 
WHERE damage_count > 0 
ORDER BY damage_count DESC 
LIMIT 10;
```

### **Damage Rate by Category**
```sql
SELECT category_name, 
       damaged_count, 
       total_returns,
       damage_rate 
FROM v_category_damage_stats 
ORDER BY damage_rate DESC;
```

### **Users with High Damage Rate**
```sql
SELECT u.full_name,
       COUNT(r.id) as total_returns,
       SUM(CASE WHEN r.condition_on_return != 'baik' THEN 1 ELSE 0 END) as damage_count,
       ROUND(damage_count * 100.0 / total_returns, 2) as damage_rate
FROM users u
JOIN borrowings b ON u.id = b.user_id
JOIN returns r ON b.id = r.borrowing_id
GROUP BY u.id
HAVING damage_count > 0
ORDER BY damage_rate DESC;
```

---

## 🔄 Workflow Integration

### **1. Borrowing → Return → Damage**
```
User Request → Admin Approve → User Borrow → Use Equipment → 
Return → Operator Inspect → Record Damage → Auto Update Status
```

### **2. Damage → Maintenance**
```
Damage Reported → Create Maintenance Job → Assign Technician → 
Repair → Quality Check → Update Status to 'baik'
```

### **3. Damage → Penalty**
```
Lost/Major Damage → Calculate Penalty → Send Notification → 
User Payment → Release Borrowing Restriction
```

---

## 🖼️ Photo Management

### **Upload Location**
- **Local:** `/uploads/damage_photos/`
- **Cloud:** Cloudinary (if enabled)

### **File Validation**
```php
// Allowed types
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];

// Max size
$maxSize = 5 * 1024 * 1024; // 5MB

// Filename format
$filename = 'damage_' . time() . '_' . uniqid() . '.' . $extension;
```

### **Security Best Practices**
```php
// 1. Validate file type
if (!in_array($file['type'], $allowedTypes)) {
    throw new Exception('Invalid file type');
}

// 2. Validate file size
if ($file['size'] > $maxSize) {
    throw new Exception('File too large');
}

// 3. Sanitize filename
$filename = preg_replace('/[^a-zA-Z0-9_.-]/', '', $filename);

// 4. Check upload directory permissions
if (!is_writable($uploadDir)) {
    throw new Exception('Upload directory not writable');
}

// 5. Move file securely
move_uploaded_file($file['tmp_name'], $uploadPath);
```

---

## ⚠️ Common Pitfalls

### **❌ DON'T:**
```php
// Missing damage description for damaged items
$data = [
    'condition_on_return' => 'rusak_berat',
    // No damage_description! ❌
];

// Accepting return without inspection
$data['condition_on_return'] = 'baik'; // Default, no check ❌

// Not uploading photo for major damage
// Photo is crucial for insurance claims!
```

### **✅ DO:**
```php
// Always provide description for damaged items
$data = [
    'condition_on_return' => 'rusak_berat',
    'damage_description' => 'Detailed description here', // ✅
    'damage_photo' => '/path/to/photo.jpg', // ✅
    'damage_category' => 'Fisik' // ✅
];

// Physical inspection mandatory
if ($physicalInspection === true) {
    $data['condition_on_return'] = $actualCondition; // ✅
}

// Always upload photo for rusak_berat
if ($condition === 'rusak_berat' && empty($photo)) {
    throw new Exception('Photo required for major damage!');
}
```

---

## 🎯 Best Practices

### **1. Description Format**
```
GOOD ✅:
"Kursi kaki patah di bagian depan kanan. 
Baut pengunci kendor. Penyebab: beban berlebih. 
Masih bisa digunakan tapi perlu perbaikan."

BAD ❌:
"Rusak"
```

### **2. Photo Quality**
```
GOOD ✅:
- Clear, well-lit photo
- Shows damage clearly
- Multiple angles (if major)
- File size optimized

BAD ❌:
- Blurry photo
- Bad lighting
- Too far to see damage
- Excessive file size (>5MB)
```

### **3. Category Selection**
```
GOOD ✅:
- Fisik: Patah, pecah, retak
- Fungsional: Tidak berfungsi, error
- User Damage: Kesalahan penggunaan

BAD ❌:
- "Lainnya" for everything
- Wrong category selection
```

---

## 📱 API Endpoints

### **Record Return**
```
POST /api/returns/record.php

Body:
{
    "borrowing_id": 1,
    "return_date": "2024-01-30",
    "returned_quantity": 1,
    "condition_on_return": "rusak_ringan",
    "damage_description": "...",
    "damage_photo": "base64_encoded_or_url",
    "damage_category": "Fisik"
}

Response:
{
    "success": true,
    "message": "Pengembalian berhasil dicatat",
    "id": 123
}
```

### **Get Damage Stats**
```
GET /api/analytics/damage_stats.php?start_date=2024-01-01&end_date=2024-12-31

Response:
{
    "success": true,
    "stats": {
        "baik": 100,
        "rusak_ringan": 15,
        "rusak_berat": 5,
        "hilang": 2
    },
    "damage_rate": 18.03
}
```

### **Get Damage Trend**
```
GET /api/analytics/damage_trend.php

Response:
{
    "success": true,
    "labels": ["Jan 2024", "Feb 2024", ...],
    "rusak_ringan": [5, 8, 6, ...],
    "rusak_berat": [2, 1, 3, ...],
    "hilang": [1, 0, 1, ...]
}
```

---

## 🚀 Testing Checklist

- [ ] Pengembalian kondisi baik (no damage)
- [ ] Pengembalian rusak ringan + foto + deskripsi
- [ ] Pengembalian rusak berat + foto + deskripsi
- [ ] Pengembalian item hilang (qty = 0)
- [ ] Validasi: wajib isi damage_description jika rusak
- [ ] Validasi: file type & size photo
- [ ] Equipment status auto-update ke kondisi baru
- [ ] condition_history tercatat dengan benar
- [ ] borrowings status update ke 'returned'
- [ ] Stock calculation (rusak berat tidak tersedia)
- [ ] Analytics views terupdate
- [ ] Dashboard chart tampil dengan benar
- [ ] Export report (PDF/Excel) berfungsi
- [ ] RBAC: only admin/operator bisa record
- [ ] Activity log tercatat

---

## 📚 Related Documentation

1. **Main Documentation:** `BUSINESS_LOGIC_KERUSAKAN.md`
2. **Visual Diagrams:** `DAMAGE_FLOW_DIAGRAM.md`
3. **Code Examples:** `examples/damage_management_examples.php`
4. **Database Schema:** `database/schema.sql`
5. **Model Class:** `src/models/Return.php`
6. **Admin UI:** `public/admin/returns.php`
7. **Operator UI:** `public/operator/returns.php`
8. **API:** `public/api/analytics/damage_trend.php`

---

## 💡 Tips & Tricks

### **Tip 1: Bulk Return**
Jika banyak equipment dikembalikan sekaligus, proses satu per satu dengan inspeksi terpisah.

### **Tip 2: Pre-Inspection**
Gunakan fitur `PreInspection` sebelum user meminjam untuk dokumentasi kondisi awal.

### **Tip 3: Recurring Damage**
Equipment yang rusak >3x dalam 6 bulan → consider replacement.

### **Tip 4: Insurance Claim**
Simpan semua foto kerusakan minimal 2 tahun untuk keperluan klaim asuransi.

### **Tip 5: User Education**
Jika user sering merusak equipment, berikan training khusus.

---

## 🔗 Quick Links

- Model: [`src/models/Return.php`](../src/models/Return.php)
- Admin UI: [`public/admin/returns.php`](../public/admin/returns.php)
- Operator UI: [`public/operator/returns.php`](../public/operator/returns.php)
- Examples: [`examples/damage_management_examples.php`](../examples/damage_management_examples.php)
- Schema: [`database/schema.sql`](../database/schema.sql)

---

**Last Updated:** 2026-02-04  
**Version:** 1.0  
**Maintainer:** SarprasONE Dev Team
