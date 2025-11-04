<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['booking_id', 'payment_method_id', 'amount'];
foreach ($required_fields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit();
    }
}

$booking_id = intval($input['booking_id']);
$payment_method_id = intval($input['payment_method_id']);
$amount = floatval($input['amount']);
$user_id = $_SESSION['user_id'];

try {
    $pdo = getDBConnection();
    $pdo->beginTransaction();
    
    // Verify booking belongs to user
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        throw new Exception('Booking not found or access denied');
    }
    
    // Get payment method details
    $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE id = ? AND is_active = 1");
    $stmt->execute([$payment_method_id]);
    $payment_method = $stmt->fetch();
    
    if (!$payment_method) {
        throw new Exception('Invalid payment method');
    }
    
    // Calculate total amount including processing fee
    $processing_fee = $payment_method['processing_fee'];
    $total_amount = $amount + $processing_fee;
    
    // Generate transaction ID
    $transaction_id = 'TXN_' . time() . '_' . $booking_id . '_' . rand(1000, 9999);
    
    // Insert payment record
    $stmt = $pdo->prepare("
        INSERT INTO payments (booking_id, amount, payment_type, payment_method_id, transaction_id, payment_status) 
        VALUES (?, ?, 'partial', ?, ?, 'completed')
    ");
    $stmt->execute([$booking_id, $total_amount, $payment_method_id, $transaction_id]);
    
    // Calculate new payment status
    $stmt = $pdo->prepare("
        SELECT b.total_price, COALESCE(SUM(p.amount), 0) as total_paid
        FROM bookings b
        LEFT JOIN payments p ON b.id = p.booking_id
        WHERE b.id = ?
        GROUP BY b.id, b.total_price
    ");
    $stmt->execute([$booking_id]);
    $payment_info = $stmt->fetch();
    
    $payment_status = ($payment_info['total_paid'] >= $payment_info['total_price']) ? 'full' : 'partial';
    
    // Update booking payment status
    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
    $stmt->execute([$payment_status, $booking_id]);
    
    $pdo->commit();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Payment processed successfully',
        'data' => [
            'transaction_id' => $transaction_id,
            'amount_paid' => $total_amount,
            'processing_fee' => $processing_fee,
            'payment_status' => $payment_status,
            'remaining_balance' => max(0, $payment_info['total_price'] - $payment_info['total_paid'])
        ]
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Payment processing failed: ' . $e->getMessage()
    ]);
}
?>