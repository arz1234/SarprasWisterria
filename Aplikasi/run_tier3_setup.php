<?php
require_once __DIR__ . '/src/config/database.php';
$db = getDB();

$sql = file_get_contents(__DIR__ . '/tier3_multilocation_setup.sql');

try {
    // Modify tables could fail if columns exist, so simpler execution might need checks.
    // However, for this environment, raw execution is mostly okay.
    // If ALTER fails, we catch it.

    // Split by statement to run individually for better error handling/ignoring exists errors
    $statements = explode(';', $sql);
    foreach ($statements as $stmt) {
        if (trim($stmt) !== '') {
            try {
                $db->exec($stmt);
            } catch (PDOException $e) {
                // Ignore "duplicate column" errors for ALTER TABLE
                if (strpos($e->getMessage(), "Duplicate column name") === false) {
                    echo "Warning/Error: " . $e->getMessage() . "\n";
                }
            }
        }
    }
    echo "Tier 3 Multi-Location Database Setup Complete.\n";
} catch (PDOException $e) {
    echo "Fatal Error: " . $e->getMessage();
}
