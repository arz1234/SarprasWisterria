<?php
/**
 * Script Rollback RBAC ke Role Simple
 * Mengembalikan role kompleks ke role dasar: admin, operator, teacher, user
 */
require_once __DIR__ . '/src/config/database.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    echo "<h1>Memulai Rollback Role...</h1>";

    // 1. Update Users Table
    $pdo->beginTransaction();

    // Super Admin & Admin Sarpras -> admin
    $sql1 = "UPDATE users SET role = 'admin' WHERE role IN ('super_admin', 'admin_sarpras', 'kepala_lab')";
    $count1 = $pdo->exec($sql1);
    echo "Converted $count1 users to 'admin'<br>";

    // Petugas -> operator
    $sql2 = "UPDATE users SET role = 'operator' WHERE role = 'petugas'";
    $count2 = $pdo->exec($sql2);
    echo "Converted $count2 users to 'operator'<br>";

    // Guru -> teacher
    $sql3 = "UPDATE users SET role = 'teacher' WHERE role = 'guru'";
    $count3 = $pdo->exec($sql3);
    echo "Converted $count3 users to 'teacher'<br>";

    // Siswa -> user
    $sql4 = "UPDATE users SET role = 'user' WHERE role = 'siswa'";
    $count4 = $pdo->exec($sql4);
    echo "Converted $count4 users to 'user'<br>";

    $pdo->commit();
    echo "<h2 style='color:green'>Rollback Berhasil!</h2>";
    echo "<p>Semua user sekarang memiliki role dasar (admin, operator, teacher, user).</p>";
    echo "<p><a href='public/login.php'>Login Ulang</a></p>";

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "<h2 style='color:red'>Gagal: " . $e->getMessage() . "</h2>";
}
