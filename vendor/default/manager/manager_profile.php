<?php
session_start();

// Check if manager is logged in
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header("Location: manager_login.php");
    exit;
}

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

$manager_email = $_SESSION['manager_email'];
$message = "";
$error = "";

// Get manager details
$stmt = $pdo->prepare("SELECT * FROM managers WHERE email = ?");
$stmt->execute([$manager_email]);
$manager = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submit
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // File upload logic
    $profile_picture = $manager['profile_picture']; // keep old one
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = "uploads/profile_pics/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_name = time() . "_" . basename($_FILES['profile_picture']['name']);
        $target_path = $upload_dir . $file_name;

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['profile_picture']['type'], $allowed_types)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $profile_picture = $target_path;
            } else {
                $error = "Error uploading profile picture.";
            }
        } else {
            $error = "Only JPG, PNG, GIF files allowed.";
        }
    }

    if (!$error) {
        // Password update check
        if (!empty($new_password) || !empty($confirm_password)) {
            if (empty($old_password)) {
                $error = "Please enter your old password.";
            } elseif (!password_verify($old_password, $manager['password_hash'])) {
                $error = "Old password is incorrect.";
            } elseif ($new_password !== $confirm_password) {
                $error = "New password and confirm password do not match.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE managers SET username=?, email=?, password_hash=?, profile_picture=? WHERE email=?");
                $stmt->execute([$new_username, $new_email, $hashed_password, $profile_picture, $manager_email]);

                $_SESSION['manager_email'] = $new_email;
                $_SESSION['manager_username'] = $new_username;
                $message = "Profile, password & picture updated successfully!";
                header("Refresh:0");
                exit;
            }
        } else {
            $stmt = $pdo->prepare("UPDATE managers SET username=?, email=?, profile_picture=? WHERE email=?");
            $stmt->execute([$new_username, $new_email, $profile_picture, $manager_email]);

            $_SESSION['manager_email'] = $new_email;
            $_SESSION['manager_username'] = $new_username;
            $message = "Profile updated successfully!";
            header("Refresh:0");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manager Profile Update</title>
    <style>
        body { font-family: Arial, sans-serif; padding:20px; background:#f4f6f9; }
        .form-container { max-width:450px; margin:auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0px 2px 6px rgba(0,0,0,0.2);}
        .form-container h2 { margin-bottom:20px; text-align:center; }
        input, button { width:100%; padding:10px; margin:8px 0; border:1px solid #ccc; border-radius:6px; }
        button { background:#4361ee; color:#fff; border:none; cursor:pointer; }
        button:hover { background:#3f37c9; }
        .success { background:#d1fae5; color:#065f46; padding:10px; border-radius:6px; margin-bottom:10px; }
        .error { background:#fee2e2; color:#b91c1c; padding:10px; border-radius:6px; margin-bottom:10px; }
        .forgot { margin-top:10px; text-align:center; }
        .forgot a { color:#4361ee; text-decoration:none; }
        .forgot a:hover { text-decoration:underline; }
        .profile-pic { text-align:center; margin-bottom:15px; }
        .profile-pic img { width:120px; height:120px; border-radius:50%; object-fit:cover; border:3px solid #4361ee; }
    </style>
</head>
<body>
<div class="form-container">
    <div class="profile-pic">
        <?php if (!empty($manager['profile_picture'])): ?>
            <img src="<?= htmlspecialchars($manager['profile_picture']) ?>" alt="Profile Picture">
        <?php else: ?>
            <img src="default-avatar.png" alt="Default Avatar">
        <?php endif; ?>
    </div>
    <h2>Update Profile</h2>

    <?php if($message): ?>
        <div class="success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="text" name="username" value="<?= htmlspecialchars($manager['username']) ?>" placeholder="Username" required>
        <input type="email" name="email" value="<?= htmlspecialchars($manager['email']) ?>" placeholder="Email" required>

        <input type="password" name="old_password" placeholder="Old Password">
        <input type="password" name="new_password" placeholder="New Password">
        <input type="password" name="confirm_password" placeholder="Confirm New Password">

        <input type="file" name="profile_picture" accept="image/*">

        <button type="submit">Update Profile</button>
    </form>

    <div class="forgot">
        <a href="forgot_password.php">Forgot Password?</a>
    </div>
</div>
</body>
</html>
