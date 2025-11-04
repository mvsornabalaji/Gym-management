<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    $feedback_type = $_POST['feedback_type'] ?? 'general';
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $rating = !empty($_POST['rating']) ? (int)$_POST['rating'] : null;
    
    // Validate required fields
    if (empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Subject and message are required']);
        exit();
    }
    
    // Insert feedback
    $stmt = $pdo->prepare("INSERT INTO user_feedback (user_id, feedback_type, subject, message, rating) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$user_id, $feedback_type, $subject, $message, $rating])) {
        echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error submitting feedback']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>