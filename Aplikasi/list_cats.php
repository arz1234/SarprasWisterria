<?php
require_once __DIR__ . '/src/config/database.php';
$db = getDB();
$stmt = $db->query('SELECT * FROM categories LIMIT 5');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
