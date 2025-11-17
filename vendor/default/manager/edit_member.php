<?php
session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

require 'db_config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM staff_users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = $_POST['name'];
    $email = $_POST['email'];
    $role  = $_POST['role'];

    $update = $pdo->prepare("UPDATE staff_users SET name = ?, email = ?, role = ? WHERE id = ?");
    $update->execute([$name, $email, $role, $id]);

    header("Location: team.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><title>Edit Member</title></head>
<body>
<h2>Edit Member</h2>
<form method="POST">
    <label>Name: <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required></label><br><br>
    <label>Email: <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required></label><br><br>
    <label>Role:
        <select name="role">
            <option value="Designer" <?= $user['role']=='Designer'?'selected':'' ?>>Designer</option>
            <option value="Packing" <?= $user['role']=='Packing'?'selected':'' ?>>Packing</option>
            <option value="Dispatch" <?= $user['role']=='Dispatch'?'selected':'' ?>>Dispatch</option>
        </select>
    </label><br><br>
    <button type="submit">Save Changes</button>
</form>
</body>
</html>
