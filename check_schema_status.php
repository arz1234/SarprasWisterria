<?php
require_once __DIR__ . '/Aplikasi/src/config/database.php';

$db = getDB();

$tables = ['equipment_items', 'maintenance_logs', 'maintenance_schedules'];
$status = [];

foreach ($tables as $table) {
    try {
        $stmt = $db->query("SHOW COLUMNS FROM $table");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $status[$table] = $columns;
    } catch (PDOException $e) {
        $status[$table] = "Table not found";
    }
}

echo json_encode($status, JSON_PRETTY_PRINT);
