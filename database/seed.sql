-- =====================================================
-- SarprasONE - Seed Data (TIER 1)
-- =====================================================

USE sarpras_db;

-- =====================================================
-- Insert Default Users
-- Password: admin123 (hashed with bcrypt)
-- Hash: $2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy
-- =====================================================
INSERT INTO users (username, password, full_name, email, role, is_active) VALUES
('admin', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Administrator', 'admin@sekolah.sch.id', 'admin', 1),
('operator1', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Operator Sarpras', 'operator@sekolah.sch.id', 'operator', 1),
('user1', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Budi Santoso', 'budi@sekolah.sch.id', 'user', 1),
('user2', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Siti Nurhaliza', 'siti@sekolah.sch.id', 'user', 1),
('user3', '$2y$10$N9qo8uLOickgx2ZMRZoMye1IYJE3ozNJdUIdHAGxviKhPoFuiKkGy', 'Ahmad Rizki', 'ahmad@sekolah.sch.id', 'user', 1);

-- =====================================================
-- Insert Categories
-- =====================================================
INSERT INTO categories (name, description) VALUES
('Alat Laboratorium', 'Peralatan untuk kegiatan praktikum laboratorium'),
('Buku dan Referensi', 'Buku pelajaran, referensi, dan perpustakaan'),
('Perangkat TIK', 'Komputer, laptop, proyektor, dan perangkat teknologi'),
('Furniture', 'Meja, kursi, lemari, dan perabotan sekolah'),
('Perlengkapan Ruang', 'Perlengkapan kelas dan ruang sekolah'),
('Alat Olahraga', 'Peralatan untuk kegiatan olahraga dan ekstrakurikuler'),
('Alat Musik', 'Instrumen musik dan peralatan seni');

-- =====================================================
-- Insert Equipment/Assets
-- =====================================================
INSERT INTO equipment (code, name, category_id, location, stock, current_condition, description) VALUES
-- Alat Laboratorium
('LAB-001', 'Mikroskop Binokuler', 1, 'Lab Biologi', 5, 'baik', 'Mikroskop untuk praktikum biologi'),
('LAB-002', 'Tabung Reaksi Set', 1, 'Lab Kimia', 10, 'baik', 'Set tabung reaksi lengkap'),
('LAB-003', 'Bunsen Burner', 1, 'Lab Kimia', 8, 'rusak_ringan', 'Pembakar bunsen, beberapa perlu perbaikan'),

-- Buku dan Referensi
('BK-001', 'Ensiklopedia Sains', 2, 'Perpustakaan', 3, 'baik', 'Ensiklopedia sains lengkap'),
('BK-002', 'Kamus Bahasa Inggris', 2, 'Perpustakaan', 15, 'baik', 'Kamus bahasa Inggris-Indonesia'),

-- Perangkat TIK
('TIK-001', 'Proyektor LCD', 3, 'Ruang Multimedia', 4, 'baik', 'Proyektor untuk presentasi'),
('TIK-002', 'Laptop Dell Latitude', 3, 'Lab Komputer', 10, 'baik', 'Laptop untuk pembelajaran'),
('TIK-003', 'Kamera DSLR Canon', 3, 'Ruang Media', 2, 'baik', 'Kamera untuk dokumentasi'),
('TIK-004', 'Speaker Aktif', 3, 'Aula', 6, 'rusak_ringan', 'Speaker untuk acara, 1 unit rusak'),

-- Furniture
('FUR-001', 'Meja Lipat', 4, 'Gudang Sarpras', 20, 'baik', 'Meja lipat untuk acara'),
('FUR-002', 'Kursi Plastik', 4, 'Gudang Sarpras', 50, 'baik', 'Kursi plastik untuk acara'),
('FUR-003', 'Papan Tulis Whiteboard', 4, 'Gudang Sarpras', 5, 'baik', 'Whiteboard portable'),

-- Perlengkapan Ruang
('PLR-001', 'AC Split 1 PK', 5, 'Ruang Guru', 8, 'maintenance', 'AC ruangan, sedang maintenance'),
('PLR-002', 'Kipas Angin Berdiri', 5, 'Gudang Sarpras', 12, 'baik', 'Kipas angin standing'),

-- Alat Olahraga
('OR-001', 'Bola Sepak', 6, 'Gudang Olahraga', 10, 'baik', 'Bola sepak ukuran standar'),
('OR-002', 'Bola Voli Mikasa', 6, 'Gudang Olahraga', 8, 'baik', 'Bola voli merk Mikasa'),
('OR-003', 'Matras Senam', 6, 'Gudang Olahraga', 15, 'baik', 'Matras untuk senam'),

-- Alat Musik
('MUS-001', 'Gitar Akustik Yamaha', 7, 'Ruang Musik', 5, 'baik', 'Gitar akustik untuk pembelajaran'),
('MUS-002', 'Keyboard Casio', 7, 'Ruang Musik', 3, 'baik', 'Keyboard elektronik');

-- =====================================================
-- Insert Sample Borrowings
-- =====================================================
INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, estimated_return_date, purpose, status, approved_by, approved_at) VALUES
-- Approved and Active
(3, 6, 1, '2026-01-08', '2026-01-10', 'Presentasi proyek kelas XII', 'active', 1, '2026-01-08 08:00:00'),
(4, 7, 2, '2026-01-09', '2026-01-12', 'Praktikum TIK kelas XI', 'active', 2, '2026-01-09 09:00:00'),

-- Pending
(5, 8, 1, '2026-01-11', '2026-01-13', 'Dokumentasi kegiatan OSIS', 'pending', NULL, NULL),
(3, 15, 5, '2026-01-12', '2026-01-15', 'Acara seminar sekolah', 'pending', NULL, NULL),

-- Returned (for history)
(4, 1, 1, '2026-01-05', '2026-01-07', 'Praktikum biologi', 'returned', 1, '2026-01-05 10:00:00');

-- Update the returned borrowing
UPDATE borrowings SET actual_return_date = '2026-01-07' WHERE id = 5;

-- =====================================================
-- Insert Sample Returns
-- =====================================================
INSERT INTO returns (borrowing_id, return_date, returned_quantity, condition_on_return, damage_description, inspected_by, notes) VALUES
(5, '2026-01-07', 1, 'baik', NULL, 2, 'Dikembalikan dalam kondisi baik');

-- =====================================================
-- Insert Sample Condition History
-- =====================================================
INSERT INTO condition_history (equipment_id, return_id, previous_condition, new_condition, description, recorded_by) VALUES
(1, 1, 'baik', 'baik', 'Pemeriksaan rutin setelah peminjaman', 2),
(3, NULL, 'baik', 'rusak_ringan', 'Ditemukan beberapa selang gas yang bocor', 1),
(9, NULL, 'baik', 'rusak_ringan', 'Speaker unit 3 tidak mengeluarkan suara', 1),
(13, NULL, 'baik', 'maintenance', 'AC perlu servis rutin dan isi freon', 1);

-- =====================================================
-- Insert Sample Complaints
-- =====================================================
INSERT INTO complaints (user_id, title, description, location, equipment_type, category_id, status, priority) VALUES
(3, 'Proyektor Lab Komputer tidak menyala', 'Proyektor di Lab Komputer 1 tidak bisa menyala sama sekali. Sudah dicoba ganti kabel power tetap tidak bisa.', 'Lab Komputer 1', 'Proyektor LCD', 3, 'pending', 'high'),
(4, 'Kursi kelas 2A ada yang patah', 'Ada 3 kursi di kelas 2A yang kakinya patah dan tidak bisa digunakan.', 'Kelas 2A', 'Kursi', 4, 'in_progress', 'medium'),
(5, 'AC Ruang Guru tidak dingin', 'AC di ruang guru sudah tidak dingin lagi, sepertinya perlu diisi freon.', 'Ruang Guru', 'AC', 5, 'in_progress', 'medium'),
(3, 'Bola voli kempes', 'Beberapa bola voli di gudang olahraga sudah kempes dan perlu dipompa.', 'Gudang Olahraga', 'Bola Voli', 6, 'completed', 'low');

-- =====================================================
-- Insert Sample Complaint Notes
-- =====================================================
INSERT INTO complaint_notes (complaint_id, user_id, note) VALUES
(2, 2, 'Sudah diperiksa, akan segera diganti dengan kursi baru dari gudang.'),
(2, 2, 'Kursi sudah diganti semua. Kursi yang rusak dipindahkan ke gudang untuk diperbaiki.'),
(3, 1, 'Sudah dijadwalkan teknisi AC untuk servis tanggal 11 Januari 2026.'),
(4, 2, 'Sudah dipompa semua bola voli. Pengaduan selesai.');

-- =====================================================
-- Insert Sample Activity Logs
-- =====================================================
INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(1, 'LOGIN', 'Admin login ke sistem', '127.0.0.1'),
(1, 'CREATE_EQUIPMENT', 'Menambahkan equipment: Proyektor LCD', '127.0.0.1'),
(2, 'LOGIN', 'Operator login ke sistem', '127.0.0.1'),
(2, 'APPROVE_BORROWING', 'Menyetujui peminjaman ID: 1', '127.0.0.1'),
(3, 'LOGIN', 'User login ke sistem', '127.0.0.1'),
(3, 'SUBMIT_BORROWING', 'Mengajukan peminjaman: Proyektor LCD', '127.0.0.1'),
(3, 'SUBMIT_COMPLAINT', 'Mengajukan pengaduan: Proyektor Lab Komputer tidak menyala', '127.0.0.1'),
(4, 'LOGIN', 'User login ke sistem', '127.0.0.1'),
(2, 'RECORD_RETURN', 'Mencatat pengembalian borrowing ID: 5', '127.0.0.1'),
(1, 'UPDATE_COMPLAINT_STATUS', 'Mengubah status pengaduan ID: 4 menjadi completed', '127.0.0.1');

-- =====================================================
-- End of Seed Data
-- =====================================================
