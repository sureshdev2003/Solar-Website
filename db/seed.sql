-- Solar E-Commerce Seed Data
-- This file populates the database with sample data for development and testing
-- Run after schema.sql to populate tables with realistic solar product data
-- Includes admin user, categories, products, and sample images

-- Insert admin user (password: admin123)
INSERT INTO users (name, email, password_hash, role) VALUES 
('Admin User', 'admin@solarstore.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('John Customer', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Insert main categories
INSERT INTO categories (name, slug, description, parent_id) VALUES 
('Solar Panels', 'solar-panels', 'High-efficiency solar panels for residential and commercial use', NULL),
('Inverters', 'inverters', 'Power inverters to convert DC to AC electricity', NULL),
('Batteries', 'batteries', 'Energy storage solutions for solar systems', NULL),
('Mounting Systems', 'mounting-systems', 'Roof and ground mounting hardware', NULL),
('Accessories', 'accessories', 'Cables, connectors, and monitoring equipment', NULL),
('Services', 'services', 'Installation and maintenance services', NULL);

-- Insert subcategories
INSERT INTO categories (name, slug, description, parent_id) VALUES 
('Monocrystalline Panels', 'monocrystalline-panels', 'High-efficiency single crystal panels', 1),
('Polycrystalline Panels', 'polycrystalline-panels', 'Cost-effective multi-crystal panels', 1),
('String Inverters', 'string-inverters', 'Traditional string inverter systems', 2),
('Microinverters', 'microinverters', 'Panel-level power optimization', 2),
('Lithium Batteries', 'lithium-batteries', 'Long-lasting lithium-ion storage', 3),
('Lead Acid Batteries', 'lead-acid-batteries', 'Traditional battery technology', 3);

-- Insert sample products
INSERT INTO products (category_id, sku, name, description, price, stock, weight) VALUES 
-- Solar Panels
(1, 'SP-MONO-400W', 'SolarMax 400W Monocrystalline Panel', 'High-efficiency 400W monocrystalline solar panel with 25-year warranty. Perfect for residential installations with limited roof space.', 299.99, 50, 22.5),
(1, 'SP-MONO-450W', 'SolarMax 450W Premium Panel', 'Premium 450W monocrystalline panel with advanced cell technology. Industry-leading efficiency of 22.1%.', 349.99, 30, 24.8),
(1, 'SP-POLY-320W', 'EcoSolar 320W Polycrystalline Panel', 'Reliable 320W polycrystalline panel offering excellent value. Ideal for large-scale installations.', 219.99, 75, 21.2),

-- Inverters
(2, 'INV-STR-5000W', 'PowerFlow 5000W String Inverter', 'Reliable 5000W string inverter with built-in monitoring and 12-year warranty. Suitable for residential systems.', 899.99, 25, 18.5),
(2, 'INV-MICRO-300W', 'MicroMax 300W Microinverter', 'Advanced 300W microinverter with panel-level optimization and 25-year warranty. Maximizes energy harvest.', 159.99, 100, 1.8),
(2, 'INV-STR-10000W', 'PowerFlow 10000W Commercial Inverter', 'High-capacity 10kW string inverter for commercial installations. Advanced grid management features.', 1599.99, 15, 35.2),

-- Batteries
(3, 'BAT-LI-10KWH', 'EnergyVault 10kWh Lithium Battery', 'Compact 10kWh lithium-ion battery system with integrated BMS. Perfect for home energy storage.', 4999.99, 20, 125.0),
(3, 'BAT-LI-5KWH', 'EnergyVault 5kWh Home Battery', 'Affordable 5kWh lithium battery for smaller homes. Expandable modular design.', 2799.99, 35, 68.5),
(3, 'BAT-LEAD-200AH', 'DeepCycle 200Ah Lead Acid Battery', 'Reliable 200Ah deep cycle battery for off-grid applications. Proven technology with 5-year warranty.', 299.99, 40, 58.2),

-- Mounting Systems
(4, 'MOUNT-ROOF-20', 'SecureMount Roof Kit (20 panels)', 'Complete roof mounting kit for 20 panels. Includes rails, clamps, and hardware. Wind and snow rated.', 599.99, 25, 45.8),
(4, 'MOUNT-GROUND-10', 'GroundMax 10-Panel Ground Mount', 'Adjustable ground mounting system for 10 panels. Easy installation with concrete footings.', 899.99, 15, 125.5),

-- Accessories
(5, 'ACC-CABLE-50FT', 'SolarFlex 50ft DC Cable Kit', 'High-quality 12AWG DC cable kit with MC4 connectors. UV resistant and rated for outdoor use.', 89.99, 60, 8.5);

-- Insert product images
INSERT INTO product_images (product_id, url, alt, position) VALUES 
-- Solar Panel Images
(1, '/assets/images/products/sp-mono-400w-1.jpg', 'SolarMax 400W Panel Front View', 1),
(1, '/assets/images/products/sp-mono-400w-2.jpg', 'SolarMax 400W Panel Side View', 2),
(2, '/assets/images/products/sp-mono-450w-1.jpg', 'SolarMax 450W Premium Panel', 1),
(3, '/assets/images/products/sp-poly-320w-1.jpg', 'EcoSolar 320W Panel', 1),

-- Inverter Images
(4, '/assets/images/products/inv-str-5000w-1.jpg', 'PowerFlow 5000W String Inverter', 1),
(5, '/assets/images/products/inv-micro-300w-1.jpg', 'MicroMax 300W Microinverter', 1),
(6, '/assets/images/products/inv-str-10000w-1.jpg', 'PowerFlow 10000W Commercial Inverter', 1),

-- Battery Images
(7, '/assets/images/products/bat-li-10kwh-1.jpg', 'EnergyVault 10kWh Battery System', 1),
(8, '/assets/images/products/bat-li-5kwh-1.jpg', 'EnergyVault 5kWh Home Battery', 1),
(9, '/assets/images/products/bat-lead-200ah-1.jpg', 'DeepCycle 200Ah Battery', 1),

-- Mounting System Images
(10, '/assets/images/products/mount-roof-20-1.jpg', 'SecureMount Roof Kit', 1),
(11, '/assets/images/products/mount-ground-10-1.jpg', 'GroundMax Ground Mount System', 1),

-- Accessory Images
(12, '/assets/images/products/acc-cable-50ft-1.jpg', 'SolarFlex DC Cable Kit', 1);

-- Insert sample order for testing
INSERT INTO orders (user_id, order_number, status, total, shipping_address, payment_status) VALUES 
(2, 'ORD-2024-001', 'Processing', 1199.98, '{"name":"John Customer","address":"123 Solar St","city":"Sunnyville","state":"CA","zip":"90210","phone":"555-0123"}', 'Paid');

-- Insert order items
INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES 
(1, 1, 2, 299.99),
(1, 4, 1, 899.99);

-- Insert payment record
INSERT INTO payments (order_id, provider, amount, status, transaction_id) VALUES 
(1, 'stub', 1199.98, 'Completed', 'TXN-STUB-001');