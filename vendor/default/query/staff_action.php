<?php
session_start();
require 'db_config.php';

$query_id = $_POST['query_id'];
$action = $_POST['action'];
$reason = $_POST['reason'] ?? '';
$staff_id = $_SESSION['staff_id'];

$status = ($action=='accept') ? 'accepted' : 'rejected';

try {
    $pdo->prepare("UPDATE queries SET status=? WHERE id=?")->execute([$status, $query_id]);
    $pdo->prepare("INSERT INTO query_logs (query_id, action, performed_by, reason)
                   VALUES (?, ?, ?, ?)")->execute([$query_id, $action, $staff_id, $reason]);
    header("Location: dashboard.php?msg=$status");
} catch(Exception $e){
    die("Error: ".$e->getMessage());
}
?>
