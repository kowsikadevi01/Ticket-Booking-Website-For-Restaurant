<?php
require 'vendor/autoload.php'; // Razorpay SDK
require 'db_connection.php';   // Your DB config file

use Razorpay\Api\Api;

// Razorpay webhook secret from your dashboard
$webhookSecret = 'tNFkjdJ77Y@MULZ'; // Replace with your actual secret

// Get request body
$body = file_get_contents('php://input');

// Get Razorpay signature header
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

// Verify signature
$expectedSignature = hash_hmac('sha256', $body, $webhookSecret);

if ($signature !== $expectedSignature) {
    http_response_code(400);
    echo "Invalid signature";
    exit;
}

// Decode webhook body
$data = json_decode($body, true);
$event = $data['event'] ?? '';

if ($event === 'payment.captured') {
    $payment_id = $data['payload']['payment']['entity']['id'];
    $amount = $data['payload']['payment']['entity']['amount'] / 100;
    $email = $data['payload']['payment']['entity']['email'] ?? '';
    $contact = $data['payload']['payment']['entity']['contact'] ?? '';

    // ✅ Save or update payment in database
    $stmt = $conn->prepare("INSERT INTO payments (payment_id, amount, email, contact) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdss", $payment_id, $amount, $email, $contact);
    $stmt->execute();
    $stmt->close();

    http_response_code(200);
    echo "Payment captured successfully";
    exit;
} else {
    http_response_code(200);
    echo "Unhandled event: $event";
    exit;
}
?>
