# 📱 QR Code Multi-Item Borrowing - Technical Documentation

## 🎯 Overview

Sistem QR Code telah ditingkatkan untuk mendukung peminjaman multi-item. Sekarang satu QR code bisa merepresentasikan beberapa barang yang dipinjam dalam satu transaksi.

---

## 🗂️ Database Schema

### Table: `borrowings`
```sql
- is_multi_item TINYINT(1) DEFAULT 0  -- Flag untuk multi-item borrowing
- equipment_id INT NULL               -- NULL jika multi-item
```

### Table: `borrowing_items`
```sql
- id INT PRIMARY KEY AUTO_INCREMENT
- borrowing_id INT                    -- FK ke borrowings.id  
- equipment_item_id INT               -- FK ke equipment.id
- quantity INT DEFAULT 1              -- Jumlah item yang dipinjam
- condition_before VARCHAR(50)
- condition_after VARCHAR(50)
- notes TEXT
- created_at TIMESTAMP
```

---

## 🔧 Backend Implementation

### 1. **QRCodeGenerator.php**

#### Method: `generateBorrowingQR($borrowingId)`

**Logic Flow:**
```
1. Fetch borrowing data dari `borrowings` table
2. Check flag `is_multi_item`
3. IF is_multi_item == 1:
     - Fetch items dari `borrowing_items` JOIN `equipment`
     - Build QR data dengan array of items
   ELSE:
     - Fetch single equipment dari `equipment` table  
     - Build QR data dengan single item
4. Generate QR code URL via API
5. Return QR URL
```

**QR Data Format (Multi-Item):**
```json
{
  "type": "borrowing",
  "is_multi_item": true,
  "borrowing_id": 14,
  "user_id": 5,
  "user_name": "John Doe",
  "items": [
    {
      "equipment_id": 10,
      "equipment_code": "LAP-001",
      "equipment_name": "Laptop Asus",
      "quantity": 1
    },
    {
      "equipment_id": 15,
      "equipment_code": "MIC-003",
      "equipment_name": "Microphone",
      "quantity": 2
    }
  ],
  "item_count": 2,
  "borrowed_at": "2026-02-04",
  "return_date": "2026-02-11"
}
```

**QR Data Format (Single-Item):**
```json
{
  "type": "borrowing",
  "is_multi_item": false,
  "borrowing_id": 12,
  "user_id": 5,
  "user_name": "John Doe",
  "equipment_id": 8,
  "equipment_code": "CAM-001",
  "equipment_name": "Camera Canon",
  "borrowed_at": "2026-02-04",
  "return_date": "2026-02-11"
}
```

---

### 2. **Borrowing.php**

#### Method: `findById($id)`

**Enhanced Logic:**
```php
1. Fetch borrowing data (without JOIN equipment)
2. Check is_multi_item flag
3. IF is_multi_item == 1:
     - Fetch items from borrowing_items
     - Store in $borrowing['items']
     - Create summary for equipment_name display
     - Set flag is_multi_item_display = true
   ELSE:
     - Fetch single equipment data
     - Populate equipment_name, equipment_code
     - Set flag is_multi_item_display = false
4. Return enriched $borrowing array
```

**Return Structure (Multi-Item):**
```php
[
    'id' => 14,
    'user_id' => 5,
    'borrower_name' => 'John Doe',
    'is_multi_item' => 1,
    'is_multi_item_display' => true,
    'equipment_name' => '2 Barang: Laptop Asus, Microphone',
    'equipment_code' => 'MULTI-14',
    'items' => [
        [
            'equipment_item_id' => 10,
            'equipment_name' => 'Laptop Asus',
            'equipment_code' => 'LAP-001',
            'quantity' => 1
        ],
        [
            'equipment_item_id' => 15,
            'equipment_name' => 'Microphone',
            'equipment_code' => 'MIC-003',
            'quantity' => 2
        ]
    ],
    // ... other borrowing fields
]
```

---

## 🎨 Frontend Implementation

### QR Modal (`browse.php`)

**UI Logic:**
```php
<?php if (isset($borrowingForQR['is_multi_item_display']) && $borrowingForQR['is_multi_item_display']): ?>
    <!-- MULTI-ITEM UI -->
    <div class="bg-purple-900/20 border border-purple-900/50 rounded-xl p-4 mb-4">
        <h4>Daftar Barang yang Dipinjam (<?php echo count($borrowingForQR['items']); ?> items)</h4>
        <div class="space-y-2 max-h-40 overflow-y-auto">
            <?php foreach ($borrowingForQR['items'] as $item): ?>
                <div class="flex items-center justify-between">
                    <div>
                        <p><?php echo $item['equipment_name']; ?></p>
                        <p class="text-xs"><?php echo $item['equipment_code']; ?></p>
                    </div>
                    <span class="badge"><?php echo $item['quantity']; ?>x</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <!-- SINGLE-ITEM UI -->
    <div class="bg-gray-800/30 border border-gray-700/50 rounded-xl p-3 mb-4">
        <p class="text-sm">Barang yang dipinjam:</p>
        <p class="font-bold"><?php echo $borrowingForQR['equipment_name']; ?></p>
        <p class="text-xs"><?php echo $borrowingForQR['equipment_code']; ?></p>
    </div>
<?php endif; ?>
```

**Visual Differences:**
- **Multi-Item**: Purple card dengan list scrollable
- **Single-Item**: Gray card dengan info singkat
- **Badge**: Shows quantity untuk setiap item

---

## 🔄 Flow Diagram

```
USER ACTION: Submit Multi-Item Cart
         ↓
submit_borrow_multi.php
         ↓
Borrowing::createMultiple()
    - Insert into `borrowings` (is_multi_item=1, equipment_id=NULL)
    - Insert each item into `borrowing_items`
    - Return borrowing_id
         ↓
Redirect ke browse.php dengan session show_qr_modal
         ↓
browse.php detects session
         ↓
Call: $borrowingModel->findById($borrowingId)
    - Detects is_multi_item = 1
    - Fetch items dari borrowing_items
    - Return array with ['items']
         ↓
QR Modal rendered dengan kondisi:
    IF is_multi_item_display == true:
        → Show purple list dengan semua items
    ELSE:
        → Show single item gray card
         ↓
JavaScript: Generate QR via API
    → QRCodeGenerator::generateBorrowingQR()
        - Detects is_multi_item flag
        - Build QR data dengan items array
        - Return QR URL
         ↓
Display QR Code + Download Button
```

---

## ✅ Testing Checklist

- [ ] Test multi-item borrowing (3+ items)
- [ ] Test single-item borrowing (backward compatibility)
- [ ] Test QR generation untuk multi-item
- [ ] Test QR modal display multi-item
- [ ] Test QR modal display single-item
- [ ] Test download QR code multi-item
- [ ] Test scan QR code multi-item (admin side)

---

## 📝 Notes

1. **Backward Compatibility**: Legacy single-item borrowing masih berfungsi normal
2. **QR Data Size**: Multi-item dengan banyak barang akan menghasilkan QR data yang lebih besar. Google Charts API memiliki limit ~2KB untuk data URL.
3. **Fallback**: Jika Google Charts gagal, sistem otomatis fallback ke QR Server API
4. **Security**: QR data tidak di-encrypt, hanya JSON plain text. Consider adding signature untuk production.

---

**Last Updated**: 2026-02-04  
**Version**: 1.0  
**Author**: Antigravity AI
