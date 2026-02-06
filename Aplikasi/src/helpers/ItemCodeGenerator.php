<?php
/**
 * Individual Item Code Generator
 * SarprasONE - School Infrastructure Management System
 * 
 * Generate kode untuk individual item (bukan batch)
 * Format: CAT-NNN
 * Contoh: FUR-101, ELK-001, LAB-025
 * 
 * Setiap item punya kode unik, meski rusak kodenya tetap sama
 */

require_once __DIR__ . '/../config/database.php';

class ItemCodeGenerator
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Generate kode untuk individual item
     * 
     * @param int $categoryId ID kategori equipment
     * @param string $itemName Nama item (opsional, tidak digunakan lagi)
     * @return string Kode item yang di-generate
     */
    public function generateItemCode($categoryId, $itemName = null)
    {
        try {
            // Ambil informasi kategori dan prefix dari database
            $stmt = $this->db->prepare("SELECT name, prefix FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            $category = $stmt->fetch();

            if (!$category) {
                throw new Exception("Kategori tidak ditemukan");
            }

            // Gunakan prefix dari database
            $prefix = $category['prefix'];

            // Jika prefix kosong, generate otomatis dari nama kategori
            if (empty($prefix)) {
                $prefix = $this->generatePrefix($category['name'], null);
            }

            // Cari nomor urut terakhir untuk prefix ini
            $lastNumber = $this->getLastItemNumber($prefix);

            // Increment nomor urut
            $newNumber = $lastNumber + 1;

            // Format: CAT-NNN (3 digit)
            $code = sprintf("%s-%03d", $prefix, $newNumber);

            return $code;

        } catch (Exception $e) {
            error_log("Error generating item code: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate prefix dari kategori dan nama item
     * 
     * @param string $categoryName Nama kategori
     * @param string $itemName Nama item (opsional)
     * @return string Prefix 3 huruf uppercase
     */
    private function generatePrefix($categoryName, $itemName = null)
    {
        // Jika ada item name yang spesifik, gunakan itu
        if ($itemName) {
            // Contoh: "Kursi Kayu" -> "KRS"
            $words = explode(' ', $itemName);
            if (count($words) >= 2) {
                // Ambil huruf pertama dari 2 kata pertama + huruf pertama kategori
                $prefix = strtoupper(
                    substr($words[0], 0, 1) .
                    substr($words[1], 0, 1) .
                    substr($categoryName, 0, 1)
                );
                return $prefix;
            }
        }

        // Default: gunakan kategori
        $clean = preg_replace('/[^a-zA-Z]/', '', $categoryName);
        $prefix = strtoupper(substr($clean, 0, 3));

        // Jika kurang dari 3 huruf, tambahkan 'X'
        while (strlen($prefix) < 3) {
            $prefix .= 'X';
        }

        return $prefix;
    }

    /**
     * Dapatkan nomor urut terakhir untuk prefix tertentu
     * 
     * @param string $prefix Prefix item
     * @return int Nomor urut terakhir
     */
    private function getLastItemNumber($prefix)
    {
        try {
            // Pattern untuk mencari kode dengan prefix yang sama
            $pattern = $prefix . '-%';

            $stmt = $this->db->prepare("
                SELECT code 
                FROM equipment 
                WHERE code LIKE ? 
                ORDER BY LENGTH(code) DESC, code DESC 
                LIMIT 1
            ");
            $stmt->execute([$pattern]);
            $result = $stmt->fetch();

            if (!$result) {
                return 0; // Belum ada kode untuk prefix ini
            }

            // Extract nomor urut dari kode (format: CAT-NNN atau CAT-NNN-MMM)
            $parts = explode('-', $result['code']);
            if (count($parts) >= 2) {
                // Ambil bagian kedua sebagai main number
                return (int) $parts[1];
            }

            return 0;

        } catch (Exception $e) {
            error_log("Error getting last item number: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Validasi format kode item
     * 
     * @param string $code Kode yang akan divalidasi
     * @return bool True jika valid
     */
    public function validateItemCode($code)
    {
        // Format: CAT-NNN atau CAT-NNN-MMM
        // Support kedua format
        $pattern = '/^[A-Z]{3}-\d{3}(-\d{3})?$/';

        return preg_match($pattern, $code) === 1;
    }

    /**
     * Check apakah kode sudah digunakan
     * 
     * @param string $code Kode yang akan dicek
     * @return bool True jika sudah digunakan
     */
    public function isCodeExists($code)
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM equipment WHERE code = ?");
            $stmt->execute([$code]);
            $count = $stmt->fetchColumn();

            return $count > 0;

        } catch (Exception $e) {
            error_log("Error checking code existence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate kode manual dengan validasi
     * 
     * @param string $code Kode manual
     * @return array Result dengan success dan message
     */
    public function validateManualCode($code)
    {
        // Validasi format
        if (!$this->validateItemCode($code)) {
            return [
                'success' => false,
                'message' => 'Format kode tidak valid. Gunakan format: XXX-NNN atau XXX-NNN-MMM'
            ];
        }

        // Check apakah sudah digunakan
        if ($this->isCodeExists($code)) {
            return [
                'success' => false,
                'message' => 'Kode sudah digunakan. Silakan gunakan kode lain.'
            ];
        }

        return [
            'success' => true,
            'message' => 'Kode valid dan tersedia'
        ];
    }

    /**
     * Parse informasi dari kode item
     * 
     * @param string $code Kode item
     * @return array Informasi kode (prefix, number)
     */
    public function parseItemCode($code)
    {
        if (!$this->validateItemCode($code)) {
            return [];
        }

        $parts = explode('-', $code);

        return [
            'prefix' => $parts[0],
            'number' => $parts[1],
            'suffix' => $parts[2] ?? null,
            'full_code' => $code
        ];
    }

    /**
     * Generate multiple codes untuk batch items
     * Contoh: Beli 10 kursi sekaligus
     * 
     * @param int $categoryId ID kategori
     * @param string $itemName Nama item (tidak digunakan lagi)
     * @param int $quantity Jumlah item
     * @return array Array of generated codes
     */
    public function generateBatchCodes($categoryId, $itemName, $quantity)
    {
        $codes = [];

        try {
            // Ambil informasi kategori dan prefix dari database
            $stmt = $this->db->prepare("SELECT name, prefix FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            $category = $stmt->fetch();

            if (!$category) {
                throw new Exception("Kategori tidak ditemukan");
            }

            // Gunakan prefix dari database
            $prefix = $category['prefix'];

            // Jika prefix kosong, generate otomatis dari nama kategori
            if (empty($prefix)) {
                $prefix = $this->generatePrefix($category['name'], null);
            }

            $lastNumber = $this->getLastItemNumber($prefix);

            // Logic Baru:
            // Jika quantity > 1, kita gunakan 1 Main ID baru, dan generate Suffix untuk setiap item.
            // Contoh lastNumber=5. Next Main=6.
            // Codes: TIK-006-001, TIK-006-002, ..., TIK-006-048.
            // Ini menghemat Main ID dan mengelompokkan item.

            // Jika quantity = 1, gunakan format standard TIK-006 tanpa suffix.

            if ($quantity > 1) {
                $newMainNumber = $lastNumber + 1;
                for ($i = 1; $i <= $quantity; $i++) {
                    $codes[] = sprintf("%s-%03d-%03d", $prefix, $newMainNumber, $i);
                }
            } else {
                // Single item
                $newNumber = $lastNumber + 1;
                $codes[] = sprintf("%s-%03d", $prefix, $newNumber);
            }

            return [
                'success' => true,
                'codes' => $codes,
                'prefix' => $prefix
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Gagal generate kode: ' . $e->getMessage()
            ];
        }
    }
}
