<?php
session_start();
include "db_config.php"; // DB connection (PDO)

// Force JSON response
header('Content-Type: application/json');

if (!isset($_POST['order_id'], $_POST['member_id'])) {
    echo json_encode(["status" => "error", "message" => "Missing fields"]);
    exit;
}

$order_id  = intval($_POST['order_id']);
$member_id = intval($_POST['member_id']);

// team_id is optional if your table doesn’t have it
$stmt = $pdo->prepare("INSERT INTO assign_work (order_id, member_id, assigned_at) 
                       VALUES (?, ?, NOW())");

if ($stmt->execute([$order_id, $member_id])) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => "DB insert failed"]);
}
