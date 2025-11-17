<?php
require 'vendor/autoload.php';
require 'config.php';

use Razorpay\Api\Api;

function getDynamicPrices() {
    $today = date('Y-m-d');
    $adultPrice = 499;
    $kidPrice = 249;

    if ($today >= '2025-07-31' && $today <= '2025-08-03') {
        $adultPrice = 499;
        $kidPrice = 249;
    } elseif ($today >= '2025-08-04' && $today <= '2025-08-06') {
        $adultPrice = round(499 * 0.75); // 25% off
        $kidPrice = round(249 * 0.75);
    } elseif ($today >= '2025-08-07' && $today <= '2025-08-09') {
        $adultPrice = round(499 * 0.90); // 10% off
        $kidPrice = round(249 * 0.90);
    }

    return [$adultPrice, $kidPrice];
}

$adultQty = isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : 0;
$kidQty = isset($_POST['kid_qty']) ? (int)$_POST['kid_qty'] : 0;
list($adultPrice, $kidPrice) = getDynamicPrices();
$total = ($adultQty * $adultPrice) + ($kidQty * $kidPrice);
$totalPaise = $total * 100;

$api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);
$order = $api->order->create([
    'receipt' => 'rcpt_' . time(),
    'amount' => $totalPaise,
    'currency' => 'INR',
    'payment_capture' => 1
]);

session_start();
$_SESSION['order_id'] = $order['id'];
$_SESSION['total'] = $total;
$_SESSION['adult_qty'] = $adultQty;
$_SESSION['kid_qty'] = $kidQty;

header("Location: checkout.php");
exit;
?>
