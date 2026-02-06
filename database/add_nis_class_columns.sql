-- Add NIS and Class columns to users table for student import feature
-- SarprasONE - CSV Import Enhancement

USE sarpras_db;

-- Add NIS column for students
ALTER TABLE users 
ADD COLUMN nis VARCHAR(50) AFTER nip,
ADD INDEX idx_nis (nis);

-- Add Class column for students  
ALTER TABLE users
ADD COLUMN class_name VARCHAR(100) AFTER address;

-- Add teacher role to enum
ALTER TABLE users 
MODIFY COLUMN role ENUM('admin', 'operator', 'user', 'teacher') NOT NULL DEFAULT 'user';

SELECT 'Migration completed successfully! NIS and class_name columns added.' as Status;
