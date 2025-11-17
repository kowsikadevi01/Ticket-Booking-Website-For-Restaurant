<?php
require 'vendor/autoload.php';
require 'config.php';

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

$input = json_decode(file_get_contents("php://input"), true);
$api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

$attributes = [
    'razorpay_order_id' => $input['razorpay_order_id'],
    'razorpay_payment_id' => $input['razorpay_payment_id'],
    'razorpay_signature' => $input['razorpay_signature']
];

try {
    $api->utility->verifyPaymentSignature($attributes);
    // ✅ Payment verified – you can save to DB or generate ticket
    echo "✅ Payment verified successfully. Payment ID: " . $input['razorpay_payment_id'];
} catch(SignatureVerificationError $e) {
    echo "❌ Verification failed: " . $e->getMessage();
}
?>
