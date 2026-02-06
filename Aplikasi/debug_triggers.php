<?php
require_once 'src/config/database.php';
try {
    $db = getDB();
    $stmt = $db->query("SHOW TRIGGERS");
    $triggers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($triggers as $t) {
        echo "Trigger: " . $t['Trigger'] . "\n";
        echo "Event: " . $t['Event'] . "\n";
        echo "Table: " . $t['Table'] . "\n";
        echo "Statement: " . $t['Statement'] . "\n";
        echo "--------------------------------\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
