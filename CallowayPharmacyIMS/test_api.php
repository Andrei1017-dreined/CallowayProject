<?php
/**
 * Test API Endpoint
 */

session_start();
require_once 'db_connection.php';
require_once 'Auth.php';

header('Content-Type: application/json');

$auth = new Auth($conn);

// Check if logged in
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Not logged in',
        'session' => [
            'has_user_id' => isset($_SESSION['user_id']),
            'has_role_name' => isset($_SESSION['role_name'])
        ]
    ]);
    exit;
}

// Check permission
$hasPermission = $auth->hasPermission('products.view');

// Get products count
$count = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$total = $count ? $count->fetch_assoc()['total'] : 0;

// Return debug info
echo json_encode([
    'success' => true,
    'message' => 'API Test',
    'session' => [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role_id' => $_SESSION['role_id'] ?? null,
        'role_name' => $_SESSION['role_name'] ?? null
    ],
    'permission' => [
        'has_products_view' => $hasPermission,
        'check_passed' => $hasPermission ? 'YES' : 'NO'
    ],
    'database' => [
        'total_products' => $total
    ]
]);
?>
