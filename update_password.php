<?php
require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Hash the new password
    $new_password = '12345678';
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update admin password
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$hashed_password]);
    
    echo "Password updated successfully for admin user.\n";
    echo "New password: " . $new_password . "\n";
    echo "Hash: " . $hashed_password . "\n";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>