<?php
/**
 * Payment Gateway Integration Class
 * This is a demo implementation showing how to integrate with payment gateways
 */

class PaymentGateway {
    private $gateway_config;
    
    public function __construct($gateway_type = 'razorpay') {
        $this->gateway_config = $this->getGatewayConfig($gateway_type);
    }
    
    /**
     * Get gateway configuration
     */
    private function getGatewayConfig($gateway_type) {
        $configs = [
            'razorpay' => [
                'key_id' => 'rzp_test_your_key_id',
                'key_secret' => 'your_key_secret',
                'webhook_secret' => 'your_webhook_secret',
                'api_url' => 'https://api.razorpay.com/v1/'
            ],
            'stripe' => [
                'publishable_key' => 'pk_test_your_publishable_key',
                'secret_key' => 'sk_test_your_secret_key',
                'webhook_secret' => 'whsec_your_webhook_secret',
                'api_url' => 'https://api.stripe.com/v1/'
            ],
            'paypal' => [
                'client_id' => 'your_paypal_client_id',
                'client_secret' => 'your_paypal_client_secret',
                'mode' => 'sandbox', // or 'live'
                'api_url' => 'https://api.sandbox.paypal.com/v1/'
            ]
        ];
        
        return $configs[$gateway_type] ?? $configs['razorpay'];
    }
    
    /**
     * Create payment order
     */
    public function createPaymentOrder($amount, $currency = 'INR', $order_data = []) {
        // This is a demo implementation
        // In real implementation, you would make API calls to the payment gateway
        
        $order_id = 'order_' . time() . '_' . rand(1000, 9999);
        
        return [
            'success' => true,
            'order_id' => $order_id,
            'amount' => $amount,
            'currency' => $currency,
            'key' => $this->gateway_config['key_id'] ?? 'demo_key',
            'name' => 'Gym Management System',
            'description' => $order_data['description'] ?? 'Gym Package Payment',
            'prefill' => [
                'name' => $order_data['customer_name'] ?? '',
                'email' => $order_data['customer_email'] ?? '',
                'contact' => $order_data['customer_phone'] ?? ''
            ]
        ];
    }
    
    /**
     * Verify payment signature
     */
    public function verifyPaymentSignature($payment_id, $order_id, $signature) {
        // This is a demo implementation
        // In real implementation, you would verify the signature using gateway's method
        
        // For Razorpay, you would do:
        // $expected_signature = hash_hmac('sha256', $order_id . "|" . $payment_id, $this->gateway_config['key_secret']);
        // return hash_equals($expected_signature, $signature);
        
        // For demo purposes, we'll return true
        return true;
    }
    
    /**
     * Process refund
     */
    public function processRefund($payment_id, $amount, $reason = '') {
        // This is a demo implementation
        // In real implementation, you would make API call to process refund
        
        $refund_id = 'rfnd_' . time() . '_' . rand(1000, 9999);
        
        return [
            'success' => true,
            'refund_id' => $refund_id,
            'amount' => $amount,
            'status' => 'processed',
            'reason' => $reason
        ];
    }
    
    /**
     * Get payment details
     */
    public function getPaymentDetails($payment_id) {
        // This is a demo implementation
        // In real implementation, you would fetch payment details from gateway
        
        return [
            'success' => true,
            'payment_id' => $payment_id,
            'status' => 'captured',
            'amount' => 1000,
            'currency' => 'INR',
            'method' => 'card',
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Generate payment form HTML
     */
    public function generatePaymentForm($order_data) {
        $order = $this->createPaymentOrder($order_data['amount'], 'INR', $order_data);
        
        if (!$order['success']) {
            return '<div class="alert alert-danger">Failed to create payment order</div>';
        }
        
        // Generate Razorpay payment form (demo)
        $html = '
        <div id="payment-form">
            <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
            <button id="rzp-button" class="btn btn-primary btn-lg w-100">
                <i class="fas fa-credit-card me-2"></i>
                Pay ₹' . number_format($order['amount'] / 100, 2) . '
            </button>
            
            <script>
            document.getElementById("rzp-button").onclick = function(e) {
                var options = {
                    "key": "' . $order['key'] . '",
                    "amount": ' . $order['amount'] . ',
                    "currency": "' . $order['currency'] . '",
                    "name": "' . $order['name'] . '",
                    "description": "' . $order['description'] . '",
                    "order_id": "' . $order['order_id'] . '",
                    "handler": function (response) {
                        // Handle successful payment
                        window.location.href = "payment_success.php?payment_id=" + response.razorpay_payment_id + 
                                             "&order_id=" + response.razorpay_order_id + 
                                             "&signature=" + response.razorpay_signature;
                    },
                    "prefill": {
                        "name": "' . $order['prefill']['name'] . '",
                        "email": "' . $order['prefill']['email'] . '",
                        "contact": "' . $order['prefill']['contact'] . '"
                    },
                    "theme": {
                        "color": "#4f46e5"
                    }
                };
                var rzp = new Razorpay(options);
                rzp.open();
                e.preventDefault();
            }
            </script>
        </div>';
        
        return $html;
    }
}

/**
 * Payment utility functions
 */
class PaymentUtils {
    
    /**
     * Format amount for display
     */
    public static function formatAmount($amount, $currency = 'INR') {
        $symbols = [
            'INR' => '₹',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£'
        ];
        
        $symbol = $symbols[$currency] ?? $currency;
        return $symbol . number_format($amount, 2);
    }
    
    /**
     * Convert amount to smallest currency unit (paise for INR, cents for USD)
     */
    public static function convertToSmallestUnit($amount, $currency = 'INR') {
        $multipliers = [
            'INR' => 100,
            'USD' => 100,
            'EUR' => 100,
            'GBP' => 100
        ];
        
        $multiplier = $multipliers[$currency] ?? 100;
        return intval($amount * $multiplier);
    }
    
    /**
     * Convert from smallest currency unit to main unit
     */
    public static function convertFromSmallestUnit($amount, $currency = 'INR') {
        $divisors = [
            'INR' => 100,
            'USD' => 100,
            'EUR' => 100,
            'GBP' => 100
        ];
        
        $divisor = $divisors[$currency] ?? 100;
        return floatval($amount / $divisor);
    }
    
    /**
     * Generate transaction reference
     */
    public static function generateTransactionRef($prefix = 'TXN') {
        return $prefix . '_' . date('Ymd') . '_' . time() . '_' . rand(1000, 9999);
    }
    
    /**
     * Validate payment amount
     */
    public static function validateAmount($amount, $min_amount = 1, $max_amount = 100000) {
        $amount = floatval($amount);
        return $amount >= $min_amount && $amount <= $max_amount;
    }
    
    /**
     * Log payment transaction
     */
    public static function logTransaction($transaction_data) {
        $log_file = '../logs/payment_' . date('Y-m-d') . '.log';
        $log_entry = date('Y-m-d H:i:s') . ' - ' . json_encode($transaction_data) . PHP_EOL;
        
        // Create logs directory if it doesn't exist
        $log_dir = dirname($log_file);
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Payment webhook handler
 */
class PaymentWebhookHandler {
    
    public static function handleRazorpayWebhook($payload, $signature, $webhook_secret) {
        // Verify webhook signature
        $expected_signature = hash_hmac('sha256', $payload, $webhook_secret);
        
        if (!hash_equals($expected_signature, $signature)) {
            http_response_code(400);
            return ['success' => false, 'message' => 'Invalid signature'];
        }
        
        $data = json_decode($payload, true);
        $event = $data['event'];
        
        switch ($event) {
            case 'payment.captured':
                return self::handlePaymentCaptured($data['payload']['payment']['entity']);
                
            case 'payment.failed':
                return self::handlePaymentFailed($data['payload']['payment']['entity']);
                
            case 'refund.processed':
                return self::handleRefundProcessed($data['payload']['refund']['entity']);
                
            default:
                return ['success' => true, 'message' => 'Event not handled'];
        }
    }
    
    private static function handlePaymentCaptured($payment_data) {
        // Update payment status in database
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("
                UPDATE payments 
                SET payment_status = 'completed', 
                    transaction_id = ?,
                    updated_at = NOW()
                WHERE transaction_id LIKE ?
            ");
            $stmt->execute([$payment_data['id'], '%' . $payment_data['order_id'] . '%']);
            
            PaymentUtils::logTransaction([
                'event' => 'payment.captured',
                'payment_id' => $payment_data['id'],
                'amount' => $payment_data['amount'],
                'status' => 'success'
            ]);
            
            return ['success' => true, 'message' => 'Payment captured'];
            
        } catch (Exception $e) {
            PaymentUtils::logTransaction([
                'event' => 'payment.captured',
                'payment_id' => $payment_data['id'],
                'error' => $e->getMessage(),
                'status' => 'error'
            ]);
            
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    private static function handlePaymentFailed($payment_data) {
        // Handle failed payment
        PaymentUtils::logTransaction([
            'event' => 'payment.failed',
            'payment_id' => $payment_data['id'],
            'reason' => $payment_data['error_description'] ?? 'Unknown error',
            'status' => 'failed'
        ]);
        
        return ['success' => true, 'message' => 'Payment failure handled'];
    }
    
    private static function handleRefundProcessed($refund_data) {
        // Handle refund processing
        PaymentUtils::logTransaction([
            'event' => 'refund.processed',
            'refund_id' => $refund_data['id'],
            'payment_id' => $refund_data['payment_id'],
            'amount' => $refund_data['amount'],
            'status' => 'processed'
        ]);
        
        return ['success' => true, 'message' => 'Refund processed'];
    }
}
?>