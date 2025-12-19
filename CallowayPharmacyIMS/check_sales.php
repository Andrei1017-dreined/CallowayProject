<?php
require 'db_connection.php';

echo "=== CHECKING SALES DATA ===\n\n";

// Check sales
$result = $conn->query('SELECT * FROM sales ORDER BY sale_id DESC LIMIT 5');
echo "Recent Sales:\n";
while($row = $result->fetch_assoc()) {
    echo "  Sale ID: {$row['sale_id']} | Ref: {$row['sale_reference']} | Total: ₱{$row['total']} | Cashier: {$row['cashier']} | Date: {$row['created_at']}\n";
}

// Check sale items
echo "\nRecent Sale Items:\n";
$result = $conn->query('SELECT * FROM sale_items ORDER BY item_id DESC LIMIT 10');
while($row = $result->fetch_assoc()) {
    echo "  Item ID: {$row['item_id']} | Sale: {$row['sale_id']} | Product: {$row['product_id']} | Name: {$row['name']} | Qty: {$row['quantity']} | Price: ₱{$row['unit_price']}\n";
}

// Check debug log
echo "\n=== DEBUG LOG ===\n";
if (file_exists('process_sale_debug.log')) {
    echo file_get_contents('process_sale_debug.log');
} else {
    echo "No debug log found\n";
}
?>
