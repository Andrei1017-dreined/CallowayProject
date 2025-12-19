DROP DATABASE IF EXISTS calloway_pharmacy;
CREATE DATABASE calloway_pharmacy;
USE calloway_pharmacy;

-- Create products table
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    type ENUM('medicine', 'general') DEFAULT 'medicine',
    category VARCHAR(100),
    price DECIMAL(10, 2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    expiring_quantity INT NOT NULL DEFAULT 0,
    expiry_date DATE NOT NULL,
    location VARCHAR(255) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create employees table
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    role VARCHAR(255) NOT NULL,
    shift_start TIME,
    shift_end TIME,
    on_leave TINYINT(1) DEFAULT 0
);

-- Create sales table for POS
CREATE TABLE sales (
    sale_id INT AUTO_INCREMENT PRIMARY KEY,
    sale_reference VARCHAR(255) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'Cash',
    paid_amount DECIMAL(10,2) DEFAULT 0.00,
    change_amount DECIMAL(10,2) DEFAULT 0.00,
    cashier VARCHAR(255) DEFAULT 'POS',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create sale_items table for POS
CREATE TABLE sale_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE RESTRICT
);

-- Insert sample data into products
INSERT INTO products (name, category, price, stock_quantity) VALUES
('Paracetamol', 'Pain Relief', 2.50, 500),
('Ibuprofen', 'Pain Relief', 3.00, 300),
('Cough Syrup', 'Cold & Flu', 5.00, 200),
('Vitamin C', 'Supplements', 10.00, 400),
('Antibiotic Cream', 'First Aid', 7.50, 75);

-- Insert sample data into employees
INSERT INTO employees (name, role, shift_start, shift_end) VALUES
('John Doe', 'Pharmacist', '09:00:00', '17:00:00'),
('Jane Smith', 'Assistant', '10:00:00', '18:00:00');
