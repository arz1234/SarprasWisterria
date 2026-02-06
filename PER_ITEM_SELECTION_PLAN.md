# 🎯 Per-Item Selection System - Implementation Plan

## Objective
User dapat memilih barang secara individual ketika meminjam.
Contoh: Mouse A ada 15 unit dengan kondisi berbeda-beda.
User harus bisa pilih:
- Mouse A #1 (Baik)
- Mouse A #5 (Rusak Ringan)
- Mouse A #12 (Baik)

---

## Current System
- `equipment` table: Menyimpan barang dengan `stock` aggregate
- User memilih barang + quantity
- Tidak ada tracking per-unit individual

---

## New System Design

### Option A: Individual Item Tracking (RECOMMENDED)
Setiap unit barang punya record sendiri dengan nomor unik.

**Database Changes:**
```sql
-- Tambah kolom di equipment table
ALTER TABLE equipment ADD COLUMN unit_number INT DEFAULT NULL;
ALTER TABLE equipment ADD COLUMN parent_equipment_id INT DEFAULT NULL;
ALTER TABLE equipment ADD COLUMN is_individual_unit TINYINT(1) DEFAULT 0;

-- Struktur:
-- Parent item (is_individual_unit = 0): Mouse A (tidak dipinjam directly)
-- Child items (is_individual_unit = 1): 
--   - Mouse A #1 (unit_number = 1, parent_equipment_id = parent_id)
--   - Mouse A #2 (unit_number = 2, parent_equipment_id = parent_id)
--   - Mouse A #3 (unit_number = 3, parent_equipment_id = parent_id)
```

**Pros:**
- Setiap unit punya kondisi sendiri
- History tracking per unit
- Flexible untuk maintenance per unit

**Cons:**
- Perlu migration untuk existing data
- UI lebih kompleks

---

### Option B: Unit Variants Table (SIMPLER)
Parent tetap di `equipment`, units di table terpisah.

**Database:**
```sql
CREATE TABLE equipment_units (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    unit_number INT NOT NULL,
    current_condition VARCHAR(50),
    status ENUM('available', 'borrowed', 'maintenance', 'disposed'),
    notes TEXT,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id)
);
```

**Pros:**
- Cleaner separation
- Existing equipment table tidak berubah banyak
- Easier migration

**Cons:**
- Need JOIN untuk queries

---

## Recommended: Option B

**Implementation Steps:**

1. ✅ Create `equipment_units` table
2. ✅ Buat migration script untuk populate units dari existing stock
3. ✅ Update browse.php untuk show unit selection modal
4. ✅ Update borrowing system untuk save borrowed unit IDs
5. ✅ Update return system
6. ✅ Update admin equipment page untuk manage units

---

**File yang Perlu Diubah**:
- `database/migrations/` - New migration
- `src/models/Equipment.php` - Add unit methods
- `public/user/browse.php` - Unit selection UI
- `src/models/Borrowing.php` - Save unit_ids
- `public/admin/equipment.php` - Unit management

---

**Status**: READY FOR IMPLEMENTATION
