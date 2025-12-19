-- ================================================================
-- CALLOWAY PHARMACY IMS - DATABASE MIGRATIONS
-- Step-by-step implementation of enhanced database schema
-- ================================================================

USE calloway_pharmacy;

-- ================================================================
-- MODULE 1: USER & ROLE MANAGEMENT
-- ================================================================

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role_id INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create roles table
CREATE TABLE IF NOT EXISTS roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_role_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create permissions table
CREATE TABLE IF NOT EXISTS permissions (
    permission_id INT AUTO_INCREMENT PRIMARY KEY,
    permission_name VARCHAR(100) NOT NULL UNIQUE,
    module VARCHAR(50) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_permission_name (permission_name),
    INDEX idx_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create role_permissions junction table
CREATE TABLE IF NOT EXISTS role_permissions (
    role_permission_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(permission_id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role_id, permission_id),
    INDEX idx_role (role_id),
    INDEX idx_permission (permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key to users table (after roles table exists)
ALTER TABLE users 
ADD CONSTRAINT fk_user_role 
FOREIGN KEY (role_id) REFERENCES roles(role_id) ON DELETE SET NULL;

-- Create activity_logs table for audit trail
CREATE TABLE IF NOT EXISTS activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    module VARCHAR(50) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_module (module),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default roles
INSERT INTO roles (role_name, description) VALUES
('Admin', 'Full system access with all permissions'),
('Cashier', 'Access to POS, sales, and basic inventory view'),
('Inventory Staff', 'Full inventory management and reporting access'),
('Manager', 'Access to reports, analytics, and system settings')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Insert default permissions
INSERT INTO permissions (permission_name, module, description) VALUES
-- User Management
('users.view', 'User Management', 'View users list'),
('users.create', 'User Management', 'Create new users'),
('users.edit', 'User Management', 'Edit user information'),
('users.delete', 'User Management', 'Delete users'),
('roles.manage', 'User Management', 'Manage roles and permissions'),

-- Product & Inventory
('products.view', 'Inventory', 'View products list'),
('products.create', 'Inventory', 'Add new products'),
('products.edit', 'Inventory', 'Edit product information'),
('products.delete', 'Inventory', 'Delete products'),
('inventory.adjust', 'Inventory', 'Adjust stock quantities'),
('inventory.view_cost', 'Inventory', 'View product cost prices'),

-- POS & Sales
('pos.access', 'POS', 'Access POS system'),
('pos.void_transaction', 'POS', 'Void completed transactions'),
('pos.apply_discount', 'POS', 'Apply discounts to sales'),
('sales.view', 'Sales', 'View sales records'),
('sales.void', 'Sales', 'Void sales transactions'),

-- Suppliers
('suppliers.view', 'Suppliers', 'View suppliers list'),
('suppliers.create', 'Suppliers', 'Add new suppliers'),
('suppliers.edit', 'Suppliers', 'Edit supplier information'),
('suppliers.delete', 'Suppliers', 'Delete suppliers'),

-- Reports
('reports.sales', 'Reports', 'View sales reports'),
('reports.inventory', 'Reports', 'View inventory reports'),
('reports.financial', 'Reports', 'View financial reports'),

-- System Settings
('settings.view', 'Settings', 'View system settings'),
('settings.edit', 'Settings', 'Modify system settings'),
('settings.backup', 'Settings', 'Perform database backups')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Assign permissions to Admin role (all permissions)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Admin'
ON DUPLICATE KEY UPDATE role_permission_id = role_permission_id;

-- Assign permissions to Cashier role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Cashier'
AND p.permission_name IN (
    'products.view',
    'pos.access',
    'pos.apply_discount',
    'sales.view'
)
ON DUPLICATE KEY UPDATE role_permission_id = role_permission_id;

-- Assign permissions to Inventory Staff role
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_name = 'Inventory Staff'
AND p.permission_name IN (
    'products.view',
    'products.create',
    'products.edit',
    'inventory.adjust',
    'inventory.view_cost',
    'suppliers.view',
    'suppliers.create',
    'suppliers.edit',
    'reports.inventory'
)
ON DUPLICATE KEY UPDATE role_permission_id = role_permission_id;

-- Create default admin user (password: admin123)
-- Password hash for 'admin123' using bcrypt
INSERT INTO users (username, email, password_hash, full_name, role_id, is_active)
SELECT 'admin', 'admin@callowaypharmacy.com', 
       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
       'System Administrator',
       role_id,
       1
FROM roles WHERE role_name = 'Admin'
ON DUPLICATE KEY UPDATE username = username;

-- ================================================================
-- MODULE 2: ENHANCED PRODUCT & INVENTORY MANAGEMENT
-- ================================================================

-- Create categories table
CREATE TABLE IF NOT EXISTS categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create suppliers table
CREATE TABLE IF NOT EXISTS suppliers (
    supplier_id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    address TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_supplier_name (supplier_name),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enhance products table (add new columns to existing table)
ALTER TABLE products 
ADD COLUMN IF NOT EXISTS sku VARCHAR(50) UNIQUE NULL AFTER product_id,
ADD COLUMN IF NOT EXISTS barcode VARCHAR(100) UNIQUE NULL AFTER sku,
ADD COLUMN IF NOT EXISTS category_id INT NULL AFTER category,
ADD COLUMN IF NOT EXISTS supplier_id INT NULL AFTER category_id,
ADD COLUMN IF NOT EXISTS cost_price DECIMAL(10,2) DEFAULT 0.00 AFTER price,
ADD COLUMN IF NOT EXISTS selling_price DECIMAL(10,2) NULL AFTER cost_price,
ADD COLUMN IF NOT EXISTS description TEXT NULL AFTER name,
ADD COLUMN IF NOT EXISTS reorder_level INT DEFAULT 10 AFTER stock_quantity,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Add indexes for enhanced products table
ALTER TABLE products 
ADD INDEX IF NOT EXISTS idx_sku (sku),
ADD INDEX IF NOT EXISTS idx_barcode (barcode),
ADD INDEX IF NOT EXISTS idx_category (category_id),
ADD INDEX IF NOT EXISTS idx_supplier (supplier_id),
ADD INDEX IF NOT EXISTS idx_expiry (expiry_date),
ADD INDEX IF NOT EXISTS idx_stock (stock_quantity);

-- Add foreign keys for enhanced products table (check if constraint exists first)
SET @constraint_check = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = 'calloway_pharmacy' 
    AND TABLE_NAME = 'products' 
    AND CONSTRAINT_NAME = 'fk_product_category');

SET @sql = IF(@constraint_check = 0, 
    'ALTER TABLE products ADD CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL', 
    'SELECT "Constraint fk_product_category already exists" AS Info');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @constraint_check = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = 'calloway_pharmacy' 
    AND TABLE_NAME = 'products' 
    AND CONSTRAINT_NAME = 'fk_product_supplier');

SET @sql = IF(@constraint_check = 0, 
    'ALTER TABLE products ADD CONSTRAINT fk_product_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id) ON DELETE SET NULL', 
    'SELECT "Constraint fk_product_supplier already exists" AS Info');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update selling_price to equal price for existing products
UPDATE products SET selling_price = price WHERE selling_price IS NULL;

-- Create stock_movements table for inventory tracking
CREATE TABLE IF NOT EXISTS stock_movements (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('IN', 'OUT', 'ADJUSTMENT') NOT NULL,
    quantity INT NOT NULL,
    reference_type VARCHAR(50) NULL COMMENT 'sale, purchase, adjustment, return',
    reference_id INT NULL COMMENT 'ID of related sale, purchase, etc',
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    notes TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_product (product_id),
    INDEX idx_movement_type (movement_type),
    INDEX idx_reference (reference_type, reference_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample categories
INSERT INTO categories (category_name, description) VALUES
('Pain Relief', 'Analgesics and pain management medications'),
('Antibiotics', 'Bacterial infection treatments'),
('Cold & Flu', 'Treatments for common cold and influenza'),
('Supplements', 'Vitamins and dietary supplements'),
('First Aid', 'Wound care and emergency medical supplies'),
('Prescription', 'Prescription-only medications'),
('OTC', 'Over-the-counter medications')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Insert sample suppliers
INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) VALUES
('MedSupply Philippines', 'Juan dela Cruz', '+63-917-123-4567', 'juan@medsupply.ph', 'Makati City, Metro Manila'),
('PharmaCare Distributors', 'Maria Santos', '+63-922-987-6543', 'maria@pharmacare.ph', 'Quezon City, Metro Manila'),
('HealthPlus Trading', 'Pedro Reyes', '+63-905-555-1234', 'pedro@healthplus.ph', 'Pasig City, Metro Manila')
ON DUPLICATE KEY UPDATE supplier_name = VALUES(supplier_name);

-- Create database views for common queries
CREATE OR REPLACE VIEW low_stock_products AS
SELECT 
    p.product_id,
    p.sku,
    p.name,
    p.stock_quantity,
    p.reorder_level,
    c.category_name,
    s.supplier_name,
    s.phone AS supplier_phone
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
WHERE p.stock_quantity <= p.reorder_level
AND p.is_active = 1
ORDER BY p.stock_quantity ASC;

CREATE OR REPLACE VIEW expiring_products AS
SELECT 
    p.product_id,
    p.sku,
    p.name,
    p.expiry_date,
    p.stock_quantity,
    DATEDIFF(p.expiry_date, CURDATE()) AS days_until_expiry,
    c.category_name
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
WHERE p.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
AND p.stock_quantity > 0
AND p.is_active = 1
ORDER BY p.expiry_date ASC;

-- ================================================================
-- MODULE 3: ENHANCED POS & SALES MANAGEMENT
-- ================================================================

-- Enhance sales table (add new columns)
ALTER TABLE sales 
ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER total,
ADD COLUMN IF NOT EXISTS tax_amount DECIMAL(10,2) DEFAULT 0.00 AFTER discount_amount,
ADD COLUMN IF NOT EXISTS subtotal DECIMAL(10,2) NULL AFTER sale_reference,
ADD COLUMN IF NOT EXISTS customer_name VARCHAR(100) NULL AFTER cashier,
ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER customer_name,
ADD COLUMN IF NOT EXISTS status ENUM('completed', 'voided', 'refunded') DEFAULT 'completed' AFTER notes,
ADD COLUMN IF NOT EXISTS voided_by INT NULL AFTER status,
ADD COLUMN IF NOT EXISTS voided_at DATETIME NULL AFTER voided_by,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Add indexes for sales table
ALTER TABLE sales 
ADD INDEX IF NOT EXISTS idx_sale_reference (sale_reference),
ADD INDEX IF NOT EXISTS idx_status (status),
ADD INDEX IF NOT EXISTS idx_created (created_at);

-- Add foreign key for voided_by (check if constraint exists first)
SET @constraint_check = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = 'calloway_pharmacy' 
    AND TABLE_NAME = 'sales' 
    AND CONSTRAINT_NAME = 'fk_sale_voided_by');

SET @sql = IF(@constraint_check = 0, 
    'ALTER TABLE sales ADD CONSTRAINT fk_sale_voided_by FOREIGN KEY (voided_by) REFERENCES users(user_id) ON DELETE SET NULL', 
    'SELECT "Constraint fk_sale_voided_by already exists" AS Info');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Enhance sale_items table (add discount support)
ALTER TABLE sale_items 
ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER unit_price,
ADD COLUMN IF NOT EXISTS tax_amount DECIMAL(10,2) DEFAULT 0.00 AFTER discount_amount;

-- Create sale_payments table for multiple payment methods
CREATE TABLE IF NOT EXISTS sale_payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    payment_method ENUM('CASH', 'GCASH', 'MAYA', 'CARD', 'BANK_TRANSFER') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    reference_number VARCHAR(100) NULL COMMENT 'Transaction reference for digital payments',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE,
    INDEX idx_sale (sale_id),
    INDEX idx_method (payment_method),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- VERIFICATION QUERIES
-- ================================================================

-- Check all tables created
SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    CREATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'calloway_pharmacy'
ORDER BY TABLE_NAME;

-- Check foreign keys
SELECT 
    TABLE_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'calloway_pharmacy'
AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME;

-- Display migration completion message
SELECT 'Database migrations completed successfully!' AS Status;
