<?php
session_start();

// DB connection
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $stmt = $pdo->prepare("SELECT * FROM managers WHERE email=?");
    $stmt->execute([$email]);
    $manager = $stmt->fetch();

    if ($manager) {
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $stmt = $pdo->prepare("UPDATE managers SET reset_token=? WHERE email=?");
        $stmt->execute([$token, $email]);

        // Create reset link
        $reset_link = "https://vcodes.hotelpavieshpark.in/saas/reset_password.php?token=" . $token;

        // For now just show it (later use mail())
        $message = "Reset link (copy & paste in browser): " . $reset_link;

        // TODO: use mail() function in real system
        // mail($email, "Password Reset", "Click here: $reset_link");
    } else {
        $message = "No account found with that email.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <style>
        body { font-family: Arial, sans-serif; padding:20px; background:#f4f6f9; }
        .form-container { max-width:400px; margin:auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.2);}
        h2 { margin-bottom:20px; }
        input { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:6px; }
        button { background:#4361ee; color:#fff; padding:12px; border:none; width:100%; border-radius:6px; cursor:pointer; }
        button:hover { background:#3f37c9; }
        .msg { background:#eef; padding:10px; border-radius:6px; margin-top:10px; }
    </style>
</head>
<body>
<div class="form-container">
    <h2>Forgot Password</h2>
    <form method="post">
        <input type="email" name="email" placeholder="Enter your email" required>
        <button type="submit">Send Reset Link</button>
    </form>
    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
</div>
</body>
</html>
