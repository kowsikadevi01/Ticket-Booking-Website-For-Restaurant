<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
session_start();
require 'db_config.php';


// Collect posted data
$email       = $_POST['email'] ?? '';
$enteredCode = $_POST['code'] ?? '';
$username    = $_POST['username'] ?? '';
$password    = $_POST['password'] ?? '';
$mobile      = $_POST['mobile'] ?? '';

// Step 1: Check session
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['verification_email'])) {
    echo json_encode(['status' => 'error', 'message' => 'No verification session found.']);
    exit;
}

// Step 2: Email mismatch
if ($_SESSION['verification_email'] !== $email) {
    echo json_encode(['status' => 'error', 'message' => 'Email mismatch.']);
    exit;
}

// Step 3: Code mismatch
if ($_SESSION['verification_code'] != $enteredCode) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid code.']);
    exit;
}

// Step 4: Save user
try {
    $stmt = $pdo->prepare("INSERT INTO users (username, email, mobile, password) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $username,
        $email,
        $mobile,
        password_hash($password, PASSWORD_DEFAULT)
    ]);

    // clear session
    unset($_SESSION['verification_code'], $_SESSION['verification_email']);

    echo json_encode(['status' => 'success', 'message' => 'Account created successfully!']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'DB error: ' . $e->getMessage()]);
}
