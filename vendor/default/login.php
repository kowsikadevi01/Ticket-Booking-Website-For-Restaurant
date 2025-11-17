<?php
session_start();
require 'db_config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Please fill in all fields."]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, username, email, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];

            // Set cookie if "remember me" is checked (30 days expiration)
            if ($remember) {
                $cookie_value = $user['id'] . ':' . hash('sha256', $user['password']);
                setcookie('remember_token', $cookie_value, time() + (86400 * 30), "/");
            }

            echo json_encode(["status" => "success", "message" => "Login successful!"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid email or password."]);
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Server error: " . $e->getMessage()]);
    }
    exit; // prevent HTML output after JSON
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - VFran Platform</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="login.css">
</head>
<body>
  <div class="container">
    <div class="illustration">
      <div class="illustration-content">
        <i class="fas fa-rocket"></i>
        <h2>Welcome to VFran </h2>
        <p>Powerful solutions for your business needs. Login to access your dashboard.</p>
      </div>
    </div>
    
    <div class="form-container">
      <div class="logo">
        <h1>V- <span>Fran</span></h1>
      </div>
      
      <h2>Login to Your Account</h2>
      <form id="loginForm">
        <div class="form-group">
          <label for="email">Email</label>
          <div class="input-with-icon">
            <i class="fas fa-envelope"></i>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>
          </div>
        </div>
        
        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-with-icon">
            <i class="fas fa-lock"></i>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
            <span class="password-toggle" id="passwordToggle">
              <i class="fas fa-eye"></i>
            </span>
          </div>
        </div>
        
        <div class="remember-forgot">
          <div class="remember">
            <input type="checkbox" id="remember" name="remember">
            <label for="remember">Remember me</label>
          </div>
          <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
        </div>
        
        <button type="submit">Login</button>
      </form>
      
      <div class="divider">
        <span>Or continue with</span>
      </div>
      
      <div class="social-login">
        <div class="social-btn">
          <i class="fab fa-google"></i>
        </div>
        <div class="social-btn">
          <i class="fab fa-facebook-f"></i>
        </div>
        <div class="social-btn">
          <i class="fab fa-linkedin-in"></i>
        </div>
      </div>
      
      <div class="register-link">
        Don't have an account? <a href="project.html">Sign up here</a>
      </div>
      
      <p id="loginMessage"></p>
    </div>
  </div>

  <script>
    document.getElementById("loginForm").addEventListener("submit", async function(e) {
      e.preventDefault();
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.textContent;
      
      // Show loading state
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
      submitBtn.disabled = true;
      
      const formData = new FormData(this);

      try {
        const res = await fetch(window.location.href, {
          method: "POST",
          body: formData
        });

        const data = await res.json();
        const messageEl = document.getElementById("loginMessage");
        messageEl.textContent = data.message;
        
        if (data.status === "success") {
          messageEl.className = "message-success";
          // Add slight delay before redirecting to show success message
          setTimeout(() => {
            window.location.href = "dashboard.php";
          }, 1000);
        } else {
          messageEl.className = "message-error";
          // Re-enable the button
          submitBtn.textContent = originalText;
          submitBtn.disabled = false;
        }
      } catch (error) {
        document.getElementById("loginMessage").textContent = "An error occurred. Please try again.";
        document.getElementById("loginMessage").className = "message-error";
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
      }
    });

    // Toggle password visibility
    document.getElementById("passwordToggle").addEventListener("click", function() {
      const passwordInput = document.getElementById("password");
      const icon = this.querySelector("i");
      
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
      } else {
        passwordInput.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
      }
    });
  </script>
</body>
</html>