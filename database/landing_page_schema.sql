-- ========================================
-- Landing Page Schema
-- SarprasONE - Hero Images & Featured Equipment
-- ========================================

USE sarpras_db;

-- ========================================
-- Table: hero_images
-- Purpose: Store hero background images for landing page
-- ========================================
CREATE TABLE IF NOT EXISTS hero_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    image_path VARCHAR(255) NOT NULL,
    title VARCHAR(200),
    subtitle TEXT,
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Table: featured_equipment
-- Purpose: Equipment yang ditampilkan di landing page
-- ========================================
CREATE TABLE IF NOT EXISTS featured_equipment (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipment_id INT NOT NULL,
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- Sample Data
-- ========================================

-- Insert sample hero images (placeholder)
INSERT INTO hero_images (image_path, title, subtitle, is_active, display_order) VALUES
('uploads/hero/hero1.jpg', 'Sistem Manajemen Sarana & Prasarana', 'Kelola aset sekolah dengan mudah dan efisien', 1, 1),
('uploads/hero/hero2.jpg', 'Peminjaman Peralatan yang Praktis', 'Ajukan peminjaman kapan saja, di mana saja', 1, 2),
('uploads/hero/hero3.jpg', 'Maintenance Terjadwal & Terorganisir', 'Jaga kondisi peralatan tetap prima', 1, 3);

-- Insert featured equipment (first 6 equipment)
INSERT INTO featured_equipment (equipment_id, display_order, is_active)
SELECT id, ROW_NUMBER() OVER (ORDER BY id), 1
FROM equipment
LIMIT 6;

-- ========================================
-- Verification
-- ========================================
SELECT 'Landing Page Schema Created Successfully!' as Status;

SELECT * FROM hero_images;
SELECT fe.*, e.name, e.code, e.image 
FROM featured_equipment fe 
JOIN equipment e ON fe.equipment_id = e.id 
WHERE fe.is_active = 1 
ORDER BY fe.display_order;
