<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// ------------------ MAIL FUNCTION ------------------
function sendMail($toEmail, $toName, $subject, $body) {
    $mail = new PHPMailer(true);

    // Enable SMTP debug logging to file
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = function($str, $level) {
        file_put_contents(__DIR__ . '/smtp_debug.log', gmdate('Y-m-d H:i:s') . " [$level] $str\n", FILE_APPEND);
    };

    try {
        // SMTP config
        $mail->isSMTP();
        $mail->Host       = 'mail.hotelpavieshpark.in';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'noreplyvfran@hotelpavieshpark.in';
        $mail->Password   = 'Vfrandigital@2025';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
        $mail->Port       = 465;

        // Recipients
        $mail->setFrom('noreplyvfran@hotelpavieshpark.in', 'V-Fran Test');
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        echo "✅ Mail sent to $toEmail<br>";
    } catch (Exception $e) {
        echo "❌ Mail could not be sent. Error: {$mail->ErrorInfo}<br>";
    }
}

// ------------------ TEST CASES ------------------
echo "<h3>Testing Email Sending...</h3>";

// Assigned → to Staff
sendMail(
    "sonikaakm@gmail.com",    // change to your test email
    "Designer Staff",
    "Test: Order #1001 Assigned",
    "Hello Designer,\n\nOrder #1001 has been assigned to you.\n\nThanks,\nTeam V-Fran"
);

// Progress → to Customer
sendMail(
    "sonikaakm@gmail.com",    // change to your test email
    "Customer One",
    "Test: Order #1001 Started",
    "Hello Customer,\n\nYour order #1001 is now in progress.\n\nThanks,\nTeam V-Fran"
);

// Completed → to Customer
sendMail(
    "sonikaakm@gmail.com",    // change to your test email
    "Customer One",
    "Test: Order #1001 Completed",
    "Hello Customer,\n\nYour order #1001 has been completed.\n\nThanks,\nTeam V-Fran"
);

echo "<p>Check your mailbox and see <code>smtp_debug.log</code> for details.</p>";
?>
