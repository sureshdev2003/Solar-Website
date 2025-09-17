<?php
/**
 * Order Service
 * 
 * This service provides high-level order operations including order creation,
 * checkout processing, payment handling, and order management. Coordinates
 * between cart, order, and payment systems for complete order lifecycle.
 */

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/CartService.php';
require_once __DIR__ . '/PaymentService.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/../../includes/helpers.php';

class OrderService {
    private $orderModel;
    private $orderItemModel;
    private $cartService;
    private $paymentService;
    private $emailService;
    
    public function __construct() {
        $this->orderModel = new Order();
        $this->orderItemModel = new OrderItem();
        $this->cartService = new CartService();
        $this->paymentService = new PaymentService();
        $this->emailService = new EmailService();
    }
    
    /**
     * Create order from cart
     */
    public function createOrderFromCart($userId, $shippingAddress, $paymentMethod = 'stub') {
        // Validate cart
        $cartValidation = $this->cartService->validateCart($userId);
        
        if (!$cartValidation['valid']) {
            throw new Exception('Cart validation failed: ' . implode(', ', $cartValidation['issues']));
        }
        
        $cart = $cartValidation['cart'];
        
        if (empty($cart['items'])) {
            throw new Exception('Cart is empty.');
        }
        
        // Calculate totals
        $subtotal = $cart['subtotal'];
        $shippingCost = $this->cartService->calculateShipping($cart, $shippingAddress);
        $taxAmount = $this->cartService->calculateTax($subtotal, $shippingAddress);
        $total = $subtotal + $shippingCost + $taxAmount;
        
        $this->orderModel->beginTransaction();
        
        try {
            // Create order
            $orderData = [
                'user_id' => $userId,
                'total' => $total,
                'shipping_address' => $shippingAddress,
                'status' => 'Pending',
                'payment_status' => 'Pending'
            ];
            
            $order = $this->orderModel->createOrder($orderData);
            
            // Create order items from cart
            $this->orderItemModel->createFromCart($order['id'], $cart['items']);
            
            // Clear cart after successful order creation
            $this->cartService->clearCart($userId);
            
            // Process payment
            $paymentResult = $this->paymentService->processPayment([
                'order_id' => $order['id'],
                'amount' => $total,
                'method' => $paymentMethod,
                'customer_id' => $userId
            ]);
            
            if ($paymentResult['success']) {
                $this->orderModel->updatePaymentStatus($order['id'], 'Paid');
                $order['payment_status'] = 'Paid';
            } else {
                $this->orderModel->updatePaymentStatus($order['id'], 'Failed');
                $order['payment_status'] = 'Failed';
            }
            
            $this->orderModel->commit();
            
            // Send order confirmation email
            $this->sendOrderConfirmation($order['id']);
            
            logMessage("Order created: {$order['order_number']} for user {$userId}, Total: \${$total}", 'info');
            
            return [
                'success' => true,
                'order' => $order,
                'payment' => $paymentResult,
                'totals' => [
                    'subtotal' => $subtotal,
                    'shipping' => $shippingCost,
                    'tax' => $taxAmount,
                    'total' => $total
                ]
            ];
            
        } catch (Exception $e) {
            $this->orderModel->rollback();
            
            logMessage("Order creation failed for user {$userId}: " . $e->getMessage(), 'error');
            
            throw new Exception('Failed to create order: ' . $e->getMessage());
        }
    }
    
    /**
     * Get order details for customer
     */
    public function getOrderDetails($orderId, $userId = null) {
        $order = $this->orderModel->getOrderDetails($orderId);
        
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        // Verify user access (if user ID provided)
        if ($userId !== null && $order['user_id'] != $userId) {
            throw new Exception('Access denied.');
        }
        
        return $order;
    }
    
    /**
     * Get customer orders with pagination
     */
    public function getCustomerOrders($userId, $page = 1, $perPage = 10) {
        return $this->orderModel->getUserOrders($userId, $page, $perPage);
    }
    
    /**
     * Update order status (admin)
     */
    public function updateOrderStatus($orderId, $status, $trackingNumber = null) {
        $order = $this->orderModel->find($orderId);
        
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        $updated = $this->orderModel->updateStatus($orderId, $status, $trackingNumber);
        
        if ($updated) {
            // Send status update notification
            $this->sendStatusUpdateNotification($orderId, $status, $trackingNumber);
            
            return [
                'success' => true,
                'message' => "Order status updated to {$status}"
            ];
        }
        
        throw new Exception('Failed to update order status.');
    }
    
    /**
     * Cancel order
     */
    public function cancelOrder($orderId, $userId = null, $reason = '') {
        $order = $this->orderModel->find($orderId);
        
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        // Verify user access (if user ID provided)
        if ($userId !== null && $order['user_id'] != $userId) {
            throw new Exception('Access denied.');
        }
        
        $cancelled = $this->orderModel->cancelOrder($orderId, $reason);
        
        if ($cancelled) {
            // Send cancellation notification
            $this->sendCancellationNotification($orderId, $reason);
            
            return [
                'success' => true,
                'message' => 'Order cancelled successfully'
            ];
        }
        
        throw new Exception('Failed to cancel order.');
    }
    
    /**
     * Process refund for order
     */
    public function processRefund($orderId, $amount = null, $reason = '') {
        $order = $this->orderModel->find($orderId);
        
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        if ($order['payment_status'] !== 'Paid') {
            throw new Exception('Order payment is not in paid status.');
        }
        
        // Use full order amount if not specified
        if ($amount === null) {
            $amount = $order['total'];
        }
        
        // Process refund through payment service
        $refundResult = $this->paymentService->processRefund([
            'order_id' => $orderId,
            'amount' => $amount,
            'reason' => $reason
        ]);
        
        if ($refundResult['success']) {
            // Update order status if full refund
            if ($amount >= $order['total']) {
                $this->orderModel->updateStatus($orderId, 'Cancelled');
            }
            
            // Send refund notification
            $this->sendRefundNotification($orderId, $amount, $reason);
            
            logMessage("Refund processed for order {$order['order_number']}: \${$amount}", 'info');
            
            return [
                'success' => true,
                'refund' => $refundResult,
                'message' => 'Refund processed successfully'
            ];
        }
        
        throw new Exception('Failed to process refund: ' . $refundResult['message']);
    }
    
    /**
     * Get all orders for admin with filtering
     */
    public function getAllOrders($filters = [], $page = 1, $perPage = 20) {
        return $this->orderModel->getAllOrders($filters, $page, $perPage);
    }
    
    /**
     * Get order statistics
     */
    public function getOrderStatistics($dateRange = 30) {
        return $this->orderModel->getOrderStats($dateRange);
    }
    
    /**
     * Get top selling products
     */
    public function getTopSellingProducts($limit = 10, $dateRange = 30) {
        return $this->orderModel->getTopSellingProducts($limit, $dateRange);
    }
    
    /**
     * Get orders requiring attention
     */
    public function getOrdersRequiringAttention() {
        return $this->orderModel->getOrdersRequiringAttention();
    }
    
    /**
     * Validate checkout data
     */
    public function validateCheckoutData($checkoutData) {
        $errors = [];
        
        // Validate shipping address
        if (empty($checkoutData['shipping_address'])) {
            $errors[] = 'Shipping address is required.';
        } else {
            $address = $checkoutData['shipping_address'];
            
            $requiredFields = ['name', 'address', 'city', 'state', 'zip'];
            foreach ($requiredFields as $field) {
                if (empty($address[$field])) {
                    $errors[] = ucfirst($field) . ' is required in shipping address.';
                }
            }
            
            // Validate email if provided
            if (!empty($address['email']) && !validateEmail($address['email'])) {
                $errors[] = 'Invalid email address.';
            }
            
            // Validate phone if provided
            if (!empty($address['phone']) && !preg_match('/^[\d\s\-\(\)\+]+$/', $address['phone'])) {
                $errors[] = 'Invalid phone number format.';
            }
        }
        
        // Validate payment method
        if (empty($checkoutData['payment_method'])) {
            $errors[] = 'Payment method is required.';
        }
        
        return $errors;
    }
    
    /**
     * Calculate order totals for checkout
     */
    public function calculateCheckoutTotals($userId, $shippingAddress = null) {
        $cart = $this->cartService->getCart($userId);
        
        if (!$cart || empty($cart['items'])) {
            throw new Exception('Cart is empty.');
        }
        
        $subtotal = $cart['subtotal'];
        $shippingCost = $this->cartService->calculateShipping($cart, $shippingAddress);
        $taxAmount = $this->cartService->calculateTax($subtotal, $shippingAddress);
        $total = $subtotal + $shippingCost + $taxAmount;
        
        return [
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'formatted_subtotal' => formatPrice($subtotal),
            'formatted_shipping' => formatPrice($shippingCost),
            'formatted_tax' => formatPrice($taxAmount),
            'formatted_total' => formatPrice($total),
            'item_count' => count($cart['items']),
            'total_quantity' => $cart['total_items']
        ];
    }
    
    /**
     * Send order confirmation email
     */
    private function sendOrderConfirmation($orderId) {
        try {
            $order = $this->orderModel->getOrderDetails($orderId);
            
            if ($order && $order['user_id']) {
                $this->emailService->sendOrderConfirmation($order);
            }
        } catch (Exception $e) {
            logMessage("Failed to send order confirmation for order {$orderId}: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Send status update notification
     */
    private function sendStatusUpdateNotification($orderId, $status, $trackingNumber = null) {
        try {
            $order = $this->orderModel->getOrderDetails($orderId);
            
            if ($order && $order['user_id']) {
                $this->emailService->sendStatusUpdate($order, $status, $trackingNumber);
            }
        } catch (Exception $e) {
            logMessage("Failed to send status update for order {$orderId}: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Send cancellation notification
     */
    private function sendCancellationNotification($orderId, $reason = '') {
        try {
            $order = $this->orderModel->getOrderDetails($orderId);
            
            if ($order && $order['user_id']) {
                $this->emailService->sendOrderCancellation($order, $reason);
            }
        } catch (Exception $e) {
            logMessage("Failed to send cancellation notification for order {$orderId}: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Send refund notification
     */
    private function sendRefundNotification($orderId, $amount, $reason = '') {
        try {
            $order = $this->orderModel->getOrderDetails($orderId);
            
            if ($order && $order['user_id']) {
                $this->emailService->sendRefundNotification($order, $amount, $reason);
            }
        } catch (Exception $e) {
            logMessage("Failed to send refund notification for order {$orderId}: " . $e->getMessage(), 'error');
        }
    }
    
    /**
     * Get order by order number
     */
    public function getOrderByNumber($orderNumber, $userId = null) {
        $order = $this->orderModel->findByOrderNumber($orderNumber);
        
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        // Verify user access (if user ID provided)
        if ($userId !== null && $order['user_id'] != $userId) {
            throw new Exception('Access denied.');
        }
        
        return $this->orderModel->getOrderDetails($order['id']);
    }
    
    /**
     * Reorder items from previous order
     */
    public function reorder($orderId, $userId) {
        $order = $this->orderModel->getOrderDetails($orderId);
        
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        // Verify user access
        if ($order['user_id'] != $userId) {
            throw new Exception('Access denied.');
        }
        
        $addedItems = 0;
        $unavailableItems = [];
        
        foreach ($order['items'] as $item) {
            try {
                $this->cartService->addToCart($item['product_id'], $item['quantity'], $userId);
                $addedItems++;
            } catch (Exception $e) {
                $unavailableItems[] = [
                    'name' => $item['name'],
                    'reason' => $e->getMessage()
                ];
            }
        }
        
        return [
            'success' => $addedItems > 0,
            'added_items' => $addedItems,
            'unavailable_items' => $unavailableItems,
            'message' => $addedItems > 0 
                ? "Added {$addedItems} items to cart" 
                : "No items could be added to cart"
        ];
    }
}
?>