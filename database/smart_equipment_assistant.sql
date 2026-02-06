-- =====================================================
-- SMART EQUIPMENT ASSISTANT DATABASE
-- AI-like Auto-Detection & Auto-Suggestion
-- SarprasONE v2.0
-- =====================================================

USE sarpras_db;

-- =====================================================
-- 1. TABEL: EQUIPMENT KEYWORDS (AI Detection)
-- =====================================================

CREATE TABLE IF NOT EXISTS equipment_keywords (
    id INT AUTO_INCREMENT PRIMARY KEY,
    keyword VARCHAR(100) NOT NULL COMMENT 'Keyword untuk detect (laptop, proyektor, dll)',
    category_id INT NOT NULL COMMENT 'Auto-suggest category',
    unit_id INT NOT NULL COMMENT 'Auto-suggest unit',
    default_location VARCHAR(100) NOT NULL COMMENT 'Auto-suggest location',
    tracking_type ENUM('batch', 'individual') DEFAULT 'individual' COMMENT 'Recommended tracking mode',
    item_type VARCHAR(50) COMMENT 'Tipe item untuk asset tag (LAP, PROJ, dll)',
    min_price DECIMAL(15,2) DEFAULT 0 COMMENT 'Harga minimal untuk reference',
    priority INT DEFAULT 0 COMMENT 'Priority untuk matching (higher = checked first)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (unit_id) REFERENCES units(id),
    INDEX idx_keyword (keyword),
    INDEX idx_priority (priority)
) ENGINE=InnoDB COMMENT='Keyword mapping untuk smart detection';

-- =====================================================
-- 2. INSERT SMART KEYWORDS
-- =====================================================

INSERT INTO equipment_keywords (keyword, category_id, unit_id, default_location, tracking_type, item_type, min_price, priority) VALUES
-- KOMPUTER & LAPTOP
('laptop', 3, 3, 'Lab Komputer', 'individual', 'LAP', 8000000, 100),
('notebook', 3, 3, 'Lab Komputer', 'individual', 'LAP', 8000000, 90),
('komputer', 3, 3, 'Lab Komputer', 'individual', 'PC', 6000000, 100),
('pc', 3, 3, 'Lab Komputer', 'individual', 'PC', 6000000, 80),
('macbook', 3, 3, 'Lab Komputer', 'individual', 'MAC', 15000000, 95),
('chromebook', 3, 3, 'Lab Komputer', 'individual', 'CHRM', 5000000, 85),

-- PROYEKTOR & DISPLAY
('proyektor', 3, 3, 'Ruang Multimedia', 'individual', 'PROJ', 5000000, 100),
('projector', 3, 3, 'Ruang Multimedia', 'individual', 'PROJ', 5000000, 95),
('led tv', 3, 3, 'Ruang Multimedia', 'individual', 'TV', 8000000, 90),
('monitor', 3, 3, 'Lab Komputer', 'individual', 'MON', 2000000, 85),
('layar', 3, 3, 'Ruang Multimedia', 'individual', 'LCD', 3000000, 80),

-- GADGET & ELEKTRONIK
('tablet', 3, 3, 'Lab Komputer', 'individual', 'TAB', 4000000, 100),
('ipad', 3, 3, 'Lab Komputer', 'individual', 'IPAD', 8000000, 95),
('smartphone', 3, 3, 'Ruang Media', 'individual', 'PHONE', 3000000, 90),
('kamera', 3, 3, 'Ruang Media', 'individual', 'CAM', 10000000, 100),
('camera', 3, 3, 'Ruang Media', 'individual', 'CAM', 10000000, 95),
('gopro', 3, 3, 'Ruang Media', 'individual', 'GOPRO', 5000000, 90),

-- AUDIO
('speaker', 3, 3, 'Aula', 'individual', 'SPK', 2000000, 85),
('sound system', 3, 3, 'Aula', 'individual', 'SOUND', 10000000, 90),
('microphone', 3, 3, 'Aula', 'individual', 'MIC', 500000, 80),
('mic', 3, 3, 'Aula', 'individual', 'MIC', 500000, 75),
('headset', 3, 3, 'Lab Komputer', 'batch', 'HDST', 200000, 70),

-- FURNITURE
('kursi', 4, 1, 'Kelas', 'individual', 'CHR', 400000, 100),
('meja', 4, 1, 'Kelas', 'individual', 'TBL', 600000, 100),
('lemari', 4, 1, 'Ruang Guru', 'individual', 'CAB', 2000000, 90),
('rak', 4, 1, 'Perpustakaan', 'individual', 'RACK', 1500000, 85),
('papan tulis', 4, 1, 'Kelas', 'individual', 'WB', 800000, 80),
('whiteboard', 4, 1, 'Kelas', 'individual', 'WB', 800000, 85),

-- ALAT LABORATORIUM
('mikroskop', 1, 1, 'Lab Biologi', 'individual', 'MICRO', 5000000, 100),
('microscope', 1, 1, 'Lab Biologi', 'individual', 'MICRO', 5000000, 95),
('gelas ukur', 1, 1, 'Lab Kimia', 'batch', 'GLASS', 50000, 70),
('tabung reaksi', 1, 2, 'Lab Kimia', 'batch', 'TUBE', 100000, 70),
('bunsen', 1, 1, 'Lab Kimia', 'batch', 'BUNS', 200000, 75),

-- BUKU & MEDIA
('buku', 2, 1, 'Perpustakaan', 'batch', 'BOOK', 100000, 80),
('ensiklopedia', 2, 2, 'Perpustakaan', 'individual', 'ENCY', 500000, 85),
('kamus', 2, 1, 'Perpustakaan', 'batch', 'DICT', 150000, 75),
('atlas', 2, 1, 'Perpustakaan', 'batch', 'ATLAS', 200000, 75),

-- ALAT OLAHRAGA
('bola', 6, 1, 'Gudang Olahraga', 'individual', 'BALL', 300000, 90),
('matras', 6, 1, 'Gudang Olahraga', 'individual', 'MAT', 500000, 85),
('raket', 6, 1, 'Gudang Olahraga', 'individual', 'RACKET', 400000, 85),
('cone', 6, 1, 'Gudang Olahraga', 'batch', 'CONE', 50000, 70),
('net', 6, 1, 'Gudang Olahraga', 'individual', 'NET', 800000, 80),

-- ALAT MUSIK
('gitar', 7, 1, 'Ruang Musik', 'individual', 'GTR', 2000000, 100),
('guitar', 7, 1, 'Ruang Musik', 'individual', 'GTR', 2000000, 95),
('keyboard', 7, 1, 'Ruang Musik', 'individual', 'KEY', 3000000, 90),
('drum', 7, 2, 'Ruang Musik', 'individual', 'DRUM', 8000000, 95),
('piano', 7, 1, 'Ruang Musik', 'individual', 'PIANO', 20000000, 100),

-- ATK & SUPPLIES
('pensil', 5, 1, 'Gudang ATK', 'batch', 'PEN', 5000, 60),
('pulpen', 5, 1, 'Gudang ATK', 'batch', 'BPEN', 8000, 60),
('penghapus', 5, 1, 'Gudang ATK', 'batch', 'ERAS', 3000, 55),
('penggaris', 5, 1, 'Gudang ATK', 'batch', 'RULER', 5000, 55),
('spidol', 5, 1, 'Gudang ATK', 'batch', 'MARK', 10000, 60),
('kertas', 5, 7, 'Gudang ATK', 'batch', 'PAPER', 50000, 65);

-- =====================================================
-- 3. FUNCTION: DETECT EQUIPMENT TYPE
-- =====================================================

DELIMITER //

CREATE FUNCTION detect_equipment_type(equipment_name VARCHAR(255))
RETURNS JSON
DETERMINISTIC
BEGIN
    DECLARE result JSON;
    DECLARE found_keyword VARCHAR(100);
    DECLARE category INT;
    DECLARE unit INT;
    DECLARE location VARCHAR(100);
    DECLARE tracking VARCHAR(20);
    DECLARE item_type VARCHAR(50);
    
    -- Find matching keyword (highest priority first)
    SELECT 
        keyword, category_id, unit_id, default_location, tracking_type, item_type
    INTO 
        found_keyword, category, unit, location, tracking, item_type
    FROM equipment_keywords
    WHERE LOWER(equipment_name) LIKE CONCAT('%', LOWER(keyword), '%')
    ORDER BY priority DESC, LENGTH(keyword) DESC
    LIMIT 1;
    
    -- If found, return suggestions
    IF found_keyword IS NOT NULL THEN
        SET result = JSON_OBJECT(
            'detected', TRUE,
            'keyword', found_keyword,
            'category_id', category,
            'unit_id', unit,
            'location', location,
            'tracking_type', tracking,
            'item_type', item_type
        );
    ELSE
        SET result = JSON_OBJECT('detected', FALSE);
    END IF;
    
    RETURN result;
END//

DELIMITER ;

-- =====================================================
-- 4. VIEW: SMART SUGGESTIONS
-- =====================================================

CREATE OR REPLACE VIEW v_equipment_suggestions AS
SELECT 
    ek.keyword,
    c.name as category_name,
    u.name as unit_name,
    ek.default_location,
    ek.tracking_type,
    ek.item_type,
    FORMAT(ek.min_price, 0) as reference_price
FROM equipment_keywords ek
LEFT JOIN categories c ON ek.category_id = c.id
LEFT JOIN units u ON ek.unit_id = u.id
ORDER BY ek.priority DESC;

-- =====================================================
-- 5. TEST FUNCTION
-- =====================================================

-- Test detection
SELECT '✅ Smart Detection Function Created!' as Status;

SELECT 'Testing Keyword Detection:' as Test;
SELECT 
    'Laptop Dell Latitude' as input,
    detect_equipment_type('Laptop Dell Latitude') as detection_result;

SELECT 
    'Kursi Kelas Kayu' as input,
    detect_equipment_type('Kursi Kelas Kayu') as detection_result;

SELECT 
    'Proyektor Epson EB-X41' as input,
    detect_equipment_type('Proyektor Epson EB-X41') as detection_result;

-- Show all available suggestions
SELECT 'Available Keywords for Detection:' as Info;
SELECT * FROM v_equipment_suggestions LIMIT 20;
