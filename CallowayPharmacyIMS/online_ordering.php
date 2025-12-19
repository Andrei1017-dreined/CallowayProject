<?php
/**
 * Online Ordering System
 * Customer-facing interface for ordering medicines online
 */

require_once 'db_connection.php';

$page_title = 'Online Ordering';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Calloway Pharmacy</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="shared-polish.css">
    <style>
        body {
            background: var(--bg-color);
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .online-container {
            max-width: 1400px;
            margin: 100px auto 2rem;
            padding: 2rem;
        }
        
        .online-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .online-header h1 {
            color: var(--primary-color);
            font-size: 2.5rem;
            margin: 0 0 1rem;
        }
        
        .online-header p {
            color: var(--text-color);
            opacity: 0.8;
            font-size: 1.1rem;
        }
        
        .search-bar {
            max-width: 800px;
            margin: 0 auto 3rem;
            position: relative;
        }
        
        .search-bar input {
            width: 100%;
            padding: 1rem 3rem 1rem 1.5rem;
            border: 3px solid var(--primary-color);
            border-radius: 50px;
            font-size: 1.1rem;
            background: white;
            color: var(--text-color);
            box-shadow: 0 4px 12px rgba(10, 116, 218, 0.2);
        }
        
        [data-theme="dark"] .search-bar input {
            background: #1e293b;
        }
        
        .search-bar input:focus {
            outline: none;
            box-shadow: 0 6px 20px rgba(10, 116, 218, 0.3);
        }
        
        .search-icon {
            position: absolute;
            right: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.5rem;
        }
        
        .categories-nav {
            display: flex;
            gap: 1rem;
            margin-bottom: 3rem;
            overflow-x: auto;
            padding-bottom: 1rem;
        }
        
        .category-btn {
            padding: 0.75rem 1.5rem;
            background: white;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.3s;
        }
        
        [data-theme="dark"] .category-btn {
            background: #1e293b;
        }
        
        .category-btn:hover,
        .category-btn.active {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(10, 116, 218, 0.3);
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .product-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s;
            cursor: pointer;
        }
        
        [data-theme="dark"] .product-card {
            background: #1e293b;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
        }
        
        .product-info {
            padding: 1.5rem;
        }
        
        .product-category {
            font-size: 0.85rem;
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .product-name {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }
        
        .product-description {
            font-size: 0.9rem;
            color: var(--text-color);
            opacity: 0.7;
            margin-bottom: 1rem;
        }
        
        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary-color);
        }
        
        .add-to-cart-btn {
            padding: 0.75rem 1.5rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .add-to-cart-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }
        
        .cart-floating {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--primary-color);
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            box-shadow: 0 8px 20px rgba(10, 116, 218, 0.4);
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .cart-floating:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(10, 116, 218, 0.5);
        }
        
        .cart-count {
            background: white;
            color: var(--primary-color);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 700;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .empty-state h2 {
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: var(--text-color);
            opacity: 0.7;
        }
        
        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 1rem;
            }
            
            .cart-floating {
                bottom: 1rem;
                right: 1rem;
                padding: 0.75rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'header-component.php'; ?>
    
    <div class="online-container">
        <div class="online-header">
            <h1>🛒 Online Medicine Store</h1>
            <p>Browse and order medicines from the comfort of your home</p>
        </div>
        
        <!-- Search Bar -->
        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search for medicines..." oninput="searchProducts()">
            <span class="search-icon">🔍</span>
        </div>
        
        <!-- Categories -->
        <div class="categories-nav" id="categoriesNav">
            <button class="category-btn active" onclick="filterByCategory('all')">All Products</button>
            <button class="category-btn" onclick="filterByCategory('Pain Relief')">Pain Relief</button>
            <button class="category-btn" onclick="filterByCategory('Antibiotics')">Antibiotics</button>
            <button class="category-btn" onclick="filterByCategory('Vitamins')">Vitamins</button>
            <button class="category-btn" onclick="filterByCategory('Cold & Flu')">Cold & Flu</button>
            <button class="category-btn" onclick="filterByCategory('Supplements')">Supplements</button>
        </div>
        
        <!-- Products Grid -->
        <div class="products-grid" id="productsGrid">
            <div class="empty-state">
                <div class="empty-state-icon">⏳</div>
                <h2>Loading Products...</h2>
                <p>Please wait while we load our available medicines</p>
            </div>
        </div>
    </div>
    
    <!-- Floating Cart Button -->
    <div class="cart-floating" id="cartButton" onclick="viewCart()" style="display: none;">
        <span>🛒 View Cart</span>
        <span class="cart-count" id="cartCount">0</span>
    </div>
    
    <script src="theme.js"></script>
    <script>
        let allProducts = [];
        let filteredProducts = [];
        let cart = JSON.parse(localStorage.getItem('calloway_cart') || '[]');
        let currentCategory = 'all';
        
        // Load products on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            updateCartUI();
        });
        
        // Load products from API
        async function loadProducts() {
            try {
                const response = await fetch('inventory_api.php?action=get_products&limit=1000');
                const data = await response.json();
                
                if (data.success) {
                    allProducts = data.data.filter(p => parseInt(p.stock_quantity) > 0);
                    filteredProducts = allProducts;
                    renderProducts(allProducts);
                } else {
                    showEmptyState('❌ Failed to Load', 'Unable to load products. Please try again later.');
                }
            } catch (error) {
                console.error('Error loading products:', error);
                showEmptyState('❌ Error', 'An error occurred while loading products.');
            }
        }
        
        // Render products
        function renderProducts(products) {
            const grid = document.getElementById('productsGrid');
            
            if (products.length === 0) {
                showEmptyState('📦 No Products', 'No medicines found matching your criteria.');
                return;
            }
            
            grid.innerHTML = products.map(product => {
                const emoji = getCategoryEmoji(product.category_name);
                return `
                    <div class="product-card" onclick="viewProductDetails(${product.product_id})">
                        <div class="product-image">${emoji}</div>
                        <div class="product-info">
                            <div class="product-category">${escapeHtml(product.category_name || 'Medicine')}</div>
                            <div class="product-name">${escapeHtml(product.name)}</div>
                            <div class="product-description">${product.stock_quantity} in stock</div>
                            <div class="product-footer">
                                <div class="product-price">₱${parseFloat(product.selling_price).toFixed(2)}</div>
                                <button class="add-to-cart-btn" onclick="addToCart(event, ${product.product_id}, '${escapeHtml(product.name)}', ${product.selling_price})">
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }
        
        // Show empty state
        function showEmptyState(title, message) {
            const grid = document.getElementById('productsGrid');
            grid.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <h2>${title}</h2>
                    <p>${message}</p>
                </div>
            `;
        }
        
        // Search products
        function searchProducts() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            
            let filtered = allProducts;
            if (currentCategory !== 'all') {
                filtered = filtered.filter(p => p.category_name === currentCategory);
            }
            
            if (query) {
                filtered = filtered.filter(p => 
                    p.name.toLowerCase().includes(query) ||
                    (p.description && p.description.toLowerCase().includes(query))
                );
            }
            
            filteredProducts = filtered;
            renderProducts(filtered);
        }
        
        // Filter by category
        function filterByCategory(category) {
            currentCategory = category;
            
            // Update active button
            document.querySelectorAll('.category-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            if (category === 'all') {
                filteredProducts = allProducts;
            } else {
                filteredProducts = allProducts.filter(p => p.category_name === category);
            }
            
            renderProducts(filteredProducts);
        }
        
        // Add to cart
        function addToCart(event, productId, productName, price) {
            event.stopPropagation();
            
            const existingItem = cart.find(item => item.id === productId);
            
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    id: productId,
                    name: productName,
                    price: parseFloat(price),
                    quantity: 1
                });
            }
            
            localStorage.setItem('calloway_cart', JSON.stringify(cart));
            updateCartUI();
            
            // Visual feedback
            event.target.textContent = '✓ Added!';
            setTimeout(() => {
                event.target.textContent = 'Add to Cart';
            }, 1000);
        }
        
        // Update cart UI
        function updateCartUI() {
            const cartButton = document.getElementById('cartButton');
            const cartCount = document.getElementById('cartCount');
            
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            
            if (totalItems > 0) {
                cartButton.style.display = 'flex';
                cartCount.textContent = totalItems;
            } else {
                cartButton.style.display = 'none';
            }
        }
        
        // View cart
        function viewCart() {
            if (cart.length === 0) {
                alert('Your cart is empty');
                return;
            }
            
            const cartItems = cart.map(item => 
                `${item.name} x ${item.quantity} = ₱${(item.price * item.quantity).toFixed(2)}`
            ).join('\n');
            
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            alert(`Your Cart:\n\n${cartItems}\n\nTotal: ₱${total.toFixed(2)}\n\nProceed to checkout? (Feature coming soon!)`);
        }
        
        // View product details
        function viewProductDetails(productId) {
            const product = allProducts.find(p => p.product_id === productId);
            if (product) {
                alert(`Product Details:\n\nName: ${product.name}\nCategory: ${product.category_name}\nPrice: ₱${parseFloat(product.selling_price).toFixed(2)}\nStock: ${product.stock_quantity}\n\nFull details page coming soon!`);
            }
        }
        
        // Get category emoji
        function getCategoryEmoji(category) {
            const emojiMap = {
                'Pain Relief': '💊',
                'Antibiotics': '💉',
                'Vitamins': '🍊',
                'Cold & Flu': '🤧',
                'Supplements': '🌿',
                'Digestive Health': '🫃',
                'Skin Care': '🧴',
                'Eye Care': '👁️',
                'First Aid': '🩹',
                'default': '💊'
            };
            return emojiMap[category] || emojiMap['default'];
        }
        
        // Utility function
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Keyboard Shortcuts
        document.addEventListener('keydown', function(e) {
            // F3 - Focus Search
            if (e.key === 'F3') {
                e.preventDefault();
                document.getElementById('searchInput')?.focus();
            }
            // Ctrl+B - View Cart
            if (e.ctrlKey && e.key === 'b') {
                e.preventDefault();
                // Toggle cart view if exists
            }
        });
    </script>
    <script src="shared-polish.js"></script>
</body>
</html>
