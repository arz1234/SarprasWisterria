-- =====================================================
-- Update Categories Table - Tambah Kolom Prefix
-- SarprasONE - School Infrastructure Management System
-- =====================================================

USE sarpras_db;

-- Tambah kolom prefix di tabel categories
ALTER TABLE categories 
ADD COLUMN code_prefix VARCHAR(3) DEFAULT NULL AFTER name,
ADD UNIQUE INDEX idx_code_prefix (code_prefix);

-- Update existing categories dengan prefix default
UPDATE categories SET code_prefix = 'FUR' WHERE name LIKE '%furniture%' OR name LIKE '%mebel%';
UPDATE categories SET code_prefix = 'ELK' WHERE name LIKE '%elektronik%' OR name LIKE '%listrik%';
UPDATE categories SET code_prefix = 'OLA' WHERE name LIKE '%olahraga%' OR name LIKE '%sport%';
UPDATE categories SET code_prefix = 'LAB' WHERE name LIKE '%laboratorium%' OR name LIKE '%lab%';
UPDATE categories SET code_prefix = 'KOM' WHERE name LIKE '%komputer%' OR name LIKE '%computer%';

-- Untuk kategori yang belum ada prefix, generate otomatis dari 3 huruf pertama
UPDATE categories 
SET code_prefix = UPPER(LEFT(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 3))
WHERE code_prefix IS NULL;

-- Tampilkan hasil
SELECT id, name, code_prefix FROM categories ORDER BY id;
