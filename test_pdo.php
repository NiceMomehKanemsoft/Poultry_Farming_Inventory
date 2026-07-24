<?php
// Test PDO MySQL driver
echo "PHP Version: " . phpversion() . "<br>";
echo "Available PDO drivers: " . implode(', ', PDO::getAvailableDrivers()) . "<br>";

if (in_array('mysql', PDO::getAvailableDrivers())) {
    echo "✅ MySQL PDO driver is available<br>";
    
    // Test connection
    try {
        $pdo = new PDO('mysql:host=localhost', 'root', '');
        echo "✅ MySQL connection successful<br>";
    } catch (PDOException $e) {
        echo "❌ MySQL connection failed: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ MySQL PDO driver is NOT available<br>";
    echo "Please enable extension=pdo_mysql in php.ini<br>";
}
?>