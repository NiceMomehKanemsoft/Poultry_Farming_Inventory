<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/models/User.php';

echo "<h2>Authentication Debug</h2>";

try {
    // Test database connection
    $database = new Database();
    $db = $database->connect();
    echo "✓ Database connection successful<br>";
    
    // Check if users table exists and get admin user
    $stmt = $db->prepare("SELECT username, password FROM users WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "✓ Admin user found in database<br>";
        echo "Username: " . $user['username'] . "<br>";
        echo "Password hash: " . $user['password'] . "<br>";
        
        // Test password verification with different passwords
        $passwords = ['admin', '12345678', 'admin123'];
        
        foreach ($passwords as $testPassword) {
            $result = password_verify($testPassword, $user['password']);
            echo "Password '$testPassword': " . ($result ? "✓ VALID" : "✗ INVALID") . "<br>";
        }
        
        // Generate new hash for 12345678
        $newHash = password_hash('12345678', PASSWORD_DEFAULT);
        echo "<br>New hash for '12345678': " . $newHash . "<br>";
        
        // Test User model authentication
        echo "<br><h3>Testing User Model</h3>";
        $userModel = new User($database);
        $authResult = $userModel->authenticate('admin', '12345678');
        
        if ($authResult) {
            echo "✓ User model authentication successful<br>";
            echo "User data: " . print_r($authResult, true) . "<br>";
        } else {
            echo "✗ User model authentication failed<br>";
        }
        
    } else {
        echo "✗ Admin user not found in database<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

// Update password to correct hash
echo "<br><h3>Updating Password</h3>";
try {
    $correctHash = password_hash('12345678', PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $result = $stmt->execute([$correctHash]);
    
    if ($result) {
        echo "✓ Password updated successfully<br>";
        echo "New hash: " . $correctHash . "<br>";
        
        // Test again
        $testResult = password_verify('12345678', $correctHash);
        echo "Verification test: " . ($testResult ? "✓ WORKS" : "✗ FAILED") . "<br>";
    } else {
        echo "✗ Password update failed<br>";
    }
} catch (Exception $e) {
    echo "Update error: " . $e->getMessage() . "<br>";
}
?>