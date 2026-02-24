-- Ferrys Restobar Database Schema
-- This schema defines the relational structure for the restaurant management system
-- Process flow: Admin management -> Menu/Inventory/Table setup -> Customer ordering -> Kitchen processing -> Payment/Feedback/Sales reporting

-- Admin users who manage the system
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    otp VARCHAR(6),
    otp_expiry DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Menu items available for ordering
CREATE TABLE menus (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category ENUM('foods','drinks','desserts') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    available BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_available (available)
);

-- Restaurant tables for dine-in orders
CREATE TABLE tables (
    id INT PRIMARY KEY AUTO_INCREMENT,
    table_number VARCHAR(10) NOT NULL,
    status ENUM('available','occupied','reserved') DEFAULT 'available',
    capacity INT DEFAULT 4,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Customer orders
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_type ENUM('dine_in','take_out') NOT NULL,
    table_id INT,
    customer_name VARCHAR(100),
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','gcash') NOT NULL,
    payment_status ENUM('pending','paid','cancelled') DEFAULT 'pending',
    order_status ENUM('pending','preparing','ready','served','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL,
    INDEX idx_order_type (order_type),
    INDEX idx_table_id (table_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_order_status (order_status),
    INDEX idx_created_at (created_at)
);

-- Individual items within orders
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    menu_id INT NOT NULL,
    quantity INT NOT NULL,
    size ENUM('regular','large') DEFAULT 'regular',
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_menu_id (menu_id)
);

-- Inventory tracking for menu items
CREATE TABLE inventory (
    id INT PRIMARY KEY AUTO_INCREMENT,
    menu_id INT NOT NULL UNIQUE,
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL DEFAULT 'pieces',
    min_stock INT NOT NULL DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    INDEX idx_menu_id (menu_id)
);

-- Non-food inventory tracking (supplies, utensils, etc.)
CREATE TABLE non_food_inventory (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL DEFAULT 'pieces',
    min_stock INT NOT NULL DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_name (name)
);

-- Customer feedback on orders
CREATE TABLE feedback (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    rating INT,
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending','responded') DEFAULT 'pending',
    responded_at TIMESTAMP NULL,
    customer_name VARCHAR(100),
    order_type ENUM('dine_in','take_out'),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    INDEX idx_order_id (order_id),
    INDEX idx_rating (rating),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Daily sales reporting
CREATE TABLE sales_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    date DATE NOT NULL UNIQUE,
    total_sales DECIMAL(10,2) DEFAULT 0.00,
    total_orders INT DEFAULT 0,
    cash_payments DECIMAL(10,2) DEFAULT 0.00,
    gcash_payments DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (date)
);

-- Process Flow Description:
-- 1. Admin Setup: Admins create/manage menus, tables, and inventory
-- 2. Customer Ordering: Customers select items from menus, place orders (dine-in links to tables)
-- 3. Order Processing: Orders contain multiple order_items, update inventory on placement
-- 4. Kitchen Workflow: Orders progress from pending -> preparing -> ready -> served
-- 5. Payment: Orders are marked as paid via cash or GCash
-- 6. Feedback: Customers can leave feedback on completed orders
-- 7. Reporting: Daily sales are aggregated from completed orders
-- 8. Inventory Management: Low stock alerts when inventory.quantity < inventory.min_stock
