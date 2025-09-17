<?php
/**
 * Shopping Cart Page
 * 
 * This page displays the user's shopping cart with items, quantities, and totals.
 * Allows users to update quantities, remove items, and proceed to checkout.
 * Supports both guest and logged-in user carts with real-time updates.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/services/CartService.php';

$cartService = new CartService();
$userId = getCurrentUserId();

// Handle cart updates
if (isPost()) {
    try {
        // Validate CSRF token
        if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_quantity':
                $productId = (int)($_POST['product_id'] ?? 0);
                $quantity = (int)($_POST['quantity'] ?? 0);
                
                if ($quantity > 0) {
                    $result = $cartService->updateQuantity($productId, $quantity, $userId);
                    setFlashMessage('success', $result['message']);
                } else {
                    $result = $cartService->removeFromCart($productId, $userId);
                    setFlashMessage('success', $result['message']);
                }
                break;
                
            case 'remove_item':
                $productId = (int)($_POST['product_id'] ?? 0);
                $result = $cartService->removeFromCart($productId, $userId);
                setFlashMessage('success', $result['message']);
                break;
                
            case 'clear_cart':
                $result = $cartService->clearCart($userId);
                setFlashMessage('success', $result['message']);
                break;
                
            case 'update_prices':
                $result = $cartService->updateCartPrices($userId);
                setFlashMessage('info', $result['message']);
                break;
        }
        
        // Redirect to prevent form resubmission
        redirect(url('cart.php'));
        
    } catch (Exception $e) {
        setFlashMessage('error', $e->getMessage());
    }
}

// Get cart for display
$cart = $cartService->getCartForDisplay($userId);
$validation = $cartService->validateCart($userId);
$recommendedProducts = $cartService->getRecommendedProducts($userId, 4);

$pageTitle = 'Shopping Cart';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapeOutput($pageTitle . ' - ' . APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo url('assets/css/base.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('assets/css/cart.css'); ?>">
</head>
<body>
    <?php include __DIR__ . '/../templates/header.php'; ?>
    
    <main class="main-content">
        <div class="container">
            <div class="cart-header">
                <h1>Shopping Cart</h1>
                <p class="cart-summary">
                    <?php if ($cart['is_empty']): ?>
                        Your cart is empty
                    <?php else: ?>
                        <?php echo $cart['item_count']; ?> item<?php echo $cart['item_count'] != 1 ? 's' : ''; ?> 
                        (<?php echo $cart['total_items']; ?> total) - 
                        <?php echo $cart['formatted_subtotal']; ?>
                    <?php endif; ?>
                </p>
            </div>
            
            <?php if (hasFlashMessage('success')): ?>
                <div class="alert alert-success">
                    <?php echo escapeOutput(getFlashMessage('success')); ?>
                </div>
            <?php endif; ?>
            
            <?php if (hasFlashMessage('error')): ?>
                <div class="alert alert-error">
                    <?php echo escapeOutput(getFlashMessage('error')); ?>
                </div>
            <?php endif; ?>
            
            <?php if (hasFlashMessage('info')): ?>
                <div class="alert alert-info">
                    <?php echo escapeOutput(getFlashMessage('info')); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$validation['valid'] && !empty($validation['issues'])): ?>
                <div class="alert alert-warning">
                    <h4>Cart Issues:</h4>
                    <ul>
                        <?php foreach ($validation['issues'] as $issue): ?>
                            <li><?php echo escapeOutput($issue); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($cart['is_empty']): ?>
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any solar products to your cart yet.</p>
                    <a href="<?php echo url('/'); ?>" class="btn btn-primary">
                        Start Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-content">
                    <div class="cart-items">
                        <div class="cart-actions">
                            <form method="POST" class="inline-form">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="update_prices">
                                <button type="submit" class="btn btn-secondary btn-sm">
                                    Update Prices
                                </button>
                            </form>
                            
                            <form method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to clear your cart?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="clear_cart">
                                <button type="submit" class="btn btn-outline btn-sm">
                                    Clear Cart
                                </button>
                            </form>
                        </div>
                        
                        <?php foreach ($cart['items'] as $item): ?>
                            <div class="cart-item" data-product-id="<?php echo $item['product_id']; ?>">
                                <div class="item-image">
                                    <?php if ($item['image_url']): ?>
                                        <img src="<?php echo escapeOutput($item['image_url']); ?>" 
                                             alt="<?php echo escapeOutput($item['image_alt'] ?: $item['name']); ?>">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="item-details">
                                    <h3 class="item-name">
                                        <a href="<?php echo $item['product_url']; ?>">
                                            <?php echo escapeOutput($item['name']); ?>
                                        </a>
                                    </h3>
                                    <p class="item-sku">SKU: <?php echo escapeOutput($item['sku']); ?></p>
                                    
                                    <?php if (!$item['in_stock']): ?>
                                        <div class="stock-warning">
                                            ⚠️ Only <?php echo $item['stock']; ?> available
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="item-price">
                                    <div class="unit-price">
                                        <?php echo $item['formatted_price']; ?>
                                        <?php if ($item['unit_price'] != $item['price']): ?>
                                            <small class="price-changed">
                                                (was <?php echo formatPrice($item['unit_price']); ?>)
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="item-quantity">
                                    <form method="POST" class="quantity-form">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="update_quantity">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        
                                        <label for="quantity_<?php echo $item['product_id']; ?>" class="sr-only">
                                            Quantity for <?php echo escapeOutput($item['name']); ?>
                                        </label>
                                        <select name="quantity" 
                                                id="quantity_<?php echo $item['product_id']; ?>"
                                                class="quantity-select"
                                                onchange="this.form.submit()">
                                            <?php foreach ($item['quantity_options'] as $qty): ?>
                                                <option value="<?php echo $qty; ?>" 
                                                        <?php echo $qty == $item['quantity'] ? 'selected' : ''; ?>>
                                                    <?php echo $qty; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </div>
                                
                                <div class="item-total">
                                    <?php echo $item['formatted_line_total']; ?>
                                </div>
                                
                                <div class="item-actions">
                                    <form method="POST" class="remove-form">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="remove_item">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <button type="submit" class="btn-remove" title="Remove item">
                                            ✕
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="cart-sidebar">
                        <div class="cart-summary">
                            <h3>Order Summary</h3>
                            
                            <div class="summary-line">
                                <span>Subtotal (<?php echo $cart['total_items']; ?> items)</span>
                                <span><?php echo $cart['formatted_subtotal']; ?></span>
                            </div>
                            
                            <div class="summary-line">
                                <span>Shipping</span>
                                <span>Calculated at checkout</span>
                            </div>
                            
                            <div class="summary-line">
                                <span>Tax</span>
                                <span>Calculated at checkout</span>
                            </div>
                            
                            <div class="summary-total">
                                <span>Total</span>
                                <span><?php echo $cart['formatted_subtotal']; ?>+</span>
                            </div>
                            
                            <div class="checkout-actions">
                                <?php if ($validation['valid']): ?>
                                    <a href="<?php echo $cart['checkout_url']; ?>" class="btn btn-primary btn-full">
                                        Proceed to Checkout
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-primary btn-full" disabled>
                                        Please resolve cart issues
                                    </button>
                                <?php endif; ?>
                                
                                <a href="<?php echo $cart['continue_shopping_url']; ?>" class="btn btn-outline btn-full">
                                    Continue Shopping
                                </a>
                            </div>
                        </div>
                        
                        <div class="shipping-info">
                            <h4>Shipping Information</h4>
                            <ul>
                                <li>✓ Free shipping on orders over $500</li>
                                <li>✓ Standard delivery: 5-7 business days</li>
                                <li>✓ Express delivery available</li>
                                <li>✓ Professional installation available</li>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($recommendedProducts)): ?>
                <div class="recommended-products">
                    <h2>You might also like</h2>
                    <div class="product-grid">
                        <?php foreach ($recommendedProducts as $product): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if ($product['primary_image']): ?>
                                        <img src="<?php echo escapeOutput($product['primary_image']['url']); ?>" 
                                             alt="<?php echo escapeOutput($product['primary_image']['alt'] ?: $product['name']); ?>">
                                    <?php else: ?>
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="product-info">
                                    <h3 class="product-name">
                                        <a href="<?php echo url("product.php?id={$product['id']}"); ?>">
                                            <?php echo escapeOutput($product['name']); ?>
                                        </a>
                                    </h3>
                                    <p class="product-price"><?php echo $product['formatted_price']; ?></p>
                                    
                                    <form method="POST" action="<?php echo url('cart_add.php'); ?>" class="add-to-cart-form">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include __DIR__ . '/../templates/footer.php'; ?>
    
    <script src="<?php echo url('assets/js/cart.js'); ?>"></script>
</body>
</html>