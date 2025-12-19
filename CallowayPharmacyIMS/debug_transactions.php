<?php
// Debug script for transactions

// Include database connection
include 'db_connection.php';

echo "<h1>Transactions Debug</h1>";

// 1. Check if the transactions table exists
echo "<h2>1. Checking Database Tables</h2>";
$tables_query = "SHOW TABLES";
$tables_result = $conn->query($tables_query);

echo "<h3>Available Tables:</h3>";
echo "<ul>";
while ($table = $tables_result->fetch_array()) {
    echo "<li>" . htmlspecialchars($table[0]) . "</li>";
}
echo "</ul>";

// 2. Check transactions table structure
echo "<h2>2. Checking Transactions Table Structure</h2>";
try {
    $structure_query = "DESCRIBE transactions";
    $structure_result = $conn->query($structure_query);
    
    if ($structure_result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($column = $structure_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($column['Extra']) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p>Error: Cannot get transactions table structure. Table might not exist.</p>";
    }
} catch (Exception $e) {
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 3. Check for any records
echo "<h2>3. Checking Transaction Records</h2>";
try {
    $records_query = "SELECT COUNT(*) as count FROM transactions";
    $records_result = $conn->query($records_query);
    
    if ($records_result) {
        $count = $records_result->fetch_assoc()['count'];
        echo "<p>Number of transactions: {$count}</p>";
        
        if ($count > 0) {
            $sample_query = "SELECT * FROM transactions LIMIT 10";
            $sample_result = $conn->query($sample_query);
            
            echo "<h3>Sample Transaction Records:</h3>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr>";
            
            // Get column names
            $first_row = $sample_result->fetch_assoc();
            if ($first_row) {
                foreach ($first_row as $column_name => $value) {
                    echo "<th>" . htmlspecialchars($column_name) . "</th>";
                }
                echo "</tr>";
                
                // Output first row
                echo "<tr>";
                foreach ($first_row as $value) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
                echo "</tr>";
                
                // Output remaining rows
                while ($row = $sample_result->fetch_assoc()) {
                    echo "<tr>";
                    foreach ($row as $value) {
                        echo "<td>" . htmlspecialchars($value) . "</td>";
                    }
                    echo "</tr>";
                }
            }
            
            echo "</table>";
        } else {
            echo "<p>No transaction records found.</p>";
        }
    } else {
        echo "<p>Error: Cannot count transactions.</p>";
    }
} catch (Exception $e) {
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 4. Test transaction creation
echo "<h2>4. Test Transaction Creation</h2>";

echo "<form method='post'>";
echo "<p>Create a test transaction:</p>";
echo "<label>Product ID: <input type='number' name='product_id' required></label><br>";
echo "<label>Quantity: <input type='number' name='quantity' value='1' required></label><br>";
echo "<button type='submit' name='create_test'>Create Test Transaction</button>";
echo "</form>";

if (isset($_POST['create_test'])) {
    $product_id = filter_var($_POST['product_id'], FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'], FILTER_VALIDATE_INT);
    
    if ($product_id && $quantity > 0) {
        try {
            // Check if product exists
            $product_check = "SELECT product_id, name, price, stock_quantity FROM products WHERE product_id = ?";
            $check_stmt = $conn->prepare($product_check);
            $check_stmt->bind_param('i', $product_id);
            $check_stmt->execute();
            $product_result = $check_stmt->get_result();
            $product = $product_result->fetch_assoc();
            
            if ($product) {
                echo "<p>Product found: " . htmlspecialchars($product['name']) . " (Price: ₱" . $product['price'] . ", Stock: " . $product['stock_quantity'] . ")</p>";
                
                if ($product['stock_quantity'] >= $quantity) {
                    // Begin transaction
                    $conn->begin_transaction();
                    
                    try {
                        // Update stock
                        $update_query = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id = ?";
                        $update_stmt = $conn->prepare($update_query);
                        $update_stmt->bind_param('ii', $quantity, $product_id);
                        $update_result = $update_stmt->execute();
                        
                        if (!$update_result) {
                            throw new Exception("Failed to update stock: " . $update_stmt->error);
                        }
                        
                        // Calculate total price
                        $total_price = $product['price'] * $quantity;
                        
                        // Insert transaction
                        $insert_query = "INSERT INTO transactions (medicine_id, quantity, total_price) VALUES (?, ?, ?)";
                        $insert_stmt = $conn->prepare($insert_query);
                        $insert_stmt->bind_param('iid', $product_id, $quantity, $total_price);
                        $insert_result = $insert_stmt->execute();
                        
                        if (!$insert_result) {
                            throw new Exception("Failed to insert transaction: " . $insert_stmt->error);
                        }
                        
                        // Get the transaction ID
                        $transaction_id = $conn->insert_id;
                        
                        // Commit transaction
                        $conn->commit();
                        
                        echo "<p style='color:green;'>Test transaction created successfully! Transaction ID: {$transaction_id}</p>";
                        
                        // Verify the transaction was created
                        $verify_query = "SELECT * FROM transactions WHERE transaction_id = ?";
                        $verify_stmt = $conn->prepare($verify_query);
                        $verify_stmt->bind_param('i', $transaction_id);
                        $verify_stmt->execute();
                        $verify_result = $verify_stmt->get_result();
                        $transaction = $verify_result->fetch_assoc();
                        
                        echo "<h3>Created Transaction:</h3>";
                        echo "<table border='1' cellpadding='5'>";
                        echo "<tr>";
                        foreach ($transaction as $column_name => $value) {
                            echo "<th>" . htmlspecialchars($column_name) . "</th>";
                        }
                        echo "</tr><tr>";
                        foreach ($transaction as $value) {
                            echo "<td>" . htmlspecialchars($value) . "</td>";
                        }
                        echo "</tr></table>";
                        
                    } catch (Exception $e) {
                        $conn->rollback();
                        echo "<p style='color:red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                } else {
                    echo "<p style='color:red;'>Not enough stock available. Cannot create test transaction.</p>";
                }
            } else {
                echo "<p style='color:red;'>Product not found with ID: {$product_id}</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color:red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p style='color:red;'>Invalid input. Please provide a valid product ID and quantity.</p>";
    }
}

echo "<p><a href='pos.php'>Return to POS</a></p>";
?> 
