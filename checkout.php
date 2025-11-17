<?php
session_start();
require 'config.php';

$orderId = $_SESSION['order_id'];
$total = $_SESSION['total'];
$adultQty = $_SESSION['adult_qty'];
$kidQty = $_SESSION['kid_qty'];
?>

<h2>Pay ₹<?= $total ?> for <?= $adultQty ?> Adult(s), <?= $kidQty ?> Kid(s)</h2>

<button id="rzp-button">Pay with Razorpay</button>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
var options = {
    "key": "<?= RAZORPAY_KEY_ID ?>",
    "amount": "<?= $total * 100 ?>", // in paise
    "currency": "INR",
    "name": "Paviesh Park",
    "description": "Ticket Booking",
    "order_id": "<?= $orderId ?>",
    "handler": function (response){
        // Send to verify
        fetch('verify.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(response)
        })
        .then(res => res.text())
        .then(data => alert(data));
    },
    "prefill": {
        "name": "Customer",
        "email": "test@example.com"
    },
    "theme": {
        "color": "#3399cc"
    }
};
var rzp1 = new Razorpay(options);
document.getElementById('rzp-button').onclick = function(e){
    rzp1.open();
    e.preventDefault();
}
</script>
