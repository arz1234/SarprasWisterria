<?php
require_once __DIR__ . '/../Aplikasi/src/config/database.php';

try {
    $db = getDB();

    // 1. Add NIP column
    echo "Adding NIP column...\n";
    $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS nip VARCHAR(30) UNIQUE AFTER full_name");

    // 2. Modify enum to include 'teacher' (guru)
    echo "Updating role enum...\n";
    // First check existing ENUM
    // Just force update to be safe
    $db->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'operator', 'user', 'teacher') DEFAULT 'user'");

    echo "Database updated successfully!\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
