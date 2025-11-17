<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function sendCustomerMail($toEmail, $subject, $body) {
    $mail = new PHPMailer(true);

    // --- DEBUG LOGGING ---
    $mail->SMTPDebug = 2; 
    $mail->Debugoutput = function($str, $level) {
        file_put_contents(__DIR__.'/smtp_debug.log', gmdate('Y-m-d H:i:s') . " [$level] $str\n", FILE_APPEND);
    };

    try {
        $mail->isSMTP();
        $mail->Host       = 'mail.hotelpavieshpark.in';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'noreplyvfran@hotelpavieshpark.in';
        $mail->Password   = 'Vfrandigital@2025';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        $mail->setFrom('noreplyvfran@hotelpavieshpark.in', 'MG-Orders');
        $mail->addAddress($toEmail);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail error to $toEmail: " . $mail->ErrorInfo);
        return false;
    }
}

?>
