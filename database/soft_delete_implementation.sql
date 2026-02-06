-- =====================================================
-- SarprasONE - Soft Delete Implementation
-- Add soft delete support to critical tables
-- =====================================================

USE sarpras_db;

-- =====================================================
-- 1. ADD DELETED_AT COLUMNS
-- =====================================================

-- Users table
ALTER TABLE users 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- Equipment table
ALTER TABLE equipment 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- Categories table
ALTER TABLE categories 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- Borrowings table
ALTER TABLE borrowings 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- Complaints table
ALTER TABLE complaints 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- Maintenance Schedules table
ALTER TABLE maintenance_schedules 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- Pre-Borrow Inspections table
ALTER TABLE pre_borrow_inspections 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at (deleted_at);

-- =====================================================
-- 2. UPDATE VIEWS TO EXCLUDE SOFT DELETED ITEMS
-- =====================================================

-- View: Available equipment (exclude soft deleted)
DROP VIEW IF EXISTS v_available_equipment;
CREATE VIEW v_available_equipment AS
SELECT 
    e.*,
    c.name as category_name,
    (e.stock - COALESCE(SUM(CASE 
        WHEN b.status IN ('approved', 'active') 
        AND b.borrow_date <= CURDATE() 
        AND (b.actual_return_date IS NULL OR b.actual_return_date >= CURDATE())
        AND b.deleted_at IS NULL
        THEN b.quantity 
        ELSE 0 
    END), 0)) as available_stock
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id AND c.deleted_at IS NULL
LEFT JOIN borrowings b ON e.id = b.equipment_id
WHERE e.deleted_at IS NULL
GROUP BY e.id;

-- View: Active borrowings (exclude soft deleted)
DROP VIEW IF EXISTS v_active_borrowings;
CREATE VIEW v_active_borrowings AS
SELECT 
    b.*,
    u.full_name as borrower_name,
    u.email as borrower_email,
    e.name as equipment_name,
    e.code as equipment_code,
    c.name as category_name,
    approver.full_name as approver_name
FROM borrowings b
JOIN users u ON b.user_id = u.id AND u.deleted_at IS NULL
JOIN equipment e ON b.equipment_id = e.id AND e.deleted_at IS NULL
JOIN categories c ON e.category_id = c.id AND c.deleted_at IS NULL
LEFT JOIN users approver ON b.approved_by = approver.id AND approver.deleted_at IS NULL
WHERE b.status IN ('approved', 'active')
AND b.deleted_at IS NULL;

-- View: Equipment damage stats (exclude soft deleted)
DROP VIEW IF EXISTS v_equipment_damage_stats;
CREATE VIEW v_equipment_damage_stats AS
SELECT 
    e.id,
    e.code,
    e.name,
    e.current_condition,
    COUNT(r.id) as total_returns,
    SUM(CASE WHEN r.condition_on_return != 'baik' THEN 1 ELSE 0 END) as damage_count,
    SUM(CASE WHEN r.condition_on_return = 'rusak_ringan' THEN 1 ELSE 0 END) as minor_damage_count,
    SUM(CASE WHEN r.condition_on_return = 'rusak_berat' THEN 1 ELSE 0 END) as major_damage_count,
    SUM(CASE WHEN r.condition_on_return = 'hilang' THEN 1 ELSE 0 END) as lost_count,
    MAX(r.return_date) as last_return_date
FROM equipment e
LEFT JOIN borrowings b ON e.id = b.equipment_id AND b.deleted_at IS NULL
LEFT JOIN returns r ON b.id = r.borrowing_id
WHERE e.deleted_at IS NULL
GROUP BY e.id;

-- =====================================================
-- 3. CREATE STORED PROCEDURES FOR SOFT DELETE
-- =====================================================

DELIMITER $$

-- Procedure: Soft delete user
DROP PROCEDURE IF EXISTS sp_soft_delete_user$$
CREATE PROCEDURE sp_soft_delete_user(IN p_user_id INT)
BEGIN
    UPDATE users 
    SET deleted_at = NOW() 
    WHERE id = p_user_id AND deleted_at IS NULL;
    
    SELECT ROW_COUNT() as affected_rows;
END$$

-- Procedure: Restore user
DROP PROCEDURE IF EXISTS sp_restore_user$$
CREATE PROCEDURE sp_restore_user(IN p_user_id INT)
BEGIN
    UPDATE users 
    SET deleted_at = NULL 
    WHERE id = p_user_id;
    
    SELECT ROW_COUNT() as affected_rows;
END$$

-- Procedure: Soft delete equipment
DROP PROCEDURE IF EXISTS sp_soft_delete_equipment$$
CREATE PROCEDURE sp_soft_delete_equipment(IN p_equipment_id INT)
BEGIN
    UPDATE equipment 
    SET deleted_at = NOW() 
    WHERE id = p_equipment_id AND deleted_at IS NULL;
    
    SELECT ROW_COUNT() as affected_rows;
END$$

-- Procedure: Restore equipment
DROP PROCEDURE IF EXISTS sp_restore_equipment$$
CREATE PROCEDURE sp_restore_equipment(IN p_equipment_id INT)
BEGIN
    UPDATE equipment 
    SET deleted_at = NULL 
    WHERE id = p_equipment_id;
    
    SELECT ROW_COUNT() as affected_rows;
END$$

-- Procedure: Soft delete category
DROP PROCEDURE IF EXISTS sp_soft_delete_category$$
CREATE PROCEDURE sp_soft_delete_category(IN p_category_id INT)
BEGIN
    -- Check if category is used by any equipment
    DECLARE equipment_count INT;
    
    SELECT COUNT(*) INTO equipment_count
    FROM equipment
    WHERE category_id = p_category_id AND deleted_at IS NULL;
    
    IF equipment_count > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Cannot delete category: still in use by equipment';
    ELSE
        UPDATE categories 
        SET deleted_at = NOW() 
        WHERE id = p_category_id AND deleted_at IS NULL;
        
        SELECT ROW_COUNT() as affected_rows;
    END IF;
END$$

-- Procedure: Restore category
DROP PROCEDURE IF EXISTS sp_restore_category$$
CREATE PROCEDURE sp_restore_category(IN p_category_id INT)
BEGIN
    UPDATE categories 
    SET deleted_at = NULL 
    WHERE id = p_category_id;
    
    SELECT ROW_COUNT() as affected_rows;
END$$

-- Procedure: Permanent delete (hard delete)
DROP PROCEDURE IF EXISTS sp_permanent_delete$$
CREATE PROCEDURE sp_permanent_delete(
    IN p_table_name VARCHAR(50),
    IN p_id INT
)
BEGIN
    DECLARE sql_query VARCHAR(500);
    
    -- Validate table name to prevent SQL injection
    IF p_table_name IN ('users', 'equipment', 'categories', 'borrowings', 'complaints') THEN
        SET @sql_query = CONCAT('DELETE FROM ', p_table_name, ' WHERE id = ? AND deleted_at IS NOT NULL');
        PREPARE stmt FROM @sql_query;
        SET @p_id = p_id;
        EXECUTE stmt USING @p_id;
        DEALLOCATE PREPARE stmt;
        
        SELECT ROW_COUNT() as affected_rows;
    ELSE
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid table name';
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- 4. CREATE VIEWS FOR TRASH MANAGEMENT
-- =====================================================

-- View: Deleted users
CREATE OR REPLACE VIEW v_deleted_users AS
SELECT 
    id,
    username,
    full_name,
    email,
    role,
    deleted_at,
    DATEDIFF(NOW(), deleted_at) as days_in_trash
FROM users
WHERE deleted_at IS NOT NULL
ORDER BY deleted_at DESC;

-- View: Deleted equipment
CREATE OR REPLACE VIEW v_deleted_equipment AS
SELECT 
    e.id,
    e.code,
    e.name,
    c.name as category_name,
    e.location,
    e.stock,
    e.deleted_at,
    DATEDIFF(NOW(), e.deleted_at) as days_in_trash
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id
WHERE e.deleted_at IS NOT NULL
ORDER BY e.deleted_at DESC;

-- View: Deleted categories
CREATE OR REPLACE VIEW v_deleted_categories AS
SELECT 
    id,
    name,
    description,
    deleted_at,
    DATEDIFF(NOW(), deleted_at) as days_in_trash
FROM categories
WHERE deleted_at IS NOT NULL
ORDER BY deleted_at DESC;

-- View: Deleted borrowings
CREATE OR REPLACE VIEW v_deleted_borrowings AS
SELECT 
    b.id,
    u.full_name as borrower_name,
    e.name as equipment_name,
    b.borrow_date,
    b.status,
    b.deleted_at,
    DATEDIFF(NOW(), b.deleted_at) as days_in_trash
FROM borrowings b
LEFT JOIN users u ON b.user_id = u.id
LEFT JOIN equipment e ON b.equipment_id = e.id
WHERE b.deleted_at IS NOT NULL
ORDER BY b.deleted_at DESC;

-- View: Deleted complaints
CREATE OR REPLACE VIEW v_deleted_complaints AS
SELECT 
    c.id,
    u.full_name as reporter_name,
    c.title,
    c.status,
    c.priority,
    c.deleted_at,
    DATEDIFF(NOW(), c.deleted_at) as days_in_trash
FROM complaints c
LEFT JOIN users u ON c.user_id = u.id
WHERE c.deleted_at IS NOT NULL
ORDER BY c.deleted_at DESC;

-- =====================================================
-- 5. CREATE TRIGGER FOR AUTO-CLEANUP
-- =====================================================

-- Optional: Auto-cleanup soft deleted items after 30 days
-- Uncomment if you want automatic permanent deletion

/*
DELIMITER $$

DROP EVENT IF EXISTS auto_cleanup_deleted_items$$
CREATE EVENT auto_cleanup_deleted_items
ON SCHEDULE EVERY 1 DAY
DO
BEGIN
    -- Permanent delete users deleted more than 30 days ago
    DELETE FROM users 
    WHERE deleted_at IS NOT NULL 
    AND deleted_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Permanent delete equipment deleted more than 30 days ago
    DELETE FROM equipment 
    WHERE deleted_at IS NOT NULL 
    AND deleted_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Permanent delete categories deleted more than 30 days ago
    DELETE FROM categories 
    WHERE deleted_at IS NOT NULL 
    AND deleted_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Log cleanup activity
    INSERT INTO activity_logs (user_id, action, description)
    VALUES (NULL, 'AUTO_CLEANUP', 'Automatic cleanup of soft deleted items older than 30 days');
END$$

DELIMITER ;
*/

-- =====================================================
-- 6. VERIFICATION QUERIES
-- =====================================================

-- Check if deleted_at columns were added
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    DATA_TYPE,
    IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'sarpras_db'
AND COLUMN_NAME = 'deleted_at'
ORDER BY TABLE_NAME;

-- Check stored procedures
SELECT 
    ROUTINE_NAME,
    ROUTINE_TYPE,
    CREATED
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = 'sarpras_db'
AND ROUTINE_NAME LIKE 'sp_%'
ORDER BY ROUTINE_NAME;

-- Check views for trash management
SELECT 
    TABLE_NAME,
    TABLE_TYPE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'sarpras_db'
AND TABLE_NAME LIKE 'v_deleted_%'
ORDER BY TABLE_NAME;

-- Success message
SELECT 'Soft Delete Implementation Completed Successfully!' as Status;

-- =====================================================
-- USAGE EXAMPLES
-- =====================================================

/*
-- Soft delete a user
CALL sp_soft_delete_user(5);

-- Restore a user
CALL sp_restore_user(5);

-- Soft delete equipment
CALL sp_soft_delete_equipment(10);

-- Restore equipment
CALL sp_restore_equipment(10);

-- View all deleted users
SELECT * FROM v_deleted_users;

-- View all deleted equipment
SELECT * FROM v_deleted_equipment;

-- Permanent delete (use with caution!)
CALL sp_permanent_delete('users', 5);
*/
