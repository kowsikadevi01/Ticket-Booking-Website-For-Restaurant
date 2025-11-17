<?php
session_start();
require 'db_config.php';

$order_id = $_POST['order_id'];
$alt_phone = $_POST['alt_phone'];
$issue_type = $_POST['issue_type'];
$description = $_POST['description'];
$created_by = $_SESSION['staff_id'];

try {
    $query_number = 'QRY' . time();
    $stmt = $pdo->prepare("INSERT INTO queries (assign_work_id, query_number, issue_type, description, created_by)
                           VALUES (?,?,?,?,?)");
    $stmt->execute([$order_id, $query_number, $issue_type, $description, $created_by]);

    $query_id = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO query_logs (query_id, action, performed_by) VALUES (?, 'created', ?)")->execute([$query_id, $created_by]);

    if($alt_phone){
        $pdo->prepare("UPDATE assign_work SET alt_phone_number=? WHERE id=?")->execute([$alt_phone,$order_id]);
    }

    header("Location: dashboard.php?msg=created");
} catch(Exception $e){
    die("Error: ".$e->getMessage());
}
?>
