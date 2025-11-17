<?php
session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

require 'db_config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $update = $pdo->prepare("UPDATE staff_users SET password = ? WHERE id = ?");
    $update->execute([$new_password, $id]);

    header("Location: team.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><title>Reset Password</title></head>
<body>
<h2>Reset Password</h2>
<form method="POST">
    <label>New Password: <input type="password" name="password" required></label><br><br>
    <button type="submit">Update Password</button>
</form>
</body>
</html>
