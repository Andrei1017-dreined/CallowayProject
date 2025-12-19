<?php
/**
 * Inventory Management System
 * Full CRUD interface for managing products, stock, categories, and suppliers
 */

require_once 'db_connection.php';
require_once 'Auth.php';

$auth = new Auth($conn);
$auth->requireAuth('login.php');

if (!$auth->hasPermission('products.view')) {
    die('<h1>Access Denied</h1><p>You do not have permission to access inventory management.</p>');
}

$currentUser = $auth->getCurrentUser();
$page_title = 'Inventory Management';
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
        
        .inventory-container {
            max-width: 1400px;
            margin: 100px auto 2rem;
            padding: 2rem;
        }
        
        .inventory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .inventory-header h1 {
            color: var(--primary-color);
            font-size: 2rem;
            margin: 0;
        }
        
        .inventory-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(10, 116, 218, 0.3);
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-secondary:hover {
            background: #229954;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .search-filter-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 1rem;
        }
        
        [data-theme="dark"] .search-filter-bar {
            background: #1e293b;
        }
        
        .search-input, .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--input-border);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--bg-color);
            color: var(--text-color);
        }
        
        .search-input:focus, .filter-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .inventory-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        [data-theme="dark"] .stat-card {
            background: #1e293b;
        }
        
        .stat-icon {
            font-size: 3rem;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }
        
        .stat-content h3 {
            margin: 0;
            font-size: 2rem;
            color: var(--primary-color);
        }
        
        .stat-content p {
            margin: 0.25rem 0 0;
            color: var(--text-color);
            opacity: 0.8;
        }
        
        .products-table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        [data-theme="dark"] .products-table-container {
            background: #1e293b;
        }
        
        .products-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .products-table thead {
            background: var(--primary-color);
            color: white;
        }
        
        .products-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .products-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--input-border);
        }
        
        .products-table tbody tr:hover {
            background: var(--dropdown-hover);
        }
        
        .stock-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .stock-high {
            background: #d4edda;
            color: #155724;
        }
        
        .stock-low {
            background: #fff3cd;
            color: #856404;
        }
        
        .stock-out {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        [data-theme="dark"] .modal-content {
            background: #1e293b;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-header h2 {
            margin: 0;
            color: var(--primary-color);
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-color);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--input-border);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--bg-color);
            color: var(--text-color);
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .toast {
            position: fixed;
            top: 100px;
            right: 2rem;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            display: none;
            align-items: center;
            gap: 1rem;
            z-index: 10000;
            animation: slideIn 0.3s;
        }
        
        .toast.active {
            display: flex;
        }
        
        .toast.success {
            border-left: 4px solid #28a745;
        }
        
        .toast.error {
            border-left: 4px solid #dc3545;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .loading {
            text-align: center;
            padding: 2rem;
            color: var(--text-color);
        }
        
        @media (max-width: 768px) {
            .search-filter-bar {
                grid-template-columns: 1fr;
            }
            
            .inventory-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .products-table {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'header-component.php'; ?>
    
    <div class="inventory-container">
        <div class="inventory-header">
            <h1>📦 Inventory Management</h1>
            <div class="inventory-actions">
                <?php if ($auth->hasPermission('products.create')): ?>
                <button class="btn btn-primary" onclick="openAddModal()">
                    ➕ Add Product
                </button>
                <?php endif; ?>
                <button class="btn btn-secondary" onclick="exportInventory()">
                    📥 Export
                </button>
                <button class="btn btn-secondary" onclick="window.location.href='backup_products.php'">
                    💾 Backup
                </button>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="inventory-stats" id="statsContainer">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <h3 id="totalProducts">0</h3>
                    <p>Total Products</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <h3 id="totalStock">0</h3>
                    <p>Total Stock</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚠️</div>
                <div class="stat-content">
                    <h3 id="lowStock">0</h3>
                    <p>Low Stock Items</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-content">
                    <h3 id="expiringSoon">0</h3>
                    <p>Expiring Soon</p>
                </div>
            </div>
        </div>
        
        <!-- Search & Filter -->
        <div class="search-filter-bar">
            <input type="text" class="search-input" id="searchInput" placeholder="🔍 Search products..." oninput="searchProducts()">
            <select class="filter-select" id="categoryFilter" onchange="filterProducts()">
                <option value="">All Categories</option>
            </select>
            <select class="filter-select" id="stockFilter" onchange="filterProducts()">
                <option value="">All Stock Levels</option>
                <option value="high">High Stock (>20)</option>
                <option value="low">Low Stock (1-20)</option>
                <option value="out">Out of Stock</option>
            </select>
            <button class="btn btn-secondary" onclick="resetFilters()">Clear</button>
        </div>
        
        <!-- Products Table -->
        <div class="products-table-container">
            <table class="products-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Expiry Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="productsTableBody">
                    <tr>
                        <td colspan="7" class="loading">Loading products...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add/Edit Product Modal -->
    <div class="modal" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Product</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form id="productForm" onsubmit="saveProduct(event)">
                <input type="hidden" id="productId">
                
                <div class="form-group">
                    <label for="productName">Product Name *</label>
                    <input type="text" id="productName" required>
                </div>
                
                <div class="form-group">
                    <label for="productSKU">SKU</label>
                    <input type="text" id="productSKU">
                </div>
                
                <div class="form-group">
                    <label for="productBarcode">Barcode</label>
                    <input type="text" id="productBarcode">
                </div>
                
                <div class="form-group">
                    <label for="productCategory">Category *</label>
                    <select id="productCategory" required></select>
                </div>
                
                <div class="form-group">
                    <label for="productPrice">Selling Price *</label>
                    <input type="number" id="productPrice" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="productCost">Cost Price</label>
                    <input type="number" id="productCost" step="0.01">
                </div>
                
                <div class="form-group">
                    <label for="productStock">Stock Quantity *</label>
                    <input type="number" id="productStock" required>
                </div>
                
                <div class="form-group">
                    <label for="productReorder">Reorder Level</label>
                    <input type="number" id="productReorder" value="10">
                </div>
                
                <div class="form-group">
                    <label for="productExpiry">Expiry Date *</label>
                    <input type="date" id="productExpiry" required>
                </div>
                
                <div class="form-group">
                    <label for="productLocation">Location</label>
                    <input type="text" id="productLocation" placeholder="e.g., Shelf A-3">
                </div>
                
                <div class="form-group">
                    <label for="productDescription">Description</label>
                    <textarea id="productDescription" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Save Product</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()" style="flex: 1;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <span id="toastMessage"></span>
    </div>
    
    <script src="theme.js"></script>
    <script>
        let allProducts = [];
        let categories = [];
        let filteredProducts = [];
        
        // Load data on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            loadCategories();
            loadStats();
        });
        
        // Load products from API
        async function loadProducts() {
            try {
                const response = await fetch('inventory_api.php?action=get_products&limit=1000');
                const data = await response.json();
                
                if (data.success) {
                    allProducts = data.data;
                    filteredProducts = allProducts;
                    renderProducts(allProducts);
                } else {
                    showToast(data.message || 'Failed to load products', 'error');
                }
            } catch (error) {
                console.error('Error loading products:', error);
                showToast('Error loading products', 'error');
            }
        }
        
        // Load categories
        async function loadCategories() {
            try {
                const response = await fetch('inventory_api.php?action=get_categories');
                const data = await response.json();
                
                if (data.success) {
                    categories = data.data;
                    
                    // Populate category filter
                    const categoryFilter = document.getElementById('categoryFilter');
                    categories.forEach(cat => {
                        const option = document.createElement('option');
                        option.value = cat.category_name;
                        option.textContent = cat.category_name;
                        categoryFilter.appendChild(option);
                    });
                    
                    // Populate modal category select
                    const productCategory = document.getElementById('productCategory');
                    categories.forEach(cat => {
                        const option = document.createElement('option');
                        option.value = cat.category_id;
                        option.textContent = cat.category_name;
                        productCategory.appendChild(option);
                    });
                }
            } catch (error) {
                console.error('Error loading categories:', error);
            }
        }
        
        // Load statistics
        async function loadStats() {
            try {
                const [productsRes, lowStockRes, expiringRes] = await Promise.all([
                    fetch('inventory_api.php?action=get_products&limit=10000'),
                    fetch('inventory_api.php?action=low_stock_alert'),
                    fetch('inventory_api.php?action=expiring_products')
                ]);
                
                const productsData = await productsRes.json();
                const lowStockData = await lowStockRes.json();
                const expiringData = await expiringRes.json();
                
                if (productsData.success) {
                    const totalStock = productsData.data.reduce((sum, p) => sum + parseInt(p.stock_quantity || 0), 0);
                    document.getElementById('totalProducts').textContent = productsData.data.length;
                    document.getElementById('totalStock').textContent = totalStock.toLocaleString();
                }
                
                if (lowStockData.success) {
                    document.getElementById('lowStock').textContent = lowStockData.count || 0;
                }
                
                if (expiringData.success) {
                    document.getElementById('expiringSoon').textContent = expiringData.count || 0;
                }
            } catch (error) {
                console.error('Error loading stats:', error);
            }
        }
        
        // Render products table
        function renderProducts(products) {
            const tbody = document.getElementById('productsTableBody');
            
            if (products.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem;">No products found</td></tr>';
                return;
            }
            
            tbody.innerHTML = products.map(product => {
                const stock = parseInt(product.stock_quantity || 0);
                const stockClass = stock === 0 ? 'stock-out' : (stock <= 20 ? 'stock-low' : 'stock-high');
                const stockLabel = stock === 0 ? 'Out of Stock' : (stock <= 20 ? 'Low Stock' : 'In Stock');
                
                const expiryDate = new Date(product.expiry_date);
                const today = new Date();
                const daysUntilExpiry = Math.floor((expiryDate - today) / (1000 * 60 * 60 * 24));
                const expiryClass = daysUntilExpiry < 30 ? 'style="color: #dc3545; font-weight: 600;"' : '';
                
                return `
                    <tr>
                        <td>${product.product_id}</td>
                        <td><strong>${escapeHtml(product.name)}</strong></td>
                        <td>${escapeHtml(product.category_name || 'N/A')}</td>
                        <td>₱${parseFloat(product.selling_price || 0).toFixed(2)}</td>
                        <td><span class="stock-badge ${stockClass}">${stock} ${stockLabel}</span></td>
                        <td ${expiryClass}>${formatDate(product.expiry_date)} ${daysUntilExpiry < 30 ? '⚠️' : ''}</td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($auth->hasPermission('products.edit')): ?>
                                <button class="btn btn-primary btn-small" onclick="editProduct(${product.product_id})">Edit</button>
                                <?php endif; ?>
                                <?php if ($auth->hasPermission('inventory.adjust')): ?>
                                <button class="btn btn-secondary btn-small" onclick="adjustStock(${product.product_id})">Stock</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }
        
        // Search products
        function searchProducts() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            filteredProducts = allProducts.filter(p => 
                p.name.toLowerCase().includes(query) ||
                (p.sku && p.sku.toLowerCase().includes(query)) ||
                (p.barcode && p.barcode.toLowerCase().includes(query))
            );
            applyFilters();
        }
        
        // Filter products
        function filterProducts() {
            applyFilters();
        }
        
        // Apply all filters
        function applyFilters() {
            const categoryFilter = document.getElementById('categoryFilter').value;
            const stockFilter = document.getElementById('stockFilter').value;
            
            let filtered = filteredProducts;
            
            if (categoryFilter) {
                filtered = filtered.filter(p => p.category_name === categoryFilter);
            }
            
            if (stockFilter === 'high') {
                filtered = filtered.filter(p => parseInt(p.stock_quantity) > 20);
            } else if (stockFilter === 'low') {
                filtered = filtered.filter(p => {
                    const stock = parseInt(p.stock_quantity);
                    return stock > 0 && stock <= 20;
                });
            } else if (stockFilter === 'out') {
                filtered = filtered.filter(p => parseInt(p.stock_quantity) === 0);
            }
            
            renderProducts(filtered);
        }
        
        // Reset filters
        function resetFilters() {
            document.getElementById('searchInput').value = '';
            document.getElementById('categoryFilter').value = '';
            document.getElementById('stockFilter').value = '';
            filteredProducts = allProducts;
            renderProducts(allProducts);
        }
        
        // Open add modal
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Product';
            document.getElementById('productForm').reset();
            document.getElementById('productId').value = '';
            document.getElementById('productModal').classList.add('active');
        }
        
        // Edit product
        async function editProduct(id) {
            try {
                const response = await fetch(`inventory_api.php?action=get_product&id=${id}`);
                const data = await response.json();
                
                if (data.success) {
                    const product = data.data;
                    document.getElementById('modalTitle').textContent = 'Edit Product';
                    document.getElementById('productId').value = product.product_id;
                    document.getElementById('productName').value = product.name;
                    document.getElementById('productSKU').value = product.sku || '';
                    document.getElementById('productBarcode').value = product.barcode || '';
                    document.getElementById('productCategory').value = product.category_id || '';
                    document.getElementById('productPrice').value = product.selling_price;
                    document.getElementById('productCost').value = product.cost_price || '';
                    document.getElementById('productStock').value = product.stock_quantity;
                    document.getElementById('productReorder').value = product.reorder_level || 10;
                    document.getElementById('productExpiry').value = product.expiry_date;
                    document.getElementById('productLocation').value = product.location || '';
                    document.getElementById('productDescription').value = product.description || '';
                    document.getElementById('productModal').classList.add('active');
                } else {
                    showToast('Failed to load product', 'error');
                }
            } catch (error) {
                console.error('Error loading product:', error);
                showToast('Error loading product', 'error');
            }
        }
        
        // Save product
        async function saveProduct(event) {
            event.preventDefault();
            
            const productId = document.getElementById('productId').value;
            const isEdit = productId !== '';
            
            const productData = {
                product_id: productId || undefined,
                name: document.getElementById('productName').value,
                sku: document.getElementById('productSKU').value,
                barcode: document.getElementById('productBarcode').value,
                category_id: document.getElementById('productCategory').value,
                selling_price: document.getElementById('productPrice').value,
                cost_price: document.getElementById('productCost').value,
                stock_quantity: document.getElementById('productStock').value,
                reorder_level: document.getElementById('productReorder').value,
                expiry_date: document.getElementById('productExpiry').value,
                location: document.getElementById('productLocation').value,
                description: document.getElementById('productDescription').value,
                type: 'medicine'
            };
            
            const action = isEdit ? 'update_product' : 'add_product';
            
            try {
                const response = await fetch(`inventory_api.php?action=${action}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(productData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showToast(isEdit ? 'Product updated successfully' : 'Product added successfully', 'success');
                    closeModal();
                    loadProducts();
                    loadStats();
                } else {
                    showToast(data.message || 'Failed to save product', 'error');
                }
            } catch (error) {
                console.error('Error saving product:', error);
                showToast('Error saving product', 'error');
            }
        }
        
        // Close modal
        function closeModal() {
            document.getElementById('productModal').classList.remove('active');
        }
        
        // Export inventory
        function exportInventory() {
            window.location.href = 'inventory_api.php?action=export';
        }
        
        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            
            toastMessage.textContent = message;
            toast.className = `toast ${type} active`;
            
            setTimeout(() => {
                toast.classList.remove('active');
            }, 3000);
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
            // Ctrl+N - New Product
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                openAddModal();
            }
            // F3 - Focus Search
            if (e.key === 'F3') {
                e.preventDefault();
                document.getElementById('searchInput')?.focus();
            }
            // ESC - Close Modal
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
    <script src="shared-polish.js"></script>
    <script src="global-polish.js"></script>
</body>
</html>
