<?php
/**
 * Controller: Submit Multi-Item Borrowing
 * SarprasONE
 */

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';
require_once __DIR__ . '/../../src/config/helpers.php';
require_once __DIR__ . '/../../src/models/Borrowing.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_multi_borrow'])) {
    $borrowingModel = new Borrowing();

    // Parse items from POST
    $items = [];
    if (isset($_POST['items']) && is_array($_POST['items'])) {
        foreach ($_POST['items'] as $itemJson) {
            $item = json_decode($itemJson, true);
            if ($item && isset($item['equipment_id'], $item['quantity'])) {
                $items[] = [
                    'equipment_id' => (int) $item['equipment_id'],
                    'quantity' => (int) $item['quantity']
                ];
            }
        }
    }

    if (empty($items)) {
        $_SESSION['error'] = 'Keranjang kosong! Pilih minimal 1 barang untuk dipinjam.';
        header('Location: browse.php');
        exit;
    }

    // Prepare data for createMultiple
    $data = [
        'user_id' => getCurrentUserId(),
        'items' => $items,
        'borrow_date' => $_POST['borrow_date'],
        'estimated_return_date' => $_POST['estimated_return_date'],
        'purpose' => sanitize($_POST['purpose'])
    ];

    // Create multi-item borrowing
    $result = $borrowingModel->createMultiple($data);

    if ($result['success']) {
        $_SESSION['show_qr_modal'] = $result['id'];
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }

    header('Location: browse.php');
    exit;
}

// If not POST, redirect back
header('Location: browse.php');
exit;
