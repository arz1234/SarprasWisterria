-- Tier 3.2: Multi-Location & Departmental Management

-- 1. Create Locations (Rooms/Areas) Table
CREATE TABLE IF NOT EXISTS locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- e.g., "Lab RPL 1", "Perpustakaan"
    code VARCHAR(20) UNIQUE NOT NULL, -- e.g., "LAB-RPL1", "PERPUS"
    description TEXT,
    operating_hours_start TIME DEFAULT '07:00:00',
    operating_hours_end TIME DEFAULT '16:00:00',
    max_borrow_duration INT DEFAULT 3, -- in days
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Create Departments Table (To group locations or users)
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- e.g., "Jurusan RPL", "Umum"
    head_of_department_id INT NULL, -- Could link to a User (Teacher)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (head_of_department_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 3. Modify Users Table to belong to a Department
ALTER TABLE users ADD COLUMN department_id INT NULL;
ALTER TABLE users ADD CONSTRAINT fk_user_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL;

-- 4. Modify Equipment Table to belong to a Location
ALTER TABLE equipment ADD COLUMN location_id INT NULL;
ALTER TABLE equipment ADD CONSTRAINT fk_equip_loc FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE SET NULL;

-- 5. Seed some initial data
INSERT INTO departments (name) VALUES ('Jurusan RPL'), ('Jurusan TKJ'), ('Umum / Sarpras Pusat');
INSERT INTO locations (name, code, description) VALUES 
('Gudang Utama', 'MAIN-VLT', 'Pusat penyimpanan alat utama'),
('Lab RPL 1', 'LAB-RPL1', 'Laboratorium Rekayasa Perangkat Lunak 1'),
('Lab TKJ 1', 'LAB-TKJ1', 'Laboratorium Teknik Jaringan Komputer 1');
