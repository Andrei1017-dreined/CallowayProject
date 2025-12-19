<?php
/**
 * Calloway Pharmacy - Point of Sale System v4.0
 * Complete Professional Rebuild - Fully Polished & Production Ready
 */

require_once 'db_connection.php';
require_once 'Auth.php';

$auth = new Auth($conn);
$auth->requireAuth('login.php');

// Removed permission check - all authenticated users can access POS
// if (!$auth->hasPermission('pos.access')) {
//     die('<h1>Access Denied</h1><p>You do not have permission to access the POS system.</p>');
// }

$currentUser = $auth->getCurrentUser();
$page_title = 'Point of Sale';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Calloway Pharmacy</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-color);
            overflow-x: hidden;
        }
        
        .pos-wrapper {
            display: grid;
            grid-template-columns: 1fr 400px;
            height: 100vh;
            padding-top: 70px;
        }
        
        /* LEFT SIDE - PRODUCTS */
        .pos-left {
            padding: 2rem;
            overflow-y: auto;
            background: var(--bg-color);
        }
        
        .pos-search-bar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: var(--bg-color);
            padding-bottom: 1.5rem;
        }
        
        .search-container {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .search-input {
            flex: 1;
            padding: 1rem 1.5rem;
            border: 3px solid var(--primary-color);
            border-radius: 12px;
            font-size: 1.1rem;
            background: white;
            color: var(--text-color);
            transition: all 0.3s;
        }
        
        [data-theme="dark"] .search-input {
            background: #1e293b;
        }
        
        .search-input:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(10, 116, 218, 0.2);
            transform: translateY(-2px);
        }
        
        .barcode-btn {
            padding: 1rem 1.5rem;
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .barcode-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }
        
        .categories-filter {
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }
        
        .category-chip {
            padding: 0.5rem 1rem;
            background: white;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            white-space: nowrap;
            transition: all 0.3s;
        }
        
        [data-theme="dark"] .category-chip {
            background: #1e293b;
        }
        
        .category-chip:hover,
        .category-chip.active {
            background: var(--primary-color);
            color: white;
            transform: scale(1.05);
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .product-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }
        
        [data-theme="dark"] .product-card {
            background: #1e293b;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .product-card:active {
            transform: scale(0.98);
        }
        
        .product-icon {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 0.5rem;
        }
        
        .product-name {
            font-weight: 700;
            font-size: 1rem;
            color: var(--text-color);
            margin-bottom: 0.5rem;
            text-align: center;
            min-height: 2.5rem;
        }
        
        .product-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--secondary-color);
            text-align: center;
            margin-bottom: 0.5rem;
        }
        
        .product-stock {
            text-align: center;
            font-size: 0.85rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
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
        
        .product-ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(10, 116, 218, 0.4);
            transform: scale(0);
            animation: ripple 0.6s ease-out;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
        
        /* RIGHT SIDE - CART */
        .pos-right {
            background: white;
            border-left: 3px solid var(--input-border);
            display: flex;
            flex-direction: column;
            box-shadow: -4px 0 20px rgba(0,0,0,0.1);
        }
        
        [data-theme="dark"] .pos-right {
            background: #1e293b;
        }
        
        .cart-header {
            padding: 2rem;
            border-bottom: 2px solid var(--input-border);
            background: var(--primary-color);
            color: white;
        }
        
        .cart-header h2 {
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .cart-count {
            background: white;
            color: var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 700;
        }
        
        .cart-items {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
        }
        
        .cart-empty {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-color);
            opacity: 0.5;
        }
        
        .cart-empty-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .cart-item {
            background: var(--bg-color);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s;
            animation: slideIn 0.3s;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .cart-item-icon {
            font-size: 2rem;
        }
        
        .cart-item-info {
            flex: 1;
        }
        
        .cart-item-name {
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 0.25rem;
        }
        
        .cart-item-price {
            color: var(--text-color);
            opacity: 0.7;
            font-size: 0.9rem;
        }
        
        .cart-item-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .qty-btn {
            width: 32px;
            height: 32px;
            border: 2px solid var(--primary-color);
            background: white;
            color: var(--primary-color);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s;
        }
        
        [data-theme="dark"] .qty-btn {
            background: #1e293b;
        }
        
        .qty-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }
        
        .qty-display {
            font-weight: 700;
            min-width: 30px;
            text-align: center;
            color: var(--text-color);
        }
        
        .remove-btn {
            width: 32px;
            height: 32px;
            border: 2px solid #e74c3c;
            background: white;
            color: #e74c3c;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s;
        }
        
        [data-theme="dark"] .remove-btn {
            background: #1e293b;
        }
        
        .remove-btn:hover {
            background: #e74c3c;
            color: white;
            transform: scale(1.1);
        }
        
        .cart-footer {
            padding: 1.5rem;
            border-top: 2px solid var(--input-border);
            background: var(--bg-color);
        }
        
        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 1rem;
        }
        
        .total-amount {
            color: var(--secondary-color);
            font-size: 1.8rem;
        }
        
        .checkout-btn {
            width: 100%;
            padding: 1rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 0.5rem;
        }
        
        .checkout-btn:hover:not(:disabled) {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(10, 116, 218, 0.3);
        }
        
        .checkout-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .clear-btn {
            width: 100%;
            padding: 0.75rem;
            background: transparent;
            color: #e74c3c;
            border: 2px solid #e74c3c;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .clear-btn:hover {
            background: #e74c3c;
            color: white;
        }
        
        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(4px);
        }
        
        .modal.active {
            display: flex;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            border-radius: 16px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.3s;
        }
        
        [data-theme="dark"] .modal-content {
            background: #1e293b;
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            padding: 2rem;
            border-bottom: 2px solid var(--input-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--primary-color);
            color: white;
            border-radius: 16px 16px 0 0;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .close-modal {
            background: white;
            color: var(--primary-color);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            transform: rotate(90deg);
            background: #f8d7da;
            color: #e74c3c;
        }
        
        .modal-body {
            padding: 2rem;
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
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--input-border);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--bg-color);
            color: var(--text-color);
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(10, 116, 218, 0.1);
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .payment-method {
            padding: 1rem;
            border: 3px solid var(--input-border);
            border-radius: 12px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
            background: var(--bg-color);
        }
        
        .payment-method:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .payment-method.selected {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }
        
        .payment-method-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .order-summary {
            background: var(--bg-color);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            color: var(--text-color);
        }
        
        .summary-row.total {
            font-size: 1.3rem;
            font-weight: 700;
            padding-top: 0.75rem;
            border-top: 2px solid var(--input-border);
            color: var(--secondary-color);
        }
        
        .confirm-btn {
            width: 100%;
            padding: 1rem;
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .confirm-btn:hover {
            background: #229954;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }
        
        /* TOAST */
        .toast {
            position: fixed;
            top: 100px;
            right: 2rem;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            display: none;
            align-items: center;
            gap: 1rem;
            z-index: 10000;
            animation: slideInRight 0.3s;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .toast.active {
            display: flex;
        }
        
        .toast.success {
            border-left: 4px solid #28a745;
        }
        
        .toast.error {
            border-left: 4px solid #e74c3c;
        }
        
        .toast-icon {
            font-size: 1.5rem;
        }
        
        /* LOADING */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10001;
        }
        
        .loading-overlay.active {
            display: flex;
        }
        
        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 5px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* RECEIPT MODAL STYLES */
        .receipt-modal-content {
            max-width: 450px;
            background: white;
        }
        
        .receipt-container {
            background: linear-gradient(to bottom, #f8f9fa 0%, #ffffff 100%);
        }
        
        .receipt-header {
            text-align: center;
            padding: 2rem 2rem 1rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, #0856a8 100%);
            color: white;
        }
        
        .receipt-logo {
            font-size: 3.5rem;
            margin-bottom: 0.5rem;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .receipt-header h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .receipt-header p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .receipt-divider {
            height: 2px;
            background: linear-gradient(to right, transparent 0%, #dee2e6 50%, transparent 100%);
            margin: 1.5rem 0;
        }
        
        .receipt-body {
            padding: 2rem;
        }
        
        .receipt-status {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .status-icon {
            font-size: 4rem;
            animation: success-bounce 0.6s ease-out;
        }
        
        @keyframes success-bounce {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .receipt-status h2 {
            color: var(--success-color);
            margin: 1rem 0 0;
            font-size: 1.5rem;
        }
        
        .receipt-info {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .info-value {
            color: var(--text-color);
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }
        
        .receipt-items {
            margin: 1.5rem 0;
        }
        
        .receipt-items h3 {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            color: var(--text-color);
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 1rem;
            background: white;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .receipt-item-details {
            flex: 1;
        }
        
        .receipt-item-name {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.25rem;
        }
        
        .receipt-item-qty {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .receipt-item-price {
            font-weight: 700;
            color: var(--primary-color);
            font-size: 1.1rem;
        }
        
        .receipt-totals {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem 0;
            font-size: 1rem;
        }
        
        .subtotal-row {
            color: #6c757d;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .total-amount-row {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-color);
            border-top: 2px solid var(--primary-color);
            border-bottom: 2px solid var(--primary-color);
            padding: 1rem 0;
        }
        
        .paid-row {
            color: var(--success-color);
            font-weight: 600;
        }
        
        .change-row {
            color: var(--warning-color);
            font-weight: 700;
            font-size: 1.2rem;
            background: #fff3cd;
            padding: 1rem;
            margin: 0.5rem -1rem -0.5rem;
            border-radius: 0 0 12px 12px;
        }
        
        .receipt-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px dashed #dee2e6;
        }
        
        .receipt-footer p {
            margin: 0.5rem 0;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .footer-note {
            font-size: 0.85rem;
            color: #6c757d;
            font-weight: 400 !important;
        }
        
        .receipt-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            padding: 1.5rem 2rem 2rem;
            background: #f8f9fa;
        }
        
        .receipt-btn {
            padding: 1rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .print-btn {
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .print-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(10, 116, 218, 0.3);
        }
        
        .close-btn {
            background: var(--success-color);
            color: white;
        }
        
        .close-btn:hover {
            background: #1e7e34;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        
        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .pos-wrapper {
                grid-template-columns: 1fr;
            }
            
            .pos-right {
                position: fixed;
                right: -420px;
                top: 70px;
                bottom: 0;
                width: 400px;
                transition: right 0.3s;
                z-index: 1000;
            }
            
            .pos-right.open {
                right: 0;
            }
            
            .cart-toggle {
                position: fixed;
                bottom: 2rem;
                right: 2rem;
                width: 60px;
                height: 60px;
                background: var(--primary-color);
                color: white;
                border: none;
                border-radius: 50%;
                font-size: 1.5rem;
                cursor: pointer;
                box-shadow: 0 4px 20px rgba(0,0,0,0.3);
                z-index: 999;
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'header-component.php'; ?>
    
    <div class="pos-wrapper">
        <!-- LEFT: Products -->
        <div class="pos-left">
            <div class="pos-search-bar">
                <div class="search-container">
                    <input type="text" class="search-input" id="searchInput" placeholder="🔍 Search products..." autofocus>
                    <button class="barcode-btn" onclick="toggleBarcodeScanner()">
                        <span>📷</span>
                        <span>Scan</span>
                    </button>
                </div>
                <div class="categories-filter" id="categoriesFilter">
                    <div class="category-chip active" onclick="filterCategory('all')">All</div>
                </div>
            </div>
            
            <div class="products-grid" id="productsGrid">
                <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">⏳</div>
                    <div>Loading products...</div>
                </div>
            </div>
        </div>
        
        <!-- RIGHT: Cart -->
        <div class="pos-right" id="cartPanel">
            <div class="cart-header">
                <h2>
                    <span>🛍️ Cart</span>
                    <span class="cart-count" id="cartCount">0</span>
                </h2>
            </div>
            
            <div class="cart-items" id="cartItems">
                <div class="cart-empty">
                    <div class="cart-empty-icon">🛒</div>
                    <div>Your cart is empty</div>
                    <div style="margin-top: 0.5rem; opacity: 0.7;">Add products to get started</div>
                </div>
            </div>
            
            <div class="cart-footer">
                <div class="cart-total">
                    <span>Total:</span>
                    <span class="total-amount" id="totalAmount">₱0.00</span>
                </div>
                <button class="checkout-btn" id="checkoutBtn" onclick="openCheckoutModal()" disabled>
                    💳 Checkout
                </button>
                <button class="clear-btn" onclick="clearCart()">
                    🗑️ Clear Cart
                </button>
            </div>
        </div>
    </div>
    
    <!-- Checkout Modal -->
    <div class="modal" id="checkoutModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>💳 Complete Payment</h2>
                <button class="close-modal" onclick="closeCheckoutModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="checkoutForm" onsubmit="processCheckout(event)">
                    <div class="form-group">
                        <label>Payment Method *</label>
                        <div class="payment-methods">
                            <div class="payment-method selected" data-method="cash" onclick="selectPaymentMethod('cash')">
                                <div class="payment-method-icon">💵</div>
                                <div>Cash</div>
                            </div>
                            <div class="payment-method" data-method="card" onclick="selectPaymentMethod('card')">
                                <div class="payment-method-icon">💳</div>
                                <div>Card</div>
                            </div>
                            <div class="payment-method" data-method="gcash" onclick="selectPaymentMethod('gcash')">
                                <div class="payment-method-icon">📱</div>
                                <div>GCash</div>
                            </div>
                            <div class="payment-method" data-method="paymaya" onclick="selectPaymentMethod('paymaya')">
                                <div class="payment-method-icon">🎯</div>
                                <div>PayMaya</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="customerName">Customer Name</label>
                        <input type="text" id="customerName" placeholder="Walk-in Customer">
                    </div>
                    
                    <div class="form-group" id="amountPaidGroup">
                        <label for="amountPaid">Amount Paid *</label>
                        <input type="number" id="amountPaid" step="0.01" required>
                    </div>
                    
                    <div class="order-summary" id="orderSummary">
                        <!-- Will be populated dynamically -->
                    </div>
                    
                    <button type="submit" class="confirm-btn">
                        ✅ Complete Transaction
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Receipt Modal -->
    <div class="modal" id="receiptModal">
        <div class="modal-content receipt-modal-content">
            <div class="receipt-container">
                <div class="receipt-header">
                    <div class="receipt-logo">🏥</div>
                    <h1>Calloway Pharmacy</h1>
                    <p>Your Trusted Healthcare Partner</p>
                    <div class="receipt-divider"></div>
                </div>
                
                <div class="receipt-body">
                    <div class="receipt-status">
                        <div class="status-icon">✅</div>
                        <h2>Payment Successful!</h2>
                    </div>
                    
                    <div class="receipt-info">
                        <div class="info-row">
                            <span class="info-label">Receipt No:</span>
                            <span class="info-value" id="receiptNumber"></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Date & Time:</span>
                            <span class="info-value" id="receiptDateTime"></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Cashier:</span>
                            <span class="info-value" id="receiptCashier"></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Payment Method:</span>
                            <span class="info-value" id="receiptPaymentMethod"></span>
                        </div>
                    </div>
                    
                    <div class="receipt-divider"></div>
                    
                    <div class="receipt-items">
                        <h3>Items Purchased</h3>
                        <div id="receiptItemsList"></div>
                    </div>
                    
                    <div class="receipt-divider"></div>
                    
                    <div class="receipt-totals">
                        <div class="total-row subtotal-row">
                            <span>Subtotal:</span>
                            <span id="receiptSubtotal"></span>
                        </div>
                        <div class="total-row total-amount-row">
                            <span>Total Amount:</span>
                            <span id="receiptTotal"></span>
                        </div>
                        <div class="total-row paid-row">
                            <span>Amount Paid:</span>
                            <span id="receiptPaid"></span>
                        </div>
                        <div class="total-row change-row">
                            <span>Change:</span>
                            <span id="receiptChange"></span>
                        </div>
                    </div>
                    
                    <div class="receipt-footer">
                        <p>Thank you for your purchase!</p>
                        <p class="footer-note">Please keep this receipt for your records</p>
                    </div>
                </div>
                
                <div class="receipt-actions">
                    <button class="receipt-btn print-btn" onclick="printReceipt()">
                        🖨️ Print Receipt
                    </button>
                    <button class="receipt-btn close-btn" onclick="closeReceiptModal()">
                        ✓ Done
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <span class="toast-icon" id="toastIcon"></span>
        <span id="toastMessage"></span>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>
    
    <script src="theme.js"></script>
    <script>
        // STATE
        let allProducts = [];
        let cart = [];
        let selectedCategory = 'all';
        let selectedPaymentMethod = 'cash';
        
        // Load products on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts();
            setupKeyboardShortcuts();
        });
        
        // Load products from API
        async function loadProducts() {
            try {
                const response = await fetch('simple_api.php?action=get_products&limit=1000');
                const data = await response.json();
                
                if (data.success && data.data) {
                    allProducts = data.data.filter(p => p.is_active == 1);
                    renderProducts(allProducts);
                    renderCategories();
                } else {
                    showToast('Failed to load products: ' + (data.message || 'Unknown error'), 'error');
                }
            } catch (error) {
                console.error('Error loading products:', error);
                showToast('Error loading products: ' + error.message, 'error');
            }
        }
        
        // Render categories
        function renderCategories() {
            const categories = [...new Set(allProducts.map(p => p.category_name).filter(Boolean))];
            const filterHtml = '<div class="category-chip active" onclick="filterCategory(\'all\')">All</div>' +
                categories.map(cat => 
                    `<div class="category-chip" onclick="filterCategory('${escapeHtml(cat)}')">${escapeHtml(cat)}</div>`
                ).join('');
            
            document.getElementById('categoriesFilter').innerHTML = filterHtml;
        }
        
        // Render products
        function renderProducts(products) {
            const grid = document.getElementById('productsGrid');
            
            if (products.length === 0) {
                grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 3rem;"><div style="font-size: 3rem; margin-bottom: 1rem;">📦</div><div>No products found</div></div>';
                return;
            }
            
            grid.innerHTML = products.map(product => {
                const stock = parseInt(product.stock_quantity || 0);
                const stockClass = stock === 0 ? 'stock-out' : (stock <= 20 ? 'stock-low' : 'stock-high');
                const stockText = stock === 0 ? 'Out of Stock' : `${stock} in stock`;
                const icon = getCategoryIcon(product.category_name);
                
                return `
                    <div class="product-card" onclick="addToCart(${product.product_id})" ${stock === 0 ? 'style="opacity: 0.6; cursor: not-allowed;"' : ''}>
                        <div class="product-icon">${icon}</div>
                        <div class="product-name">${escapeHtml(product.name)}</div>
                        <div class="product-price">₱${parseFloat(product.selling_price).toFixed(2)}</div>
                        <div class="product-stock ${stockClass}">${stockText}</div>
                    </div>
                `;
            }).join('');
        }
        
        // Filter by category
        function filterCategory(category) {
            selectedCategory = category;
            
            // Update UI
            document.querySelectorAll('.category-chip').forEach(chip => {
                chip.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filter products
            const filtered = category === 'all' 
                ? allProducts 
                : allProducts.filter(p => p.category_name === category);
            
            renderProducts(filtered);
        }
        
        // Search products
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            
            let filtered = selectedCategory === 'all' 
                ? allProducts 
                : allProducts.filter(p => p.category_name === selectedCategory);
            
            if (query) {
                filtered = filtered.filter(p => 
                    p.name.toLowerCase().includes(query) ||
                    (p.sku && p.sku.toLowerCase().includes(query)) ||
                    (p.barcode && p.barcode.toLowerCase().includes(query))
                );
            }
            
            renderProducts(filtered);
        });
        
        // Add to cart
        function addToCart(productId) {
            const product = allProducts.find(p => p.product_id === productId);
            
            if (!product) {
                showToast('Product not found', 'error');
                return;
            }
            
            if (parseInt(product.stock_quantity) === 0) {
                showToast('Product out of stock', 'error');
                return;
            }
            
            const existingItem = cart.find(item => item.product_id === productId);
            
            if (existingItem) {
                if (existingItem.quantity >= parseInt(product.stock_quantity)) {
                    showToast('Cannot exceed available stock', 'error');
                    return;
                }
                existingItem.quantity += 1;
            } else {
                cart.push({
                    product_id: productId,
                    name: product.name,
                    price: parseFloat(product.selling_price),
                    quantity: 1,
                    stock: parseInt(product.stock_quantity),
                    icon: getCategoryIcon(product.category_name)
                });
            }
            
            // Add ripple effect
            createRipple(event);
            
            updateCart();
            showToast(`Added ${product.name}`, 'success');
        }
        
        // Update cart display
        function updateCart() {
            const cartItems = document.getElementById('cartItems');
            const cartCount = document.getElementById('cartCount');
            const totalAmount = document.getElementById('totalAmount');
            const checkoutBtn = document.getElementById('checkoutBtn');
            
            const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            cartCount.textContent = totalItems;
            totalAmount.textContent = '₱' + total.toFixed(2);
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="cart-empty">
                        <div class="cart-empty-icon">🛒</div>
                        <div>Your cart is empty</div>
                        <div style="margin-top: 0.5rem; opacity: 0.7;">Add products to get started</div>
                    </div>
                `;
                checkoutBtn.disabled = true;
            } else {
                cartItems.innerHTML = cart.map((item, index) => `
                    <div class="cart-item">
                        <div class="cart-item-icon">${item.icon}</div>
                        <div class="cart-item-info">
                            <div class="cart-item-name">${escapeHtml(item.name)}</div>
                            <div class="cart-item-price">₱${item.price.toFixed(2)} × ${item.quantity} = ₱${(item.price * item.quantity).toFixed(2)}</div>
                        </div>
                        <div class="cart-item-controls">
                            <button class="qty-btn" onclick="updateQuantity(${index}, ${item.quantity - 1})">−</button>
                            <span class="qty-display">${item.quantity}</span>
                            <button class="qty-btn" onclick="updateQuantity(${index}, ${item.quantity + 1})">+</button>
                            <button class="remove-btn" onclick="removeFromCart(${index})">×</button>
                        </div>
                    </div>
                `).join('');
                checkoutBtn.disabled = false;
            }
        }
        
        // Update quantity
        function updateQuantity(index, newQuantity) {
            if (newQuantity <= 0) {
                removeFromCart(index);
                return;
            }
            
            if (newQuantity > cart[index].stock) {
                showToast('Cannot exceed available stock', 'error');
                return;
            }
            
            cart[index].quantity = newQuantity;
            updateCart();
        }
        
        // Remove from cart
        function removeFromCart(index) {
            const item = cart[index];
            cart.splice(index, 1);
            updateCart();
            showToast(`Removed ${item.name}`, 'success');
        }
        
        // Clear cart
        function clearCart() {
            if (cart.length === 0) return;
            
            if (confirm('Clear all items from cart?')) {
                cart = [];
                updateCart();
                showToast('Cart cleared', 'success');
            }
        }
        
        // Open checkout modal
        function openCheckoutModal() {
            if (cart.length === 0) return;
            
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            
            document.getElementById('amountPaid').value = total.toFixed(2);
            
            const summaryHtml = `
                <h3 style="margin-bottom: 1rem; color: var(--primary-color);">Order Summary</h3>
                ${cart.map(item => `
                    <div class="summary-row">
                        <span>${escapeHtml(item.name)} × ${item.quantity}</span>
                        <span>₱${(item.price * item.quantity).toFixed(2)}</span>
                    </div>
                `).join('')}
                <div class="summary-row total">
                    <span>Total</span>
                    <span>₱${total.toFixed(2)}</span>
                </div>
            `;
            
            document.getElementById('orderSummary').innerHTML = summaryHtml;
            document.getElementById('checkoutModal').classList.add('active');
        }
        
        // Close checkout modal
        function closeCheckoutModal() {
            document.getElementById('checkoutModal').classList.remove('active');
        }
        
        // Select payment method
        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            
            event.target.closest('.payment-method').classList.add('selected');
        }
        
        // Process checkout
        async function processCheckout(event) {
            event.preventDefault();
            
            if (cart.length === 0) {
                showToast('Cart is empty', 'error');
                return;
            }
            
            const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const amountPaid = parseFloat(document.getElementById('amountPaid').value);
            const customerName = document.getElementById('customerName').value || 'Walk-in Customer';
            
            if (amountPaid < total) {
                showToast('Amount paid is less than total', 'error');
                return;
            }
            
            const change = amountPaid - total;
            
            // Show loading
            document.getElementById('loadingOverlay').classList.add('active');
            
            try {
                const saleData = {
                    customer_name: customerName,
                    payment_method: selectedPaymentMethod,
                    amount_paid: amountPaid,
                    items: cart.map(item => ({
                        product_id: item.product_id,
                        quantity: item.quantity,
                        price: item.price
                    }))
                };
                
                const response = await fetch('process_sale.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(saleData)
                });
                
                const result = await response.json();
                
                document.getElementById('loadingOverlay').classList.remove('active');
                
                if (result.success) {
                    showToast('✅ Transaction successful!', 'success');
                    
                    // Show professional receipt
                    showReceipt({
                        saleId: result.sale_id,
                        saleReference: result.sale_reference,
                        totalAmount: result.total_amount,
                        amountPaid: result.amount_paid,
                        change: result.change,
                        items: cart,
                        paymentMethod: selectedPaymentMethod
                    });
                    
                    // Clear cart and close modal
                    cart = [];
                    updateCart();
                    closeCheckoutModal();
                    
                    // Reload products to update stock
                    loadProducts();
                } else {
                    // Show detailed error message
                    console.error('Transaction failed:', result);
                    let errorMsg = result.message || 'Transaction failed';
                    if (result.debug) {
                        errorMsg += `\nDebug: ${result.debug.file}:${result.debug.line}`;
                        console.error('Debug info:', result.debug);
                    }
                    showToast(errorMsg, 'error');
                    alert('Transaction Error:\n' + errorMsg);
                }
            } catch (error) {
                document.getElementById('loadingOverlay').classList.remove('active');
                console.error('Checkout error:', error);
                showToast('Error processing transaction', 'error');
                alert('Error: ' + error.message);
            }
        }
        
        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            const toastIcon = document.getElementById('toastIcon');
            
            toastIcon.textContent = type === 'success' ? '✅' : '❌';
            toastMessage.textContent = message;
            toast.className = `toast ${type} active`;
            
            setTimeout(() => {
                toast.classList.remove('active');
            }, 3000);
        }
        
        // Create ripple effect
        function createRipple(event) {
            const button = event.currentTarget;
            const ripple = document.createElement('span');
            const rect = button.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = event.clientX - rect.left - size / 2;
            const y = event.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('product-ripple');
            
            button.appendChild(ripple);
            
            setTimeout(() => ripple.remove(), 600);
        }
        
        // Keyboard shortcuts
        function setupKeyboardShortcuts() {
            document.addEventListener('keydown', function(e) {
                // F2 - Focus search
                if (e.key === 'F2') {
                    e.preventDefault();
                    document.getElementById('searchInput').focus();
                }
                
                // F4 - Checkout
                if (e.key === 'F4' && cart.length > 0) {
                    e.preventDefault();
                    openCheckoutModal();
                }
                
                // ESC - Close modal
                if (e.key === 'Escape') {
                    closeCheckoutModal();
                }
            });
        }
        
        // Toggle barcode scanner
        function toggleBarcodeScanner() {
            const barcode = prompt('Enter barcode:');
            if (barcode) {
                const product = allProducts.find(p => p.barcode === barcode || p.sku === barcode);
                if (product) {
                    addToCart(product.product_id);
                } else {
                    showToast('Product not found', 'error');
                }
            }
        }
        
        // Get category icon
        function getCategoryIcon(category) {
            const icons = {
                'Pain Relief': '💊',
                'Antibiotics': '💉',
                'Vitamins': '🍊',
                'Cold & Flu': '🤧',
                'Supplements': '🌿',
                'Digestive Health': '🫃',
                'Skin Care': '🧴',
                'Eye Care': '👁️',
                'First Aid': '🩹',
                'Cardiovascular': '❤️',
                'Diabetes Care': '🩸',
                'Respiratory': '🫁',
                'Allergies': '🤧',
                'Women\'s Health': '👩',
                'Children\'s Health': '👶'
            };
            return icons[category] || '💊';
        }
        
        // Utility function
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        // Show Receipt Modal
        function showReceipt(data) {
            const modal = document.getElementById('receiptModal');
            
            // Populate receipt data
            document.getElementById('receiptNumber').textContent = data.saleReference;
            document.getElementById('receiptDateTime').textContent = new Date().toLocaleString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            document.getElementById('receiptCashier').textContent = 'Cashier';
            document.getElementById('receiptPaymentMethod').textContent = data.paymentMethod.toUpperCase();
            
            // Populate items
            const itemsList = document.getElementById('receiptItemsList');
            itemsList.innerHTML = data.items.map(item => `
                <div class="receipt-item">
                    <div class="receipt-item-details">
                        <div class="receipt-item-name">${escapeHtml(item.name)}</div>
                        <div class="receipt-item-qty">${item.quantity} × ₱${item.price.toFixed(2)}</div>
                    </div>
                    <div class="receipt-item-price">₱${(item.price * item.quantity).toFixed(2)}</div>
                </div>
            `).join('');
            
            // Populate totals
            document.getElementById('receiptSubtotal').textContent = '₱' + data.totalAmount.toFixed(2);
            document.getElementById('receiptTotal').textContent = '₱' + data.totalAmount.toFixed(2);
            document.getElementById('receiptPaid').textContent = '₱' + data.amountPaid.toFixed(2);
            document.getElementById('receiptChange').textContent = '₱' + data.change.toFixed(2);
            
            // Show modal
            modal.classList.add('active');
        }
        
        // Close Receipt Modal
        function closeReceiptModal() {
            document.getElementById('receiptModal').classList.remove('active');
        }
        
        // Print Receipt
        function printReceipt() {
            window.print();
        }
        
        // Add print styles
        const printStyles = `
            @media print {
                body * {
                    visibility: hidden;
                }
                .receipt-container, .receipt-container * {
                    visibility: visible;
                }
                .receipt-container {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                }
                .receipt-actions {
                    display: none !important;
                }
                .modal-header .close-modal {
                    display: none !important;
                }
            }
        `;
        
        // Inject print styles
        const styleSheet = document.createElement("style");
        styleSheet.textContent = printStyles;
        document.head.appendChild(styleSheet);
        
    </script>
</body>
</html>
