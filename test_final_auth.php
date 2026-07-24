<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/models/User.php';

echo "<h2>Final Authentication Test</h2>";

try {
    $database = new Database();
    $userModel = new User($database);
    
    echo "Testing User model authentication with updated password...<br>";
    $authResult = $userModel->authenticate('admin', '12345678');
    
    if ($authResult) {
        echo "✓ SUCCESS! User model authentication works<br>";
        echo "User data: <pre>" . print_r($authResult, true) . "</pre>";
        echo "<br><strong>Login credentials:</strong><br>";
        echo "Username: admin<br>";
        echo "Password: 12345678<br>";
    } else {
        echo "✗ Authentication still failed<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>