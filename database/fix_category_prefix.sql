-- =====================================================
-- FIX: Ensure all categories have prefix
-- =====================================================

USE sarpras_db;

-- Update categories yang belum punya prefix
UPDATE categories 
SET prefix = CASE
    WHEN id = 1 THEN 'LAB'
    WHEN id = 2 THEN 'BKU'
    WHEN id = 3 THEN 'TIK'
    WHEN id = 4 THEN 'FUR'
    WHEN id = 5 THEN 'PLR'
    WHEN id = 6 THEN 'OLH'
    WHEN id = 7 THEN 'MSK'
    ELSE UPPER(SUBSTR(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 1, 3))
END
WHERE prefix IS NULL OR prefix = '';

-- Verify
SELECT id, name, prefix FROM categories;

SELECT '✅ All categories now have prefix!' as Status;
