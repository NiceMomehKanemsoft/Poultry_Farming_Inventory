<?php
require_once 'config/config.php';
require_once 'config/database.php';

$db = new Database();
$pdo = $db->connect();

// Update admin password to correct hash
$correctHash = '$2y$10$GSS7n.rHO7UZLTECx3wUeuVPYqrMSAjJFC5UmPdjb9mBbGJXZYqNm';

$query = "UPDATE users SET password = :password WHERE username = 'admin'";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':password', $correctHash);

if ($stmt->execute()) {
    echo "✅ Admin password updated successfully<br>";
    
    // Verify it worked
    $query2 = "SELECT password FROM users WHERE username = 'admin'";
    $stmt2 = $pdo->prepare($query2);
    $stmt2->execute();
    $result = $stmt2->fetch();
    
    if (password_verify('admin', $result['password'])) {
        echo "✅ Password verification confirmed working<br>";
    } else {
        echo "❌ Password verification still failing<br>";
    }
} else {
    echo "❌ Failed to update password<br>";
}
?>