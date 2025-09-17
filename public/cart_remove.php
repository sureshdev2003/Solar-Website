<?php
/**
 * Remove from Cart Handler
 * 
 * This script handles requests to remove products from the shopping cart.
 * Supports both AJAX and form requests with proper validation and error handling.
 * Returns JSON for AJAX requests or redirects for form submissions.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/services/CartService.php';

$cartService = new CartService();
$userId = getCurrentUserId();

try {
    // Handle GET requests (for simple remove links)
    if (isGet()) {
        $productId = (int)($_GET['product_id'] ?? 0);
        
        if ($productId <= 0) {
            throw new Exception('Invalid product selected.');
        }
        
        $result = $cartService->removeFromCart($productId, $userId);
        
        setFlashMessage('success', $result['message']);
        redirect(url('cart.php'));
    }
    
    // Handle POST requests
    if (isPost()) {
        // Validate CSRF token for POST requests
        if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        $productId = (int)($_POST['product_id'] ?? 0);
        
        if ($productId <= 0) {
            throw new Exception('Invalid product selected.');
        }
        
        $result = $cartService->removeFromCart($productId, $userId);
        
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
        redirect(url('cart.php'));
    }
    
    // Invalid request method
    throw new Exception('Invalid request method.');
    
} catch (Exception $e) {
    // Log the error
    logMessage("Remove from cart error: " . $e->getMessage(), 'error');
    
    // Handle AJAX requests
    if (isAjax()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit;
    }
    
    // Handle regular requests
    setFlashMessage('error', $e->getMessage());
    redirect(url('cart.php'));
}
?>