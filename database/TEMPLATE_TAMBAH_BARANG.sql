-- =====================================================
-- TEMPLATE: Cara Menambah Barang Baru
-- SarprasONE v2.0
-- =====================================================

USE sarpras_db;

-- =====================================================
-- TEMPLATE 1: BATCH TRACKING (Barang Simple)
-- =====================================================

-- Copy dan edit bagian ini:
INSERT INTO equipment (
    code,                -- Kode unik (ex: ATK-001)
    name,                -- Nama barang
    category_id,         -- 1=Lab, 2=Buku, 3=TIK, 4=Furniture, 5=Perlengkapan, 6=Olahraga, 7=Musik
    unit_id,             -- 1=Buah, 2=Set, 3=Unit, 4=Paket, 5=Pasang, 6=Lusin, 7=Box
    tracking_type,       -- 'batch' = tidak track per item
    location,            -- Lokasi penyimpanan
    stock,               -- Jumlah stock
    current_condition,   -- 'baik', 'rusak_ringan', 'rusak_berat'
    description          -- Deskripsi
) VALUES (
    'ATK-002',           -- ← EDIT INI
    'Penghapus Kenko',   -- ← EDIT INI
    5,                   -- Perlengkapan Ruang
    1,                   -- Buah
    'batch',             -- Mode batch
    'Gudang ATK',        -- ← EDIT INI
    200,                 -- ← EDIT INI: Jumlah stock
    'baik',
    'Penghapus putih untuk siswa'  -- ← EDIT INI
);

-- Selesai! Barang langsung ready dengan stock 200.


-- =====================================================
-- TEMPLATE 2: INDIVIDUAL TRACKING (Barang Premium)
-- =====================================================

-- STEP 1: Buat Equipment Master
INSERT INTO equipment (
    code,
    name,
    category_id,
    unit_id,
    tracking_type,
    location,
    stock,
    description
) VALUES (
    'TIK-040',                           -- ← EDIT: Kode
    'Tablet Samsung Galaxy Tab S9',      -- ← EDIT: Nama
    3,                                    -- TIK
    3,                                    -- Unit
    'individual',                         -- Mode individual
    'Lab Komputer',                       -- ← EDIT: Lokasi
    5,                                    -- ← EDIT: Jumlah (informasi saja)
    'Tablet untuk pembelajaran digital'   -- ← EDIT: Deskripsi
);

-- STEP 2: Ambil ID equipment yang baru dibuat
SET @eq_id = LAST_INSERT_ID();

-- STEP 3: Tambahkan Individual Items
-- Tablet #1
INSERT INTO equipment_items (
    equipment_id, 
    asset_tag,               -- ← EDIT: Unique tag
    serial_number,           -- ← EDIT: S/N dari box
    current_condition,
    location,
    is_available,
    purchase_date,           -- ← EDIT: Tanggal beli
    purchase_price,          -- ← EDIT: Harga per unit
    notes
) VALUES (
    @eq_id,
    'TIK-040-TAB001',        -- ← EDIT
    'SAMSG-TAB-SN001',       -- ← EDIT
    'baik',
    'Lab Komputer',
    1,                        -- 1 = Tersedia
    '2024-01-28',            -- ← EDIT
    9500000,                 -- ← EDIT: Rp 9.5 juta
    'Tablet baru, kondisi mint'
);

-- Tablet #2
INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES (@eq_id, 'TIK-040-TAB002', 'SAMSG-TAB-SN002', 'baik', 'Lab Komputer', 1, '2024-01-28', 9500000, 'Tablet baru, kondisi mint');

-- Tablet #3
INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES (@eq_id, 'TIK-040-TAB003', 'SAMSG-TAB-SN003', 'baik', 'Lab Komputer', 1, '2024-01-28', 9500000, 'Tablet baru, kondisi mint');

-- Tablet #4
INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES (@eq_id, 'TIK-040-TAB004', 'SAMSG-TAB-SN004', 'baik', 'Lab Komputer', 1, '2024-01-28', 9500000, 'Tablet baru, kondisi mint');

-- Tablet #5
INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES (@eq_id, 'TIK-040-TAB005', 'SAMSG-TAB-SN005', 'baik', 'Lab Komputer', 1, '2024-01-28', 9500000, 'Tablet baru, kondisi mint');


-- =====================================================
-- VERIFIKASI
-- =====================================================

-- Cek equipment yang baru ditambahkan
SELECT * FROM equipment WHERE code LIKE 'TIK-040%';

-- Cek individual items-nya
SELECT 
    ei.asset_tag,
    e.name,
    ei.current_condition,
    ei.is_available,
    FORMAT(ei.purchase_price, 0) as price
FROM equipment_items ei
JOIN equipment e ON ei.equipment_id = e.id
WHERE e.code LIKE 'TIK-040%';

-- Cek total nilai
SELECT 
    e.name,
    COUNT(ei.id) as total_items,
    FORMAT(SUM(ei.purchase_price), 0) as total_value
FROM equipment e
JOIN equipment_items ei ON e.id = ei.equipment_id
WHERE e.code LIKE 'TIK-040%'
GROUP BY e.id;


-- =====================================================
-- TIPS PRO
-- =====================================================

/*
1. NAMING CONVENTION Asset Tag:
   Format: [PREFIX]-[NUMBER]-[ITEMTYPE][SEQUENCE]
   Contoh: TIK-040-TAB001
   
   Prefix = Kode kategori (TIK, FUR, OR, dll)
   Number = Nomor urut equipment
   ItemType = Jenis item (LAP=Laptop, TAB=Tablet, PROJ=Proyektor)
   Sequence = Nomor urut item (001, 002, dst)

2. SERIAL NUMBER:
   - Catat serial number asli dari manufacturer
   - Berguna untuk klaim garansi
   - Untuk identifikasi jika ada masalah

3. PURCHASE PRICE:
   - Input harga satuan (bukan total)
   - Sistem akan otomatis hitung total value
   - Berguna untuk:
     * Laporan keuangan
     * Asuransi
     * Depresiasi aset

4. LOCATION:
   - Bisa berbeda dengan equipment master
   - Update jika item dipindah lokasi
   - Memudahkan pencarian fisik

5. IS_AVAILABLE:
   - 1 = Tersedia untuk dipinjam
   - 0 = Tidak tersedia (rusak/hilang/maintenance)
   - Auto-update saat ada peminjaman
*/
