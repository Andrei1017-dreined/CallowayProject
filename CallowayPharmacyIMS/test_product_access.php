<?php
/**
 * Test if admin can view products
 */

require_once 'db_connection.php';
require_once 'Auth.php';

// Start session and login as admin
session_start();

// Check if already logged in
if (!isset($_SESSION['user_id'])) {
    echo "❌ Not logged in! Please login first at login.php\n";
    exit;
}

echo "========================================\n";
echo "TESTING PRODUCT ACCESS\n";
echo "========================================\n\n";

echo "Current user: " . ($_SESSION['username'] ?? 'Unknown') . "\n";
echo "Role ID: " . ($_SESSION['role_id'] ?? 'Unknown') . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'Unknown') . "\n\n";

// Initialize Auth
$auth = new Auth($conn);

// Check if logged in
if (!$auth->isLoggedIn()) {
    echo "❌ Authentication failed\n";
    exit;
}

echo "✅ Authenticated successfully\n\n";

// Check products.view permission
echo "Checking 'products.view' permission...\n";
$hasPermission = $auth->hasPermission('products.view');

if ($hasPermission) {
    echo "✅ HAS permission to view products\n\n";
} else {
    echo "❌ NO permission to view products\n\n";
    
    // Show what permissions the user has
    echo "Checking user's role permissions...\n";
    $role_id = $_SESSION['role_id'] ?? 0;
    $perms = $conn->query("
        SELECT p.permission_name 
        FROM role_permissions rp 
        JOIN permissions p ON rp.permission_id = p.permission_id 
        WHERE rp.role_id = $role_id
    ");
    
    if ($perms && $perms->num_rows > 0) {
        echo "User has these permissions:\n";
        while ($perm = $perms->fetch_assoc()) {
            echo "  - " . $perm['permission_name'] . "\n";
        }
    } else {
        echo "User has NO permissions assigned!\n";
    }
}

// Try to fetch products directly
echo "\nTrying to fetch products from database...\n";
$products = $conn->query("SELECT COUNT(*) as total FROM products");
if ($products) {
    $total = $products->fetch_assoc();
    echo "✅ Total products in database: " . $total['total'] . "\n";
} else {
    echo "❌ Error fetching products: " . $conn->error . "\n";
}

$conn->close();
?>
