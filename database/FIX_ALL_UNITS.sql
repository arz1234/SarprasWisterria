-- =====================================================
-- SCRIPT: FIX ALL EQUIPMENT UNITS
-- Memperbaiki semua unit yang ada di database
-- Jalankan di phpMyAdmin atau MySQL CLI
-- =====================================================

USE sarpras_db;

-- =====================================================
-- STEP 1: CEK KONDISI SAAT INI
-- =====================================================

SELECT '=== KONDISI SAAT INI ===' as info;

-- Lihat semua equipment yang ada
SELECT 
    id,
    code,
    name,
    stock,
    tracking_type,
    current_condition
FROM equipment
ORDER BY id;

-- Lihat semua units dan statusnya
SELECT 
    eu.id,
    eu.equipment_id,
    e.name as equipment_name,
    eu.unit_number,
    eu.current_condition,
    eu.status,
    eu.notes,
    eu.created_at
FROM equipment_units eu
LEFT JOIN equipment e ON eu.equipment_id = e.id
ORDER BY eu.equipment_id, eu.unit_number;

-- Statistik status units
SELECT 
    status,
    COUNT(*) as jumlah
FROM equipment_units
GROUP BY status;

-- =====================================================
-- STEP 2: FIX STATUS YANG NULL ATAU KOSONG
-- =====================================================

SELECT '=== FIXING NULL/EMPTY STATUS ===' as info;

-- Update semua unit dengan status NULL atau kosong menjadi 'available'
-- KECUALI yang memang sedang dipinjam (ada di borrowing_unit_items)
UPDATE equipment_units eu
SET status = 'available'
WHERE (status IS NULL OR status = '' OR status NOT IN ('available', 'borrowed', 'maintenance', 'disposed'))
AND NOT EXISTS (
    SELECT 1 FROM borrowing_unit_items bui
    JOIN borrowings b ON bui.borrowing_id = b.id
    WHERE bui.equipment_unit_id = eu.id
    AND bui.returned_at IS NULL
    AND b.status IN ('pending', 'approved', 'active')
);

SELECT CONCAT('✅ Updated ', ROW_COUNT(), ' units dengan status NULL/empty menjadi available') as result;

-- =====================================================
-- STEP 3: FIX CURRENT_CONDITION YANG NULL
-- =====================================================

SELECT '=== FIXING NULL CURRENT_CONDITION ===' as info;

-- Update semua unit dengan current_condition NULL menjadi 'baik'
UPDATE equipment_units
SET current_condition = 'baik'
WHERE current_condition IS NULL 
   OR current_condition = '' 
   OR current_condition NOT IN ('baik', 'rusak_ringan', 'rusak_berat');

SELECT CONCAT('✅ Updated ', ROW_COUNT(), ' units dengan current_condition NULL menjadi baik') as result;

-- =====================================================
-- STEP 4: SYNC STATUS EQUIPMENT MASTER
-- =====================================================

SELECT '=== SYNCING EQUIPMENT MASTER STATUS ===' as info;

-- Update equipment master current_condition jika NULL
UPDATE equipment
SET current_condition = 'baik'
WHERE current_condition IS NULL 
   OR current_condition = '' 
   OR current_condition NOT IN ('baik', 'rusak_ringan', 'rusak_berat');

SELECT CONCAT('✅ Updated ', ROW_COUNT(), ' equipment dengan current_condition NULL') as result;

-- =====================================================
-- STEP 5: FIX TIMESTAMPS
-- =====================================================

SELECT '=== FIXING TIMESTAMPS ===' as info;

-- Update timestamp yang NULL
UPDATE equipment_units
SET created_at = NOW()
WHERE created_at IS NULL;

UPDATE equipment_units
SET updated_at = NOW()
WHERE updated_at IS NULL;

SELECT '✅ Timestamps fixed' as result;

-- =====================================================
-- STEP 6: VERIFIKASI HASIL
-- =====================================================

SELECT '=== HASIL SETELAH FIX ===' as info;

-- Lihat semua units setelah fix
SELECT 
    eu.id,
    e.name as equipment_name,
    eu.unit_number,
    eu.current_condition,
    eu.status,
    CASE 
        WHEN eu.status = 'available' THEN '✅'
        WHEN eu.status = 'borrowed' THEN '📦'
        WHEN eu.status = 'maintenance' THEN '🔧'
        WHEN eu.status = 'disposed' THEN '🗑️'
        ELSE '❓'
    END as icon,
    eu.notes
FROM equipment_units eu
LEFT JOIN equipment e ON eu.equipment_id = e.id
ORDER BY e.name, eu.unit_number;

-- Statistik setelah fix
SELECT 
    status,
    COUNT(*) as jumlah,
    CONCAT(ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM equipment_units), 1), '%') as persentase
FROM equipment_units
GROUP BY status
ORDER BY jumlah DESC;

-- Summary per equipment
SELECT 
    e.id,
    e.code,
    e.name,
    e.stock as stock_master,
    COUNT(eu.id) as total_units,
    SUM(CASE WHEN eu.status = 'available' THEN 1 ELSE 0 END) as available,
    SUM(CASE WHEN eu.status = 'borrowed' THEN 1 ELSE 0 END) as borrowed,
    SUM(CASE WHEN eu.status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
    SUM(CASE WHEN eu.status = 'disposed' THEN 1 ELSE 0 END) as disposed
FROM equipment e
LEFT JOIN equipment_units eu ON e.id = eu.equipment_id
WHERE e.tracking_type = 'individual'
GROUP BY e.id
ORDER BY e.name;

-- Check units yang mungkin bermasalah
SELECT 
    '⚠️ UNITS YANG MASIH BERMASALAH (jika ada):' as warning;

SELECT 
    eu.id,
    e.name,
    eu.unit_number,
    eu.status,
    eu.current_condition,
    'Status tidak valid!' as issue
FROM equipment_units eu
JOIN equipment e ON eu.equipment_id = e.id
WHERE eu.status IS NULL 
   OR eu.status = ''
   OR eu.status NOT IN ('available', 'borrowed', 'maintenance', 'disposed')
UNION ALL
SELECT 
    eu.id,
    e.name,
    eu.unit_number,
    eu.status,
    eu.current_condition,
    'Kondisi tidak valid!' as issue
FROM equipment_units eu
JOIN equipment e ON eu.equipment_id = e.id
WHERE eu.current_condition IS NULL 
   OR eu.current_condition = ''
   OR eu.current_condition NOT IN ('baik', 'rusak_ringan', 'rusak_berat');

SELECT '=== FIX COMPLETED! ===' as info;
SELECT 'Silakan refresh halaman browse dan coba klik "Pinjam Langsung" lagi!' as next_step;
