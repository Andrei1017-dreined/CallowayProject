<?php
/**
 * Debug Products Issue
 */

session_start();
require_once 'db_connection.php';
require_once 'Auth.php';

header('Content-Type: text/plain');

echo "========================================\n";
echo "PRODUCTS DEBUG REPORT\n";
echo "========================================\n\n";

// 1. Check Session
echo "1. SESSION CHECK:\n";
echo "-------------------\n";
if (isset($_SESSION['user_id'])) {
    echo "✅ Session exists\n";
    echo "User ID: " . $_SESSION['user_id'] . "\n";
    echo "Username: " . ($_SESSION['username'] ?? 'N/A') . "\n";
    echo "Role ID: " . ($_SESSION['role_id'] ?? 'N/A') . "\n";
    echo "Role Name: " . ($_SESSION['role_name'] ?? 'N/A') . "\n";
} else {
    echo "❌ NO SESSION - You need to login first!\n";
    echo "Login at: http://localhost:8000/login.php\n";
    exit;
}

echo "\n2. AUTH CHECK:\n";
echo "-------------------\n";
$auth = new Auth($conn);
if ($auth->isLoggedIn()) {
    echo "✅ Authenticated\n";
} else {
    echo "❌ Not authenticated\n";
}

echo "\n3. PERMISSION CHECK:\n";
echo "-------------------\n";
$hasPermission = $auth->hasPermission('products.view');
echo "Has 'products.view': " . ($hasPermission ? "✅ YES" : "❌ NO") . "\n";

echo "\n4. DATABASE CHECK:\n";
echo "-------------------\n";
$count = $conn->query("SELECT COUNT(*) as total FROM products");
if ($count) {
    $total = $count->fetch_assoc();
    echo "✅ Total products: " . $total['total'] . "\n";
} else {
    echo "❌ Error: " . $conn->error . "\n";
}

echo "\n5. API SIMULATION:\n";
echo "-------------------\n";
echo "Simulating inventory_api.php call...\n\n";

// Simulate the API call
try {
    $auth->requirePermission('products.view');
    echo "✅ Permission check passed!\n\n";
    
    // Try to fetch products like the API does
    $query = "
        SELECT 
            p.*,
            c.category_name,
            s.supplier_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
        WHERE p.is_active = 1
        LIMIT 10
    ";
    
    $result = $conn->query($query);
    
    if ($result) {
        echo "Query executed successfully!\n";
        echo "Products found: " . $result->num_rows . "\n\n";
        
        if ($result->num_rows > 0) {
            echo "First 5 products:\n";
            $i = 0;
            while ($row = $result->fetch_assoc() && $i < 5) {
                echo "  - " . $row['name'] . " (₱" . $row['price'] . ", Stock: " . $row['stock_quantity'] . ")\n";
                $i++;
            }
        } else {
            echo "❌ No active products found\n";
        }
    } else {
        echo "❌ Query failed: " . $conn->error . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "\n";
}

echo "\n6. CHECKING TABLES:\n";
echo "-------------------\n";

// Check if categories table exists
$cats = $conn->query("SHOW TABLES LIKE 'categories'");
echo "Categories table: " . ($cats && $cats->num_rows > 0 ? "✅ EXISTS" : "❌ MISSING") . "\n";

// Check if suppliers table exists
$sups = $conn->query("SHOW TABLES LIKE 'suppliers'");
echo "Suppliers table: " . ($sups && $sups->num_rows > 0 ? "✅ EXISTS" : "❌ MISSING") . "\n";

// Check if permissions table exists
$perms = $conn->query("SHOW TABLES LIKE 'permissions'");
echo "Permissions table: " . ($perms && $perms->num_rows > 0 ? "✅ EXISTS" : "❌ MISSING") . "\n";

// Check if role_permissions table exists
$role_perms = $conn->query("SHOW TABLES LIKE 'role_permissions'");
echo "Role permissions table: " . ($role_perms && $role_perms->num_rows > 0 ? "✅ EXISTS" : "❌ MISSING") . "\n";

echo "\n========================================\n";
echo "DEBUG COMPLETE\n";
echo "========================================\n";

$conn->close();
?>
