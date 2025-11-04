<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $processing_fee = floatval($_POST['processing_fee']);
                $icon = trim($_POST['icon']);
                
                if (!empty($name)) {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO payment_methods (name, description, processing_fee, icon) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $description, $processing_fee, $icon]);
                        $message = "Payment method added successfully!";
                    } catch (PDOException $e) {
                        $error = "Error adding payment method: " . $e->getMessage();
                    }
                } else {
                    $error = "Payment method name is required!";
                }
                break;
                
            case 'update':
                $id = intval($_POST['id']);
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $processing_fee = floatval($_POST['processing_fee']);
                $icon = trim($_POST['icon']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (!empty($name)) {
                    try {
                        $stmt = $pdo->prepare("UPDATE payment_methods SET name = ?, description = ?, processing_fee = ?, icon = ?, is_active = ? WHERE id = ?");
                        $stmt->execute([$name, $description, $processing_fee, $icon, $is_active, $id]);
                        $message = "Payment method updated successfully!";
                    } catch (PDOException $e) {
                        $error = "Error updating payment method: " . $e->getMessage();
                    }
                } else {
                    $error = "Payment method name is required!";
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                try {
                    $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = "Payment method deleted successfully!";
                } catch (PDOException $e) {
                    $error = "Error deleting payment method: " . $e->getMessage();
                }
                break;
                
            case 'toggle_status':
                $id = intval($_POST['id']);
                try {
                    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = NOT is_active WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = "Payment method status updated successfully!";
                } catch (PDOException $e) {
                    $error = "Error updating status: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get all payment methods
$stmt = $pdo->query("SELECT * FROM payment_methods ORDER BY name");
$payment_methods = $stmt->fetchAll();

// Get payment statistics
$stmt = $pdo->query("
    SELECT 
        pm.name,
        COUNT(p.id) as usage_count,
        SUM(p.amount) as total_amount
    FROM payment_methods pm
    LEFT JOIN payments p ON pm.id = p.payment_method_id
    GROUP BY pm.id, pm.name
    ORDER BY usage_count DESC
");
$payment_stats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payment Methods - Gym Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-light: #6366f1;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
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

        .main-container {
            background: white;
            border-radius: var(--border-radius);
            margin: 2rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
        }

        .payment-method-card {
            background: linear-gradient(135deg, white 0%, var(--gray-100) 100%);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .payment-method-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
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

        .stats-card {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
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

        .badge {
            padding: 0.5rem 0.75rem;
            border-radius: var(--border-radius);
            font-weight: 600;
        }

        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .table thead th {
            background: var(--gray-100);
            border: none;
            font-weight: 600;
            color: var(--gray-800);
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">
                    <i class="fas fa-credit-card me-2 text-primary"></i>
                    Payment Methods Management
                </h2>
                <p class="text-muted mb-0">Manage available payment options for your gym</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentMethodModal">
                    <i class="fas fa-plus me-2"></i>Add Payment Method
                </button>
                <a href="dashboard.php" class="btn btn-outline-secondary ms-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Statistics Row -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3><?php echo count($payment_methods); ?></h3>
                    <p class="mb-0">Total Methods</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);">
                    <h3><?php echo count(array_filter($payment_methods, fn($m) => $m['is_active'])); ?></h3>
                    <p class="mb-0">Active Methods</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);">
                    <h3><?php echo count(array_filter($payment_methods, fn($m) => !$m['is_active'])); ?></h3>
                    <p class="mb-0">Inactive Methods</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%);">
                    <h3><?php echo array_sum(array_column($payment_stats, 'usage_count')); ?></h3>
                    <p class="mb-0">Total Transactions</p>
                </div>
            </div>
        </div>

        <!-- Payment Methods List -->
        <div class="row">
            <div class="col-md-8">
                <h4 class="mb-3">Payment Methods</h4>
                
                <?php if (empty($payment_methods)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-credit-card fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No payment methods found</h5>
                    <p class="text-muted">Add your first payment method to get started.</p>
                </div>
                <?php else: ?>
                
                <?php foreach ($payment_methods as $method): ?>
                <div class="payment-method-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="<?php echo htmlspecialchars($method['icon']); ?> fa-2x text-primary"></i>
                            </div>
                            <div>
                                <h5 class="mb-1">
                                    <?php echo htmlspecialchars($method['name']); ?>
                                    <?php if ($method['is_active']): ?>
                                    <span class="badge bg-success ms-2">Active</span>
                                    <?php else: ?>
                                    <span class="badge bg-secondary ms-2">Inactive</span>
                                    <?php endif; ?>
                                </h5>
                                <p class="text-muted mb-1"><?php echo htmlspecialchars($method['description']); ?></p>
                                <small class="text-muted">
                                    Processing Fee: ₹<?php echo number_format($method['processing_fee'], 2); ?>
                                </small>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-cog"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="#" onclick="editPaymentMethod(<?php echo htmlspecialchars(json_encode($method)); ?>)">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </a>
                                </li>
                                <li>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?php echo $method['id']; ?>">
                                        <button type="submit" class="dropdown-item">
                                            <i class="fas fa-toggle-<?php echo $method['is_active'] ? 'off' : 'on'; ?> me-2"></i>
                                            <?php echo $method['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this payment method?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $method['id']; ?>">
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="fas fa-trash me-2"></i>Delete
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php endif; ?>
            </div>

            <!-- Usage Statistics -->
            <div class="col-md-4">
                <h4 class="mb-3">Usage Statistics</h4>
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($payment_stats)): ?>
                        <p class="text-muted text-center">No usage data available</p>
                        <?php else: ?>
                        <?php foreach ($payment_stats as $stat): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($stat['name']); ?></h6>
                                <small class="text-muted"><?php echo $stat['usage_count']; ?> transactions</small>
                            </div>
                            <div class="text-end">
                                <strong>₹<?php echo number_format($stat['total_amount'], 2); ?></strong>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Payment Method Modal -->
    <div class="modal fade" id="addPaymentMethodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Add Payment Method
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">Payment Method Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Processing Fee (₹)</label>
                            <input type="number" class="form-control" name="processing_fee" step="0.01" min="0" value="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Icon Class</label>
                            <select class="form-select" name="icon">
                                <option value="fas fa-money-bill-wave">Cash (fas fa-money-bill-wave)</option>
                                <option value="fas fa-credit-card">Credit Card (fas fa-credit-card)</option>
                                <option value="fas fa-mobile-alt">Mobile/UPI (fas fa-mobile-alt)</option>
                                <option value="fas fa-university">Bank (fas fa-university)</option>
                                <option value="fas fa-wallet">Wallet (fas fa-wallet)</option>
                                <option value="fas fa-exchange-alt">Transfer (fas fa-exchange-alt)</option>
                                <option value="fas fa-file-invoice">Cheque (fas fa-file-invoice)</option>
                                <option value="fas fa-coins">Coins (fas fa-coins)</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Payment Method</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Payment Method Modal -->
    <div class="modal fade" id="editPaymentMethodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Edit Payment Method
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Payment Method Name</label>
                            <input type="text" class="form-control" name="name" id="edit_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Processing Fee (₹)</label>
                            <input type="number" class="form-control" name="processing_fee" id="edit_processing_fee" step="0.01" min="0">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Icon Class</label>
                            <select class="form-select" name="icon" id="edit_icon">
                                <option value="fas fa-money-bill-wave">Cash (fas fa-money-bill-wave)</option>
                                <option value="fas fa-credit-card">Credit Card (fas fa-credit-card)</option>
                                <option value="fas fa-mobile-alt">Mobile/UPI (fas fa-mobile-alt)</option>
                                <option value="fas fa-university">Bank (fas fa-university)</option>
                                <option value="fas fa-wallet">Wallet (fas fa-wallet)</option>
                                <option value="fas fa-exchange-alt">Transfer (fas fa-exchange-alt)</option>
                                <option value="fas fa-file-invoice">Cheque (fas fa-file-invoice)</option>
                                <option value="fas fa-coins">Coins (fas fa-coins)</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active">
                                <label class="form-check-label" for="edit_is_active">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Payment Method</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editPaymentMethod(method) {
            document.getElementById('edit_id').value = method.id;
            document.getElementById('edit_name').value = method.name;
            document.getElementById('edit_description').value = method.description || '';
            document.getElementById('edit_processing_fee').value = method.processing_fee;
            document.getElementById('edit_icon').value = method.icon;
            document.getElementById('edit_is_active').checked = method.is_active == 1;
            
            new bootstrap.Modal(document.getElementById('editPaymentMethodModal')).show();
        }

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>