<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'app/models/User.php';

$db = new Database();
$user = new User($db);

echo "<h3>Debug Login</h3>";

// Test database connection
try {
    $pdo = $db->connect();
    echo "✅ Database connected<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
    exit;
}

// Check if users exist
try {
    $query = "SELECT username, password FROM users";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    echo "<h4>Users in database:</h4>";
    foreach ($users as $u) {
        echo "Username: " . $u['username'] . "<br>";
        echo "Password hash: " . substr($u['password'], 0, 20) . "...<br><br>";
    }
} catch (Exception $e) {
    echo "❌ Query error: " . $e->getMessage() . "<br>";
}

// Test authentication
echo "<h4>Testing authentication:</h4>";
$testUser = $user->authenticate('admin', 'admin');
if ($testUser) {
    echo "✅ Authentication successful<br>";
    echo "User ID: " . $testUser['id'] . "<br>";
    echo "Role: " . $testUser['role'] . "<br>";
} else {
    echo "❌ Authentication failed<br>";
}

// Test password verification directly
echo "<h4>Direct password test:</h4>";
$hash = '$2y$10$GSS7n.rHO7UZLTECx3wUeuVPYqrMSAjJFC5UmPdjb9mBbGJXZYqNm';
if (password_verify('admin', $hash)) {
    echo "✅ Password verification works<br>";
} else {
    echo "❌ Password verification failed<br>";
}
?>