<?php
require_once __DIR__ . '/src/config/database.php';
$db = getDB();

$sql = file_get_contents(__DIR__ . '/create_requests_table.sql');

try {
    $db->exec($sql);
    echo "Table admin_requests created.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
