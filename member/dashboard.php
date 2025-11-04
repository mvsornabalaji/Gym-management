<?php
require_once '../config/database.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !=='member') {
    header('Location: ../user/login.php');
    exit();
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user's bookings
$stmt = $pdo->prepare("
    SELECT b.*, p.name as package_name, p.price, p.duration,
           c.name as category_name, pt.name as package_type_name
    FROM bookings b
    JOIN packages p ON b.package_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN package_types pt ON p.package_type_id = pt.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

// Get user statistics
$stats = [];
$stmt = $pdo->prepare("SELECT COUNT(*) as total_bookings FROM bookings WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_bookings'] = $stmt->fetch()['total_bookings'];

$stmt = $pdo->prepare("SELECT SUM(total_price) as total_spent FROM bookings WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['total_spent'] = $stmt->fetch()['total_spent'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as active_bookings FROM bookings WHERE user_id = ? AND status = 'active'");
$stmt->execute([$user_id]);
$stats['active_bookings'] = $stmt->fetch()['active_bookings'];

$stmt = $pdo->prepare("SELECT COUNT(*) as pending_payments FROM bookings WHERE user_id = ? AND payment_status IN ('pending', 'partial')");
$stmt->execute([$user_id]);
$stats['pending_payments'] = $stmt->fetch()['pending_payments'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard - Gym Management</title>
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
        .stat-card {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.success {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        .stat-card.warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.3);
        }
        .stat-card.danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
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
        .navbar-custom {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            margin: 20px;
            padding: 10px 20px;
        }
        .navbar-brand, .nav-link {
            color: white !important;
            font-weight: 600;
        }
        .nav-link:hover {
            color: #3498db !important;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-user me-2"></i>
                Member Dashboard
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../user/index.php">Browse Packages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../user/payment_methods.php">Payment Methods</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">My Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../user/workout_schedule.php">Workout Schedule</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <span class="navbar-text me-3">
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </span>
                    <a href="../user/logout.php" class="btn btn-outline-light btn-sm">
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
                <i class="fas fa-tachometer-alt me-3"></i>
                Your Fitness Dashboard
            </h2>
            <p class="lead text-muted">Track your fitness journey and manage your bookings</p>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-5">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['total_bookings']; ?></h3>
                            <p class="mb-0">Total Bookings</p>
                        </div>
                        <i class="fas fa-calendar-check fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['active_bookings']; ?></h3>
                            <p class="mb-0">Active Bookings</p>
                        </div>
                        <i class="fas fa-play-circle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0"><?php echo $stats['pending_payments']; ?></h3>
                            <p class="mb-0">Pending Payments</p>
                        </div>
                        <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card danger">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0">₹<?php echo number_format($stats['total_spent']); ?></h3>
                            <p class="mb-0">Total Spent</p>
                        </div>
                        <i class="fas fa-rupee-sign fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-5">
            <div class="col-md-12">
                <div class="text-center">
                    <h4 class="mb-4">Quick Actions</h4>
                    <a href="../user/index.php" class="btn btn-custom me-3">
                        <i class="fas fa-plus me-2"></i>
                        Book New Package
                    </a>
                    <a href="../user/index.php#packages" class="btn btn-outline-primary me-2">
                        <i class="fas fa-eye me-2"></i>
                        Browse All Packages
                    </a>
                    <a href="profile.php" class="btn btn-outline-info">
                        <i class="fas fa-user me-2"></i>
                        Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Bookings History -->
        <div class="bg-white rounded-3 p-4 shadow-sm">
            <h4 class="mb-4">
                <i class="fas fa-history me-2"></i>
                Your Bookings
            </h4>
            
            <?php if (empty($bookings)): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No bookings yet</h5>
                <p class="text-muted">Start your fitness journey by booking your first package!</p>
                <a href="../user/index.php" class="btn btn-custom">
                    <i class="fas fa-plus me-2"></i>
                    Book Your First Package
                </a>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Package</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Payment Status</th>
                            <th>Booking Status</th>
                            <th>Booking Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($booking['package_name']); ?></strong>
                                <br>
                                <small class="text-muted"><?php echo htmlspecialchars($booking['duration']); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($booking['category_name']); ?></span>
                                <br>
                                <small class="text-muted"><?php echo htmlspecialchars($booking['package_type_name']); ?></small>
                            </td>
                            <td>₹<?php echo number_format($booking['total_price'], 2); ?></td>
                            <td>
                                <?php
                                $status_class = '';
                                switch($booking['payment_status']) {
                                    case 'full': $status_class = 'success'; break;
                                    case 'partial': $status_class = 'warning'; break;
                                    case 'pending': $status_class = 'danger'; break;
                                }
                                ?>
                                <span class="badge bg-<?php echo $status_class; ?>">
                                    <?php echo ucfirst($booking['payment_status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $booking_status_class = '';
                                switch($booking['status']) {
                                    case 'active': $booking_status_class = 'primary'; break;
                                    case 'completed': $booking_status_class = 'success'; break;
                                    case 'cancelled': $booking_status_class = 'secondary'; break;
                                }
                                ?>
                                <span class="badge bg-<?php echo $booking_status_class; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>