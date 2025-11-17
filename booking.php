<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/vendor/FPDF-master/fpdf.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/vendor/razorpay/razorpay/Razorpay.php';

use Razorpay\Api\Api;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Set timezone for date-based pricing
date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

// Database Configuration
$host = 'localhost';
$db = 'hotelpavieshpark_briyani_booking';
$user = 'hotelpavieshpark_admin';
$pass = 'Developer@2025';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Function to generate next order ID
function getNextOrderId($conn) {
    // Get the highest existing order_id
    $result = $conn->query("SELECT MAX(CAST(SUBSTRING(order_id, 4) AS UNSIGNED)) AS max_id FROM tickets");
    $row = $result->fetch_assoc();
    $max_id = $row['max_id'] ?? 0;
    
    // Increment and format
    $next_id = $max_id + 1;
    return 'BR-' . str_pad($next_id, 4, '0', STR_PAD_LEFT);
}

// Set total tickets
$total_tickets = 700;

// Count already booked
$result = $conn->query("SELECT COUNT(*) AS booked FROM tickets");
$row = $result->fetch_assoc();
$booked_tickets = $row['booked'] ?? 0;

// Calculate remaining
$remaining_tickets = $total_tickets - $booked_tickets;
if ($remaining_tickets < 0) $remaining_tickets = 0;

// Payment and Email Configuration
$key_id = "rzp_test_6IXLYjzrhmfYxi";
$key_secret = "MAoMRD9D8HWBatXLLpG3eyYj"; // Add this line
$gmail = "noreplyvfran@hotelpavieshpark.in";
$app_password = "Vfrandigital@2025";

function sendEmail($to, $pdf_file, $name, $isGift = false, $giftedBy = '') {
    global $gmail, $app_password;
    
    static $sentEmails = [];
    if (in_array($to, $sentEmails)) {
        return;
    }
    $sentEmails[] = $to;

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'localhost';
        $mail->SMTPAuth = false;
        $mail->Port = 25;

        $mail->setFrom($gmail, 'Biryani Festival Booking');
        $mail->addAddress($to);

        if ($isGift) {
            $mail->CharSet = 'UTF-8';
            $mail->Subject = "🎉 You've received Biryani Festival Tickets from $giftedBy!";
            $mail->Body = "Hello!\n\n🎉 You've received Biryani Festival tickets as a gift!\n\n" .
                "🎁 Gifted By: $giftedBy\n\n" .
                "📍 Event Venue: Hotel Paviesh Park, Bhavani\n" .
                "📅 Date:  15th August 2025\n\n" .
                "Your tickets are attached as a PDF file. The QR code contains all ticket details.\n\nEnjoy!";
        } else {
            $mail->Subject = "Your Biryani Festival Tickets - $name";
            $mail->Body = "Hi $name,\n\nThank you for booking!\n\n" .
                "📍 Event Venue: Hotel Paviesh Park, Bhavani\n📅 Date:  15th August 2025\n\n" .
                "Your tickets are attached as PDF. The QR code contains all ticket details.";
        }

        if (file_exists($pdf_file)) {
            $mail->addAttachment($pdf_file);
        }

        $mail->send();
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
    }
}

class PDFWithFooter extends FPDF {
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(136, 136, 136);
        $pageWidth = $this->GetPageWidth();
        $this->SetX(($pageWidth - 60) / 2);
        $this->Write(5, 'POWERED BY ');
        $this->SetTextColor(242, 156, 31);
        $this->Write(5, 'V-');
        $this->SetTextColor(29, 32, 75);
        $this->Write(5, 'Fran');
    }
}

function generateCombinedPDF($ticket_nos, $name, $email, $qr_file, $quantity, $kids_quantity) {
    $pdf = new PDFWithFooter('P', 'mm', 'A4');
    $pdf->AddPage();
    $pdf->SetMargins(15, 15, 15);

    // Header
    $pdf->SetFillColor(230, 126, 34);
    $pdf->Rect(0, 0, $pdf->GetPageWidth(), 25, 'F');
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetXY(0, 10);
    $pdf->Cell(0, 10, 'UNLIMITED BIRYANI FEAST 2.0 - YOUR TICKETS', 0, 1, 'C');

    // Details
    $pdf->SetFont('Arial', '', 12);
    $pdf->SetTextColor(0, 0, 0);
    
    $pdf->SetXY(15, 35);
    $pdf->Cell(40, 8, 'Name:', 0, 0);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, $name . ' (' . $email . ')', 0, 1);

    $pdf->SetXY(15, 45);
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(40, 8, 'Date:', 0, 0);
    $pdf->Cell(0, 8, '15 August 2025', 0, 1);

    $pdf->SetXY(15, 55);
    $pdf->Cell(40, 8, 'Time:', 0, 0);
    $pdf->Cell(0, 8, '06:00 PM - 9:30 PM', 0, 1);

    $pdf->SetXY(15, 65);
    $pdf->Cell(40, 8, 'Venue:', 0, 0);
    $pdf->MultiCell(0, 8, 'Hotel Paviesh Park, Bhavani', 0, 'L');
    
    $pdf->SetXY(15, 75);
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(40, 8, 'Adult Tickets:', 0, 0);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, $quantity, 0, 1);
    
    $pdf->SetXY(15, 85);
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(40, 8, 'Kid Tickets:', 0, 0);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, $kids_quantity, 0, 1);

    // QR Code
    $pdf->Image($qr_file, ($pdf->GetPageWidth()-50)/2, 95, 50, 50);

    // Ticket Numbers
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetXY(15, 160);
    $pdf->Cell(0, 10, 'Your Ticket Numbers:', 0, 1);
    
    $pdf->SetFont('Arial', '', 12);
    foreach ($ticket_nos as $index => $ticket_no) {
        $ticket_type = ($index < $quantity) ? 'Adult' : 'Kid';
        $pdf->Cell(10, 8, ($index+1).'.', 0, 0);
        $pdf->Cell(0, 8, $ticket_no . ' (' . $ticket_type . ')', 0, 1);
    }

    $pdf_file = "biryani_tickets_".implode("_", $ticket_nos).".pdf";
    $pdf->Output('F', $pdf_file);
    return $pdf_file;
}

// Check for coupon code
$coupon_code = isset($_POST['coupon_code']) ? strtoupper(trim($_POST['coupon_code'])) : '';
$has_coupon = ($coupon_code === 'HP15');

// Base prices
$base_adult_price = 499;
$base_kid_price = 249;

// Apply coupon discount if valid (25% off original price)
if ($has_coupon) {
    $adult_price = round($base_adult_price * 0.75);
    $kid_price = round($base_kid_price * 0.75);
} else {
    // Regular date-based pricing
    if ($today >= '2025-07-31' && $today <= '2025-08-03') {
        $adult_price = $base_adult_price;
        $kid_price = $base_kid_price;
    } elseif ($today >= '2025-08-04' && $today <= '2025-08-06') {
        $adult_price = round($base_adult_price * 0.75); // 25% off
        $kid_price = round($base_kid_price * 0.75);     // 25% off
    } elseif ($today >= '2025-08-07' && $today <= '2025-08-14') {
        $adult_price = round($base_adult_price * 0.90); // 10% off
        $kid_price = round($base_kid_price * 0.90);     // 10% off
    } else {
        $adult_price = $base_adult_price;
        $kid_price = $base_kid_price;
    }
}

// Handle capture callback first
if (isset($_GET['capture_callback'])) {
    $payment_id = $_GET['payment_id'] ?? '';
    
    if (!empty($payment_id)) {
        // Verify payment status
        $api = new Api($key_id, $app_password);
        $payment = $api->payment->fetch($payment_id);
        
        if ($payment->status == 'captured') {
            // Update your database
            $conn->query("UPDATE tickets SET payment_status = 'captured' WHERE razorpay_payment_id = '$payment_id'");
            
            // You can add additional processing here
            echo 'Payment successfully captured!';
        } else {
            echo 'Payment capture verification failed';
        }
        exit;
    }
}
// ====== 2. THEN HANDLE NORMAL FORM SUBMISSION ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
$name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$mobile = filter_input(INPUT_POST, 'mobile', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $quantity = (int) $_POST['quantity'];
    $kids_quantity = (int) ($_POST['kids_quantity'] ?? 0);
   $payment_id = filter_input(INPUT_POST, 'razorpay_payment_id', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $gift_card = isset($_POST['gift_card']) ? trim($_POST['gift_card']) : '';
    $coupon_code = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';
    
    // Calculate amount (your existing pricing logic)
    $amount = ($quantity * $adult_price) + ($kids_quantity * $kid_price);
    
    try {
        // Initialize Razorpay
        $api = new Api($key_id, $key_secret);
        
        // For direct payments (not gift cards)
        if (empty($gift_card) || !filter_var($gift_card, FILTER_VALIDATE_EMAIL)) {
            // Capture the payment
            $payment = $api->payment->fetch($payment_id)->capture([
                'amount' => $amount * 100,
                'currency' => 'INR'
            ]);
            
            if ($payment->status !== 'captured') {
                throw new Exception('Payment capture failed');
            }
        }
        // 3. Generate tickets
        $ticket_nos = [];
        $order_id = getNextOrderId($conn);

    // Insert adult tickets
    for ($i = 1; $i <= $quantity; $i++) {
        $gift_email = (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) ? $gift_card : null;
        
        $stmt = $conn->prepare("INSERT INTO tickets (
            order_id, name, mobile, email, amount, razorpay_payment_id, 
            gift_email, kids_quantity, ticket_number, quantity, coupon_code
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, 1, ?)");
        
        $ticket_no_temp = null;
        $stmt->bind_param(
            "ssssdssss", 
            $order_id,
            $name, 
            $mobile, 
            $email, 
            $amount, 
            $payment_id, 
            $gift_email,
            $ticket_no_temp,
            $coupon_code
        );

        if (!$stmt->execute()) {
            die("Execute failed: " . $stmt->error);
        }

        $ticket_id = $conn->insert_id;
        $ticket_no = strtoupper("BIRY-".str_pad($ticket_id, 4, "0", STR_PAD_LEFT));
        $ticket_nos[] = $ticket_no;
        
        $conn->query("UPDATE tickets SET ticket_number = '$ticket_no' WHERE id = $ticket_id");
    }

    // Insert kid tickets
    for ($i = 1; $i <= $kids_quantity; $i++) {
        $gift_email = (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) ? $gift_card : null;
        
        $stmt = $conn->prepare("INSERT INTO tickets (
            order_id, name, mobile, email, amount, razorpay_payment_id, 
            gift_email, kids_quantity, ticket_number, quantity, coupon_code
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, 0, ?)");
        
        $ticket_no_temp = null;
        $stmt->bind_param(
            "ssssdssss", 
            $order_id,
            $name, 
            $mobile, 
            $email, 
            $amount, 
            $payment_id, 
            $gift_email,
            $ticket_no_temp,
            $coupon_code
        );

        if (!$stmt->execute()) {
            die("Execute failed: " . $stmt->error);
        }

        $ticket_id = $conn->insert_id;
        $ticket_no = strtoupper("BIRY-".str_pad($ticket_id, 4, "0", STR_PAD_LEFT));
        $ticket_nos[] = $ticket_no;
        
        $conn->query("UPDATE tickets SET ticket_number = '$ticket_no' WHERE id = $ticket_id");
    }
    
    // Update the first ticket to store the kids_quantity count
    if ($kids_quantity > 0) {
        $first_ticket_id = $conn->insert_id - ($quantity + $kids_quantity) + 1;
        $conn->query("UPDATE tickets SET kids_quantity = $kids_quantity WHERE id = $first_ticket_id AND quantity = 1");
    }

    // Generate QR code
    $qr_text = "BIRYANI FESTIVAL 2025\n";
    $qr_text .= "Name: $name\n";
    $qr_text .= "Date: 15 August 2025\n";
    $qr_text .= "Venue: Hotel Paviesh Park, Bhavani\n";
    $qr_text .= "Adult Tickets: $quantity\n";
    $qr_text .= "Kid Tickets: $kids_quantity\n";
    $qr_text .= "Ticket Numbers:\n";
    foreach ($ticket_nos as $index => $ticket_no) {
        $ticket_type = ($index < $quantity) ? "Adult" : "Kid";
        $qr_text .= ($index+1).". $ticket_no ($ticket_type)\n";
    }
    
    $qr_file = 'qrcodes/qr_' . time() . '_' . bin2hex(random_bytes(4)) . '.png';
    if (!file_exists('qrcodes')) {
        mkdir('qrcodes', 0777, true);
    }
    file_put_contents($qr_file, file_get_contents(
        "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qr_text)
    ));

    // Generate PDF
    $pdf_file = generateCombinedPDF($ticket_nos, $name, $email, $qr_file, $quantity, $kids_quantity);
    
// Facebook Pixel / CAPI credentials
$pixel_id = "584945711221936"; // Replace with your Pixel ID
$access_token = "EAAzn22EdmYQBPB31zAmVXFpcRZBs0nj7y3MUiFoVxKvidCWuLUpNujEfl0BwCTOZASpRBSxKhZB49G6hmZAAIN2bSb614h23MiJ7PJsTWxbadZC5wz3ZCbHLOFmPHAfUOx5dwFwQwDMTjXgBQVeZATU2FQpZB3ksf4UC1k6Q9mwbK1ukswBzLYKljrrQlR2RxAZDZD"; // Replace with your CAPI access token
$api_version = "v18.0"; // Latest stable version

// Prepare the payload (your given JSON)
$payload = [
    "data" => [
        [
            "event_name" => "Purchase",
            "event_time" => 1754735339, // Replace with time() for current time
            "action_source" => "website",
            "user_data" => [
                "em" => [
                    "7b17fb0bd173f625b58636fb796407c22b3d16fc78302d79f0fd30c2fc2fc068"
                ],
                "ph" => [
                    null
                ]
            ],
            "attribution_data" => [
                "attribution_share" => "0.3"
            ],
            "custom_data" => [
                "currency" => "USD",
                "value" => "142.52"
            ],
            "original_event_data" => [
                "event_name" => "Purchase",
                "event_time" => 1754735339
            ]
        ]
    ]
];

// Send via cURL
$url = "https://graph.facebook.com/{$api_version}/{$pixel_id}/events?access_token={$access_token}";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
if (curl_errno($ch)) {
    error_log("Meta CAPI Error: " . curl_error($ch));
} else {
    error_log("Meta CAPI Response: " . $response);
}
curl_close($ch);

    
    // Send emails
    sendEmail($email, $pdf_file, $name);
    if (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) {
        sendEmail($gift_card, $pdf_file, $name, true, $name);
    }


} catch (Exception $e) {
    error_log("Payment processing error: " . $e->getMessage());
    die("Payment processing failed. Please contact support with your payment ID: " . htmlspecialchars($payment_id));
}    
    
    
    // Display enhanced confirmation page with hidden tickets section
    echo '<!DOCTYPE html>
    <html>
    <head>
    

<!-- Example: Your current tag (must match EXACTLY) -->
<meta name="facebook-domain-verification" content="xn4kuhxz3r663xt05wjrgdbmrv2ceg" />
  
  <!-- Meta Pixel Code -->
  <script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,"script",
  "https://connect.facebook.net/en_US/fbevents.js");
  fbq("init", "584945711221936");
  fbq("track", "PageView");
  </script>
  <noscript><img height="1" width="1" style="display:none"
  src="https://www.facebook.com/tr?id=584945711221936&ev=PageView&noscript=1"
  /></noscript>
  <!-- End Meta Pixel Code -->
    
        <title>Payment Confirmation | Biryani Festival</title>
        <meta property="og:title" content="Payment Confirmation | Biryani Festival" />
<meta property="og:description" content="Your payment is confirmed! Get ready for the Unlimited Biryani Feast at Hotel Paviesh Park." />

<meta property="og:image" content="https://res.cloudinary.com/dkmrwpj6c/image/upload/w_1200,h_630,c_fill/v1754132360/BAnner_e6r3eu.jpg" />




<meta property="og:url" content="https://hotelpavieshpark.in/" />
<meta property="og:type" content="website" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body { 
                font-family: "Poppins", sans-serif;
                background: linear-gradient(135deg, #fff5e6, #ffe8cc);
                padding: 20px; 
                color: #333;
            }
            .confirmation-container { 
                max-width: 800px; 
                margin: 30px auto;
                background: white;
                padding: 30px;
                border-radius: 15px;
                box-shadow: 0 15px 30px rgba(233, 150, 50, 0.15);
                border: none;
                position: relative;
                overflow: hidden;
            }
            .confirmation-container::before {
                content: "";
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 8px;
                background: linear-gradient(90deg, #ff9a3c, #ff6b6b, #ff9a3c);
            }
            .confirmation-header {
                text-align: center;
                margin-bottom: 30px;
            }
            .confirmation-header h2 {
                color: #28a745;
                margin: 0;
                font-size: 28px;
            }
            .confirmation-header p {
                color: #666;
                margin-top: 10px;
            }
            .confirmation-details {
                background: #f9f9f9;
                padding: 20px;
                border-radius: 10px;
                margin-bottom: 30px;
            }
            .detail-row {
                display: flex;
                margin-bottom: 15px;
                padding-bottom: 15px;
                border-bottom: 1px dashed #ddd;
            }
            .detail-label {
                font-weight: 600;
                color: #ff6b6b;
                width: 180px;
            }
            .detail-value {
                flex: 1;
            }
            .view-tickets-btn {
                display: block;
                text-align: center;
                background: linear-gradient(135deg, #ff9a3c, #ff6b6b);
                color: white;
                padding: 15px;
                border-radius: 10px;
                font-weight: 600;
                text-decoration: none;
                margin: 30px auto;
                max-width: 300px;
                transition: all 0.3s;
                cursor: pointer;
            }
            .view-tickets-btn:hover {
                background: linear-gradient(135deg, #ff8a2a, #ff5b5b);
                transform: translateY(-2px);
                box-shadow: 0 6px 12px rgba(255, 106, 107, 0.3);
            }
#tickets-section {
    display: none;
}
            
            .ticket-card { 
                margin-bottom: 30px; 
                background: white;
                padding: 25px;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(233, 150, 50, 0.15);
                border: none;
                position: relative;
                overflow: hidden;
            }
            .ticket-card::before {
                content: "";
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 8px;
                background: linear-gradient(90deg, #ff9a3c, #ff6b6b, #ff9a3c);
            }
            .ticket-header {
                background: linear-gradient(135deg, #ff9a3c, #ff6b6b);
                color: white;
                padding: 15px;
                border-radius: 10px;
                margin-bottom: 20px;
                text-align: center;
                box-shadow: 0 4px 15px rgba(255, 106, 107, 0.3);
            }
            .ticket-actions { 
                margin-top: 25px; 
                display: flex;
                gap: 15px;
                flex-wrap: wrap;
                justify-content: center;
            }
            .action-btn { 
                padding: 12px 20px; 
                border-radius: 8px;
                font-weight: 600;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex: 1;
                min-width: 160px;
                transition: all 0.3s;
                font-size: 16px;
                box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            }
            .download-btn { 
                background: linear-gradient(135deg, #ff9a3c, #ff6b6b);
                color: white; 
            }
            .download-btn:hover {
                background: linear-gradient(135deg, #ff8a2a, #ff5b5b);
                transform: translateY(-2px);
                box-shadow: 0 6px 12px rgba(255, 106, 107, 0.3);
            }
            .whatsapp-btn {
                background: linear-gradient(135deg, #25D366, #128C7E);
                color: white;
            }
            .whatsapp-btn:hover {
                background: linear-gradient(135deg, #1ebe57, #0e7a6d);
                transform: translateY(-2px);
                box-shadow: 0 6px 12px rgba(37, 211, 102, 0.3);
            }
            .qr-container {
                text-align: center;
                margin: 25px 0;
                padding: 20px;
                background: #f9f9f9;
                border-radius: 15px;
                border: 2px dashed #ff9a3c;
                position: relative;
            }
            .qr-container::before {
                content: "SCAN ME";
                position: absolute;
                top: -10px;
                left: 50%;
                transform: translateX(-50%);
                background: #ff9a3c;
                color: white;
                padding: 0 15px;
                border-radius: 20px;
                font-size: 14px;
                font-weight: bold;
            }
            .ticket-list {
                margin: 25px 0;
                padding: 0;
                list-style-type: none;
                counter-reset: ticket-counter;
            }
            .ticket-list li {
                padding: 12px 0 12px 40px;
                border-bottom: 1px solid #eee;
                position: relative;
                font-size: 16px;
                transition: all 0.3s;
            }
            .ticket-list li:hover {
                background: #fff9f0;
                transform: translateX(5px);
            }
            .ticket-list li:before {
                counter-increment: ticket-counter;
                content: counter(ticket-counter);
                position: absolute;
                left: 0;
                top: 50%;
                transform: translateY(-50%);
                background: linear-gradient(135deg, #ff9a3c, #ff6b6b);
                color: white;
                width: 28px;
                height: 28px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 14px;
                font-weight: bold;
                box-shadow: 0 3px 6px rgba(255, 106, 107, 0.2);
            }
            .ticket-type {
                display: inline-block;
                padding: 2px 8px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: bold;
                margin-left: 10px;
            }
            .adult-ticket {
                background: #ff9a3c;
                color: white;
            }
            .kid-ticket {
                background: #4CAF50;
                color: white;
            }
            .gift-notification {
                text-align:center; 
                margin:25px auto; 
                max-width:600px; 
                background: linear-gradient(135deg, #e8f5e9, #d4edda);
                color:#2e7d32;
                border-left: 5px solid #28a745;
                padding:18px;
                border-radius:10px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.05);
                font-weight: 600;
            }
            .powered-by {
                text-align: center;
                padding: 10px;
                color: #888;
                margin-top: 30px;
            }
            @media (max-width: 600px) {
                .ticket-actions {
                    flex-direction: column;
                }
                .action-btn {
                    width: 100%;
                }
                .ticket-card {
                    padding: 20px 15px;
                }
                .detail-row {
                    flex-direction: column;
                }
                .detail-label {
                    width: 100%;
                    margin-bottom: 5px;
                }
            }
        </style>
    </head>
    <body>
        <div class="confirmation-container">
            <div class="confirmation-header">
                <h2>🎉 Payment Successful!</h2>
                <p>Your booking has been confirmed. Below are your payment details.</p>
            </div>
            
            <div class="confirmation-details">
                <div class="detail-row">
                    <div class="detail-label">Name:</div>
                    <div class="detail-value">'.htmlspecialchars($name).'</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Mobile Number:</div>
                    <div class="detail-value">'.htmlspecialchars($mobile).'</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Email:</div>
                    <div class="detail-value">'.htmlspecialchars($email).'</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Razorpay Order ID:</div>
                    <div class="detail-value">'.htmlspecialchars($order_id).'</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Razorpay Payment ID:</div>
                    <div class="detail-value">'.htmlspecialchars($payment_id).'</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Total Amount Paid:</div>
                    <div class="detail-value">₹'.number_format($amount, 2).'</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tickets Booked:</div>
                    <div class="detail-value">'.($quantity + $kids_quantity).' ('.$quantity.' Adult, '.$kids_quantity.' Kid)</div>
                </div>
            </div>
            
            <button onclick="showTickets()" class="view-tickets-btn">View Your Tickets &raquo;</button>
            
            <div id="tickets-section">
                <h2 style="text-align: center; color: #ff6b6b; margin-bottom: 10px;">Your Tickets ('.($quantity + $kids_quantity).')</h2>
                <p style="text-align:center;color:#666;margin-top:0;">Here are your delicious biryani tickets!</p>
                
                <div class="ticket-card">
                    <div class="ticket-header">
                        <h3 style="color:white;margin:0;font-size:20px;">All Tickets Combined</h3>
                    </div>
                    
                    <div class="qr-container">
                        <img src="'.$qr_file.'" alt="Combined QR Code" width="200" style="border: 5px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <p style="margin:15px 0 0;font-weight:500;color:#666;">Present this QR code at the venue</p>
                    </div>
                    
                    <h3 style="margin:25px 0 15px;">Your Ticket Numbers:</h3>
                    <ul class="ticket-list">';
    
    foreach ($ticket_nos as $index => $ticket_no) {
        $ticket_type = ($index < $quantity) ? 'Adult' : 'Kid';
        $type_class = ($index < $quantity) ? 'adult-ticket' : 'kid-ticket';
        echo '<li style="font-weight:500;">'.$ticket_no.' <span class="ticket-type '.$type_class.'">'.$ticket_type.'</span></li>';
    }
    
    echo '</ul>
                    <div class="ticket-actions">
                        <a href="'.$pdf_file.'" download class="action-btn download-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            Download Tickets
                        </a>
                        <a href="whatsapp://send?text='.urlencode('Check out my Biryani Festival tickets! 🎟️\n\n'.
                            'Event: Biryani Festival 2025\n'.
                            'Venue: Hotel Paviesh Park, Bhavani\n'.
                            'Date: 15 August 2025\n'.
                            'Time: 6:30 PM - 9:30 PM\n'.
                            'Adult Tickets: '.$quantity.'\n'.
                            'Kid Tickets: '.$kids_quantity.'\n'.
                            'Ticket Numbers:\n'.implode("\n", array_map(function($i, $t) use ($quantity) { 
                                $type = ($i < $quantity) ? "Adult" : "Kid"; 
                                return ($i+1).'. '.$t.' ('.$type.')'; 
                            }, array_keys($ticket_nos), $ticket_nos)).'\n\n'.
                            'Download tickets: '.(isset($_SERVER['HTTPS']) ? "https" : "http").'://'.$_SERVER['HTTP_HOST'].'/'.$pdf_file).'" 
                           class="action-btn whatsapp-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1-2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                            Share via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="powered-by">
                <small>
                    POWERED BY 
                    <strong style="color: #1D204B;">
                        <span style="color: #F29C1F;">V-</span>
                        Fran
                    </strong>
                </small>
            </div>';

    if (!empty($gift_card)) {
        echo '<div class="gift-notification">
                🎁 You gifted tickets to <strong style="color:#218838;">' . htmlspecialchars($gift_card) . '</strong>. They\'ll receive them shortly!
              </div>';
    }

    echo '</div>
    <script>
        function showTickets() {
            document.getElementById("tickets-section").style.display = "block";
            document.querySelector(".view-tickets-btn").style.display = "none";
            // Smooth scroll to tickets
            document.getElementById("tickets-section").scrollIntoView({ behavior: "smooth" });
        }
    </script>
    </body>
    </html>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  
<!-- Example: Your current tag (must match EXACTLY) -->
<meta name="facebook-domain-verification" content="xn4kuhxz3r663xt05wjrgdbmrv2ceg" />
  
  <!-- Meta Pixel Code -->
  <script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,"script",
  "https://connect.facebook.net/en_US/fbevents.js");
  fbq("init", "584945711221936");
  fbq("track", "PageView");
  </script>
  <noscript><img height="1" width="1" style="display:none"
  src="https://www.facebook.com/tr?id=584945711221936&ev=PageView&noscript=1"
  /></noscript>
  <!-- End Meta Pixel Code -->
  
  
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Biryani Festival Booking</title>
  <meta property="og:title" content="Payment Confirmation | Biryani Festival" />
<meta property="og:description" content="Your payment is confirmed! Get ready for the Unlimited Biryani Feast at Hotel Paviesh Park." />
<meta property="og:image" content="https://res.cloudinary.com/dkmrwpj6c/image/upload/v1754132360/BAnner_e6r3eu.jpg" />

<meta property="og:url" content="https://hotelpavieshpark.in/" />
<meta property="og:type" content="website" />
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #ff6b6b;
      --secondary: #ff9a3c;
      --accent: #ffd166;
      --light: #fff5e6;
      --dark: #333;
    }
    
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #fff5e6, #ffe8cc );
      margin: 0;
      padding: 20px;
      color: var(--dark);
      min-height: 100vh;
    }
    
    .container {
      max-width: 500px;
      margin: 30px auto;
      background: white;
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 15px 30px rgba(233, 150, 50, 0.15);
      border: none;
      position: relative;
      overflow: hidden;
    }
    
    .container::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 8px;
      background: linear-gradient(90deg, var(--secondary), var(--primary), var(--secondary));
    }
    
    h1 {
      color: var(--primary);
      text-align: center;
      margin-bottom: 25px;
      font-weight: 700;
      position: relative;
      display: inline-block;
      width: 100%;
    }
    
    h1::after {
      content: "";
      position: absolute;
      bottom: -10px;
      left: 50%;
      transform: translateX(-50%);
      width: 80px;
      height: 4px;
      background: linear-gradient(90deg, var(--secondary), var(--primary));
      border-radius: 2px;
    }
    
    .food-icon {
      font-size: 28px;
      vertical-align: middle;
      margin-right: 10px;
      color: var(--secondary);
    }
    
    .form-group {
      margin-bottom: 22px;
      position: relative;
    }
    
    label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: var(--primary);
      font-size: 15px;
    }
    
    input {
      width: 100%;
      padding: 14px;
      border: 2px solid #eee;
      border-radius: 10px;
      font-size: 16px;
      box-sizing: border-box;
      transition: all 0.3s;
      font-family: 'Poppins', sans-serif;
    }
    
    input:focus {
      border-color: var(--secondary);
      outline: none;
      box-shadow: 0 0 0 3px rgba(255, 154, 60, 0.2);
    }
    
    button {
      background: linear-gradient(135deg, var(--secondary), var(--primary));
      color: white;
      border: none;
      padding: 16px;
      width: 100%;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      font-family: 'Poppins', sans-serif;
      box-shadow: 0 4px 15px rgba(255, 106, 107, 0.3);
      margin-top: 10px;
    }
    
    button:hover {
      background: linear-gradient(135deg, #ff8a2a, #ff5b5b);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(255, 106, 107, 0.4);
    }
    
    #amount {
      font-weight: bold;
      color: var(--primary);
      font-size: 20px;
    }
    
    #confirmationModal {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      display: none;
      align-items: center;
      justify-content: center;
      z-index: 1000;
    }
    
    .modal-content {
      background: white;
      padding: 30px;
      border-radius: 15px;
      max-width: 400px;
      width: 90%;
      box-shadow: 0 15px 30px rgba(0,0,0,0.1);
      border-top: 5px solid var(--primary);
    }
    
    .modal-title {
      color: var(--primary);
      margin-top: 0;
      text-align: center;
      font-weight: 700;
    }
    
    .confirm-btn {
      background: linear-gradient(135deg, #28a745, #218838);
      margin-top: 20px;
      box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
    }
    
    .confirm-btn:hover {
      background: linear-gradient(135deg, #218838, #1e7e34);
    }
    
    .cancel-btn {
      background: linear-gradient(135deg, #dc3545, #c82333);
      margin-top: 15px;
      box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
    }
    
    .cancel-btn:hover {
      background: linear-gradient(135deg, #c82333, #bd2130);
    }
    
    .event-info {
      background: #fef9e7;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 25px;
      border-left: 5px solid var(--accent);
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .event-info h3 {
      color: var(--secondary);
      margin-top: 0;
      font-size: 18px;
      border-bottom: 2px dashed var(--accent);
      padding-bottom: 8px;
      display: inline-block;
    }
    
    .event-info p {
      margin: 8px 0;
      color: #555;
    }
    
    .event-info p strong {
      color: var(--primary);
    }
    
    .tickets-left {
      text-align: center; 
      margin-bottom: 25px; 
      font-size: 18px; 
      color: var(--primary); 
      font-weight: 600;
      background: rgba(255, 107, 107, 0.1);
      padding: 12px;
      border-radius: 8px;
      border-left: 4px solid var(--primary);
    }
    
    @media (max-width: 600px) {
      .container {
        padding: 25px 20px;
      }
      
      h1 {
        font-size: 24px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <h1><span class="food-icon">🍛</span>Unlimited Biryani Feast 2.0</h1>
    <form id="bookingForm" onsubmit="return validateForm()">
      <div class="form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" placeholder="Enter your full name" required>
      </div>
      <div class="form-group">
        <label for="mobile">WhatsApp Number</label>
        <input type="tel" id="mobile" name="mobile" placeholder="Enter 10-digit WhatsApp number" pattern="[0-9]{10}" required>
      </div>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required>
      </div>
      <div class="form-group">
        <label for="quantity">Adult Tickets </label>
        <input type="number" id="quantity" name="quantity" min="1"  max="8" value="1" oninput="calculateTotal()" required>
      </div>
      <div class="form-group">
        <label for="kids_quantity">Kid Tickets</label>
        <input type="number" id="kids_quantity" name="kids_quantity" min="0" max="4" value="0" oninput="calculateTotal()">
      </div>
      
      <div class="form-group">
        <label for="coupon_code">Coupon Code (Optional)</label>
        <input type="text" id="coupon_code" name="coupon_code" placeholder="Enter coupon code if any" oninput="calculateTotal()">
      </div>
      
      <div style="text-align: center; font-weight: bold; font-size: 15px; margin-top: 15px; margin-bottom: 20px;">
        Total Amount: ₹<span id="amount"></span>
      </div>
      
      <div class="form-group" style="text-align: center; margin-bottom: 20px;">
        <label for="gift_card" style="color: red; display: block; margin-bottom: 5px;">
          Enter Your Gift Email (Optional)
        </label>
        <input type="text" id="gift_card" name="gift_card" placeholder="Enter your gmail (if any)" style="width: 80%; padding: 8px; font-size: 14px;">
      </div>

      <button type="button" onclick="payNow()">Book Now</button>
    </form>
  </div>

  <div id="confirmationModal">
    <div class="modal-content">
      <h3 class="modal-title">Confirm Your Booking</h3>
      <p><strong>Name:</strong> <span id="confirm_name"></span></p>
      <p><strong>Mobile:</strong> <span id="confirm_mobile"></span></p>
      <p><strong>Email:</strong> <span id="confirm_email"></span></p>
      <p><strong>Adults:</strong> <span id="confirm_quantity">0</span></p>
      <p><strong>Kids:</strong> <span id="confirm_kids">0</span></p>
      <p><strong>Total Amount:</strong> ₹<span id="confirm_amount">0</span></p>

      <button class="confirm-btn" onclick="proceedToPayment()">Confirm & Pay</button>
      <button class="cancel-btn" onclick="closeModal()">Cancel</button>
    </div>
  </div>
  <div style="text-align: center; padding: 10px; color: #888;">
    <small>
      POWERED BY 
      <strong style="color: #1D204B;">
        <span style="color: #F29C1F;">V-</span>
        Fran
      </strong>
    </small>
  </div>

<script>
  function validateForm() {
    const adultQuantity = parseInt(document.getElementById('quantity').value);

    if (isNaN(adultQuantity) || adultQuantity < 1) {
      alert("❗️ At least one adult ticket is required.");
      return false; // block form
    }

    return true; // allow form
  }
  
  function validateQuantity() {
    const quantityInput = document.getElementById('quantity');
    const quantity = parseInt(quantityInput.value);

    if (quantity > 12) {
      alert('Maximum 12 tickets can be booked at a time. Please reduce the quantity.');
      quantityInput.value = 12;
      calculateTotal();
      return false;
    }
    return true;
  }

  let bookingData = {};

  function calculateTotal() {
    let adultQty = parseInt(document.getElementById('quantity').value) || 0;
    let kidQty = parseInt(document.getElementById('kids_quantity').value) || 0;
    let couponCode = document.getElementById('coupon_code').value.trim();

    // Get today's date in YYYY-MM-DD format
    let today = new Date();
    let yyyy = today.getFullYear();
    let mm = String(today.getMonth() + 1).padStart(2, '0');
    let dd = String(today.getDate()).padStart(2, '0');
    let dateStr = `${yyyy}-${mm}-${dd}`;

    // Default prices
    let adultPrice = 499;
    let kidPrice = 249;

    // Check if coupon code is valid
    const hasCoupon = couponCode.toUpperCase() === 'HP15';

    if (dateStr >= '2025-07-31' && dateStr <= '2025-08-03') {
      adultPrice = 499;
      kidPrice = 249;
    } else if (dateStr >= '2025-08-04' && dateStr <= '2025-08-06') {
      adultPrice = Math.round(499 * 0.75); // 25% off
      kidPrice = Math.round(249 * 0.75);
    } else if (dateStr >= '2025-08-07' && dateStr <= '2025-08-14') {
      adultPrice = Math.round(499 * 0.90); // 10% off
      kidPrice = Math.round(249 * 0.90);
    }

    // Apply coupon discount if valid (25% off original price)
    if (hasCoupon) {
      adultPrice = Math.round(499 * 0.75); // 25% off original price
      kidPrice = Math.round(249 * 0.75);   // 25% off original price
    }

    let total = (adultQty * adultPrice) + (kidQty * kidPrice);
    document.getElementById('amount').innerText = Math.round(total);
  }

  function payNow() {
    if (!validateQuantity()) return;

    let form = document.getElementById('bookingForm');
    let fd = new FormData(form);

    let adultQty = parseInt(fd.get('quantity')) || 0;
    let kidQty = parseInt(fd.get('kids_quantity')) || 0;
    let couponCode = fd.get('coupon_code')?.trim() || '';

    // Calculate prices based on coupon or date
    let adultPrice, kidPrice;
    const hasCoupon = couponCode.toUpperCase() === 'HP15';
    
    if (hasCoupon) {
      adultPrice = Math.round(499 * 0.75); // 25% off original price
      kidPrice = Math.round(249 * 0.75);   // 25% off original price
    } else {
      // Date-based pricing
      const today = new Date();
      const yyyy = today.getFullYear();
      const mm = String(today.getMonth() + 1).padStart(2, '0');
      const dd = String(today.getDate()).padStart(2, '0');
      const dateStr = `${yyyy}-${mm}-${dd}`;

      if (dateStr >= '2025-07-31' && dateStr <= '2025-08-03') {
        adultPrice = 499;
        kidPrice = 249;
      } else if (dateStr >= '2025-08-04' && dateStr <= '2025-08-06') {
        adultPrice = Math.round(499 * 0.75); // 25% off
        kidPrice = Math.round(249 * 0.75);
      } else if (dateStr >= '2025-08-07' && dateStr <= '2025-08-14') {
        adultPrice = Math.round(499 * 0.90); // 10% off
        kidPrice = Math.round(249 * 0.90);
      } else {
        adultPrice = 499;
        kidPrice = 249;
      }
    }

    let totalAmount = (adultQty * adultPrice) + (kidQty * kidPrice);

    bookingData = {
      name: fd.get('name'),
      mobile: fd.get('mobile'),
      email: fd.get('email'),
      quantity: adultQty,
      kids_quantity: kidQty,
      amount: Math.round(totalAmount),
      gift_card: fd.get('gift_card')?.trim(),
      coupon_code: couponCode
    };

    // Validate inputs
    if (!/^\d{10}$/.test(bookingData.mobile)) {
      alert('Please enter a valid 10-digit WhatsApp number');
      return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(bookingData.email)) {
      alert('Please enter a valid email address');
      return;
    }

    // Fill modal with correct data
    document.getElementById('confirm_name').innerText = bookingData.name;
    document.getElementById('confirm_mobile').innerText = bookingData.mobile;
    document.getElementById('confirm_email').innerText = bookingData.email;
    document.getElementById('confirm_quantity').innerText = bookingData.quantity;
    document.getElementById('confirm_kids').innerText = bookingData.kids_quantity;
    document.getElementById('confirm_amount').innerText = bookingData.amount;

    // Show modal
    document.getElementById('confirmationModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('confirmationModal').style.display = 'none';
  }

  function proceedToPayment() {
    closeModal();
    let form = document.getElementById('bookingForm');
    let fd = new FormData(form);

    // Include coupon code in booking data
    bookingData.coupon_code = document.getElementById('coupon_code').value.trim();

    // If gift card is present, bypass Razorpay
    const giftCard = fd.get('gift_card')?.trim();
    if (giftCard && giftCard.toUpperCase() === 'GIFT2025') {
      fd.append('razorpay_payment_id', 'GIFT-CARD');
      fetch('', {
        method: 'POST',
        body: fd
      }).then(res => res.text()).then(html => document.body.innerHTML = html);
      return;
    }

    // Else: proceed to Razorpay
    let amountInPaise = bookingData.amount * 100;
    let options = {
      "key": "<?= $key_id ?>",
      "amount": amountInPaise,
      "currency": "INR",
      "name": "Biryani Festival Booking",
      "description": "Delicious Biryani Meal Tickets",
      "handler": function (response) {
        fd.append('razorpay_payment_id', response.razorpay_payment_id);
        fetch('', {
          method: 'POST',
          body: fd
        }).then(res => res.text()).then(html => document.body.innerHTML = html);
      },
      "prefill": {
        "name": bookingData.name,
        "email": bookingData.email,
        "contact": bookingData.mobile
      },
      "theme": {
        "color": "#e67e22"
      }
    };
    let rzp = new Razorpay(options);
    rzp.open();
  }

  // Initialize total amount on page load
  window.onload = calculateTotal;
  function showTickets() {
    document.getElementById("tickets-section").style.display = "block";
    document.querySelector(".view-tickets-btn").style.display = "none";
    // Smooth scroll to tickets
    document.getElementById("tickets-section").scrollIntoView({ behavior: "smooth" });
}
</script>

</body>
</html>