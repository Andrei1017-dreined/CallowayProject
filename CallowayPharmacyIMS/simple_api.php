<?php
/**
 * SIMPLE PRODUCTS API - NO PERMISSION CHECKS
 * Direct database access for getting products
 */

require_once 'db_connection.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Simple session check - just check if user_id exists
session_start();
if (!isset($_SESSION['user_id'])) {
    // Return empty products instead of error - let frontend handle
    echo json_encode([
        'success' => true,
        'data' => [],
        'total' => 0,
        'message' => 'Not logged in'
    ]);
    exit;
}

$action = $_GET['action'] ?? 'get_products';
$limit = intval($_GET['limit'] ?? 1000);
$search = $_GET['search'] ?? '';

try {
    if ($action === 'get_products') {
        $where = "is_active = 1";
        $params = [];
        $types = '';
        
        if ($search) {
            $where .= " AND (name LIKE ? OR sku LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types = 'ss';
        }
        
        $query = "
            SELECT 
                product_id,
                name,
                sku,
                barcode,
                selling_price,
                stock_quantity,
                category as category_name,
                location,
                expiry_date,
                reorder_level,
                is_active
            FROM products
            WHERE $where
            ORDER BY name ASC
            LIMIT $limit
        ";
        
        if (!empty($params)) {
            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($query);
        }
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $products,
            'total' => count($products)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Unknown action'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
