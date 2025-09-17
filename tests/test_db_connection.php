<?php
/**
 * Database Connection Test
 * 
 * This test script verifies database connectivity and basic operations.
 * Run this script to ensure database configuration is correct before proceeding.
 * Usage: php tests/test_db_connection.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

echo "=== Solar E-Commerce Database Connection Test ===\n\n";

try {
    // Test 1: Database Connection
    echo "1. Testing database connection...\n";
    $db = Database::getInstance();
    $connection = $db->getConnection();
    
    if ($connection) {
        echo "   ✓ Database connection successful\n";
    } else {
        echo "   ✗ Database connection failed\n";
        exit(1);
    }
    
    // Test 2: Basic Query
    echo "2. Testing basic query...\n";
    $result = $db->fetch("SELECT 1 as test");
    
    if ($result && $result['test'] == 1) {
        echo "   ✓ Basic query successful\n";
    } else {
        echo "   ✗ Basic query failed\n";
        exit(1);
    }
    
    // Test 3: Table Existence
    echo "3. Checking required tables...\n";
    $requiredTables = [
        'users', 'categories', 'products', 'product_images',
        'carts', 'cart_items', 'orders', 'order_items',
        'password_resets', 'payments'
    ];
    
    foreach ($requiredTables as $table) {
        $result = $db->fetch("SHOW TABLES LIKE ?", [$table]);
        if ($result) {
            echo "   ✓ Table '{$table}' exists\n";
        } else {
            echo "   ✗ Table '{$table}' missing\n";
            echo "   Please run: mysql -u " . DB_USER . " -p " . DB_NAME . " < db/schema.sql\n";
            exit(1);
        }
    }
    
    // Test 4: Sample Data
    echo "4. Checking sample data...\n";
    
    $userCount = $db->fetch("SELECT COUNT(*) as count FROM users")['count'];
    $categoryCount = $db->fetch("SELECT COUNT(*) as count FROM categories")['count'];
    $productCount = $db->fetch("SELECT COUNT(*) as count FROM products")['count'];
    
    echo "   - Users: {$userCount}\n";
    echo "   - Categories: {$categoryCount}\n";
    echo "   - Products: {$productCount}\n";
    
    if ($userCount > 0 && $categoryCount > 0 && $productCount > 0) {
        echo "   ✓ Sample data loaded\n";
    } else {
        echo "   ⚠ Sample data missing (run: mysql -u " . DB_USER . " -p " . DB_NAME . " < db/seed.sql)\n";
    }
    
    // Test 5: Prepared Statements
    echo "5. Testing prepared statements...\n";
    $adminUser = $db->fetch("SELECT * FROM users WHERE role = ?", ['admin']);
    
    if ($adminUser) {
        echo "   ✓ Prepared statements working\n";
        echo "   - Admin user: {$adminUser['email']}\n";
    } else {
        echo "   ✗ Prepared statements failed or no admin user found\n";
        exit(1);
    }
    
    // Test 6: Transaction Support
    echo "6. Testing transaction support...\n";
    
    try {
        $db->beginTransaction();
        $db->query("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)", 
                  ['Test Category', 'test-category', 'Test description']);
        $db->rollback();
        
        // Check if rollback worked
        $testCategory = $db->fetch("SELECT * FROM categories WHERE slug = ?", ['test-category']);
        
        if (!$testCategory) {
            echo "   ✓ Transaction rollback working\n";
        } else {
            echo "   ✗ Transaction rollback failed\n";
            // Clean up
            $db->query("DELETE FROM categories WHERE slug = ?", ['test-category']);
        }
    } catch (Exception $e) {
        echo "   ✗ Transaction test failed: " . $e->getMessage() . "\n";
        if ($db->inTransaction()) {
            $db->rollback();
        }
    }
    
    // Test 7: Full-text Search
    echo "7. Testing full-text search...\n";
    
    $searchResults = $db->fetchAll("SELECT * FROM products WHERE MATCH(name, description) AGAINST(? IN NATURAL LANGUAGE MODE)", ['solar']);
    
    if (count($searchResults) > 0) {
        echo "   ✓ Full-text search working (" . count($searchResults) . " results for 'solar')\n";
    } else {
        echo "   ⚠ Full-text search returned no results (may need to rebuild index)\n";
    }
    
    echo "\n=== All Tests Completed Successfully! ===\n";
    echo "Database is ready for the Solar E-Commerce application.\n\n";
    
    echo "Next steps:\n";
    echo "1. Copy .env.example to .env and configure settings\n";
    echo "2. Set up web server to point to the public/ directory\n";
    echo "3. Access the application at: " . APP_URL . "\n";
    echo "4. Admin login: admin@solarstore.com / admin123\n";
    
} catch (Exception $e) {
    echo "\n✗ Database test failed: " . $e->getMessage() . "\n";
    echo "\nTroubleshooting:\n";
    echo "1. Check database credentials in .env file\n";
    echo "2. Ensure MySQL service is running\n";
    echo "3. Verify database '" . DB_NAME . "' exists\n";
    echo "4. Run schema.sql to create tables\n";
    echo "5. Run seed.sql to populate sample data\n";
    exit(1);
}
?>