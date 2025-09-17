<?php
/**
 * Order Item Model
 * 
 * This model handles individual order item operations including item creation,
 * validation, and order line management. Works with Order model to provide
 * complete order management functionality.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class OrderItem extends BaseModel {
    
    protected function getTableName() {
        return 'order_items';
    }
    
    protected function getFillableFields() {
        return ['order_id', 'product_id', 'quantity', 'unit_price'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Create order item with validation
     */
    public function createItem($data) {
        // Validate required fields
        if (empty($data['order_id']) || empty($data['product_id'])) {
            throw new Exception('Order ID and Product ID are required.');
        }
        
        if (!isset($data['quantity']) || $data['quantity'] <= 0) {
            throw new Exception('Valid quantity is required.');
        }
        
        if (!isset($data['unit_price']) || $data['unit_price'] < 0) {
            throw new Exception('Valid unit price is required.');
        }
        
        // Validate order exists
        $orderModel = new Order();
        if (!$orderModel->find($data['order_id'])) {
            throw new Exception('Order not found.');
        }
        
        // Validate product exists
        $productModel = new Product();
        $product = $productModel->find($data['product_id']);
        
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        return $this->create($data);
    }
    
    /**
     * Get order items with product details
     */
    public function getOrderItems($orderId) {
        $sql = "SELECT oi.*, p.name, p.sku, p.price as current_price,
                       (oi.quantity * oi.unit_price) as line_total,
                       pi.url as image_url, pi.alt as image_alt
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                WHERE oi.order_id = ?
                ORDER BY oi.id ASC";
        
        $items = $this->db->fetchAll($sql, [$orderId]);
        
        foreach ($items as &$item) {
            $item['formatted_unit_price'] = formatPrice($item['unit_price']);
            $item['formatted_line_total'] = formatPrice($item['line_total']);
            $item['formatted_current_price'] = formatPrice($item['current_price']);
            $item['price_changed'] = $item['unit_price'] != $item['current_price'];
        }
        
        return $items;
    }
    
    /**
     * Create order items from cart
     */
    public function createFromCart($orderId, $cartItems) {
        if (empty($cartItems)) {
            throw new Exception('No cart items provided.');
        }
        
        $this->beginTransaction();
        
        try {
            $createdItems = [];
            
            foreach ($cartItems as $cartItem) {
                $itemData = [
                    'order_id' => $orderId,
                    'product_id' => $cartItem['product_id'],
                    'quantity' => $cartItem['quantity'],
                    'unit_price' => $cartItem['unit_price']
                ];
                
                $orderItem = $this->createItem($itemData);
                $createdItems[] = $orderItem;
                
                // Update product stock
                $this->updateProductStock($cartItem['product_id'], $cartItem['quantity']);
            }
            
            $this->commit();
            
            return $createdItems;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Update product stock when order is created
     */
    private function updateProductStock($productId, $quantity) {
        $productModel = new Product();
        $product = $productModel->find($productId);
        
        if (!$product) {
            throw new Exception('Product not found for stock update.');
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception("Insufficient stock for product {$product['name']}.");
        }
        
        $newStock = $product['stock'] - $quantity;
        $productModel->update($productId, ['stock' => $newStock]);
        
        logMessage("Stock updated for product {$productId}: {$product['stock']} -> {$newStock}", 'info');
    }
    
    /**
     * Calculate order totals from items
     */
    public function calculateOrderTotals($orderId) {
        $sql = "SELECT 
                    COUNT(*) as item_count,
                    SUM(quantity) as total_quantity,
                    SUM(quantity * unit_price) as subtotal
                FROM order_items 
                WHERE order_id = ?";
        
        $result = $this->db->fetch($sql, [$orderId]);
        
        return [
            'item_count' => (int)($result['item_count'] ?? 0),
            'total_quantity' => (int)($result['total_quantity'] ?? 0),
            'subtotal' => (float)($result['subtotal'] ?? 0),
            'formatted_subtotal' => formatPrice($result['subtotal'] ?? 0)
        ];
    }
    
    /**
     * Get item statistics for product
     */
    public function getProductOrderStats($productId, $dateRange = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$dateRange} days"));
        
        $sql = "SELECT 
                    COUNT(DISTINCT oi.order_id) as order_count,
                    SUM(oi.quantity) as total_sold,
                    SUM(oi.quantity * oi.unit_price) as total_revenue,
                    AVG(oi.unit_price) as avg_price
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.id
                WHERE oi.product_id = ? 
                AND o.created_at >= ? 
                AND o.payment_status = 'Paid'";
        
        $result = $this->db->fetch($sql, [$productId, $cutoffDate]);
        
        return [
            'order_count' => (int)($result['order_count'] ?? 0),
            'total_sold' => (int)($result['total_sold'] ?? 0),
            'total_revenue' => (float)($result['total_revenue'] ?? 0),
            'avg_price' => (float)($result['avg_price'] ?? 0),
            'formatted_revenue' => formatPrice($result['total_revenue'] ?? 0),
            'formatted_avg_price' => formatPrice($result['avg_price'] ?? 0)
        ];
    }
    
    /**
     * Get best selling products
     */
    public function getBestSellingProducts($limit = 10, $dateRange = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$dateRange} days"));
        
        $sql = "SELECT oi.product_id, p.name, p.sku, p.price,
                       SUM(oi.quantity) as total_sold,
                       SUM(oi.quantity * oi.unit_price) as total_revenue,
                       COUNT(DISTINCT oi.order_id) as order_count,
                       AVG(oi.unit_price) as avg_selling_price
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
            $product['formatted_avg_price'] = formatPrice($product['avg_selling_price']);
        }
        
        return $products;
    }
    
    /**
     * Get revenue by product category
     */
    public function getRevenueByCategory($dateRange = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$dateRange} days"));
        
        $sql = "SELECT c.name as category_name, c.id as category_id,
                       SUM(oi.quantity * oi.unit_price) as total_revenue,
                       SUM(oi.quantity) as total_sold,
                       COUNT(DISTINCT oi.order_id) as order_count
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                JOIN categories c ON p.category_id = c.id
                JOIN orders o ON oi.order_id = o.id
                WHERE o.created_at >= ? AND o.payment_status = 'Paid'
                GROUP BY c.id
                ORDER BY total_revenue DESC";
        
        $categories = $this->db->fetchAll($sql, [$cutoffDate]);
        
        foreach ($categories as &$category) {
            $category['formatted_revenue'] = formatPrice($category['total_revenue']);
        }
        
        return $categories;
    }
    
    /**
     * Get frequently bought together products
     */
    public function getFrequentlyBoughtTogether($productId, $limit = 5) {
        $sql = "SELECT p.id, p.name, p.sku, p.price,
                       COUNT(*) as frequency,
                       pi.url as image_url
                FROM order_items oi1
                JOIN order_items oi2 ON oi1.order_id = oi2.order_id AND oi1.product_id != oi2.product_id
                JOIN products p ON oi2.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                WHERE oi1.product_id = ?
                GROUP BY oi2.product_id
                ORDER BY frequency DESC
                LIMIT ?";
        
        $products = $this->db->fetchAll($sql, [$productId, $limit]);
        
        foreach ($products as &$product) {
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return $products;
    }
    
    /**
     * Update order item quantity (for order modifications)
     */
    public function updateQuantity($itemId, $newQuantity) {
        $item = $this->find($itemId);
        if (!$item) {
            throw new Exception('Order item not found.');
        }
        
        // Get order to check if it can be modified
        $orderModel = new Order();
        $order = $orderModel->find($item['order_id']);
        
        if (!$order || !in_array($order['status'], ['Pending', 'Processing'])) {
            throw new Exception('Order cannot be modified in current status.');
        }
        
        if ($newQuantity <= 0) {
            throw new Exception('Quantity must be greater than zero.');
        }
        
        $oldQuantity = $item['quantity'];
        $quantityDiff = $newQuantity - $oldQuantity;
        
        // Update product stock
        if ($quantityDiff != 0) {
            $productModel = new Product();
            $product = $productModel->find($item['product_id']);
            
            if (!$product) {
                throw new Exception('Product not found.');
            }
            
            $newStock = $product['stock'] - $quantityDiff;
            
            if ($newStock < 0) {
                throw new Exception('Insufficient stock available.');
            }
            
            $productModel->update($item['product_id'], ['stock' => $newStock]);
        }
        
        // Update item quantity
        $this->update($itemId, ['quantity' => $newQuantity]);
        
        // Recalculate order total
        $totals = $this->calculateOrderTotals($item['order_id']);
        $orderModel->update($item['order_id'], ['total' => $totals['subtotal']]);
        
        logMessage("Order item {$itemId} quantity updated: {$oldQuantity} -> {$newQuantity}", 'info');
        
        return true;
    }
    
    /**
     * Remove order item (for order modifications)
     */
    public function removeItem($itemId) {
        $item = $this->find($itemId);
        if (!$item) {
            throw new Exception('Order item not found.');
        }
        
        // Get order to check if it can be modified
        $orderModel = new Order();
        $order = $orderModel->find($item['order_id']);
        
        if (!$order || !in_array($order['status'], ['Pending', 'Processing'])) {
            throw new Exception('Order cannot be modified in current status.');
        }
        
        // Restore product stock
        $productModel = new Product();
        $product = $productModel->find($item['product_id']);
        
        if ($product) {
            $newStock = $product['stock'] + $item['quantity'];
            $productModel->update($item['product_id'], ['stock' => $newStock]);
        }
        
        // Remove item
        $this->delete($itemId);
        
        // Recalculate order total
        $totals = $this->calculateOrderTotals($item['order_id']);
        $orderModel->update($item['order_id'], ['total' => $totals['subtotal']]);
        
        logMessage("Order item {$itemId} removed from order {$item['order_id']}", 'info');
        
        return true;
    }
    
    /**
     * Validate order item data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate order_id
        if (isset($data['order_id'])) {
            if (!is_numeric($data['order_id']) || $data['order_id'] <= 0) {
                throw new Exception('Invalid order ID.');
            }
        }
        
        // Validate product_id
        if (isset($data['product_id'])) {
            if (!is_numeric($data['product_id']) || $data['product_id'] <= 0) {
                throw new Exception('Invalid product ID.');
            }
        }
        
        // Validate quantity
        if (isset($data['quantity'])) {
            if (!is_numeric($data['quantity']) || $data['quantity'] <= 0) {
                throw new Exception('Quantity must be a positive number.');
            }
            $data['quantity'] = (int)$data['quantity'];
        }
        
        // Validate unit_price
        if (isset($data['unit_price'])) {
            if (!is_numeric($data['unit_price']) || $data['unit_price'] < 0) {
                throw new Exception('Unit price must be a valid non-negative number.');
            }
            $data['unit_price'] = round($data['unit_price'], 2);
        }
        
        return $data;
    }
}
?>