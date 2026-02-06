<?php
/**
 * Script untuk menambahkan akun guru baru
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/src/config/database.php';

// ============================================
// KONFIGURASI GURU BARU
// Ubah data di bawah ini sesuai kebutuhan
// ============================================

$newTeacher = [
    'username' => 'pak_budi',           // Username untuk login
    'password' => 'budi123',            // Password (akan di-hash otomatis)
    'full_name' => 'Budi Santoso, S.Pd', // Nama lengkap
    'email' => 'budi@sekolah.sch.id',   // Email
    'nip' => 'GR002',                   // NIP (bisa digunakan untuk login)
    'phone' => '081234567890',          // Nomor telepon (opsional)
    'address' => 'Jl. Pendidikan No. 123' // Alamat (opsional)
];

// ============================================
// PROSES PEMBUATAN AKUN
// ============================================

try {
    $db = getDB();

    echo "========================================\n";
    echo "   MENAMBAHKAN AKUN GURU BARU\n";
    echo "========================================\n\n";

    // Validasi: Cek apakah username sudah ada
    $checkUsername = $db->prepare("SELECT id FROM users WHERE username = ?");
    $checkUsername->execute([$newTeacher['username']]);
    if ($checkUsername->fetch()) {
        die("❌ ERROR: Username '{$newTeacher['username']}' sudah digunakan!\n");
    }

    // Validasi: Cek apakah NIP sudah ada
    if (!empty($newTeacher['nip'])) {
        $checkNip = $db->prepare("SELECT id FROM users WHERE nip = ?");
        $checkNip->execute([$newTeacher['nip']]);
        if ($checkNip->fetch()) {
            die("❌ ERROR: NIP '{$newTeacher['nip']}' sudah digunakan!\n");
        }
    }

    // Hash password
    $hashedPassword = password_hash($newTeacher['password'], PASSWORD_BCRYPT);

    // Insert ke database
    $stmt = $db->prepare("
        INSERT INTO users (
            username, password, full_name, email, nip, phone, address, role, is_active
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'teacher', 1)
    ");

    $stmt->execute([
        $newTeacher['username'],
        $hashedPassword,
        $newTeacher['full_name'],
        $newTeacher['email'],
        $newTeacher['nip'],
        $newTeacher['phone'] ?? null,
        $newTeacher['address'] ?? null
    ]);

    $newId = $db->lastInsertId();

    echo "✅ BERHASIL! Akun guru baru telah dibuat.\n\n";
    echo "========================================\n";
    echo "   INFORMASI LOGIN\n";
    echo "========================================\n";
    echo "ID User      : $newId\n";
    echo "Username     : {$newTeacher['username']}\n";
    echo "NIP          : {$newTeacher['nip']}\n";
    echo "Password     : {$newTeacher['password']}\n";
    echo "Nama Lengkap : {$newTeacher['full_name']}\n";
    echo "Email        : {$newTeacher['email']}\n";
    echo "Role         : teacher\n";
    echo "Status       : Aktif\n";
    echo "========================================\n\n";

    echo "📝 Cara Login:\n";
    echo "   1. Buka halaman login\n";
    echo "   2. Masukkan Username: {$newTeacher['username']}\n";
    echo "      ATAU NIP: {$newTeacher['nip']}\n";
    echo "   3. Masukkan Password: {$newTeacher['password']}\n\n";

    echo "⚠️  PENTING: Simpan informasi ini dengan aman!\n";
    echo "    Sebaiknya guru mengganti password setelah login pertama.\n\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
