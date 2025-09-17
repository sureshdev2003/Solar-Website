<?php
/**
 * Cart Service
 * 
 * This service provides high-level shopping cart operations including cart management,
 * item operations, cart persistence, and checkout preparation. Handles both guest
 * and user carts with seamless merging and validation.
 */

require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/CartItem.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../../includes/helpers.php';

class CartService {
    private $cartModel;
    private $cartItemModel;
    private $productModel;
    
    public function __construct() {
        $this->cartModel = new Cart();
        $this->cartItemModel = new CartItem();
        $this->productModel = new Product();
    }
    
    /**
     * Get current cart for user or session
     */
    public function getCurrentCart($userId = null) {
        $sessionId = session_id();
        return $this->cartModel->getOrCreateCart($userId, $sessionId);
    }
    
    /**
     * Get cart with all items and calculations
     */
    public function getCart($userId = null) {
        $cart = $this->getCurrentCart($userId);
        return $this->cartModel->getCartWithItems($cart['id']);
    }
    
    /**
     * Add product to cart
     */
    public function addToCart($productId, $quantity = 1, $userId = null) {
        // Validate product
        $product = $this->productModel->find($productId);
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        if ($quantity <= 0) {
            throw new Exception('Quantity must be greater than zero.');
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception("Only {$product['stock']} items available in stock.");
        }
        
        // Get or create cart
        $cart = $this->getCurrentCart($userId);
        
        // Add item to cart
        $itemId = $this->cartModel->addItem($cart['id'], $productId, $quantity);
        
        // Log the action
        logMessage("Added to cart: Product ID {$productId}, Quantity {$quantity}, Cart ID {$cart['id']}", 'info');
        
        return [
            'success' => true,
            'item_id' => $itemId,
            'cart_id' => $cart['id'],
            'message' => "Added {$quantity} x {$product['name']} to cart"
        ];
    }
    
    /**
     * Update item quantity in cart
     */
    public function updateQuantity($productId, $quantity, $userId = null) {
        $cart = $this->getCurrentCart($userId);
        
        if ($quantity <= 0) {
            return $this->removeFromCart($productId, $userId);
        }
        
        // Validate product and stock
        $product = $this->productModel->find($productId);
        if (!$product) {
            throw new Exception('Product not found.');
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception("Only {$product['stock']} items available in stock.");
        }
        
        // Update item
        $this->cartModel->updateItemQuantity($cart['id'], $productId, $quantity);
        
        logMessage("Updated cart quantity: Product ID {$productId}, Quantity {$quantity}, Cart ID {$cart['id']}", 'info');
        
        return [
            'success' => true,
            'message' => "Updated quantity for {$product['name']}"
        ];
    }
    
    /**
     * Remove product from cart
     */
    public function removeFromCart($productId, $userId = null) {
        $cart = $this->getCurrentCart($userId);
        
        $removed = $this->cartModel->removeItem($cart['id'], $productId);
        
        if ($removed) {
            $product = $this->productModel->find($productId);
            $productName = $product ? $product['name'] : 'Product';
            
            logMessage("Removed from cart: Product ID {$productId}, Cart ID {$cart['id']}", 'info');
            
            return [
                'success' => true,
                'message' => "Removed {$productName} from cart"
            ];
        }
        
        throw new Exception('Item not found in cart.');
    }
    
    /**
     * Clear entire cart
     */
    public function clearCart($userId = null) {
        $cart = $this->getCurrentCart($userId);
        
        $this->cartModel->clearCart($cart['id']);
        
        logMessage("Cleared cart: Cart ID {$cart['id']}", 'info');
        
        return [
            'success' => true,
            'message' => 'Cart cleared successfully'
        ];
    }
    
    /**
     * Get cart item count
     */
    public function getCartItemCount($userId = null) {
        $cart = $this->getCurrentCart($userId);
        return $this->cartModel->getItemCount($cart['id']);
    }
    
    /**
     * Get cart subtotal
     */
    public function getCartSubtotal($userId = null) {
        $cart = $this->getCurrentCart($userId);
        return $this->cartModel->getSubtotal($cart['id']);
    }
    
    /**
     * Validate cart before checkout
     */
    public function validateCart($userId = null) {
        $cart = $this->getCurrentCart($userId);
        
        if ($this->cartModel->isEmpty($cart['id'])) {
            return [
                'valid' => false,
                'issues' => ['Cart is empty'],
                'cart' => null
            ];
        }
        
        $validation = $this->cartModel->validateCart($cart['id']);
        
        if ($validation['has_changes']) {
            logMessage("Cart validation made changes: Cart ID {$cart['id']}", 'info');
        }
        
        $cartWithItems = $this->cartModel->getCartWithItems($cart['id']);
        
        return [
            'valid' => $validation['valid'],
            'issues' => $validation['issues'],
            'has_changes' => $validation['has_changes'],
            'cart' => $cartWithItems
        ];
    }
    
    /**
     * Prepare cart for checkout
     */
    public function prepareCheckout($userId = null) {
        $validation = $this->validateCart($userId);
        
        if (!$validation['valid']) {
            return [
                'ready' => false,
                'issues' => $validation['issues'],
                'cart' => $validation['cart']
            ];
        }
        
        $cart = $validation['cart'];
        $summary = $this->cartModel->getCartSummary($cart['id']);
        
        return [
            'ready' => true,
            'cart' => $cart,
            'summary' => $summary,
            'issues' => $validation['issues']
        ];
    }
    
    /**
     * Merge guest cart when user logs in
     */
    public function mergeGuestCart($userId) {
        $sessionId = session_id();
        
        try {
            $userCart = $this->cartModel->mergeGuestCart($userId, $sessionId);
            
            logMessage("Merged guest cart for user ID {$userId}", 'info');
            
            return [
                'success' => true,
                'cart' => $userCart,
                'message' => 'Cart items merged successfully'
            ];
        } catch (Exception $e) {
            logMessage("Failed to merge guest cart for user ID {$userId}: " . $e->getMessage(), 'error');
            
            return [
                'success' => false,
                'message' => 'Failed to merge cart items'
            ];
        }
    }
    
    /**
     * Get cart for display (with formatting and additional data)
     */
    public function getCartForDisplay($userId = null) {
        $cart = $this->getCart($userId);
        
        if (!$cart) {
            return [
                'items' => [],
                'subtotal' => 0,
                'formatted_subtotal' => formatPrice(0),
                'total_items' => 0,
                'item_count' => 0,
                'is_empty' => true
            ];
        }
        
        // Add additional display data
        foreach ($cart['items'] as &$item) {
            $item['remove_url'] = url("cart_remove.php?product_id={$item['product_id']}");
            $item['update_url'] = url("cart_update.php");
            $item['product_url'] = url("product.php?id={$item['product_id']}");
            
            // Add quantity options (1 to max available or 10, whichever is smaller)
            $maxQty = min($item['stock'], 10);
            $item['quantity_options'] = range(1, $maxQty);
        }
        
        $cart['is_empty'] = empty($cart['items']);
        $cart['checkout_url'] = url('checkout.php');
        $cart['continue_shopping_url'] = url('/');
        
        return $cart;
    }
    
    /**
     * Get cart summary for AJAX requests
     */
    public function getCartSummary($userId = null) {
        $cart = $this->getCurrentCart($userId);
        
        return [
            'item_count' => $this->cartModel->getItemCount($cart['id']),
            'subtotal' => $this->cartModel->getSubtotal($cart['id']),
            'formatted_subtotal' => formatPrice($this->cartModel->getSubtotal($cart['id'])),
            'cart_url' => url('cart.php')
        ];
    }
    
    /**
     * Check if product is in cart
     */
    public function isProductInCart($productId, $userId = null) {
        $cart = $this->getCurrentCart($userId);
        return $this->cartItemModel->isProductInCart($cart['id'], $productId);
    }
    
    /**
     * Get product quantity in cart
     */
    public function getProductQuantityInCart($productId, $userId = null) {
        $cart = $this->getCurrentCart($userId);
        $item = $this->cartItemModel->getByCartAndProduct($cart['id'], $productId);
        
        return $item ? $item['quantity'] : 0;
    }
    
    /**
     * Update cart item prices to current product prices
     */
    public function updateCartPrices($userId = null) {
        $cart = $this->getCurrentCart($userId);
        $items = $this->cartItemModel->getCartItems($cart['id']);
        
        $updatedCount = 0;
        
        foreach ($items as $item) {
            if ($item['price_changed']) {
                $this->cartItemModel->updatePrice($item['id']);
                $updatedCount++;
            }
        }
        
        if ($updatedCount > 0) {
            logMessage("Updated {$updatedCount} cart item prices for cart ID {$cart['id']}", 'info');
        }
        
        return [
            'updated_count' => $updatedCount,
            'message' => $updatedCount > 0 ? "Updated prices for {$updatedCount} items" : "All prices are current"
        ];
    }
    
    /**
     * Get recommended products based on cart contents
     */
    public function getRecommendedProducts($userId = null, $limit = 4) {
        $cart = $this->getCart($userId);
        
        if (!$cart || empty($cart['items'])) {
            // Return featured products if cart is empty
            return $this->productModel->getFeaturedProducts($limit);
        }
        
        // Get categories from cart items
        $categoryIds = array_unique(array_column($cart['items'], 'category_id'));
        
        if (empty($categoryIds)) {
            return $this->productModel->getFeaturedProducts($limit);
        }
        
        // Get products from same categories, excluding items already in cart
        $cartProductIds = array_column($cart['items'], 'product_id');
        $placeholders = str_repeat('?,', count($categoryIds) - 1) . '?';
        $excludePlaceholders = str_repeat('?,', count($cartProductIds) - 1) . '?';
        
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id IN ({$placeholders}) 
                AND p.id NOT IN ({$excludePlaceholders})
                AND p.stock > 0 
                ORDER BY RAND() 
                LIMIT ?";
        
        $params = array_merge($categoryIds, $cartProductIds, [$limit]);
        $products = $this->cartModel->db->fetchAll($sql, $params);
        
        // Add product images and formatting
        foreach ($products as &$product) {
            $product['images'] = $this->productModel->getProductImages($product['id']);
            $product['primary_image'] = !empty($product['images']) ? $product['images'][0] : null;
            $product['formatted_price'] = formatPrice($product['price']);
        }
        
        return $products;
    }
    
    /**
     * Get cart statistics for admin
     */
    public function getCartStatistics() {
        return $this->cartModel->getCartStats();
    }
    
    /**
     * Clean up old guest carts
     */
    public function cleanupOldCarts($daysOld = 30) {
        return $this->cartModel->cleanupOldCarts($daysOld);
    }
    
    /**
     * Calculate shipping cost (placeholder implementation)
     */
    public function calculateShipping($cart, $shippingAddress = null) {
        // Simple shipping calculation - in production, this would be more complex
        $subtotal = $cart['subtotal'];
        
        // Free shipping over $500
        if ($subtotal >= 500) {
            return 0;
        }
        
        // Standard shipping rates
        $shippingCost = 15.00;
        
        // Add extra cost for heavy items (solar panels)
        $totalWeight = 0;
        foreach ($cart['items'] as $item) {
            $totalWeight += ($item['weight'] ?? 0) * $item['quantity'];
        }
        
        if ($totalWeight > 50) {
            $shippingCost += 25.00; // Heavy item surcharge
        }
        
        return $shippingCost;
    }
    
    /**
     * Calculate tax (placeholder implementation)
     */
    public function calculateTax($subtotal, $shippingAddress = null) {
        // Simple tax calculation - in production, this would use tax service
        $taxRate = 0.08; // 8% default tax rate
        
        // Different rates by state (example)
        if ($shippingAddress && isset($shippingAddress['state'])) {
            $stateTaxRates = [
                'CA' => 0.0875,
                'NY' => 0.08,
                'TX' => 0.0625,
                'FL' => 0.06
            ];
            
            $taxRate = $stateTaxRates[$shippingAddress['state']] ?? $taxRate;
        }
        
        return $subtotal * $taxRate;
    }
}
?>