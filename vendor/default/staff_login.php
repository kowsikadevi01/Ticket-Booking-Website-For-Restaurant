<?php
session_start();
require 'db_config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];
    $expected_role = $_POST['role']; // Role selected from dropdown

    if ($email && $password && $expected_role) {
        // Fetch user
        $stmt = $pdo->prepare("SELECT id, name, role, password FROM staff_users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Check role matches the selected/expected role
            if (strtolower($user['role']) === strtolower($expected_role)) {
                // Role matches → allow login
                $_SESSION['member_id']   = $user['id'];
                $_SESSION['member_name'] = $user['name'];
                $_SESSION['member_role'] = $user['role'];

                // Redirect to folder based on role
                switch (strtolower($user['role'])) {
                   
                    case 'designer':
                        header("Location: designer/assigned.php");
                        exit;
                    case 'packing':
                        header("Location: packing/assigned.php");
                        exit;
                    case 'dispatch':
                        header("Location: dispatch/assigned.php");
                        exit;
                    case 'tracking':
                        header("Location: tracking/assigned.php");
                        exit;
                    case 'delivery':
                        header("Location: delivery/assigned.php");
                        exit;
                    default:
                        $message = "No target page assigned for this role.";
                }
            } else {
                $message = "Invalid role for this user!";
            }
        } else {
            $message = "Invalid email or password!";
        }
    } else {
        $message = "Please enter email, password, and role!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Staff Login</title>
<style>
body { margin:0; padding:0; font-family:"Segoe UI",sans-serif; background:#f9f6ff; display:flex; justify-content:center; align-items:center; height:100vh; }
.login-card { background:#fff; padding:40px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.1); width:350px; text-align:center; }
.login-card h2 { color:#9370db; margin-bottom:20px; }
.login-card input, .login-card select { width:100%; padding:12px; margin:10px 0; border:1px solid #ddd; border-radius:8px; font-size:14px; }
.login-card button { width:100%; padding:12px; border:none; border-radius:8px; background:#9370db; color:#fff; font-size:16px; font-weight:bold; cursor:pointer; transition:0.3s; }
.login-card button:hover { background:#7a5dbb; }
.error-msg { color:red; margin-top:10px; }
</style>
</head>
<body>
<div class="login-card">
<h2>Staff Login</h2>
<form method="POST">
<input type="email" name="email" placeholder="Enter Email" required>
<input type="password" name="password" placeholder="Enter Password" required>
<select name="role" required>
    <option value="">Select Role</option>
   
    <option value="designer">Designer</option>
    <option value="packing">Packer</option>
    <option value="dispatch">Dispatch</option>
    <option value="tracking">Tracking</option>
    <option value="delivery">Delivery</option>
</select>
<button type="submit">Login</button>
</form>
<p class="error-msg"><?= htmlspecialchars($message) ?></p>
</div>
</body>
</html>
