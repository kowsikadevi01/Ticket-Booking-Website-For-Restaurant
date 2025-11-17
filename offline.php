<?php
require_once __DIR__ . '/vendor/FPDF-master/fpdf.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Database Configuration
$host = 'localhost';
$db = 'oqmsvnaf_briyani_booking';
$user = 'oqmsvnaf_admin';
$pass = 'Developer@2025';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Set total tickets
$total_tickets = 1000;

// Count already booked
$result = $conn->query("SELECT COUNT(*) AS booked FROM tickets");
$row = $result->fetch_assoc();
$booked_tickets = $row['booked'] ?? 0;
// Pass tickets sold count to JavaScript

echo '<script>var totalSold = ' . $booked_tickets . ';</script>';

// Calculate remaining
$remaining_tickets = $total_tickets - $booked_tickets;
if ($remaining_tickets < 0) $remaining_tickets = 0;

// Payment and Email Configuration
$key_id = "rzp_test_6IXLYjzrhmfYxi";
$gmail = "noreplyvfran@vfran.com";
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $mobile = $_POST['mobile'];
    $email = $_POST['email'];
    $quantity = (int) $_POST['quantity'];
    $kids_quantity = (int) ($_POST['kids_quantity'] ?? 0);
   $adult_price = 149;
$kid_price = 99;

$amount = ($quantity * $adult_price) + ($kids_quantity * $kid_price);

    $payment_id = $_POST['razorpay_payment_id'];
    
    $gift_card = isset($_POST['gift_card']) ? trim($_POST['gift_card']) : '';

    // Validate inputs
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) die("Invalid email format");
    if (!preg_match('/^[0-9]{10}$/', $mobile)) die("Invalid mobile number");

    $ticket_nos = [];
    $total_tickets = $quantity + $kids_quantity;
    
// Insert adult tickets (quantity = 1 for each adult)
for ($i = 1; $i <= $quantity; $i++) {
    $gift_email = (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) ? $gift_card : null;
    
    $stmt = $conn->prepare("INSERT INTO tickets (
        name, mobile, email, amount, razorpay_payment_id, 
        gift_email, quantity, kids_quantity, ticket_number
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $adult_qty = 1; // 1 adult per ticket
    $kid_qty = 0;   // 0 kids per ticket
    $ticket_no_temp = null;
    $stmt->bind_param(
        "sssdssiis", 
        $name, 
        $mobile, 
        $email, 
        $amount, 
        $payment_id, 
        $gift_email,
        $adult_qty,
        $kid_qty,
        $ticket_no_temp
    );

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    $ticket_id = $conn->insert_id;
    $ticket_no = strtoupper("BIRY-".str_pad($ticket_id, 4, "0", STR_PAD_LEFT));
    $ticket_nos[] = $ticket_no;
    $conn->query("UPDATE tickets SET ticket_number = '$ticket_no' WHERE id = $ticket_id");
}

// Insert kid tickets (kids_quantity = 1 for each child)
for ($i = 1; $i <= $kids_quantity; $i++) {
    $gift_email = (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) ? $gift_card : null;
    
    $stmt = $conn->prepare("INSERT INTO tickets (
        name, mobile, email, amount, razorpay_payment_id, 
        gift_email, quantity, kids_quantity, ticket_number
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $adult_qty = 0; // 0 adults per ticket
    $kid_qty = 1;   // 1 kid per ticket
    $ticket_no_temp = null;
    $stmt->bind_param(
        "sssdssiis", 
        $name, 
        $mobile, 
        $email, 
        $amount, 
        $payment_id, 
        $gift_email,
        $adult_qty,
        $kid_qty,
        $ticket_no_temp
    );

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    $ticket_id = $conn->insert_id;
    $ticket_no = strtoupper("BIRY-".str_pad($ticket_id, 4, "0", STR_PAD_LEFT));
    $ticket_nos[] = $ticket_no;
    $conn->query("UPDATE tickets SET ticket_number = '$ticket_no' WHERE id = $ticket_id");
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
    
    // Send emails
    sendEmail($email, $pdf_file, $name);
    if (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) {
        sendEmail($gift_card, $pdf_file, $name, true, $name);
    }

    // Display success page
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Your Biryani Festival Tickets</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            body { 
                font-family: "Poppins", sans-serif;
                background: linear-gradient(135deg, #fff5e6, #ffe8cc);
                padding: 20px; 
                color: #333;
            }
            .tickets-container { 
                max-width: 800px; 
                margin: 0 auto;
                animation: fadeIn 0.5s ease-in-out;
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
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
            .success-message {
                text-align: center;
                margin-bottom: 30px;
                padding: 20px;
                background: linear-gradient(135deg, #d4edda, #c3e6cb);
                color: #155724;
                border-radius: 10px;
                border-left: 5px solid #28a745;
                box-shadow: 0 5px 15px rgba(0,0,0,0.05);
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
            h2 {
                color: #ff6b6b;
                text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
            }
            h3 {
                color: #ff9a3c;
                border-bottom: 2px dashed #ff9a3c;
                padding-bottom: 8px;
                display: inline-block;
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
            }
        </style>
    </head>
    <body>
    <div class="tickets-container">
        <div class="success-message">
            <h2 style="margin:0;color:#28a745;">🎉 Booking Successful!</h2>
            <p style="margin:10px 0 0;font-size:16px;">Your tickets have been booked. Details have been sent to your email.</p>
        </div>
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
                    'Time: 6:00 PM - 9:30 PM\n'.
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
        
        <div style="text-align: center; padding: 10px; color: #888;">
            <small>
                POWERED BY 
                <strong style="color: #1D204B;">
                    <span style="color: #F29C1F;">V-</span>
                    Fran
                </strong>
            </small>
        </div>';

    if (!empty($gift_card) && filter_var($gift_card, FILTER_VALIDATE_EMAIL)) {
        echo '<div class="gift-notification">
                🎁 You gifted tickets to <strong style="color:#218838;">' . htmlspecialchars($gift_card) . '</strong>. They\'ll receive them shortly!
              </div>';
    }

    echo '</div>
    </body>
    </html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Unlimited Biryani Feast 2.0</title>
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
    <form id="bookingForm">
      <div class="form-group">
          <div class="tickets-left">
            🎟️ Only <?= $remaining_tickets ?> tickets left!
          </div>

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
        <label for="quantity">Adult Tickets</label>
        <input type="number" id="quantity" name="quantity" min="1"  max="8" value="1" oninput="calculateTotal()" required>
      </div>
      <div class="form-group">
        <label for="kids_quantity">Kid Tickets (6-12 yrs)</label>
        <input type="number" id="kids_quantity" name="kids_quantity" min="0" max="4" value="0" oninput="calculateTotal()">
      </div>
      
      <div style="text-align: center; font-weight: bold; font-size: 15px; margin-top: 15px; margin-bottom: 20px;">
        Total Amount: ₹<span id="amount">499</span>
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
function validateQuantity() {
    const adultQty = parseInt(document.getElementById('quantity').value) || 0;
    const kidQty = parseInt(document.getElementById('kids_quantity').value) || 0;
    const totalQty = adultQty + kidQty;
    const remaining = <?= $remaining_tickets ?>;

    if (totalQty > remaining) {
        alert(`Only ${remaining} tickets remaining! Please reduce your quantity.`);
        return false;
    }
    
    if (totalQty > 12) {
        alert('Maximum 12 tickets can be booked at a time.');
        return false;
    }
    
    return true;
}



function calculateTotal() {
    let adultQty = parseInt(document.getElementById('quantity').value) || 0;
    let kidQty = parseInt(document.getElementById('kids_quantity').value) || 0;
    let totalQty = adultQty + kidQty;

    let workingAdult = adultQty;
    let workingKid = kidQty;

    let totalAmount = 0;
    let remaining = totalQty;
    let tempSold = totalSold; // Now using the actual value from server

    const slabs = [
        { limit: 500, adult: 375, kid: 187 },
        { limit: 800, adult: 449, kid: 224 },
        { limit: 1000, adult: 499, kid: 249 }
    ];

    for (let slab of slabs) {
        if (tempSold >= slab.limit) continue;

        let available = slab.limit - tempSold;
        let slabQty = Math.min(remaining, available);

        let slabAdultQty = Math.min(slabQty, workingAdult);
        let slabKidQty = Math.min(slabQty - slabAdultQty, workingKid);

        totalAmount += (slabAdultQty * slab.adult) + (slabKidQty * slab.kid);

        workingAdult -= slabAdultQty;
        workingKid -= slabKidQty;
        remaining -= (slabAdultQty + slabKidQty);
        tempSold += (slabAdultQty + slabKidQty);

        if (remaining <= 0) break;
    }

    document.getElementById('amount').innerText = totalAmount;
}

  let bookingData = {};

function payNow() {
    if (!validateQuantity()) return;

    let form = document.getElementById('bookingForm');
    let fd = new FormData(form);

    let adultQty = parseInt(fd.get('quantity')) || 0;
    let kidQty = parseInt(fd.get('kids_quantity')) || 0;
    let totalQty = adultQty + kidQty;

    // Use separate working copies
    let workingAdult = adultQty;
    let workingKid = kidQty;

    let totalAmount = 0;
    let remaining = totalQty;
    let tempSold = totalSold;

    const slabs = [
      { limit: 500, adult: 375, kid: 187 },
      { limit: 800, adult: 449, kid: 224 },
      { limit: 1000, adult: 499, kid: 249 }
    ];

    for (let slab of slabs) {
      if (tempSold >= slab.limit) continue;

      let available = slab.limit - tempSold;
      let slabQty = Math.min(remaining, available);

      let slabAdultQty = Math.min(slabQty, workingAdult);
      let slabKidQty = Math.min(slabQty - slabAdultQty, workingKid);

      totalAmount += (slabAdultQty * slab.adult) + (slabKidQty * slab.kid);

      workingAdult -= slabAdultQty;
      workingKid -= slabKidQty;
      remaining -= (slabAdultQty + slabKidQty);
      tempSold += (slabAdultQty + slabKidQty);

      if (remaining <= 0) break;
    }

    bookingData = {
      name: fd.get('name'),
      mobile: fd.get('mobile'),
      email: fd.get('email'),
      quantity: adultQty,
      kids_quantity: kidQty,
      amount: totalAmount,
      gift_card: fd.get('gift_card')?.trim()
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

    // Fill modal
    document.getElementById('confirm_name').innerText = bookingData.name;
    document.getElementById('confirm_mobile').innerText = bookingData.mobile;
    document.getElementById('confirm_email').innerText = bookingData.email;
    document.getElementById('confirm_quantity').innerText = bookingData.quantity;
    document.getElementById('confirm_kids').innerText = bookingData.kids_quantity;
    document.getElementById('confirm_amount').innerText = bookingData.amount;

    document.getElementById('confirmationModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('confirmationModal').style.display = 'none';
  }

  function proceedToPayment() {
    closeModal();
    let form = document.getElementById('bookingForm');
    let fd = new FormData(form);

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
</script>

</body>
</html> 