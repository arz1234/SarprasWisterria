-- =====================================================
-- SCRIPT: FIX EXISTING EQUIPMENT UNITS
-- Memperbaiki equipment yang sudah ada tapi units-nya tidak sesuai stock
-- =====================================================

USE sarpras_db;

SELECT '=== FIXING EXISTING EQUIPMENT ===' as info;

-- =====================================================
-- STEP 1: Identifikasi equipment dengan masalah
-- =====================================================

SELECT '=== Equipment dengan unit tidak sesuai stock ===' as info;

SELECT 
    e.id,
    e.code,
    e.name,
    e.stock as stock_seharusnya,
    e.tracking_type,
    COUNT(eu.id) as units_saat_ini,
    (e.stock - COUNT(eu.id)) as units_kurang
FROM equipment e
LEFT JOIN equipment_units eu ON e.id = eu.equipment_id
WHERE e.tracking_type = 'individual'
GROUP BY e.id
HAVING units_saat_ini < e.stock
ORDER BY units_kurang DESC;

-- =====================================================
-- STEP 2: Tambahkan units yang kurang
-- =====================================================

DROP TEMPORARY TABLE IF EXISTS units_to_create;

CREATE TEMPORARY TABLE units_to_create AS
SELECT 
    e.id as equipment_id,
    e.name as equipment_name,
    e.code,
    e.stock,
    e.current_condition,
    e.location,
    COALESCE(MAX(eu.unit_number), 0) as max_unit_number,
    (e.stock - COUNT(eu.id)) as units_needed
FROM equipment e
LEFT JOIN equipment_units eu ON e.id = eu.equipment_id
WHERE e.tracking_type = 'individual'
GROUP BY e.id
HAVING units_needed > 0;

SELECT CONCAT('📊 Ditemukan ', COUNT(*), ' equipment yang perlu ditambah units') as info
FROM units_to_create;

-- Detail equipment yang akan diperbaiki
SELECT 
    equipment_name,
    stock as stock_seharusnya,
    max_unit_number as units_sekarang,
    units_needed as units_akan_ditambah
FROM units_to_create;

-- =====================================================
-- STEP 3: Generate units untuk setiap equipment
-- =====================================================

-- PENTING: Script ini akan menambahkan units yang kurang
-- Untuk setiap equipment, mulai dari unit_number terakhir + 1

DELIMITER $$

DROP PROCEDURE IF EXISTS create_missing_units$$

CREATE PROCEDURE create_missing_units()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_equipment_id INT;
    DECLARE v_stock INT;
    DECLARE v_max_unit INT;
    DECLARE v_units_needed INT;
    DECLARE v_condition VARCHAR(50);
    DECLARE v_location VARCHAR(255);
    DECLARE v_name VARCHAR(255);
    DECLARE i INT;
    
    DECLARE cur CURSOR FOR 
        SELECT equipment_id, stock, max_unit_number, units_needed, current_condition, location, equipment_name
        FROM units_to_create;
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur;
    
    read_loop: LOOP
        FETCH cur INTO v_equipment_id, v_stock, v_max_unit, v_units_needed, v_condition, v_location, v_name;
        
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        -- Create missing units
        SET i = v_max_unit + 1;
        WHILE i <= v_stock DO
            INSERT INTO equipment_units (
                equipment_id,
                unit_number,
                current_condition,
                status,
                notes,
                created_at,
                updated_at
            ) VALUES (
                v_equipment_id,
                i,
                COALESCE(v_condition, 'baik'),
                'available',
                CONCAT('Unit #', i, ' - ', COALESCE(v_location, '')),
                NOW(),
                NOW()
            );
            
            SET i = i + 1;
        END WHILE;
        
        -- Log info
        SELECT CONCAT('✅ Created ', v_units_needed, ' units for: ', v_name, ' (Unit #', v_max_unit + 1, ' to #', v_stock, ')') as result;
        
    END LOOP;
    
    CLOSE cur;
END$$

DELIMITER ;

-- Execute the procedure
CALL create_missing_units();

-- =====================================================
-- STEP 4: Verifikasi hasil
-- =====================================================

SELECT '=== VERIFIKASI HASIL ===' as info;

-- Cek apakah sudah fix semua
SELECT 
    e.id,
    e.code,
    e.name,
    e.stock as stock_master,
    COUNT(eu.id) as total_units,
    SUM(CASE WHEN eu.status = 'available' THEN 1 ELSE 0 END) as available,
    CASE 
        WHEN COUNT(eu.id) = e.stock THEN '✅ OK'
        WHEN COUNT(eu.id) < e.stock THEN '⚠️ MASIH KURANG'
        WHEN COUNT(eu.id) > e.stock THEN '❌ LEBIH BANYAK'
    END as status
FROM equipment e
LEFT JOIN equipment_units eu ON e.id = eu.equipment_id
WHERE e.tracking_type = 'individual'
GROUP BY e.id
ORDER BY e.name;

-- Detail units untuk equipment tertentu
SELECT '=== Sample: Units untuk equipment pertama ===' as info;

SELECT 
    eu.id,
    e.name,
    eu.unit_number,
    eu.current_condition,
    eu.status,
    eu.notes
FROM equipment_units eu
JOIN equipment e ON eu.equipment_id = e.id
WHERE e.tracking_type = 'individual'
ORDER BY e.id, eu.unit_number
LIMIT 10;

-- Cleanup
DROP PROCEDURE IF EXISTS create_missing_units;
DROP TEMPORARY TABLE IF EXISTS units_to_create;

SELECT '=== FIX COMPLETED! ===' as info;
SELECT 'Silakan test dengan menambahkan barang baru!' as next_step;
