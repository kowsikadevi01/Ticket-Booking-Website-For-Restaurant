<?php
// mail_functions.php - Email Functionality
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Email Configuration
define('MAIL_FROM', 'noreplyvfran@hotelpavieshpark.in');
define('MAIL_FROM_NAME', 'Biryani Festival Booking');
define('MAIL_SMTP_HOST', 'localhost');
define('MAIL_SMTP_PORT', 25);
define('MAIL_SMTP_AUTH', false);

/**
 * Send booking confirmation email
 */
function sendBookingEmail($to, $pdf_file, $name, $isGift = false, $giftedBy = '') {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = MAIL_SMTP_HOST;
        $mail->SMTPAuth   = MAIL_SMTP_AUTH;
        $mail->Port       = MAIL_SMTP_PORT;
        
        // Recipients
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        
        if ($isGift) {
            $mail->Subject = "🎉 You've received Biryani Festival Tickets from $giftedBy!";
            $mail->Body    = buildGiftEmailBody($giftedBy);
            $mail->AltBody = strip_tags(buildGiftEmailBody($giftedBy));
        } else {
            $mail->Subject = "Your Biryani Festival Tickets - $name";
            $mail->Body    = buildConfirmationEmailBody($name);
            $mail->AltBody = strip_tags(buildConfirmationEmailBody($name));
        }
        
        // Attach PDF
        if (file_exists($pdf_file)) {
            $mail->addAttachment($pdf_file, 'Biryani_Festival_Tickets.pdf');
        }
        
        $mail->send();
        log_email_success($to, $isGift ? 'gift' : 'confirmation');
        return true;
    } catch (Exception $e) {
        log_email_error($to, $e->getMessage());
        return false;
    }
}

/**
 * Build HTML email body for confirmation
 */
function buildConfirmationEmailBody($name) {
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .header { color: #e67e22; font-size: 24px; margin-bottom: 20px; }
        .details { margin: 15px 0; }
        .footer { margin-top: 30px; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <div class="header">🎉 Thank you for your booking, $name!</div>
    
    <div class="details">
        <p>Your tickets for the Unlimited Biryani Feast 2.0 are attached to this email.</p>
        <p><strong>Event Details:</strong></p>
        <ul>
            <li><strong>Date:</strong> 15th August 2025</li>
            <li><strong>Time:</strong> 6:00 PM - 9:30 PM</li>
            <li><strong>Venue:</strong> Hotel Paviesh Park, Bhavani</li>
        </ul>
    </div>
    
    <p>Present the attached PDF with QR code at the venue for entry.</p>
    
    <div class="footer">
        <p>If you have any questions, please contact our support team.</p>
        <p>POWERED BY <strong style="color: #1D204B;"><span style="color: #F29C1F;">V-</span>Fran</strong></p>
    </div>
</body>
</html>
HTML;
}

/**
 * Build HTML email body for gift tickets
 */
function buildGiftEmailBody($giftedBy) {
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .header { color: #e67e22; font-size: 24px; margin-bottom: 20px; }
        .gift-notice { background: #f8f8f8; padding: 15px; border-left: 4px solid #e67e22; }
        .details { margin: 15px 0; }
        .footer { margin-top: 30px; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <div class="header">🎁 You've received a delicious gift!</div>
    
    <div class="gift-notice">
        <p><strong>$giftedBy</strong> has gifted you tickets to the Unlimited Biryani Feast 2.0!</p>
    </div>
    
    <div class="details">
        <p>Your tickets are attached to this email.</p>
        <p><strong>Event Details:</strong></p>
        <ul>
            <li><strong>Date:</strong> 15th August 2025</li>
            <li><strong>Time:</strong> 6:00 PM - 9:30 PM</li>
            <li><strong>Venue:</strong> Hotel Paviesh Park, Bhavani</li>
        </ul>
    </div>
    
    <p>Present the attached PDF with QR code at the venue for entry.</p>
    
    <div class="footer">
        <p>If you have any questions, please contact our support team.</p>
        <p>POWERED BY <strong style="color: #1D204B;"><span style="color: #F29C1F;">V-</span>Fran</strong></p>
    </div>
</body>
</html>
HTML;
}

/**
 * Log successful email delivery
 */
function log_email_success($recipient, $type) {
    $log = sprintf(
        "[%s] Email sent successfully | Type: %s | To: %s\n",
        date('Y-m-d H:i:s'),
        $type,
        $recipient
    );
    file_put_contents(__DIR__ . '/logs/mail_success.log', $log, FILE_APPEND);
}

/**
 * Log email errors
 */
function log_email_error($recipient, $error) {
    $log = sprintf(
        "[%s] Email failed | To: %s | Error: %s\n",
        date('Y-m-d H:i:s'),
        $recipient,
        $error
    );
    file_put_contents(__DIR__ . '/logs/mail_errors.log', $log, FILE_APPEND);
}

/**
 * Send admin notification for failed payments
 */
function sendPaymentFailedAlert($paymentId, $error, $bookingDetails) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_SMTP_HOST;
        $mail->SMTPAuth   = MAIL_SMTP_AUTH;
        $mail->Port       = MAIL_SMTP_PORT;
        
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress('admin@hotelpavieshpark.in'); // Your admin email
        
        $mail->Subject = '⚠ Payment Failed Alert: ' . $paymentId;
        $mail->Body    = buildPaymentFailedBody($paymentId, $error, $bookingDetails);
        $mail->AltBody = strip_tags(buildPaymentFailedBody($paymentId, $error, $bookingDetails));
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Failed to send admin alert: " . $e->getMessage());
        return false;
    }
}

/**
 * Build HTML for payment failed alert
 */
function buildPaymentFailedBody($paymentId, $error, $bookingDetails) {
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; }
        .alert { color: #d9534f; }
        .details { margin: 15px 0; padding: 10px; background: #f8f8f8; }
    </style>
</head>
<body>
    <h2 class="alert">⚠ Payment Failed</h2>
    
    <div class="details">
        <p><strong>Payment ID:</strong> $paymentId</p>
        <p><strong>Error:</strong> $error</p>
        <p><strong>Customer:</strong> {$bookingDetails['name']} ({$bookingDetails['email']})</p>
        <p><strong>Mobile:</strong> {$bookingDetails['mobile']}</p>
        <p><strong>Amount:</strong> ₹{$bookingDetails['amount']}</p>
    </div>
    
    <p>Please check the Razorpay dashboard for more details.</p>
</body>
</html>
HTML;
}
?>