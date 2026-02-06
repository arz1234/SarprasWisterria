-- =====================================================
-- SAMPLE DATA: Individual Item Tracking Demo
-- SarprasONE v2.0
-- =====================================================

USE sarpras_db;

-- =====================================================
-- CONTOH 1: Laptop (Individual Tracking)
-- =====================================================

-- Update existing laptop equipment to individual tracking
UPDATE equipment 
SET tracking_type = 'individual', 
    unit_id = 3 
WHERE code = 'TIK-002';

-- Add 10 individual laptop items dengan kondisi berbeda
INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, current_condition, purchase_date, purchase_price, location, is_available) VALUES
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP001', 'DELL2024X001', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP002', 'DELL2024X002', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP003', 'DELL2024X003', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP004', 'DELL2024X004', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP005', 'DELL2024X005', 'rusak_ringan', '2024-01-15', 15000000, 'Lab Komputer', 0),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP006', 'DELL2024X006', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP007', 'DELL2024X007', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP008', 'DELL2024X008', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP009', 'DELL2024X009', 'rusak_berat', '2024-01-15', 15000000, 'Gudang Rusak', 0),
((SELECT id FROM equipment WHERE code = 'TIK-002'), 'TIK-002-LAP010', 'DELL2024X010', 'baik', '2024-01-15', 15000000, 'Lab Komputer', 1);

-- =====================================================
-- CONTOH 2: Proyektor (Individual Tracking)
-- =====================================================

UPDATE equipment 
SET tracking_type = 'individual', 
    unit_id = 3 
WHERE code = 'TIK-001';

INSERT INTO equipment_items (equipment_id, asset_tag, serial_number, current_condition, purchase_date, purchase_price, location, is_available) VALUES
((SELECT id FROM equipment WHERE code = 'TIK-001'), 'TIK-001-PROJ001', 'EPSON2024P01', 'baik', '2024-02-10', 8500000, 'Ruang Multimedia', 1),
((SELECT id FROM equipment WHERE code = 'TIK-001'), 'TIK-001-PROJ002', 'EPSON2024P02', 'baik', '2024-02-10', 8500000, 'Ruang Multimedia', 1),
((SELECT id FROM equipment WHERE code = 'TIK-001'), 'TIK-001-PROJ003', 'EPSON2024P03', 'baik', '2024-02-10', 8500000, 'Aula', 1),
((SELECT id FROM equipment WHERE code = 'TIK-001'), 'TIK-001-PROJ004', 'EPSON2024P04', 'rusak_ringan', '2024-02-10', 8500000, 'Ruang Multimedia', 1);

-- =====================================================
-- CONTOH 3: Kursi Kelas (40 Unit - Individual Tracking)
-- =====================================================

-- Insert new equipment untuk kursi
INSERT INTO equipment (code, name, category_id, unit_id, tracking_type, location, stock, current_condition, description)
VALUES ('FUR-050', 'Kursi Kelas Standard', 4, 1, 'individual', 'Kelas', 40, 'baik', 'Kursi standar untuk ruang kelas');

-- Generate 40 kursi dengan kondisi berbeda
SET @equipment_id = LAST_INSERT_ID();

-- Kursi 1-30: Kondisi Baik
INSERT INTO equipment_items (equipment_id, asset_tag, current_condition, location, is_available, purchase_date, purchase_price)
SELECT @equipment_id, 
       CONCAT('FUR-050-', LPAD(n, 3, '0')),
       'baik',
       CASE 
           WHEN n <= 10 THEN 'Kelas 3A'
           WHEN n <= 20 THEN 'Kelas 3B'
           ELSE 'Kelas 3C'
       END,
       1,
       '2023-08-01',
       450000
FROM (
    SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5
    UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
    UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14 UNION SELECT 15
    UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19 UNION SELECT 20
    UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 UNION SELECT 24 UNION SELECT 25
    UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29 UNION SELECT 30
) numbers;

-- Kursi 31-37: Kondisi Rusak Ringan
INSERT INTO equipment_items (equipment_id, asset_tag, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES 
(@equipment_id, 'FUR-050-031', 'rusak_ringan', 'Kelas 3A', 1, '2023-08-01', 450000, 'Kaki sedikit goyang'),
(@equipment_id, 'FUR-050-032', 'rusak_ringan', 'Kelas 3A', 1, '2023-08-01', 450000, 'Sandaran retak kecil'),
(@equipment_id, 'FUR-050-033', 'rusak_ringan', 'Kelas 3B', 1, '2023-08-01', 450000, 'Baut kendor'),
(@equipment_id, 'FUR-050-034', 'rusak_ringan', 'Kelas 3B', 1, '2023-08-01', 450000, 'Cat terkelupas'),
(@equipment_id, 'FUR-050-035', 'rusak_ringan', 'Kelas 3C', 1, '2023-08-01', 450000, 'Kaki penyok'),
(@equipment_id, 'FUR-050-036', 'rusak_ringan', 'Kelas 3C', 1, '2023-08-01', 450000, 'Dudukan longgar'),
(@equipment_id, 'FUR-050-037', 'rusak_ringan', 'Kelas 3C', 1, '2023-08-01', 450000, 'Sandaran retak');

-- Kursi 38-40: Kondisi Rusak Berat (tidak available)
INSERT INTO equipment_items (equipment_id, asset_tag, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES 
(@equipment_id, 'FUR-050-038', 'rusak_berat', 'Gudang', 0, '2023-08-01', 450000, 'Kaki patah, perlu ganti'),
(@equipment_id, 'FUR-050-039', 'rusak_berat', 'Gudang', 0, '2023-08-01', 450000, 'Sandaran lepas total'),
(@equipment_id, 'FUR-050-040', 'rusak_berat', 'Gudang', 0, '2023-08-01', 450000, 'Kerangka bengkok');

-- =====================================================
-- CONTOH 4: Bola Voli (Individual Tracking)
-- =====================================================

UPDATE equipment 
SET tracking_type = 'individual', 
    unit_id = 1 
WHERE code = 'OR-002';

INSERT INTO equipment_items (equipment_id, asset_tag, current_condition, location, is_available, purchase_date, purchase_price, notes)
VALUES 
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL001', 'baik', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Mikasa original'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL002', 'baik', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Mikasa original'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL003', 'baik', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Mikasa original'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL004', 'rusak_ringan', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Sedikit kempes'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL005', 'baik', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Mikasa original'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL006', 'baik', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Mikasa original'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL007', 'baik', 'Gudang Olahraga', 1, '2024-03-01', 350000, 'Mikasa original'),
((SELECT id FROM equipment WHERE code = 'OR-002'), 'OR-002-VOL008', 'rusak_berat', 'Gudang', 0, '2024-03-01', 350000, 'Kulit sobek, tidak bisa dipompa');

-- =====================================================
-- SUMMARY & VERIFICATION
-- =====================================================

SELECT '✅ Sample Data Created Successfully!' as Status;

-- Summary by equipment
SELECT 
    e.code,
    e.name,
    e.tracking_type,
    u.name as unit,
    COUNT(ei.id) as total_items,
    SUM(CASE WHEN ei.is_available = 1 AND ei.current_condition = 'baik' THEN 1 ELSE 0 END) as available_good,
    SUM(CASE WHEN ei.current_condition = 'rusak_ringan' THEN 1 ELSE 0 END) as minor_damage,
    SUM(CASE WHEN ei.current_condition = 'rusak_berat' THEN 1 ELSE 0 END) as major_damage,
    SUM(ei.purchase_price) as total_value
FROM equipment e
LEFT JOIN equipment_items ei ON e.id = ei.equipment_id
LEFT JOIN units u ON e.unit_id = u.id
WHERE e.tracking_type = 'individual'
GROUP BY e.id;

-- Show sample items
SELECT 'Sample Individual Items:' as Info;
SELECT 
    ei.asset_tag,
    e.name as equipment_name,
    ei.current_condition,
    ei.is_available,
    ei.location,
    FORMAT(ei.purchase_price, 0) as price
FROM equipment_items ei
JOIN equipment e ON ei.equipment_id = e.id
ORDER BY e.code, ei.asset_tag
LIMIT 20;
