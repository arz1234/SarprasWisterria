<?php
require_once __DIR__ . '/src/config/database.php';
$db = getDB();

$sql = file_get_contents(__DIR__ . '/grade_2_setup.sql');

try {
    $db->exec($sql);
    echo "Tables created successfully.\n";

    // Seed some templates
    $stmt = $db->query("SELECT id, name FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($categories as $cat) {
        // Check if template exists
        $check = $db->prepare("SELECT id FROM inspection_templates WHERE category_id = ?");
        $check->execute([$cat['id']]);

        if ($check->rowCount() == 0) {
            $checklist = json_encode(['Fisik Luar', 'Fungsi Utama', 'Kelengkapan']);
            if (stripos($cat['name'], 'laptop') !== false || stripos($cat['name'], 'komputer') !== false) {
                $checklist = json_encode(['Layar/Monitor', 'Keyboard/Touchpad', 'Baterai/Charger', 'Port USB/HDMI', 'OS Booting']);
            }

            $ins = $db->prepare("INSERT INTO inspection_templates (category_id, name, checklist_items) VALUES (?, ?, ?)");
            $ins->execute([$cat['id'], 'Standard Check - ' . $cat['name'], $checklist]);
            echo "Seeded template for " . $cat['name'] . "\n";
        }
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
