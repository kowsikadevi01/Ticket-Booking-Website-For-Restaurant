<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header("Location: manager_login.php");
    exit;
}

$pdo = new PDO("mysql:host=localhost;dbname=hotelpavieshpark_saas_app;charset=utf8", 
               "hotelpavieshpark_admin", "Developer@2025");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_number = $_POST['order_number'];
    $workflow_stage = $_POST['workflow_stage'];
    $team = $_POST['team'];
    $assignee_email = $_POST['assignee_email'];

    // Insert assignment
    $stmt = $pdo->prepare("INSERT INTO assign_work 
        (order_number, workflow_stage, team, assignee_email, status, assigned_at) 
        VALUES (:order_number, :workflow_stage, :team, :assignee_email, 'ASSIGNED', NOW())");
    $stmt->execute([
        ':order_number'=>$order_number,
        ':workflow_stage'=>$workflow_stage,
        ':team'=>$team,
        ':assignee_email'=>$assignee_email
    ]);

    echo "Assigned successfully!";
}
?>

<form method="POST">
    <input type="text" name="order_number" placeholder="Order Number" required>
    <input type="text" name="workflow_stage" placeholder="Stage (Designer/Packing/etc)" required>
    <input type="text" name="team" placeholder="Team" required>
    <input type="email" name="assignee_email" placeholder="Staff Email" required>
    <button type="submit">Assign</button>
</form>
