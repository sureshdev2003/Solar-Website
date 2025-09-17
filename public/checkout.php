<?php
/**
 * Checkout Page
 * 
 * This page handles the checkout process including shipping address collection,
 * payment method selection, order review, and order placement. Includes validation,
 * CSRF protection, and integration with cart and order services.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/services/OrderService.php';
require_once __DIR__ . '/../src/services/CartService.php';

// Require user to be logged in for checkout
requireLogin();

$orderService = new OrderService();
$cartService = new CartService();
$userId = getCurrentUserId();

$error = '';
$success = '';
$step = 'checkout'; // checkout, complete

// Check if cart is ready for checkout
try {
    $cart = $cartService->getCart($userId);
    
    if (!$cart || empty($cart['items'])) {
        setFlashMessage('error', 'Your cart is empty.');
        redirect(url('cart.php'));
    }
    
    // Validate cart
    $validation = $cartService->validateCart($userId);
    if (!$validation['valid']) {
        setFlashMessage('error', 'Your cart has issues: ' . implode(', ', $validation['issues']));
        redirect(url('cart.php'));
    }
    
    // Calculate totals
    $totals = $orderService->calculateCheckoutTotals($userId);
    
} catch (Exception $e) {
    setFlashMessage('error', $e->getMessage());
    redirect(url('cart.php'));
}

// Handle form submissions
if (isPost()) {
    try {
        // Validate CSRF token
        if (!validateCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        $action = $_POST['action'] ?? '';
        
        if ($action === 'place_order') {
            // Collect and validate shipping address
            $shippingAddress = [
                'name' => sanitizeInput($_POST['name'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? ''),
                'address2' => sanitizeInput($_POST['address2'] ?? ''),
                'city' => sanitizeInput($_POST['city'] ?? ''),
                'state' => sanitizeInput($_POST['state'] ?? ''),
                'zip' => sanitizeInput($_POST['zip'] ?? ''),
                'country' => 'US'
            ];
            
            $paymentMethod = sanitizeInput($_POST['payment_method'] ?? 'stub');
            
            // Validate shipping address
            $addressValidation = $orderService->validateShippingAddress($shippingAddress);
            
            if (!$addressValidation['valid']) {
                throw new Exception('Please correct the following errors: ' . implode(', ', $addressValidation['errors']));
            }
            
            // Create order
            $orderResult = $orderService->createOrderFromCart($userId, $shippingAddress, $paymentMethod);
            
            if ($orderResult['success']) {
                $step = 'complete';
                $order = $orderResult['order'];
                $success = 'Your order has been placed successfully!';
                
                // Clear any error messages
                $error = '';
            } else {
                $error = $orderResult['message'] ?? 'Failed to process your order. Please try again.';
            }
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Checkout';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapeOutput($pageTitle . ' - ' . APP_NAME); ?></title>
    <link rel="stylesheet" href="<?php echo url('assets/css/base.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('assets/css/checkout.css'); ?>">
</head>
<body>
    <?php include __DIR__ . '/../templates/header.php'; ?>
    
    <main class="main-content">
        <div class="container">
            <?php if ($step === 'complete' && isset($order)): ?>
                <!-- Order Complete -->
                <div class="checkout-complete">
                    <div class="success-icon">✓</div>
                    <h1>Order Placed Successfully!</h1>
                    <p class="order-number">Order #<?php echo escapeOutput($order['order_number']); ?></p>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <?php echo escapeOutput($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="order-details">
                        <h3>Order Summary</h3>
                        <div class="order-info">
                            <div class="info-row">
                                <span>Order Number:</span>
                                <span><?php echo escapeOutput($order['order_number']); ?></span>
                            </div>
                            <div class="info-row">
                                <span>Order Total:</span>
                                <span><?php echo $order['formatted_total']; ?></span>
                            </div>
                            <div class="info-row">
                                <span>Payment Status:</span>
                                <span class="status-<?php echo strtolower($order['payment_status']); ?>">
                                    <?php echo escapeOutput($order['payment_status']); ?>
                                </span>
                            </div>
                            <div class="info-row">
                                <span>Order Status:</span>
                                <span class="status-<?php echo strtolower($order['status']); ?>">
                                    <?php echo escapeOutput($order['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="next-steps">
                        <h3>What's Next?</h3>
                        <ul>
                            <li>✓ You'll receive an order confirmation email shortly</li>
                            <li>📦 We'll notify you when your order ships</li>
                            <li>📱 Track your order status in your account</li>
                            <li>🔧 Installation guides will be included with your shipment</li>
                        </ul>
                    </div>
                    
                    <div class="action-buttons">
                        <a href="<?php echo url('orders.php'); ?>" class="btn btn-primary">
                            View Order Details
                        </a>
                        <a href="<?php echo url('/'); ?>" class="btn btn-outline">
                            Continue Shopping
                        </a>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Checkout Form -->
                <div class="checkout-header">
                    <h1>Secure Checkout</h1>
                    <div class="checkout-progress">
                        <div class="progress-step active">
                            <span class="step-number">1</span>
                            <span class="step-label">Review & Payment</span>
                        </div>
                        <div class="progress-step">
                            <span class="step-number">2</span>
                            <span class="step-label">Order Complete</span>
                        </div>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?php echo escapeOutput($error); ?>
                    </div>
                <?php endif; ?>
                
                <div class="checkout-content">
                    <div class="checkout-main">
                        <form method="POST" id="checkoutForm" class="checkout-form">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="place_order">
                            
                            <!-- Shipping Address Section -->
                            <div class="form-section">
                                <h2>Shipping Information</h2>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="name">Full Name *</label>
                                        <input type="text" id="name" name="name" required class="form-control"
                                               value="<?php echo escapeOutput($_POST['name'] ?? getCurrentUser()['name'] ?? ''); ?>"
                                               autocomplete="name">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email">Email Address *</label>
                                        <input type="email" id="email" name="email" required class="form-control"
                                               value="<?php echo escapeOutput($_POST['email'] ?? getCurrentUser()['email'] ?? ''); ?>"
                                               autocomplete="email">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number *</label>
                                    <input type="tel" id="phone" name="phone" required class="form-control"
                                           value="<?php echo escapeOutput($_POST['phone'] ?? ''); ?>"
                                           placeholder="(555) 123-4567"
                                           autocomplete="tel">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address">Street Address *</label>
                                    <input type="text" id="address" name="address" required class="form-control"
                                           value="<?php echo escapeOutput($_POST['address'] ?? ''); ?>"
                                           placeholder="123 Main Street"
                                           autocomplete="address-line1">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address2">Apartment, Suite, etc. (Optional)</label>
                                    <input type="text" id="address2" name="address2" class="form-control"
                                           value="<?php echo escapeOutput($_POST['address2'] ?? ''); ?>"
                                           placeholder="Apt 4B, Suite 100, etc."
                                           autocomplete="address-line2">
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="city">City *</label>
                                        <input type="text" id="city" name="city" required class="form-control"
                                               value="<?php echo escapeOutput($_POST['city'] ?? ''); ?>"
                                               autocomplete="address-level2">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="state">State *</label>
                                        <select id="state" name="state" required class="form-control" autocomplete="address-level1">
                                            <option value="">Select State</option>
                                            <option value="AL" <?php echo ($_POST['state'] ?? '') === 'AL' ? 'selected' : ''; ?>>Alabama</option>
                                            <option value="AK" <?php echo ($_POST['state'] ?? '') === 'AK' ? 'selected' : ''; ?>>Alaska</option>
                                            <option value="AZ" <?php echo ($_POST['state'] ?? '') === 'AZ' ? 'selected' : ''; ?>>Arizona</option>
                                            <option value="AR" <?php echo ($_POST['state'] ?? '') === 'AR' ? 'selected' : ''; ?>>Arkansas</option>
                                            <option value="CA" <?php echo ($_POST['state'] ?? '') === 'CA' ? 'selected' : ''; ?>>California</option>
                                            <option value="CO" <?php echo ($_POST['state'] ?? '') === 'CO' ? 'selected' : ''; ?>>Colorado</option>
                                            <option value="CT" <?php echo ($_POST['state'] ?? '') === 'CT' ? 'selected' : ''; ?>>Connecticut</option>
                                            <option value="DE" <?php echo ($_POST['state'] ?? '') === 'DE' ? 'selected' : ''; ?>>Delaware</option>
                                            <option value="FL" <?php echo ($_POST['state'] ?? '') === 'FL' ? 'selected' : ''; ?>>Florida</option>
                                            <option value="GA" <?php echo ($_POST['state'] ?? '') === 'GA' ? 'selected' : ''; ?>>Georgia</option>
                                            <option value="HI" <?php echo ($_POST['state'] ?? '') === 'HI' ? 'selected' : ''; ?>>Hawaii</option>
                                            <option value="ID" <?php echo ($_POST['state'] ?? '') === 'ID' ? 'selected' : ''; ?>>Idaho</option>
                                            <option value="IL" <?php echo ($_POST['state'] ?? '') === 'IL' ? 'selected' : ''; ?>>Illinois</option>
                                            <option value="IN" <?php echo ($_POST['state'] ?? '') === 'IN' ? 'selected' : ''; ?>>Indiana</option>
                                            <option value="IA" <?php echo ($_POST['state'] ?? '') === 'IA' ? 'selected' : ''; ?>>Iowa</option>
                                            <option value="KS" <?php echo ($_POST['state'] ?? '') === 'KS' ? 'selected' : ''; ?>>Kansas</option>
                                            <option value="KY" <?php echo ($_POST['state'] ?? '') === 'KY' ? 'selected' : ''; ?>>Kentucky</option>
                                            <option value="LA" <?php echo ($_POST['state'] ?? '') === 'LA' ? 'selected' : ''; ?>>Louisiana</option>
                                            <option value="ME" <?php echo ($_POST['state'] ?? '') === 'ME' ? 'selected' : ''; ?>>Maine</option>
                                            <option value="MD" <?php echo ($_POST['state'] ?? '') === 'MD' ? 'selected' : ''; ?>>Maryland</option>
                                            <option value="MA" <?php echo ($_POST['state'] ?? '') === 'MA' ? 'selected' : ''; ?>>Massachusetts</option>
                                            <option value="MI" <?php echo ($_POST['state'] ?? '') === 'MI' ? 'selected' : ''; ?>>Michigan</option>
                                            <option value="MN" <?php echo ($_POST['state'] ?? '') === 'MN' ? 'selected' : ''; ?>>Minnesota</option>
                                            <option value="MS" <?php echo ($_POST['state'] ?? '') === 'MS' ? 'selected' : ''; ?>>Mississippi</option>
                                            <option value="MO" <?php echo ($_POST['state'] ?? '') === 'MO' ? 'selected' : ''; ?>>Missouri</option>
                                            <option value="MT" <?php echo ($_POST['state'] ?? '') === 'MT' ? 'selected' : ''; ?>>Montana</option>
                                            <option value="NE" <?php echo ($_POST['state'] ?? '') === 'NE' ? 'selected' : ''; ?>>Nebraska</option>
                                            <option value="NV" <?php echo ($_POST['state'] ?? '') === 'NV' ? 'selected' : ''; ?>>Nevada</option>
                                            <option value="NH" <?php echo ($_POST['state'] ?? '') === 'NH' ? 'selected' : ''; ?>>New Hampshire</option>
                                            <option value="NJ" <?php echo ($_POST['state'] ?? '') === 'NJ' ? 'selected' : ''; ?>>New Jersey</option>
                                            <option value="NM" <?php echo ($_POST['state'] ?? '') === 'NM' ? 'selected' : ''; ?>>New Mexico</option>
                                            <option value="NY" <?php echo ($_POST['state'] ?? '') === 'NY' ? 'selected' : ''; ?>>New York</option>
                                            <option value="NC" <?php echo ($_POST['state'] ?? '') === 'NC' ? 'selected' : ''; ?>>North Carolina</option>
                                            <option value="ND" <?php echo ($_POST['state'] ?? '') === 'ND' ? 'selected' : ''; ?>>North Dakota</option>
                                            <option value="OH" <?php echo ($_POST['state'] ?? '') === 'OH' ? 'selected' : ''; ?>>Ohio</option>
                                            <option value="OK" <?php echo ($_POST['state'] ?? '') === 'OK' ? 'selected' : ''; ?>>Oklahoma</option>
                                            <option value="OR" <?php echo ($_POST['state'] ?? '') === 'OR' ? 'selected' : ''; ?>>Oregon</option>
                                            <option value="PA" <?php echo ($_POST['state'] ?? '') === 'PA' ? 'selected' : ''; ?>>Pennsylvania</option>
                                            <option value="RI" <?php echo ($_POST['state'] ?? '') === 'RI' ? 'selected' : ''; ?>>Rhode Island</option>
                                            <option value="SC" <?php echo ($_POST['state'] ?? '') === 'SC' ? 'selected' : ''; ?>>South Carolina</option>
                                            <option value="SD" <?php echo ($_POST['state'] ?? '') === 'SD' ? 'selected' : ''; ?>>South Dakota</option>
                                            <option value="TN" <?php echo ($_POST['state'] ?? '') === 'TN' ? 'selected' : ''; ?>>Tennessee</option>
                                            <option value="TX" <?php echo ($_POST['state'] ?? '') === 'TX' ? 'selected' : ''; ?>>Texas</option>
                                            <option value="UT" <?php echo ($_POST['state'] ?? '') === 'UT' ? 'selected' : ''; ?>>Utah</option>
                                            <option value="VT" <?php echo ($_POST['state'] ?? '') === 'VT' ? 'selected' : ''; ?>>Vermont</option>
                                            <option value="VA" <?php echo ($_POST['state'] ?? '') === 'VA' ? 'selected' : ''; ?>>Virginia</option>
                                            <option value="WA" <?php echo ($_POST['state'] ?? '') === 'WA' ? 'selected' : ''; ?>>Washington</option>
                                            <option value="WV" <?php echo ($_POST['state'] ?? '') === 'WV' ? 'selected' : ''; ?>>West Virginia</option>
                                            <option value="WI" <?php echo ($_POST['state'] ?? '') === 'WI' ? 'selected' : ''; ?>>Wisconsin</option>
                                            <option value="WY" <?php echo ($_POST['state'] ?? '') === 'WY' ? 'selected' : ''; ?>>Wyoming</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="zip">ZIP Code *</label>
                                        <input type="text" id="zip" name="zip" required class="form-control" 
                                               pattern="[0-9]{5}(-[0-9]{4})?"
                                               value="<?php echo escapeOutput($_POST['zip'] ?? ''); ?>"
                                               placeholder="12345"
                                               autocomplete="postal-code">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Payment Method Section -->
                            <div class="form-section">
                                <h2>Payment Method</h2>
                                
                                <div class="payment-methods">
                                    <div class="payment-option">
                                        <label class="radio-label">
                                            <input type="radio" name="payment_method" value="stub" checked>
                                            <span class="radio-custom"></span>
                                            <div class="payment-info">
                                                <strong>Test Payment (Demo)</strong>
                                                <p>Simulated payment processing for demonstration</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="payment-security">
                                    <div class="security-note">
                                        <span class="security-icon">🔒</span>
                                        <div>
                                            <strong>Secure Payment Processing</strong>
                                            <p>This is a demonstration checkout. No real payment will be processed.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Form Actions -->
                            <div class="form-actions">
                                <a href="<?php echo url('cart.php'); ?>" class="btn btn-outline">
                                    ← Back to Cart
                                </a>
                                <button type="submit" class="btn btn-primary btn-large" id="placeOrderBtn">
                                    <span class="btn-text">Place Order</span>
                                    <span class="btn-loading" style="display: none;">Processing...</span>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Order Summary Sidebar -->
                    <div class="checkout-sidebar">
                        <div class="summary-card">
                            <h3>Order Summary</h3>
                            
                            <div class="summary-items">
                                <?php foreach ($cart['items'] as $item): ?>
                                    <div class="summary-item">
                                        <div class="item-image">
                                            <?php if ($item['image_url']): ?>
                                                <img src="<?php echo escapeOutput($item['image_url']); ?>" 
                                                     alt="<?php echo escapeOutput($item['name']); ?>">
                                            <?php else: ?>
                                                <div class="no-image">📦</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-details">
                                            <span class="item-name"><?php echo escapeOutput($item['name']); ?></span>
                                            <span class="item-qty">Qty: <?php echo $item['quantity']; ?></span>
                                        </div>
                                        <span class="item-total"><?php echo $item['formatted_line_total']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="summary-totals">
                                <div class="summary-line">
                                    <span>Subtotal</span>
                                    <span><?php echo $totals['formatted_subtotal']; ?></span>
                                </div>
                                
                                <div class="summary-line">
                                    <span>Shipping</span>
                                    <span><?php echo $totals['formatted_shipping']; ?></span>
                                </div>
                                
                                <div class="summary-line">
                                    <span>Tax</span>
                                    <span><?php echo $totals['formatted_tax']; ?></span>
                                </div>
                                
                                <div class="summary-total">
                                    <span>Total</span>
                                    <span><?php echo $totals['formatted_total']; ?></span>
                                </div>
                            </div>
                            
                            <div class="security-badges">
                                <div class="badge">🔒 SSL Encrypted</div>
                                <div class="badge">✓ Secure Checkout</div>
                                <div class="badge">📞 24/7 Support</div>
                            </div>
                        </div>
                        
                        <div class="shipping-info">
                            <h4>Shipping Information</h4>
                            <ul>
                                <li>✓ Free shipping on orders over $500</li>
                                <li>✓ Standard delivery: 5-7 business days</li>
                                <li>✓ Express delivery available</li>
                                <li>✓ Professional installation services</li>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include __DIR__ . '/../templates/footer.php'; ?>
    
    <script>
        // Simple form validation and loading state
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('checkoutForm');
            const submitBtn = document.getElementById('placeOrderBtn');
            const btnText = submitBtn.querySelector('.btn-text');
            const btnLoading = submitBtn.querySelector('.btn-loading');
            
            form.addEventListener('submit', function(e) {
                // Show loading state
                submitBtn.disabled = true;
                btnText.style.display = 'none';
                btnLoading.style.display = 'inline';
                
                // Basic validation
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.classList.add('error');
                    } else {
                        field.classList.remove('error');
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    submitBtn.disabled = false;
                    btnText.style.display = 'inline';
                    btnLoading.style.display = 'none';
                    alert('Please fill in all required fields.');
                }
            });
            
            // Phone number formatting
            const phoneInput = document.getElementById('phone');
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length >= 6) {
                    value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
                } else if (value.length >= 3) {
                    value = value.replace(/(\d{3})(\d{0,3})/, '($1) $2');
                }
                e.target.value = value;
            });
            
            // ZIP code validation
            const zipInput = document.getElementById('zip');
            zipInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 5) {
                    value = value.replace(/(\d{5})(\d{0,4})/, '$1-$2');
                }
                e.target.value = value;
            });
        });
    </script>
</body>
</html>