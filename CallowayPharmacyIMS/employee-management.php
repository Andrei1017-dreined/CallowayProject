<?php
// Start output buffering to prevent header issues
ob_start();

// Show all errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_connection.php';

// Function to log errors
function logError($message) {
    error_log(date('Y-m-d H:i:s') . " - " . $message . "\n", 3, "error.log");
}

if ($conn->connect_error) {
    logError("Database connection failed: " . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

// Create employees table if it doesn't exist
$create_table_sql = "CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    role VARCHAR(50) NOT NULL,
    shift_start TIME NOT NULL,
    shift_end TIME NOT NULL,
    on_leave TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (!$conn->query($create_table_sql)) {
    logError("Error creating table: " . $conn->error);
    die("Error creating table: " . $conn->error);
}

// Check if the request is AJAX
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Handle POST requests
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $response = array('success' => false, 'message' => '', 'html' => '');

    try {
        // Add new employee
        if (isset($_POST['add_employee'])) {
            $name = trim($_POST['name'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $shift_start = trim($_POST['shift_start'] ?? '');
            $shift_end = trim($_POST['shift_end'] ?? '');

            if (empty($name) || empty($role) || empty($shift_start) || empty($shift_end)) {
                throw new Exception("All fields are required");
            }

            $stmt = $conn->prepare("INSERT INTO employees (name, role, shift_start, shift_end) VALUES (?, ?, ?, ?)");
            if (!$stmt) {
                throw new Exception("Failed to prepare statement: " . $conn->error);
            }

            $stmt->bind_param('ssss', $name, $role, $shift_start, $shift_end);
            if (!$stmt->execute()) {
                throw new Exception("Error adding employee: " . $stmt->error);
            }

            $response['success'] = true;
            $response['message'] = "Employee added successfully";
            $stmt->close();
        }

        // Remove employee
        if (isset($_POST['remove_employee'])) {
            $id = intval($_POST['remove_employee']);
            
            $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Failed to prepare delete statement: " . $conn->error);
            }

            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                throw new Exception("Error removing employee: " . $stmt->error);
            }

            if ($stmt->affected_rows === 0) {
                throw new Exception("Employee not found or already removed");
            }

            $response['success'] = true;
            $response['message'] = "Employee removed successfully";
            $stmt->close();
        }

        // Toggle leave status
        if (isset($_POST['toggle_leave'])) {
            $id = intval($_POST['toggle_leave']);
            
            // Start transaction
            $conn->begin_transaction();

            // Get current status
            $stmt = $conn->prepare("SELECT on_leave FROM employees WHERE id = ? FOR UPDATE");
            if (!$stmt) {
                throw new Exception("Failed to prepare select statement: " . $conn->error);
            }

            $stmt->bind_param('i', $id);
            if (!$stmt->execute()) {
                throw new Exception("Error getting employee status: " . $stmt->error);
            }

            $result = $stmt->get_result();
            if ($result->num_rows === 0) {
                throw new Exception("Employee not found");
            }

            $row = $result->fetch_assoc();
            $new_status = $row['on_leave'] ? 0 : 1;
            $stmt->close();

            // Update status
            $update_stmt = $conn->prepare("UPDATE employees SET on_leave = ? WHERE id = ?");
            if (!$update_stmt) {
                throw new Exception("Failed to prepare update statement: " . $conn->error);
            }

            $update_stmt->bind_param('ii', $new_status, $id);
            if (!$update_stmt->execute()) {
                throw new Exception("Error updating leave status: " . $update_stmt->error);
            }

            if ($update_stmt->affected_rows === 0) {
                throw new Exception("No changes made to leave status");
            }

            $conn->commit();
            $response['success'] = true;
            $response['message'] = "Leave status updated successfully";
            $update_stmt->close();
        }

    } catch (Exception $e) {
        if (isset($conn) && $conn->connect_errno === 0) {
            $conn->rollback();
        }
        logError($e->getMessage());
        $response['success'] = false;
        $response['message'] = $e->getMessage();
    }

    // Add the updated table HTML to the response
    if ($response['success']) {
        $response['html'] = render_employee_table($conn);
    }

    // Send JSON response for AJAX requests
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    // Redirect for regular form submissions
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Function to render employee table
function render_employee_table($conn) {
    $query = "SELECT id, name, role, shift_start, shift_end, on_leave FROM employees ORDER BY id DESC";
    $result = $conn->query($query);
    
    ob_start();
    ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Role</th>
                <th>Shift Schedule</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): 
                    $rowClass = $row['on_leave'] ? 'on-leave' : '';
                    $roleClass = strtolower($row['role']);
                ?>
                <tr class="<?= $rowClass ?>">
                    <td><?= htmlspecialchars($row['id']) ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td>
                        <span class="role-badge <?= $roleClass ?>">
                            <?= htmlspecialchars(ucfirst($row['role'])) ?>
                        </span>
                    </td>
                    <td>
                        <?= date('h:i A', strtotime($row['shift_start'])) ?> - 
                        <?= date('h:i A', strtotime($row['shift_end'])) ?>
                    </td>
                    <td>
                        <?php if ($row['on_leave']): ?>
                            <span class="status-badge on-leave">On Leave</span>
                        <?php else: ?>
                            <span class="status-badge active">Active</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <form method="POST" class="toggle-leave-form">
                                <button type="submit" name="toggle_leave" value="<?= (int)$row['id'] ?>" class="toggle-leave-button" onclick="return handleToggleLeave(this);">
                                    <?= $row['on_leave'] ? 'Mark Active' : 'Put on Leave' ?>
                                </button>
                            </form>
                            <form method="POST" class="remove-employee-form">
                                <button type="submit" name="remove_employee" value="<?= (int)$row['id'] ?>" class="remove-button" onclick="return handleRemoveEmployee(this);">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    </svg>
                                    Remove
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding: 2rem;">
                        <div class="empty-state">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <p>No employees found</p>
                            <small>Add your first employee using the form above</small>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
    return ob_get_clean();
}

// Create a helper file for rendering the employee table for AJAX responses
$render_employee_table_content = '<?php
// This file is used to render the employee table for AJAX responses
if (!function_exists("render_employee_table")) {
    include_once("employee-management.php");
}
echo render_employee_table($conn);
?>';

$render_file_path = __DIR__ . '/render_employee_table.php';
if (!file_exists($render_file_path)) {
    file_put_contents($render_file_path, $render_employee_table_content);
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
<title>Employee Management - Calloway Pharmacy</title>
<link rel="stylesheet" href="styles.css">
<link rel="stylesheet" href="polish.css">
<style>
  body {
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--bg-color);
    color: var(--text-color);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0;
    position: relative;
    transition: background-color var(--animation-duration) ease, color var(--animation-duration) ease;
  }

  main {
    width: 100%;
    max-width: 1200px;
    margin: 100px auto 50px;
    padding: 0 2rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    animation: fadeIn 0.8s ease-out;
  }

  @keyframes fadeIn {
    from {
      opacity: 0;
      transform: translateY(20px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  h2 {
    font-weight: 700;
    font-size: 1.8rem;
    color: var(--primary-color);
    margin: 0 0 1.5rem 0;
    text-align: center;
    position: relative;
  }

  h2:after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background-color: var(--primary-color);
    border-radius: 3px;
  }

  .card {
    background: var(--card-bg);
    border-radius: 15px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
    width: 100%;
    margin-bottom: 2rem;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid var(--table-border);
    animation: fadeIn 1s ease-out;
    animation-fill-mode: both;
  }

  .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
  }

  .card-header {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    padding: 1.5rem 2rem;
    font-weight: 700;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .card-header svg {
    margin-right: 10px;
  }

  .card-body {
    padding: 1.5rem 2rem;
  }
  
  .form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 1.5rem;
  }

  .form-group {
    margin-bottom: 1.5rem;
  }

  .form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    font-size: 0.95rem;
    color: var(--text-color);
  }

  .form-group input, .form-group select {
    width: 100%;
    padding: 0.8rem 1rem;
    border-radius: 8px;
    border: 1px solid var(--input-border);
    background: var(--card-bg);
    color: var(--text-color);
    font-size: 1rem;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
  }

  .form-group input:focus, .form-group select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.25);
  }

  .btn {
    padding: 0.8rem 2rem;
    border: none;
    border-radius: 30px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.25);
    margin-top: 1rem;
  }

  .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(52, 152, 219, 0.35);
  }

  .btn svg {
    margin-right: 8px;
  }

  table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 2rem;
  }

  thead th {
    background-color: var(--table-header-bg);
    color: var(--text-color);
    padding: 1rem 1.5rem;
    font-weight: 700;
    text-align: left;
    font-size: 0.95rem;
    position: sticky;
    top: 0;
    z-index: 10;
    border-bottom: 1px solid var(--table-border);
  }

  tbody td {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--table-border);
    transition: background-color 0.2s ease;
  }

  tbody tr:hover {
    background-color: var(--hover-bg);
  }

  tr.on-leave {
    background-color: rgba(255, 152, 0, 0.08);
  }

  tr.on-leave:hover {
    background-color: rgba(255, 152, 0, 0.15);
  }

  .action-buttons {
    display: flex;
    gap: 0.5rem;
  }

  .toggle-leave-button {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 30px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
  }
  
  .toggle-leave-button:hover {
    background: linear-gradient(135deg, #e67e22, #d35400);
    transform: translateY(-2px);
  }

  .remove-button {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 30px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
  }

  .remove-button:hover {
    background: linear-gradient(135deg, #c0392b, #a93226);
    transform: translateY(-2px);
  }

  @media (max-width: 768px) {
    main {
      padding: 0 1rem;
    }
    
    .card {
    margin-bottom: 1.5rem;
  }

    .card-body {
      padding: 1.2rem;
    }
    
    table {
      display: block;
      overflow-x: auto;
    }
  }

  /* Add notification styles */
  .notification {
    position: fixed;
    top: 80px;
    right: 20px;
    padding: 15px 20px;
    border-radius: 8px;
    color: white;
    font-weight: 500;
    z-index: 9999;
    box-shadow: 0 5px 15px rgba(0,0,0,0.15);
    transform: translateX(150%);
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    max-width: 350px;
  }

  .notification.show {
    transform: translateX(0);
  }

  .notification.success {
    background: linear-gradient(135deg, #27ae60, #2ecc71);
  }

  .notification.error {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
  }

  .notification.warning {
    background: linear-gradient(135deg, #f39c12, #e67e22);
  }

  /* Add loading spinner */
  .loading-spinner {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
      width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
  }

  .spinner {
    width: 50px;
    height: 50px;
    border: 5px solid #f3f3f3;
    border-top: 5px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
  }

  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  /* Improve form validation styles */
  .form-group.error input {
    border-color: #e74c3c;
  }

  .form-group .error-message {
    color: #e74c3c;
    font-size: 0.85rem;
    margin-top: 0.3rem;
    display: none;
  }

  .form-group.error .error-message {
    display: block;
  }

  /* Add role badges */
  .role-badge {
    display: inline-block;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: capitalize;
  }

  .role-badge.pharmacist {
    background-color: #3498db;
    color: white;
  }

  .role-badge.cashier {
    background-color: #2ecc71;
    color: white;
  }

  .role-badge.staff {
    background-color: #f39c12;
    color: white;
  }

  /* Status badges */
  .status-badge {
    display: inline-block;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
  }

  .status-badge.active {
    background-color: #27ae60;
    color: white;
  }

  .status-badge.on-leave {
    background-color: #f39c12;
    color: white;
  }

  /* Empty state */
  .empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 2rem;
    color: var(--text-color);
    opacity: 0.7;
  }

  .empty-state svg {
    margin-bottom: 1rem;
    color: var(--text-color);
  }

  .empty-state p {
    font-size: 1.1rem;
    font-weight: 600;
    margin: 0 0 0.5rem 0;
  }

  .empty-state small {
    font-size: 0.9rem;
  }

  /* Improve action buttons */
  .action-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
  }

  .toggle-leave-button, .remove-button {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border: none;
    border-radius: 30px;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  .toggle-leave-button {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
  }

  .toggle-leave-button:hover {
    background: linear-gradient(135deg, #e67e22, #d35400);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(230, 126, 34, 0.2);
  }

  .remove-button {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
  }

  .remove-button:hover {
    background: linear-gradient(135deg, #c0392b, #a93226);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(231, 76, 60, 0.2);
  }

  .remove-button svg {
    width: 16px;
    height: 16px;
  }

  /* Improve table row transitions */
  tbody tr {
    transition: all 0.3s ease;
  }

  tr.on-leave {
    background-color: rgba(243, 156, 18, 0.08);
  }

  tr.on-leave:hover {
    background-color: rgba(243, 156, 18, 0.15);
  }

  /* Add animation for new rows */
  @keyframes highlightRow {
    0% {
        background-color: rgba(52, 152, 219, 0.2);
    }
    100% {
        background-color: transparent;
    }
  }

  .highlight-new {
    animation: highlightRow 2s ease-out;
  }

  /* Responsive improvements */
  @media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .toggle-leave-button, .remove-button {
    width: 100%;
        justify-content: center;
    }
    
    table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
    }
    
    td, th {
        min-width: 120px;
    }
    
    .role-badge, .status-badge {
        white-space: nowrap;
    }
  }

  /* Dark theme adjustments */
  [data-theme="dark"] .empty-state {
    opacity: 0.5;
  }

  [data-theme="dark"] tr.on-leave {
    background-color: rgba(243, 156, 18, 0.15);
  }

  [data-theme="dark"] tr.on-leave:hover {
    background-color: rgba(243, 156, 18, 0.25);
  }
</style>
</head>
<body>
<?php 
$page_title = 'Employee Management';
include 'header-component.php'; 
?>

<main style="margin-top: 80px;">
    <div class="card">
      <div class="card-header">
        <div>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: inline-block; vertical-align: middle; margin-right: 8px;">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
          </svg>
          Add New Employee
  </div>
    </div>
      <div class="card-body">
        <form id="addEmployeeForm" method="POST" onsubmit="return handleAddEmployee(this);">
          <div class="form-grid">
            <div class="form-group">
              <label for="name">Employee Name</label>
              <input type="text" id="name" name="name" required maxlength="100" placeholder="Enter full name">
              <div class="error-message"></div>
            </div>
            <div class="form-group">
              <label for="role">Role</label>
              <select id="role" name="role" required>
                <option value="">Select role</option>
                <option value="pharmacist">Pharmacist</option>
                <option value="cashier">Cashier</option>
                <option value="staff">Staff</option>
              </select>
              <div class="error-message"></div>
            </div>
            <div class="form-group">
              <label for="shift_start">Shift Start</label>
              <input type="time" id="shift_start" name="shift_start" required>
              <div class="error-message"></div>
            </div>
            <div class="form-group">
              <label for="shift_end">Shift End</label>
              <input type="time" id="shift_end" name="shift_end" required>
              <div class="error-message"></div>
            </div>
          </div>
          
          <button type="submit" name="add_employee" class="btn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <line x1="12" y1="5" x2="12" y2="19"></line>
              <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Add Employee
                </button>
              </form>
            </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: inline-block; vertical-align: middle; margin-right: 8px;">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
          </svg>
          Employee List
        </div>
      </div>
      <div class="card-body" id="employeeTableContainer">
        <?php echo render_employee_table($conn); ?>
      </div>
    </div>
</main>

  <div class="loading-spinner">
    <div class="spinner"></div>
  </div>

  <?php include 'footer-component.php'; ?>
  <?php include 'pills-background.php'; ?>

  <script src="theme.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show loading spinner
    function showLoading() {
        document.querySelector('.loading-spinner').style.display = 'flex';
    }

    // Hide loading spinner
    function hideLoading() {
        document.querySelector('.loading-spinner').style.display = 'none';
    }

    // Show notification
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.classList.add('show');
        }, 10);

        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 400);
        }, 5000);
    }

    // Handle add employee form submission
    document.getElementById('addEmployeeForm').addEventListener('submit', function(e) {
        e.preventDefault();
        showLoading();

        const formData = new FormData(this);
        formData.append('add_employee', '1');

        fetch('employee-management.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('employeeTableContainer').innerHTML = data.html;
                showNotification(data.message, 'success');
                this.reset(); // Reset form
            } else {
                showNotification(data.message || 'Error adding employee', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error adding employee', 'error');
        })
        .finally(() => {
            hideLoading();
            attachEventListeners();
        });
    });

    // Remove employee function
    function removeEmployee(button) {
        if (!confirm('Are you sure you want to remove this employee?')) {
            return false;
        }

        showLoading();
        const formData = new FormData();
        formData.append('remove_employee', button.value);

        fetch('employee-management.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('employeeTableContainer').innerHTML = data.html;
                showNotification(data.message, 'success');
            } else {
                showNotification(data.message || 'Error removing employee', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error removing employee', 'error');
        })
        .finally(() => {
            hideLoading();
            attachEventListeners();
        });

        return false;
    }

    // Toggle leave function
    function toggleLeave(button) {
        showLoading();
        const formData = new FormData();
        formData.append('toggle_leave', button.value);

        fetch('employee-management.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('employeeTableContainer').innerHTML = data.html;
                showNotification(data.message, 'success');
            } else {
                showNotification(data.message || 'Error updating leave status', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error updating leave status', 'error');
        })
        .finally(() => {
            hideLoading();
            attachEventListeners();
        });

        return false;
    }

    // Function to attach event listeners
    function attachEventListeners() {
        // Remove employee buttons
        document.querySelectorAll('.remove-button').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                return removeEmployee(this);
            };
        });

        // Toggle leave buttons
        document.querySelectorAll('.toggle-leave-button').forEach(button => {
            button.onclick = function(e) {
                e.preventDefault();
                return toggleLeave(this);
            };
        });
    }

    // Initial attachment of event listeners
    attachEventListeners();
});
</script>
<script src="global-polish.js"></script>
</body>
</html>
<?php
// End output buffering
ob_end_flush();
?>
