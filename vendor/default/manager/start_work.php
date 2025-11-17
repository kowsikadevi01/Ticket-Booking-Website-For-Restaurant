<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true) {
    header("Location: staff_login.php");
    exit;
}

$pdo = new PDO("mysql:host=localhost;dbname=hotelpavieshpark_saas_app;charset=utf8", 
               "hotelpavieshpark_admin", "Developer@2025");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['assign_id'];

    // Update status to PROGRESS
    $stmt = $pdo->prepare("UPDATE assign_work SET status='PROGRESS', start_time=NOW() WHERE id=:id");
    $stmt->execute([':id'=>$id]);

    echo "Work started!";
}
?>

<form method="POST">
    <input type="number" name="assign_id" placeholder="Assignment ID" required>
    <button type="submit">Start Work</button>
</form>
