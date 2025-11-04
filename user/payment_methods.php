<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();

// Get all active payment methods
try {
    // Try to select with processing_fee column
    $stmt = $pdo->query("SELECT *, COALESCE(processing_fee, 0) as processing_fee FROM payment_methods WHERE is_active = 1 ORDER BY name");
    $payment_methods = $stmt->fetchAll();
} catch (PDOException $e) {
    // If processing_fee column doesn't exist, select without it and add default value
    $stmt = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY name");
    $payment_methods = $stmt->fetchAll();
    // Add default processing_fee to each method
    foreach ($payment_methods as &$method) {
        $method['processing_fee'] = 0.00;
    }
}

// Get user's payment history
$stmt = $pdo->prepare("
    SELECT p.*, b.id as booking_id, pkg.name as package_name, b.total_price as booking_total,
           pm.name as payment_method_name
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    JOIN packages pkg ON b.package_id = pkg.id
    LEFT JOIN payment_methods pm ON p.payment_method_id = pm.id
    WHERE b.user_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 10
");
$stmt->execute([$_SESSION['user_id']]);
$payment_history = $stmt->fetchAll();

// Get user's pending payments
$stmt = $pdo->prepare("
    SELECT b.*, pkg.name as package_name, 
           COALESCE(SUM(p.amount), 0) as paid_amount,
           (b.total_price - COALESCE(SUM(p.amount), 0)) as remaining_amount
    FROM bookings b
    JOIN packages pkg ON b.package_id = pkg.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE b.user_id = ? AND b.payment_status IN ('pending', 'partial')
    GROUP BY b.id
    ORDER BY b.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$pending_payments = $stmt->fetchAll();

// Handle payment processing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_payment'])) {
    $booking_id = intval($_POST['booking_id']);
    $payment_method_id = intval($_POST['payment_method_id']);
    $amount = floatval($_POST['amount']);
    
    try {
        $pdo->beginTransaction();
        
        // Insert payment record
        $stmt = $pdo->prepare("
            INSERT INTO payments (booking_id, amount, payment_type, payment_method_id, transaction_id) 
            VALUES (?, ?, 'partial', ?, ?)
        ");
        $transaction_id = 'TXN_' . time() . '_' . $booking_id;
        $stmt->execute([$booking_id, $amount, $payment_method_id, $transaction_id]);
        
        // Update booking payment status
        $stmt = $pdo->prepare("
            SELECT total_price, COALESCE(SUM(p.amount), 0) as paid_amount
            FROM bookings b
            LEFT JOIN payments p ON b.id = p.booking_id
            WHERE b.id = ?
            GROUP BY b.id, b.total_price
        ");
        $stmt->execute([$booking_id]);
        $booking_info = $stmt->fetch();
        
        $new_paid_amount = $booking_info['paid_amount'] + $amount;
        $payment_status = ($new_paid_amount >= $booking_info['total_price']) ? 'full' : 'partial';
        
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
        $stmt->execute([$payment_status, $booking_id]);
        
        $pdo->commit();
        $success_message = "Payment processed successfully!";
        
        // Refresh data
        header("Location: payment_methods.php?success=1");
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error_message = "Payment processing failed. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Methods - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-light: #6366f1;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
            --border-radius: 12px;
        }

        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }

        .navbar-custom {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            margin: 1rem;
            padding: 1rem 1.5rem;
            box-shadow: var(--shadow-lg);
        }

        .navbar-brand, .nav-link {
            color: white !important;
            font-weight: 600;
        }

        .nav-link:hover {
            color: #e0e7ff !important;
        }

        .main-content {
            background: rgba(255, 255, 255, 0.98);
            border-radius: var(--border-radius);
            margin: 1rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
        }

        .payment-method-card {
            background: linear-gradient(135deg, white 0%, var(--gray-50) 100%);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .payment-method-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary-color);
            box-shadow: var(--shadow-lg);
        }

        .payment-method-card.selected {
            border-color: var(--success-color);
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        }

        .pending-payment-card {
            background: linear-gradient(135deg, var(--warning-color) 0%, #f97316 100%);
            color: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-lg);
        }

        .payment-history-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1rem;
            margin-bottom: 0.75rem;
            border-left: 4px solid var(--success-color);
            box-shadow: 0 2px 4px -1px rgb(0 0 0 / 0.1);
            transition: all 0.3s ease;
        }

        .payment-history-card:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            border: none;
            border-radius: var(--border-radius);
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.4);
        }

        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .section-header h4 {
            margin: 0;
            color: var(--gray-800);
            font-weight: 700;
        }

        .section-header i {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--gray-600);
        }

        .empty-state i {
            color: var(--gray-400);
            margin-bottom: 1rem;
        }

        .modal-content {
            border-radius: var(--border-radius);
            border: none;
        }

        .form-control, .form-select {
            border-radius: var(--border-radius);
            border: 2px solid var(--gray-200);
            padding: 0.75rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        @media (max-width: 768px) {
            .main-content {
                margin: 0.5rem;
                padding: 1rem;
            }
            
            .navbar-custom {
                margin: 0.5rem;
                padding: 0.75rem 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-credit-card me-2"></i>
                Payment Methods
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../member/dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Browse Packages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="payment_methods.php">Payment Methods</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <span class="navbar-text me-3">
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-sign-out-alt me-1"></i>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="text-center mb-5">
            <h2 class="display-4 fw-bold text-dark mb-3">
                <i class="fas fa-credit-card me-3"></i>
                Payment Methods & History
            </h2>
            <p class="lead text-muted">Manage your payments and view transaction history</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            Payment processed successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Available Payment Methods -->
            <div class="col-md-6">
                <div class="section-header">
                    <h4>
                        <i class="fas fa-wallet me-2"></i>
                        Available Payment Methods
                    </h4>
                </div>
                
                <?php if (empty($payment_methods)): ?>
                <div class="empty-state">
                    <i class="fas fa-credit-card fa-4x"></i>
                    <h5>No payment methods available</h5>
                    <p>Please contact the gym administration.</p>
                </div>
                <?php else: ?>
                <div class="row">
                    <?php foreach ($payment_methods as $method): ?>
                    <div class="col-12">
                        <div class="payment-method-card" onclick="selectPaymentMethod(<?php echo $method['id']; ?>)">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="<?php echo htmlspecialchars($method['icon']); ?> fa-2x text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($method['name']); ?></h5>
                                    <p class="text-muted mb-1"><?php echo htmlspecialchars($method['description']); ?></p>
                                    <?php if (isset($method['processing_fee']) && $method['processing_fee'] > 0): ?>
                                    <small class="text-warning">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Processing fee: ₹<?php echo number_format($method['processing_fee'], 2); ?>
                                    </small>
                                    <?php else: ?>
                                    <small class="text-success">
                                        <i class="fas fa-check-circle me-1"></i>
                                        No processing fee
                                    </small>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Pending Payments & History -->
            <div class="col-md-6">
                <!-- Pending Payments -->
                <div class="section-header">
                    <h4>
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Pending Payments
                    </h4>
                </div>
                
                <?php if (empty($pending_payments)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    Great! You have no pending payments.
                </div>
                <?php else: ?>
                <?php foreach ($pending_payments as $pending): ?>
                <div class="pending-payment-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($pending['package_name']); ?></h6>
                            <p class="mb-2 opacity-75">Booking #<?php echo $pending['id']; ?></p>
                            <div class="small">
                                <div>Total: ₹<?php echo number_format($pending['total_price'], 2); ?></div>
                                <div>Paid: ₹<?php echo number_format($pending['paid_amount'], 2); ?></div>
                                <div class="fw-bold">Remaining: ₹<?php echo number_format($pending['remaining_amount'], 2); ?></div>
                            </div>
                        </div>
                        <div>
                            <button class="btn btn-light btn-sm" onclick="makePayment(<?php echo $pending['id']; ?>, <?php echo $pending['remaining_amount']; ?>)">
                                <i class="fas fa-credit-card me-1"></i>
                                Pay Now
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>

                <!-- Payment History -->
                <div class="section-header mt-4">
                    <h4>
                        <i class="fas fa-history me-2"></i>
                        Payment History
                    </h4>
                </div>
                
                <?php if (empty($payment_history)): ?>
                <div class="empty-state">
                    <i class="fas fa-receipt fa-3x"></i>
                    <h6>No payment history</h6>
                    <p class="small">Your payment transactions will appear here.</p>
                </div>
                <?php else: ?>
                <div style="max-height: 400px; overflow-y: auto;">
                    <?php foreach ($payment_history as $payment): ?>
                    <div class="payment-history-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($payment['package_name']); ?></h6>
                                <p class="text-muted mb-1 small">
                                    Booking #<?php echo $payment['booking_id']; ?> • 
                                    <?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?>
                                </p>
                                <div class="d-flex gap-2">
                                    <span class="badge bg-<?php echo $payment['payment_type'] === 'full' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($payment['payment_type']); ?> Payment
                                    </span>
                                    <?php if ($payment['payment_method_name']): ?>
                                    <span class="badge bg-secondary">
                                        <?php echo htmlspecialchars($payment['payment_method_name']); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-success">₹<?php echo number_format($payment['amount'], 2); ?></div>
                                <small class="text-muted">Paid</small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="text-center mt-5">
            <h4 class="mb-4">Quick Actions</h4>
            <a href="index.php" class="btn btn-primary me-3">
                <i class="fas fa-plus me-2"></i>
                Book New Package
            </a>
            <a href="../member/dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-tachometer-alt me-2"></i>
                Go to Dashboard
            </a>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-credit-card me-2"></i>
                        Make Payment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="paymentForm">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> This is a demo system. In a real application, this would integrate with payment gateways like Razorpay, PayPal, or Stripe.
                        </div>
                        
                        <input type="hidden" name="process_payment" value="1">
                        <input type="hidden" id="booking_id" name="booking_id">
                        <input type="hidden" id="payment_amount" name="amount">
                        
                        <div class="mb-3">
                            <label class="form-label">Select Payment Method</label>
                            <div id="paymentMethodsList">
                                <?php foreach ($payment_methods as $method): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_method_id" 
                                           id="method_<?php echo $method['id']; ?>" value="<?php echo $method['id']; ?>">
                                    <label class="form-check-label" for="method_<?php echo $method['id']; ?>">
                                        <i class="<?php echo htmlspecialchars($method['icon']); ?> me-2"></i>
                                        <?php echo htmlspecialchars($method['name']); ?>
                                        <?php if (isset($method['processing_fee']) && $method['processing_fee'] > 0): ?>
                                        <small class="text-muted">(+₹<?php echo number_format($method['processing_fee'], 2); ?> fee)</small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Payment Amount</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" class="form-control" id="display_amount" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="processPaymentBtn">
                            <i class="fas fa-credit-card me-2"></i>
                            Process Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPaymentMethod(methodId) {
            // Remove selected class from all cards
            document.querySelectorAll('.payment-method-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            event.currentTarget.classList.add('selected');
            
            // Add visual feedback
            const icon = event.currentTarget.querySelector('.fa-chevron-right');
            if (icon) {
                icon.className = 'fas fa-check-circle text-success';
                setTimeout(() => {
                    icon.className = 'fas fa-chevron-right text-muted';
                }, 2000);
            }
        }

        function makePayment(bookingId, amount) {
            document.getElementById('booking_id').value = bookingId;
            document.getElementById('payment_amount').value = amount;
            document.getElementById('display_amount').value = amount;
            
            // Reset form
            document.querySelectorAll('input[name="payment_method_id"]').forEach(radio => {
                radio.checked = false;
            });
            
            new bootstrap.Modal(document.getElementById('paymentModal')).show();
        }

        // Form validation and submission
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const selectedMethod = document.querySelector('input[name="payment_method_id"]:checked');
            const processBtn = document.getElementById('processPaymentBtn');
            
            if (!selectedMethod) {
                e.preventDefault();
                alert('Please select a payment method');
                return;
            }
            
            // Show loading state
            processBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            processBtn.disabled = true;
        });

        // Auto-dismiss alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>