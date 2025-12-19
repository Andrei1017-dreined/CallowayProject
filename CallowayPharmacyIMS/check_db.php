<?php
$servername = "localhost";
$username = "root";
$password = "";

// Create connection without database
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected to MySQL successfully\n";

// Check if database exists
$dbResult = $conn->query("SHOW DATABASES LIKE 'calloway_pharmacy'");
if ($dbResult->num_rows > 0) {
    echo "Database 'calloway_pharmacy' exists\n";

    // Select database
    $conn->select_db("calloway_pharmacy");

    // Check if products table exists
    $result = $conn->query("SHOW TABLES LIKE 'products'");
    if ($result->num_rows > 0) {
        echo "Products table exists\n";

        // Check if there are products
        $countResult = $conn->query("SELECT COUNT(*) as count FROM products");
        $count = $countResult->fetch_assoc()['count'];
        echo "Number of products: $count\n";

        if ($count > 0) {
            $products = $conn->query("SELECT product_id, name, price FROM products LIMIT 5");
            while ($row = $products->fetch_assoc()) {
                echo "ID: " . $row['product_id'] . ", Name: " . $row['name'] . ", Price: $" . $row['price'] . "\n";
            }
        }
    } else {
        echo "Products table does not exist\n";
        // Show all tables
        $tables = $conn->query("SHOW TABLES");
        if ($tables->num_rows > 0) {
            echo "Existing tables:\n";
            while ($table = $tables->fetch_array()) {
                echo "- " . $table[0] . "\n";
            }
        } else {
            echo "No tables in database\n";
        }
    }
} else {
    echo "Database 'calloway_pharmacy' does not exist\n";
    // Show all databases
    $dbs = $conn->query("SHOW DATABASES");
    echo "Existing databases:\n";
    while ($db = $dbs->fetch_array()) {
        echo "- " . $db[0] . "\n";
    }
}

$conn->close();
?>
