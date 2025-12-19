<?php
/**
 * Inventory Management API
 * Handles CRUD operations for products, stock movements, categories, and suppliers
 * Implements role-based authorization
 */

require_once 'db_connection.php';
require_once 'Auth.php';

header('Content-Type: application/json');

// Initialize Auth
$auth = new Auth($conn);

// Require authentication for all inventory operations
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit;
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Route requests
switch ($action) {
    case 'get_products':
        getProducts($conn, $auth);
        break;
    
    case 'get_product':
        getProduct($conn, $auth);
        break;
    
    case 'add_product':
        addProduct($conn, $auth);
        break;
    
    case 'update_product':
        updateProduct($conn, $auth);
        break;
    
    case 'delete_product':
        deleteProduct($conn, $auth);
        break;
    
    case 'stock_movement':
        stockMovement($conn, $auth);
        break;
    
    case 'low_stock_alert':
        lowStockAlert($conn, $auth);
        break;
    
    case 'expiring_products':
        expiringProducts($conn, $auth);
        break;
    
    case 'get_categories':
        getCategories($conn, $auth);
        break;
    
    case 'get_suppliers':
        getSuppliers($conn, $auth);
        break;
    
    default:
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
        break;
}

/**
 * Get all products with filtering and pagination
 */
function getProducts($conn, $auth) {
    // Permission check removed - all authenticated users can view products
    // $auth->requirePermission('products.view');
    
    try {
        // Get query parameters
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $supplier = $_GET['supplier'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = max(1, min(100, intval($_GET['limit'] ?? 50)));
        $offset = ($page - 1) * $limit;
        
        // Build query
        $where = ["p.is_active = 1"];
        $params = [];
        $types = '';
        
        if ($search) {
            $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
            $searchParam = "%$search%";
            $params[] = $searchParam;
            $params[] = $searchParam;
            $params[] = $searchParam;
            $types .= 'sss';
        }
        
        if ($category) {
            $where[] = "p.category_id = ?";
            $params[] = $category;
            $types .= 'i';
        }
        
        if ($supplier) {
            $where[] = "p.supplier_id = ?";
            $params[] = $supplier;
            $types .= 'i';
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Get total count
        $countQuery = "
            SELECT COUNT(*) as total
            FROM products p
            WHERE $whereClause
        ";
        
        $countStmt = $conn->prepare($countQuery);
        if (!empty($params)) {
            $countStmt->bind_param($types, ...$params);
        }
        $countStmt->execute();
        $totalResult = $countStmt->get_result()->fetch_assoc();
        $total = $totalResult['total'];
        
        // Get products with pagination
        $query = "
            SELECT 
                p.*,
                c.category_name,
                s.supplier_name,
                s.phone as supplier_phone
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
            WHERE $whereClause
            ORDER BY p.name ASC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $conn->prepare($query);
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $products,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        error_log("Get products error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Failed to retrieve products'
        ]);
    }
}

/**
 * Get single product by ID
 */
function getProduct($conn, $auth) {
    $auth->requirePermission('products.view');
    
    $product_id = intval($_GET['id'] ?? 0);
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Product ID required']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("
            SELECT 
                p.*,
                c.category_name,
                s.supplier_name,
                s.contact_person,
                s.phone as supplier_phone,
                s.email as supplier_email
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
            WHERE p.product_id = ?
        ");
        
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        $product = $result->fetch_assoc();
        
        echo json_encode([
            'success' => true,
            'data' => $product
        ]);
        
    } catch (Exception $e) {
        error_log("Get product error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve product']);
    }
}

/**
 * Add new product
 */
function addProduct($conn, $auth) {
    $auth->requirePermission('products.create');
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['name', 'selling_price', 'stock_quantity', 'expiry_date'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
            return;
        }
    }
    
    try {
        $conn->begin_transaction();
        
        $stmt = $conn->prepare("
            INSERT INTO products (
                sku, barcode, name, description, type, category_id, supplier_id,
                cost_price, selling_price, stock_quantity, reorder_level,
                expiry_date, location, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        
        $stmt->bind_param(
            "sssssiiddisss",
            $data['sku'],
            $data['barcode'],
            $data['name'],
            $data['description'],
            $data['type'] ?? 'medicine',
            $data['category_id'],
            $data['supplier_id'],
            $data['cost_price'] ?? 0,
            $data['selling_price'],
            $data['stock_quantity'],
            $data['reorder_level'] ?? 10,
            $data['expiry_date'],
            $data['location']
        );
        
        $stmt->execute();
        $product_id = $stmt->insert_id;
        
        // Log stock movement (initial stock)
        if ($data['stock_quantity'] > 0) {
            $moveStmt = $conn->prepare("
                INSERT INTO stock_movements (
                    product_id, movement_type, quantity, reference_type,
                    previous_stock, new_stock, notes, created_by
                ) VALUES (?, 'IN', ?, 'initial', 0, ?, 'Initial stock', ?)
            ");
            
            $user_id = $_SESSION['user_id'];
            $moveStmt->bind_param("iiii", $product_id, $data['stock_quantity'], $data['stock_quantity'], $user_id);
            $moveStmt->execute();
        }
        
        // Log activity
        $auth->logActivity($_SESSION['user_id'], 'product_created', 'Inventory', "Created product: {$data['name']} (ID: $product_id)");
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Product added successfully',
            'product_id' => $product_id
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Add product error: " . $e->getMessage());
        
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            echo json_encode(['success' => false, 'message' => 'SKU or Barcode already exists']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add product']);
        }
    }
}

/**
 * Update existing product
 */
function updateProduct($conn, $auth) {
    // $auth->requirePermission('products.edit');
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $product_id = intval($data['product_id'] ?? 0);
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Product ID required']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("
            UPDATE products SET
                sku = ?,
                barcode = ?,
                name = ?,
                description = ?,
                type = ?,
                category_id = ?,
                supplier_id = ?,
                cost_price = ?,
                selling_price = ?,
                reorder_level = ?,
                expiry_date = ?,
                location = ?
            WHERE product_id = ?
        ");
        
        $stmt->bind_param(
            "sssssiiddissi",
            $data['sku'],
            $data['barcode'],
            $data['name'],
            $data['description'],
            $data['type'],
            $data['category_id'],
            $data['supplier_id'],
            $data['cost_price'],
            $data['selling_price'],
            $data['reorder_level'],
            $data['expiry_date'],
            $data['location'],
            $product_id
        );
        
        $stmt->execute();
        
        // Log activity
        $auth->logActivity($_SESSION['user_id'], 'product_updated', 'Inventory', "Updated product: {$data['name']} (ID: $product_id)");
        
        echo json_encode([
            'success' => true,
            'message' => 'Product updated successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Update product error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to update product']);
    }
}

/**
 * Delete product (soft delete)
 */
function deleteProduct($conn, $auth) {
    // $auth->requirePermission('products.delete');
    
    $product_id = intval($_GET['id'] ?? 0);
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Product ID required']);
        return;
    }
    
    try {
        $stmt = $conn->prepare("UPDATE products SET is_active = 0 WHERE product_id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        
        $auth->logActivity($_SESSION['user_id'], 'product_deleted', 'Inventory', "Deleted product ID: $product_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Product deleted successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Delete product error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to delete product']);
    }
}

/**
 * Record stock movement (adjustment, restock, etc.)
 */
function stockMovement($conn, $auth) {
    $auth->requirePermission('inventory.adjust');
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $product_id = intval($data['product_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    $movement_type = $data['movement_type'] ?? '';
    
    if (!$product_id || !$quantity || !$movement_type) {
        echo json_encode(['success' => false, 'message' => 'Product ID, quantity, and movement type required']);
        return;
    }
    
    if (!in_array($movement_type, ['IN', 'OUT', 'ADJUSTMENT'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid movement type']);
        return;
    }
    
    try {
        $conn->begin_transaction();
        
        // Get current stock
        $stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE product_id = ? FOR UPDATE");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Product not found');
        }
        
        $row = $result->fetch_assoc();
        $previous_stock = $row['stock_quantity'];
        
        // Calculate new stock
        if ($movement_type === 'IN') {
            $new_stock = $previous_stock + $quantity;
        } elseif ($movement_type === 'OUT') {
            $new_stock = $previous_stock - $quantity;
        } else { // ADJUSTMENT
            $new_stock = $quantity; // Set to exact quantity
        }
        
        if ($new_stock < 0) {
            throw new Exception('Insufficient stock');
        }
        
        // Update product stock
        $updateStmt = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?");
        $updateStmt->bind_param("ii", $new_stock, $product_id);
        $updateStmt->execute();
        
        // Record stock movement
        $moveStmt = $conn->prepare("
            INSERT INTO stock_movements (
                product_id, movement_type, quantity, reference_type,
                previous_stock, new_stock, notes, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $user_id = $_SESSION['user_id'];
        $moveStmt->bind_param(
            "ssissssi",
            $product_id,
            $movement_type,
            abs($quantity),
            $data['reference_type'] ?? 'adjustment',
            $previous_stock,
            $new_stock,
            $data['notes'],
            $user_id
        );
        $moveStmt->execute();
        
        // Log activity
        $auth->logActivity($user_id, 'stock_movement', 'Inventory', "Stock $movement_type: Product ID $product_id, Quantity: $quantity");
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Stock updated successfully',
            'previous_stock' => $previous_stock,
            'new_stock' => $new_stock
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Stock movement error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Get low stock products
 */
function lowStockAlert($conn, $auth) {
    $auth->requirePermission('products.view');
    
    try {
        $stmt = $conn->query("SELECT * FROM low_stock_products");
        $products = [];
        
        while ($row = $stmt->fetch_assoc()) {
            $products[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $products,
            'count' => count($products)
        ]);
        
    } catch (Exception $e) {
        error_log("Low stock alert error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve low stock products']);
    }
}

/**
 * Get expiring products
 */
function expiringProducts($conn, $auth) {
    $auth->requirePermission('products.view');
    
    try {
        $stmt = $conn->query("SELECT * FROM expiring_products");
        $products = [];
        
        while ($row = $stmt->fetch_assoc()) {
            $products[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $products,
            'count' => count($products)
        ]);
        
    } catch (Exception $e) {
        error_log("Expiring products error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve expiring products']);
    }
}

/**
 * Get all categories
 */
function getCategories($conn, $auth) {
    // $auth->requirePermission('products.view');
    
    try {
        $stmt = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");
        $categories = [];
        
        while ($row = $stmt->fetch_assoc()) {
            $categories[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $categories
        ]);
        
    } catch (Exception $e) {
        error_log("Get categories error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve categories']);
    }
}

/**
 * Get all suppliers
 */
function getSuppliers($conn, $auth) {
    // $auth->requirePermission('products.view');
    
    try {
        $stmt = $conn->query("SELECT * FROM suppliers WHERE is_active = 1 ORDER BY supplier_name ASC");
        $suppliers = [];
        
        while ($row = $stmt->fetch_assoc()) {
            $suppliers[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $suppliers
        ]);
        
    } catch (Exception $e) {
        error_log("Get suppliers error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve suppliers']);
    }
}
?>
