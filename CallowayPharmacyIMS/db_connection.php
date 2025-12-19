<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "calloway_pharmacy";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Add is_active column if it doesn't exist
$checkIsActiveQuery = "SHOW COLUMNS FROM products LIKE 'is_active'";
$isActiveExists = $conn->query($checkIsActiveQuery);
if ($isActiveExists && $isActiveExists->num_rows == 0) {
    $addIsActiveQuery = "ALTER TABLE products ADD COLUMN is_active TINYINT(1) DEFAULT 1";
    try {
        $conn->query($addIsActiveQuery);
    } catch (Exception $e) {
        // Non-critical error, continue
    }
}

// Add location column if it doesn't exist
$checkLocationQuery = "SHOW COLUMNS FROM products LIKE 'location'";
$locationExists = $conn->query($checkLocationQuery);
if ($locationExists && $locationExists->num_rows == 0) {
    $addLocationQuery = "ALTER TABLE products ADD COLUMN location VARCHAR(255) NULL";
    try {
        $conn->query($addLocationQuery);
    } catch (Exception $e) {
        // Non-critical error, continue
    }
}
?>
