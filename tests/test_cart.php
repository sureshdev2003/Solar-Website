<?php
/**
 * Shopping Cart System Test
 * 
 * This test script verifies the complete shopping cart system including
 * cart models, cart service, item management, and cart persistence.
 * Usage: php tests/test_cart.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/models/Cart.php';
require_once __DIR__ . '/../src/models/CartItem.php';
require_once __DIR__ . '/../src/models/Product.php';
require_once __DIR__ . '/../src/models/Category.php';
require_once __DIR__ . '/../src/services/CartService.php';

echo "=== Shopping Cart System Test ===\n\n";

try {
    // Setup: Create test data
    echo "Setting up test data...\n";
    
    $categoryModel = new Category();
    $productModel = new Product();
    $cartModel = new Cart();
    $cartItemModel = new CartItem();
    $cartService = new CartService();
    
    // Create test category
    $testCategory = $categoryModel->createCategory([
        'name' => 'Test Cart Category ' . time(),
        'description' => 'Test category for cart testing'
    ]);
    $testCategoryId = $testCategory['id'];
    
    // Create test products
    $testProduct1 = $productModel->createProduct([
        'category_id' => $testCategoryId,
        'sku' => 'TEST-CART-1-' . time(),
        'name' => 'Test Cart Product 1',
        'description' => 'First test product for cart testing',
        'price' => 100.00,
        'stock' => 10
    ]);
    $testProduct1Id = $testProduct1['id'];
    
    $testProduct2 = $productModel->createProduct([
        'category_id' => $testCategoryId,
        'sku' => 'TEST-CART-2-' . time(),
        'name' => 'Test Cart Product 2',
        'description' => 'Second test product for cart testing',
        'price' => 200.00,
        'stock' => 5
    ]);
    $testProduct2Id = $testProduct2['id'];
    
    echo "   ✓ Test data created\n";
    
    // Test 1: Cart Creation
    echo "1. Testing cart creation...\n";
    
    // Test guest cart creation
    $guestCart = $cartModel->getOrCreateCart(null, 'test_session_123');
    
    if ($guestCart && isset($guestCart['id'])) {
        echo "   ✓ Guest cart creation successful\n";
        echo "   - Cart ID: {$guestCart['id']}\n";
        echo "   - Session ID: {$guestCart['session_id']}\n";
        $testGuestCartId = $guestCart['id'];
    } else {
        echo "   ✗ Guest cart creation failed\n";
        exit(1);
    }
    
    // Test user cart creation
    $userCart = $cartModel->getOrCreateCart(999, null); // Fake user ID
    
    if ($userCart && isset($userCart['id'])) {
        echo "   ✓ User cart creation successful\n";
        echo "   - Cart ID: {$userCart['id']}\n";
        echo "   - User ID: {$userCart['user_id']}\n";
        $testUserCartId = $userCart['id'];
    } else {
        echo "   ✗ User cart creation failed\n";
        exit(1);
    }
    
    // Test 2: Adding Items to Cart
    echo "2. Testing add items to cart...\n";
    
    // Add item to guest cart
    $itemId1 = $cartModel->addItem($testGuestCartId, $testProduct1Id, 2);
    
    if ($itemId1) {
        echo "   ✓ Added item to guest cart\n";
        echo "   - Item ID: {$itemId1}\n";
    } else {
        echo "   ✗ Failed to add item to guest cart\n";
        exit(1);
    }
    
    // Add second item to guest cart
    $itemId2 = $cartModel->addItem($testGuestCartId, $testProduct2Id, 1);
    
    if ($itemId2) {
        echo "   ✓ Added second item to guest cart\n";
    } else {
        echo "   ✗ Failed to add second item to guest cart\n";
        exit(1);
    }
    
    // Test adding same item (should update quantity)
    $itemId3 = $cartModel->addItem($testGuestCartId, $testProduct1Id, 1);
    
    if ($itemId3 == $itemId1) {
        echo "   ✓ Adding same item updated quantity\n";
    } else {
        echo "   ✗ Adding same item failed to update quantity\n";
        exit(1);
    }
    
    // Test 3: Cart with Items Retrieval
    echo "3. Testing cart with items retrieval...\n";
    
    $cartWithItems = $cartModel->getCartWithItems($testGuestCartId);
    
    if ($cartWithItems && isset($cartWithItems['items'])) {
        echo "   ✓ Cart with items retrieval successful\n";
        echo "   - Items count: " . count($cartWithItems['items']) . "\n";
        echo "   - Total items: {$cartWithItems['total_items']}\n";
        echo "   - Subtotal: \${$cartWithItems['subtotal']}\n";
        
        // Verify calculations
        $expectedSubtotal = (3 * 100.00) + (1 * 200.00); // 3x product1 + 1x product2
        if (abs($cartWithItems['subtotal'] - $expectedSubtotal) < 0.01) {
            echo "   ✓ Subtotal calculation correct\n";
        } else {
            echo "   ✗ Subtotal calculation incorrect\n";
            exit(1);
        }
    } else {
        echo "   ✗ Cart with items retrieval failed\n";
        exit(1);
    }
    
    // Test 4: Cart Item Operations
    echo "4. Testing cart item operations...\n";
    
    // Update item quantity
    $updated = $cartModel->updateItemQuantity($testGuestCartId, $testProduct1Id, 5);
    
    if ($updated) {
        echo "   ✓ Item quantity update successful\n";
        
        // Verify update
        $updatedCart = $cartModel->getCartWithItems($testGuestCartId);
        $product1Item = null;
        foreach ($updatedCart['items'] as $item) {
            if ($item['product_id'] == $testProduct1Id) {
                $product1Item = $item;
                break;
            }
        }
        
        if ($product1Item && $product1Item['quantity'] == 5) {
            echo "   ✓ Quantity update verified\n";
        } else {
            echo "   ✗ Quantity update verification failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Item quantity update failed\n";
        exit(1);
    }
    
    // Remove item
    $removed = $cartModel->removeItem($testGuestCartId, $testProduct2Id);
    
    if ($removed) {
        echo "   ✓ Item removal successful\n";
        
        // Verify removal
        $updatedCart = $cartModel->getCartWithItems($testGuestCartId);
        if (count($updatedCart['items']) == 1) {
            echo "   ✓ Item removal verified\n";
        } else {
            echo "   ✗ Item removal verification failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Item removal failed\n";
        exit(1);
    }
    
    // Test 5: CartService Operations
    echo "5. Testing CartService operations...\n";
    
    // Test add to cart through service
    $result = $cartService->addToCart($testProduct2Id, 2, 999); // User ID 999
    
    if ($result['success']) {
        echo "   ✓ CartService add to cart successful\n";
        echo "   - Message: {$result['message']}\n";
    } else {
        echo "   ✗ CartService add to cart failed\n";
        exit(1);
    }
    
    // Test get cart through service
    $serviceCart = $cartService->getCart(999);
    
    if ($serviceCart && !empty($serviceCart['items'])) {
        echo "   ✓ CartService get cart successful\n";
        echo "   - Items: " . count($serviceCart['items']) . "\n";
    } else {
        echo "   ✗ CartService get cart failed\n";
        exit(1);
    }
    
    // Test cart validation
    $validation = $cartService->validateCart(999);
    
    if (isset($validation['valid'])) {
        echo "   ✓ Cart validation working\n";
        echo "   - Valid: " . ($validation['valid'] ? 'Yes' : 'No') . "\n";
        if (!empty($validation['issues'])) {
            echo "   - Issues: " . implode(', ', $validation['issues']) . "\n";
        }
    } else {
        echo "   ✗ Cart validation failed\n";
        exit(1);
    }
    
    // Test 6: Cart Merging
    echo "6. Testing cart merging...\n";
    
    // Add items to both carts first
    $cartModel->addItem($testGuestCartId, $testProduct2Id, 1);
    $cartModel->addItem($testUserCartId, $testProduct1Id, 1);
    
    // Merge guest cart into user cart
    $mergedCart = $cartModel->mergeGuestCart(999, 'test_session_123');
    
    if ($mergedCart) {
        echo "   ✓ Cart merging successful\n";
        
        // Verify merged cart contents
        $mergedCartWithItems = $cartModel->getCartWithItems($mergedCart['id']);
        if (count($mergedCartWithItems['items']) >= 1) {
            echo "   ✓ Merged cart contains items\n";
        } else {
            echo "   ✗ Merged cart verification failed\n";
            exit(1);
        }
        
        // Verify guest cart was deleted
        $guestCartAfterMerge = $cartModel->find($testGuestCartId);
        if (!$guestCartAfterMerge) {
            echo "   ✓ Guest cart cleaned up after merge\n";
        } else {
            echo "   ✗ Guest cart cleanup failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Cart merging failed\n";
        exit(1);
    }
    
    // Test 7: Stock Validation
    echo "7. Testing stock validation...\n";
    
    // Try to add more items than available stock
    try {
        $cartService->addToCart($testProduct2Id, 10, 999); // Only 5 in stock
        echo "   ✗ Stock validation should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Stock validation working\n";
        echo "   - Error: {$e->getMessage()}\n";
    }
    
    // Test 8: Cart Statistics
    echo "8. Testing cart statistics...\n";
    
    $stats = $cartService->getCartStatistics();
    
    if (isset($stats['total_carts'])) {
        echo "   ✓ Cart statistics working\n";
        echo "   - Total carts: {$stats['total_carts']}\n";
        echo "   - User carts: {$stats['user_carts']}\n";
        echo "   - Guest carts: {$stats['guest_carts']}\n";
    } else {
        echo "   ✗ Cart statistics failed\n";
        exit(1);
    }
    
    // Test 9: Cart Summary and Calculations
    echo "9. Testing cart summary and calculations...\n";
    
    $summary = $cartModel->getCartSummary($mergedCart['id']);
    
    if ($summary && isset($summary['subtotal'])) {
        echo "   ✓ Cart summary working\n";
        echo "   - Subtotal: {$summary['formatted_subtotal']}\n";
        echo "   - Tax: {$summary['formatted_tax_amount']}\n";
        echo "   - Total: {$summary['formatted_total']}\n";
    } else {
        echo "   ✗ Cart summary failed\n";
        exit(1);
    }
    
    // Test 10: Error Handling
    echo "10. Testing error handling...\n";
    
    // Test invalid product ID
    try {
        $cartService->addToCart(99999, 1, 999);
        echo "   ✗ Invalid product ID should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Invalid product ID properly rejected\n";
    }
    
    // Test invalid quantity
    try {
        $cartService->addToCart($testProduct1Id, -1, 999);
        echo "   ✗ Invalid quantity should have failed\n";
        exit(1);
    } catch (Exception $e) {
        echo "   ✓ Invalid quantity properly rejected\n";
    }
    
    // Cleanup: Delete test data
    echo "\n11. Cleaning up test data...\n";
    
    // Clear and delete carts
    if (isset($mergedCart['id'])) {
        $cartModel->clearCart($mergedCart['id']);
        $cartModel->delete($mergedCart['id']);
        echo "   ✓ Test cart deleted\n";
    }
    
    // Delete test products
    $productModel->delete($testProduct1Id);
    $productModel->delete($testProduct2Id);
    echo "   ✓ Test products deleted\n";
    
    // Delete test category
    $categoryModel->delete($testCategoryId);
    echo "   ✓ Test category deleted\n";
    
    echo "\n=== All Shopping Cart Tests Completed Successfully! ===\n";
    echo "Shopping cart system is working correctly and ready for use.\n\n";
    
    echo "Test Summary:\n";
    echo "✓ Cart creation for guests and users\n";
    echo "✓ Item addition and quantity management\n";
    echo "✓ Cart retrieval with calculations\n";
    echo "✓ Item updates and removal\n";
    echo "✓ CartService high-level operations\n";
    echo "✓ Cart merging for user login\n";
    echo "✓ Stock validation and error handling\n";
    echo "✓ Cart statistics and analytics\n";
    echo "✓ Cart summary and tax calculations\n";
    echo "✓ Comprehensive error handling\n";
    
} catch (Exception $e) {
    echo "\n✗ Shopping cart test failed: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    
    // Cleanup on failure
    if (isset($testGuestCartId)) {
        try {
            $cartModel = new Cart();
            $cartModel->clearCart($testGuestCartId);
            $cartModel->delete($testGuestCartId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    if (isset($testUserCartId)) {
        try {
            $cartModel = new Cart();
            $cartModel->clearCart($testUserCartId);
            $cartModel->delete($testUserCartId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    if (isset($testProduct1Id)) {
        try {
            $productModel = new Product();
            $productModel->delete($testProduct1Id);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    if (isset($testProduct2Id)) {
        try {
            $productModel = new Product();
            $productModel->delete($testProduct2Id);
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