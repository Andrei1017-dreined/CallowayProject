<?php
// Simple script to check and create the transactions table if needed

// Include database connection
include 'db_connection.php';

// Function to check if a table exists
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result && $result->num_rows > 0;
}

// Check if transactions table exists
if (!tableExists($conn, 'transactions')) {
    echo "<h2>Transactions table does not exist. Creating it now...</h2>";
    
    // SQL to create the transactions table
    $sql = "CREATE TABLE transactions (
        transaction_id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        medicine_id INT(11) NOT NULL,
        quantity INT(11) NOT NULL,
        total_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (medicine_id) REFERENCES products(product_id)
    )";
    
    try {
        if ($conn->query($sql)) {
            echo "<p>Transactions table created successfully!</p>";
        } else {
            echo "<p>Error creating transactions table: " . $conn->error . "</p>";
        }
    } catch (Exception $e) {
        echo "<p>Error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<h2>Transactions table already exists.</h2>";
    
    // Check if it has the required columns
    $result = $conn->query("SHOW COLUMNS FROM transactions");
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    echo "<p>Table structure:</p><ul>";
    foreach ($columns as $column) {
        echo "<li>" . htmlspecialchars($column) . "</li>";
    }
    echo "</ul>";
}

// Check existing records
$countQuery = "SELECT COUNT(*) as count FROM transactions";
$countResult = $conn->query($countQuery);
$count = $countResult->fetch_assoc()['count'];
echo "<p>Number of existing transactions: " . $count . "</p>";

// Done
echo "<p>Check complete. <a href='pos.php'>Return to POS</a></p>";
?> 
