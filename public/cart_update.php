<?php
/**
 * Update Cart Handler
 * 
 * This script handles AJAX and form requests to update cart item quantities.
 * Supports removing items (quantity 0) and updating quantities with stock validation.
 * Returns JSON for AJAX requests or redirects for form submissions.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/services/CartService.php';

// Only allow POST requests
if (!isPost()) {
    if (isAjax()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }
    redirect(url('cart.php'));
}

$cartService = new CartService();
$userId = getCurrentUserId();

try {
    // Validate CSRF token
    if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        throw new Exception('Invalid security token. Please try again.');
    }
    
    // Get and validate input
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    
    if ($productId <= 0) {
        throw new Exception('Invalid product selected.');
    }
    
    if ($quantity < 0) {
        throw new Exception('Invalid quantity specified.');
    }
    
    // Update cart
    if ($quantity === 0) {
        $result = $cartService->removeFromCart($productId, $userId);
    } else {
        $result = $cartService->updateQuantity($productId, $quantity, $userId);
    }
    
    // Handle AJAX requests
    if (isAjax()) {
        header('Content-Type: application/json');
        
        // Get updated cart summary and item details
        $cartSummary = $cartService->getCartSummary($userId);
        $cart = $cartService->getCart($userId);
        
        // Find the updated item
        $updatedItem = null;
        if ($quantity > 0 && $cart && !empty($cart['items'])) {
            foreach ($cart['items'] as $item) {
                if ($item['product_id'] == $productId) {
                    $updatedItem = [
                        'quantity' => $item['quantity'],
                        'line_total' => $item['line_total'],
                        'formatted_line_total' => formatPrice($item['line_total'])
                    ];
                    break;
                }
            }
        }
        
        echo json_encode([
            'success' => true,
            'message' => $result['message'],
            'cart' => $cartSummary,
            'item' => $updatedItem,
            'removed' => $quantity === 0
        ]);
        exit;
    }
    
    // Handle form submissions
    setFlashMessage('success', $result['message']);
    redirect(url('cart.php'));
    
} catch (Exception $e) {
    // Log the error
    logMessage("Update cart error: " . $e->getMessage(), 'error');
    
    // Handle AJAX requests
    if (isAjax()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit;
    }
    
    // Handle form submissions
    setFlashMessage('error', $e->getMessage());
    redirect(url('cart.php'));
}
?>