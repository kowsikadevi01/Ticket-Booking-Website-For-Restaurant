<?php
// razorpay_test.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ================== CONFIG ==================
$keyId = "rzp_live_bPclHjYoCeODmK";       // Razorpay Test Key ID
$keySecret = "Ex0U8XbcgKDZKdiMhVR60ziP"; // Razorpay Test Key Secret
$currency = "INR";
$amount = 100; // in paise (₹1)

// ================== HTML HEADER ==================
echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><title>Razorpay Debug</title>";
echo "<style>
body { font-family: Arial, sans-serif; margin:20px; }
h2 { color:#333; }
.success { color:green; font-weight:bold; }
.error { color:red; font-weight:bold; }
pre { background:#f4f4f4; padding:10px; border-radius:5px; }
a.pay-btn { display:inline-block; padding:10px 15px; background:#28a745; color:white; text-decoration:none; border-radius:5px; }
a.pay-btn:hover { background:#218838; }
</style></head><body>";
echo "<h2>Razorpay Test Payment Debug</h2>";

// ================== CREATE ORDER ==================
$orderData = [
    'amount' => $amount,
    'currency' => $currency,
    'receipt' => 'rcpt_' . uniqid(),
    'payment_capture' => 1
];

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "$keyId:$keySecret");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// ================== LOG TO FILE ==================
file_put_contents("razorpay_debug.log", date("Y-m-d H:i:s") . " | HTTP $httpCode | $response\n", FILE_APPEND);

// ================== SHOW RESPONSE ==================
echo "<h3>API Response:</h3>";
echo "HTTP Code: <b>$httpCode</b><br>";
echo "cURL Error: <b>" . ($curlError ?: 'None') . "</b><br>";
echo "Response:<pre>" . htmlspecialchars($response) . "</pre>";

if ($httpCode === 200 && $response) {
    $resData = json_decode($response, true);
    if (isset($resData['id'])) {
        $orderId = $resData['id'];
        echo "<p class='success'>✅ Order Created Successfully</p>";
        echo "<p>Order ID: <b>$orderId</b></p>";
        echo "<p><a href='#' onclick='openRazorpay(\"$orderId\")' class='pay-btn'>Click to Pay ₹1 via Razorpay</a></p>";
    } else {
        echo "<p class='error'>❌ Failed to create order</p>";
    }
} else {
    echo "<p class='error'>❌ API call failed</p>";
}

// ================== CLIENT CHECKOUT SCRIPT ==================
echo <<<HTML
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function openRazorpay(orderId) {
    var options = {
        "key": "$keyId",
        "amount": $amount,
        "currency": "$currency",
        "name": "Test Razorpay Payment",
        "order_id": orderId,
        "handler": function(response){
            alert("Payment ID: " + response.razorpay_payment_id + "\\nSignature: " + response.razorpay_signature);
        }
    };
    var rzp = new Razorpay(options);
    rzp.open();
}
</script>
HTML;

echo "</body></html>";
?>
