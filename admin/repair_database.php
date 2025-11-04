<?php
require_once '../config/database.php';
session_start();
// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../user/login.php');
    exit();
}

$pdo = getDBConnection();
$messages = [];

try {
    // Check and add max_participants column if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM workout_schedules LIKE 'max_participants'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE workout_schedules ADD COLUMN max_participants INT DEFAULT NULL");
        $messages[] = "✅ Added max_participants column to workout_schedules table";
    } else {
        $messages[] = "✅ max_participants column already exists";
    }
    
    // Check and add processing_fee column to payments table if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM payments LIKE 'processing_fee'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE payments ADD COLUMN processing_fee DECIMAL(5,2) DEFAULT 0.00");
        $messages[] = "✅ Added processing_fee column to payments table";
    } else {
        $messages[] = "✅ processing_fee column already exists in payments table";
    }
    
    // Check and add processing_fee column to payment_methods table if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM payment_methods LIKE 'processing_fee'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE payment_methods ADD COLUMN processing_fee DECIMAL(5,2) DEFAULT 0.00");
        $messages[] = "✅ Added processing_fee column to payment_methods table";
    } else {
        $messages[] = "✅ processing_fee column already exists in payment_methods table";
    }
    
    // Create payment_methods table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payment_methods (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            is_active BOOLEAN DEFAULT 1,
            processing_fee DECIMAL(5,2) DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    $messages[] = "✅ Payment methods table checked/created";
    
    // Insert default payment methods if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM payment_methods");
    if ($stmt->fetch()['count'] == 0) {
        $pdo->exec("
            INSERT INTO payment_methods (name, description, is_active, processing_fee) VALUES
            ('Cash', 'Cash payment at gym counter', 1, 0.00),
            ('Credit Card', 'Credit card payment', 1, 2.50),
            ('Debit Card', 'Debit card payment', 1, 1.50),
            ('UPI', 'UPI payment (PhonePe, GPay, Paytm)', 1, 0.50),
            ('Net Banking', 'Online banking transfer', 1, 1.00),
            ('Digital Wallet', 'Digital wallet payment', 1, 1.00)
        ");
        $messages[] = "✅ Default payment methods inserted";
    } else {
        $messages[] = "✅ Payment methods already exist";
    }
    
    // Fix any data type issues in existing records
    $pdo->exec("UPDATE workout_schedules SET max_participants = NULL WHERE max_participants = 0 OR max_participants = ''");
    $messages[] = "✅ Cleaned up max_participants data";
    
    $success = true;
    
} catch (PDOException $e) {
    $messages[] = "❌ Error: " . $e->getMessage();
    $success = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Repair - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .repair-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 600px;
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
    <div class="repair-container">
        <div class="text-center mb-4">
            <i class="fas fa-tools fa-3x text-primary mb-3"></i>
            <h2 class="fw-bold text-dark">Database Repair Tool</h2>
            <p class="text-muted">Checking and repairing database structure...</p>
        </div>

        <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?>">
            <h5 class="alert-heading">
                <i class="fas fa-<?php echo $success ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                Repair <?php echo $success ? 'Completed' : 'Failed'; ?>
            </h5>
            <hr>
            <?php foreach ($messages as $message): ?>
            <div class="mb-1"><?php echo $message; ?></div>
            <?php endforeach; ?>
        </div>

        <div class="text-center">
            <a href="dashboard.php" class="btn btn-custom me-2">
                <i class="fas fa-tachometer-alt me-2"></i>
                Go to Dashboard
            </a>
            <a href="manage_workout_schedule.php" class="btn btn-outline-primary">
                <i class="fas fa-calendar-alt me-2"></i>
                Manage Schedules
            </a>
        </div>

        <div class="mt-4 p-3 bg-light rounded">
            <h6 class="mb-2">What this repair tool does:</h6>
            <ul class="small mb-0">
                <li>Adds missing database columns</li>
                <li>Creates required tables</li>
                <li>Inserts default data</li>
                <li>Cleans up data inconsistencies</li>
                <li>Ensures database compatibility</li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>