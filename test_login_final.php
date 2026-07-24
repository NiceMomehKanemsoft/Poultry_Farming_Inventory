<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/models/User.php';

echo "<h2>Final Login Test</h2>";

try {
    $database = new Database();
    $userModel = new User($database);
    
    echo "Testing authentication with fixed User model...<br>";
    $authResult = $userModel->authenticate('admin', '12345678');
    
    if ($authResult) {
        echo "✅ SUCCESS! Authentication works!<br>";
        echo "<strong>Login credentials:</strong><br>";
        echo "Username: admin<br>";
        echo "Password: 12345678<br><br>";
        echo "User data: <pre>" . print_r($authResult, true) . "</pre>";
        echo "<br>🎉 You can now login to the system!";
    } else {
        echo "❌ Authentication still failed<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}
?>