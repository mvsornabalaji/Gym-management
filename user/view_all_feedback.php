<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();
$current_user_id = $_SESSION['user_id'];

// Pagination settings
$records_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get filter parameters
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$rating_filter = isset($_GET['rating']) ? $_GET['rating'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build WHERE clause (only show resolved feedback and positive feedback for community view)
$where_conditions = ["uf.status IN ('resolved', 'closed')"]; // Only show resolved feedback
$params = [];

if ($type_filter) {
    $where_conditions[] = "uf.feedback_type = ?";
    $params[] = $type_filter;
}

if ($rating_filter) {
    $where_conditions[] = "uf.rating = ?";
    $params[] = $rating_filter;
}

if ($search) {
    $where_conditions[] = "(uf.subject LIKE ? OR uf.message LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM user_feedback uf 
                JOIN users u ON uf.user_id = u.id 
                $where_clause";
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Get feedback data with pagination
$query = "SELECT uf.id, uf.feedback_type, uf.subject, uf.message, uf.rating, 
                 uf.created_at, uf.admin_response, uf.responded_at,
                 u.name as user_name,
                 CASE WHEN uf.user_id = ? THEN 1 ELSE 0 END as is_own_feedback
          FROM user_feedback uf 
          JOIN users u ON uf.user_id = u.id 
          $where_clause 
          ORDER BY uf.created_at DESC
          LIMIT $records_per_page OFFSET $offset";

$stmt = $pdo->prepare($query);
$params_with_user = array_merge([$current_user_id], $params);
$stmt->execute($params_with_user);
$feedback_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics for community
$stats_query = "SELECT 
    COUNT(*) as total,
    AVG(CASE WHEN rating IS NOT NULL THEN rating END) as avg_rating,
    COUNT(CASE WHEN rating IS NOT NULL THEN 1 END) as rated_feedback,
    SUM(CASE WHEN feedback_type = 'suggestion' THEN 1 ELSE 0 END) as suggestions,
    SUM(CASE WHEN feedback_type = 'general' THEN 1 ELSE 0 END) as general_feedback
    FROM user_feedback uf 
    JOIN users u ON uf.user_id = u.id 
    $where_clause";
$stats_stmt = $pdo->prepare($stats_query);
$stats_stmt->execute($params);
$stats = $stats_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Feedback - Gym Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 30px;
        }
        .feedback-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }
        .feedback-card:hover {
            transform: translateY(-5px);
        }
        .feedback-card.own-feedback {
            border-left: 4px solid #007bff;
            background: linear-gradient(135deg, #f8f9ff 0%, #e3f2fd 100%);
        }
        .feedback-card.suggestion {
            border-left: 4px solid #28a745;
        }
        .feedback-card.general {
            border-left: 4px solid #17a2b8;
        }
        .feedback-card.service {
            border-left: 4px solid #ffc107;
        }
        .rating-display {
            color: #ffc107;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            text-align: center;
        }
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .user-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        .own-feedback-badge {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
        }
    </style>
</head>
<body class="bg-light">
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
                        <a class="nav-link" href="feedback.php">My Feedback</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="view_all_feedback.php">Community Feedback</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-5 fw-bold mb-3">
                <i class="fas fa-comments me-3"></i>Community Feedback
            </h1>
            <p class="lead mb-4">See what our gym community is saying and share your experience</p>
            <a href="feedback.php" class="btn btn-light btn-lg">
                <i class="fas fa-plus me-2"></i>Share Your Feedback
            </a>
        </div>
    </section>

    <div class="container">
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="fas fa-comments fa-2x text-primary mb-2"></i>
                    <h3><?php echo $stats['total']; ?></h3>
                    <p class="mb-0 text-muted">Total Feedback</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="fas fa-star fa-2x text-warning mb-2"></i>
                    <h3><?php echo $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) : 'N/A'; ?></h3>
                    <p class="mb-0 text-muted">Average Rating</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="fas fa-lightbulb fa-2x text-success mb-2"></i>
                    <h3><?php echo $stats['suggestions']; ?></h3>
                    <p class="mb-0 text-muted">Suggestions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <i class="fas fa-thumbs-up fa-2x text-info mb-2"></i>
                    <h3><?php echo $stats['rated_feedback']; ?></h3>
                    <p class="mb-0 text-muted">Rated Reviews</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Feedback Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="general" <?php echo $type_filter == 'general' ? 'selected' : ''; ?>>General</option>
                        <option value="service" <?php echo $type_filter == 'service' ? 'selected' : ''; ?>>Service</option>
                        <option value="facility" <?php echo $type_filter == 'facility' ? 'selected' : ''; ?>>Facility</option>
                        <option value="trainer" <?php echo $type_filter == 'trainer' ? 'selected' : ''; ?>>Trainer</option>
                        <option value="package" <?php echo $type_filter == 'package' ? 'selected' : ''; ?>>Package</option>
                        <option value="suggestion" <?php echo $type_filter == 'suggestion' ? 'selected' : ''; ?>>Suggestion</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Rating</label>
                    <select name="rating" class="form-select">
                        <option value="">All Ratings</option>
                        <option value="5" <?php echo $rating_filter == '5' ? 'selected' : ''; ?>>5 Stars</option>
                        <option value="4" <?php echo $rating_filter == '4' ? 'selected' : ''; ?>>4 Stars</option>
                        <option value="3" <?php echo $rating_filter == '3' ? 'selected' : ''; ?>>3 Stars</option>
                        <option value="2" <?php echo $rating_filter == '2' ? 'selected' : ''; ?>>2 Stars</option>
                        <option value="1" <?php echo $rating_filter == '1' ? 'selected' : ''; ?>>1 Star</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Search feedback..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary d-block w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Feedback List -->
        <div class="row">
            <?php if (empty($feedback_list)): ?>
                <div class="col-12">
                    <div class="card feedback-card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <h5>No feedback found</h5>
                            <p class="text-muted">No feedback matches your current filters.</p>
                            <a href="feedback.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Be the first to share feedback!
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($feedback_list as $feedback): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card feedback-card <?php echo $feedback['feedback_type']; ?> <?php echo $feedback['is_own_feedback'] ? 'own-feedback' : ''; ?>">
                            <div class="card-body">
                                <!-- Header -->
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="card-title mb-1"><?php echo htmlspecialchars($feedback['subject']); ?></h5>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="user-badge">
                                                <i class="fas fa-user me-1"></i>
                                                <?php echo $feedback['is_own_feedback'] ? 'You' : htmlspecialchars($feedback['user_name']); ?>
                                            </span>
                                            <?php if ($feedback['is_own_feedback']): ?>
                                                <span class="own-feedback-badge">Your Feedback</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-<?php 
                                            echo $feedback['feedback_type'] == 'suggestion' ? 'success' : 
                                                ($feedback['feedback_type'] == 'general' ? 'info' : 'primary'); 
                                        ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $feedback['feedback_type'])); ?>
                                        </span>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>

                                <!-- Rating -->
                                <?php if ($feedback['rating']): ?>
                                    <div class="mb-3">
                                        <div class="rating-display">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? '' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                            <span class="ms-2 text-dark">(<?php echo $feedback['rating']; ?>/5)</span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Message -->
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($feedback['message'])); ?></p>

                                <!-- Admin Response -->
                                <?php if ($feedback['admin_response']): ?>
                                    <div class="alert alert-light border-start border-4 border-primary mt-3">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-reply text-primary me-2"></i>
                                            <strong class="text-primary">Gym Management Response:</strong>
                                        </div>
                                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($feedback['admin_response'])); ?></p>
                                        <small class="text-muted">
                                            Responded on <?php echo date('M j, Y', strtotime($feedback['responded_at'])); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>

                                <!-- Actions for own feedback -->
                                <?php if ($feedback['is_own_feedback']): ?>
                                    <div class="mt-3">
                                        <a href="feedback.php" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit me-1"></i>View My Feedback
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="d-flex justify-content-center mt-4">
                <nav>
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&<?php echo http_build_query(array_filter($_GET, function($key) { return $key !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_filter($_GET, function($key) { return $key !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&<?php echo http_build_query(array_filter($_GET, function($key) { return $key !== 'page'; }, ARRAY_FILTER_USE_KEY)); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>

        <!-- Call to Action -->
        <div class="text-center mt-5 mb-5">
            <div class="card feedback-card">
                <div class="card-body py-4">
                    <h4><i class="fas fa-heart text-danger me-2"></i>Share Your Experience!</h4>
                    <p class="text-muted mb-3">Help our community by sharing your gym experience and feedback.</p>
                    <a href="feedback.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus me-2"></i>Submit Feedback
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Include feedback widget -->
    <?php include '../includes/feedback_widget.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>