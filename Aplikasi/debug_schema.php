<?php
require_once 'src/config/database.php';
try {
    $db = getDB();
    $stmt = $db->query("DESCRIBE maintenance_schedules");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo $c['Field'] . " (" . $c['Type'] . ")\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
