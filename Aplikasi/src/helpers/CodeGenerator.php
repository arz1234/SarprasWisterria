<?php
/**
 * Code Generator Helper
 * SarprasONE - School Infrastructure Management System
 * 
 * Generate kode equipment otomatis tanpa auto increment
 * Format: CAT-YYYY-XXXX
 * Contoh: ELK-2026-0001, FUR-2026-0002
 */

require_once __DIR__ . '/../config/database.php';

class CodeGenerator
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Generate kode equipment otomatis
     * 
     * @param int $categoryId ID kategori equipment
     * @return string Kode equipment yang di-generate
     */
    public function generateEquipmentCode($categoryId)
    {
        try {
            // Ambil informasi kategori
            $stmt = $this->db->prepare("SELECT name FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            $category = $stmt->fetch();

            if (!$category) {
                throw new Exception("Kategori tidak ditemukan");
            }

            // Generate prefix dari nama kategori (3 huruf pertama, uppercase)
            $categoryPrefix = $this->generateCategoryPrefix($category['name']);

            // Tahun sekarang
            $year = date('Y');

            // Cari nomor urut terakhir untuk kategori dan tahun ini
            $lastNumber = $this->getLastSequenceNumber($categoryPrefix, $year);

            // Increment nomor urut
            $newNumber = $lastNumber + 1;

            // Format: CAT-YYYY-XXXX
            $code = sprintf("%s-%s-%04d", $categoryPrefix, $year, $newNumber);

            return $code;

        } catch (Exception $e) {
            error_log("Error generating equipment code: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate prefix kategori dari nama kategori
     * 
     * @param string $categoryName Nama kategori
     * @return string Prefix 3 huruf uppercase
     */
    private function generateCategoryPrefix($categoryName)
    {
        // Hapus spasi dan karakter khusus
        $clean = preg_replace('/[^a-zA-Z]/', '', $categoryName);

        // Ambil 3 huruf pertama, uppercase
        $prefix = strtoupper(substr($clean, 0, 3));

        // Jika kurang dari 3 huruf, tambahkan 'X'
        while (strlen($prefix) < 3) {
            $prefix .= 'X';
        }

        return $prefix;
    }

    /**
     * Dapatkan nomor urut terakhir untuk prefix dan tahun tertentu
     * 
     * @param string $prefix Prefix kategori
     * @param string $year Tahun
     * @return int Nomor urut terakhir
     */
    private function getLastSequenceNumber($prefix, $year)
    {
        try {
            // Pattern untuk mencari kode dengan prefix dan tahun yang sama
            $pattern = $prefix . '-' . $year . '-%';

            $stmt = $this->db->prepare("
                SELECT code 
                FROM equipment 
                WHERE code LIKE ? 
                ORDER BY code DESC 
                LIMIT 1
            ");
            $stmt->execute([$pattern]);
            $result = $stmt->fetch();

            if (!$result) {
                return 0; // Belum ada kode untuk kategori dan tahun ini
            }

            // Extract nomor urut dari kode (format: CAT-YYYY-XXXX)
            $parts = explode('-', $result['code']);
            if (count($parts) === 3) {
                return (int) $parts[2];
            }

            return 0;

        } catch (Exception $e) {
            error_log("Error getting last sequence number: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Validasi format kode equipment
     * 
     * @param string $code Kode yang akan divalidasi
     * @return bool True jika valid
     */
    public function validateEquipmentCode($code)
    {
        // Format: CAT-YYYY-XXXX
        // CAT = 3 huruf
        // YYYY = 4 digit tahun
        // XXXX = 4 digit nomor urut
        $pattern = '/^[A-Z]{3}-\d{4}-\d{4}$/';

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
     * Untuk kasus user ingin input kode manual
     * 
     * @param string $code Kode manual
     * @return array Result dengan success dan message
     */
    public function validateManualCode($code)
    {
        // Validasi format
        if (!$this->validateEquipmentCode($code)) {
            return [
                'success' => false,
                'message' => 'Format kode tidak valid. Gunakan format: XXX-YYYY-NNNN (contoh: ELK-2026-0001)'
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
     * Generate multiple codes sekaligus (untuk bulk insert)
     * 
     * @param int $categoryId ID kategori
     * @param int $count Jumlah kode yang akan di-generate
     * @return array Array of generated codes
     */
    public function generateBulkCodes($categoryId, $count)
    {
        $codes = [];

        try {
            // Ambil informasi kategori
            $stmt = $this->db->prepare("SELECT name FROM categories WHERE id = ?");
            $stmt->execute([$categoryId]);
            $category = $stmt->fetch();

            if (!$category) {
                throw new Exception("Kategori tidak ditemukan");
            }

            $categoryPrefix = $this->generateCategoryPrefix($category['name']);
            $year = date('Y');
            $lastNumber = $this->getLastSequenceNumber($categoryPrefix, $year);

            // Generate multiple codes
            for ($i = 1; $i <= $count; $i++) {
                $newNumber = $lastNumber + $i;
                $codes[] = sprintf("%s-%s-%04d", $categoryPrefix, $year, $newNumber);
            }

            return [
                'success' => true,
                'codes' => $codes
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Gagal generate kode: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get informasi dari kode equipment
     * 
     * @param string $code Kode equipment
     * @return array Informasi kode (prefix, year, sequence) atau array kosong jika tidak valid
     */
    public function parseEquipmentCode($code)
    {
        if (!$this->validateEquipmentCode($code)) {
            return [];
        }

        $parts = explode('-', $code);

        return [
            'prefix' => $parts[0],
            'year' => $parts[1],
            'sequence' => $parts[2],
            'full_code' => $code
        ];
    }
}
