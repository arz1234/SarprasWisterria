-- =====================================================
-- JALANKAN SQL INI DI phpMyAdmin ATAU MySQL
-- Copy semua dan paste di SQL tab phpMyAdmin
-- =====================================================

USE sarpras_db;

-- Step 1: Tambah kolom code_prefix di tabel categories
ALTER TABLE categories 
ADD COLUMN IF NOT EXISTS code_prefix VARCHAR(3) DEFAULT NULL AFTER name;

-- Step 2: Tambah unique index (jika belum ada)
-- DROP INDEX IF EXISTS idx_code_prefix ON categories;
ALTER TABLE categories 
ADD UNIQUE INDEX IF NOT EXISTS idx_code_prefix (code_prefix);

-- Step 3: Set prefix untuk kategori yang sudah ada
UPDATE categories SET code_prefix = 'FUR' WHERE LOWER(name) LIKE '%furniture%' OR LOWER(name) LIKE '%mebel%' OR LOWER(name) LIKE '%kursi%' OR LOWER(name) LIKE '%meja%';
UPDATE categories SET code_prefix = 'ELK' WHERE LOWER(name) LIKE '%elektronik%' OR LOWER(name) LIKE '%listrik%' OR LOWER(name) LIKE '%elektro%';
UPDATE categories SET code_prefix = 'OLA' WHERE LOWER(name) LIKE '%olahraga%' OR LOWER(name) LIKE '%sport%';
UPDATE categories SET code_prefix = 'LAB' WHERE LOWER(name) LIKE '%laboratorium%' OR LOWER(name) LIKE '%lab%';
UPDATE categories SET code_prefix = 'KOM' WHERE LOWER(name) LIKE '%komputer%' OR LOWER(name) LIKE '%computer%' OR LOWER(name) LIKE '%laptop%';
UPDATE categories SET code_prefix = 'ATK' WHERE LOWER(name) LIKE '%alat tulis%' OR LOWER(name) LIKE '%atk%' OR LOWER(name) LIKE '%tulis%';
UPDATE categories SET code_prefix = 'KBR' WHERE LOWER(name) LIKE '%kebersihan%' OR LOWER(name) LIKE '%bersih%';
UPDATE categories SET code_prefix = 'MSK' WHERE LOWER(name) LIKE '%musik%' OR LOWER(name) LIKE '%alat musik%';

-- Step 4: Untuk kategori yang belum ada prefix, generate otomatis dari 3 huruf pertama
UPDATE categories 
SET code_prefix = UPPER(SUBSTRING(REGEXP_REPLACE(name, '[^a-zA-Z]', ''), 1, 3))
WHERE code_prefix IS NULL OR code_prefix = '';

-- Step 5: Tampilkan hasil
SELECT id, name, code_prefix, description 
FROM categories 
ORDER BY id;

-- =====================================================
-- SELESAI! 
-- Sekarang setiap kategori punya prefix unik
-- =====================================================
