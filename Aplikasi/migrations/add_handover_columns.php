<?php
// Migrations: Add Handover and Return Check columns
require_once __DIR__ . '/../src/config/database.php';

echo "Adding checklist columns to borrowings table...\n";

try {
    $db = getDB();

    // 1. Add handover_notes
    try {
        $db->exec("ALTER TABLE borrowings ADD COLUMN handover_notes TEXT NULL AFTER approved_by");
        echo "Added handover_notes.\n";
    } catch (PDOException $e) {
        echo "handover_notes already exists or error: " . $e->getMessage() . "\n";
    }

    // 2. Add handover_photo
    try {
        $db->exec("ALTER TABLE borrowings ADD COLUMN handover_photo VARCHAR(255) NULL AFTER handover_notes");
        echo "Added handover_photo.\n";
    } catch (PDOException $e) {
        echo "handover_photo already exists or error: " . $e->getMessage() . "\n";
    }

    // 3. Add return_notes (User/System note upon return)
    try {
        $db->exec("ALTER TABLE borrowings ADD COLUMN return_notes TEXT NULL AFTER actual_return_date");
        echo "Added return_notes.\n";
    } catch (PDOException $e) {
        echo "return_notes already exists or error: " . $e->getMessage() . "\n";
    }

    // 4. Add return_photo
    try {
        $db->exec("ALTER TABLE borrowings ADD COLUMN return_photo VARCHAR(255) NULL AFTER return_notes");
        echo "Added return_photo.\n";
    } catch (PDOException $e) {
        echo "return_photo already exists or error: " . $e->getMessage() . "\n";
    }

    // 5. Add damage_assessment (Admin logic)
    try {
        $db->exec("ALTER TABLE borrowings ADD COLUMN damage_assessment TEXT NULL AFTER return_photo");
        echo "Added damage_assessment.\n";
    } catch (PDOException $e) {
        echo "damage_assessment already exists or error: " . $e->getMessage() . "\n";
    }

    echo "Migration completed successfully.\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
