<?php
/**
 * Payment Service (Stub Implementation)
 * 
 * This service provides payment processing functionality with stub implementations
 * for development and testing. In production, replace with actual payment gateway
 * integration (Stripe, PayPal, etc.). Includes logging and simulation of payment flows.
 */

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

class PaymentService {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Process payment (stub implementation)
     */
    public function processPayment($paymentData) {
        // Validate payment data
        $this->validatePaymentData($paymentData);
        
        $orderId = $paymentData['order_id'];
        $amount = $paymentData['amount'];
        $method = $paymentData['method'] ?? 'stub';
        $customerId = $paymentData['customer_id'] ?? null;
        
        // Generate transaction ID
        $transactionId = $this->generateTransactionId();
        
        // Simulate payment processing delay
        usleep(500000); // 0.5 second delay
        
        // Simulate payment success/failure (90% success rate)
        $success = (rand(1, 100) <= 90);
        
        $paymentRecord = [
            'order_id' => $orderId,
            'provider' => $method,
            'amount' => $amount,
            'status' => $success ? 'Completed' : 'Failed',
            'transaction_id' => $transactionId
        ];
        
        // Save payment record
        $paymentId = $this->savePaymentRecord($paymentRecord);
        
        if ($success) {
            logMessage("Payment successful: Order {$orderId}, Amount \${$amount}, Transaction {$transactionId}", 'info');
            
            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'payment_id' => $paymentId,
                'amount' => $amount,
                'method' => $method,
                'message' => 'Payment processed successfully'
            ];
        } else {
            $errorMessage = $this->getRandomErrorMessage();
            
            logMessage("Payment failed: Order {$orderId}, Amount \${$amount}, Error: {$errorMessage}", 'warning');
            
            return [
                'success' => false,
                'transaction_id' => $transactionId,
                'payment_id' => $paymentId,
                'amount' => $amount,
                'method' => $method,
                'error_code' => 'PAYMENT_DECLINED',
                'message' => $errorMessage
            ];
        }
    }
    
    /**
     * Process refund (stub implementation)
     */
    public function processRefund($refundData) {
        $orderId = $refundData['order_id'];
        $amount = $refundData['amount'];
        $reason = $refundData['reason'] ?? 'Customer request';
        
        // Find original payment
        $originalPayment = $this->db->fetch(
            "SELECT * FROM payments WHERE order_id = ? AND status = 'Completed' ORDER BY created_at DESC LIMIT 1",
            [$orderId]
        );
        
        if (!$originalPayment) {
            return [
                'success' => false,
                'message' => 'No successful payment found for this order'
            ];
        }
        
        if ($amount > $originalPayment['amount']) {
            return [
                'success' => false,
                'message' => 'Refund amount cannot exceed original payment amount'
            ];
        }
        
        // Generate refund transaction ID
        $refundTransactionId = 'REF-' . $this->generateTransactionId();
        
        // Simulate refund processing
        usleep(300000); // 0.3 second delay
        
        // Simulate refund success (95% success rate)
        $success = (rand(1, 100) <= 95);
        
        $refundRecord = [
            'order_id' => $orderId,
            'provider' => $originalPayment['provider'],
            'amount' => -$amount, // Negative amount for refund
            'status' => $success ? 'Refunded' : 'Failed',
            'transaction_id' => $refundTransactionId
        ];
        
        // Save refund record
        $refundId = $this->savePaymentRecord($refundRecord);
        
        if ($success) {
            logMessage("Refund successful: Order {$orderId}, Amount \${$amount}, Transaction {$refundTransactionId}", 'info');
            
            return [
                'success' => true,
                'transaction_id' => $refundTransactionId,
                'refund_id' => $refundId,
                'amount' => $amount,
                'original_transaction_id' => $originalPayment['transaction_id'],
                'message' => 'Refund processed successfully'
            ];
        } else {
            logMessage("Refund failed: Order {$orderId}, Amount \${$amount}", 'warning');
            
            return [
                'success' => false,
                'transaction_id' => $refundTransactionId,
                'refund_id' => $refundId,
                'amount' => $amount,
                'message' => 'Refund processing failed. Please try again or contact support.'
            ];
        }
    }
    
    /**
     * Get payment methods available
     */
    public function getAvailablePaymentMethods() {
        return [
            'stub' => [
                'name' => 'Test Payment (Stub)',
                'description' => 'Simulated payment for testing purposes',
                'enabled' => true,
                'fee' => 0
            ],
            'credit_card' => [
                'name' => 'Credit Card',
                'description' => 'Visa, MasterCard, American Express',
                'enabled' => false, // Disabled in stub mode
                'fee' => 0
            ],
            'paypal' => [
                'name' => 'PayPal',
                'description' => 'Pay with your PayPal account',
                'enabled' => false, // Disabled in stub mode
                'fee' => 0
            ],
            'bank_transfer' => [
                'name' => 'Bank Transfer',
                'description' => 'Direct bank transfer',
                'enabled' => false, // Disabled in stub mode
                'fee' => 0
            ]
        ];
    }
    
    /**
     * Validate payment method
     */
    public function validatePaymentMethod($method) {
        $availableMethods = $this->getAvailablePaymentMethods();
        
        if (!isset($availableMethods[$method])) {
            return [
                'valid' => false,
                'message' => 'Invalid payment method'
            ];
        }
        
        if (!$availableMethods[$method]['enabled']) {
            return [
                'valid' => false,
                'message' => 'Payment method is not available'
            ];
        }
        
        return [
            'valid' => true,
            'method' => $availableMethods[$method]
        ];
    }
    
    /**
     * Get payment status
     */
    public function getPaymentStatus($transactionId) {
        $payment = $this->db->fetch(
            "SELECT * FROM payments WHERE transaction_id = ?",
            [$transactionId]
        );
        
        if (!$payment) {
            return [
                'found' => false,
                'message' => 'Transaction not found'
            ];
        }
        
        return [
            'found' => true,
            'status' => $payment['status'],
            'amount' => $payment['amount'],
            'order_id' => $payment['order_id'],
            'created_at' => $payment['created_at']
        ];
    }
    
    /**
     * Get payment history for order
     */
    public function getOrderPaymentHistory($orderId) {
        $payments = $this->db->fetchAll(
            "SELECT * FROM payments WHERE order_id = ? ORDER BY created_at ASC",
            [$orderId]
        );
        
        foreach ($payments as &$payment) {
            $payment['formatted_amount'] = formatPrice(abs($payment['amount']));
            $payment['type'] = $payment['amount'] < 0 ? 'refund' : 'payment';
        }
        
        return $payments;
    }
    
    /**
     * Calculate payment fees
     */
    public function calculateFees($amount, $method = 'stub') {
        $methods = $this->getAvailablePaymentMethods();
        
        if (!isset($methods[$method])) {
            return 0;
        }
        
        $feeRate = $methods[$method]['fee'];
        return $amount * ($feeRate / 100);
    }
    
    /**
     * Simulate webhook processing
     */
    public function processWebhook($webhookData) {
        // In a real implementation, this would verify webhook signatures
        // and process payment status updates from the payment provider
        
        logMessage("Webhook received (stub): " . json_encode($webhookData), 'info');
        
        return [
            'success' => true,
            'message' => 'Webhook processed successfully'
        ];
    }
    
    /**
     * Get payment statistics
     */
    public function getPaymentStatistics($dateRange = 30) {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$dateRange} days"));
        
        $stats = [];
        
        // Total payments
        $totalStats = $this->db->fetch(
            "SELECT 
                COUNT(*) as total_transactions,
                SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as total_payments,
                SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END) as total_refunds,
                AVG(CASE WHEN amount > 0 THEN amount ELSE NULL END) as avg_payment
             FROM payments 
             WHERE created_at >= ?",
            [$cutoffDate]
        );
        
        $stats['total_transactions'] = (int)($totalStats['total_transactions'] ?? 0);
        $stats['total_payments'] = (float)($totalStats['total_payments'] ?? 0);
        $stats['total_refunds'] = (float)($totalStats['total_refunds'] ?? 0);
        $stats['avg_payment'] = (float)($totalStats['avg_payment'] ?? 0);
        $stats['net_revenue'] = $stats['total_payments'] - $stats['total_refunds'];
        
        // Success rates
        $successStats = $this->db->fetch(
            "SELECT 
                COUNT(*) as total_attempts,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as successful_payments,
                SUM(CASE WHEN status = 'Failed' THEN 1 ELSE 0 END) as failed_payments
             FROM payments 
             WHERE created_at >= ? AND amount > 0",
            [$cutoffDate]
        );
        
        $totalAttempts = (int)($successStats['total_attempts'] ?? 0);
        $successfulPayments = (int)($successStats['successful_payments'] ?? 0);
        
        $stats['success_rate'] = $totalAttempts > 0 ? ($successfulPayments / $totalAttempts) * 100 : 0;
        $stats['failed_payments'] = (int)($successStats['failed_payments'] ?? 0);
        
        // Format currency values
        $stats['formatted_total_payments'] = formatPrice($stats['total_payments']);
        $stats['formatted_total_refunds'] = formatPrice($stats['total_refunds']);
        $stats['formatted_net_revenue'] = formatPrice($stats['net_revenue']);
        $stats['formatted_avg_payment'] = formatPrice($stats['avg_payment']);
        
        return $stats;
    }
    
    /**
     * Validate payment data
     */
    private function validatePaymentData($paymentData) {
        if (empty($paymentData['order_id'])) {
            throw new Exception('Order ID is required for payment processing.');
        }
        
        if (empty($paymentData['amount']) || $paymentData['amount'] <= 0) {
            throw new Exception('Valid payment amount is required.');
        }
        
        $method = $paymentData['method'] ?? 'stub';
        $validation = $this->validatePaymentMethod($method);
        
        if (!$validation['valid']) {
            throw new Exception($validation['message']);
        }
    }
    
    /**
     * Generate transaction ID
     */
    private function generateTransactionId() {
        return 'TXN-' . strtoupper(uniqid()) . '-' . time();
    }
    
    /**
     * Save payment record to database
     */
    private function savePaymentRecord($paymentData) {
        $sql = "INSERT INTO payments (order_id, provider, amount, status, transaction_id) VALUES (?, ?, ?, ?, ?)";
        
        return $this->db->insert($sql, [
            $paymentData['order_id'],
            $paymentData['provider'],
            $paymentData['amount'],
            $paymentData['status'],
            $paymentData['transaction_id']
        ]);
    }
    
    /**
     * Get random error message for failed payments
     */
    private function getRandomErrorMessage() {
        $errorMessages = [
            'Insufficient funds',
            'Card declined by issuer',
            'Invalid card number',
            'Card expired',
            'Transaction limit exceeded',
            'Suspected fraudulent activity',
            'Network timeout',
            'Processing error occurred'
        ];
        
        return $errorMessages[array_rand($errorMessages)];
    }
    
    /**
     * Simulate real payment gateway integration
     * This method shows how to structure actual payment gateway calls
     */
    public function integrateRealPaymentGateway($gatewayType, $credentials) {
        // Example structure for real payment gateway integration
        
        switch ($gatewayType) {
            case 'stripe':
                // Example Stripe integration structure
                /*
                \Stripe\Stripe::setApiKey($credentials['secret_key']);
                
                $charge = \Stripe\Charge::create([
                    'amount' => $amount * 100, // Stripe uses cents
                    'currency' => 'usd',
                    'source' => $paymentData['token'],
                    'description' => "Order #{$orderId}"
                ]);
                */
                break;
                
            case 'paypal':
                // Example PayPal integration structure
                /*
                $paypal = new \PayPal\Rest\ApiContext(
                    new \PayPal\Auth\OAuthTokenCredential(
                        $credentials['client_id'],
                        $credentials['client_secret']
                    )
                );
                */
                break;
                
            default:
                throw new Exception('Unsupported payment gateway');
        }
        
        // Return stub response for now
        return [
            'success' => false,
            'message' => 'Real payment gateway integration not implemented. Using stub mode.'
        ];
    }
}
?>