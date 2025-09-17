<?php
/**
 * Cart Model
 * 
 * This model handles shopping cart operations supporting both session-based (guest)
 * and persistent (logged-in user) carts. Provides cart management, item operations,
 * and cart merging functionality for seamless user experience.
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../../includes/helpers.php';

class Cart extends BaseModel {
    
    protected function getTableName() {
        return 'carts';
    }
    
    protected function getFillableFields() {
        return ['user_id', 'session_id'];
    }
    
    public function __construct() {
        parent::__construct();
        $this->__construct_child();
    }
    
    /**
     * Get or create cart for current session/user
     */
    public function getOrCreateCart($userId = null, $sessionId = null) {
        if ($userId) {
            // Look for user cart first
            $cart = $this->findOne(['user_id' => $userId]);
            
            if (!$cart) {
                // Create new user cart
                $cart = $this->create([
                    'user_id' => $userId,
                    'session_id' => null
                ]);
            }
        } else {
            // Guest cart - use session ID
            if (!$sessionId) {
                $sessionId = session_id();
            }
            
            $cart = $this->findOne(['session_id' => $sessionId, 'user_id' => null]);
            
            if (!$cart) {
                // Create new session cart
                $cart = $this->create([
                    'user_id' => null,
                    'session_id' => $sessionId
                ]);
            }
        }
        
        return $cart;
    }
    
    /**
     * Get cart with items
     */
    public function getCartWithItems($cartId) {
        $cart = $this->find($cartId);
        if (!$cart) {
            return null;
        }
        
        // Get cart items with product details
        $sql = "SELECT ci.*, p.name, p.price, p.stock, p.sku, 
                       (ci.quantity * ci.unit_price) as line_total,
                       pi.url as image_url, pi.alt as image_alt
                FROM cart_items ci
                JOIN products p ON ci.product_id = p.id
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.position = 0
                WHERE ci.cart_id = ?
                ORDER BY ci.id ASC";
        
        $items = $this->db->fetchAll($sql, [$cartId]);
        
        // Calculate totals
        $subtotal = 0;
        $totalItems = 0;
        
        foreach ($items as &$item) {
            $item['formatted_price'] = formatPrice($item['unit_price']);
            $item['formatted_line_total'] = formatPrice($item['line_total']);
            $item['in_stock'] = $item['stock'] >= $item['quantity'];
            $subtotal += $item['line_total'];
            $totalItems += $item['quantity'];
        }
        
        $cart['items'] = $items;
        $cart['subtotal'] = $subtotal;
        $cart['formatted_subtotal'] = formatPrice($subtotal);
        $cart['total_items'] = $totalItems;
        $cart['item_count'] = count($items);
        
        return $cart;
    }
    
    /**
     * Add item to cart
     */
    public function addItem($cartId, $productId, $quantity = 1) {
        // Validate product exists and get current price
        $productModel = new Product();
        $product = $productModel->find($productId);
        
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        if ($quantity <= 0) {
            throw new Exception('Quantity must be greater than zero.');
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception('Insufficient stock available.');
        }
        
        // Check if item already exists in cart
        $existingItem = $this->db->fetch(
            "SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?",
            [$cartId, $productId]
        );
        
        if ($existingItem) {
            // Update existing item quantity
            $newQuantity = $existingItem['quantity'] + $quantity;
            
            if ($product['stock'] < $newQuantity) {
                throw new Exception('Cannot add more items. Insufficient stock available.');
            }
            
            $this->db->update(
                "UPDATE cart_items SET quantity = ?, unit_price = ? WHERE id = ?",
                [$newQuantity, $product['price'], $existingItem['id']]
            );
            
            return $existingItem['id'];
        } else {
            // Add new item
            return $this->db->insert(
                "INSERT INTO cart_items (cart_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)",
                [$cartId, $productId, $quantity, $product['price']]
            );
        }
    }
    
    /**
     * Update item quantity in cart
     */
    public function updateItemQuantity($cartId, $productId, $quantity) {
        if ($quantity <= 0) {
            return $this->removeItem($cartId, $productId);
        }
        
        // Validate stock availability
        $productModel = new Product();
        $product = $productModel->find($productId);
        
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception('Insufficient stock available.');
        }
        
        // Update item
        $updated = $this->db->update(
            "UPDATE cart_items SET quantity = ?, unit_price = ? WHERE cart_id = ? AND product_id = ?",
            [$quantity, $product['price'], $cartId, $productId]
        );
        
        if ($updated === 0) {
            throw new Exception('Item not found in cart.');
        }
        
        return true;
    }
    
    /**
     * Remove item from cart
     */
    public function removeItem($cartId, $productId) {
        $deleted = $this->db->delete(
            "DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?",
            [$cartId, $productId]
        );
        
        return $deleted > 0;
    }
    
    /**
     * Clear all items from cart
     */
    public function clearCart($cartId) {
        return $this->db->delete("DELETE FROM cart_items WHERE cart_id = ?", [$cartId]);
    }
    
    /**
     * Get cart item count
     */
    public function getItemCount($cartId) {
        $result = $this->db->fetch(
            "SELECT SUM(quantity) as total FROM cart_items WHERE cart_id = ?",
            [$cartId]
        );
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Get cart subtotal
     */
    public function getSubtotal($cartId) {
        $result = $this->db->fetch(
            "SELECT SUM(quantity * unit_price) as subtotal FROM cart_items WHERE cart_id = ?",
            [$cartId]
        );
        
        return (float)($result['subtotal'] ?? 0);
    }
    
    /**
     * Merge guest cart into user cart
     */
    public function mergeGuestCart($userId, $guestSessionId) {
        // Get user cart
        $userCart = $this->getOrCreateCart($userId);
        
        // Get guest cart
        $guestCart = $this->findOne(['session_id' => $guestSessionId, 'user_id' => null]);
        
        if (!$guestCart) {
            return $userCart; // No guest cart to merge
        }
        
        // Get guest cart items
        $guestItems = $this->db->fetchAll(
            "SELECT * FROM cart_items WHERE cart_id = ?",
            [$guestCart['id']]
        );
        
        $this->beginTransaction();
        
        try {
            foreach ($guestItems as $guestItem) {
                // Check if item exists in user cart
                $existingItem = $this->db->fetch(
                    "SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?",
                    [$userCart['id'], $guestItem['product_id']]
                );
                
                if ($existingItem) {
                    // Merge quantities
                    $newQuantity = $existingItem['quantity'] + $guestItem['quantity'];
                    
                    // Validate stock
                    $productModel = new Product();
                    $product = $productModel->find($guestItem['product_id']);
                    
                    if ($product && $product['stock'] >= $newQuantity) {
                        $this->db->update(
                            "UPDATE cart_items SET quantity = ?, unit_price = ? WHERE id = ?",
                            [$newQuantity, $product['price'], $existingItem['id']]
                        );
                    }
                } else {
                    // Add item to user cart
                    $this->db->insert(
                        "INSERT INTO cart_items (cart_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)",
                        [$userCart['id'], $guestItem['product_id'], $guestItem['quantity'], $guestItem['unit_price']]
                    );
                }
            }
            
            // Delete guest cart and items
            $this->clearCart($guestCart['id']);
            $this->delete($guestCart['id']);
            
            $this->commit();
            
            return $userCart;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Validate cart items against current stock and prices
     */
    public function validateCart($cartId) {
        $cart = $this->getCartWithItems($cartId);
        if (!$cart) {
            throw new Exception('Cart not found.');
        }
        
        $issues = [];
        $hasChanges = false;
        
        foreach ($cart['items'] as $item) {
            $productModel = new Product();
            $currentProduct = $productModel->find($item['product_id']);
            
            if (!$currentProduct) {
                // Product no longer exists
                $this->removeItem($cartId, $item['product_id']);
                $issues[] = "Product '{$item['name']}' is no longer available and has been removed from your cart.";
                $hasChanges = true;
                continue;
            }
            
            // Check stock availability
            if ($currentProduct['stock'] < $item['quantity']) {
                if ($currentProduct['stock'] > 0) {
                    // Reduce quantity to available stock
                    $this->updateItemQuantity($cartId, $item['product_id'], $currentProduct['stock']);
                    $issues[] = "Quantity for '{$item['name']}' has been reduced to {$currentProduct['stock']} (available stock).";
                    $hasChanges = true;
                } else {
                    // Remove out of stock item
                    $this->removeItem($cartId, $item['product_id']);
                    $issues[] = "Product '{$item['name']}' is out of stock and has been removed from your cart.";
                    $hasChanges = true;
                }
            }
            
            // Check price changes
            if ($currentProduct['price'] != $item['unit_price']) {
                // Update price
                $this->db->update(
                    "UPDATE cart_items SET unit_price = ? WHERE cart_id = ? AND product_id = ?",
                    [$currentProduct['price'], $cartId, $item['product_id']]
                );
                
                $oldPrice = formatPrice($item['unit_price']);
                $newPrice = formatPrice($currentProduct['price']);
                $issues[] = "Price for '{$item['name']}' has changed from {$oldPrice} to {$newPrice}.";
                $hasChanges = true;
            }
        }
        
        return [
            'valid' => empty($issues),
            'issues' => $issues,
            'has_changes' => $hasChanges
        ];
    }
    
    /**
     * Get cart summary for checkout
     */
    public function getCartSummary($cartId) {
        $cart = $this->getCartWithItems($cartId);
        if (!$cart) {
            return null;
        }
        
        $summary = [
            'subtotal' => $cart['subtotal'],
            'tax_rate' => 0.08, // 8% tax rate - should be configurable
            'shipping_cost' => 0, // Free shipping - should be calculated based on items/location
            'total_items' => $cart['total_items'],
            'item_count' => $cart['item_count']
        ];
        
        $summary['tax_amount'] = $summary['subtotal'] * $summary['tax_rate'];
        $summary['total'] = $summary['subtotal'] + $summary['tax_amount'] + $summary['shipping_cost'];
        
        // Format currency values
        $summary['formatted_subtotal'] = formatPrice($summary['subtotal']);
        $summary['formatted_tax_amount'] = formatPrice($summary['tax_amount']);
        $summary['formatted_shipping_cost'] = formatPrice($summary['shipping_cost']);
        $summary['formatted_total'] = formatPrice($summary['total']);
        
        return $summary;
    }
    
    /**
     * Check if cart is empty
     */
    public function isEmpty($cartId) {
        return $this->getItemCount($cartId) === 0;
    }
    
    /**
     * Get recent carts for cleanup (older than specified days)
     */
    public function getOldCarts($daysOld = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));
        
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE updated_at < ? AND user_id IS NULL",
            [$cutoffDate]
        );
    }
    
    /**
     * Clean up old guest carts
     */
    public function cleanupOldCarts($daysOld = 30) {
        $oldCarts = $this->getOldCarts($daysOld);
        $deletedCount = 0;
        
        foreach ($oldCarts as $cart) {
            $this->clearCart($cart['id']);
            $this->delete($cart['id']);
            $deletedCount++;
        }
        
        return $deletedCount;
    }
    
    /**
     * Get cart statistics
     */
    public function getCartStats() {
        $stats = [];
        
        // Total active carts
        $stats['total_carts'] = $this->count();
        
        // User carts vs guest carts
        $stats['user_carts'] = $this->count(['user_id IS NOT NULL']);
        $stats['guest_carts'] = $this->count(['user_id IS NULL']);
        
        // Carts with items
        $cartsWithItems = $this->db->fetch(
            "SELECT COUNT(DISTINCT cart_id) as count FROM cart_items"
        );
        $stats['carts_with_items'] = (int)$cartsWithItems['count'];
        
        // Average items per cart
        $avgItems = $this->db->fetch(
            "SELECT AVG(item_count) as avg_items FROM (
                SELECT COUNT(*) as item_count FROM cart_items GROUP BY cart_id
            ) as cart_counts"
        );
        $stats['avg_items_per_cart'] = round((float)($avgItems['avg_items'] ?? 0), 2);
        
        // Total cart value
        $totalValue = $this->db->fetch(
            "SELECT SUM(quantity * unit_price) as total_value FROM cart_items"
        );
        $stats['total_cart_value'] = (float)($totalValue['total_value'] ?? 0);
        $stats['formatted_total_value'] = formatPrice($stats['total_cart_value']);
        
        return $stats;
    }
}
?>