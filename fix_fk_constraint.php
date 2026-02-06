<?php
require_once __DIR__ . '/Aplikasi/src/config/database.php';

$db = getDB();

try {
    echo "Fixing foreign key constraint on equipment_keywords...\n";

    // 1. Drop existing FK
    try {
        $db->exec("ALTER TABLE equipment_keywords DROP FOREIGN KEY equipment_keywords_ibfk_1");
        echo "Dropped existing FK.\n";
    } catch (PDOException $e) {
        echo "Notice: Could not drop FK (might not exist or different name): " . $e->getMessage() . "\n";
        // Try generic name just in case
        try {
            $db->exec("ALTER TABLE equipment_keywords DROP FOREIGN KEY equipment_keywords_category_id_foreign");
        } catch (PDOException $e2) {
            // Ignore
        }
    }

    // 2. Add FK with ON DELETE CASCADE
    $db->exec("ALTER TABLE equipment_keywords 
               ADD CONSTRAINT equipment_keywords_category_id_fk 
               FOREIGN KEY (category_id) 
               REFERENCES categories(id) 
               ON DELETE CASCADE");

    echo "Added new FK with ON DELETE CASCADE.\n";
    echo "Success! Categories can now be deleted along with their keywords.\n";

} catch (PDOException $e) {
    die("Error: " . $e->getMessage() . "\n");
}
