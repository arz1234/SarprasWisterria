<?php
require_once __DIR__ . '/src/config/database.php';

try {
    $db = getDB();

    // 1. Create rooms table
    $sql = "CREATE TABLE IF NOT EXISTS rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        location VARCHAR(255) NULL COMMENT 'Lokasi detail, misal: Gedung A Lt 2',
        description TEXT NULL,
        pic VARCHAR(100) NULL COMMENT 'Penanggung Jawab Ruangan',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $db->exec($sql);
    echo "Tabel 'rooms' berhasil dibuat/diupdate.\n";

    // 2. Add room_id to equipment if not exists
    $columns = $db->query("SHOW COLUMNS FROM equipment")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('room_id', $columns)) {
        $db->exec("ALTER TABLE equipment ADD COLUMN room_id INT NULL AFTER category_id");
        $db->exec("ALTER TABLE equipment ADD CONSTRAINT fk_equipment_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL");
        echo "Kolom 'room_id' berhasil ditambahkan ke tabel 'equipment'.\n";
    } else {
        echo "Kolom 'room_id' sudah ada di tabel 'equipment'.\n";
    }

    // 3. Seed initial rooms based on distinct locations in equipment
    // This smart migration helps convert existing text locations to room entries!
    $existingLocations = $db->query("SELECT DISTINCT location FROM equipment WHERE location IS NOT NULL AND location != ''")->fetchAll(PDO::FETCH_COLUMN);

    $count = 0;
    foreach ($existingLocations as $loc) {
        // Check if room with this name already exists
        $stmt = $db->prepare("SELECT id FROM rooms WHERE name = ?");
        $stmt->execute([$loc]);
        $existingRoom = $stmt->fetch();

        if (!$existingRoom) {
            $stmt = $db->prepare("INSERT INTO rooms (name) VALUES (?)");
            $stmt->execute([$loc]);
            $roomId = $db->lastInsertId();
            $count++;
        } else {
            $roomId = $existingRoom['id'];
        }

        // Update equipment to point to this room
        // Only if room_id is NULL to avoid overwriting manual changes later
        $stmt = $db->prepare("UPDATE equipment SET room_id = ? WHERE location = ? AND room_id IS NULL");
        $stmt->execute([$roomId, $loc]);
    }

    echo "Berhasil migrasi otomatis $count lokasi unik dari equipment menjadi Master Data Ruangan.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
