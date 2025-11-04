<?php
session_start();
require_once '../config/database.php';

// Get all active packages
$pdo = getDBConnection();
$stmt = $pdo->query("
    SELECT p.*, c.name as category_name, pt.name as package_type_name 
    FROM packages p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN package_types pt ON p.package_type_id = pt.id 
    WHERE p.status = 'active' 
    ORDER BY p.price ASC
");
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body{
            background-image: url('/uploads/adminpho.jpg');
        }
        .container{
            color: white;
        }
        .lead{
            color: white;
            
        }
        
        
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 100px 0;
        }
        .package-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .package-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(10, 10, 10, 0.1);
        }
        .package-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px 15px 0 0;
        }
        .price {
            font-size: 2.5rem;
            font-weight: bold;
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .feature-list li:before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            margin-right: 10px;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-dumbbell me-2"></i>FitLife Gym
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="workout_schedule.php">Schedule</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="payment_methods.php">Payment Methods</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="feedback.php">My Feedback</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="view_all_feedback.php">Community</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Register</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-4">Transform Your Life with FitLife Gym</h1>
            <p class="lead mb-5">Choose the perfect fitness package that fits your goals and lifestyle</p>
            <a href="#packages" class="btn btn-light btn-lg">View Packages</a>
        </div>
    </section>

    <!-- Packages Section -->
    <section id="packages" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Our Fitness Packages</h2>
                
                <p class="lead">Select the perfect plan for your fitness journey</p>
            </div>
        
            
            <div class="row g-4">
                <?php foreach ($packages as $package): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card package-card h-100">
                        <div class="package-header text-center">
                            <h3 class="mb-3"><?php echo htmlspecialchars($package['name']); ?></h3>
                            <div class="price mb-2">RS.<?php echo number_format($package['price']); ?></div>
                            <div class="duration"><?php echo htmlspecialchars($package['duration']); ?></div>
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-4"><?php echo htmlspecialchars($package['description']); ?></p>
                            
                            <ul class="feature-list mb-4">
                                <?php 
                                $features = explode(',', $package['features']);
                                foreach ($features as $feature): 
                                ?>
                                <li><?php echo htmlspecialchars(trim($feature)); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <div class="d-grid">
                                <a href="booking.php?package_id=<?php echo $package['id']; ?>"
                                   class="btn btn-primary btn-lg">
                                    <i class="fas fa-calendar-check me-2"></i>Book Now
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; 2025 FitLife Gym. All rights reserved.</p>
        </div>
    </footer>

    <?php if (isset($_SESSION['user_id'])): ?>
        <?php include '../includes/feedback_widget.php'; ?>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
