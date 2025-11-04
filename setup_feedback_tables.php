<?php
require_once 'config/database.php';

try {
    $pdo = getDBConnection();
    
    echo "Setting up feedback tables...\n<br>";
    
    // Create user_feedback table
    $sql1 = "CREATE TABLE IF NOT EXISTS user_feedback (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        feedback_type ENUM('general', 'service', 'facility', 'trainer', 'package', 'complaint', 'suggestion') DEFAULT 'general',
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        rating INT CHECK (rating >= 1 AND rating <= 5),
        status ENUM('pending', 'reviewed', 'resolved', 'closed') DEFAULT 'pending',
        admin_response TEXT,
        responded_by INT,
        responded_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (responded_by) REFERENCES admin_login(id) ON DELETE SET NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_feedback_type (feedback_type)
    )";
    
    $pdo->exec($sql1);
    echo "✅ user_feedback table created successfully!\n<br>";
    
    // Create feedback_categories table
    $sql2 = "CREATE TABLE IF NOT EXISTS feedback_categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql2);
    echo "✅ feedback_categories table created successfully!\n<br>";
    
    // Insert default feedback categories
    $sql3 = "INSERT IGNORE INTO feedback_categories (name, description) VALUES
        ('General Feedback', 'General comments and suggestions'),
        ('Service Quality', 'Feedback about gym services'),
        ('Facility & Equipment', 'Comments about gym facilities and equipment'),
        ('Trainer Performance', 'Feedback about personal trainers'),
        ('Package & Pricing', 'Comments about gym packages and pricing'),
        ('Complaints', 'Issues and complaints'),
        ('Suggestions', 'Improvement suggestions')";
    
    $pdo->exec($sql3);
    echo "✅ Default feedback categories inserted!\n<br>";
    
    // Create feedback_attachments table
    $sql4 = "CREATE TABLE IF NOT EXISTS feedback_attachments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        feedback_id INT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        file_type VARCHAR(50),
        file_size INT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (feedback_id) REFERENCES user_feedback(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($sql4);
    echo "✅ feedback_attachments table created successfully!\n<br>";
    
    // Insert some sample feedback for testing
    $sql5 = "INSERT IGNORE INTO user_feedback (user_id, feedback_type, subject, message, rating) VALUES
        (1, 'general', 'Great gym experience!', 'I love the facilities and the staff is very helpful.', 5),
        (1, 'facility', 'Equipment maintenance', 'Some of the treadmills need maintenance.', 3),
        (1, 'suggestion', 'Extended hours', 'It would be great if the gym could stay open until 11 PM.', 4)";
    
    try {
        $pdo->exec($sql5);
        echo "✅ Sample feedback data inserted!\n<br>";
    } catch (Exception $e) {
        echo "ℹ️ Sample data not inserted (user may not exist): " . $e->getMessage() . "\n<br>";
    }
    
    echo "\n<br>🎉 <strong>Feedback system setup completed successfully!</strong>\n<br>";
    echo "You can now use the feedback system.\n<br>";
    echo "<a href='admin/manage_feedback.php'>Go to Admin Feedback Management</a> | ";
    echo "<a href='user/feedback.php'>Go to User Feedback Form</a>";
    
} catch (PDOException $e) {
    echo "❌ Error setting up feedback tables: " . $e->getMessage() . "\n<br>";
    
    // If foreign key constraint fails, suggest creating without constraints first
    if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        echo "\n<br>🔧 <strong>Trying to create tables without foreign key constraints...</strong>\n<br>";
        
        try {
            // Create user_feedback table without foreign keys
            $sql_no_fk = "CREATE TABLE IF NOT EXISTS user_feedback (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                feedback_type ENUM('general', 'service', 'facility', 'trainer', 'package', 'complaint', 'suggestion') DEFAULT 'general',
                subject VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                rating INT CHECK (rating >= 1 AND rating <= 5),
                status ENUM('pending', 'reviewed', 'resolved', 'closed') DEFAULT 'pending',
                admin_response TEXT,
                responded_by INT,
                responded_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_user_id (user_id),
                INDEX idx_status (status),
                INDEX idx_feedback_type (feedback_type)
            )";
            
            $pdo->exec($sql_no_fk);
            echo "✅ user_feedback table created without foreign keys!\n<br>";
            echo "⚠️ Note: Foreign key constraints were skipped. You may need to add them manually later.\n<br>";
            
        } catch (Exception $e2) {
            echo "❌ Still failed: " . $e2->getMessage() . "\n<br>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Feedback System Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
    </style>
</head>
<body>
    <h1>Feedback System Database Setup</h1>
    <p>This script will create the necessary tables for the feedback system.</p>
</body>
</html>