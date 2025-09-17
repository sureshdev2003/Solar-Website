<?php
/**
 * Email Service (Stub Implementation)
 * 
 * This service provides email functionality with stub implementations for development
 * and testing. In production, integrate with actual email service (SMTP, SendGrid, etc.).
 * Includes order confirmations, status updates, and notification templates.
 */

require_once __DIR__ . '/../../includes/helpers.php';

class EmailService {
    
    public function __construct() {
        // Initialize email service (stub)
    }
    
    /**
     * Send order confirmation email
     */
    public function sendOrderConfirmation($order) {
        $subject = "Order Confirmation - " . $order['order_number'];
        
        $message = $this->buildOrderConfirmationEmail($order);
        
        // In production, send actual email
        // mail($order['customer_email'], $subject, $message, $headers);
        
        // For now, log the email
        $this->logEmail($order['shipping_address']['email'] ?? 'customer@example.com', $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Order confirmation email sent'
        ];
    }
    
    /**
     * Send order status update email
     */
    public function sendStatusUpdate($order, $status, $trackingNumber = null) {
        $subject = "Order Update - " . $order['order_number'];
        
        $message = $this->buildStatusUpdateEmail($order, $status, $trackingNumber);
        
        // Log the email
        $this->logEmail($order['shipping_address']['email'] ?? 'customer@example.com', $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Status update email sent'
        ];
    }
    
    /**
     * Send order cancellation email
     */
    public function sendOrderCancellation($order, $reason = '') {
        $subject = "Order Cancelled - " . $order['order_number'];
        
        $message = $this->buildCancellationEmail($order, $reason);
        
        // Log the email
        $this->logEmail($order['shipping_address']['email'] ?? 'customer@example.com', $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Cancellation email sent'
        ];
    }
    
    /**
     * Send refund notification email
     */
    public function sendRefundNotification($order, $amount, $reason = '') {
        $subject = "Refund Processed - " . $order['order_number'];
        
        $message = $this->buildRefundEmail($order, $amount, $reason);
        
        // Log the email
        $this->logEmail($order['shipping_address']['email'] ?? 'customer@example.com', $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Refund notification email sent'
        ];
    }
    
    /**
     * Build order confirmation email content
     */
    private function buildOrderConfirmationEmail($order) {
        $customerName = $order['shipping_address']['name'] ?? 'Valued Customer';
        $orderUrl = url("orders.php?order=" . $order['order_number']);
        
        $message = "Dear {$customerName},\n\n";
        $message .= "Thank you for your order! We're excited to help you with your solar energy needs.\n\n";
        $message .= "ORDER DETAILS:\n";
        $message .= "Order Number: {$order['order_number']}\n";
        $message .= "Order Date: " . date('F j, Y', strtotime($order['created_at'])) . "\n";
        $message .= "Total: {$order['formatted_total']}\n\n";
        
        $message .= "ITEMS ORDERED:\n";
        foreach ($order['items'] as $item) {
            $message .= "- {$item['name']} (Qty: {$item['quantity']}) - {$item['formatted_line_total']}\n";
        }
        
        $message .= "\nSHIPPING ADDRESS:\n";
        $address = $order['shipping_address'];
        $message .= "{$address['name']}\n";
        $message .= "{$address['address']}\n";
        $message .= "{$address['city']}, {$address['state']} {$address['zip']}\n";
        
        if (!empty($address['phone'])) {
            $message .= "Phone: {$address['phone']}\n";
        }
        
        $message .= "\nWe'll send you another email when your order ships.\n";
        $message .= "You can track your order status at: {$orderUrl}\n\n";
        
        $message .= "Questions? Contact our customer service team.\n\n";
        $message .= "Thank you for choosing " . APP_NAME . "!\n\n";
        $message .= "Best regards,\n";
        $message .= "The " . APP_NAME . " Team";
        
        return $message;
    }
    
    /**
     * Build status update email content
     */
    private function buildStatusUpdateEmail($order, $status, $trackingNumber = null) {
        $customerName = $order['shipping_address']['name'] ?? 'Valued Customer';
        $orderUrl = url("orders.php?order=" . $order['order_number']);
        
        $message = "Dear {$customerName},\n\n";
        $message .= "Your order status has been updated.\n\n";
        $message .= "ORDER DETAILS:\n";
        $message .= "Order Number: {$order['order_number']}\n";
        $message .= "New Status: {$status}\n";
        
        if ($trackingNumber) {
            $message .= "Tracking Number: {$trackingNumber}\n";
        }
        
        $message .= "\n";
        
        switch ($status) {
            case 'Processing':
                $message .= "Great news! We're now processing your order and preparing it for shipment.\n";
                break;
            case 'Shipped':
                $message .= "Excellent! Your order has been shipped and is on its way to you.\n";
                if ($trackingNumber) {
                    $message .= "You can track your package using the tracking number above.\n";
                }
                break;
            case 'Delivered':
                $message .= "Your order has been delivered! We hope you're satisfied with your solar products.\n";
                $message .= "If you have any questions about installation or need support, please don't hesitate to contact us.\n";
                break;
        }
        
        $message .= "\nYou can view your complete order details at: {$orderUrl}\n\n";
        $message .= "Thank you for choosing " . APP_NAME . "!\n\n";
        $message .= "Best regards,\n";
        $message .= "The " . APP_NAME . " Team";
        
        return $message;
    }
    
    /**
     * Build cancellation email content
     */
    private function buildCancellationEmail($order, $reason = '') {
        $customerName = $order['shipping_address']['name'] ?? 'Valued Customer';
        
        $message = "Dear {$customerName},\n\n";
        $message .= "We're writing to confirm that your order has been cancelled.\n\n";
        $message .= "ORDER DETAILS:\n";
        $message .= "Order Number: {$order['order_number']}\n";
        $message .= "Order Total: {$order['formatted_total']}\n";
        
        if ($reason) {
            $message .= "Reason: {$reason}\n";
        }
        
        $message .= "\nIf payment was processed, a refund will be issued to your original payment method within 3-5 business days.\n\n";
        
        $message .= "We're sorry this order didn't work out. If you have any questions or would like to place a new order, please don't hesitate to contact us.\n\n";
        
        $message .= "Thank you for considering " . APP_NAME . ".\n\n";
        $message .= "Best regards,\n";
        $message .= "The " . APP_NAME . " Team";
        
        return $message;
    }
    
    /**
     * Build refund email content
     */
    private function buildRefundEmail($order, $amount, $reason = '') {
        $customerName = $order['shipping_address']['name'] ?? 'Valued Customer';
        $formattedAmount = formatPrice($amount);
        
        $message = "Dear {$customerName},\n\n";
        $message .= "A refund has been processed for your order.\n\n";
        $message .= "REFUND DETAILS:\n";
        $message .= "Order Number: {$order['order_number']}\n";
        $message .= "Refund Amount: {$formattedAmount}\n";
        
        if ($reason) {
            $message .= "Reason: {$reason}\n";
        }
        
        $message .= "\nThe refund will appear on your original payment method within 3-5 business days.\n\n";
        
        $message .= "If you have any questions about this refund, please contact our customer service team.\n\n";
        
        $message .= "Thank you for your business.\n\n";
        $message .= "Best regards,\n";
        $message .= "The " . APP_NAME . " Team";
        
        return $message;
    }
    
    /**
     * Log email for development/testing
     */
    private function logEmail($to, $subject, $message) {
        $logEntry = "=== EMAIL LOG ===\n";
        $logEntry .= "To: {$to}\n";
        $logEntry .= "Subject: {$subject}\n";
        $logEntry .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
        $logEntry .= "Message:\n{$message}\n";
        $logEntry .= "=== END EMAIL ===\n\n";
        
        logMessage("Email sent to {$to}: {$subject}", 'info');
        
        // Also log to email-specific log file
        $emailLogFile = dirname(LOG_FILE) . '/emails.log';
        $logDir = dirname($emailLogFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($emailLogFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Send welcome email for new users
     */
    public function sendWelcomeEmail($user) {
        $subject = "Welcome to " . APP_NAME . "!";
        
        $message = "Dear {$user['name']},\n\n";
        $message .= "Welcome to " . APP_NAME . "! We're excited to help you with your solar energy journey.\n\n";
        $message .= "Your account has been successfully created. You can now:\n";
        $message .= "- Browse our extensive catalog of solar products\n";
        $message .= "- Save items to your cart for easy checkout\n";
        $message .= "- Track your orders and delivery status\n";
        $message .= "- Access exclusive member benefits\n\n";
        $message .= "Start shopping: " . url('/') . "\n";
        $message .= "Manage your account: " . url('account.php') . "\n\n";
        $message .= "If you have any questions, our customer service team is here to help.\n\n";
        $message .= "Thank you for choosing " . APP_NAME . "!\n\n";
        $message .= "Best regards,\n";
        $message .= "The " . APP_NAME . " Team";
        
        $this->logEmail($user['email'], $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Welcome email sent'
        ];
    }
    
    /**
     * Send password reset email
     */
    public function sendPasswordResetEmail($user, $resetToken) {
        $subject = "Password Reset Request - " . APP_NAME;
        $resetUrl = url("reset-password.php?token={$resetToken}");
        
        $message = "Dear {$user['name']},\n\n";
        $message .= "You have requested a password reset for your " . APP_NAME . " account.\n\n";
        $message .= "Click the following link to reset your password:\n";
        $message .= "{$resetUrl}\n\n";
        $message .= "This link will expire in 1 hour for security reasons.\n\n";
        $message .= "If you did not request this password reset, please ignore this email. Your password will remain unchanged.\n\n";
        $message .= "For security reasons, please do not share this link with anyone.\n\n";
        $message .= "Best regards,\n";
        $message .= "The " . APP_NAME . " Team";
        
        $this->logEmail($user['email'], $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Password reset email sent'
        ];
    }
    
    /**
     * Send low stock alert to admin
     */
    public function sendLowStockAlert($products) {
        $subject = "Low Stock Alert - " . APP_NAME;
        
        $message = "The following products are running low on stock:\n\n";
        
        foreach ($products as $product) {
            $message .= "- {$product['name']} (SKU: {$product['sku']}) - {$product['stock']} remaining\n";
        }
        
        $message .= "\nPlease review and restock as needed.\n\n";
        $message .= "Admin Panel: " . url('admin/') . "\n";
        
        // In production, send to admin email
        $adminEmail = env('ADMIN_EMAIL', 'admin@example.com');
        $this->logEmail($adminEmail, $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Low stock alert sent'
        ];
    }
    
    /**
     * Get email templates (for future customization)
     */
    public function getEmailTemplates() {
        return [
            'order_confirmation' => 'Order Confirmation Template',
            'status_update' => 'Order Status Update Template',
            'cancellation' => 'Order Cancellation Template',
            'refund' => 'Refund Notification Template',
            'welcome' => 'Welcome Email Template',
            'password_reset' => 'Password Reset Template',
            'low_stock' => 'Low Stock Alert Template'
        ];
    }
    
    /**
     * Test email configuration
     */
    public function testEmailConfiguration() {
        $testEmail = env('ADMIN_EMAIL', 'admin@example.com');
        $subject = "Email Test - " . APP_NAME;
        $message = "This is a test email to verify email configuration.\n\nSent at: " . date('Y-m-d H:i:s');
        
        $this->logEmail($testEmail, $subject, $message);
        
        return [
            'success' => true,
            'message' => 'Test email sent successfully'
        ];
    }
}
?>