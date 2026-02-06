<?php
/**
 * Test Models
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/src/config/database.php';
require_once __DIR__ . '/src/models/Consumable.php';
require_once __DIR__ . '/src/models/Disposal.php';

echo "<h1>Model Data Test</h1>";

try {
    $cons = new Consumable();
    $stats = $cons->getStats();
    echo "<h2>Consumable Stats</h2>";
    echo "<pre>";
    print_r($stats);
    echo "</pre>";

    // Check keys
    $keys = ['pending', 'approved_month', 'qty_used_month', 'low_stock'];
    foreach ($keys as $k) {
        if (!array_key_exists($k, $stats))
            echo "<div style='color:red'>MISSING KEY: $k</div>";
    }

} catch (Exception $e) {
    echo "<div style='color:red'>Consumable Error: " . $e->getMessage() . "</div>";
}

try {
    $disp = new Disposal();
    $stats = $disp->getStats();
    echo "<h2>Disposal Stats</h2>";
    echo "<pre>";
    print_r($stats);
    echo "</pre>";

    $keys = ['total', 'pending', 'this_month', 'total_value'];
    foreach ($keys as $k) {
        if (!array_key_exists($k, $stats))
            echo "<div style='color:red'>MISSING KEY: $k</div>";
    }

} catch (Exception $e) {
    echo "<div style='color:red'>Disposal Error: " . $e->getMessage() . "</div>";
}
?>