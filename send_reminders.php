<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/vendor/phpmailer/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Database Configuration
$host = 'localhost';
$db = 'hotelpavieshpark_briyani_booking';
$user = 'hotelpavieshpark_admin';
$pass = 'Developer@2025';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Email Configuration
$gmail = "noreplyvfran@hotelpavieshpark.in";
$app_password = "Vfrandigital@2025";

// Function to send reminder email
function sendReminderEmail($to, $name, $ticket_details) {
    global $gmail, $app_password;
    
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'localhost';
        $mail->SMTPAuth = false;
        $mail->Port = 25;

        $mail->setFrom($gmail, 'Biryani Festival Reminder');
        $mail->addAddress($to);
        
        $mail->CharSet = 'UTF-8';
        $mail->Subject = "🚀 Reminder: Unlimited Biryani Feast!";
        
$email_body = "Hello $name,\n\n";
$email_body .= "We're excited to remind you about the Unlimited Biryani Feast happening TODAY \n\n";
$email_body .= "📅 Date: 15th August 2025\n";
$email_body .= "⏰ Time: 6:30 PM - 9:30 PM\n";
$email_body .= "📍 Venue: Hotel Paviesh Park, Bhavani\n\n";
$email_body .= "Your Ticket Details:\n";
$email_body .= "-------------------\n";
$email_body .= $ticket_details;
$email_body .= "\n\nPlease bring this email or your ticket PDF for entry.\n";
$email_body .= "We look forward to serving you delicious biryanis!\n\n";
$email_body .= "Warm regards,\nThe Hotel Paviesh Park Team";

        
        $mail->Body = $email_body;
        $mail->send();
        
        return true;
    } catch (Exception $e) {
        error_log("Reminder Email Error for $to: {$mail->ErrorInfo}");
        return false;
    }
}

// Get all unique email addresses from bookings
$query = "SELECT DISTINCT email FROM tickets";
$result = $conn->query($query);

$success_count = 0;
$error_count = 0;

while ($row = $result->fetch_assoc()) {
    $email = $row['email'];
    
    // Get all tickets for this email
    $ticket_query = $conn->prepare("
        SELECT name, ticket_number, quantity, kids_quantity 
        FROM tickets 
        WHERE email = ? 
        GROUP BY order_id
    ");
    $ticket_query->bind_param("s", $email);
    $ticket_query->execute();
    $ticket_result = $ticket_query->get_result();
    
    if ($ticket_row = $ticket_result->fetch_assoc()) {
        $name = $ticket_row['name'];
        $ticket_details = "";
        
        // Get all tickets for this order
        $all_tickets_query = $conn->prepare("
            SELECT ticket_number, quantity, kids_quantity 
            FROM tickets 
            WHERE email = ? 
            ORDER BY id
        ");
        $all_tickets_query->bind_param("s", $email);
        $all_tickets_query->execute();
        $all_tickets_result = $all_tickets_query->get_result();
        
        $adult_count = 0;
        $kid_count = 0;
        $ticket_numbers = [];
        
        while ($ticket = $all_tickets_result->fetch_assoc()) {
            if ($ticket['quantity'] > 0) {
                $adult_count += $ticket['quantity'];
            }
            if ($ticket['kids_quantity'] > 0) {
                $kid_count += $ticket['kids_quantity'];
            }
            $ticket_numbers[] = $ticket['ticket_number'];
        }
        
        $ticket_details .= "Adult Tickets: $adult_count\n";
        $ticket_details .= "Kid Tickets: $kid_count\n";
        $ticket_details .= "Ticket Numbers:\n";
        
        foreach ($ticket_numbers as $index => $number) {
            $ticket_details .= ($index+1) . ". $number\n";
        }
        
        // Send reminder email
        if (sendReminderEmail($email, $name, $ticket_details)) {
            $success_count++;
            echo "Sent reminder to $email<br>";
        } else {
            $error_count++;
            echo "Failed to send to $email<br>";
        }
    }
}

echo "<h2>Reminder Email Summary</h2>";
echo "Successfully sent: $success_count emails<br>";
echo "Failed to send: $error_count emails<br>";

$conn->close();
?>