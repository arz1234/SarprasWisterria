<?php
/**
 * Smart Equipment Assistant Helper
 * AI-like Auto Detection & Suggestion
 * SarprasONE v2.0
 */

require_once __DIR__ . '/../config/database.php';

class SmartEquipmentAssistant
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Detect equipment type and auto-suggest fields
     * 
     * @param string $equipmentName Nama equipment yang diinput user
     * @return array Suggestion array
     */
    public function detectAndSuggest($equipmentName)
    {
        try {
            // Clean input
            $name = trim($equipmentName);

            if (empty($name)) {
                return $this->getEmptyResult();
            }

            // Search for matching keyword (highest priority first)
            $sql = "SELECT 
                        ek.*,
                        c.name as category_name,
                        u.name as unit_name,
                        u.abbreviation as unit_abbr
                    FROM equipment_keywords ek
                    LEFT JOIN categories c ON ek.category_id = c.id
                    LEFT JOIN units u ON ek.unit_id = u.id
                    WHERE LOWER(?) LIKE CONCAT('%', LOWER(ek.keyword), '%')
                    ORDER BY ek.priority DESC, LENGTH(ek.keyword) DESC
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$name]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                return [
                    'detected' => true,
                    'keyword' => $result['keyword'],
                    'suggestions' => [
                        'category_id' => $result['category_id'],
                        'category_name' => $result['category_name'],
                        'unit_id' => $result['unit_id'],
                        'unit_name' => $result['unit_name'],
                        'unit_abbr' => $result['unit_abbr'],
                        'location' => $result['default_location'],
                        'tracking_type' => $result['tracking_type'],
                        'item_type' => $result['item_type'],
                        'min_price' => $result['min_price']
                    ],
                    'message' => "Terdeteksi sebagai '{$result['keyword']}'. Form otomatis terisi!"
                ];
            }

            return $this->getEmptyResult();

        } catch (Exception $e) {
            error_log("AI Detection Error: " . $e->getMessage());
            return $this->getEmptyResult();
        }
    }

    /**
     * Get empty result when no detection
     */
    private function getEmptyResult()
    {
        return [
            'detected' => false,
            'keyword' => null,
            'suggestions' => null,
            'message' => 'Tidak terdeteksi. Silakan isi manual.'
        ];
    }

    /**
     * Get all available keywords for autocomplete
     */
    public function getAllKeywords()
    {
        try {
            $sql = "SELECT keyword, default_location, tracking_type
                    FROM equipment_keywords
                    ORDER BY priority DESC";

            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Get Keywords Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Suggest code prefix based on detection
     */
    public function suggestCodePrefix($categoryId, $itemType = null)
    {
        try {
            // Get category prefix
            $stmt = $this->db->prepare("SELECT prefix FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result && !empty($result['prefix'])) {
                return $result['prefix'];
            }

            // Fallback: generate from category name
            $stmt = $this->db->prepare("SELECT name FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            $category = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($category) {
                $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $category['name']), 0, 3));
                while (strlen($prefix) < 3) {
                    $prefix .= 'X';
                }
                return $prefix;
            }

            return 'UNK'; // Unknown

        } catch (Exception $e) {
            error_log("Suggest Prefix Error: " . $e->getMessage());
            return 'UNK';
        }
    }
}
?>