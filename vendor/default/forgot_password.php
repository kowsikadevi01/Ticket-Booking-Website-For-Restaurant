<?php
session_start();
require 'db_config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; // Make sure PHPMailer is installed via Composer

// Add required columns if not exist
try {
    $pdo->exec("
        ALTER TABLE users 
        ADD COLUMN IF NOT EXISTS reset_token VARCHAR(64) NULL,
        ADD COLUMN IF NOT EXISTS reset_expires DATETIME NULL,
        ADD COLUMN IF NOT EXISTS mobile VARCHAR(15) NULL
    ");
} catch (Exception $e) {
    // Ignore if already exists
}

// Functions
function generateVerificationCode() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Function to send email via PHPMailer
function sendVerificationEmail($email, $username, $code) {
    $mail = new PHPMailer(true);
    try {
        // SMTP settings (adjust according to your server)
    $mail->isSMTP();
    $mail->Host       = 'mail.hotelpavieshpark.in';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'noreplyvfran@hotelpavieshpark.in';
    $mail->Password   = 'Vfrandigital@2025';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
    $mail->Port       = 465;

        $mail->setFrom('noreply@hotelpavieshpark.in', 'VFran SaaS');
        $mail->addAddress($email, $username);

        $mail->isHTML(true);
        $mail->Subject = 'Your Password Reset Verification Code - VFran SaaS';
        $mail->Body = "
            <h2>Password Reset Request</h2>
            <p>Hello $username,</p>
            <p>Your verification code is:</p>
            <h3>$code</h3>
            <p>It will expire in 10 minutes.</p>
        ";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}

// -------------------- HANDLE STEP 1: Request Reset --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_request'])) {
    $emailOrMobile = trim($_POST['emailOrMobile'] ?? '');

    if (empty($emailOrMobile)) {
        $error = "Please enter your email or mobile number.";
        $step = 1;
    } else {
        $stmt = $pdo->prepare("SELECT id, username, email, mobile FROM users WHERE email = ? OR mobile = ?");
        $stmt->execute([$emailOrMobile, $emailOrMobile]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $code = generateVerificationCode();
            $expires = date("Y-m-d H:i:s", time() + 600); // 10 min

            $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $stmt->execute([$code, $expires, $user['id']]);

            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['verification_code'] = $code;

            error_log("DEBUG: Verification code for user {$user['username']} is $code");

            $emailSent = false;
            if (filter_var($emailOrMobile, FILTER_VALIDATE_EMAIL)) {
                $emailSent = sendVerificationEmail($user['email'], $user['username'], $code);
            }

            if (!$emailSent) {
                $success = "Verification code: <strong>$code</strong> (for testing only)";
            } else {
                $success = "A verification code has been sent to your email.";
            }
            $step = 2;
        } else {
            $success = "If that email/mobile exists in our system, instructions have been sent.";
            $step = 2;
        }
    }
}

// -------------------- HANDLE STEP 2: Verify Code --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    $enteredCode = trim($_POST['verificationCode'] ?? '');
    if (empty($enteredCode)) {
        $error = "Please enter the verification code.";
        $step = 2;
    } else {
        if (isset($_SESSION['reset_user_id'])) {
            $stmt = $pdo->prepare("SELECT reset_token, reset_expires FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['reset_user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && $user['reset_token'] === $enteredCode && strtotime($user['reset_expires']) > time()) {
                $step = 3;
                $success = "Code verified. Enter your new password.";
            } else {
                $error = "Invalid or expired code.";
                $step = 2;
            }
        } else {
            $error = "Session expired. Start again.";
            $step = 1;
        }
    }
}

// -------------------- HANDLE STEP 3: Reset Password --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $password = $_POST['newPassword'] ?? '';
    $confirm = $_POST['confirmPassword'] ?? '';

    if (empty($password) || empty($confirm)) {
        $error = "Fill all fields.";
        $step = 3;
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
        $step = 3;
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
        $step = 3;
    } else {
        if (isset($_SESSION['reset_user_id'])) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['reset_user_id']]);

            unset($_SESSION['reset_user_id'], $_SESSION['verification_code']);
            $success = "Password reset successful. You can login now.";
            $step = 4;
        } else {
            $error = "Session expired. Start again.";
            $step = 1;
        }
    }
}

// -------------------- DETERMINE STEP --------------------
if (!isset($step)) {
    $step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
}
if ($step > 1 && !isset($_SESSION['reset_user_id'])) {
    $step = 1;
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Password Reset - VFran SaaS Platform</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #4361ee;
      --primary-dark: #3a56d4;
      --secondary: #7209b7;
      --light: #f8f9fa;
      --dark: #212529;
      --gray: #6c757d;
      --success: #28a745;
      --error: #dc3545;
      --border-radius: 8px;
      --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      --transition: all 0.3s ease;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }

    .container {
      max-width: 400px;
      width: 100%;
      background: white;
      border-radius: var(--border-radius);
      overflow: hidden;
      box-shadow: var(--box-shadow);
      padding: 30px;
    }

    .logo {
      text-align: center;
      margin-bottom: 20px;
    }

    .logo h1 {
      color: var(--primary);
      font-weight: 700;
      font-size: 28px;
    }

    .logo span {
      color: var(--secondary);
    }

    h2 {
      color: var(--dark);
      margin-bottom: 20px;
      text-align: center;
      font-weight: 600;
    }

    p {
      color: var(--gray);
      margin-bottom: 20px;
      text-align: center;
      font-size: 14px;
      line-height: 1.5;
    }

    .form-group {
      margin-bottom: 20px;
      position: relative;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      color: var(--gray);
      font-weight: 500;
      font-size: 14px;
    }

    .input-with-icon {
      position: relative;
    }

    .input-with-icon i {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gray);
    }

    .input-with-icon input {
      padding-left: 45px;
    }

    input {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: var(--border-radius);
      font-size: 16px;
      transition: var(--transition);
    }

    input:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
    }

    button {
      width: 100%;
      padding: 12px;
      background: var(--primary);
      color: white;
      border: none;
      border-radius: var(--border-radius);
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: var(--transition);
      margin-bottom: 15px;
    }

    button:hover {
      background: var(--primary-dark);
    }

    button:disabled {
      background: #ccc;
      cursor: not-allowed;
    }

    .back-to-login {
      text-align: center;
      margin-top: 15px;
    }

    .back-to-login a {
      color: var(--primary);
      text-decoration: none;
      transition: var(--transition);
      font-size: 14px;
    }

    .back-to-login a:hover {
      color: var(--primary-dark);
      text-decoration: underline;
    }

    .message {
      padding: 12px;
      border-radius: var(--border-radius);
      margin-bottom: 20px;
      text-align: center;
      font-weight: 500;
      font-size: 14px;
    }

    .message-success {
      background: rgba(40, 167, 69, 0.1);
      color: var(--success);
      border: 1px solid rgba(40, 167, 69, 0.2);
    }

    .message-error {
      background: rgba(220, 53, 69, 0.1);
      color: var(--error);
      border: 1px solid rgba(220, 53, 69, 0.2);
    }

    .password-toggle {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: var(--gray);
    }

    .step-indicator {
      display: flex;
      justify-content: center;
      margin-bottom: 20px;
    }

    .step {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #ddd;
      margin: 0 5px;
    }

    .step.active {
      background: var(--primary);
    }

    .resend-code {
      text-align: center;
      margin-top: 15px;
      font-size: 14px;
      color: var(--gray);
    }

    .resend-code a {
      color: var(--primary);
      text-decoration: none;
    }

    .resend-code a:hover {
      text-decoration: underline;
    }

    @media (max-width: 576px) {
      .container {
        padding: 20px 15px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="logo">
      <h1>VFran <span>SaaS</span></h1>
    </div>
    
    <div class="step-indicator">
      <div class="step <?= $step >= 1 ? 'active' : '' ?>"></div>
      <div class="step <?= $step >= 2 ? 'active' : '' ?>"></div>
      <div class="step <?= $step >= 3 ? 'active' : '' ?>"></div>
    </div>
    
    <?php if (isset($error)): ?>
      <div class="message message-error"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if (isset($success)): ?>
      <div class="message message-success"><?= $success ?></div>
    <?php endif; ?>
    
    <?php if ($step == 1): ?>
      <div id="step1-content">
        <h2>Find Your Account</h2>
        <p>Enter your email or mobile number to search for your account.</p>
        
        <form method="POST" action="">
          <div class="form-group">
            <label for="emailOrMobile">Email or Mobile Number</label>
            <div class="input-with-icon">
              <i class="fas fa-user"></i>
              <input type="text" id="emailOrMobile" name="emailOrMobile" placeholder="Email or mobile number" required value="<?= isset($emailOrMobile) ? htmlspecialchars($emailOrMobile) : '' ?>">
            </div>
          </div>
          
          <button type="submit" name="reset_request">Search</button>
        </form>
        
        <div class="back-to-login">
          <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
        </div>
      </div>
    
    <?php elseif ($step == 2): ?>
      <div id="step2-content">
        <h2>Enter Verification Code</h2>
        <p>We've sent a 6-digit code to your email/mobile. Enter it below.</p>
        
        <form method="POST" action="">
          <div class="form-group">
            <label for="verificationCode">Verification Code</label>
            <div class="input-with-icon">
              <i class="fas fa-key"></i>
              <input type="text" id="verificationCode" name="verificationCode" placeholder="6-digit code" required maxlength="6" pattern="\d{6}" title="Please enter a 6-digit code">
            </div>
          </div>
          
          <button type="submit" name="verify_code">Verify</button>
        </form>
        
        <div class="resend-code">
          Didn't receive the code? <a href="?step=1">Try again</a>
        </div>
      </div>
    
    <?php elseif ($step == 3): ?>
      <div id="step3-content">
        <h2>Create New Password</h2>
        <p>Please enter your new password below.</p>
        
        <form method="POST" action="">
          <div class="form-group">
            <label for="newPassword">New Password</label>
            <div class="input-with-icon">
              <i class="fas fa-lock"></i>
              <input type="password" id="newPassword" name="newPassword" placeholder="Enter your new password" required minlength="8">
              <span class="password-toggle" onclick="togglePassword('newPassword', 'newPasswordToggle')">
                <i class="fas fa-eye" id="newPasswordToggle"></i>
              </span>
            </div>
          </div>
          
          <div class="form-group">
            <label for="confirmPassword">Confirm New Password</label>
            <div class="input-with-icon">
              <i class="fas fa-lock"></i>
              <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm your new password" required minlength="8">
              <span class="password-toggle" onclick="togglePassword('confirmPassword', 'confirmPasswordToggle')">
                <i class="fas fa-eye" id="confirmPasswordToggle"></i>
              </span>
            </div>
          </div>
          
          <button type="submit" name="reset_password">Reset Password</button>
        </form>
      </div>
    
    <?php elseif ($step == 4): ?>
      <div id="success-content">
        <div class="message message-success">
          <i class="fas fa-check-circle" style="font-size: 24px; margin-bottom: 10px;"></i>
          <h3>Password Reset Successful!</h3>
          <p>Your password has been reset successfully.</p>
        </div>
        
        <div class="back-to-login">
          <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script>
    function togglePassword(inputId, toggleId) {
      const passwordInput = document.getElementById(inputId);
      const icon = document.getElementById(toggleId);
      
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
      } else {
        passwordInput.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
      }
    }
  </script>
</body>
</html>