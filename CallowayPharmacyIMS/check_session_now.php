<?php
session_start();
header('Content-Type: text/plain');

echo "=== CURRENT SESSION STATUS ===\n\n";

if (empty($_SESSION)) {
    echo "❌ NO SESSION - You are not logged in!\n";
    exit;
}

foreach ($_SESSION as $key => $value) {
    if ($value === null) {
        echo "$key: NULL ❌ (MISSING!)\n";
    } else {
        echo "$key: $value\n";
    }
}

echo "\n=== PERMISSION CHECK ===\n\n";

require_once 'db_connection.php';
require_once 'Auth.php';

$auth = new Auth($conn);

echo "isLoggedIn(): " . ($auth->isLoggedIn() ? "✅ TRUE" : "❌ FALSE") . "\n";
echo "hasPermission('pos.access'): " . ($auth->hasPermission('pos.access') ? "✅ TRUE" : "❌ FALSE") . "\n";
echo "hasPermission('products.view'): " . ($auth->hasPermission('products.view') ? "✅ TRUE" : "❌ FALSE") . "\n";

echo "\n=== DIAGNOSIS ===\n\n";

if (!isset($_SESSION['role_name'])) {
    echo "❌ PROBLEM: role_name is MISSING from session!\n";
    echo "SOLUTION: You MUST logout and login again!\n";
    echo "\n1. Go to: http://localhost:8000/logout.php\n";
    echo "2. Login with admin/admin123\n";
    echo "3. Then test POS again\n";
} elseif ($_SESSION['role_name'] === 'admin') {
    echo "✅ Session is CORRECT - role_name = 'admin'\n";
    echo "✅ Admin bypass should be working\n";
    echo "If POS still doesn't load, check browser console for errors.\n";
}
?>
