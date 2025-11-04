<?php
session_start();
require_once '../config/database.php';
require_once '../includes/payment_gateway.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$payment_id = $_GET['payment_id'] ?? '';
$order_id = $_GET['order_id'] ?? '';
$signature = $_GET['signature'] ?? '';

$pdo = getDBConnection();
$payment_details = null;
$booking_details = null;
$error_message = '';

if ($payment_id && $order_id && $signature) {
    // Verify payment signature (in real implementation)
    $gateway = new PaymentGateway();
    $is_valid = $gateway->verifyPaymentSignature($payment_id, $order_id, $signature);
    
    if ($is_valid) {
        // Get payment details from database
        $stmt = $pdo->prepare("
            SELECT p.*, b.*, pkg.name as package_name, u.name as user_name, u.email as user_email
            FROM payments p
            JOIN bookings b ON p.booking_id = b.id
            JOIN packages pkg ON b.package_id = pkg.id
            JOIN users u ON b.user_id = u.id
            WHERE p.transaction_id LIKE ? AND b.user_id = ?
            ORDER BY p.created_at DESC
            LIMIT 1
        ");
        $stmt->execute(['%' . $order_id . '%', $_SESSION['user_id']]);
        $payment_details = $stmt->fetch();
        
        if ($payment_details) {
            $booking_details = $payment_details;
        } else {
            $error_message = 'Payment record not found.';
        }
    } else {
        $error_message = 'Invalid payment signature.';
    }
} else {
    $error_message = 'Missing payment parameters.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --success-color: #10b981;
            --gray-100: #f3f4f6;
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --border-radius: 12px;
        }

        body {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .success-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 3rem;
            box-shadow: var(--shadow-lg);
            max-width: 600px;
            width: 100%;
            margin: 2rem;
            text-align: center;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--success-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            animation: pulse 2s infinite;
        }

        .success-icon i {
            color: white;
            font-size: 2rem;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .payment-details {
            background: var(--gray-100);
            border-radius: var(--border-radius);
            padding: 2rem;
            margin: 2rem 0;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, #6366f1 100%);
            border: none;
            border-radius: var(--border-radius);
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.4);
        }

        .error-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 3rem;
            box-shadow: var(--shadow-lg);
            max-width: 500px;
            width: 100%;
            margin: 2rem;
            text-align: center;
        }

        .error-icon {
            width: 80px;
            height: 80px;
            background: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
        }

        .error-icon i {
            color: white;
            font-size: 2rem;
        }
    </style>
</head>
<body>
    <?php if ($payment_details && !$error_message): ?>
    <!-- Success Page -->
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1 class="text-success mb-3">Payment Successful!</h1>
        <p class="lead text-muted mb-4">
            Thank you for your payment. Your booking has been confirmed.
        </p>
        
        <div class="payment-details">
            <h5 class="mb-3">
                <i class="fas fa-receipt me-2"></i>
                Payment Details
            </h5>
            
            <div class="detail-row">
                <span class="text-muted">Transaction ID:</span>
                <span class="fw-bold"><?php echo htmlspecialchars($payment_id); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="text-muted">Order ID:</span>
                <span class="fw-bold"><?php echo htmlspecialchars($order_id); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="text-muted">Package:</span>
                <span class="fw-bold"><?php echo htmlspecialchars($booking_details['package_name']); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="text-muted">Booking ID:</span>
                <span class="fw-bold">#<?php echo $booking_details['booking_id']; ?></span>
            </div>
            
            <div class="detail-row">
                <span class="text-muted">Amount Paid:</span>
                <span class="fw-bold text-success">₹<?php echo number_format($payment_details['amount'], 2); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="text-muted">Payment Date:</span>
                <span class="fw-bold"><?php echo date('M d, Y H:i', strtotime($payment_details['payment_date'])); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="text-muted">Payment Status:</span>
                <span class="badge bg-success">Completed</span>
            </div>
        </div>
        
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            <strong>What's Next?</strong><br>
            You will receive a confirmation email shortly. You can also view your booking details in your dashboard.
        </div>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
            <a href="../member/dashboard.php" class="btn btn-primary me-md-2">
                <i class="fas fa-tachometer-alt me-2"></i>
                Go to Dashboard
            </a>
            <a href="index.php" class="btn btn-outline-primary">
                <i class="fas fa-dumbbell me-2"></i>
                Browse More Packages
            </a>
        </div>
        
        <div class="mt-4">
            <small class="text-muted">
                Need help? Contact us at 
                <a href="mailto:support@gym.com" class="text-decoration-none">support@gym.com</a>
                or call <a href="tel:+1234567890" class="text-decoration-none">+1 (234) 567-890</a>
            </small>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Error Page -->
    <div class="error-container">
        <div class="error-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        
        <h1 class="text-danger mb-3">Payment Error</h1>
        <p class="lead text-muted mb-4">
            <?php echo htmlspecialchars($error_message ?: 'There was an issue processing your payment.'); ?>
        </p>
        
        <div class="alert alert-warning">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Don't worry!</strong><br>
            If money was deducted from your account, it will be refunded within 5-7 business days.
        </div>
        
        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
            <a href="payment_methods.php" class="btn btn-primary me-md-2">
                <i class="fas fa-credit-card me-2"></i>
                Try Again
            </a>
            <a href="../member/dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-home me-2"></i>
                Go to Dashboard
            </a>
        </div>
        
        <div class="mt-4">
            <small class="text-muted">
                Need help? Contact us at 
                <a href="mailto:support@gym.com" class="text-decoration-none">support@gym.com</a>
                or call <a href="tel:+1234567890" class="text-decoration-none">+1 (234) 567-890</a>
            </small>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-redirect to dashboard after 10 seconds on success
        <?php if ($payment_details && !$error_message): ?>
        setTimeout(function() {
            if (confirm('Redirecting to dashboard in 5 seconds. Click OK to go now or Cancel to stay.')) {
                window.location.href = '../member/dashboard.php';
            }
        }, 5000);
        <?php endif; ?>
        
        // Print receipt functionality
        function printReceipt() {
            window.print();
        }
        
        // Add print button if payment was successful
        <?php if ($payment_details && !$error_message): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const buttonContainer = document.querySelector('.d-grid');
            const printButton = document.createElement('button');
            printButton.className = 'btn btn-outline-secondary mt-2';
            printButton.innerHTML = '<i class="fas fa-print me-2"></i>Print Receipt';
            printButton.onclick = printReceipt;
            buttonContainer.appendChild(printButton);
        });
        <?php endif; ?>
    </script>
</body>
</html>