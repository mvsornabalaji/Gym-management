<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../user/login.php');
    exit();
}

$pdo = getDBConnection();

// Get monthly revenue data
$monthly_revenue = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        SUM(total_price) as revenue,
        COUNT(*) as bookings
    FROM bookings 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
")->fetchAll();

// Get package popularity
$package_stats = $pdo->query("
    SELECT 
        p.name,
        COUNT(b.id) as bookings,
        SUM(b.total_price) as revenue
    FROM packages p
    LEFT JOIN bookings b ON p.id = b.package_id
    GROUP BY p.id, p.name
    ORDER BY bookings DESC
")->fetchAll();

// Get payment status distribution
$payment_stats = $pdo->query("
    SELECT 
        payment_status,
        COUNT(*) as count,
        SUM(total_price) as total_amount
    FROM bookings
    GROUP BY payment_status
")->fetchAll();

// Get recent activity
$recent_activity = $pdo->query("
    SELECT 
        'booking' as type,
        CONCAT('New booking by ', u.name, ' for ', p.name) as description,
        b.created_at as activity_date
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN packages p ON b.package_id = p.id
    WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY b.created_at DESC
    LIMIT 10
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .chart-container {
            position: relative;
            height: 400px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Reports & Analytics
                </h2>
                <a href="dashboard.php" class="btn btn-custom">
                    <i class="fas fa-arrow-left me-2"></i>
                    Back to Dashboard
                </a>
            </div>

            <div class="row">
                <!-- Monthly Revenue Chart -->
                <div class="col-md-8">
                    <div class="report-card">
                        <h4 class="mb-3">
                            <i class="fas fa-chart-line me-2"></i>
                            Monthly Revenue Trend
                        </h4>
                        <div class="chart-container">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Payment Status Distribution -->
                <div class="col-md-4">
                    <div class="report-card">
                        <h4 class="mb-3">
                            <i class="fas fa-chart-pie me-2"></i>
                            Payment Status
                        </h4>
                        <div class="chart-container">
                            <canvas id="paymentChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Package Popularity -->
                <div class="col-md-6">
                    <div class="report-card">
                        <h4 class="mb-3">
                            <i class="fas fa-trophy me-2"></i>
                            Package Popularity
                        </h4>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Package</th>
                                        <th>Bookings</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($package_stats as $stat): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($stat['name']); ?></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo $stat['bookings']; ?>
                                            </span>
                                        </td>
                                        <td>₹<?php echo number_format($stat['revenue'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="col-md-6">
                    <div class="report-card">
                        <h4 class="mb-3">
                            <i class="fas fa-clock me-2"></i>
                            Recent Activity (Last 7 Days)
                        </h4>
                        <div class="activity-list">
                            <?php if (empty($recent_activity)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-calendar-times fa-3x mb-3"></i>
                                <p>No recent activity</p>
                            </div>
                            <?php else: ?>
                            <?php foreach ($recent_activity as $activity): ?>
                            <div class="d-flex align-items-center mb-3 p-3 bg-light rounded">
                                <div class="me-3">
                                    <i class="fas fa-calendar-check text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <p class="mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y H:i', strtotime($activity['activity_date'])); ?>
                                    </small>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="report-card">
                <h4 class="mb-3">
                    <i class="fas fa-calculator me-2"></i>
                    Payment Summary
                </h4>
                <div class="row">
                    <?php foreach ($payment_stats as $stat): ?>
                    <div class="col-md-4">
                        <div class="text-center p-3 bg-light rounded">
                            <h3 class="mb-1"><?php echo $stat['count']; ?></h3>
                            <p class="mb-1"><?php echo ucfirst($stat['payment_status']); ?> Payments</p>
                            <small class="text-muted">₹<?php echo number_format($stat['total_amount'], 2); ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Monthly Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_reverse(array_column($monthly_revenue, 'month'))); ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?php echo json_encode(array_reverse(array_column($monthly_revenue, 'revenue'))); ?>,
                    borderColor: 'rgb(52, 152, 219)',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: ₹' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Payment Status Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        const paymentChart = new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_map('ucfirst', array_column($payment_stats, 'payment_status'))); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($payment_stats, 'count')); ?>,
                    backgroundColor: [
                        'rgba(46, 204, 113, 0.8)',
                        'rgba(243, 156, 18, 0.8)',
                        'rgba(231, 76, 60, 0.8)'
                    ],
                    borderColor: [
                        'rgba(46, 204, 113, 1)',
                        'rgba(243, 156, 18, 1)',
                        'rgba(231, 76, 60, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>