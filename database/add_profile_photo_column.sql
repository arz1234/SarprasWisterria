-- =====================================================
-- Add Profile Photo Column to Users Table
-- Migration Script
-- =====================================================

USE sarpras_db;

-- Add profile_photo column if it doesn't exist
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(255) AFTER email;

-- Verify the change
DESCRIBE users;

-- =====================================================
-- Done! Column profile_photo added successfully
-- =====================================================
