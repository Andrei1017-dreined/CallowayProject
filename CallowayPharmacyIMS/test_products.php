<?php
// Debug POS products loading
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'db_connection.php';

// Test database connection
echo "Database connected: ";
echo $conn->ping() ? "✓ OK\n" : "✗ FAILED\n";

// Test products query
$stmt = $conn->prepare("SELECT product_id AS id, name, COALESCE(category, 'General') AS category, price, stock_quantity FROM products ORDER BY category, name LIMIT 5");
echo "Query prepared: " . ($stmt ? "✓ OK\n" : "✗ FAILED\n");

if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    echo "Query executed: ✓ OK\n";
    echo "Products found: " . $res->num_rows . "\n";
    echo "\nProducts:\n";
    while ($r = $res->fetch_assoc()) {
        echo "- " . $r['name'] . " (₱" . $r['price'] . ") - Stock: " . $r['stock_quantity'] . "\n";
    }
    $stmt->close();
}
?>
