<?php
/**
 * Reports & Analytics Dashboard
 * Sales reports, inventory analytics, financial summaries
 */

require_once 'db_connection.php';
require_once 'Auth.php';

$auth = new Auth($conn);
$auth->requireAuth('login.php');

if (!$auth->hasPermission('reports.sales') && !$auth->hasPermission('reports.inventory')) {
    die('<h1>Access Denied</h1><p>You do not have permission to access reports.</p>');
}

$currentUser = $auth->getCurrentUser();
$page_title = 'Reports & Analytics';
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .reports-container {
            max-width: 1400px;
            margin: 100px auto 2rem;
            padding: 2rem;
        }
        
        .reports-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .reports-header h1 {
            color: var(--primary-color);
            font-size: 2rem;
            margin: 0;
        }
        
        .date-range-selector {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }
        
        [data-theme="dark"] .date-range-selector {
            background: #1e293b;
        }
        
        .date-input {
            padding: 0.75rem;
            border: 2px solid var(--input-border);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--bg-color);
            color: var(--text-color);
        }
        
        .quick-range-btn {
            padding: 0.75rem 1.5rem;
            border: 2px solid var(--primary-color);
            background: transparent;
            color: var(--primary-color);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .quick-range-btn:hover,
        .quick-range-btn.active {
            background: var(--primary-color);
            color: white;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }
        
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        [data-theme="dark"] .metric-card {
            background: #1e293b;
        }
        
        .metric-card h3 {
            margin: 0 0 0.5rem;
            font-size: 0.9rem;
            color: var(--text-color);
            opacity: 0.8;
            text-transform: uppercase;
        }
        
        .metric-card .value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0.5rem 0;
        }
        
        .metric-card .change {
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .change.positive {
            color: #28a745;
        }
        
        .change.negative {
            color: #dc3545;
        }
        
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .report-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        [data-theme="dark"] .report-card {
            background: #1e293b;
        }
        
        .report-card h2 {
            margin: 0 0 1.5rem;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .chart-container {
            width: 100%;
            height: 300px;
            position: relative;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 2px solid var(--primary-color);
            color: var(--primary-color);
            font-weight: 600;
        }
        
        table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--input-border);
        }
        
        table tr:hover {
            background: var(--dropdown-hover);
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--input-border);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--primary-color);
            transition: width 0.5s ease;
        }
        
        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--text-color);
        }
        
        .export-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        @media (max-width: 768px) {
            .reports-grid {
                grid-template-columns: 1fr;
            }
            
            .date-range-selector {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
    <?php include 'header-component.php'; ?>
    
    <div class="reports-container">
        <div class="reports-header">
            <h1>📊 Reports & Analytics</h1>
        </div>
        
        <!-- Date Range Selector -->
        <div class="date-range-selector">
            <label><strong>Period:</strong></label>
            <button class="quick-range-btn active" onclick="setQuickRange('today')">Today</button>
            <button class="quick-range-btn" onclick="setQuickRange('week')">This Week</button>
            <button class="quick-range-btn" onclick="setQuickRange('month')">This Month</button>
            <button class="quick-range-btn" onclick="setQuickRange('year')">This Year</button>
            <input type="date" class="date-input" id="startDate">
            <span>to</span>
            <input type="date" class="date-input" id="endDate">
            <button class="btn btn-primary" onclick="loadReports()">Generate</button>
            <button class="btn btn-secondary" onclick="exportAllReports()">📥 Export All</button>
        </div>
        
        <!-- Key Metrics -->
        <div class="metrics-grid">
            <div class="metric-card">
                <h3>💰 Total Revenue</h3>
                <div class="value" id="totalRevenue">₱0.00</div>
                <div class="change positive" id="revenueChange">
                    <span>▲ 0%</span> vs previous period
                </div>
            </div>
            
            <div class="metric-card">
                <h3>🛒 Total Sales</h3>
                <div class="value" id="totalSales">0</div>
                <div class="change positive" id="salesChange">
                    <span>▲ 0%</span> vs previous period
                </div>
            </div>
            
            <div class="metric-card">
                <h3>📦 Products Sold</h3>
                <div class="value" id="productsSold">0</div>
                <div class="change" id="productsSoldChange">
                    <span>▲ 0%</span> vs previous period
                </div>
            </div>
            
            <div class="metric-card">
                <h3>💵 Avg Transaction</h3>
                <div class="value" id="avgTransaction">₱0.00</div>
                <div class="change" id="avgTransactionChange">
                    <span>▲ 0%</span> vs previous period
                </div>
            </div>
        </div>
        
        <!-- Reports Grid -->
        <div class="reports-grid">
            <!-- Top Selling Products -->
            <?php if ($auth->hasPermission('reports.sales')): ?>
            <div class="report-card">
                <h2>🏆 Top Selling Products</h2>
                <table id="topProductsTable">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Product</th>
                            <th>Qty Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="4" class="loading">Loading...</td></tr>
                    </tbody>
                </table>
                <div class="export-actions">
                    <button class="btn btn-secondary btn-small" onclick="exportReport('top-products')">Export CSV</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Sales by Category -->
            <?php if ($auth->hasPermission('reports.sales')): ?>
            <div class="report-card">
                <h2>📂 Sales by Category</h2>
                <div id="categoryChart">
                    <table id="categoryTable">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Sales</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="3" class="loading">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="export-actions">
                    <button class="btn btn-secondary btn-small" onclick="exportReport('category-sales')">Export CSV</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Low Stock Alert -->
            <?php if ($auth->hasPermission('reports.inventory')): ?>
            <div class="report-card">
                <h2>⚠️ Low Stock Alerts</h2>
                <table id="lowStockTable">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Stock</th>
                            <th>Reorder Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="3" class="loading">Loading...</td></tr>
                    </tbody>
                </table>
                <div class="export-actions">
                    <button class="btn btn-secondary btn-small" onclick="exportReport('low-stock')">Export CSV</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Expiring Products -->
            <?php if ($auth->hasPermission('reports.inventory')): ?>
            <div class="report-card">
                <h2>📅 Expiring Products (30 Days)</h2>
                <table id="expiringTable">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Expiry Date</th>
                            <th>Days Left</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="3" class="loading">Loading...</td></tr>
                    </tbody>
                </table>
                <div class="export-actions">
                    <button class="btn btn-secondary btn-small" onclick="exportReport('expiring')">Export CSV</button>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Inventory Value -->
            <?php if ($auth->hasPermission('reports.inventory')): ?>
            <div class="report-card">
                <h2>💎 Inventory Value</h2>
                <div style="margin: 2rem 0;">
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span><strong>Total Cost Value:</strong></span>
                            <span id="totalCostValue" style="color: var(--primary-color); font-weight: 700;">₱0.00</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" id="costProgress" style="width: 0%;"></div>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span><strong>Total Selling Value:</strong></span>
                            <span id="totalSellingValue" style="color: var(--secondary-color); font-weight: 700;">₱0.00</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" id="sellingProgress" style="width: 0%; background: var(--secondary-color);"></div>
                        </div>
                    </div>
                    
                    <div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span><strong>Potential Profit:</strong></span>
                            <span id="potentialProfit" style="color: #28a745; font-weight: 700;">₱0.00</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" id="profitProgress" style="width: 0%; background: #28a745;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Top Cashiers -->
            <?php if ($auth->hasPermission('reports.sales')): ?>
            <div class="report-card">
                <h2>👤 Top Cashiers</h2>
                <table id="cashiersTable">
                    <thead>
                        <tr>
                            <th>Cashier</th>
                            <th>Sales</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="3" class="loading">Loading...</td></tr>
                    </tbody>
                </table>
                <div class="export-actions">
                    <button class="btn btn-secondary btn-small" onclick="exportReport('cashiers')">Export CSV</button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="theme.js"></script>
    <script>
        // Initialize date range to today
        document.addEventListener('DOMContentLoaded', function() {
            setQuickRange('today');
            loadReports();
        });
        
        // Set quick date ranges
        function setQuickRange(range) {
            const today = new Date();
            const endDate = new Date();
            let startDate = new Date();
            
            // Remove active class from all buttons
            document.querySelectorAll('.quick-range-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Add active class to clicked button
            event.target.classList.add('active');
            
            switch(range) {
                case 'today':
                    startDate = new Date();
                    break;
                case 'week':
                    startDate.setDate(today.getDate() - 7);
                    break;
                case 'month':
                    startDate.setMonth(today.getMonth() - 1);
                    break;
                case 'year':
                    startDate.setFullYear(today.getFullYear() - 1);
                    break;
            }
            
            document.getElementById('startDate').value = formatDateInput(startDate);
            document.getElementById('endDate').value = formatDateInput(endDate);
            
            loadReports();
        }
        
        // Format date for input
        function formatDateInput(date) {
            return date.toISOString().split('T')[0];
        }
        
        // Load all reports
        async function loadReports() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            
            await Promise.all([
                loadMetrics(startDate, endDate),
                loadTopProducts(startDate, endDate),
                loadCategorySales(startDate, endDate),
                loadLowStock(),
                loadExpiringProducts(),
                loadInventoryValue(),
                loadTopCashiers(startDate, endDate)
            ]);
        }
        
        // Load metrics
        async function loadMetrics(startDate, endDate) {
            try {
                const response = await fetch(`get_reports_data.php?action=metrics&start=${startDate}&end=${endDate}`);
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('totalRevenue').textContent = '₱' + parseFloat(data.data.revenue || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
                    document.getElementById('totalSales').textContent = parseInt(data.data.sales_count || 0).toLocaleString();
                    document.getElementById('productsSold').textContent = parseInt(data.data.products_sold || 0).toLocaleString();
                    document.getElementById('avgTransaction').textContent = '₱' + parseFloat(data.data.avg_transaction || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
                }
            } catch (error) {
                console.error('Error loading metrics:', error);
            }
        }
        
        // Load top selling products
        async function loadTopProducts(startDate, endDate) {
            try {
                const response = await fetch(`get_reports_data.php?action=top_products&start=${startDate}&end=${endDate}&limit=10`);
                const data = await response.json();
                
                const tbody = document.querySelector('#topProductsTable tbody');
                
                if (data.success && data.data.length > 0) {
                    tbody.innerHTML = data.data.map((product, index) => `
                        <tr>
                            <td><strong>#${index + 1}</strong></td>
                            <td>${escapeHtml(product.product_name)}</td>
                            <td>${parseInt(product.total_quantity).toLocaleString()}</td>
                            <td>₱${parseFloat(product.total_revenue).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="4" style="text-align: center;">No sales data for this period</td></tr>';
                }
            } catch (error) {
                console.error('Error loading top products:', error);
            }
        }
        
        // Load category sales
        async function loadCategorySales(startDate, endDate) {
            try {
                const response = await fetch(`get_reports_data.php?action=category_sales&start=${startDate}&end=${endDate}`);
                const data = await response.json();
                
                const tbody = document.querySelector('#categoryTable tbody');
                
                if (data.success && data.data.length > 0) {
                    const total = data.data.reduce((sum, cat) => sum + parseFloat(cat.total_revenue || 0), 0);
                    
                    tbody.innerHTML = data.data.map(category => {
                        const percentage = total > 0 ? (parseFloat(category.total_revenue) / total * 100).toFixed(1) : 0;
                        return `
                            <tr>
                                <td>${escapeHtml(category.category_name)}</td>
                                <td>₱${parseFloat(category.total_revenue).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                                <td><strong>${percentage}%</strong></td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="3" style="text-align: center;">No sales data for this period</td></tr>';
                }
            } catch (error) {
                console.error('Error loading category sales:', error);
            }
        }
        
        // Load low stock products
        async function loadLowStock() {
            try {
                const response = await fetch('inventory_api.php?action=low_stock_alert&limit=10');
                const data = await response.json();
                
                const tbody = document.querySelector('#lowStockTable tbody');
                
                if (data.success && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(product => `
                        <tr>
                            <td>${escapeHtml(product.name)}</td>
                            <td><span style="color: #dc3545; font-weight: 600;">${product.stock_quantity}</span></td>
                            <td>${product.reorder_level}</td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="3" style="text-align: center; color: #28a745;">✅ All products are well stocked!</td></tr>';
                }
            } catch (error) {
                console.error('Error loading low stock:', error);
            }
        }
        
        // Load expiring products
        async function loadExpiringProducts() {
            try {
                const response = await fetch('inventory_api.php?action=expiring_products&limit=10');
                const data = await response.json();
                
                const tbody = document.querySelector('#expiringTable tbody');
                
                if (data.success && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(product => {
                        const daysLeft = product.days_until_expiry;
                        const color = daysLeft < 30 ? '#dc3545' : '#ffc107';
                        return `
                            <tr>
                                <td>${escapeHtml(product.name)}</td>
                                <td>${formatDate(product.expiry_date)}</td>
                                <td><span style="color: ${color}; font-weight: 600;">${daysLeft} days</span></td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="3" style="text-align: center; color: #28a745;">✅ No products expiring soon!</td></tr>';
                }
            } catch (error) {
                console.error('Error loading expiring products:', error);
            }
        }
        
        // Load inventory value
        async function loadInventoryValue() {
            try {
                const response = await fetch('get_reports_data.php?action=inventory_value');
                const data = await response.json();
                
                if (data.success) {
                    const costValue = parseFloat(data.data.total_cost_value || 0);
                    const sellingValue = parseFloat(data.data.total_selling_value || 0);
                    const profit = sellingValue - costValue;
                    
                    document.getElementById('totalCostValue').textContent = '₱' + costValue.toLocaleString('en-US', {minimumFractionDigits: 2});
                    document.getElementById('totalSellingValue').textContent = '₱' + sellingValue.toLocaleString('en-US', {minimumFractionDigits: 2});
                    document.getElementById('potentialProfit').textContent = '₱' + profit.toLocaleString('en-US', {minimumFractionDigits: 2});
                    
                    // Animate progress bars
                    setTimeout(() => {
                        document.getElementById('costProgress').style.width = '60%';
                        document.getElementById('sellingProgress').style.width = '100%';
                        document.getElementById('profitProgress').style.width = ((profit / sellingValue) * 100) + '%';
                    }, 100);
                }
            } catch (error) {
                console.error('Error loading inventory value:', error);
            }
        }
        
        // Load top cashiers
        async function loadTopCashiers(startDate, endDate) {
            try {
                const response = await fetch(`get_reports_data.php?action=top_cashiers&start=${startDate}&end=${endDate}&limit=10`);
                const data = await response.json();
                
                const tbody = document.querySelector('#cashiersTable tbody');
                
                if (data.success && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(cashier => `
                        <tr>
                            <td>${escapeHtml(cashier.cashier_name)}</td>
                            <td>${parseInt(cashier.sales_count).toLocaleString()}</td>
                            <td>₱${parseFloat(cashier.total_revenue).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="3" style="text-align: center;">No cashier data for this period</td></tr>';
                }
            } catch (error) {
                console.error('Error loading cashiers:', error);
            }
        }
        
        // Export report
        function exportReport(reportType) {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            window.location.href = `get_reports_data.php?action=export&type=${reportType}&start=${startDate}&end=${endDate}`;
        }
        
        // Export all reports
        function exportAllReports() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;
            window.location.href = `get_reports_data.php?action=export_all&start=${startDate}&end=${endDate}`;
        }
        
        // Utility functions
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        }
        
        // Keyboard Shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+E - Export Report
            if (e.ctrlKey && e.key === 'e') {
                e.preventDefault();
                exportReport();
            }
            // Ctrl+P - Print Report  
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            // Ctrl+R - Refresh Data
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                location.reload();
            }
        });
    </script>
    <script src="shared-polish.js"></script>
    <script src="global-polish.js"></script>
</body>
</html>
