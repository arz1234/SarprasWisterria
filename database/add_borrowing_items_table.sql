-- ============================================
-- BORROWING ENHANCEMENT: Multi-Item Support
-- ============================================
-- Author: Antigravity AI
-- Date: 2026-02-04
-- Purpose: Allow users to borrow multiple items in one request
-- ============================================

-- Create borrowing_items table (junction table)
CREATE TABLE IF NOT EXISTS borrowing_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL,
    equipment_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT,
    
    -- Indexes
    INDEX idx_borrowing (borrowing_id),
    INDEX idx_equipment (equipment_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Modify borrowings table to support multi-item structure
-- Remove equipment_id and quantity columns (move to borrowing_items)
-- Keep for backward compatibility first, will deprecate later

ALTER TABLE borrowings 
    MODIFY COLUMN equipment_id INT NULL,
    MODIFY COLUMN quantity INT NULL;

-- Add comment to indicate new structure
ALTER TABLE borrowings 
    ADD COLUMN is_multi_item TINYINT(1) DEFAULT 0 COMMENT '1 if using borrowing_items table';

-- ============================================
-- MIGRATION DATA (Optional)
-- Move existing single-item borrowings to new structure
-- ============================================

INSERT INTO borrowing_items (borrowing_id, equipment_id, quantity, created_at)
SELECT 
    id as borrowing_id,
    equipment_id,
    quantity,
    created_at
FROM borrowings
WHERE equipment_id IS NOT NULL 
AND quantity IS NOT NULL
AND is_multi_item = 0;

-- Mark migrated borrowings
UPDATE borrowings 
SET is_multi_item = 1 
WHERE equipment_id IS NOT NULL;

-- ============================================
-- VERIFY
-- ============================================

-- Check borrowing_items structure
DESCRIBE borrowing_items;

-- Count records
SELECT COUNT(*) as total_borrowing_items FROM borrowing_items;

SELECT 'Migration completed successfully!' as status;
