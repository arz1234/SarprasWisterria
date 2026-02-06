# SarprasONE - Analisis Database & Soft Delete

## 📊 Status Saat Ini

### ❌ **SOFT DELETE: BELUM DIIMPLEMENTASIKAN**

Sistem SarprasONE saat ini **TIDAK menggunakan soft delete**. Semua operasi delete adalah **hard delete** (data benar-benar dihapus dari database).

---

## 🔍 Analisis Detail

### 1. **Schema Database**

#### Tabel TIER 1 (Core):
✅ **Sudah Terhubung dengan Database**
- ✅ `users` - Manajemen pengguna
- ✅ `categories` - Kategori equipment
- ✅ `equipment` - Data peralatan
- ✅ `borrowings` - Peminjaman
- ✅ `returns` - Pengembalian
- ✅ `condition_history` - Riwayat kondisi
- ✅ `complaints` - Pengaduan
- ✅ `complaint_notes` - Catatan pengaduan
- ✅ `activity_logs` - Log aktivitas

#### Tabel TIER 2 (Advanced):
✅ **Sudah Terhubung dengan Database**
- ✅ `pre_borrow_inspections` - Inspeksi pra-peminjaman
- ✅ `inspection_checklist_items` - Checklist inspeksi
- ✅ `maintenance_schedules` - Jadwal maintenance
- ✅ `maintenance_history` - Riwayat maintenance

#### Views (Database Views):
✅ **Sudah Dibuat**
- ✅ `v_available_equipment` - Equipment tersedia
- ✅ `v_active_borrowings` - Peminjaman aktif
- ✅ `v_equipment_damage_stats` - Statistik kerusakan
- ✅ `v_damage_trend_monthly` - Tren kerusakan bulanan
- ✅ `v_category_damage_stats` - Statistik kerusakan per kategori
- ✅ `v_borrowing_trend_monthly` - Tren peminjaman bulanan
- ✅ `v_top_borrowed_equipment` - Equipment paling sering dipinjam
- ✅ `v_maintenance_cost_trend` - Tren biaya maintenance

### 2. **Soft Delete Status**

❌ **Tidak Ada Kolom Soft Delete di Tabel Manapun**
- Tidak ada kolom `deleted_at`
- Tidak ada kolom `is_deleted`
- Semua operasi DELETE adalah hard delete

---

## ⚠️ Risiko Hard Delete

### Masalah yang Mungkin Terjadi:

1. **Data Loss Permanen**
   - Data yang dihapus tidak bisa dikembalikan
   - Tidak ada audit trail untuk data yang dihapus

2. **Referential Integrity Issues**
   - Jika user dihapus, semua borrowing history ikut terhapus (CASCADE)
   - Jika equipment dihapus, semua data terkait hilang

3. **Compliance & Audit**
   - Sulit untuk audit siapa yang menghapus data
   - Tidak ada backup otomatis untuk data yang dihapus

4. **Reporting Issues**
   - Laporan historis bisa tidak akurat karena data hilang
   - Statistik bisa terdistorsi

---

## ✅ Rekomendasi: Implementasi Soft Delete

### Tabel yang Sebaiknya Menggunakan Soft Delete:

#### **High Priority:**
1. ✅ `users` - Jangan hapus user, nonaktifkan saja
2. ✅ `equipment` - Penting untuk history
3. ✅ `categories` - Penting untuk referensi
4. ✅ `borrowings` - Data historis penting
5. ✅ `complaints` - Audit trail

#### **Medium Priority:**
6. ✅ `maintenance_schedules` - History maintenance
7. ✅ `pre_borrow_inspections` - Audit trail

#### **Low Priority (Bisa Hard Delete):**
8. ⚪ `activity_logs` - Sudah log, bisa hard delete
9. ⚪ `complaint_notes` - Follow-up notes
10. ⚪ `inspection_checklist_items` - Detail items

---

## 🛠️ Implementasi Soft Delete

### Langkah 1: Tambahkan Kolom `deleted_at`

```sql
-- Users
ALTER TABLE users 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);

-- Equipment
ALTER TABLE equipment 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);

-- Categories
ALTER TABLE categories 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);

-- Borrowings
ALTER TABLE borrowings 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);

-- Complaints
ALTER TABLE complaints 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);

-- Maintenance Schedules
ALTER TABLE maintenance_schedules 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);

-- Pre-Borrow Inspections
ALTER TABLE pre_borrow_inspections 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL,
ADD INDEX idx_deleted_at (deleted_at);
```

### Langkah 2: Update Model PHP

Tambahkan method soft delete di setiap model:

```php
/**
 * Soft delete - Mark as deleted without removing from database
 */
public function softDelete($id) {
    $stmt = $this->db->prepare("
        UPDATE {table_name} 
        SET deleted_at = NOW() 
        WHERE id = ? AND deleted_at IS NULL
    ");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/**
 * Restore soft deleted item
 */
public function restore($id) {
    $stmt = $this->db->prepare("
        UPDATE {table_name} 
        SET deleted_at = NULL 
        WHERE id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/**
 * Get all including soft deleted
 */
public function getAllWithTrashed() {
    $stmt = $this->db->query("SELECT * FROM {table_name}");
    return $stmt->fetchAll();
}

/**
 * Get only soft deleted items
 */
public function getOnlyTrashed() {
    $stmt = $this->db->query("SELECT * FROM {table_name} WHERE deleted_at IS NOT NULL");
    return $stmt->fetchAll();
}
```

### Langkah 3: Update Query di Semua Model

Tambahkan filter `WHERE deleted_at IS NULL` di semua query SELECT:

```php
// Before
SELECT * FROM users WHERE id = ?

// After
SELECT * FROM users WHERE id = ? AND deleted_at IS NULL
```

### Langkah 4: Update Views

```sql
-- Update existing views to exclude soft deleted items
CREATE OR REPLACE VIEW v_available_equipment AS
SELECT 
    e.*,
    c.name as category_name,
    (e.stock - COALESCE(SUM(CASE 
        WHEN b.status IN ('approved', 'active') 
        AND b.borrow_date <= CURDATE() 
        AND (b.actual_return_date IS NULL OR b.actual_return_date >= CURDATE())
        AND b.deleted_at IS NULL  -- Add this
        THEN b.quantity 
        ELSE 0 
    END), 0)) as available_stock
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id AND c.deleted_at IS NULL  -- Add this
LEFT JOIN borrowings b ON e.id = b.equipment_id
WHERE e.deleted_at IS NULL  -- Add this
GROUP BY e.id;
```

---

## 📋 Checklist Implementasi

### Database Changes:
- [ ] Tambahkan kolom `deleted_at` ke tabel `users`
- [ ] Tambahkan kolom `deleted_at` ke tabel `equipment`
- [ ] Tambahkan kolom `deleted_at` ke tabel `categories`
- [ ] Tambahkan kolom `deleted_at` ke tabel `borrowings`
- [ ] Tambahkan kolom `deleted_at` ke tabel `complaints`
- [ ] Tambahkan kolom `deleted_at` ke tabel `maintenance_schedules`
- [ ] Tambahkan kolom `deleted_at` ke tabel `pre_borrow_inspections`
- [ ] Update semua views untuk exclude soft deleted items

### Model Changes:
- [ ] Update `User.php` - tambahkan soft delete methods
- [ ] Update `Equipment.php` - tambahkan soft delete methods
- [ ] Update `Category.php` - tambahkan soft delete methods
- [ ] Update `Borrowing.php` - tambahkan soft delete methods
- [ ] Update `Complaint.php` - tambahkan soft delete methods
- [ ] Update `Maintenance.php` - tambahkan soft delete methods
- [ ] Update `PreInspection.php` - tambahkan soft delete methods

### UI Changes:
- [ ] Tambahkan halaman "Trash" untuk admin
- [ ] Tambahkan tombol "Restore" di halaman trash
- [ ] Tambahkan konfirmasi "Permanent Delete"
- [ ] Update semua delete button untuk soft delete

---

## 🎯 Kesimpulan

### Status Saat Ini:
✅ **Semua tabel sudah terhubung dengan database**
✅ **Semua views sudah dibuat**
✅ **Semua foreign keys sudah benar**
❌ **Soft delete BELUM diimplementasikan**

### Rekomendasi:
1. **Implementasikan soft delete** untuk tabel-tabel penting
2. **Buat halaman Trash** untuk admin mengelola data yang dihapus
3. **Update semua model** untuk mendukung soft delete
4. **Tambahkan fitur Restore** untuk mengembalikan data yang terhapus

### Prioritas:
🔴 **High**: Users, Equipment, Categories
🟡 **Medium**: Borrowings, Complaints, Maintenance
🟢 **Low**: Logs, Notes

---

**Dibuat**: 2026-01-16
**Versi**: 1.0
