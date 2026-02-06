&lt;?php
// Generate correct hash for 'admin123'
$password = 'admin123';
$hash = password_hash($password, PASSWORD_BCRYPT);

echo "Password: $password\n";
echo "Hash: $hash\n";
echo "\n";

// Verify it works
if (password_verify($password, $hash)) {
echo "✅ Verification successful!\n";
} else {
echo "❌ Verification failed!\n";
}
?&gt;