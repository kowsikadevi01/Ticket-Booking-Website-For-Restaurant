<?php
session_start();
require 'db_config.php';

$query_id = $_POST['query_id'];
$assigned_to = $_POST['assigned_to'];
$performed_by = $_SESSION['staff_id'];

try {
    $pdo->prepare("UPDATE queries SET assigned_to=?, status='assigned' WHERE id=?")
        ->execute([$assigned_to, $query_id]);

    $pdo->prepare("INSERT INTO query_logs (query_id, action, performed_by)
                   VALUES (?, 'assigned', ?)")->execute([$query_id, $performed_by]);

    header("Location: dashboard.php?msg=assigned");
} catch(Exception $e){
    die("Error: ".$e->getMessage());
}
?>
