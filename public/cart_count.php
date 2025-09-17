<?php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../src/services/CartService.php';

header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $cartService = new CartService($pdo);
    $count = 0;
    
    if (isset($_SESSION['user_id'])) {
        $count = $cartService->getCartItemCount($_SESSION['user_id']);
    }
    
    echo json_encode([
        'success' => true,
        'count' => $count
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error getting cart count',
        'error' => $e->getMessage()
    ]);
}
?>