<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/models/User.php';

echo "<h2>User Model Debug</h2>";

try {
    $database = new Database();
    $db = $database->connect();
    
    // Get current admin user data
    $stmt = $db->prepare("SELECT id, username, email, password, role FROM users WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    echo "Current admin user data:<br>";
    echo "ID: " . $user['id'] . "<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Email: " . $user['email'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Password hash: " . $user['password'] . "<br><br>";
    
    // Test password verification directly
    $testPassword = '12345678';
    $directTest = password_verify($testPassword, $user['password']);
    echo "Direct password_verify test: " . ($directTest ? "✓ WORKS" : "✗ FAILED") . "<br><br>";
    
    // Now test User model step by step
    echo "<h3>User Model Step-by-Step Debug</h3>";
    
    $userModel = new User($database);
    
    // Manually execute the same query as User model
    $username = 'admin';
    $query = "SELECT id, username, email, password, role FROM users WHERE username = :username OR email = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    echo "Query executed: " . $query . "<br>";
    echo "Username parameter: " . $username . "<br>";
    echo "Row count: " . $stmt->rowCount() . "<br>";
    
    if ($stmt->rowCount() > 0) {
        $foundUser = $stmt->fetch();
        echo "Found user: " . $foundUser['username'] . "<br>";
        echo "Password hash from query: " . $foundUser['password'] . "<br>";
        
        $passwordCheck = password_verify($testPassword, $foundUser['password']);
        echo "Password verification: " . ($passwordCheck ? "✓ SUCCESS" : "✗ FAILED") . "<br>";
        
        if ($passwordCheck) {
            unset($foundUser['password']);
            echo "User data (without password): <pre>" . print_r($foundUser, true) . "</pre>";
        }
    } else {
        echo "No user found with username: " . $username . "<br>";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>