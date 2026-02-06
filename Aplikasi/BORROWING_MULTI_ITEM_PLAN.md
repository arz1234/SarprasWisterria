# 🔧 BORROWING ENHANCEMENT - Implementation Plan

## 📋 New Features

### 1. **Multiple Items per Borrowing**
Allow users to borrow multiple different items in one borrowing request.

### 2. **7-Day Maximum Limit**
Auto-set maximum borrowing period to 7 days (1 week).

---

## 🗄️ Database Changes Required

### **Option A: New Junction Table (RECOMMENDED)**

```sql
-- Create borrowing_items table
CREATE TABLE borrowing_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL,
    equipment_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id),
    INDEX idx_borrowing (borrowing_id),
    INDEX idx_equipment (equipment_id)
) ENGINE=InnoDB;
```

**Struktur:**
```
borrowings (1) ──── (Many) borrowing_items ──── (1) equipment
```

**Example Data:**
```
Borrowing ID: 123
User: Arka
Borrow Date: 2026-02-04
Return Date: 2026-02-11 (auto +7 days)

borrowing_items:
- Item 1: Laptop ASUS (qty: 1)
- Item 2: Mouse Wireless (qty: 2)
- Item 3: Keyboard Mech (qty: 1)
```

---

### **Option B: Keep Current Table (SIMPLER)**

Keep `borrowings` table as is, allow multiple rows with same `user_id` and dates.

**Pros:** No migration needed  
**Cons:** Less clean, no grouping

---

## 📝 Files to Modify

### **1. Model: `src/models/Borrowing.php`**

#### **A. Update create() method:**

```php
/**
 * Create multi-item borrowing request
 * $data = [
 *     'user_id' => 1,
 *     'items' => [
 *         ['equipment_id' => 5, 'quantity' => 1],
 *         ['equipment_id' => 8, 'quantity' => 2]
 *     ],
 *     'borrow_date' => '2026-02-04',
 *     'estimated_return_date' => '2026-02-11', // Auto +7 days
 *     'purpose' => 'Presentasi'
 * ]
 */
public function createMultiple($data) {
    try {
        $this->db->beginTransaction();
        
        // Validate dates
        $borrowDate = $data['borrow_date'];
        $returnDate = $data['estimated_return_date'];
        
        // ENFORCE 7-DAY LIMIT
        $maxReturnDate = date('Y-m-d', strtotime($borrowDate . ' +7 days'));
        if (strtotime($returnDate) > strtotime($maxReturnDate)) {
            return ['success' => false, 'message' => 'Maksimal peminjaman 7 hari!'];
        }
        
        // Create main borrowing record
        $sql = "INSERT INTO borrowings (user_id, borrow_date, estimated_return_date, purpose, status) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['user_id'] ?? getCurrentUserId(),
            $borrowDate,
            $returnDate,
            $data['purpose'],
            STATUS_PENDING
        ]);
        
        $borrowingId = $this->db->lastInsertId();
        
        // Insert each item
        $sqlItem = "INSERT INTO borrowing_items (borrowing_id, equipment_id, quantity) 
                    VALUES (?, ?, ?)";
        $stmtItem = $this->db->prepare($sqlItem);
        
        foreach ($data['items'] as $item) {
            // Check availability
            $availability = $this->equipmentModel->checkAvailability(
                $item['equipment_id'],
                $item['quantity'],
                $borrowDate,
                $returnDate
            );
            
            if (!$availability['available']) {
                $this->db->rollBack();
                $equipment = $this->equipmentModel->findById($item['equipment_id']);
                return [
                    'success' => false, 
                    'message' => 'Stok ' . $equipment['name'] . ' tidak cukup. Tersedia: ' . $availability['available_stock']
                ];
            }
            
            $stmtItem->execute([$borrowingId, $item['equipment_id'], $item['quantity']]);
        }
        
        $this->db->commit();
        
        return ['success' => true, 'message' => 'Peminjaman berhasil diajukan!', 'id' => $borrowingId];
        
    } catch (PDOException $e) {
        $this->db->rollBack();
        return ['success' => false, 'message' => 'Gagal: ' . $e->getMessage()];
    }
}
```

#### **B. Update getAll() to fetch items:**

```php
public function getWithItems($id) {
    $sql = "SELECT b.*, u.full_name as user_name,
            GROUP_CONCAT(CONCAT(e.name, ' (', bi.quantity, ')') SEPARATOR ', ') as items_list
            FROM borrowings b
            LEFT JOIN users u ON b.user_id = u.id
            LEFT JOIN borrowing_items bi ON b.id = bi.borrowing_id
            LEFT JOIN equipment e ON bi.equipment_id = e.id
            WHERE b.id = ?
            GROUP BY b.id";
    
    $stmt = $this->db->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
```

---

### **2. View: `public/user/borrowings.php`**

#### **Update Borrow Form:**

```html
<div id="borrowModal" class="hidden">
    <form method="POST" action="borrow_submit.php">
        <h3>Ajukan Peminjaman</h3>
        
        <!-- Multi-Select Equipment -->
        <div id="itemsContainer">
            <div class="item-row">
                <select name="items[0][equipment_id]" required>
                    <option>Pilih Equipment</option>
                    <?php foreach ($availableEquipment as $eq): ?>
                        <option value="<?= $eq['id'] ?>"><?= $eq['name'] ?> (Stock: <?= $eq['stock'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                
                <input type="number" name="items[0][quantity]" min="1" value="1" placeholder="Jumlah">
                
                <button type="button" onclick="removeItem(0)" class="btn-remove">×</button>
            </div>
        </div>
        
        <button type="button" onclick="addItemRow()" class="btn-add">+ Tambah Item</button>
        
        <!-- Dates with 7-day limit -->
        <label>Tanggal Pinjam:</label>
        <input type="date" name="borrow_date" id="borrowDate" required 
               min="<?= date('Y-m-d') ?>" 
               onchange="updateReturnDate()">
        
        <label>Tanggal Kembali: <small class="text-gray-400">(Maksimal 7 hari)</small></label>
        <input type="date" name="estimated_return_date" id="returnDate" required readonly>
        
        <label>Tujuan Peminjaman:</label>
        <textarea name="purpose" required></textarea>
        
        <button type="submit">Ajukan Peminjaman</button>
    </form>
</div>

<script>
let itemCount = 1;

function addItemRow() {
    const container = document.getElementById('itemsContainer');
    const newRow = `
        <div class="item-row" id="item-${itemCount}">
            <select name="items[${itemCount}][equipment_id]" required>
                <option>Pilih Equipment</option>
                <?php foreach ($availableEquipment as $eq): ?>
                    <option value="<?= $eq['id'] ?>"><?= $eq['name'] ?> (Stock: <?= $eq['stock'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="items[${itemCount}][quantity]" min="1" value="1">
            <button type="button" onclick="removeItem(${itemCount})" class="btn-remove">×</button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', newRow);
    itemCount++;
}

function removeItem(id) {
    if (itemCount > 1) {
        document.getElementById('item-' + id)?.remove();
        itemCount--;
    } else {
        alert('Minimal harus ada 1 item!');
    }
}

function updateReturnDate() {
    const borrowDate = document.getElementById('borrowDate').value;
    if (borrowDate) {
        const borrow = new Date(borrowDate);
        // Auto set +7 days (max limit)
        const maxReturn = new Date(borrow);
        maxReturn.setDate(maxReturn.getDate() + 7);
        
        const returnInput = document.getElementById('returnDate');
        returnInput.value = maxReturn.toISOString().split('T')[0];
        returnInput.max = maxReturn.toISOString().split('T')[0];
        returnInput.min = borrowDate;
    }
}

// Auto-set return date on page load
document.addEventListener('DOMContentLoaded', function() {
    const borrowInput = document.getElementById('borrowDate');
    borrowInput.value = '<?= date('Y-m-d') ?>';
    updateReturnDate();
});
</script>

<style>
.item-row {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 10px;
    margin-bottom: 10px;
    align-items: center;
}

.btn-add {
    background: #4caf50;
    color: white;
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    margin: 10px 0;
}

.btn-remove {
    background: #f44336;
    color: white;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 20px;
}
</style>
```

---

### **3. Controller: `public/user/borrow_submit.php`**

```php
<?php
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrowingModel = new Borrowing();
    
    // Prepare data
    $data = [
        'user_id' => getCurrentUserId(),
        'items' => $_POST['items'] ?? [],
        'borrow_date' => $_POST['borrow_date'],
        'estimated_return_date' => $_POST['estimated_return_date'],
        'purpose' => $_POST['purpose']
    ];
    
    // Validate at least 1 item
    if (empty($data['items'])) {
        $_SESSION['error'] = 'Pilih minimal 1 barang!';
        header('Location: borrowings.php');
        exit;
    }
    
    // Create borrowing
    $result = $borrowingModel->createMultiple($data);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    header('Location: borrowings.php');
    exit;
}
?>
```

---

## ✅ Summary

**New Features:**
1. ✅ Multi-item borrowing (add multiple equipment in 1 request)
2. ✅ Auto 7-day limit (return date max = borrow + 7 days)
3. ✅ Dynamic item rows (add/remove items)
4. ✅ Stock validation per item
5. ✅ Transaction safety (rollback if any item fails)

**User Experience:**
```
1. Click "Pinjam Equipment"
2. Choose item #1 + quantity
3. Click "+ Tambah Item" (optional)
4. Choose item #2 + quantity
5. Select borrow date
6. Return date auto-set to +7 days (max)
7. Enter purpose
8. Submit → 1 borrowing request with multiple items
```

**Benefits:**
- Users don't create multiple separate requests
- Cleaner admin approval (1 request = 1 approval for all items)
- Enforced 7-day policy
- Better tracking & reporting
