<?php
// test_mail.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // make sure PHPMailer is installed with composer

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host       = 'mail.hotelpavieshpark.in';          // from cPanel
    $mail->SMTPAuth   = true;
    $mail->Username   = 'noreplyvfran@hotelpavieshpark.in';  // full email
    $mail->Password   = 'Vfrandigital@2025';               // email account password (not cPanel login)
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;         // SSL
    $mail->Port       = 465;

    // Recipients
    $mail->setFrom('noreplyvfran@hotelpavieshpark.in', 'Test Mailer');
    $mail->addAddress('dharaneeriyan1@gmail.com'); // change this to your own Gmail to test

    // Content
    $mail->isHTML(true);
    $mail->Subject = '✅ Test Email from cPanel SMTP';
    $mail->Body    = '<h2>Hello!</h2><p>This is a <b>test email</b> sent using PHPMailer + cPanel SMTP.</p>';
    $mail->AltBody = 'This is a test email sent using PHPMailer + cPanel SMTP.';

    $mail->send();
    echo "✅ Test message sent successfully!";
} catch (Exception $e) {
    echo "❌ Mailer Error: {$mail->ErrorInfo}";
}
