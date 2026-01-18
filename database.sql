

-- Gas inventory (only one product - gas)
CREATE TABLE gas_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    total_kg DECIMAL(10, 2) NOT NULL,
    price_per_kg DECIMAL(10, 2) NOT NULL,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert initial data (Admin will update this)
INSERT INTO gas_inventory (total_kg, price_per_kg) VALUES (0, 0);

-- Gas restocks (when new gas is brought)
CREATE TABLE gas_restocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kg_added DECIMAL(10, 2) NOT NULL,
    price_per_kg DECIMAL(10, 2) NOT NULL,
    restock_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sales transactions (with payment method)
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kg_sold DECIMAL(10, 2) NOT NULL,
    price_per_kg DECIMAL(10, 2) NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('POS', 'Cash', 'Transfer') NOT NULL DEFAULT 'Cash',
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
