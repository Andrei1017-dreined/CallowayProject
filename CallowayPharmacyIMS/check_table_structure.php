<?php
/**
 * Check Products Table Structure
 */

require_once 'db_connection.php';

echo "========================================\n";
echo "PRODUCTS TABLE STRUCTURE\n";
echo "========================================\n\n";

// Get table structure
$structure = $conn->query("DESCRIBE products");

if ($structure) {
    echo "Table columns:\n";
    echo "----------------------------------------\n";
    while ($column = $structure->fetch_assoc()) {
        echo $column['Field'] . " (" . $column['Type'] . ")\n";
    }
    echo "\n";
}

// Count products
$count = $conn->query("SELECT COUNT(*) as total FROM products");
$total = $count->fetch_assoc();
echo "Total products: " . $total['total'] . "\n\n";

// Get first product with all columns
$first = $conn->query("SELECT * FROM products LIMIT 1");
if ($first && $first->num_rows > 0) {
    echo "First product (all columns):\n";
    echo "----------------------------------------\n";
    $product = $first->fetch_assoc();
    foreach ($product as $key => $value) {
        echo "$key: " . ($value ?? 'NULL') . "\n";
    }
}

$conn->close();
?>
