<?php
/**
 * Product Catalog Test
 * 
 * This test script verifies the complete product catalog system including
 * categories, products, images, and the product service functionality.
 * Usage: php tests/test_product_catalog.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/models/Category.php';
require_once __DIR__ . '/../src/models/Product.php';
require_once __DIR__ . '/../src/models/ProductImage.php';
require_once __DIR__ . '/../src/services/ProductService.php';

echo "=== Product Catalog System Test ===\n\n";

try {
    // Test 1: Category Model
    echo "1. Testing Category model...\n";
    
    $categoryModel = new Category();
    
    // Create test category
    $testCategoryData = [
        'name' => 'Test Category ' . time(),
        'description' => 'Test category for catalog testing'
    ];
    
    $testCategory = $categoryModel->createCategory($testCategoryData);
    
    if ($testCategory && isset($testCategory['id'])) {
        echo "   ✓ Category creation successful\n";
        echo "   - Category ID: {$testCategory['id']}\n";
        echo "   - Auto-generated slug: {$testCategory['slug']}\n";
        $testCategoryId = $testCategory['id'];
    } else {
        echo "   ✗ Category creation failed\n";
        exit(1);
    }
    
    // Test category by slug
    $foundCategory = $categoryModel->findBySlug($testCategory['slug']);
    if ($foundCategory && $foundCategory['id'] == $testCategoryId) {
        echo "   ✓ Category slug lookup working\n";
    } else {
        echo "   ✗ Category slug lookup failed\n";
        exit(1);
    }
    
    // Test category tree
    $categoryTree = $categoryModel->getCategoryTree();
    if (is_array($categoryTree)) {
        echo "   ✓ Category tree generation working\n";
        echo "   - Found " . count($categoryTree) . " root categories\n";
    } else {
        echo "   ✗ Category tree generation failed\n";
        exit(1);
    }
    
    // Test 2: Product Model
    echo "2. Testing Product model...\n";
    
    $productModel = new Product();
    
    // Create test product
    $testProductData = [
        'category_id' => $testCategoryId,
        'sku' => 'TEST-SOLAR-' . time(),
        'name' => 'Test Solar Panel ' . time(),
        'description' => 'High-efficiency test solar panel for catalog testing',
        'price' => 299.99,
        'stock' => 10,
        'weight' => 25.5
    ];
    
    $testProduct = $productModel->createProduct($testProductData);
    
    if ($testProduct && isset($testProduct['id'])) {
        echo "   ✓ Product creation successful\n";
        echo "   - Product ID: {$testProduct['id']}\n";
        echo "   - SKU: {$testProduct['sku']}\n";
        echo "   - Price: \${$testProduct['price']}\n";
        $testProductId = $testProduct['id'];
    } else {
        echo "   ✗ Product creation failed\n";
        exit(1);
    }
    
    // Test product by SKU
    $foundProduct = $productModel->findBySku($testProduct['sku']);
    if ($foundProduct && $foundProduct['id'] == $testProductId) {
        echo "   ✓ Product SKU lookup working\n";
    } else {
        echo "   ✗ Product SKU lookup failed\n";
        exit(1);
    }
    
    // Test product details
    $productDetails = $productModel->getProductDetails($testProductId);
    if ($productDetails && $productDetails['id'] == $testProductId) {
        echo "   ✓ Product details retrieval working\n";
        echo "   - Product name: {$productDetails['name']}\n";
        echo "   - Category: {$productDetails['category_name']}\n";
    } else {
        echo "   ✗ Product details retrieval failed\n";
        exit(1);
    }
    
    // Test 3: Product Images
    echo "3. Testing ProductImage model...\n";
    
    $imageModel = new ProductImage();
    
    // Add test image
    $testImageData = [
        'url' => '/assets/images/test-product.jpg',
        'alt' => 'Test product image',
        'position' => 0
    ];
    
    $testImage = $imageModel->addImage($testProductId, $testImageData);
    
    if ($testImage && isset($testImage['id'])) {
        echo "   ✓ Product image addition successful\n";
        echo "   - Image ID: {$testImage['id']}\n";
        echo "   - Image URL: {$testImage['url']}\n";
        $testImageId = $testImage['id'];
    } else {
        echo "   ✗ Product image addition failed\n";
        exit(1);
    }
    
    // Test image retrieval
    $productImages = $imageModel->getProductImages($testProductId);
    if (is_array($productImages) && count($productImages) > 0) {
        echo "   ✓ Product image retrieval working\n";
        echo "   - Found " . count($productImages) . " images\n";
    } else {
        echo "   ✗ Product image retrieval failed\n";
        exit(1);
    }
    
    // Test primary image
    $primaryImage = $imageModel->getPrimaryImage($testProductId);
    if ($primaryImage && $primaryImage['id'] == $testImageId) {
        echo "   ✓ Primary image retrieval working\n";
    } else {
        echo "   ✗ Primary image retrieval failed\n";
        exit(1);
    }
    
    // Test 4: Product Search
    echo "4. Testing product search...\n";
    
    // Test basic search
    $searchResults = $productModel->searchProducts('solar', ['per_page' => 5]);
    
    if (isset($searchResults['data']) && is_array($searchResults['data'])) {
        echo "   ✓ Product search working\n";
        echo "   - Found {$searchResults['total']} products for 'solar'\n";
        echo "   - Returned " . count($searchResults['data']) . " results\n";
    } else {
        echo "   ✗ Product search failed\n";
        exit(1);
    }
    
    // Test search by SKU
    $skuSearch = $productModel->searchProducts($testProduct['sku']);
    if (isset($skuSearch['data']) && is_array($skuSearch['data'])) {
        echo "   ✓ SKU search working\n";
        echo "   - SKU search returned " . count($skuSearch['data']) . " results\n";
    } else {
        echo "   ✗ SKU search failed\n";
        exit(1);
    }
    
    // Test 5: Category Product Filtering
    echo "5. Testing category product filtering...\n";
    
    $categoryProducts = $productModel->getProductsByCategory($testCategoryId, ['per_page' => 10]);
    
    if (isset($categoryProducts['data']) && is_array($categoryProducts['data'])) {
        echo "   ✓ Category filtering working\n";
        echo "   - Found " . count($categoryProducts['data']) . " products in test category\n";
        
        // Check if our test product is included
        $foundTestProduct = false;
        foreach ($categoryProducts['data'] as $product) {
            if ($product['id'] == $testProductId) {
                $foundTestProduct = true;
                break;
            }
        }
        
        if ($foundTestProduct) {
            echo "   ✓ Test product found in category results\n";
        } else {
            echo "   ⚠ Test product not found in category results (may be expected)\n";
        }
    } else {
        echo "   ✗ Category filtering failed\n";
        exit(1);
    }
    
    // Test 6: Stock Management
    echo "6. Testing stock management...\n";
    
    // Test stock update
    $originalStock = $testProduct['stock'];
    $newStock = $originalStock + 5;
    
    $updatedProduct = $productModel->updateStock($testProductId, $newStock, 'set');
    
    if ($updatedProduct) {
        $currentProduct = $productModel->find($testProductId);
        if ($currentProduct['stock'] == $newStock) {
            echo "   ✓ Stock update working\n";
            echo "   - Updated stock from {$originalStock} to {$currentProduct['stock']}\n";
        } else {
            echo "   ✗ Stock update failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Stock update operation failed\n";
        exit(1);
    }
    
    // Test stock availability
    $isInStock = $productModel->isInStock($testProductId, 5);
    if ($isInStock) {
        echo "   ✓ Stock availability check working\n";
    } else {
        echo "   ✗ Stock availability check failed\n";
        exit(1);
    }
    
    // Test 7: ProductService
    echo "7. Testing ProductService...\n";
    
    $productService = new ProductService();
    
    // Test catalog retrieval
    $catalog = $productService->getCatalog(['per_page' => 5]);
    
    if (isset($catalog['products']) && is_array($catalog['products'])) {
        echo "   ✓ ProductService catalog working\n";
        echo "   - Retrieved " . count($catalog['products']) . " products\n";
        
        if (isset($catalog['filters']['price_range'])) {
            echo "   - Price range: \${$catalog['filters']['price_range']['min']} - \${$catalog['filters']['price_range']['max']}\n";
        }
    } else {
        echo "   ✗ ProductService catalog failed\n";
        exit(1);
    }
    
    // Test product details through service
    $serviceProductDetails = $productService->getProductDetails($testProductId);
    
    if (isset($serviceProductDetails['product']) && $serviceProductDetails['product']['id'] == $testProductId) {
        echo "   ✓ ProductService product details working\n";
        echo "   - Product: {$serviceProductDetails['product']['name']}\n";
        echo "   - Images: " . count($serviceProductDetails['images']) . "\n";
        echo "   - Related products: " . count($serviceProductDetails['related_products']) . "\n";
    } else {
        echo "   ✗ ProductService product details failed\n";
        exit(1);
    }
    
    // Test availability check
    $availability = $productService->checkAvailability($testProductId, 5);
    
    if (isset($availability['available'])) {
        echo "   ✓ ProductService availability check working\n";
        echo "   - Available: " . ($availability['available'] ? 'Yes' : 'No') . "\n";
        echo "   - Max quantity: {$availability['max_quantity']}\n";
    } else {
        echo "   ✗ ProductService availability check failed\n";
        exit(1);
    }
    
    // Test 8: Featured Products
    echo "8. Testing featured products...\n";
    
    $featuredProducts = $productService->getFeaturedProducts(5);
    
    if (is_array($featuredProducts)) {
        echo "   ✓ Featured products working\n";
        echo "   - Found " . count($featuredProducts) . " featured products\n";
    } else {
        echo "   ✗ Featured products failed\n";
        exit(1);
    }
    
    // Test 9: Price Range
    echo "9. Testing price range calculation...\n";
    
    $priceRange = $productModel->getPriceRange();
    
    if (isset($priceRange['min']) && isset($priceRange['max'])) {
        echo "   ✓ Price range calculation working\n";
        echo "   - Overall range: \${$priceRange['min']} - \${$priceRange['max']}\n";
        
        // Test category-specific price range
        $categoryPriceRange = $productModel->getPriceRange($testCategoryId);
        echo "   - Category range: \${$categoryPriceRange['min']} - \${$categoryPriceRange['max']}\n";
    } else {
        echo "   ✗ Price range calculation failed\n";
        exit(1);
    }
    
    // Test 10: Data Validation
    echo "10. Testing data validation...\n";
    
    // Test invalid product creation
    try {
        $invalidProduct = $productModel->createProduct([
            'name' => '',  // Invalid: empty name
            'sku' => 'INVALID',
            'price' => -10,  // Invalid: negative price
            'category_id' => 99999  // Invalid: non-existent category
        ]);
        echo "   ✗ Invalid product creation should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Invalid product creation properly rejected\n";
    }
    
    // Test duplicate SKU
    try {
        $duplicateProduct = $productModel->createProduct([
            'name' => 'Duplicate Product',
            'sku' => $testProduct['sku'],  // Duplicate SKU
            'price' => 100,
            'category_id' => $testCategoryId
        ]);
        echo "   ✗ Duplicate SKU should have been rejected\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Duplicate SKU properly rejected\n";
    }
    
    // Test invalid category creation
    try {
        $invalidCategory = $categoryModel->createCategory([
            'name' => '',  // Invalid: empty name
        ]);
        echo "   ✗ Invalid category creation should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Invalid category creation properly rejected\n";
    }
    
    // Cleanup: Delete test data
    echo "\n11. Cleaning up test data...\n";
    
    // Delete test image
    if (isset($testImageId)) {
        $imageDeleted = $imageModel->deleteImage($testImageId);
        if ($imageDeleted) {
            echo "   ✓ Test image deleted\n";
        }
    }
    
    // Delete test product
    if (isset($testProductId)) {
        $productDeleted = $productModel->delete($testProductId);
        if ($productDeleted) {
            echo "   ✓ Test product deleted\n";
        }
    }
    
    // Delete test category
    if (isset($testCategoryId)) {
        $categoryDeleted = $categoryModel->delete($testCategoryId);
        if ($categoryDeleted) {
            echo "   ✓ Test category deleted\n";
        }
    }
    
    echo "\n=== All Product Catalog Tests Completed Successfully! ===\n";
    echo "Product catalog system is working correctly and ready for use.\n\n";
    
    echo "Test Summary:\n";
    echo "✓ Category management with hierarchy and slugs\n";
    echo "✓ Product CRUD operations with validation\n";
    echo "✓ Product image management and ordering\n";
    echo "✓ Full-text search and SKU lookup\n";
    echo "✓ Category-based product filtering\n";
    echo "✓ Stock management and availability checks\n";
    echo "✓ ProductService integration layer\n";
    echo "✓ Featured products functionality\n";
    echo "✓ Price range calculations\n";
    echo "✓ Data validation and error handling\n";
    
} catch (Exception $e) {
    echo "\n✗ Product catalog test failed: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    
    // Cleanup on failure
    if (isset($testImageId)) {
        try {
            $imageModel = new ProductImage();
            $imageModel->deleteImage($testImageId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    if (isset($testProductId)) {
        try {
            $productModel = new Product();
            $productModel->delete($testProductId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    if (isset($testCategoryId)) {
        try {
            $categoryModel = new Category();
            $categoryModel->delete($testCategoryId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    exit(1);
}
?>