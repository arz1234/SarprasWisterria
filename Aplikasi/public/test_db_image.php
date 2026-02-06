<?php
require_once __DIR__ . '/../src/config/database.php';

$pdo = getDB();
$stmt = $pdo->query("SELECT id, name, image FROM equipment ORDER BY id DESC LIMIT 5");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h1>Latest 5 Equipment Items</h1>";
echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Image Value</th></tr>";
foreach ($items as $item) {
    echo "<tr>";
    echo "<td>" . $item['id'] . "</td>";
    echo "<td>" . htmlspecialchars($item['name']) . "</td>";
    echo "<td>" . htmlspecialchars($item['image']) . "</td>";
    echo "</tr>";
}
echo "</table>";
