<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing components...\n";

// Test 1: Database
echo "1. Testing database connection...\n";
try {
    require_once 'db_connection.php';
    echo "✅ Database OK\n";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
    exit;
}

// Test 2: Auth
echo "2. Testing Auth class...\n";
try {
    require_once 'Auth.php';
    $auth = new Auth($conn);
    echo "✅ Auth OK\n";
    
    if ($auth->isLoggedIn()) {
        echo "✅ User is logged in\n";
        $user = $auth->getCurrentUser();
        print_r($user);
    } else {
        echo "⚠️ No user logged in\n";
    }
} catch (Exception $e) {
    echo "❌ Auth error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit;
}

echo "\n✅ All tests passed!\n";
?>
