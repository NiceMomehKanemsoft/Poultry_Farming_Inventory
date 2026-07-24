<?php
// Create new user with simple password
$password = 'admin';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Password: admin<br>";
echo "Hash: " . $hash . "<br>";

// Test verification
if (password_verify('admin', $hash)) {
    echo "✅ Password verification works<br>";
} else {
    echo "❌ Password verification failed<br>";
}
?>