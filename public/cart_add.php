<?php
/**
 * Add to Cart Handler
 * 
 * This script handles AJAX and form requests to add products to the shopping cart.
 * Supports both guest and logged-in user carts with proper validation and error handling.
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
    redirect(url('/'));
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
    $quantity = (int)($_POST['quantity'] ?? 1);
    $redirectUrl = $_POST['redirect'] ?? 'cart.php';
    
    if ($productId <= 0) {
        throw new Exception('Invalid product selected.');
    }
    
    if ($quantity <= 0) {
        throw new Exception('Invalid quantity specified.');
    }
    
    // Add to cart
    $result = $cartService->addToCart($productId, $quantity, $userId);
    
    // Handle AJAX requests
    if (isAjax()) {
        header('Content-Type: application/json');
        
        // Get updated cart summary
        $cartSummary = $cartService->getCartSummary($userId);
        
        echo json_encode([
            'success' => true,
            'message' => $result['message'],
            'cart' => $cartSummary
        ]);
        exit;
    }
    
    // Handle form submissions
    setFlashMessage('success', $result['message']);
    redirect(url($redirectUrl));
    
} catch (Exception $e) {
    // Log the error
    logMessage("Add to cart error: " . $e->getMessage(), 'error');
    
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
    
    $redirectUrl = $_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? url('/');
    redirect($redirectUrl);
}
?>