<?php
/**
 * Check Products in Database
 */

require_once 'db_connection.php';

echo "========================================\n";
echo "PRODUCTS DATABASE CHECK\n";
echo "========================================\n\n";

// Check if products table exists
$tables = $conn->query("SHOW TABLES LIKE 'products'");
if ($tables->num_rows == 0) {
    echo "❌ ERROR: 'products' table does not exist!\n";
    exit;
}

echo "✅ Products table exists\n\n";

// Count total products
$count_result = $conn->query("SELECT COUNT(*) as total FROM products");
$count = $count_result->fetch_assoc();
echo "Total products in database: " . $count['total'] . "\n\n";

// Show first 10 products
echo "First 10 products:\n";
echo "----------------------------------------\n";

$products = $conn->query("SELECT product_id, product_name, price, quantity, category FROM products LIMIT 10");

if ($products->num_rows > 0) {
    while ($row = $products->fetch_assoc()) {
        echo "ID: " . $row['product_id'] . "\n";
        echo "Name: " . $row['product_name'] . "\n";
        echo "Price: ₱" . number_format($row['price'], 2) . "\n";
        echo "Stock: " . $row['quantity'] . "\n";
        echo "Category: " . ($row['category'] ?? 'N/A') . "\n";
        echo "----------------------------------------\n";
    }
} else {
    echo "No products found in database!\n";
}

// Check for low stock products
$low_stock = $conn->query("SELECT COUNT(*) as total FROM products WHERE quantity < 20");
$low = $low_stock->fetch_assoc();
echo "\nLow stock products (< 20): " . $low['total'] . "\n";

// Check for expired products
$expired = $conn->query("SELECT COUNT(*) as total FROM products WHERE expiry_date < CURDATE()");
$exp = $expired->fetch_assoc();
echo "Expired products: " . $exp['total'] . "\n";

$conn->close();
?>
