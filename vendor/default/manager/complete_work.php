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

    // Get start_time
    $stmt = $pdo->prepare("SELECT start_time FROM assign_work WHERE id=:id");
    $stmt->execute([':id'=>$id]);
    $start_time = $stmt->fetchColumn();

    if ($start_time) {
        $end_time = date('Y-m-d H:i:s');
        $total_time = strtotime($end_time) - strtotime($start_time);

        // Update status to COMPLETED
        $stmt = $pdo->prepare("UPDATE assign_work SET status='COMPLETED', end_time=NOW(), total_time=:total_time WHERE id=:id");
        $stmt->execute([':total_time'=>$total_time, ':id'=>$id]);

        echo "Work completed!";
    } else {
        echo "Start time not found. Cannot complete work.";
    }
}
?>

<form method="POST">
    <input type="number" name="assign_id" placeholder="Assignment ID" required>
    <button type="submit">Complete Work</button>
</form>
