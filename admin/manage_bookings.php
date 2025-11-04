<?php
require_once '../config/database.php';
session_start();
// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../user/login.php');
    exit();
}

$pdo = getDBConnection();

// Get all bookings with user and package details
$stmt = $pdo->query("
    SELECT b.*, u.name as user_name, u.email, p.name as package_name, p.price 
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN packages p ON b.package_id = p.id 
    ORDER BY b.created_at DESC
");
$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin Panel</title>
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
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-calendar-check me-2"></i>
                    Manage Bookings
                </h2>
                <a href="dashboard.php" class="btn btn-custom">
                    <i class="fas fa-arrow-left me-2"></i>
                    Back to Dashboard
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Member</th>
                            <th>Package</th>
                            <th>Price</th>
                            <th>Payment Status</th>
                            <th>Booking Status</th>
                            <th>Booking Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>#<?php echo $booking['id']; ?></td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($booking['email']); ?></small>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($booking['package_name']); ?></td>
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
                            <td>
                                <a href="booking_details.php?id=<?php echo $booking['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>