-- Add parent_borrowing_id column to borrowings table
-- For multi-item borrowing support

USE sarpras_db;

-- Check if column exists
SET @dbname = DATABASE();
SET @tablename = 'borrowings';
SET @columnname = 'parent_borrowing_id';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 'Column already exists' AS message;",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " INT NULL DEFAULT NULL AFTER is_multi_item, ADD INDEX idx_parent_borrowing (parent_borrowing_id);")
));

PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Show result
SELECT 'Migration completed!' as status;
SELECT * FROM information_schema.columns
WHERE table_schema = 'sarpras_db' 
  AND table_name = 'borrowings'
  AND column_name = 'parent_borrowing_id';
