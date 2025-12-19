<?php
/**
 * Debug test for process_sale.php
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Testing process_sale.php ===\n\n";

// Test 1: Check if files exist
echo "1. Checking required files...\n";
$files = ['db_connection.php', 'Auth.php', 'process_sale.php'];
foreach ($files as $file) {
    echo "   - $file: " . (file_exists($file) ? "✓ EXISTS" : "✗ MISSING") . "\n";
}

// Test 2: Check database connection
echo "\n2. Testing database connection...\n";
try {
    require_once 'db_connection.php';
    echo "   ✓ Database connection successful\n";
    echo "   - Database: " . $conn->query("SELECT DATABASE()")->fetch_row()[0] . "\n";
} catch (Exception $e) {
    echo "   ✗ Database error: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 3: Check if tables exist
echo "\n3. Checking required tables...\n";
$tables = ['products', 'sales', 'sale_items', 'employees'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    echo "   - $table: " . ($result->num_rows > 0 ? "✓ EXISTS" : "✗ MISSING") . "\n";
}

// Test 4: Check sales table structure
echo "\n4. Checking sales table structure...\n";
$result = $conn->query("DESCRIBE sales");
echo "   Columns: ";
$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}
echo implode(', ', $columns) . "\n";

// Test 5: Check products table structure
echo "\n5. Checking products table structure...\n";
$result = $conn->query("DESCRIBE products");
echo "   Columns: ";
$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}
echo implode(', ', $columns) . "\n";

// Test 6: Check if there are any products
echo "\n6. Checking products...\n";
$result = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
$row = $result->fetch_assoc();
echo "   - Active products: " . $row['count'] . "\n";

// Test 7: Get sample product
if ($row['count'] > 0) {
    $result = $conn->query("SELECT product_id, name, price, stock_quantity FROM products WHERE is_active = 1 LIMIT 1");
    $product = $result->fetch_assoc();
    echo "   - Sample product: ID={$product['product_id']}, Name={$product['name']}, Price=₱{$product['price']}, Stock={$product['stock_quantity']}\n";
}

// Test 8: Check Auth class
echo "\n7. Testing Auth class...\n";
try {
    require_once 'Auth.php';
    $auth = new Auth($conn);
    echo "   ✓ Auth class loaded\n";
    echo "   - Logged in: " . ($auth->isLoggedIn() ? "YES" : "NO") . "\n";
    
    if ($auth->isLoggedIn()) {
        $user = $auth->getCurrentUser();
        echo "   - Current user: {$user['username']} (ID: {$user['user_id']})\n";
        echo "   - Has POS access: " . ($auth->hasPermission('pos.access') ? "YES" : "NO") . "\n";
    }
} catch (Exception $e) {
    echo "   ✗ Auth error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
?>
