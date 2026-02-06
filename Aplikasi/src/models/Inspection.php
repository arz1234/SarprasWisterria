<?php
require_once __DIR__ . '/../config/database.php';

class Inspection
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    // Get template by category ID
    public function getTemplateByCategoryId($categoryId)
    {
        $stmt = $this->db->prepare("SELECT * FROM inspection_templates WHERE category_id = ? LIMIT 1");
        $stmt->execute([$categoryId]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($template) {
            // Ensure checklist_items is array
            if (is_string($template['checklist_items'])) {
                $template['checklist_items'] = json_decode($template['checklist_items'], true);
            }
            return $template;
        }

        // Return default if no specific template
        return [
            'id' => 0,
            'name' => 'Default Inspection',
            'checklist_items' => ['Kondisi Fisik', 'Fungsi Utama', 'Kelengkapan']
        ];
    }

    // Create Pre-Inspection Record
    public function createInspection($data)
    {
        try {
            $sql = "INSERT INTO pre_inspections 
                    (borrowing_id, equipment_id, inspector_id, checklist_results, photos, notes, condition_description) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $data['borrowing_id'],
                $data['equipment_id'],
                $data['inspector_id'],
                json_encode($data['checklist_results']),
                json_encode($data['photos']),
                $data['notes'],
                $data['condition_description']
            ]);

            return ['success' => true, 'id' => $this->db->lastInsertId()];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    // Get Inspection by Borrowing ID
    public function getByBorrowingId($borrowingId)
    {
        $stmt = $this->db->prepare("SELECT * FROM pre_inspections WHERE borrowing_id = ?");
        $stmt->execute([$borrowingId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            $data['checklist_results'] = json_decode($data['checklist_results'], true);
            $data['photos'] = json_decode($data['photos'], true);
        }

        return $data;
    }
}
