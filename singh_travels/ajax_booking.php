<?php
session_start();
require_once 'config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login to book.']);
    exit;
}

// ==========================================
// 🔑 RAZORPAY API KEYS (TEST MODE)
// ==========================================
$razorpay_key_id = 'YOUR_RAZORPAY_KEY_ID';       // Yahan apni Key ID daalein
$razorpay_key_secret = 'YOUR_RAZORPAY_SECRET';   // Yahan apni Key Secret daalein
// ==========================================

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'];

// --- INITIATE RAZORPAY ONLINE PAYMENT (Advance or Full) ---
if ($action === 'create_razorpay_order') {
    $trip_id = $_POST['trip_id'];
    $amount = $_POST['amount']; // Final amount calculated on frontend
    
    // Naya Data Capture
    $travel_mode = $_POST['travel_mode'];
    $total_persons = $_POST['total_persons'];
    $companion_details = $_POST['companion_details']; // JSON string
    $payment_type = $_POST['payment_type']; // 'Advance' or 'Full'

    $amount_in_paise = $amount * 100;

    // Create Order via Razorpay
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key_id . ':' . $razorpay_key_secret);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'amount' => $amount_in_paise,
        'currency' => 'INR',
        'receipt' => 'receipt_trip_' . $trip_id . '_' . time()
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $order_data = json_decode($response, true);
    curl_close($ch);

    if (isset($order_data['id'])) {
        $razorpay_order_id = $order_data['id'];

        // Insert pending booking with ALL details
        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, trip_id, travel_mode, total_persons, companion_details, payment_type, amount_paid, booking_type, payment_status, razorpay_order_id) VALUES (?, ?, ?, ?, ?, ?, ?, 'Online', 'Pending', ?)");
        $stmt->execute([$user_id, $trip_id, $travel_mode, $total_persons, $companion_details, $payment_type, $amount, $razorpay_order_id]);
        $booking_id = $pdo->lastInsertId();

        echo json_encode([
            'status' => 'success', 
            'order_id' => $razorpay_order_id, 
            'amount' => $amount_in_paise,
            'key' => $razorpay_key_id,
            'booking_id' => $booking_id
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Could not create Razorpay order.']);
    }
    exit;
}

// --- VERIFY RAZORPAY PAYMENT ---
if ($action === 'verify_payment') {
    $booking_id = $_POST['booking_id'];
    $razorpay_payment_id = $_POST['razorpay_payment_id'];
    $razorpay_order_id = $_POST['razorpay_order_id'];

    // Update status to Paid (Partial/Advance or Full is already saved)
    $stmt = $pdo->prepare("UPDATE bookings SET payment_status = 'Paid', razorpay_payment_id = ? WHERE id = ? AND razorpay_order_id = ?");
    if ($stmt->execute([$razorpay_payment_id, $booking_id, $razorpay_order_id])) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}
?>