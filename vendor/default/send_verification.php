<?php
session_start();
header('Content-Type: application/json');
error_reporting(E_ALL); // Show errors for debugging

require 'vendor/autoload.php'; // Use autoload for PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Validate POST email
$recipientEmail = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
if (!$recipientEmail) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid email address.']);
    exit;
}

// Generate verification code
$code = rand(100000, 999999);

// Save in session
$_SESSION['verification_code'] = $code;
$_SESSION['verification_email'] = $recipientEmail;
$_SESSION['user_data'] = [
    'username' => $_POST['username'] ?? '',
    'email'    => $recipientEmail,
    'mobile'   => $_POST['mobile'] ?? '',
    'password' => $_POST['password'] ?? ''
];

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'mail.hotelpavieshpark.in';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'noreplyvfran@hotelpavieshpark.in';
    $mail->Password   = 'Vfrandigital@2025';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
    $mail->Port       = 465;

    // Recipients
    $mail->setFrom('noreplyvfran@hotelpavieshpark.in', 'Verification Service');
    $mail->addAddress($recipientEmail);

    // Content
    $mail->isHTML(true); // Use HTML
    $mail->Subject = "Your Verification Code";
    $mail->Body    = "<p>Hello,</p><p>Your verification code is: <b>$code</b></p><p>Enter this on the website to complete your signup.</p>";
    $mail->AltBody = "Hello,\nYour verification code is: $code\nEnter this on the website to complete your signup.";

    $mail->send();
    echo json_encode(['status' => 'success', 'message' => 'Verification code sent!', 'code_debug' => $code]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Mailer Exception: ' . $mail->ErrorInfo]);
}
