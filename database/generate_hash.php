<?php
/**
 * Generate Password Hash for admin123
 * Run this file to get the correct bcrypt hash
 */

$password = 'admin123';
$hash = password_hash($password, PASSWORD_BCRYPT);

echo "Password: $password\n";
echo "Hash: $hash\n\n";

echo "Copy this hash to use in SQL:\n";
echo $hash . "\n\n";

// Verify it works
if (password_verify($password, $hash)) {
    echo "✓ Verification successful!\n";
} else {
    echo "✗ Verification failed!\n";
}
?>