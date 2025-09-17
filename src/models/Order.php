<?php
/**
 * Order Model
 * 
 * This model handles order operations including order creation, status management,
 * and order tracking. Supports complete order lifecycle from creation to fulfillment
 * with comprehensive status tracking and order item management.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class Order extends BaseModel {
    
    protected function getTableName() {
        return 'orders';
    }
    
    protected function getFillableFields() {
        return ['user_id', 'order_number', 'status', 'total', 'shipping_address', 'payment_status', 'tracking_number'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Create a new order from cart
     */
    public function createOrder($orderData) {
        // Validate required fields
        if (empty($orderData['total']) || $orderData['total'] <= 0) {
            throw new Exception('Valid order total is required.');
        }
        
        if (empty($orderData['shipping_address'])) {
            throw new Exception('Shipping address is required.');
        }
        
        // Generate unique order number
        if (empty($orderData['order_number'])) {
            $orderData['order_number'] = $this->generateOrderNumber();
        }
        
        // Set default status
        if (empty($orderData['status'])) {
            $orderData['status'] = 'Pending';
        }
        
        // Set default payment status
        if (empty($orderData['payment_status'])) {
            $orderData['payment_status'] = 'Pending';
        }
        
        // Encode shipping address as JSON if it's an array
        if (is_array($orderData['shipping_address'])) {
            $orderData['shipping_address'] = json_encode($orderData['shipping_address']);
        }
        
        return $this->create($orderData);
    }
    
    /**
     * Get order with items and details
     */
    public function getOrderDetails($orderId) {
        $order = $this->find($orderId);
        if (!$order) {
            return null;
        }
        
        // Decode shipping address
        if ($order['shipping_address']) {
            $order['shipping_address'] = json_decode($order['shipping_address'], true);
        }
        
        // Get order items with product details
        $sql = "SELECT oi.*, p.name, p.sku, p.price as current_price,
                       (oi.quantity * oi.unit_price) as line_total,
                       pi.url as image_url, pi.alt as image_alt
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC";
        
        $items = $this->db->fetchAll($sql, [$orderId]);
        
        // Format items
        foreach ($items as &$item) {
            $item['formatted_unit_price'] = formatPrice($item['unit_price']);
            $item['formatted_line_total'] = formatPrice($item['line_total']);
            $item['formatted_current_price'] = formatPrice($item['current_price']);
        }
        
        $order['items'] = $items;
        $order['formatted_total'] = formatPrice($order['total']);
        $order['item_count'] = count($items);
        $order['total_quantity'] = array_sum(array_column($items, 'quantity'));
        
        return $order;
    }
    
    /**
     * Update order status
     */
    public function updateStatus($orderId, $status, $trackingNumber = null) {
        $validStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
        
        if (!in_array($status, $validStatuses)) {
            throw new Exception('Invalid order status.');
        }
        
        $updateData = ['status' => $status];
        
        if ($trackingNumber !== null) {
            $updateData['tracking_number'] = $trackingNumber;
        }
        
        $updated = $this->update($orderId, $updateData);
        
        if ($updated) {
            // Log status change
            logMessage("Order {$orderId} status changed to {$status}", 'info');
            
            // If shipped, log tracking number
            if ($status === 'Shipped' && $trackingNumber) {
                logMessage("Order {$orderId} shipped with tracking: {$trackingNumber}", 'info');
            }
        }
        
        return $updated;
    }
    
    /**
     * Update payment status
     */
    public function updatePaymentStatus($orderId, $paymentStatus) {
        $validStatuses = ['Pending', 'Paid', 'Failed'];
        
        if (!in_array($paymentStatus, $validStatuses)) {
            throw new Exception('Invalid payment status.');
        }
        
        $updated = $this->update($orderId, ['payment_status' => $paymentStatus]);
        
        if ($updated) {
            logMessage("Order {$orderId} payment status changed to {$paymentStatus}", 'info');
        }
        
        return $updated;
    }
    
    /**
     * Get orders for a user
     */
    public function getUserOrders($userId, $page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;
        
        // Get total count
        $totalCount = $this->count(['user_id' => $userId]);
        
        // Get paginated orders
        $sql = "SELECT * FROM {$this->table} 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT {$perPage} OFFSET {$offset}";
        
        $orders = $this->db->fetchAll($sql, [$userId]);
        
        // Format orders
        foreach ($orders as &$order) {
            $order['formatted_total'] = formatPrice($order['total']);
            $order['shipping_address'] = json_decode($order['shipping_address'], true);
            
            // Get item count for each order
            $itemCount = $this->db->fetch(
                "SELECT COUNT(*) as count FROM order_items WHERE order_id = ?",
                [$order['id']]
            );
            $order['item_count'] = (int)$itemCount['count'];
        }
        
        return [
            'data' => $orders,
            'total' => (int)$totalCount,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($totalCount / $perPage),
            'has_next' => $page < ceil($totalCount / $perPage),
            'has_prev' => $page > 1
        ];
    }
    
    /**
     * Get all orders with filtering (admin)
     */
    public function getAllOrders($filters = [], $page = 1, $perPage = 20) {
        $whereConditions = [];
        $params = [];
        
        // Apply filters
        if (!empty($filters['status'])) {
            $whereConditions[] = "status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['payment_status'])) {
            $whereConditions[] = "payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereConditions[] = "created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        
        if (!empty($filters['date_to'])) {
            $whereConditions[] = "created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }
        
        if (!empty($filters['search'])) {
            $whereConditions[] = "(order_number LIKE ? OR tracking_number LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count FROM {$this->table} {$whereClause}";
        $totalCount = $this->db->fetch($countSql, $params)['count'];
        
        // Get paginated results
        $offset = ($page - 1) * $perPage;
        
        $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email
                FROM {$this->table} o
                LEFT JOIN users u ON o.user_id = u.id
                {$whereClause}
                ORDER BY o.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";
        
        $orders = $this->db->fetchAll($sql, $params);
        
        // Format orders
        foreach ($orders as &$order) {
            $order['formatted_total'] = formatPrice($order['total']);
            $order['shipping_address'] = json_decode($order['shipping_address'], true);
            
            // Get item count
            $itemCount = $this->db->fetch(
                "SELECT COUNT(*) as count FROM order_items WHERE order_id = ?",
                [$order['id']]
            );
            $order['item_count'] = (int)$itemCount['count'];
        }
        
        return [
            'data' => $orders,
            'total' => (int)$totalCount,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($totalCount / $perPage),
            'has_next' => $page < ceil($totalCount / $perPage),
            'has_prev' => $page > 1
        ];
    }
    
    /**
     * Find order by order number
     */
    public function findByOrderNumber($orderNumber) {
        return $this->findOne(['order_number' => $orderNumber]);
    }
    
    /**
     * Get order statistics
     */
    public function getOrderStats($dateRange = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$dateRange} days"));
        
        $stats = [];
        
        // Total orders
        $stats['total_orders'] = $this->count();
        
        // Recent orders
        $stats['recent_orders'] = $this->count(['created_at >= ?'], [$cutoffDate]);
        
        // Orders by status
        $statusStats = $this->db->fetchAll(
            "SELECT status, COUNT(*) as count FROM {$this->table} GROUP BY status"
        );
        
        $stats['by_status'] = [];
        foreach ($statusStats as $stat) {
            $stats['by_status'][$stat['status']] = (int)$stat['count'];
        }
        
        // Revenue statistics
        $revenueStats = $this->db->fetch(
            "SELECT 
                SUM(total) as total_revenue,
                AVG(total) as avg_order_value,
                COUNT(*) as paid_orders
             FROM {$this->table} 
             WHERE payment_status = 'Paid'"
        );
        
        $stats['total_revenue'] = (float)($revenueStats['total_revenue'] ?? 0);
        $stats['avg_order_value'] = (float)($revenueStats['avg_order_value'] ?? 0);
        $stats['paid_orders'] = (int)($revenueStats['paid_orders'] ?? 0);
        
        // Recent revenue
        $recentRevenue = $this->db->fetch(
            "SELECT SUM(total) as recent_revenue 
             FROM {$this->table} 
             WHERE payment_status = 'Paid' AND created_at >= ?",
            [$cutoffDate]
        );
        
        $stats['recent_revenue'] = (float)($recentRevenue['recent_revenue'] ?? 0);
        
        // Format currency values
        $stats['formatted_total_revenue'] = formatPrice($stats['total_revenue']);
        $stats['formatted_avg_order_value'] = formatPrice($stats['avg_order_value']);
        $stats['formatted_recent_revenue'] = formatPrice($stats['recent_revenue']);
        
        return $stats;
    }
    
    /**
     * Get top selling products
     */
    public function getTopSellingProducts($limit = 10, $dateRange = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$dateRange} days"));
        
        $sql = "SELECT oi.product_id, p.name, p.sku, p.price,
                       SUM(oi.quantity) as total_sold,
                       SUM(oi.quantity * oi.unit_price) as total_revenue,
                       COUNT(DISTINCT oi.order_id) as order_count
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.created_at >= ? AND o.payment_status = 'Paid'
                GROUP BY oi.product_id
                ORDER BY total_sold DESC
                LIMIT ?";
        
        $products = $this->db->fetchAll($sql, [$cutoffDate, $limit]);
        
        foreach ($products as &$product) {
            $product['formatted_price'] = formatPrice($product['price']);
            $product['formatted_revenue'] = formatPrice($product['total_revenue']);
        }
        
        return $products;
    }
    
    /**
     * Cancel order
     */
    public function cancelOrder($orderId, $reason = '') {
        $order = $this->find($orderId);
        if (!$order) {
            throw new Exception('Order not found.');
        }
        
        // Only allow cancellation of pending or processing orders
        if (!in_array($order['status'], ['Pending', 'Processing'])) {
            throw new Exception('Order cannot be cancelled in current status.');
        }
        
        // Update status to cancelled
        $this->updateStatus($orderId, 'Cancelled');
        
        // Restore product stock
        $this->restoreOrderStock($orderId);
        
        logMessage("Order {$orderId} cancelled. Reason: {$reason}", 'info');
        
        return true;
    }
    
    /**
     * Restore product stock when order is cancelled
     */
    private function restoreOrderStock($orderId) {
        $items = $this->db->fetchAll(
            "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
            [$orderId]
        );
        
        foreach ($items as $item) {
            $this->db->update(
                "UPDATE products SET stock = stock + ? WHERE id = ?",
                [$item['quantity'], $item['product_id']]
            );
        }
    }
    
    /**
     * Generate unique order number
     */
    private function generateOrderNumber() {
        $prefix = 'ORD';
        $year = date('Y');
        $timestamp = time();
        
        // Try to generate unique number
        $attempts = 0;
        do {
            $number = $prefix . '-' . $year . '-' . str_pad(($timestamp + $attempts), 6, '0', STR_PAD_LEFT);
            $exists = $this->exists(['order_number' => $number]);
            $attempts++;
        } while ($exists && $attempts < 100);
        
        if ($exists) {
            // Fallback to UUID-like number
            $number = $prefix . '-' . $year . '-' . uniqid();
        }
        
        return $number;
    }
    
    /**
     * Get orders requiring attention (admin)
     */
    public function getOrdersRequiringAttention() {
        $alerts = [];
        
        // Pending orders older than 24 hours
        $oldPending = $this->db->fetchAll(
            "SELECT id, order_number, created_at, total 
             FROM {$this->table} 
             WHERE status = 'Pending' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
             ORDER BY created_at ASC"
        );
        
        foreach ($oldPending as $order) {
            $alerts[] = [
                'type' => 'old_pending',
                'order_id' => $order['id'],
                'order_number' => $order['order_number'],
                'message' => "Order {$order['order_number']} has been pending for over 24 hours",
                'created_at' => $order['created_at']
            ];
        }
        
        // Failed payments
        $failedPayments = $this->db->fetchAll(
            "SELECT id, order_number, created_at, total 
             FROM {$this->table} 
             WHERE payment_status = 'Failed'
             ORDER BY created_at DESC"
        );
        
        foreach ($failedPayments as $order) {
            $alerts[] = [
                'type' => 'failed_payment',
                'order_id' => $order['id'],
                'order_number' => $order['order_number'],
                'message' => "Payment failed for order {$order['order_number']}",
                'created_at' => $order['created_at']
            ];
        }
        
        return $alerts;
    }
    
    /**
     * Validate order data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate total
        if (isset($data['total'])) {
            if (!is_numeric($data['total']) || $data['total'] <= 0) {
                throw new Exception('Order total must be a positive number.');
            }
            $data['total'] = round($data['total'], 2);
        }
        
        // Validate status
        if (isset($data['status'])) {
            $validStatuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
            if (!in_array($data['status'], $validStatuses)) {
                throw new Exception('Invalid order status.');
            }
        }
        
        // Validate payment status
        if (isset($data['payment_status'])) {
            $validPaymentStatuses = ['Pending', 'Paid', 'Failed'];
            if (!in_array($data['payment_status'], $validPaymentStatuses)) {
                throw new Exception('Invalid payment status.');
            }
        }
        
        return $data;
    }
}
?>