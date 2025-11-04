<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit();
}

$pdo = getDBConnection();

// Get feedback statistics
$stats_query = "SELECT 
    COUNT(*) as total_feedback,
    AVG(rating) as avg_rating,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
    SUM(CASE WHEN feedback_type = 'complaint' THEN 1 ELSE 0 END) as complaint_count,
    SUM(CASE WHEN feedback_type = 'suggestion' THEN 1 ELSE 0 END) as suggestion_count,
    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as last_30_days
    FROM user_feedback";
$stats = $pdo->query($stats_query)->fetch(PDO::FETCH_ASSOC);

// Get feedback by type
$type_stats = $pdo->query("
    SELECT feedback_type, COUNT(*) as count, AVG(rating) as avg_rating
    FROM user_feedback 
    WHERE rating IS NOT NULL
    GROUP BY feedback_type
    ORDER BY count DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get monthly feedback trend
$monthly_trend = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count,
        AVG(rating) as avg_rating
    FROM user_feedback 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
")->fetchAll(PDO::FETCH_ASSOC);

// Get top users by feedback count
$top_users = $pdo->query("
    SELECT u.name, u.email, COUNT(uf.id) as feedback_count, AVG(uf.rating) as avg_rating
    FROM users u
    JOIN user_feedback uf ON u.id = uf.user_id
    GROUP BY u.id
    ORDER BY feedback_count DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Reports - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-dumbbell"></i> Admin Panel
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="manage_feedback.php">Manage Feedback</a>
                <a class="nav-link active" href="feedback_reports.php">Reports</a>
                <a class="nav-link" href="../login.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-chart-line"></i> Feedback Analytics & Reports</h2>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-comments fa-2x mb-2"></i>
                        <h4><?php echo $stats['total_feedback']; ?></h4>
                        <p class="mb-0">Total Feedback</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-star fa-2x mb-2"></i>
                        <h4><?php echo number_format($stats['avg_rating'], 1); ?></h4>
                        <p class="mb-0">Average Rating</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h4><?php echo $stats['pending_count']; ?></h4>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-calendar fa-2x mb-2"></i>
                        <h4><?php echo $stats['last_30_days']; ?></h4>
                        <p class="mb-0">Last 30 Days</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Feedback by Type Chart -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> Feedback by Type</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="feedbackTypeChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Monthly Trend Chart -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Monthly Feedback Trend</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="monthlyTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Feedback Type Statistics -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Feedback Type Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Count</th>
                                        <th>Avg Rating</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($type_stats as $type): ?>
                                    <tr>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $type['feedback_type'])); ?></td>
                                        <td><?php echo $type['count']; ?></td>
                                        <td>
                                            <?php if ($type['avg_rating']): ?>
                                                <?php echo number_format($type['avg_rating'], 1); ?>
                                                <i class="fas fa-star text-warning"></i>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Users by Feedback -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-users"></i> Most Active Users</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Feedback Count</th>
                                        <th>Avg Rating</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_users as $user): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo $user['feedback_count']; ?></td>
                                        <td>
                                            <?php if ($user['avg_rating']): ?>
                                                <?php echo number_format($user['avg_rating'], 1); ?>
                                                <i class="fas fa-star text-warning"></i>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Feedback by Type Chart
        const typeCtx = document.getElementById('feedbackTypeChart').getContext('2d');
        new Chart(typeCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function($t) { return '"' . ucfirst(str_replace('_', ' ', $t['feedback_type'])) . '"'; }, $type_stats)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($type_stats, 'count')); ?>],
                    backgroundColor: [
                        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', 
                        '#9966FF', '#FF9F40', '#FF6384', '#C9CBCF'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Monthly Trend Chart
        const trendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($m) { return '"' . date('M Y', strtotime($m['month'] . '-01')) . '"'; }, array_reverse($monthly_trend))); ?>],
                datasets: [{
                    label: 'Feedback Count',
                    data: [<?php echo implode(',', array_column(array_reverse($monthly_trend), 'count')); ?>],
                    borderColor: '#36A2EB',
                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>