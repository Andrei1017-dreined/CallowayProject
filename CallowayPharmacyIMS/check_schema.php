<?php
require 'db_connection.php';

try {
    $result = $conn->query("DESCRIBE employees");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo $row['Field'] . "\n";
        }
    } else {
        echo "Error describing table: " . $conn->error;
    }

    // Temporary script to check the schema of the `transactions` table
    $result = $conn->query('SHOW CREATE TABLE transactions');
    if ($result) {
        $row = $result->fetch_assoc();
        echo $row['Create Table'];
    } else {
        echo "Error: " . $conn->error;
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}

$conn->close();
