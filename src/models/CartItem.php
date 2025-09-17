<?php
/**
 * Cart Item Model
 * 
 * This model handles individual cart item operations including quantity management,
 * price tracking, and item validation. Works in conjunction with Cart model
 * to provide complete shopping cart functionality.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class CartItem extends BaseModel {
    
    protected function getTableName() {
        return 'cart_items';
    }
    
    protected function getFillableFields() {
        return ['cart_id', 'product_id', 'quantity', 'unit_price'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Create cart item with validation
     */
    public function createItem($data) {
        // Validate required fields
        if (empty($data['cart_id']) || empty($data['product_id'])) {
            throw new Exception('Cart ID and Product ID are required.');
        }
        
        if (!isset($data['quantity']) || $data['quantity'] <= 0) {
            throw new Exception('Valid quantity is required.');
        }
        
        // Validate cart exists
        $cartModel = new Cart();
        if (!$cartModel->find($data['cart_id'])) {
            throw new Exception('Cart not found.');
        }
        
        // Validate product exists and get current price
        $productModel = new Product();
        $product = $productModel->find($data['product_id']);
        
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        // Set current price if not provided
        if (!isset($data['unit_price'])) {
            $data['unit_price'] = $product['price'];
        }
        
        // Check stock availability
        if ($product['stock'] < $data['quantity']) {
            throw new Exception('Insufficient stock available.');
        }
        
        return $this->create($data);
    }
    
    /**
     * Update item quantity with validation
     */
    public function updateQuantity($itemId, $quantity) {
        $item = $this->find($itemId);
        if (!$item) {
            throw new Exception('Cart item not found.');
        }
        
        if ($quantity <= 0) {
            throw new Exception('Quantity must be greater than zero.');
        }
        
        // Validate stock availability
        $productModel = new Product();
        $product = $productModel->find($item['product_id']);
        
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception('Insufficient stock available.');
        }
        
        return $this->update($itemId, [
            'quantity' => $quantity,
            'unit_price' => $product['price'] // Update to current price
        ]);
    }
    
    /**
     * Get item with product details
     */
    public function getItemWithProduct($itemId) {
        $sql = "SELECT ci.*, p.name, p.sku, p.stock, p.price as current_price,
                       (ci.quantity * ci.unit_price) as line_total,
                       pi.url as image_url, pi.alt as image_alt
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                WHERE ci.id = ?";
        
        $item = $this->db->fetch($sql, [$itemId]);
        
        if ($item) {
            $item['formatted_unit_price'] = formatPrice($item['unit_price']);
            $item['formatted_line_total'] = formatPrice($item['line_total']);
            $item['formatted_current_price'] = formatPrice($item['current_price']);
            $item['price_changed'] = $item['unit_price'] != $item['current_price'];
            $item['in_stock'] = $item['stock'] >= $item['quantity'];
            $item['max_quantity'] = $item['stock'];
        }
        
        return $item;
    }
    
    /**
     * Get all items for a cart with product details
     */
    public function getCartItems($cartId) {
        $sql = "SELECT ci.*, p.name, p.sku, p.stock, p.price as current_price,
                       (ci.quantity * ci.unit_price) as line_total,
                       pi.url as image_url, pi.alt as image_alt
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                WHERE ci.cart_id = ?
                ORDER BY ci.id ASC";
        
        $items = $this->db->fetchAll($sql, [$cartId]);
        
        foreach ($items as &$item) {
            $item['formatted_unit_price'] = formatPrice($item['unit_price']);
            $item['formatted_line_total'] = formatPrice($item['line_total']);
            $item['formatted_current_price'] = formatPrice($item['current_price']);
            $item['price_changed'] = $item['unit_price'] != $item['current_price'];
            $item['in_stock'] = $item['stock'] >= $item['quantity'];
            $item['max_quantity'] = $item['stock'];
        }
        
        return $items;
    }
    
    /**
     * Check if product is already in cart
     */
    public function isProductInCart($cartId, $productId) {
        return $this->exists(['cart_id' => $cartId, 'product_id' => $productId]);
    }
    
    /**
     * Get item by cart and product
     */
    public function getByCartAndProduct($cartId, $productId) {
        return $this->findOne(['cart_id' => $cartId, 'product_id' => $productId]);
    }
    
    /**
     * Update item price to current product price
     */
    public function updatePrice($itemId) {
        $item = $this->find($itemId);
        if (!$item) {
            throw new Exception('Cart item not found.');
        }
        
        $productModel = new Product();
        $product = $productModel->find($item['product_id']);
        
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        return $this->update($itemId, ['unit_price' => $product['price']]);
    }
    
    /**
     * Validate item against current product data
     */
    public function validateItem($itemId) {
        $item = $this->getItemWithProduct($itemId);
        if (!$item) {
            return ['valid' => false, 'reason' => 'Item not found'];
        }
        
        $issues = [];
        
        // Check if product still exists
        if (!$item['name']) {
            return ['valid' => false, 'reason' => 'Product no longer exists'];
        }
        
        // Check stock availability
        if ($item['stock'] < $item['quantity']) {
            $issues[] = 'Insufficient stock available';
        }
        
        // Check price changes
        if ($item['price_changed']) {
            $issues[] = 'Price has changed';
        }
        
        return [
            'valid' => empty($issues),
            'issues' => $issues,
            'item' => $item
        ];
    }
    
    /**
     * Get items that need attention (price changes, stock issues)
     */
    public function getItemsNeedingAttention($cartId) {
        $items = $this->getCartItems($cartId);
        $needsAttention = [];
        
        foreach ($items as $item) {
            $issues = [];
            
            if (!$item['in_stock']) {
                $issues[] = 'Insufficient stock';
            }
            
            if ($item['price_changed']) {
                $issues[] = 'Price changed';
            }
            
            if (!empty($issues)) {
                $item['issues'] = $issues;
                $needsAttention[] = $item;
            }
        }
        
        return $needsAttention;
    }
    
    /**
     * Calculate totals for cart items
     */
    public function calculateTotals($cartId) {
        $sql = "SELECT 
                    COUNT(*) as item_count,
                    SUM(quantity) as total_quantity,
                    SUM(quantity * unit_price) as subtotal
                FROM cart_items 
                WHERE cart_id = ?";
        
        $result = $this->db->fetch($sql, [$cartId]);
        
        return [
            'item_count' => (int)($result['item_count'] ?? 0),
            'total_quantity' => (int)($result['total_quantity'] ?? 0),
            'subtotal' => (float)($result['subtotal'] ?? 0),
            'formatted_subtotal' => formatPrice($result['subtotal'] ?? 0)
        ];
    }
    
    /**
     * Remove items for a specific product (when product is deleted)
     */
    public function removeProductFromAllCarts($productId) {
        return $this->db->delete("DELETE FROM cart_items WHERE product_id = ?", [$productId]);
    }
    
    /**
     * Get popular cart items (most added products)
     */
    public function getPopularCartItems($limit = 10, $days = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $sql = "SELECT ci.product_id, p.name, p.sku, p.price,
                       COUNT(*) as times_added,
                       SUM(ci.quantity) as total_quantity,
                       pi.url as image_url
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                JOIN carts c ON ci.cart_id = c.id
                WHERE c.created_at >= ?
                GROUP BY ci.product_id
                ORDER BY times_added DESC, total_quantity DESC
                LIMIT ?";
        
        $items = $this->db->fetchAll($sql, [$cutoffDate, $limit]);
        
        foreach ($items as &$item) {
            $item['formatted_price'] = formatPrice($item['price']);
        }
        
        return $items;
    }
    
    /**
     * Get abandoned cart items (items in carts not updated recently)
     */
    public function getAbandonedCartItems($daysOld = 7) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
        
        $sql = "SELECT ci.*, p.name, p.sku, p.price,
                       (ci.quantity * ci.unit_price) as line_total,
                       c.user_id, c.updated_at as cart_updated
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                JOIN carts c ON ci.cart_id = c.id
                WHERE c.updated_at < ?
                ORDER BY c.updated_at DESC";
        
        $items = $this->db->fetchAll($sql, [$cutoffDate]);
        
        foreach ($items as &$item) {
            $item['formatted_unit_price'] = formatPrice($item['unit_price']);
            $item['formatted_line_total'] = formatPrice($item['line_total']);
            $item['days_abandoned'] = floor((time() - strtotime($item['cart_updated'])) / 86400);
        }
        
        return $items;
    }
    
    /**
     * Validate cart item data
     */
    protected function validateData($data) {
        $data = parent::validateData($data);
        
        // Validate cart_id
        if (isset($data['cart_id'])) {
            if (!is_numeric($data['cart_id']) || $data['cart_id'] <= 0) {
                throw new Exception('Invalid cart ID.');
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