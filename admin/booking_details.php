<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../user/login.php');
    exit();
}

$pdo = getDBConnection();
$booking_id = $_GET['id'] ?? 0;

// Handle payment addition
if ($_POST['action'] ?? '' === 'add_payment') {
    $amount = $_POST['amount'];
    $payment_type = $_POST['payment_type'];
    
    // Insert payment
    $stmt = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_type) VALUES (?, ?, ?)");
    $stmt->execute([$booking_id, $amount, $payment_type]);
    
    // Update booking payment status
    $stmt = $pdo->prepare("
        SELECT SUM(amount) as total_paid, b.total_price 
        FROM payments p 
        JOIN bookings b ON p.booking_id = b.id 
        WHERE p.booking_id = ?
    ");
    $stmt->execute([$booking_id]);
    $payment_info = $stmt->fetch();
    
    $new_status = 'pending';
    if ($payment_info['total_paid'] >= $payment_info['total_price']) {
        $new_status = 'full';
    } elseif ($payment_info['total_paid'] > 0) {
        $new_status = 'partial';
    }
    
    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
    $stmt->execute([$new_status, $booking_id]);
    
    header("Location: booking_details.php?id=$booking_id&success=1");
    exit();
}

// Handle status update
if ($_POST['action'] ?? '' === 'update_status') {
    $new_status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $booking_id]);
    
    header("Location: booking_details.php?id=$booking_id&success=1");
    exit();
}

// Get booking details
$stmt = $pdo->prepare("
    SELECT b.*, u.name as user_name, u.email, u.phone, u.address,
           p.name as package_name, p.price, p.description, p.features,
           c.name as category_name, pt.name as package_type_name
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN packages p ON b.package_id = p.id
    JOIN categories c ON p.category_id = c.id
    JOIN package_types pt ON p.package_type_id = pt.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboard.php');
    exit();
}

// Get payment history
$stmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY payment_date DESC");
$stmt->execute([$booking_id]);
$payments = $stmt->fetchAll();

// Calculate payment summary
$total_paid = array_sum(array_column($payments, 'amount'));
$remaining = $booking['total_price'] - $total_paid;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .main-content {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            margin: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .payment-summary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
        }
        .btn-custom {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
            color: white;
        }
        .btn-success-custom {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
        }
        .btn-warning-custom {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="main-content">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-file-invoice me-2"></i>
                    Booking Details #<?php echo $booking['id']; ?>
                </h2>
                <a href="dashboard.php" class="btn btn-custom">
                    <i class="fas fa-arrow-left me-2"></i>
                    Back to Dashboard
                </a>
            </div>

            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                Action completed successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- Member Details -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h4 class="mb-3">
                            <i class="fas fa-user me-2"></i>
                            Member Details
                        </h4>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td><?php echo htmlspecialchars($booking['email']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td><?php echo htmlspecialchars($booking['phone']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Address:</strong></td>
                                <td><?php echo htmlspecialchars($booking['address']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Package Details -->
                <div class="col-md-6">
                    <div class="info-card">
                        <h4 class="mb-3">
                            <i class="fas fa-box me-2"></i>
                            Package Details
                        </h4>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Package:</strong></td>
                                <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Category:</strong></td>
                                <td><?php echo htmlspecialchars($booking['category_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Type:</strong></td>
                                <td><?php echo htmlspecialchars($booking['package_type_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Price:</strong></td>
                                <td>₹<?php echo number_format($booking['total_price'], 2); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Features:</strong></td>
                                <td><?php echo htmlspecialchars($booking['features']); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payment Summary -->
            <div class="payment-summary">
                <h4 class="mb-3">
                    <i class="fas fa-credit-card me-2"></i>
                    Payment Summary
                </h4>
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3>₹<?php echo number_format($booking['total_price'], 2); ?></h3>
                            <p class="mb-0">Total Amount</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3>₹<?php echo number_format($total_paid, 2); ?></h3>
                            <p class="mb-0">Amount Paid</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h3>₹<?php echo number_format($remaining, 2); ?></h3>
                            <p class="mb-0">Remaining Amount</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <?php
                            $status_class = '';
                            switch($booking['payment_status']) {
                                case 'full': $status_class = 'success'; break;
                                case 'partial': $status_class = 'warning'; break;
                                case 'pending': $status_class = 'danger'; break;
                            }
                            ?>
                            <h3>
                                <span class="badge bg-<?php echo $status_class; ?>">
                                    <?php echo ucfirst($booking['payment_status']); ?>
                                </span>
                            </h3>
                            <p class="mb-0">Payment Status</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Payment History -->
                <div class="col-md-8">
                    <div class="info-card">
                        <h4 class="mb-3">
                            <i class="fas fa-history me-2"></i>
                            Payment History
                        </h4>
                        <?php if (empty($payments)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-receipt fa-3x mb-3"></i>
                            <p>No payments recorded yet</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                                        <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $payment['payment_type'] === 'full' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($payment['payment_type']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Take Action -->
                <div class="col-md-4">
                    <div class="info-card">
                        <h4 class="mb-3">
                            <i class="fas fa-cogs me-2"></i>
                            Take Action
                        </h4>
                        
                        <!-- Add Payment Form -->
                        <?php if ($remaining > 0): ?>
                        <form method="POST" class="mb-4">
                            <input type="hidden" name="action" value="add_payment">
                            <div class="mb-3">
                                <label class="form-label">Payment Amount</label>
                                <input type="number" name="amount" class="form-control" 
                                       max="<?php echo $remaining; ?>" step="0.01" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Payment Type</label>
                                <select name="payment_type" class="form-select" required>
                                    <option value="partial">Partial Payment</option>
                                    <option value="full">Full Payment</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success-custom w-100">
                                <i class="fas fa-plus me-2"></i>
                                Add Payment
                            </button>
                        </form>
                        <?php endif; ?>

                        <!-- Update Status Form -->
                        <form method="POST">
                            <input type="hidden" name="action" value="update_status">
                            <div class="mb-3">
                                <label class="form-label">Booking Status</label>
                                <select name="status" class="form-select" required>
                                    <option value="active" <?php echo $booking['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-warning-custom w-100">
                                <i class="fas fa-edit me-2"></i>
                                Update Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>