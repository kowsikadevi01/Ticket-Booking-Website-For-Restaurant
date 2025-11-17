<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Configuration
$host = 'localhost';
$db = 'hotelpavieshpark_briyani_booking';
$user = 'hotelpavieshpark_admin';
$pass = 'Developer@2025';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Process POST data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $email = $_POST['email'] ?? '';
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $kids_quantity = (int) ($_POST['kids_quantity'] ?? 0);
    $payment_id = $_POST['razorpay_payment_id'] ?? '';
    $gift_card = $_POST['gift_card'] ?? '';
    $coupon_code = $_POST['coupon_code'] ?? '';

    // Validate inputs
    if (empty($name) || empty($mobile) || empty($email) || empty($payment_id)) {
        die("Invalid request parameters");
    }

    // Generate a simple confirmation page (temporarily skip PDF/email for testing)
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Booking Confirmation</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
            .success { color: green; font-size: 24px; margin-bottom: 20px; }
        </style>
    </head>
    <body>
        <div class="success">✓ Booking Successful!</div>
        <p>Name: '.htmlspecialchars($name).'</p>
        <p>Mobile: '.htmlspecialchars($mobile).'</p>
        <p>Email: '.htmlspecialchars($email).'</p>
        <p>Adult Tickets: '.$quantity.'</p>
        <p>Kid Tickets: '.$kids_quantity.'</p>
        <p>Payment ID: '.htmlspecialchars($payment_id).'</p>
    </body>
    </html>';
    exit;
}

// If not a POST request, show error
echo "Invalid request method";