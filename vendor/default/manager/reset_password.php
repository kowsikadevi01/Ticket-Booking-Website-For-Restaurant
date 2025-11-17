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

$token = $_GET['token'] ?? '';
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST['token'];
    $new_pass = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($new_pass === $confirm_pass) {
        $stmt = $pdo->prepare("SELECT * FROM managers WHERE reset_token=?");
        $stmt->execute([$token]);
        $manager = $stmt->fetch();

        if ($manager) {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE managers SET password_hash=?, reset_token=NULL WHERE reset_token=?");
            $stmt->execute([$hashed, $token]);
            $message = "Password reset successful. <a href='manager_login.php'>Login</a>";
        } else {
            $message = "Invalid or expired reset link.";
        }
    } else {
        $message = "Passwords do not match.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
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
    <h2>Reset Password</h2>
    <form method="post">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="password" name="password" placeholder="New Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit">Reset Password</button>
    </form>
    <?php if ($message): ?>
        <div class="msg"><?= $message ?></div>
    <?php endif; ?>
</div>
</body>
</html>
