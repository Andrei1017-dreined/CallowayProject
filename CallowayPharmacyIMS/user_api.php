<?php
/**
 * User Management API
 * Handles user CRUD operations, roles, and activity logs
 */

require_once 'db_connection.php';
require_once 'Auth.php';

header('Content-Type: application/json');

$auth = new Auth($conn);

// Check authentication
if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'get_stats':
        if (!$auth->hasPermission('users.view')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
        $activeUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch_assoc()['count'];
        $totalRoles = $conn->query("SELECT COUNT(*) as count FROM roles")->fetch_assoc()['count'];
        $recentActivity = $conn->query("SELECT COUNT(*) as count FROM activity_logs WHERE DATE(activity_time) = CURDATE()")->fetch_assoc()['count'];
        
        echo json_encode([
            'success' => true,
            'data' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'total_roles' => $totalRoles,
                'recent_activity' => $recentActivity
            ]
        ]);
        break;
        
    case 'get_users':
        if (!$auth->hasPermission('users.view')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $query = "SELECT u.*, r.role_name 
                  FROM users u
                  LEFT JOIN roles r ON u.role_id = r.role_id
                  ORDER BY u.created_at DESC";
        
        $result = $conn->query($query);
        $users = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $users
        ]);
        break;
        
    case 'get_user':
        if (!$auth->hasPermission('users.view')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $userId = $_GET['id'] ?? 0;
        
        $stmt = $conn->prepare("SELECT u.*, r.role_name 
                                FROM users u
                                LEFT JOIN roles r ON u.role_id = r.role_id
                                WHERE u.user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if ($user) {
            echo json_encode([
                'success' => true,
                'data' => $user
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'User not found'
            ]);
        }
        break;
        
    case 'create_user':
        if (!$auth->hasPermission('users.create')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $username = $input['username'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $fullName = $input['full_name'] ?? '';
        $roleId = $input['role_id'] ?? null;
        $isActive = $input['is_active'] ?? 1;
        
        // Validation
        if (empty($username) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Username and password are required']);
            exit;
        }
        
        // Check if username exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            exit;
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role_id, is_active) 
                                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiii", $username, $email, $hashedPassword, $fullName, $roleId, $isActive);
        
        if ($stmt->execute()) {
            $auth->logActivity($auth->getCurrentUser()['user_id'], 'CREATE', 'users', "Created user: $username");
            
            echo json_encode([
                'success' => true,
                'message' => 'User created successfully',
                'user_id' => $stmt->insert_id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create user']);
        }
        break;
        
    case 'update_user':
        if (!$auth->hasPermission('users.edit')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $userId = $input['user_id'] ?? 0;
        $username = $input['username'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $fullName = $input['full_name'] ?? '';
        $roleId = $input['role_id'] ?? null;
        $isActive = $input['is_active'] ?? 1;
        
        if (empty($username)) {
            echo json_encode(['success' => false, 'message' => 'Username is required']);
            exit;
        }
        
        // Check if username exists for other users
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
        $stmt->bind_param("si", $username, $userId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            exit;
        }
        
        if (!empty($password)) {
            // Update with new password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("UPDATE users 
                                   SET username = ?, email = ?, password = ?, full_name = ?, role_id = ?, is_active = ?
                                   WHERE user_id = ?");
            $stmt->bind_param("sssiii", $username, $email, $hashedPassword, $fullName, $roleId, $isActive, $userId);
        } else {
            // Update without password change
            $stmt = $conn->prepare("UPDATE users 
                                   SET username = ?, email = ?, full_name = ?, role_id = ?, is_active = ?
                                   WHERE user_id = ?");
            $stmt->bind_param("sssiii", $username, $email, $fullName, $roleId, $isActive, $userId);
        }
        
        if ($stmt->execute()) {
            $auth->logActivity($auth->getCurrentUser()['user_id'], 'UPDATE', 'users', "Updated user: $username");
            
            echo json_encode([
                'success' => true,
                'message' => 'User updated successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update user']);
        }
        break;
        
    case 'delete_user':
        if (!$auth->hasPermission('users.delete')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $userId = $input['user_id'] ?? 0;
        
        // Don't allow deleting current user
        if ($userId == $auth->getCurrentUser()['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
            exit;
        }
        
        // Get username before deletion
        $stmt = $conn->prepare("SELECT username FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $username = $stmt->get_result()->fetch_assoc()['username'] ?? 'Unknown';
        
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute()) {
            $auth->logActivity($auth->getCurrentUser()['user_id'], 'DELETE', 'users', "Deleted user: $username");
            
            echo json_encode([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
        }
        break;
        
    case 'get_roles':
        if (!$auth->hasPermission('users.view')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $query = "SELECT r.*, 
                         (SELECT COUNT(*) FROM users WHERE role_id = r.role_id) as users_count,
                         (SELECT COUNT(*) FROM role_permissions WHERE role_id = r.role_id) as permissions_count
                  FROM roles r
                  ORDER BY r.role_name";
        
        $result = $conn->query($query);
        $roles = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $roles
        ]);
        break;
        
    case 'get_activity':
        if (!$auth->hasPermission('users.view')) {
            echo json_encode(['success' => false, 'message' => 'Permission denied']);
            exit;
        }
        
        $limit = $_GET['limit'] ?? 100;
        
        $query = "SELECT al.*, u.username
                  FROM activity_logs al
                  JOIN users u ON al.user_id = u.user_id
                  ORDER BY al.activity_time DESC
                  LIMIT ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $activities = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $activities
        ]);
        break;
        
    default:
        echo json_encode([
            'success' => false,
            'message' => 'Invalid action'
        ]);
}
?>
