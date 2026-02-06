# 🔧 Rencana Revisi Aplikasi SarprasONE

## 📋 Revisi yang Diminta

### 1. **Pembatasan Akses Berdasarkan Role**
**Guru** dapat:
- Meminjam Aset (Equipment)
- Memakai Barang Sekali Pakai (Consumables)  
- Menggunakan Set/Batch Equipment

**Siswa** dapat:
- HANYA meminjam Aset (Equipment)
- TIDAK bisa menggunakan Consumables

### 2. **Multi-Item Borrowing (Galeri Style)**
- User (Guru/Siswa) bisa meminjam lebih dari 2 barang dalam 1 transaksi
- UI seperti gallery selection - pilih multiple items sekaligus
- Tampilan card dengan kemampuan memilih beberapa barang

### 3. **Filter Kategori di Admin**
- Admin bisa melihat dan klik kategori barang
- Filter barang berdasarkan kategori yang dipilih
- Tampil daftar barang dalam kategori tersebut

### 4. **Perbaikan UX: Hapus Pesan "Peminjaman Berhasil" yang Membingungkan**
- Jangan langsung tampilkan "Peminjaman Berhasil!"
- Alasannya: Membingungkan user karena masih perlu approval admin
- Ganti dengan pesan yang lebih jelas: "Pengajuan peminjaman terkirim, menunggu persetujuan admin"

---

## 🗂️ File yang Akan Dimodifikasi

### **A. Database Migration**
1. ✅ `migrate_borrowing_multi_item.php` (sudah ada)
   - Membuat tabel `borrowing_items` untuk multi-item support

### **B. Models**
1. `src/models/Borrowing.php`
   - Tambah method `createMultiple()` untuk multi-item
   - Update method `getAll()` untuk join dengan `borrowing_items`
   - Tambah role validation (guru vs siswa)

2. `src/models/Equipment.php`
   - Update untuk mendukung multi-item selection

3. `src/models/Category.php`
   - Pastikan fitur filter tersedia

### **C. Views - User**
1. `public/user/browse.php`
   - ✅ Ubah pesan success (line 362)
   - Tambah multi-select gallery UI
   - Tambah cart/keranjang barang

2. `public/user/dashboard.php`
   - Update tampilan untuk multi-item borrowing

### **D. Views - Admin**
1. `public/admin/equipment.php`
   - Tambah filter kategori di header/sidebar
   - Onclick kategori = filter barang

2. `public/admin/borrowings.php`
   - Update untuk menampilkan multi-item dalam 1 card

### **E. API/Controllers**
1. Buat/update controller untuk handle multi-item submission

---

## 📝 Detail Implementasi

### **Revisi 1: Role-Based Access Control**

```php
// Di Borrowing Model
public function create($data) {
    $user = getCurrentUser();
    $userRole = $user['role'];
    
    // Cek apakah user siswa mencoba pinjam consumable
    if ($userRole === 'student') {
        $equipment = $this->equipmentModel->findById($data['equipment_id']);
        if ($equipment['type'] === 'consumable') {
            return [
                'success' => false,
                'message' => 'Siswa hanya dapat meminjam aset, tidak dapat menggunakan barang consumable'
            ];
        }
    }
    
    // Proses peminjaman...
}
```

### **Revisi 2: Multi-Item Gallery Selection**

**UI Flow:**
```
1. User buka halaman browse equipment
2. Lihat grid equipment (seperti sekarang)
3. User bisa klik "+" pada setiap item → Masuk ke keranjang
4. Keranjang floating di kanan atas (badge jumlah item)
5. User bisa review keranjang, atur quantity per item
6. Submit semua sekaligus dalam 1 borrowing request
```

**Database Structure:**
```
borrowings table:
- id
- user_id
- borrow_date
- estimated_return_date
- purpose
- status
- is_multi_item = 1 (flag)

borrowing_items table:
- id
- borrowing_id (FK)
- equipment_id (FK)
- quantity
```

### **Revisi 3: Admin Category Filter**

**UI Update di equipment.php:**
```html
<!-- Tambah filter categories -->
<div class="category-filters mb-4">
    <button class="filter-btn" data-category="all">Semua</button>
    <?php foreach ($categories as $cat): ?>
        <button class="filter-btn" data-category="<?= $cat['id'] ?>">
            <?= $cat['name'] ?>
        </button>
    <?php endforeach; ?>
</div>
```

**JavaScript:**
```javascript
filterButtons.forEach(btn => {
    btn.addEventListener('click', function() {
        const categoryId = this.dataset.category;
        filterEquipmentByCategory(categoryId);
    });
});
```

### **Revisi 4: Fix Success Message**

**Before (browse.php line 362):**
```html
<h3 class="text-xl font-bold text-white">✅ Peminjaman Berhasil!</h3>
```

**After:**
```html
<h3 class="text-xl font-bold text-white">📝 Pengajuan Terkirim!</h3>
<p class="text-sm text-gray-400">Menunggu persetujuan admin</p>
```

---

## ✅ Checklist Implementasi

### Phase 1: Database & Backend
- [ ] Run migration `migrate_borrowing_multi_item.php`
- [ ] Update `Borrowing.php` model
  - [ ] Add `createMultiple()` method
  - [ ] Add role validation
  - [ ] Update queries to support multi-item
- [ ] Update `Equipment.php` model (jika perlu)

### Phase 2: User Interface - Multi-Item
- [ ] Update `browse.php`
  - [ ] Add shopping cart UI
  - [ ] Add gallery-style multi-select
  - [ ] Add cart floating button
  - [ ] Create cart modal
- [ ] Update form submission untuk multi-item

### Phase 3: Admin Interface
- [ ] Update `equipment.php`
  - [ ] Add category filter buttons
  - [ ] Add filter JavaScript
- [ ] Update `borrowings.php`
  - [ ] Display multi-item borrowings properly

### Phase 4: UX Improvements
- [x] Fix "Peminjaman Berhasil" message → "Pengajuan Terkirim"
- [ ] Add better status indicators
- [ ] Add loading states

---

## 🎯 Priority Order

1. **Paling Urgent**: Fix success message (Revisi 4)
2. **High Priority**: Multi-item borrowing (Revisi 2)
3. **Medium**: Admin category filter (Revisi 3)
4. **Medium**: Role-based access (Revisi 1)

---

## 🚀 Next Steps

1. Confirm database migration sudah dijalankan
2. Mulai implementasi dari Priority 1
3. Testing setiap fitur sebelum lanjut
4. Deploy bertahap

