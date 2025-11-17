<?php
// ==================== CONFIG ====================
$db_host = "localhost"; 
$db_user = "hotelpavieshpark_admin"; 
$db_pass = "Developer@2025"; 
$db_name = "hotelpavieshpark_briyani_booking";

$smtp_host = "smtp.hotelpavieshpark.in"; // Your SMTP server
$smtp_user = "noreplyvfran@hotelpavieshpark.in"; // SMTP username (email)
$smtp_pass = "Vfrandigital@2025";// SMTP password
$smtp_port = 587;                    // Usually 587 (TLS) or 465 (SSL)

// ==================== LIBRARIES ====================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'fpdf/fpdf.php';

// ==================== DATABASE CONNECT ====================
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// ==================== FETCH EMAILS FOR SPECIFIC DATE ====================
$today = date('2025-08-14'); 
$sql = "SELECT id, name, email, ticket_id, event_date 
        FROM tickets 
        WHERE ticket_id IS NOT NULL 
        AND event_date = DATE_ADD('$today', INTERVAL 1 DAY)"; // 1 day before event

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $mail = new PHPMailer(true);

    // SMTP SETTINGS
    $mail->isSMTP();
    $mail->Host       = $smtp_host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_user;
    $mail->Password   = $smtp_pass;
    $mail->SMTPSecure = 'tls';
    $mail->Port       = $smtp_port;
    $mail->setFrom($smtp_user, 'Ticket System');
    $mail->isHTML(true);
    $mail->Subject = 'Your Event Ticket Reminder';

    while ($row = $result->fetch_assoc()) {
        $email = $row['email'];
        $name  = $row['name'];
        $ticket_id = $row['ticket_id'];
        $event_date = $row['event_date'];

        // ====== CREATE PDF ======
        $pdf = new FPDF();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(0, 10, 'Event Ticket Reminder', 0, 1, 'C');
        $pdf->SetFont('Arial', '', 12);
        $pdf->Cell(0, 10, "Name: $name", 0, 1);
        $pdf->Cell(0, 10, "Ticket ID: $ticket_id", 0, 1);
        $pdf->Cell(0, 10, "Event Date: $event_date", 0, 1);
        $pdf_file = __DIR__ . "/ticket_$ticket_id.pdf";
        $pdf->Output($pdf_file, 'F');

        // ====== SEND EMAIL ======
        try {
            $mail->clearAddresses();
            $mail->addAddress($email, $name);
            $mail->Body = "Hello $name,<br>Your event is scheduled on <b>$event_date</b>.<br>Your ticket is attached.<br>Thank you.";
            $mail->addAttachment($pdf_file);
            $mail->send();
            echo "Reminder sent to $email<br>";
        } catch (Exception $e) {
            echo "Failed to send to $email: {$mail->ErrorInfo}<br>";
        }

        unlink($pdf_file); // delete temp PDF
    }
} else {
    echo "No tickets found for reminder date.";
}

$conn->close();
