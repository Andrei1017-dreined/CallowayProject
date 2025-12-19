<?php
include 'db_connection.php';

// Check products table
$result = $conn->query('SELECT COUNT(*) as count FROM products');
echo "Products: " . $result->fetch_assoc()['count'] . "\n";

// Check medicine inventory
$result = $conn->query('SELECT COUNT(*) as count FROM medicine_inventory');
echo "Medicine Inventory: " . $result->fetch_assoc()['count'] . "\n";

// Check expiry monitoring
$result = $conn->query('SELECT COUNT(*) as count FROM expiry_monitoring');
echo "Expiry Monitoring: " . $result->fetch_assoc()['count'] . "\n";

// Show some sample data
echo "\nSample Products:\n";
$result = $conn->query('SELECT name, category, stock_quantity, location FROM products LIMIT 5');
while ($row = $result->fetch_assoc()) {
    echo $row['name'] . " (" . $row['category'] . ") - Stock: " . $row['stock_quantity'] . " at " . $row['location'] . "\n";
}

$conn->close();
?> 
