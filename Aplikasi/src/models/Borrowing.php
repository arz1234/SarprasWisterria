<?php
/**
 * Borrowing Model
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/Equipment.php';
require_once __DIR__ . '/../helpers/MailHelper.php';

class Borrowing
{
    private $db;
    private $equipmentModel;

    public function __construct()
    {
        $this->db = getDB();
        $this->equipmentModel = new Equipment();
    }

    /**
     * Get all borrowings
     */
    public function getAll($filters = [])
    {
        $sql = "SELECT b.*, u.full_name as borrower_name, u.email as borrower_email, e.name as equipment_name, e.code as equipment_code, 
                c.name as category_name, approver.full_name as approver_name
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                JOIN equipment e ON b.equipment_id = e.id
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users approver ON b.approved_by = approver.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND b.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['user_id'])) {
            $sql .= " AND b.user_id = ?";
            $params[] = $filters['user_id'];
        }

        if (!empty($filters['equipment_id'])) {
            $sql .= " AND b.equipment_id = ?";
            $params[] = $filters['equipment_id'];
        }

        $sql .= " ORDER BY b.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get borrowing by ID
     * Supports both single and multi-item borrowing
     */
    public function findById($id)
    {
        // Get main borrowing data
        $sql = "SELECT b.*, u.full_name as borrower_name, u.email as borrower_email,
                approver.full_name as approver_name
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                LEFT JOIN users approver ON b.approved_by = approver.id
                WHERE b.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $borrowing = $stmt->fetch();

        if (!$borrowing) {
            return null;
        }

        // Check if multi-item
        if ($borrowing['is_multi_item'] == 1) {
            // Get items from borrowing_items table
            $itemsStmt = $this->db->prepare("
                SELECT bi.*, e.name as equipment_name, e.code as equipment_code, 
                       c.name as category_name
                FROM borrowing_items bi
                JOIN equipment e ON bi.equipment_item_id = e.id
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE bi.borrowing_id = ?
            ");
            $itemsStmt->execute([$id]);
            $borrowing['items'] = $itemsStmt->fetchAll();
            $borrowing['is_multi_item_display'] = true;

            // Create summary for display
            $itemNames = array_column($borrowing['items'], 'equipment_name');
            $borrowing['equipment_name'] = count($itemNames) . ' Barang: ' . implode(', ', array_slice($itemNames, 0, 3)) . (count($itemNames) > 3 ? '...' : '');
            $borrowing['equipment_code'] = 'MULTI-' . $id;
        } else {
            // Single item - get equipment data
            $equipmentStmt = $this->db->prepare("
                SELECT e.name, e.code, c.name as category_name
                FROM equipment e
                LEFT JOIN categories c ON e.category_id = c.id
                WHERE e.id = ?
            ");
            $equipmentStmt->execute([$borrowing['equipment_id']]);
            $equipmentData = $equipmentStmt->fetch();

            if ($equipmentData) {
                $borrowing['equipment_name'] = $equipmentData['name'];
                $borrowing['equipment_code'] = $equipmentData['code'];
                $borrowing['category_name'] = $equipmentData['category_name'];
            }
            $borrowing['is_multi_item_display'] = false;

            // Check if this borrowing has selected units
            $unitsStmt = $this->db->prepare("
                SELECT equipment_unit_id
                FROM borrowing_unit_items
                WHERE borrowing_id = ?
            ");
            $unitsStmt->execute([$id]);
            $borrowing['unit_items'] = $unitsStmt->fetchAll();
        }

        return $borrowing;
    }

    /**
     * Get borrowings by user
     * Enhanced to include borrowed units details and group multi-item borrowings
     */
    public function getByUser($userId)
    {
        // First, get all borrowings for the user
        $sql = "SELECT b.*, u.full_name as borrower_name, u.email as borrower_email, e.name as equipment_name, e.code as equipment_code, 
                c.name as category_name, approver.full_name as approver_name
                FROM borrowings b
                JOIN users u ON b.user_id = u.id
                LEFT JOIN equipment e ON b.equipment_id = e.id
                LEFT JOIN categories c ON e.category_id = c.id
                LEFT JOIN users approver ON b.approved_by = approver.id
                WHERE b.user_id = ? AND b.parent_borrowing_id IS NULL
                ORDER BY b.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        $borrowings = $stmt->fetchAll();

        // For each borrowing, fetch the units and check if it's multi-item
        foreach ($borrowings as &$borrowing) {
            // Check if this is a multi-item parent borrowing
            if ($borrowing['is_multi_item'] == 1) {
                // Get child items
                $childStmt = $this->db->prepare("
                    SELECT b.*, e.name as equipment_name, e.code as equipment_code
                    FROM borrowings b
                    JOIN equipment e ON b.equipment_id = e.id
                    WHERE b.parent_borrowing_id = ?
                    ORDER BY b.id ASC
                ");
                $childStmt->execute([$borrowing['id']]);
                $borrowing['child_items'] = $childStmt->fetchAll();

                // For each child item, fetch its units
                foreach ($borrowing['child_items'] as &$child) {
                    $unitsStmt = $this->db->prepare("
                        SELECT 
                            bui.id,
                            bui.equipment_unit_id,
                            eu.unit_number,
                            eu.current_condition,
                            eu.notes
                        FROM borrowing_unit_items bui
                        LEFT JOIN equipment_units eu ON bui.equipment_unit_id = eu.id
                        WHERE bui.borrowing_id = ?
                        ORDER BY eu.unit_number ASC
                    ");
                    $unitsStmt->execute([$child['id']]);
                    $child['units'] = $unitsStmt->fetchAll();
                }

                // Set display info for parent
                $itemCount = count($borrowing['child_items']);
                $itemNames = array_column($borrowing['child_items'], 'equipment_name');
                $borrowing['equipment_name'] = "Multi-Item ($itemCount Barang)";
                $borrowing['equipment_code'] = 'MULTI-' . $borrowing['id'];
                $borrowing['quantity'] = $itemCount;
                $borrowing['is_multi_display'] = true;
            } else {
                // Single item - fetch units
                $stmt = $this->db->prepare("
                    SELECT 
                        bui.id,
                        bui.equipment_unit_id,
                        eu.unit_number,
                        eu.current_condition,
                        eu.notes,
                        e.name as equipment_name,
                        e.code as equipment_code
                    FROM borrowing_unit_items bui
                    LEFT JOIN equipment_units eu ON bui.equipment_unit_id = eu.id
                    LEFT JOIN equipment e ON eu.equipment_id = e.id
                    WHERE bui.borrowing_id = ?
                    ORDER BY eu.unit_number ASC
                ");
                $stmt->execute([$borrowing['id']]);
                $borrowing['units'] = $stmt->fetchAll();
                $borrowing['is_multi_display'] = false;
            }
        }

        return $borrowings;
    }

    /**
     * Get active borrowings
     */
    public function getActive()
    {
        return $this->getAll(['status' => STATUS_ACTIVE]);
    }

    /**
     * Get pending borrowings
     */
    public function getPending()
    {
        return $this->getAll(['status' => STATUS_PENDING]);
    }

    /**
     * Get borrowings by status
     */
    public function getByStatus($status)
    {
        return $this->getAll(['status' => $status]);
    }

    /**
     * Create borrowing request
     * Supports both quantity-based and per-unit selection
     */
    public function create($data)
    {
        try {
            // Validate dates
            $borrowDate = $data['borrow_date'];
            $returnDate = $data['estimated_return_date'];
            $today = date('Y-m-d');

            // Check if borrow date is in the past (before today)
            if (strtotime($borrowDate) < strtotime($today)) {
                return ['success' => false, 'message' => 'Tanggal peminjaman tidak boleh sebelum hari ini. Pilih hari ini atau tanggal yang akan datang.'];
            }

            if (strtotime($returnDate) < strtotime($borrowDate)) {
                return ['success' => false, 'message' => 'Tanggal kembali harus setelah tanggal pinjam'];
            }

            // Handle per-unit selection
            $selectedUnits = null;
            if (isset($data['selected_units']) && !empty($data['selected_units'])) {
                $selectedUnits = is_string($data['selected_units'])
                    ? json_decode($data['selected_units'], true)
                    : $data['selected_units'];

                // Set quantity based on selected units
                $data['quantity'] = count($selectedUnits);

                // Validate all units are available
                foreach ($selectedUnits as $unitId) {
                    $checkUnit = $this->db->prepare("SELECT status FROM equipment_units WHERE id = ?");
                    $checkUnit->execute([$unitId]);
                    $unit = $checkUnit->fetch(PDO::FETCH_ASSOC);

                    if (!$unit || $unit['status'] !== 'available') {
                        return ['success' => false, 'message' => "Unit #$unitId tidak tersedia untuk dipinjam"];
                    }
                }
            } else {
                // Traditional quantity-based borrowing
                // Check equipment availability (double booking prevention)
                $availability = $this->equipmentModel->checkAvailability(
                    $data['equipment_id'],
                    $data['quantity'],
                    $borrowDate,
                    $returnDate
                );

                if (!$availability['available']) {
                    return ['success' => false, 'message' => 'Stok tidak mencukupi. Tersedia: ' . $availability['available_stock'] . ', Diminta: ' . $data['quantity']];
                }
            }

            // Create borrowing record
            $sql = "INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, estimated_return_date, purpose, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                $data['user_id'] ?? getCurrentUserId(),
                $data['equipment_id'],
                $data['quantity'],
                $borrowDate,
                $returnDate,
                $data['purpose'],
                STATUS_PENDING
            ]);

            $borrowingId = $this->db->lastInsertId();

            // If units were selected, create unit item records
            if ($selectedUnits && !empty($selectedUnits)) {
                $insertUnitItem = $this->db->prepare("
                    INSERT INTO borrowing_unit_items (borrowing_id, equipment_unit_id, created_at)
                    VALUES (?, ?, NOW())
                ");

                foreach ($selectedUnits as $unitId) {
                    $insertUnitItem->execute([$borrowingId, $unitId]);
                }
            }

            // Log activity
            $equipment = $this->equipmentModel->findById($data['equipment_id']);
            logActivity(getCurrentUserId(), 'SUBMIT_BORROWING', 'Mengajukan peminjaman: ' . $equipment['name']);

            return ['success' => true, 'message' => 'Peminjaman berhasil diajukan', 'id' => $borrowingId];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal mengajukan peminjaman: ' . $e->getMessage()];
        }
    }

    /**
     * Create multi-item borrowing request
     * Supports borrowing multiple equipment in one transaction
     * 
     * @param array $data = [
     *     'user_id' => int,
     *     'items' => [
     *         ['equipment_id' => int, 'quantity' => int],
     *         ...
     *     ],
     *     'borrow_date' => string,
     *     'estimated_return_date' => string,
     *     'purpose' => string
     * ]
     * @return array Result with success status and message
     */
    public function createMultiple($data)
    {
        try {
            $this->db->beginTransaction();

            $userId = $data['user_id'] ?? getCurrentUserId();
            $borrowDate = $data['borrow_date'];
            $returnDate = $data['estimated_return_date'];
            $today = date('Y-m-d');

            // Validate dates
            if (strtotime($borrowDate) < strtotime($today)) {
                return ['success' => false, 'message' => 'Tanggal peminjaman tidak boleh sebelum hari ini'];
            }

            if (strtotime($returnDate) < strtotime($borrowDate)) {
                return ['success' => false, 'message' => 'Tanggal kembali harus setelah tanggal pinjam'];
            }

            // Get user role for validation
            $userStmt = $this->db->prepare("SELECT role FROM users WHERE id = ?");
            $userStmt->execute([$userId]);
            $userRole = $userStmt->fetchColumn();

            // Validate items array
            if (empty($data['items']) || !is_array($data['items'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Pilih minimal 1 barang untuk dipinjam'];
            }

            // Create main borrowing record
            $sql = "INSERT INTO borrowings (user_id, borrow_date, estimated_return_date, purpose, status, is_multi_item) 
                    VALUES (?, ?, ?, ?, ?, 1)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $userId,
                $borrowDate,
                $returnDate,
                $data['purpose'],
                STATUS_PENDING
            ]);

            $borrowingId = $this->db->lastInsertId();

            // Insert each item
            $itemNames = [];
            foreach ($data['items'] as $item) {
                $equipmentId = $item['equipment_id'];
                $quantity = $item['quantity'] ?? 1;

                // Get equipment details
                $equipment = $this->equipmentModel->findById($equipmentId);

                if (!$equipment) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Equipment ID ' . $equipmentId . ' tidak ditemukan'];
                }

                // ROLE-BASED VALIDATION: Siswa hanya bisa pinjam aset, tidak bisa consumable
                if ($userRole === 'student' && isset($equipment['type']) && $equipment['type'] === 'consumable') {
                    $this->db->rollBack();
                    return [
                        'success' => false,
                        'message' => 'Siswa hanya dapat meminjam aset. Barang consumable (' . $equipment['name'] . ') hanya untuk guru/staff'
                    ];
                }

                // Check availability
                $availability = $this->equipmentModel->checkAvailability(
                    $equipmentId,
                    $quantity,
                    $borrowDate,
                    $returnDate
                );

                if (!$availability['available']) {
                    $this->db->rollBack();
                    return [
                        'success' => false,
                        'message' => 'Stok ' . $equipment['name'] . ' tidak mencukupi. Tersedia: ' . $availability['available_stock'] . ', Diminta: ' . $quantity
                    ];
                }

                // NEW: For multi-item, create a borrowing record for EACH item
                // This aligns with the single-item borrowing structure
                $sqlBorrowItem = "INSERT INTO borrowings (user_id, equipment_id, quantity, borrow_date, estimated_return_date, purpose, status, parent_borrowing_id) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmtBorrowItem = $this->db->prepare($sqlBorrowItem);
                $stmtBorrowItem->execute([
                    $userId,
                    $equipmentId,
                    $quantity,
                    $borrowDate,
                    $returnDate,
                    $data['purpose'],
                    STATUS_PENDING,
                    $borrowingId  // Link to parent multi-item borrowing
                ]);

                $itemBorrowingId = $this->db->lastInsertId();

                // If this equipment has individual tracking, get available units
                if ($equipment['tracking_type'] === 'individual') {
                    // Get available units for this equipment
                    $unitStmt = $this->db->prepare("
                    SELECT id FROM equipment_units 
                    WHERE equipment_id = ? AND status = 'available' 
                    ORDER BY unit_number ASC 
                    LIMIT ?
                ");
                    $unitStmt->execute([$equipmentId, $quantity]);
                    $availableUnits = $unitStmt->fetchAll(PDO::FETCH_COLUMN);

                    // Create borrowing_unit_items for each unit
                    $insertUnitItem = $this->db->prepare("
                    INSERT INTO borrowing_unit_items (borrowing_id, equipment_unit_id, created_at)
                    VALUES (?, ?, NOW())
                ");

                    foreach ($availableUnits as $unitId) {
                        $insertUnitItem->execute([$itemBorrowingId, $unitId]);
                    }
                }

                $itemNames[] = $equipment['name'] . ' (x' . $quantity . ')';
            }

            $this->db->commit();

            // Log activity
            $itemsText = implode(', ', $itemNames);
            logActivity($userId, 'SUBMIT_BORROWING', 'Mengajukan peminjaman multi-item: ' . $itemsText);

            return [
                'success' => true,
                'message' => 'Pengajuan peminjaman ' . count($data['items']) . ' barang berhasil dikirim',
                'id' => $borrowingId
            ];

        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal mengajukan peminjaman: ' . $e->getMessage()];
        }
    }

    /**
     * Approve borrowing (Stock tracked via borrowings, not physical reduction)
     */
    public function approve($id, $notes = null)
    {
        try {
            $this->db->beginTransaction();

            $borrowing = $this->findById($id);

            if (!$borrowing) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Peminjaman tidak ditemukan'];
            }

            if ($borrowing['status'] !== STATUS_PENDING) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Peminjaman sudah diproses'];
            }

            // Check if borrowing has selected units
            $hasSelectedUnits = isset($borrowing['unit_items']) && !empty($borrowing['unit_items']);

            if (!$hasSelectedUnits) {
                // Traditional borrowing - check availability
                $availability = $this->equipmentModel->checkAvailability(
                    $borrowing['equipment_id'],
                    $borrowing['quantity'],
                    $borrowing['borrow_date'],
                    $borrowing['estimated_return_date'],
                    $id
                );

                if (!$availability['available']) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Stok tidak mencukupi. Tersedia: ' . $availability['available_stock']];
                }
            } else {
                // Per-unit borrowing - verify units are still available
                foreach ($borrowing['unit_items'] as $item) {
                    $checkUnit = $this->db->prepare("SELECT status FROM equipment_units WHERE id = ?");
                    $checkUnit->execute([$item['equipment_unit_id']]);
                    $unit = $checkUnit->fetch(PDO::FETCH_ASSOC);

                    if (!$unit || $unit['status'] !== 'available') {
                        $this->db->rollBack();
                        return ['success' => false, 'message' => 'Unit sudah tidak tersedia'];
                    }
                }
            }

            // Update borrowing status
            $sql = "UPDATE borrowings SET status = ?, approved_by = ?, approved_at = NOW(), notes = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([STATUS_APPROVED, getCurrentUserId(), $notes, $id]);

            // Update to active if borrow date is today or past
            if (strtotime($borrowing['borrow_date']) <= time()) {
                $stmt = $this->db->prepare("UPDATE borrowings SET status = ? WHERE id = ?");
                $stmt->execute([STATUS_ACTIVE, $id]);
            }

            // Update equipment_units status if this is per-unit borrowing
            if ($hasSelectedUnits) {
                $updateUnitStatus = $this->db->prepare("
                    UPDATE equipment_units 
                    SET status = 'borrowed', updated_at = NOW() 
                    WHERE id = ?
                ");

                foreach ($borrowing['unit_items'] as $item) {
                    $updateUnitStatus->execute([$item['equipment_unit_id']]);
                }
            }

            $this->db->commit();

            // Log activity
            logActivity(getCurrentUserId(), 'APPROVE_BORROWING', 'Menyetujui peminjaman ID: ' . $id . ' (' . $borrowing['quantity'] . ' unit)');

            // SEND EMAIL NOTIFICATION (Replaces Telegram)
            if (!empty($borrowing['borrower_email'])) {
                $subject = "Peminjaman Disetujui (Menunggu Pengambilan): " . $borrowing['equipment_name'];
                $message = "<p>Halo <strong>" . htmlspecialchars($borrowing['borrower_name']) . "</strong>,</p>";
                $message .= "<p>Permintaan peminjaman Anda telah <strong>DISETUJUI</strong> dan siap diambil.</p>";
                $message .= "<ul>
                    <li><strong>Alat:</strong> " . htmlspecialchars($borrowing['equipment_name']) . " (" . $borrowing['equipment_code'] . ")</li>
                    <li><strong>Jumlah:</strong> " . $borrowing['quantity'] . " Unit</li>
                    <li><strong>Tanggal Pinjam:</strong> " . date('d M Y', strtotime($borrowing['borrow_date'])) . "</li>
                    <li><strong>Disetujui Oleh:</strong> " . htmlspecialchars(getRoleLabel($_SESSION['role'] ?? 'Admin')) . "</li>
                    <li><strong>Catatan:</strong> " . htmlspecialchars($notes ?? '-') . "</li>
                </ul>";
                $message .= "<p>Silakan datang ke ruang sarpras untuk proses Serah Terima dan Cek Fisik Barang.</p>";

                MailHelper::send($borrowing['borrower_email'], $subject, $message);
            }

            // Generate QR Code and receipt URL for UKK 2026 TIER 1 compliance
            require_once __DIR__ . '/../helpers/QRCodeGenerator.php';
            $qrGenerator = new QRCodeGenerator();

            $qrUrl = $qrGenerator->generateEquipmentQR($id, ['type' => 'borrowing']);
            $receiptUrl = '/admin/print_receipt.php?id=' . $id;

            return [
                'success' => true,
                'message' => 'Peminjaman berhasil disetujui. Lanjutkan dengan Proses Serah Terima (Handover) saat pengambilan.',
                'qr_code' => $qrUrl,
                'receipt_url' => $receiptUrl,
                'borrowing_id' => $id
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal menyetujui peminjaman: ' . $e->getMessage()];
        }
    }

    /**
     * Handover Equipment (Pre-Borrow Check) - Activates the borrowing
     */
    public function handover($id, $data)
    {
        try {
            $this->db->beginTransaction();

            $borrowing = $this->findById($id);

            // Status check: Must be APPROVED to be HANDED OVER
            if ($borrowing['status'] !== STATUS_APPROVED) {
                // Fallback if it was somehow already active but missing checks, allow update? No. strict.
                if ($borrowing['status'] === STATUS_ACTIVE) {
                    $this->db->rollBack();
                    return ['success' => false, 'message' => 'Barang sudah berstatus aktif (sudah diserahkan).'];
                }
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Status peminjaman harus Approved sebelum diserahkan.'];
            }

            // Update Handover Info and Activate
            $updateSql = "UPDATE borrowings 
                          SET status = ?, 
                              handover_notes = ?, 
                              handover_photo = ? 
                          WHERE id = ?";

            $stmt = $this->db->prepare($updateSql);
            $stmt->execute([
                STATUS_ACTIVE,
                $data['notes'],
                $data['photo_path'],
                $id
            ]);

            // Update equipment_units status if this is per-unit borrowing
            // Assuming approval already marked them as 'borrowed' or we do it here?
            // Existing logic did it in approve. If approve didn't set active, did it set equipment unit?
            // The previous approve code did set equipment_units to 'borrowed'. So we are good.

            $this->db->commit();

            logActivity(getCurrentUserId(), 'HANDOVER_BORROWING', 'Serah terima barang ID: ' . $id);

            return ['success' => true, 'message' => 'Serah terima berhasil. Peminjaman AKTIF.'];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal serah terima: ' . $e->getMessage()];
        }
    }

    /**
     * Verify Return (Post-Borrow Check) - Completes the borrowing
     */
    public function verifyReturn($id, $data)
    {
        try {
            $this->db->beginTransaction();

            $borrowing = $this->findById($id);

            if (!in_array($borrowing['status'], [STATUS_ACTIVE, 'overdue'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Status peminjaman tidak valid untuk pengembalian.'];
            }

            // Update Return Info and Complete
            $updateSql = "UPDATE borrowings 
                          SET status = ?, 
                              actual_return_date = NOW(),
                              return_notes = ?, 
                              return_photo = ?,
                              damage_assessment = ?
                          WHERE id = ?";

            $stmt = $this->db->prepare($updateSql);
            $stmt->execute([
                STATUS_RETURNED,
                $data['notes'],
                $data['photo_path'],
                $data['damage_assessment'],
                $id
            ]);

            // Restore Stock / Update Unit Status
            // Logic derived from original returnItem (omitted here as I am creating new method)
            // Need to handle stock increase and unit availability

            // 1. Check if multi-unit (individual tracking)
            if (isset($borrowing['unit_items']) && !empty($borrowing['unit_items'])) {
                $updateUnit = $this->db->prepare("UPDATE equipment_units SET status = 'available', updated_at = NOW() WHERE id = ?");
                foreach ($borrowing['unit_items'] as $item) {
                    $updateUnit->execute([$item['equipment_unit_id']]);
                }
            } else {
                // 2. Traditional stock - no action needed on equipment table stock count 
                // because 'stock' column usually tracks TOTAL assets, not handleable availability. 
                // Availability is calculated via (Total - Active Borrowings). 
                // Since we set status to RETURNED, the availability formula auto-updates.
            }

            $this->db->commit();

            logActivity(getCurrentUserId(), 'RETURN_BORROWING', 'Verifikasi pengembalian ID: ' . $id);

            return ['success' => true, 'message' => 'Pengembalian berhasil diverifikasi.'];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal verifikasi pengembalian: ' . $e->getMessage()];
        }
    }

    /**
     * Reject borrowing
     */
    public function reject($id, $reason)
    {
        try {
            $borrowing = $this->findById($id);

            if (!$borrowing) {
                return ['success' => false, 'message' => 'Peminjaman tidak ditemukan'];
            }

            if ($borrowing['status'] !== STATUS_PENDING) {
                return ['success' => false, 'message' => 'Peminjaman sudah diproses'];
            }

            $sql = "UPDATE borrowings SET status = ?, approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([STATUS_REJECTED, getCurrentUserId(), $reason, $id]);

            // Log activity
            logActivity(getCurrentUserId(), 'REJECT_BORROWING', 'Menolak peminjaman ID: ' . $id);

            // SEND EMAIL NOTIFICATION (Replaces Telegram)
            if (!empty($borrowing['borrower_email'])) {
                $subject = "Peminjaman Ditolak: " . $borrowing['equipment_name'];
                $message = "<p>Halo <strong>" . htmlspecialchars($borrowing['borrower_name']) . "</strong>,</p>";
                $message .= "<p>Mohon maaf, permintaan peminjaman Anda telah <strong>DITOLAK</strong>.</p>";
                $message .= "<ul>
                    <li><strong>Alat:</strong> " . htmlspecialchars($borrowing['equipment_name']) . "</li>
                    <li><strong>Tanggal Pinjam:</strong> " . date('d M Y', strtotime($borrowing['borrow_date'])) . "</li>
                    <li><strong>Alasan Penolakan:</strong> <span style='color:red; font-weight:bold;'>" . htmlspecialchars($reason) . "</span></li>
                </ul>";
                $message .= "<p>Anda dapat mengajukan peminjaman ulang di lain waktu atau menghubungi petugas untuk informasi lebih lanjut.</p>";

                MailHelper::send($borrowing['borrower_email'], $subject, $message);
            }

            return ['success' => true, 'message' => 'Peminjaman berhasil ditolak'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal menolak peminjaman: ' . $e->getMessage()];
        }
    }

    /**
     * Get borrowing statistics
     */
    public function getStatistics($filters = [])
    {
        $stats = [];

        // Total by status
        $sql = "SELECT status, COUNT(*) as count FROM borrowings";
        $params = [];

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $sql .= " WHERE borrow_date BETWEEN ? AND ?";
            $params[] = $filters['start_date'];
            $params[] = $filters['end_date'];
        }

        $sql .= " GROUP BY status";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        // Total borrowings
        $stats['total'] = array_sum($stats['by_status']);

        // Active borrowings
        $stmt = $this->db->query("SELECT COUNT(*) FROM borrowings WHERE status = '" . STATUS_ACTIVE . "'");
        $stats['active'] = $stmt->fetchColumn();

        // Pending borrowings
        $stmt = $this->db->query("SELECT COUNT(*) FROM borrowings WHERE status = '" . STATUS_PENDING . "'");
        $stats['pending'] = $stmt->fetchColumn();

        return $stats;
    }
    /**
     * Report lost equipment by user
     */
    public function reportLost($borrowingId, $notes)
    {
        try {
            $this->db->beginTransaction();

            $borrowing = $this->findById($borrowingId);
            if (!$borrowing) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Peminjaman tidak ditemukan'];
            }

            // Check if user is owner (Security)
            if ($borrowing['user_id'] != getCurrentUserId()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Akses ditolak'];
            }

            // Update Equipment Status
            $equipmentId = $borrowing['equipment_id'];
            if ($equipmentId) {
                $sql = "UPDATE equipment 
                        SET current_condition = 'hilang', 
                            compensation_status = 'pending',
                            lost_at = NOW(),
                            notes = CONCAT(COALESCE(notes, ''), '\n[USER LAPOR] Dilaporkan hilang oleh peminjam pada: ', ?)
                        WHERE id = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([date('Y-m-d H:i') . '. Keterangan: ' . $notes, $equipmentId]);
            }

            // Update Borrowing Note to reflect status
            $stmt = $this->db->prepare("UPDATE borrowings SET notes = CONCAT(COALESCE(notes, ''), '\n[STATUS] Dilaporkan hilang oleh user.') WHERE id = ?");
            $stmt->execute([$borrowingId]);

            $this->db->commit();

            logActivity(getCurrentUserId(), 'REPORT_LOST', 'Melaporkan kehilangan barang pinjaman ID: ' . $borrowingId);

            return ['success' => true, 'message' => 'Laporan kehilangan berhasil dikirim. Barang telah masuk daftar hilang.'];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Gagal melapor: ' . $e->getMessage()];
        }
    }
}
