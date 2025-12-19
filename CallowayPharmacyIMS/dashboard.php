<?php
/**
 * Dashboard - Main Home Page
 * Overview of system metrics, quick actions, and recent activity
 */

require_once 'db_connection.php';
require_once 'Auth.php';

$auth = new Auth($conn);
$auth->requireAuth('login.php');

$currentUser = $auth->getCurrentUser();
$page_title = 'Dashboard';

// Get today's date
$today = date('Y-m-d');
$thisMonth = date('Y-m');

// Fetch key metrics
$stats = [];

// Total Products
$result = $conn->query("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
$stats['total_products'] = $result->fetch_assoc()['count'];

// Low Stock Products (below 20)
$result = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity <= 20 AND is_active = 1");
$stats['low_stock'] = $result->fetch_assoc()['count'];

// Expiring Soon (next 30 days)
$expiryDate = date('Y-m-d', strtotime('+30 days'));
$result = $conn->query("SELECT COUNT(*) as count FROM products WHERE expiry_date BETWEEN '$today' AND '$expiryDate' AND is_active = 1");
$stats['expiring_soon'] = $result ? $result->fetch_assoc()['count'] : 0;

// Today's Sales
$result = $conn->query("SELECT COALESCE(SUM(total), 0) as total FROM sales WHERE DATE(created_at) = '$today'");
$stats['today_sales'] = $result ? $result->fetch_assoc()['total'] : 0;

// This Month's Sales
$result = $conn->query("SELECT COALESCE(SUM(total), 0) as total FROM sales WHERE DATE_FORMAT(created_at, '%Y-%m') = '$thisMonth'");
$stats['month_sales'] = $result ? $result->fetch_assoc()['total'] : 0;

// Total Customers (count from sales)
$result = $conn->query("SELECT COUNT(*) as count FROM sales");
$stats['total_customers'] = $result ? $result->fetch_assoc()['count'] : 0;

// Get recent transactions (last 10)
$recentTransactions = [];
$result = $conn->query("
    SELECT s.sale_id, s.sale_reference, s.total, s.payment_method, s.created_at, s.cashier
    FROM sales s
    ORDER BY s.created_at DESC
    LIMIT 10
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentTransactions[] = $row;
    }
}

// Get top selling products (this month)
$topProducts = [];
$result = $conn->query("
    SELECT p.product_name, SUM(si.quantity) as total_sold, SUM(si.line_total) as revenue
    FROM sale_items si
    JOIN products p ON si.product_id = p.product_id
    JOIN sales s ON si.sale_id = s.sale_id
    WHERE DATE_FORMAT(s.created_at, '%Y-%m') = '$thisMonth'
    GROUP BY p.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $topProducts[] = $row;
    }
}

// Get sales trend (last 7 days)
$salesTrend = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $result = $conn->query("SELECT COALESCE(SUM(total), 0) as total FROM sales WHERE DATE(created_at) = '$date'");
    $salesTrend[] = [
        'date' => date('M d', strtotime($date)),
        'amount' => $result && $result->num_rows > 0 ? $result->fetch_assoc()['total'] : 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Calloway Pharmacy</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="shared-polish.css">
    <link rel="stylesheet" href="polish.css">
    <style>
        body {
            background: var(--bg-color);
            margin: 0;
            padding: 0;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 100px auto 2rem;
            padding: 2rem;
        }
        
        .welcome-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .welcome-section h1 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
        }
        
        .welcome-section p {
            margin: 0;
            opacity: 0.9;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        [data-theme="dark"] .stat-card {
            background: #1e293b;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--accent-color);
        }
        
        .stat-card.primary::before { background: var(--primary-color); }
        .stat-card.success::before { background: var(--secondary-color); }
        .stat-card.warning::before { background: #ff9800; }
        .stat-card.danger::before { background: #e74c3c; }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-color);
            margin: 0.5rem 0;
        }
        
        .stat-label {
            color: var(--text-color);
            opacity: 0.7;
            font-size: 0.9rem;
        }
        
        .stat-change {
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }
        
        .stat-change.positive {
            color: #28a745;
        }
        
        .stat-change.negative {
            color: #e74c3c;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .action-btn {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: var(--text-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        [data-theme="dark"] .action-btn {
            background: #1e293b;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.15);
            border-color: var(--primary-color);
        }
        
        .action-btn-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .action-btn-label {
            font-weight: 600;
        }
        
        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        [data-theme="dark"] .card {
            background: #1e293b;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--input-border);
        }
        
        .card-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-color);
            margin: 0;
        }
        
        .card-action {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .card-action:hover {
            text-decoration: underline;
        }
        
        /* Chart Container */
        .chart-container {
            height: 300px;
            margin-top: 1rem;
        }
        
        /* Transactions List */
        .transaction-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .transaction-item {
            padding: 1rem;
            border-bottom: 1px solid var(--input-border);
            transition: all 0.2s;
        }
        
        .transaction-item:hover {
            background: rgba(10, 116, 218, 0.05);
        }
        
        .transaction-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .transaction-customer {
            font-weight: 600;
            color: var(--text-color);
        }
        
        .transaction-amount {
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .transaction-meta {
            font-size: 0.85rem;
            color: var(--text-color);
            opacity: 0.7;
        }
        
        /* Top Products */
        .product-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: var(--bg-color);
            border-radius: 8px;
            transition: all 0.2s;
        }
        
        .product-item:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .product-info {
            flex: 1;
        }
        
        .product-name {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.25rem;
        }
        
        .product-sales {
            font-size: 0.85rem;
            color: var(--text-color);
            opacity: 0.7;
        }
        
        .product-revenue {
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1.1rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-color);
            opacity: 0.5;
        }
        
        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'header-component.php'; ?>
    
    <div class="dashboard-container">
        <!-- Welcome Section -->
        <div class="welcome-section fade-in">
            <h1>👋 Welcome back, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h1>
            <p>Here's what's happening with your pharmacy today</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card primary fade-in">
                <div class="stat-icon">💰</div>
                <div class="stat-value">₱<?php echo number_format($stats['today_sales'], 2); ?></div>
                <div class="stat-label">Today's Sales</div>
                <div class="stat-change">
                    <small>This Month: ₱<?php echo number_format($stats['month_sales'], 2); ?></small>
                </div>
            </div>
            
            <div class="stat-card success fade-in">
                <div class="stat-icon">📦</div>
                <div class="stat-value"><?php echo number_format($stats['total_products']); ?></div>
                <div class="stat-label">Active Products</div>
            </div>
            
            <div class="stat-card warning fade-in">
                <div class="stat-icon">⚠️</div>
                <div class="stat-value"><?php echo number_format($stats['low_stock']); ?></div>
                <div class="stat-label">Low Stock Items</div>
                <?php if ($stats['low_stock'] > 0): ?>
                <div class="stat-change">
                    <a href="inventory_management.php" style="color: #ff9800; text-decoration: none;">View Items →</a>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="stat-card danger fade-in">
                <div class="stat-icon">📅</div>
                <div class="stat-value"><?php echo number_format($stats['expiring_soon']); ?></div>
                <div class="stat-label">Expiring Soon (30 days)</div>
                <?php if ($stats['expiring_soon'] > 0): ?>
                <div class="stat-change">
                    <a href="expiry-monitoring.php" style="color: #e74c3c; text-decoration: none;">Check Now →</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="pos.php" class="action-btn ripple-effect">
                <div class="action-btn-icon">🛒</div>
                <div class="action-btn-label">New Sale</div>
            </a>
            <a href="inventory_management.php" class="action-btn ripple-effect">
                <div class="action-btn-icon">➕</div>
                <div class="action-btn-label">Add Product</div>
            </a>
            <a href="reports.php" class="action-btn ripple-effect">
                <div class="action-btn-icon">📊</div>
                <div class="action-btn-label">View Reports</div>
            </a>
            <a href="user_management.php" class="action-btn ripple-effect">
                <div class="action-btn-icon">👥</div>
                <div class="action-btn-label">Manage Users</div>
            </a>
        </div>
        
        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Transactions -->
            <div class="card fade-in">
                <div class="card-header">
                    <h2 class="card-title">📋 Recent Transactions</h2>
                    <a href="reports.php" class="card-action">View All →</a>
                </div>
                
                <?php if (count($recentTransactions) > 0): ?>
                <div class="transaction-list">
                    <?php foreach ($recentTransactions as $transaction): ?>
                    <div class="transaction-item">
                        <div class="transaction-header">
                            <span class="transaction-customer">
                                <?php echo htmlspecialchars($transaction['sale_reference']); ?>
                            </span>
                            <span class="transaction-amount">
                                ₱<?php echo number_format($transaction['total'], 2); ?>
                            </span>
                        </div>
                        <div class="transaction-meta">
                            #<?php echo $transaction['sale_id']; ?> • 
                            <?php echo ucfirst($transaction['payment_method']); ?> • 
                            <?php echo htmlspecialchars($transaction['cashier']); ?> • 
                            <?php echo date('M d, Y g:i A', strtotime($transaction['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <div>No transactions yet today</div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Top Products -->
            <div class="card fade-in">
                <div class="card-header">
                    <h2 class="card-title">🏆 Top Selling Products</h2>
                    <a href="reports.php" class="card-action">See More →</a>
                </div>
                
                <?php if (count($topProducts) > 0): ?>
                <div class="product-list">
                    <?php foreach ($topProducts as $product): ?>
                    <div class="product-item">
                        <div class="product-info">
                            <div class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></div>
                            <div class="product-sales"><?php echo number_format($product['total_sold']); ?> units sold</div>
                        </div>
                        <div class="product-revenue">
                            ₱<?php echo number_format($product['revenue'], 2); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <div>No sales data for this month</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Sales Chart -->
        <div class="card fade-in" style="margin-top: 2rem;">
            <div class="card-header">
                <h2 class="card-title">📈 Sales Trend (Last 7 Days)</h2>
            </div>
            <canvas id="salesChart"></canvas>
        </div>
    </div>
    
    <script src="theme.js"></script>
    <script src="shared-polish.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Sales Trend Chart
        const salesData = <?php echo json_encode($salesTrend); ?>;
        
        const ctx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: salesData.map(d => d.date),
                datasets: [{
                    label: 'Sales (₱)',
                    data: salesData.map(d => d.amount),
                    borderColor: '#0a74da',
                    backgroundColor: 'rgba(10, 116, 218, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#0a74da',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '₱' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value;
                            }
                        }
                    }
                }
            }
        });
        
        // Keyboard Shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+1 - Go to POS
            if (e.ctrlKey && e.key === '1') {
                e.preventDefault();
                window.location.href = 'pos.php';
            }
            // Ctrl+2 - Go to Inventory
            if (e.ctrlKey && e.key === '2') {
                e.preventDefault();
                window.location.href = 'inventory_management.php';
            }
            // Ctrl+3 - Go to Reports
            if (e.ctrlKey && e.key === '3') {
                e.preventDefault();
                window.location.href = 'reports.php';
            }
            // F5 - Refresh
            if (e.key === 'F5') {
                // Allow default refresh
            }
        });
        
        // Show toast on page load if there are alerts
        <?php if ($stats['low_stock'] > 0): ?>
        setTimeout(() => {
            toast.warning('You have <?php echo $stats['low_stock']; ?> products with low stock');
        }, 1000);
        <?php endif; ?>
        
        <?php if ($stats['expiring_soon'] > 0): ?>
        setTimeout(() => {
            toast.warning('<?php echo $stats['expiring_soon']; ?> products expiring in 30 days');
        }, 2000);
        <?php endif; ?>
    </script>
    <script src="global-polish.js"></script>
    <script src="dashboard-polish.js"></script>
</body>
</html>
