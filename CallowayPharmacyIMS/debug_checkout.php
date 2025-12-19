<?php
/**
 * Debug Checkout System
 * Tests all components needed for POS checkout
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Checkout System Diagnostics</h1>";
echo "<hr>";

// Test 1: Database Connection
echo "<h2>1. Database Connection</h2>";
try {
    require_once 'db_connection.php';
    echo "✅ Database connected successfully<br>";
    echo "Database: " . $conn->query("SELECT DATABASE()")->fetch_row()[0] . "<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
    exit;
}

// Test 2: Auth Class
echo "<hr><h2>2. Auth Class</h2>";
try {
    require_once 'Auth.php';
    $auth = new Auth($conn);
    echo "✅ Auth class loaded successfully<br>";
    
    if ($auth->isLoggedIn()) {
        $user = $auth->getCurrentUser();
        echo "✅ User logged in: " . $user['username'] . "<br>";
        echo "User ID: " . $user['user_id'] . "<br>";
        echo "Full Name: " . $user['full_name'] . "<br>";
    } else {
        echo "⚠️ No user logged in (this will block checkout)<br>";
        echo "<a href='login.php'>Go to Login</a><br>";
    }
} catch (Exception $e) {
    echo "❌ Auth error: " . $e->getMessage() . "<br>";
}

// Test 3: Database Schema
echo "<hr><h2>3. Database Schema Check</h2>";

// Check sales table
$result = $conn->query("DESCRIBE sales");
echo "<strong>Sales Table Columns:</strong><br>";
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>{$row['Field']} - {$row['Type']}</li>";
}
echo "</ul>";

// Check products table
$result = $conn->query("DESCRIBE products");
echo "<strong>Products Table Columns:</strong><br>";
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>{$row['Field']} - {$row['Type']}</li>";
}
echo "</ul>";

// Check sale_items table
$result = $conn->query("DESCRIBE sale_items");
echo "<strong>Sale_items Table Columns:</strong><br>";
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>{$row['Field']} - {$row['Type']}</li>";
}
echo "</ul>";

// Test 4: Sample Product Data
echo "<hr><h2>4. Sample Product Data</h2>";
$result = $conn->query("SELECT product_id, name, price, stock_quantity FROM products WHERE is_active = 1 LIMIT 5");
if ($result->num_rows > 0) {
    echo "✅ Found " . $result->num_rows . " active products<br>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Price</th><th>Stock</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['product_id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>₱" . number_format($row['price'], 2) . "</td>";
        echo "<td>{$row['stock_quantity']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "⚠️ No active products found<br>";
}

// Test 5: Recent Sales
echo "<hr><h2>5. Recent Sales</h2>";
$result = $conn->query("SELECT sale_id, sale_reference, total, payment_method, cashier, created_at FROM sales ORDER BY sale_id DESC LIMIT 5");
if ($result->num_rows > 0) {
    echo "✅ Found " . $result->num_rows . " recent sales<br>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Reference</th><th>Total</th><th>Payment</th><th>Cashier</th><th>Date</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['sale_id']}</td>";
        echo "<td>{$row['sale_reference']}</td>";
        echo "<td>₱" . number_format($row['total'], 2) . "</td>";
        echo "<td>{$row['payment_method']}</td>";
        echo "<td>{$row['cashier']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "ℹ️ No sales yet<br>";
}

// Test 6: Test Transaction Simulation
echo "<hr><h2>6. Test Transaction (Dry Run)</h2>";

if ($auth->isLoggedIn()) {
    $user = $auth->getCurrentUser();
    
    // Get first available product
    $result = $conn->query("SELECT product_id, name, price, stock_quantity FROM products WHERE is_active = 1 AND stock_quantity > 0 LIMIT 1");
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        echo "<strong>Simulating sale:</strong><br>";
        echo "Product: {$product['name']}<br>";
        echo "Price: ₱" . number_format($product['price'], 2) . "<br>";
        echo "Quantity: 1<br>";
        echo "Total: ₱" . number_format($product['price'], 2) . "<br>";
        echo "Cashier: {$user['full_name']}<br><br>";
        
        try {
            $conn->begin_transaction();
            
            // Generate sale reference
            $saleReference = 'TEST-' . date('YmdHis') . '-' . rand(1000, 9999);
            $total = $product['price'];
            $paymentMethod = 'cash';
            $paidAmount = $total;
            $changeAmount = 0;
            $cashier = $user['full_name'];
            
            // Insert sale
            $stmt = $conn->prepare("INSERT INTO sales (sale_reference, total, payment_method, paid_amount, change_amount, cashier) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sdsdds", $saleReference, $total, $paymentMethod, $paidAmount, $changeAmount, $cashier);
            
            if ($stmt->execute()) {
                $saleId = $conn->insert_id;
                echo "✅ Sale record created (ID: {$saleId})<br>";
                
                // Insert sale item
                $stmt2 = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)");
                $quantity = 1;
                $lineTotal = $product['price'];
                $stmt2->bind_param("iisdid", $saleId, $product['product_id'], $product['name'], $product['price'], $quantity, $lineTotal);
                
                if ($stmt2->execute()) {
                    echo "✅ Sale item created<br>";
                    
                    // Update stock (ROLLBACK - this is just a test)
                    echo "✅ All transaction steps successful<br>";
                    echo "<strong>🔄 Rolling back test transaction...</strong><br>";
                    $conn->rollback();
                    echo "✅ Test completed successfully (no actual data saved)<br>";
                } else {
                    throw new Exception("Failed to insert sale item: " . $stmt2->error);
                }
            } else {
                throw new Exception("Failed to insert sale: " . $stmt->error);
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            echo "❌ Test transaction failed: " . $e->getMessage() . "<br>";
        }
    } else {
        echo "⚠️ No products available for testing<br>";
    }
} else {
    echo "⚠️ Cannot test - no user logged in<br>";
}

// Test 7: Check process_sale.php
echo "<hr><h2>7. Process Sale File Check</h2>";
if (file_exists('process_sale.php')) {
    echo "✅ process_sale.php exists<br>";
    echo "File size: " . filesize('process_sale.php') . " bytes<br>";
    
    // Check for syntax errors
    $output = [];
    exec('C:\xampp\php\php.exe -l process_sale.php 2>&1', $output, $returnCode);
    if ($returnCode === 0) {
        echo "✅ No PHP syntax errors<br>";
    } else {
        echo "❌ PHP syntax errors found:<br>";
        echo "<pre>" . implode("\n", $output) . "</pre>";
    }
} else {
    echo "❌ process_sale.php not found<br>";
}

echo "<hr>";
echo "<h2>Summary</h2>";
echo "<p>If all tests above show ✅, the checkout system should work.</p>";
echo "<p><a href='pos.php'>Go to POS</a> | <a href='login.php'>Login</a></p>";

$conn->close();
?>
