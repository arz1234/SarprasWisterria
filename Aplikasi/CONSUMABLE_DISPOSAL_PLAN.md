# 🗑️ CONSUMABLES & DISPOSAL SYSTEM - Implementation Plan

## 📋 Overview

Sistem untuk manage 2 jenis barang khusus:
1. **Consumables** - Barang habis pakai (spidol, kertas, dll)
2. **Disposal/Write-off** - Barang rusak total yang tidak bisa diperbaiki

---

## 🗄️ Database Schema

### **1. Add Equipment Type Field**

```sql
-- Modify equipment table to add type
ALTER TABLE equipment 
ADD COLUMN equipment_type ENUM('asset', 'consumable') DEFAULT 'asset' 
COMMENT 'asset=dapat dipinjam/diperbaiki, consumable=habis pakai';

-- Add index
ALTER TABLE equipment ADD INDEX idx_type (equipment_type);
```

### **2. Create Consumable Usage Table**

```sql
CREATE TABLE consumable_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    user_id INT NOT NULL,
    quantity_used INT NOT NULL,
    usage_date DATE NOT NULL,
    purpose VARCHAR(255),
    notes TEXT,
    approved_by INT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    
    INDEX idx_equipment (equipment_id),
    INDEX idx_user (user_id),
    INDEX idx_date (usage_date),
    INDEX idx_status (status)
) ENGINE=InnoDB;
```

### **3. Create Disposal Table**

```sql
CREATE TABLE equipment_disposals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    disposal_type ENUM('damaged', 'obsolete', 'lost', 'expired') NOT NULL,
    disposal_date DATE NOT NULL,
    reason TEXT NOT NULL,
    condition_description TEXT,
    estimated_value DECIMAL(15,2) COMMENT 'Nilai barang saat disposal',
    disposal_method ENUM('destroy', 'recycle', 'donate', 'sell') DEFAULT 'destroy',
    approved_by INT,
    approved_at TIMESTAMP NULL,
    photo_evidence VARCHAR(255),
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (approved_by) REFERENCES users(id),
    
    INDEX idx_equipment (equipment_id),
    INDEX idx_type (disposal_type),
    INDEX idx_date (disposal_date),
    INDEX idx_created (created_by)
) ENGINE=InnoDB;
```

### **4. Create Stock Movements Log**

```sql
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT NOT NULL,
    movement_type ENUM('in', 'out') NOT NULL COMMENT 'in=penambahan, out=pengurangan',
    quantity INT NOT NULL,
    reason ENUM('purchase', 'donation', 'usage', 'disposal', 'maintenance', 'adjustment') NOT NULL,
    reference_type VARCHAR(50) COMMENT 'consumable_usage, disposal, etc',
    reference_id INT COMMENT 'ID dari table reference',
    notes TEXT,
    previous_stock INT,
    new_stock INT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id),
    
    INDEX idx_equipment (equipment_id),
    INDEX idx_type (movement_type),
    INDEX idx_reason (reason),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;
```

---

## 💻 Model Implementation

### **File: `src/models/Consumable.php`**

```php
<?php
/**
 * Consumable Management Model
 * For disposable/single-use items
 */

class Consumable {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Request consumable usage
     */
    public function requestUsage($data) {
        try {
            // Check if equipment is consumable type
            $equipment = $this->db->prepare("SELECT * FROM equipment WHERE id = ? AND equipment_type = 'consumable'");
            $equipment->execute([$data['equipment_id']]);
            $item = $equipment->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                return ['success' => false, 'message' => 'Barang bukan jenis consumable'];
            }
            
            // Check stock
            if ($item['stock'] < $data['quantity_used']) {
                return ['success' => false, 'message' => 'Stok tidak cukup. Tersedia: ' . $item['stock']];
            }
            
            // Insert usage request
            $sql = "INSERT INTO consumable_usage (equipment_id, user_id, quantity_used, usage_date, purpose, notes, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['equipment_id'],
                $data['user_id'] ?? getCurrentUserId(),
                $data['quantity_used'],
                $data['usage_date'] ?? date('Y-m-d'),
                $data['purpose'],
                $data['notes'] ?? null
            ]);
            
            return ['success' => true, 'message' => 'Permintaan barang habis pakai berhasil diajukan', 'id' => $this->db->lastInsertId()];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Approve consumable usage (reduce stock)
     */
    public function approveUsage($id, $approverId) {
        try {
            $this->db->beginTransaction();
            
            // Get usage request
            $usage = $this->db->prepare("SELECT * FROM consumable_usage WHERE id = ?");
            $usage->execute([$id]);
            $request = $usage->fetch(PDO::FETCH_ASSOC);
            
            if (!$request) {
                throw new Exception('Request not found');
            }
            
            if ($request['status'] !== 'pending') {
                throw new Exception('Request sudah diproses');
            }
            
            // Get equipment
            $eq = $this->db->prepare("SELECT stock FROM equipment WHERE id = ?");
            $eq->execute([$request['equipment_id']]);
            $equipment = $eq->fetch(PDO::FETCH_ASSOC);
            
            $previousStock = $equipment['stock'];
            $newStock = $previousStock - $request['quantity_used'];
            
            if ($newStock < 0) {
                throw new Exception('Stok tidak mencukupi');
            }
            
            // Update usage status
            $update = $this->db->prepare("UPDATE consumable_usage SET status = 'approved', approved_by = ? WHERE id = ?");
            $update->execute([$approverId, $id]);
            
            // Reduce stock
            $updateStock = $this->db->prepare("UPDATE equipment SET stock = ? WHERE id = ?");
            $updateStock->execute([$newStock, $request['equipment_id']]);
            
            // Log stock movement
            $logStock = $this->db->prepare("INSERT INTO stock_movements 
                (equipment_id, movement_type, quantity, reason, reference_type, reference_id, previous_stock, new_stock, created_by)
                VALUES (?, 'out', ?, 'usage', 'consumable_usage', ?, ?, ?, ?)");
            $logStock->execute([
                $request['equipment_id'],
                $request['quantity_used'],
                $id,
                $previousStock,
                $newStock,
                $approverId
            ]);
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Penggunaan disetujui, stok dikurangi'];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Get all usage requests
     */
    public function getUsageRequests($filters = []) {
        $sql = "SELECT cu.*, e.name as equipment_name, e.code, u.full_name as user_name,
                a.full_name as approver_name
                FROM consumable_usage cu
                LEFT JOIN equipment e ON cu.equipment_id = e.id
                LEFT JOIN users u ON cu.user_id = u.id
                LEFT JOIN users a ON cu.approved_by = a.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND cu.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND cu.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        $sql .= " ORDER BY cu.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
```

### **File: `src/models/Disposal.php`**

```php
<?php
/**
 * Equipment Disposal Model
 * For write-off/disposal of damaged/unusable items
 */

class Disposal {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Create disposal request
     */
    public function create($data) {
        try {
            // Check stock
            $equipment = $this->db->prepare("SELECT * FROM equipment WHERE id = ?");
            $equipment->execute([$data['equipment_id']]);
            $item = $equipment->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                return ['success' => false, 'message' => 'Equipment tidak ditemukan'];
            }
            
            if ($item['stock'] < $data['quantity']) {
                return ['success' => false, 'message' => 'Stok tidak mencukupi'];
            }
            
            // Handle photo upload if exists
            $photoPath = null;
            if (isset($data['photo']) && !empty($data['photo']['name'])) {
                $uploadResult = uploadFile($data['photo'], 'disposals');
                if ($uploadResult['success']) {
                    $photoPath = $uploadResult['url'];
                }
            }
            
            // Insert disposal record
            $sql = "INSERT INTO equipment_disposals 
                    (equipment_id, quantity, disposal_type, disposal_date, reason, condition_description, 
                     estimated_value, disposal_method, photo_evidence, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['equipment_id'],
                $data['quantity'],
                $data['disposal_type'],
                $data['disposal_date'] ?? date('Y-m-d'),
                $data['reason'],
                $data['condition_description'] ?? null,
                $data['estimated_value'] ?? 0,
                $data['disposal_method'] ?? 'destroy',
                $photoPath,
                $data['notes'] ?? null,
                $data['created_by'] ?? getCurrentUserId()
            ]);
            
            return ['success' => true, 'message' => 'Pengajuan disposal berhasil dibuat', 'id' => $this->db->lastInsertId()];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Approve disposal (reduce stock permanently)
     */
    public function approve($id, $approverId) {
        try {
            $this->db->beginTransaction();
            
            // Get disposal
            $stmt = $this->db->prepare("SELECT * FROM equipment_disposals WHERE id = ?");
            $stmt->execute([$id]);
            $disposal = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$disposal) {
                throw new Exception('Disposal tidak ditemukan');
            }
            
            if ($disposal['approved_by']) {
                throw new Exception('Disposal sudah disetujui');
            }
            
            // Get current stock
            $eq = $this->db->prepare("SELECT stock FROM equipment WHERE id = ?");
            $eq->execute([$disposal['equipment_id']]);
            $equipment = $eq->fetch(PDO::FETCH_ASSOC);
            
            $previousStock = $equipment['stock'];
            $newStock = $previousStock - $disposal['quantity'];
            
            if ($newStock < 0) {
                throw new Exception('Stok tidak mencukupi untuk disposal');
            }
            
            // Approve disposal
            $approveStmt = $this->db->prepare("UPDATE equipment_disposals SET approved_by = ?, approved_at = NOW() WHERE id = ?");
            $approveStmt->execute([$approverId, $id]);
            
            // Reduce stock
            $updateStock = $this->db->prepare("UPDATE equipment SET stock = ? WHERE id = ?");
            $updateStock->execute([$newStock, $disposal['equipment_id']]);
            
            // Log stock movement
            $logStock = $this->db->prepare("INSERT INTO stock_movements 
                (equipment_id, movement_type, quantity, reason, reference_type, reference_id, previous_stock, new_stock, created_by)
                VALUES (?, 'out', ?, 'disposal', 'equipment_disposals', ?, ?, ?, ?)");
            $logStock->execute([
                $disposal['equipment_id'],
                $disposal['quantity'],
                $id,
                $previousStock,
                $newStock,
                $approverId
            ]);
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Disposal disetujui, stok dikurangi'];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Get all disposals
     */
    public function getAll($filters = []) {
        $sql = "SELECT d.*, e.name as equipment_name, e.code,
                u.full_name as created_by_name, a.full_name as approver_name
                FROM equipment_disposals d
                LEFT JOIN equipment e ON d.equipment_id = e.id
                LEFT JOIN users u ON d.created_by = u.id
                LEFT JOIN users a ON d.approved_by = a.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['type'])) {
            $sql .= " AND d.disposal_type = ?";
            $params[] = $filters['type'];
        }
        
        if (!empty($filters['pending'])) {
            $sql .= " AND d.approved_by IS NULL";
        }
        
        $sql .= " ORDER BY d.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get disposal statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total disposals
        $stats['total'] = $this->db->query("SELECT COUNT(*) FROM equipment_disposals WHERE approved_by IS NOT NULL")->fetchColumn();
        
        // By type
        $byType = $this->db->query("
            SELECT disposal_type, COUNT(*) as count, SUM(quantity) as total_qty
            FROM equipment_disposals
            WHERE approved_by IS NOT NULL
            GROUP BY disposal_type
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        $stats['by_type'] = $byType;
        
        // Pending approvals
        $stats['pending'] = $this->db->query("SELECT COUNT(*) FROM equipment_disposals WHERE approved_by IS NULL")->fetchColumn();
        
        // Total estimated value lost
        $stats['total_value'] = $this->db->query("SELECT SUM(estimated_value * quantity) FROM equipment_disposals WHERE approved_by IS NOT NULL")->fetchColumn() ?? 0;
        
        return $stats;
    }
}
```

---

## 🎨 UI Pages

### **Page 1: Consumable Request (User)**
**Path:** `public/user/consumable_request.php`

### **Page 2: Disposal Request (Admin)**
**Path:** `public/admin/disposals.php`

### **Page 3: Stock Movements Log**
**Path:** `public/admin/stock_movements.php`

---

## 📊 Workflow Diagrams

### **Consumable Flow:**
```
User Request → Admin Approve → Stock - quantity → Log Movement
```

### **Disposal Flow:**
```
Admin Create Disposal → 
  Upload Photo Evidence → 
    Approve → 
      Stock - quantity (permanent) → 
        Log as Disposed
```

---

## ✅ Next Steps

1. Run database migration
2. Create model files
3. Create UI pages
4. Test workflows

**File ini dibuat sebagai planning document**
