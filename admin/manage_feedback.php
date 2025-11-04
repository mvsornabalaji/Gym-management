<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit();
}

$pdo = getDBConnection();
$admin_id = $_SESSION['admin_id'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_status') {
        $feedback_id = (int)$_POST['feedback_id'];
        $status = $_POST['status'];
        $admin_response = trim($_POST['admin_response']);
        
        try {
            $stmt = $pdo->prepare("UPDATE user_feedback SET status = ?, admin_response = ?, responded_by = ?, responded_at = NOW() WHERE id = ?");
            $stmt->execute([$status, $admin_response, $admin_id, $feedback_id]);
            
            $success_message = "Feedback updated successfully!";
        } catch (Exception $e) {
            $error_message = "Error updating feedback: " . $e->getMessage();
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "uf.status = ?";
    $params[] = $status_filter;
}

if ($type_filter) {
    $where_conditions[] = "uf.feedback_type = ?";
    $params[] = $type_filter;
}

if ($search) {
    $where_conditions[] = "(uf.subject LIKE ? OR uf.message LIKE ? OR u.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get feedback with user details
$query = "SELECT uf.*, u.name as user_name, u.email as user_email, 
                 al.name as admin_name
          FROM user_feedback uf 
          JOIN users u ON uf.user_id = u.id 
          LEFT JOIN admin_login al ON uf.responded_by = al.id
          $where_clause 
          ORDER BY uf.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$feedback_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    AVG(rating) as avg_rating
    FROM user_feedback WHERE rating IS NOT NULL";
$stats = $pdo->query($stats_query)->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .feedback-card {
            border-left: 4px solid #007bff;
        }
        .feedback-card.complaint {
            border-left-color: #dc3545;
        }
        .feedback-card.suggestion {
            border-left-color: #28a745;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-dumbbell"></i> Admin Panel
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link active" href="manage_feedback.php">Feedback</a>
                <a class="nav-link" href="../login.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-comments fa-2x mb-2"></i>
                        <h4><?php echo $stats['total']; ?></h4>
                        <p class="mb-0">Total Feedback</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h4><?php echo $stats['pending']; ?></h4>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <h4><?php echo $stats['resolved']; ?></h4>
                        <p class="mb-0">Resolved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-star fa-2x mb-2"></i>
                        <h4><?php echo number_format($stats['avg_rating'], 1); ?></h4>
                        <p class="mb-0">Avg Rating</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="reviewed" <?php echo $status_filter == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="">All Types</option>
                            <option value="general" <?php echo $type_filter == 'general' ? 'selected' : ''; ?>>General</option>
                            <option value="service" <?php echo $type_filter == 'service' ? 'selected' : ''; ?>>Service</option>
                            <option value="facility" <?php echo $type_filter == 'facility' ? 'selected' : ''; ?>>Facility</option>
                            <option value="trainer" <?php echo $type_filter == 'trainer' ? 'selected' : ''; ?>>Trainer</option>
                            <option value="package" <?php echo $type_filter == 'package' ? 'selected' : ''; ?>>Package</option>
                            <option value="complaint" <?php echo $type_filter == 'complaint' ? 'selected' : ''; ?>>Complaint</option>
                            <option value="suggestion" <?php echo $type_filter == 'suggestion' ? 'selected' : ''; ?>>Suggestion</option>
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
        </div>

        <!-- Feedback List -->
        <div class="row">
            <?php if (empty($feedback_list)): ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5>No feedback found</h5>
                            <p class="text-muted">No feedback matches your current filters.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($feedback_list as $feedback): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card feedback-card <?php echo $feedback['feedback_type']; ?>">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars($feedback['subject']); ?></h6>
                                    <small class="text-muted">
                                        by <?php echo htmlspecialchars($feedback['user_name']); ?> 
                                        (<?php echo htmlspecialchars($feedback['user_email']); ?>)
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-<?php 
                                        echo $feedback['status'] == 'pending' ? 'warning' : 
                                            ($feedback['status'] == 'reviewed' ? 'info' : 
                                            ($feedback['status'] == 'resolved' ? 'success' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($feedback['status']); ?>
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('M j, Y g:i A', strtotime($feedback['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>Type:</strong> 
                                    <span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $feedback['feedback_type'])); ?></span>
                                    
                                    <?php if ($feedback['rating']): ?>
                                        <div class="mt-2">
                                            <strong>Rating:</strong>
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <p><?php echo nl2br(htmlspecialchars($feedback['message'])); ?></p>
                                
                                <?php if ($feedback['admin_response']): ?>
                                    <div class="alert alert-info">
                                        <strong>Admin Response:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($feedback['admin_response'])); ?>
                                        <br><small class="text-muted">
                                            by <?php echo htmlspecialchars($feedback['admin_name']); ?> 
                                            on <?php echo date('M j, Y g:i A', strtotime($feedback['responded_at'])); ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                                
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#responseModal<?php echo $feedback['id']; ?>">
                                    <i class="fas fa-reply"></i> Respond
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Response Modal -->
                    <div class="modal fade" id="responseModal<?php echo $feedback['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Respond to Feedback</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select" required>
                                                <option value="pending" <?php echo $feedback['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="reviewed" <?php echo $feedback['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                                <option value="resolved" <?php echo $feedback['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                <option value="closed" <?php echo $feedback['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Admin Response</label>
                                            <textarea name="admin_response" class="form-control" rows="4" placeholder="Enter your response..."><?php echo htmlspecialchars($feedback['admin_response']); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Update</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>