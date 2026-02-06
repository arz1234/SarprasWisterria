<?php
/**
 * Equipment Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../helpers/ItemCodeGenerator.php';

class Equipment
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Get all equipment (grouped by batch)
     * Groups items like TIK-005-xxx into one entry
     */
    public function getAllGrouped($filters = [])
    {
        // Logic: Group by batch_prefix AND condition
        // This separates items with same code but different conditions
        // Example: TIK-005 (Baik) vs TIK-005 (Rusak Ringan) = 2 separate groups

        $sql = "SELECT 
                    MIN(e.id) as id,
                    -- Use the name of the first item, stripping the #Number suffix if it looks like a batch
                    CASE 
                        WHEN COUNT(DISTINCT e.id) > 1 THEN SUBSTRING_INDEX(MIN(e.name), ' #', 1)
                        ELSE MIN(e.name) 
                    END as name,
                    MIN(e.category_id) as category_id,
                    MIN(c.name) as category_name,
                    MIN(e.location) as location,
                    SUM(e.stock) as stock,
                    e.current_condition,
                    MIN(e.image) as image,
                    MIN(e.description) as description,
                    MAX(e.created_at) as recent_created_at,
                    -- Batch info
                    COUNT(DISTINCT e.id) as item_count,
                    MIN(e.code) as display_code,
                    MAX(e.code) as end_code,
                    SUBSTRING_INDEX(MIN(e.code), '-', 2) as batch_prefix
                FROM equipment e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE 1=1";

        $params = [];

        if (!empty($filters['category_id'])) {
            $sql .= " AND e.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['condition'])) {
            $sql .= " AND e.current_condition = ?";
            $params[] = $filters['condition'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (e.code LIKE ? OR e.name LIKE ? OR e.location LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        // Group by batch_prefix AND condition (important!)
        $sql .= " GROUP BY SUBSTRING_INDEX(e.code, '-', 2), e.current_condition";
        $sql .= " ORDER BY recent_created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        // Post-processing to format the display code for batches
        foreach ($results as &$item) {
            if ($item['item_count'] > 1) {
                $item['is_batch'] = true;
                $endCodeParts = explode('-', $item['end_code']);
                if (count($endCodeParts) >= 3) {
                    $item['code'] = $item['display_code'] . ' s/d ' . $endCodeParts[2];
                } else {
                    $item['code'] = $item['display_code'] . ' s/d ' . $item['end_code'];
                }
            } else {
                $item['is_batch'] = false;
                $item['code'] = $item['display_code'];
            }
        }

        return $results;
    }

    /**
     * Get all equipment (raw list)
     */
    public function getAll($filters = [])
    {
        $sql = "SELECT e.*, c.name as category_name 
                FROM equipment e 
                LEFT JOIN categories c ON e.category_id = c.id 
                WHERE 1=1";
        $params = [];
        // ... (rest of getAll logic kept for compatibility/detail view)

        if (!empty($filters['category_id'])) {
            $sql .= " AND e.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['condition'])) {
            $sql .= " AND e.current_condition = ?";
            $params[] = $filters['condition'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (e.code LIKE ? OR e.name LIKE ? OR e.location LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY e.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get available equipment (GROUPED BY BATCH, with available stock)
     */
    public function getAvailable($filters = [])
    {
        $sql = "SELECT 
                    MIN(e.id) as id,
                    CASE 
                        WHEN COUNT(DISTINCT e.id) > 1 THEN SUBSTRING_INDEX(MIN(e.name), ' #', 1)
                        ELSE MIN(e.name) 
                    END as name,
                    MIN(e.category_id) as category_id,
                    MIN(c.name) as category_name,
                    MIN(e.location) as location,
                    SUM(e.stock) as stock,
                    e.current_condition,
                    MIN(e.image) as image,
                    MIN(e.description) as description,
                    MAX(e.created_at) as created_at,
                    COUNT(DISTINCT e.id) as item_count,
                    MIN(e.code) as display_code,
                    MAX(e.code) as end_code,
                    MIN(e.equipment_type) as equipment_type,
                    SUBSTRING_INDEX(MIN(e.code), '-', 2) as batch_prefix,
                    (SUM(e.stock) - COALESCE(SUM(CASE WHEN b.status IN ('approved', 'active') THEN b.quantity ELSE 0 END), 0)) as available_stock
                FROM equipment e
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN borrowings b ON b.equipment_id = e.id AND b.status IN ('approved', 'active')
                WHERE e.current_condition = 'baik' AND e.stock > 0";

        $params = [];

        if (!empty($filters['category_id'])) {
            $sql .= " AND e.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (e.code LIKE ? OR e.name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
        }

        // Group by batch_prefix AND condition
        $sql .= " GROUP BY SUBSTRING_INDEX(e.code, '-', 2), e.current_condition HAVING available_stock > 0";
        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        // Post-process to format code display
        foreach ($results as &$item) {
            if ($item['item_count'] > 1) {
                $item['is_batch'] = true;
                $endCodeParts = explode('-', $item['end_code']);
                if (count($endCodeParts) >= 3) {
                    $item['code'] = $item['display_code'] . ' s/d ' . $endCodeParts[2];
                } else {
                    $item['code'] = $item['display_code'] . ' s/d ' . $item['end_code'];
                }
            } else {
                $item['is_batch'] = false;
                $item['code'] = $item['display_code'];
            }
        }

        return $results;
    }

    /**
     * Get equipment by ID
     */
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT e.*, c.name as category_name FROM equipment e LEFT JOIN categories c ON e.category_id = c.id WHERE e.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get equipment by code
     */
    public function findByCode($code)
    {
        $stmt = $this->db->prepare("SELECT * FROM equipment WHERE code = ?");
        $stmt->execute([$code]);
        return $stmt->fetch();
    }

    /**
     * Create equipment
     */
    public function create($data)
    {
        try {
            $codeGenerator = new ItemCodeGenerator();

            // Auto-generate kode jika tidak disediakan atau kosong
            if (empty($data['code'])) {
                $generatedCode = $codeGenerator->generateItemCode(
                    $data['category_id'],
                    $data['name'] ?? null
                );

                if (!$generatedCode) {
                    return ['success' => false, 'message' => 'Gagal generate kode equipment'];
                }

                $data['code'] = $generatedCode;
            } else {
                // Jika kode manual disediakan, validasi dulu
                $validation = $codeGenerator->validateManualCode($data['code']);

                if (!$validation['success']) {
                    return $validation;
                }
            }

            // Begin transaction
            $this->db->beginTransaction();

            try {
                $sql = "INSERT INTO equipment (code, name, category_id, room_id, location, stock, tracking_type, current_condition, description, image, equipment_type, consumable_type) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($sql);

                $stock = $data['stock'] ?? 1;
                $trackingType = $data['tracking_type'] ?? 'batch'; // Default batch jika tidak disebutkan

                $stmt->execute([
                    $data['code'],
                    $data['name'],
                    $data['category_id'],
                    $data['room_id'] ?? null,
                    $data['location'],
                    $stock,
                    $trackingType,
                    $data['current_condition'] ?? CONDITION_GOOD,
                    $data['description'] ?? null,
                    $data['image'] ?? null,
                    $data['equipment_type'] ?? 'asset',
                    $data['consumable_type'] ?? null
                ]);

                $equipmentId = $this->db->lastInsertId();

                // FIXED: Jika tracking_type = 'individual', buat units di equipment_units
                if ($trackingType === 'individual' && $stock > 0) {
                    $unitSql = "INSERT INTO equipment_units (equipment_id, unit_number, current_condition, status, notes, created_at, updated_at) 
                                VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
                    $unitStmt = $this->db->prepare($unitSql);

                    $condition = $data['current_condition'] ?? 'baik';
                    $location = $data['location'] ?? '';

                    for ($i = 1; $i <= $stock; $i++) {
                        $unitStmt->execute([
                            $equipmentId,
                            $i,  // unit_number: 1, 2, 3, ...
                            $condition,
                            'available',  // status default
                            "Unit #$i - $location"  // notes
                        ]);
                    }
                }

                // Commit transaction
                $this->db->commit();

                // Log activity
                logActivity(getCurrentUserId(), 'CREATE_EQUIPMENT', 'Membuat equipment: ' . $data['name'] . ' dengan kode: ' . $data['code'] . ($trackingType === 'individual' ? " ($stock units)" : ''));

                return [
                    'success' => true,
                    'message' => 'Equipment berhasil dibuat dengan kode: ' . $data['code'] . ($trackingType === 'individual' ? " ($stock units created)" : ''),
                    'id' => $equipmentId,
                    'code' => $data['code'],
                    'units_created' => ($trackingType === 'individual' ? $stock : 0)
                ];

            } catch (Exception $e) {
                $this->db->rollBack();
                throw $e;
            }

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal membuat equipment: ' . $e->getMessage()];
        }
    }

    /**
     * Update equipment
     */
    public function update($id, $data)
    {
        try {
            // Check if code is taken by another equipment
            $existingEquipment = $this->findByCode($data['code']);
            if ($existingEquipment && $existingEquipment['id'] != $id) {
                return ['success' => false, 'message' => 'Kode alat sudah digunakan'];
            }

            $sql = "UPDATE equipment SET code = ?, name = ?, category_id = ?, room_id = ?, location = ?, stock = ?, current_condition = ?, description = ?, equipment_type = ?, consumable_type = ?";
            $params = [
                $data['code'],
                $data['name'],
                $data['category_id'],
                $data['room_id'] ?? null,
                $data['location'],
                $data['stock'],
                $data['current_condition'],
                $data['description'] ?? null,
                $data['equipment_type'] ?? 'asset',
                $data['consumable_type'] ?? null
            ];

            // Update image if provided
            if (isset($data['image'])) {
                $sql .= ", image = ?";
                $params[] = $data['image'];
            }

            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            // Log activity
            logActivity(getCurrentUserId(), 'UPDATE_EQUIPMENT', 'Mengupdate equipment: ' . $data['name']);

            return ['success' => true, 'message' => 'Equipment berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate equipment: ' . $e->getMessage()];
        }
    }

    /**
     * Delete equipment
     */
    public function delete($id)
    {
        try {
            $equipment = $this->findById($id);

            if (!$equipment) {
                return ['success' => false, 'message' => 'Equipment tidak ditemukan'];
            }

            // Check if equipment has ANY borrowings (active or history)
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM borrowings WHERE equipment_id = ?");
            $stmt->execute([$id]);
            $totalBorrowings = $stmt->fetchColumn();

            if ($totalBorrowings > 0) {
                // Check active borrowings
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM borrowings WHERE equipment_id = ? AND status IN ('pending', 'approved', 'active')");
                $stmt->execute([$id]);
                $activeBorrowings = $stmt->fetchColumn();

                if ($activeBorrowings > 0) {
                    return [
                        'success' => false,
                        'message' => "Equipment tidak dapat dihapus karena masih ada {$activeBorrowings} peminjaman aktif. Selesaikan peminjaman terlebih dahulu atau ubah status equipment menjadi 'hilang'."
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => "Equipment tidak dapat dihapus karena memiliki riwayat peminjaman ({$totalBorrowings} transaksi). Untuk keamanan data, equipment dengan riwayat tidak dapat dihapus. Anda bisa mengubah status menjadi 'hilang' atau 'rusak_berat' sebagai gantinya."
                    ];
                }
            }

            // Delete image if exists
            if (!empty($equipment['image'])) {
                deleteFile($equipment['image']);
            }

            $stmt = $this->db->prepare("DELETE FROM equipment WHERE id = ?");
            $stmt->execute([$id]);

            // Log activity
            logActivity(getCurrentUserId(), 'DELETE_EQUIPMENT', 'Menghapus equipment: ' . $equipment['name'] . ' (' . $equipment['code'] . ')');

            return ['success' => true, 'message' => 'Equipment berhasil dihapus'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menghapus equipment: Equipment memiliki data terkait yang tidak dapat dihapus. Ubah status equipment menjadi "hilang" atau "rusak_berat" sebagai gantinya.'];
        }
    }

    /**
     * Update stock
     */
    public function updateStock($id, $quantity, $operation = 'add')
    {
        try {
            $equipment = $this->findById($id);

            if (!$equipment) {
                return ['success' => false, 'message' => 'Equipment tidak ditemukan'];
            }

            $newStock = $operation === 'add'
                ? $equipment['stock'] + $quantity
                : $equipment['stock'] - $quantity;

            if ($newStock < 0) {
                return ['success' => false, 'message' => 'Stok tidak mencukupi'];
            }

            $stmt = $this->db->prepare("UPDATE equipment SET stock = ? WHERE id = ?");
            $stmt->execute([$newStock, $id]);

            return ['success' => true, 'stock' => $newStock];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate stok: ' . $e->getMessage()];
        }
    }

    /**
     * Update condition
     */
    public function updateCondition($id, $condition, $description = null, $recordedBy = null)
    {
        try {
            $equipment = $this->findById($id);

            if (!$equipment) {
                return ['success' => false, 'message' => 'Equipment tidak ditemukan'];
            }

            $previousCondition = $equipment['current_condition'];

            // Update equipment condition
            $stmt = $this->db->prepare("UPDATE equipment SET current_condition = ? WHERE id = ?");
            $stmt->execute([$condition, $id]);

            // Record condition history
            $stmt = $this->db->prepare("INSERT INTO condition_history (equipment_id, previous_condition, new_condition, description, recorded_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $id,
                $previousCondition,
                $condition,
                $description,
                $recordedBy ?? getCurrentUserId()
            ]);

            // [AUTO-MAINTENANCE] Jika status maintenance/rusak, buat tiket maintenance otomatis
            if (in_array($condition, ['maintenance', 'rusak_berat'])) {
                require_once __DIR__ . '/Maintenance.php';
                $maintenanceModel = new Maintenance();

                // Buat log maintenance baru (Corrective)
                $maintenanceModel->createLog([
                    'equipment_id' => $id,
                    'start_date' => date('Y-m-d'),
                    'maintenance_type' => 'corrective',
                    'description' => $description ?? "Kondisi berubah menjadi $condition. Memerlukan perbaikan.",
                    'status' => 'scheduled', // Masuk antrian jadwal
                    'created_by' => $recordedBy ?? getCurrentUserId()
                ]);
            }

            return ['success' => true, 'message' => 'Kondisi equipment berhasil diupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengupdate kondisi: ' . $e->getMessage()];
        }
    }

    /**
     * Check availability for borrowing (handles BATCH equipment properly)
     */
    public function checkAvailability($equipmentId, $quantity, $startDate, $endDate, $excludeBorrowingId = null)
    {
        // First, get the equipment to determine if it's part of a batch
        $equipment = $this->findById($equipmentId);
        if (!$equipment) {
            return [
                'available' => false,
                'available_stock' => 0,
                'requested_quantity' => $quantity
            ];
        }

        // Get batch prefix
        $batchPrefix = implode('-', array_slice(explode('-', $equipment['code']), 0, 2));

        // Get total stock for this batch
        $sqlTotalStock = "SELECT SUM(stock) as total_stock 
                          FROM equipment 
                          WHERE SUBSTRING_INDEX(code, '-', 2) = ?";
        $stmtStock = $this->db->prepare($sqlTotalStock);
        $stmtStock->execute([$batchPrefix]);
        $totalStock = $stmtStock->fetch()['total_stock'];

        // Get borrowed quantity for this batch (ALL items with same batch prefix)
        $sql = "SELECT COALESCE(SUM(b.quantity), 0) as borrowed_quantity
                FROM borrowings b
                JOIN equipment e ON b.equipment_id = e.id
                WHERE SUBSTRING_INDEX(e.code, '-', 2) = ?
                AND b.status IN (?, ?)
                AND (
                    (b.borrow_date <= ? AND b.estimated_return_date >= ?)
                    OR (b.borrow_date <= ? AND b.estimated_return_date >= ?)
                    OR (b.borrow_date >= ? AND b.estimated_return_date <= ?)
                )";

        $params = [
            $batchPrefix,
            STATUS_APPROVED,
            STATUS_ACTIVE,
            $endDate,
            $startDate,
            $startDate,
            $endDate,
            $startDate,
            $endDate
        ];

        if ($excludeBorrowingId) {
            $sql .= " AND b.id != ?";
            $params[] = $excludeBorrowingId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        $availableStock = $totalStock - $result['borrowed_quantity'];

        return [
            'available' => $availableStock >= $quantity,
            'available_stock' => $availableStock,
            'requested_quantity' => $quantity
        ];
    }

    /**
     * Get equipment statistics
     */
    public function getStatistics()
    {
        $stats = [];

        // Total equipment
        $stmt = $this->db->query("SELECT COUNT(*) FROM equipment");
        $stats['total'] = $stmt->fetchColumn();

        // By condition
        $stmt = $this->db->query("SELECT current_condition, COUNT(*) as count FROM equipment GROUP BY current_condition");
        $stats['by_condition'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Total stock
        $stmt = $this->db->query("SELECT SUM(stock) FROM equipment");
        $stats['total_stock'] = $stmt->fetchColumn();

        return $stats;
    }

    /**
     * Create multiple equipment items (batch insert)
     * Untuk kasus: Beli 40 kursi sekaligus
     * 
     * @param array $data Data equipment (tanpa code)
     * @param int $quantity Jumlah item yang akan dibuat
     * @return array Result dengan success dan detail
     */
    public function createBatch($data, $quantity)
    {
        try {
            $codeGenerator = new ItemCodeGenerator();

            // Generate batch codes
            $result = $codeGenerator->generateBatchCodes(
                $data['category_id'],
                $data['name'],
                $quantity
            );

            if (!$result['success']) {
                return $result;
            }

            $codes = $result['codes'];
            $createdItems = [];

            // Begin transaction
            $this->db->beginTransaction();

            try {
                foreach ($codes as $index => $code) {
                    $itemData = [
                        'code' => $code,
                        'name' => $data['name'] . ' #' . ($index + 1),
                        'category_id' => $data['category_id'],
                        'room_id' => $data['room_id'] ?? null,
                        'location' => $data['location'],
                        'stock' => 1,  // 1 item per kode
                        'current_condition' => $data['current_condition'] ?? CONDITION_GOOD,
                        'description' => $data['description'] ?? null,
                        'image' => $data['image'] ?? null
                    ];

                    $sql = "INSERT INTO equipment (code, name, category_id, room_id, location, stock, current_condition, description, image, equipment_type, consumable_type) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $this->db->prepare($sql);

                    $stmt->execute([
                        $itemData['code'],
                        $itemData['name'],
                        $itemData['category_id'],
                        $itemData['room_id'],
                        $itemData['location'],
                        $itemData['stock'],
                        $itemData['current_condition'],
                        $itemData['description'],
                        $itemData['image'],
                        $data['equipment_type'] ?? 'asset',
                        $data['consumable_type'] ?? null
                    ]);

                    $createdItems[] = [
                        'id' => $this->db->lastInsertId(),
                        'code' => $code,
                        'name' => $itemData['name']
                    ];
                }

                // Commit transaction
                $this->db->commit();

                // Log activity
                logActivity(
                    getCurrentUserId(),
                    'CREATE_BATCH_EQUIPMENT',
                    "Membuat {$quantity} equipment: {$data['name']} dengan kode {$codes[0]} s/d {$codes[count($codes) - 1]}"
                );

                return [
                    'success' => true,
                    'message' => "Berhasil membuat {$quantity} equipment dengan kode {$codes[0]} s/d {$codes[count($codes) - 1]}",
                    'items' => $createdItems,
                    'codes' => $codes
                ];

            } catch (Exception $e) {
                // Rollback on error
                $this->db->rollBack();
                throw $e;
            }

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal membuat batch equipment: ' . $e->getMessage()];
        }
    }
}
