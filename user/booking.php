<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$package_id = isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0;
$error = '';
$success = '';

// Get package details
$pdo = getDBConnection();
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, pt.name as package_type_name 
    FROM packages p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN package_types pt ON p.package_type_id = pt.id 
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->execute([$package_id]);
$package = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$package) {
    header('Location: index.php');
    exit();
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $booking_date = $_POST['booking_date'];
    $payment_type = $_POST['payment_type'];
    
    if (empty($booking_date)) {
        $error = 'Please select a booking date';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Create booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings (user_id, package_id, total_price, payment_status, booking_date) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $payment_status = ($payment_type == 'full') ? 'full' : 'partial';
            $stmt->execute([$_SESSION['user_id'], $package_id, $package['price'], $payment_status, $booking_date]);
            
            $booking_id = $pdo->lastInsertId();
            
            // Create payment record
            $payment_amount = ($payment_type == 'full') ? $package['price'] : ($package['price'] * 0.5);
            $stmt = $pdo->prepare("
                INSERT INTO payments (booking_id, amount, payment_type) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$booking_id, $payment_amount, $payment_type]);
            
            $pdo->commit();
            $success = 'Booking successful! Your booking has been confirmed.';
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Booking failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Package - Gym Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Modern CSS Variables for consistent theming */
        :root {
            --booking-color: #4f46e5;
            --booking-color-light: #6366f1;
            --booking-color-dark: #3730a3;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            --border-radius: 12px;
            --border-radius-lg: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            background: linear-gradient(135deg, var(--gray-50) 0%, #4e5f98ff 100%);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            color: var(--gray-800);
        }

        .container {
            max-width: 16 00px;
        }

        .booking-container {
            background:white ;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            border: 1px solid var(--gray-200);
            transition: var(--transition);
            width: 100%;
        }

        .booking-container:hover {
            box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.25);
            transform: translateY(-2px);
        }

        .booking-header {
            background: linear-gradient(135deg, var(--booking-color) 0%, var(--booking-color-light) 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .booking-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="60" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="40" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }

        .booking-header h2 {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }

        .booking-header p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
        }

        .booking-form {
            padding: 2rem;
        }

        .package-details {
            background: var(--gray-50);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-200);
            position: relative;
        }

        .package-details h4 {
            color: var(--booking-color);
            margin-bottom: 1rem;
            font-weight: 600;
            font-size: 1.5rem;
        }

        .package-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .package-info p {
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .package-info strong {
            color: var(--gray-700);
            font-weight: 600;
        }

        .price-highlight {
            color: var(--booking-color);
            font-weight: 700;
            font-size: 1.2rem;
        }

        .features-section {
            background: white;
            border: 1px solid var(--gray-200);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .features-section h6 {
            color: var(--booking-color);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .features-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.5rem;
        }

        .features-list li {
            padding: 0.5rem 0;
            position: relative;
            padding-left: 1.5rem;
            font-size: 0.9rem;
            color: var(--gray-600);
        }

        .features-list li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--success-color);
            font-weight: bold;
        }

        .form-label {
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label i {
            color: var(--booking-color);
            width: 16px;
        }

        .form-control, .form-select {
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--booking-color);
            box-shadow: 0 0 0 3px rgb(79 70 229 / 0.1);
            outline: none;
        }

        .form-control.is-valid, .form-select.is-valid {
            border-color: var(--success-color);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2310b981' d='m2.3 6.73.94-.94 2.94 2.94L8.5 6.4l.94.94L6.5 10.27z'/%3e%3c/svg%3e");
        }

        .form-control.is-invalid, .form-select.is-invalid {
            border-color: var(--danger-color);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23ef4444'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath d='m5.5 5.5 1 1m0-1-1 1'/%3e%3c/svg%3e");
        }

        .info-text {
            font-size: 0.85rem;
            color: var(--gray-600);
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-text i {
            color: var(--booking-color);
            opacity: 0.7;
        }

        .payment-summary {
            background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin: 2rem 0;
            opacity: 0;
            transform: translateY(10px);
            transition: var(--transition);
        }

        .payment-summary.show {
            opacity: 1;
            transform: translateY(0);
        }

        .payment-summary h6 {
            color: var(--booking-color);
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--gray-200);
            font-size: 0.95rem;
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-row.total {
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--booking-color);
            border-top: 2px solid var(--gray-300);
            margin-top: 0.5rem;
            padding-top: 1rem;
        }

        .btn {
            border-radius: var(--border-radius);
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--booking-color) 0%, var(--booking-color-light) 100%);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--booking-color-dark) 0%, var(--booking-color) 100%);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-primary.loading {
            background: var(--gray-400);
            cursor: not-allowed;
            transform: none;
        }

        .btn-outline-secondary {
            border: 2px solid var(--gray-300);
            color: var(--gray-600);
            background: white;
        }

        .btn-outline-secondary:hover {
            background: var(--gray-50);
            border-color: var(--gray-400);
            color: var(--gray-700);
            transform: translateY(-1px);
        }

        .btn-lg {
            padding: 1rem 2rem;
            font-size: 1.1rem;
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .alert-danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert-success {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-warning {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            color: var(--warning-color);
            border-left: 4px solid var(--warning-color);
        }

        .form-check-input:checked {
            background-color: var(--booking-color);
            border-color: var(--booking-color);
        }

        .form-check-input:focus {
            box-shadow: 0 0 0 3px rgb(79 70 229 / 0.1);
        }

        .text-decoration-none {
            color: var(--booking-color);
            font-weight: 600;
        }

        .text-decoration-none:hover {
            color: var(--booking-color-dark);
            text-decoration: underline !important;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .booking-header {
                padding: 1.5rem 1rem;
            }

            .booking-header h2 {
                font-size: 1.5rem;
            }

            .booking-form {
                padding: 1.5rem;
            }

            .package-info {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }

            .features-list {
                grid-template-columns: 1fr;
            }

            .summary-row {
                font-size: 0.9rem;
            }

            .btn-lg {
                padding: 0.875rem 1.5rem;
                font-size: 1rem;
            }

            .payment-summary {
                padding: 1rem;
            }

            .package-details {
                padding: 1rem;
            }

            .features-section {
                padding: 1rem;
            }
        }

        @media (max-width: 576px) {
            .booking-header h2 {
                font-size: 1.25rem;
            }

            .booking-header p {
                font-size: 1rem;
            }

            .booking-form {
                padding: 1rem;
            }

            .package-details {
                padding: 0.75rem;
            }

            .features-section {
                padding: 0.75rem;
            }

            .payment-summary {
                padding: 0.75rem;
            }

            .btn {
                padding: 0.75rem 1rem;
            }

            .btn-lg {
                padding: 0.75rem 1.25rem;
                font-size: 0.95rem;
            }
        }

        /* Animation for form validation */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .form-control.is-invalid, .form-select.is-invalid {
            animation: shake 0.5s ease-in-out;
        }

        /* Loading animation */
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .btn.loading {
            animation: pulse 1.5s ease-in-out infinite;
        }

        /* Smooth transitions for dynamic content */
        .payment-summary, .alert {
            transition: all 0.3s ease-in-out;
        }

        /* Enhanced focus styles for accessibility */
        .form-control:focus-visible,
        .form-select:focus-visible,
        .btn:focus-visible,
        .form-check-input:focus-visible {
            outline: 2px solid var(--booking-color);
            outline-offset: 2px;
        }

        /* Print styles */
        @media print {
            body {
                background: white;
            }
            
            .booking-container {
                box-shadow: none;
                border: 1px solid #000;
            }
            
            .btn, .alert {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="booking-container">
                    <div class="booking-header">
                        <h2><i class="fas fa-calendar-check me-2"></i>Book Package</h2>
                        <p class="mb-0">Complete your booking details</p>
                    </div>
                    
                    <div class="booking-form">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($success); ?>
                                <br><a href="../member/dashboard.php" class="alert-link">
                                    <i class="fas fa-tachometer-alt me-1"></i>View your bookings
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Package Details -->
                        <div class="package-details">
                            <h4>
                                <i class="fas fa-dumbbell me-2"></i>
                                <?php echo htmlspecialchars($package['name']); ?>
                            </h4>
                            <div class="package-info">
                                <div>
                                    <p><strong>Category:</strong> <?php echo htmlspecialchars($package['category_name']); ?></p>
                                    <p><strong>Type:</strong> <?php echo htmlspecialchars($package['package_type_name']); ?></p>
                                    <p><strong>Duration:</strong> <?php echo htmlspecialchars($package['duration']); ?></p>
                                </div>
                                <div>
                                    <p><strong>Price:</strong> <span class="price-highlight">₹<?php echo number_format($package['price'], 2); ?></span></p>
                                    <p><strong>Description:</strong> <?php echo htmlspecialchars($package['description']); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Package Features -->
                        <?php if (!empty($package['features'])): ?>
                        <div class="features-section">
                            <h6>
                                <i class="fas fa-star me-2"></i>
                                Package Features
                            </h6>
                            <ul class="features-list">
                                <?php 
                                $features = explode(',', $package['features']);
                                foreach ($features as $feature): 
                                ?>
                                <li><?php echo htmlspecialchars(trim($feature)); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Booking Form -->
                        <form method="POST" action="" id="bookingForm">
                            <div class="mb-3">
                                <label for="booking_date" class="form-label">
                                    <i class="fas fa-calendar-alt"></i>Booking Date
                                </label>
                                <input type="date" class="form-control" id="booking_date" name="booking_date" 
                                       min="<?php echo date('Y-m-d'); ?>" 
                                       max="<?php echo date('Y-m-d', strtotime('+1 year')); ?>"
                                       required>
                                <div class="info-text">
                                    <i class="fas fa-info-circle"></i>
                                    Select your preferred start date for the package
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="payment_type" class="form-label">
                                    <i class="fas fa-credit-card"></i>Payment Type
                                </label>
                                <select class="form-select" id="payment_type" name="payment_type" required>
                                    <option value="">Select payment type</option>
                                    <option value="partial" data-amount="<?php echo $package['price'] * 0.5; ?>">
                                        Partial Payment (50% - ₹<?php echo number_format($package['price'] * 0.5, 2); ?>)
                                    </option>
                                    <option value="full" data-amount="<?php echo $package['price']; ?>">
                                        Full Payment (₹<?php echo number_format($package['price'], 2); ?>)
                                    </option>
                                </select>
                                <div class="info-text">
                                    <i class="fas fa-info-circle"></i>
                                    Choose partial payment to pay 50% now and 50% later
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">
                                    <i class="fas fa-wallet"></i>Payment Method
                                </label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="">Select payment method</option>
                                    <?php
                                    // Get available payment methods
                                    $stmt = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY name");
                                    $payment_methods = $stmt->fetchAll();
                                    foreach ($payment_methods as $method):
                                    ?>
                                    <option value="<?php echo $method['id']; ?>" data-fee="<?php echo isset($method['processing_fee']) ? $method['processing_fee'] : 0; ?>">
                                        <?php echo htmlspecialchars($method['name']); ?>
                                        <?php if (isset($method['processing_fee']) && $method['processing_fee'] > 0): ?>
                                        (+₹<?php echo number_format($method['processing_fee'], 2); ?> fee)
                                        <?php endif; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="info-text">
                                    <i class="fas fa-shield-alt"></i>
                                    All payments are secure and encrypted
                                </div>
                            </div>
                            
                            <!-- Payment Summary -->
                            <div class="payment-summary" id="paymentSummary">
                                <h6>
                                    <i class="fas fa-calculator me-2"></i>
                                    Payment Summary
                                </h6>
                                <div class="summary-row">
                                    <span>Package Price:</span>
                                    <span id="packagePrice">₹<?php echo number_format($package['price'], 2); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Payment Amount:</span>
                                    <span id="paymentAmount">₹0.00</span>
                                </div>
                                <div class="summary-row">
                                    <span>Processing Fee:</span>
                                    <span id="processingFee">₹0.00</span>
                                </div>
                                <div class="summary-row total">
                                    <span>Total to Pay Now:</span>
                                    <span id="totalAmount">₹0.00</span>
                                </div>
                                <div class="summary-row" id="remainingRow" style="display: none;">
                                    <span>Remaining Balance:</span>
                                    <span id="remainingAmount">₹0.00</span>
                                </div>
                            </div>
                            
                            <!-- Terms and Conditions -->
                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> 
                                        and understand the <a href="#" class="text-decoration-none">Cancellation Policy</a>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg" id="bookingBtn">
                                    <i class="fas fa-calendar-check me-2"></i>Confirm Booking
                                </button>
                                <a href="index.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Packages
                                </a>
                            </div>
                        </form>
                        
                        <!-- Additional Information -->
                        <div class="mt-4 p-3 bg-light rounded" style="border-left: 4px solid var(--booking-color);">
                            <h6 class="mb-2 text-muted">
                                <i class="fas fa-lightbulb me-2"></i>Booking Information
                            </h6>
                            <div class="row">
                                <div class="col-6">
                                    <small class="text-muted d-block">✓ Instant confirmation</small>
                                    <small class="text-muted d-block">✓ Flexible payment options</small>
                                    <small class="text-muted d-block">✓ 24/7 customer support</small>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">✓ Secure payment processing</small>
                                    <small class="text-muted d-block">✓ Email confirmation</small>
                                    <small class="text-muted d-block">✓ Easy cancellation policy</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const paymentTypeSelect = document.getElementById('payment_type');
            const paymentMethodSelect = document.getElementById('payment_method');
            const paymentSummary = document.getElementById('paymentSummary');
            const packagePrice = <?php echo $package['price']; ?>;
            
            function updatePaymentSummary() {
                const paymentType = paymentTypeSelect.value;
                const paymentMethodOption = paymentMethodSelect.options[paymentMethodSelect.selectedIndex];
                const processingFee = paymentMethodOption ? parseFloat(paymentMethodOption.dataset.fee || 0) : 0;
                
                let paymentAmount = 0;
                let remainingAmount = 0;
                
                if (paymentType === 'partial') {
                    paymentAmount = packagePrice * 0.5;
                    remainingAmount = packagePrice * 0.5;
                } else if (paymentType === 'full') {
                    paymentAmount = packagePrice;
                    remainingAmount = 0;
                }
                
                const totalAmount = paymentAmount + processingFee;
                
                // Update display
                if (document.getElementById('paymentAmount')) {
                    document.getElementById('paymentAmount').textContent = '₹' + paymentAmount.toFixed(2);
                    document.getElementById('processingFee').textContent = '₹' + processingFee.toFixed(2);
                    document.getElementById('totalAmount').textContent = '₹' + totalAmount.toFixed(2);
                    document.getElementById('remainingAmount').textContent = '₹' + remainingAmount.toFixed(2);
                    
                    // Show/hide remaining amount row
                    const remainingRow = document.getElementById('remainingRow');
                    if (paymentType === 'partial' && remainingAmount > 0) {
                        remainingRow.style.display = 'flex';
                    } else {
                        remainingRow.style.display = 'none';
                    }
                    
                    // Show payment summary if both fields are selected
                    if (paymentType && paymentMethodSelect.value) {
                        paymentSummary.style.display = 'block';
                        paymentSummary.classList.add('show');
                    } else {
                        paymentSummary.style.display = 'none';
                        paymentSummary.classList.remove('show');
                    }
                }
            }
            
            // Event listeners
            paymentTypeSelect.addEventListener('change', updatePaymentSummary);
            paymentMethodSelect.addEventListener('change', updatePaymentSummary);
            
            // Form validation
            const bookingForm = document.querySelector('form');
            const bookingBtn = document.querySelector('.btn-primary');
            
            if (bookingForm) {
                bookingForm.addEventListener('submit', function(e) {
                    const bookingDate = document.getElementById('booking_date').value;
                    const today = new Date().toISOString().split('T')[0];
                    
                    if (bookingDate < today) {
                        e.preventDefault();
                        alert('Please select a future date for your booking.');
                        return false;
                    }
                    
                    // Show loading state
                    if (bookingBtn) {
                        bookingBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
                        bookingBtn.disabled = true;
                        bookingBtn.classList.add('loading');
                    }
                });
            }
            
            // Date input enhancement
            const dateInput = document.getElementById('booking_date');
            if (dateInput) {
                dateInput.addEventListener('change', function() {
                    const selectedDate = new Date(this.value);
                    const dayOfWeek = selectedDate.getDay();
                    
                    // Remove existing warning
                    const existingWarning = dateInput.parentNode.querySelector('.alert-warning');
                    if (existingWarning) {
                        existingWarning.remove();
                    }
                    
                    // Show warning for weekends
                    if (dayOfWeek === 0 || dayOfWeek === 6) {
                        const warningDiv = document.createElement('div');
                        warningDiv.className = 'alert alert-warning mt-2';
                        warningDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Note: You selected a weekend date. Please confirm gym availability.';
                        dateInput.parentNode.appendChild(warningDiv);
                    }
                    
                    // Add visual feedback for valid date
                    if (this.value) {
                        this.classList.add('is-valid');
                        this.classList.remove('is-invalid');
                    }
                });
            }
            
            // Real-time form validation
            const requiredFields = document.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                field.addEventListener('blur', function() {
                    if (this.value.trim()) {
                        this.classList.add('is-valid');
                        this.classList.remove('is-invalid');
                    } else {
                        this.classList.add('is-invalid');
                        this.classList.remove('is-valid');
                    }
                });
                
                field.addEventListener('input', function() {
                    if (this.classList.contains('is-invalid') && this.value.trim()) {
                        this.classList.remove('is-invalid');
                        this.classList.add('is-valid');
                    }
                });
            });
            
            // Initialize payment summary (hidden by default)
            if (paymentSummary) {
                paymentSummary.style.display = 'none';
            }
            
            // Smooth scroll to form errors
            const errorAlert = document.querySelector('.alert-danger');
            if (errorAlert) {
                errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            // Auto-focus first empty required field
            const firstEmptyField = Array.from(requiredFields).find(field => !field.value.trim());
            if (firstEmptyField && !document.querySelector('.alert-success')) {
                setTimeout(() => firstEmptyField.focus(), 100);
            }
        });
        
        // Prevent double submission
        let isSubmitting = false;
        document.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }
            isSubmitting = true;
        });
    </script>
</body>
</html>
