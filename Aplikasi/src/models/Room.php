<?php
/**
 * Room Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

class Room
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get all rooms
     */
    public function getAll()
    {
        $stmt = $this->db->query("SELECT * FROM rooms ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    /**
     * Get room by ID
     */
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Create room
     */
    public function create($data)
    {
        try {
            $sql = "INSERT INTO rooms (name, location, description, pic) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['name'],
                $data['location'] ?? null,
                $data['description'] ?? null,
                $data['pic'] ?? null
            ]);

            $roomId = $this->db->lastInsertId();

            // Log activity
            logActivity(getCurrentUserId(), 'CREATE_ROOM', 'Membuat ruangan: ' . $data['name']);

            return ['success' => true, 'message' => 'Ruangan berhasil dibuat', 'id' => $roomId];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal membuat ruangan: ' . $e->getMessage()];
        }
    }

    /**
     * Update room
     */
    public function update($id, $data)
    {
        try {
            $sql = "UPDATE rooms SET name = ?, location = ?, description = ?, pic = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['name'],
                $data['location'] ?? null,
                $data['description'] ?? null,
                $data['pic'] ?? null,
                $id
            ]);

            // Sync legacy column in equipment table
            // Update location string in equipment to match new room name
            $this->syncEquipmentLocation($id, $data['name']);

            // Log activity
            logActivity(getCurrentUserId(), 'UPDATE_ROOM', 'Mengupdate ruangan: ' . $data['name']);

            return ['success' => true, 'message' => 'Ruangan berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate ruangan: ' . $e->getMessage()];
        }
    }

    /**
     * Delete room
     */
    public function delete($id)
    {
        try {
            // Check if room is used by equipment
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM equipment WHERE room_id = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                return ['success' => false, 'message' => 'Ruangan tidak dapat dihapus karena masih digunakan oleh ' . $count . ' alat'];
            }

            $room = $this->findById($id);

            $stmt = $this->db->prepare("DELETE FROM rooms WHERE id = ?");
            $stmt->execute([$id]);

            // Log activity
            logActivity(getCurrentUserId(), 'DELETE_ROOM', 'Menghapus ruangan: ' . $room['name']);

            return ['success' => true, 'message' => 'Ruangan berhasil dihapus'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menghapus ruangan: ' . $e->getMessage()];
        }
    }

    /**
     * Get room with equipment count
     */
    public function getWithEquipmentCount()
    {
        $sql = "SELECT r.*, COUNT(e.id) as equipment_count 
                FROM rooms r 
                LEFT JOIN equipment e ON r.id = e.room_id 
                GROUP BY r.id 
                ORDER BY r.name ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Sync equipment location string (legacy support)
     */
    private function syncEquipmentLocation($roomId, $roomName)
    {
        // Update the textual 'location' column in equipment to match the room name
        // This ensures backward compatibility for parts of the app using the text column
        $sql = "UPDATE equipment SET location = ? WHERE room_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$roomName, $roomId]);
    }
}
