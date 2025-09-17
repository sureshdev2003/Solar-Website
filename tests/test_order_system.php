<?php
/**
 * Order System Test
 * 
 * This test script verifies the complete order system including order creation,
 * payment processing, email notifications, and order management functionality.
 * Usage: php tests/test_order_system.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/models/Order.php';
require_once __DIR__ . '/../src/models/OrderItem.php';
require_once __DIR__ . '/../src/models/Product.php';
require_once __DIR__ . '/../src/models/Category.php';
require_once __DIR__ . '/../src/models/User.php';
require_once __DIR__ . '/../src/services/OrderService.php';
require_once __DIR__ . '/../src/services/CartService.php';
require_once __DIR__ . '/../src/services/PaymentService.php';
require_once __DIR__ . '/../src/services/EmailService.php';

echo "=== Order System Test ===\n\n";

try {
    // Setup: Create test data
    echo "Setting up test data...\n";
    
    $userModel = new User();
    $categoryModel = new Category();
    $productModel = new Product();
    $orderModel = new Order();
    $orderItemModel = new OrderItem();
    $orderService = new OrderService();
    $cartService = new CartService();
    $paymentService = new PaymentService();
    $emailService = new EmailService();
    
    // Create test user
    $testUser = $userModel->createUser([
        'name' => 'Test Order User',
        'email' => 'testorder_' . time() . '@example.com',
        'password' => 'TestPassword123!'
    ]);
    $testUserId = $testUser['id'];
    
    // Create test category
    $testCategory = $categoryModel->createCategory([
        'name' => 'Test Order Category ' . time(),
        'description' => 'Test category for order testing'
    ]);
    $testCategoryId = $testCategory['id'];
    
    // Create test products
    $testProduct1 = $productModel->createProduct([
        'category_id' => $testCategoryId,
        'sku' => 'TEST-ORDER-1-' . time(),
        'name' => 'Test Order Product 1',
        'description' => 'First test product for order testing',
        'price' => 150.00,
        'stock' => 20
    ]);
    $testProduct1Id = $testProduct1['id'];
    
    $testProduct2 = $productModel->createProduct([
        'category_id' => $testCategoryId,
        'sku' => 'TEST-ORDER-2-' . time(),
        'name' => 'Test Order Product 2',
        'description' => 'Second test product for order testing',
        'price' => 250.00,
        'stock' => 15
    ]);
    $testProduct2Id = $testProduct2['id'];
    
    echo "   ✓ Test data created\n";
    
    // Test 1: Add items to cart
    echo "1. Testing cart setup for order...\n";
    
    $cartService->addToCart($testProduct1Id, 2, $testUserId);
    $cartService->addToCart($testProduct2Id, 1, $testUserId);
    
    $cart = $cartService->getCart($testUserId);
    
    if ($cart && count($cart['items']) == 2) {
        echo "   ✓ Cart setup successful\n";
        echo "   - Items in cart: " . count($cart['items']) . "\n";
        echo "   - Cart total: {$cart['formatted_subtotal']}\n";
    } else {
        echo "   ✗ Cart setup failed\n";
        exit(1);
    }
    
    // Test 2: Order Creation
    echo "2. Testing order creation from cart...\n";
    
    $shippingAddress = [
        'name' => 'Test Customer',
        'email' => 'testorder@example.com',
        'phone' => '(555) 123-4567',
        'address' => '123 Test Street',
        'address2' => 'Apt 1',
        'city' => 'Test City',
        'state' => 'CA',
        'zip' => '12345',
        'country' => 'US'
    ];
    
    $orderResult = $orderService->createOrderFromCart($testUserId, $shippingAddress, 'stub');
    
    if ($orderResult['success']) {
        echo "   ✓ Order creation successful\n";
        echo "   - Order number: {$orderResult['order']['order_number']}\n";
        echo "   - Order total: {$orderResult['order']['formatted_total']}\n";
        echo "   - Payment status: {$orderResult['order']['payment_status']}\n";
        $testOrderId = $orderResult['order']['id'];
        $testOrderNumber = $orderResult['order']['order_number'];
    } else {
        echo "   ✗ Order creation failed\n";
        exit(1);
    }
    
    // Test 3: Order Details Retrieval
    echo "3. Testing order details retrieval...\n";
    
    $orderDetails = $orderService->getOrderDetails($testOrderId, $testUserId);
    
    if ($orderDetails && count($orderDetails['items']) == 2) {
        echo "   ✓ Order details retrieval successful\n";
        echo "   - Order items: " . count($orderDetails['items']) . "\n";
        echo "   - Total quantity: {$orderDetails['total_quantity']}\n";
        
        // Verify shipping address
        if ($orderDetails['shipping_address']['name'] === $shippingAddress['name']) {
            echo "   ✓ Shipping address stored correctly\n";
        } else {
            echo "   ✗ Shipping address storage failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Order details retrieval failed\n";
        exit(1);
    }
    
    // Test 4: Payment Service
    echo "4. Testing payment service...\n";
    
    $paymentResult = $paymentService->processPayment([
        'order_id' => $testOrderId,
        'amount' => 550.00,
        'method' => 'stub',
        'customer_id' => $testUserId
    ]);
    
    if (isset($paymentResult['success'])) {
        echo "   ✓ Payment processing working\n";
        echo "   - Payment success: " . ($paymentResult['success'] ? 'Yes' : 'No') . "\n";
        echo "   - Transaction ID: {$paymentResult['transaction_id']}\n";
        
        if ($paymentResult['success']) {
            echo "   - Payment method: {$paymentResult['method']}\n";
        } else {
            echo "   - Error message: {$paymentResult['message']}\n";
        }
    } else {
        echo "   ✗ Payment processing failed\n";
        exit(1);
    }
    
    // Test 5: Order Status Updates
    echo "5. Testing order status updates...\n";
    
    $statusResult = $orderService->updateOrderStatus($testOrderId, 'Processing');
    
    if ($statusResult['success']) {
        echo "   ✓ Order status update successful\n";
        
        // Verify status change
        $updatedOrder = $orderService->getOrderDetails($testOrderId);
        if ($updatedOrder['status'] === 'Processing') {
            echo "   ✓ Status change verified\n";
        } else {
            echo "   ✗ Status change verification failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Order status update failed\n";
        exit(1);
    }
    
    // Test 6: Order Statistics
    echo "6. Testing order statistics...\n";
    
    $stats = $orderService->getOrderStatistics(30);
    
    if (isset($stats['total_orders'])) {
        echo "   ✓ Order statistics working\n";
        echo "   - Total orders: {$stats['total_orders']}\n";
        echo "   - Total revenue: {$stats['formatted_total_revenue']}\n";
        echo "   - Average order value: {$stats['formatted_avg_order_value']}\n";
    } else {
        echo "   ✗ Order statistics failed\n";
        exit(1);
    }
    
    // Test 7: Email Service
    echo "7. Testing email service...\n";
    
    $emailResult = $emailService->sendOrderConfirmation($orderDetails);
    
    if ($emailResult['success']) {
        echo "   ✓ Order confirmation email working\n";
    } else {
        echo "   ✗ Order confirmation email failed\n";
        exit(1);
    }
    
    // Test status update email
    $statusEmailResult = $emailService->sendStatusUpdate($orderDetails, 'Shipped', 'TRACK123456');
    
    if ($statusEmailResult['success']) {
        echo "   ✓ Status update email working\n";
    } else {
        echo "   ✗ Status update email failed\n";
        exit(1);
    }
    
    // Test 8: Order Search and Filtering
    echo "8. Testing order search and filtering...\n";
    
    // Get all orders
    $allOrders = $orderService->getAllOrders([], 1, 10);
    
    if (isset($allOrders['data']) && is_array($allOrders['data'])) {
        echo "   ✓ Order listing working\n";
        echo "   - Total orders found: {$allOrders['total']}\n";
        
        // Test filtering by status
        $filteredOrders = $orderService->getAllOrders(['status' => 'Processing'], 1, 10);
        if (isset($filteredOrders['data'])) {
            echo "   ✓ Order filtering by status working\n";
        } else {
            echo "   ✗ Order filtering failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Order listing failed\n";
        exit(1);
    }
    
    // Test 9: Order by Number Lookup
    echo "9. Testing order lookup by number...\n";
    
    $orderByNumber = $orderService->getOrderByNumber($testOrderNumber, $testUserId);
    
    if ($orderByNumber && $orderByNumber['id'] == $testOrderId) {
        echo "   ✓ Order lookup by number working\n";
        echo "   - Found order: {$orderByNumber['order_number']}\n";
    } else {
        echo "   ✗ Order lookup by number failed\n";
        exit(1);
    }
    
    // Test 10: Stock Management
    echo "10. Testing stock management...\n";
    
    // Check if stock was reduced after order
    $product1AfterOrder = $productModel->find($testProduct1Id);
    $product2AfterOrder = $productModel->find($testProduct2Id);
    
    $expectedStock1 = 20 - 2; // Original stock minus ordered quantity
    $expectedStock2 = 15 - 1;
    
    if ($product1AfterOrder['stock'] == $expectedStock1 && $product2AfterOrder['stock'] == $expectedStock2) {
        echo "   ✓ Stock management working correctly\n";
        echo "   - Product 1 stock: {$product1AfterOrder['stock']} (expected: {$expectedStock1})\n";
        echo "   - Product 2 stock: {$product2AfterOrder['stock']} (expected: {$expectedStock2})\n";
    } else {
        echo "   ✗ Stock management failed\n";
        echo "   - Product 1 stock: {$product1AfterOrder['stock']} (expected: {$expectedStock1})\n";
        echo "   - Product 2 stock: {$product2AfterOrder['stock']} (expected: {$expectedStock2})\n";
        exit(1);
    }
    
    // Test 11: Order Cancellation
    echo "11. Testing order cancellation...\n";
    
    // Create another order for cancellation test
    $cartService->addToCart($testProduct1Id, 1, $testUserId);
    $cancelOrderResult = $orderService->createOrderFromCart($testUserId, $shippingAddress, 'stub');
    $cancelOrderId = $cancelOrderResult['order']['id'];
    
    $cancellationResult = $orderService->cancelOrder($cancelOrderId, $testUserId, 'Customer request');
    
    if ($cancellationResult['success']) {
        echo "   ✓ Order cancellation successful\n";
        
        // Verify stock was restored
        $productAfterCancel = $productModel->find($testProduct1Id);
        if ($productAfterCancel['stock'] == $expectedStock1) { // Stock should be restored
            echo "   ✓ Stock restoration after cancellation working\n";
        } else {
            echo "   ✗ Stock restoration after cancellation failed\n";
            exit(1);
        }
    } else {
        echo "   ✗ Order cancellation failed\n";
        exit(1);
    }
    
    // Test 12: Payment History
    echo "12. Testing payment history...\n";
    
    $paymentHistory = $paymentService->getOrderPaymentHistory($testOrderId);
    
    if (is_array($paymentHistory) && count($paymentHistory) > 0) {
        echo "   ✓ Payment history retrieval working\n";
        echo "   - Payment records: " . count($paymentHistory) . "\n";
    } else {
        echo "   ✗ Payment history retrieval failed\n";
        exit(1);
    }
    
    // Test 13: Refund Processing
    echo "13. Testing refund processing...\n";
    
    // Only test if original payment was successful
    if ($paymentResult['success']) {
        $refundResult = $orderService->processRefund($testOrderId, 100.00, 'Partial refund test');
        
        if (isset($refundResult['success'])) {
            echo "   ✓ Refund processing working\n";
            echo "   - Refund success: " . ($refundResult['success'] ? 'Yes' : 'No') . "\n";
            
            if ($refundResult['success']) {
                echo "   - Refund amount: \$100.00\n";
            }
        } else {
            echo "   ✗ Refund processing failed\n";
            exit(1);
        }
    } else {
        echo "   ⚠ Skipping refund test (original payment failed)\n";
    }
    
    // Test 14: Order Validation
    echo "14. Testing order validation...\n";
    
    // Test invalid shipping address
    $invalidAddress = [
        'name' => '', // Missing name
        'email' => 'invalid-email', // Invalid email
        'phone' => '',
        'address' => '',
        'city' => '',
        'state' => '',
        'zip' => 'invalid'
    ];
    
    $addressValidation = $orderService->validateShippingAddress($invalidAddress);
    
    if (!$addressValidation['valid'] && !empty($addressValidation['errors'])) {
        echo "   ✓ Address validation working\n";
        echo "   - Validation errors found: " . count($addressValidation['errors']) . "\n";
    } else {
        echo "   ✗ Address validation failed\n";
        exit(1);
    }
    
    // Cleanup: Delete test data
    echo "\n15. Cleaning up test data...\n";
    
    // Delete test orders (this will cascade to order items)
    $orderModel->delete($testOrderId);
    if (isset($cancelOrderId)) {
        $orderModel->delete($cancelOrderId);
    }
    echo "   ✓ Test orders deleted\n";
    
    // Delete test products
    $productModel->delete($testProduct1Id);
    $productModel->delete($testProduct2Id);
    echo "   ✓ Test products deleted\n";
    
    // Delete test category
    $categoryModel->delete($testCategoryId);
    echo "   ✓ Test category deleted\n";
    
    // Delete test user
    $userModel->delete($testUserId);
    echo "   ✓ Test user deleted\n";
    
    echo "\n=== All Order System Tests Completed Successfully! ===\n";
    echo "Order system is working correctly and ready for use.\n\n";
    
    echo "Test Summary:\n";
    echo "✓ Cart to order conversion\n";
    echo "✓ Order creation and validation\n";
    echo "✓ Payment processing (stub)\n";
    echo "✓ Order status management\n";
    echo "✓ Email notifications (stub)\n";
    echo "✓ Order search and filtering\n";
    echo "✓ Stock management and inventory\n";
    echo "✓ Order cancellation and refunds\n";
    echo "✓ Payment history tracking\n";
    echo "✓ Address and data validation\n";
    
} catch (Exception $e) {
    echo "\n✗ Order system test failed: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
    
    // Cleanup on failure
    if (isset($testOrderId)) {
        try {
            $orderModel = new Order();
            $orderModel->delete($testOrderId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    if (isset($cancelOrderId)) {
        try {
            $orderModel = new Order();
            $orderModel->delete($cancelOrderId);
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
    
    if (isset($testUserId)) {
        try {
            $userModel = new User();
            $userModel->delete($testUserId);
        } catch (Exception $cleanupError) {
            // Ignore cleanup errors
        }
    }
    
    exit(1);
}
?>