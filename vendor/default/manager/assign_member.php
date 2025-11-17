<?php
session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) exit('error');

$order_number = $_POST['order_number'] ?? null;
$member_id = $_POST['member_id'] ?? null;

if (!$order_number) exit('error');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hotelpavieshpark_saas_app", "hotelpavieshpark_admin", "Developer@2025");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("UPDATE assign_work SET member_id = :member_id, status = :status WHERE order_number = :order_number");
    $stmt->execute([
        ':member_id' => $member_id ?: null,
        ':status' => $member_id ? 'Assigned' : 'Pending',
        ':order_number' => $order_number
    ]);

    echo "success";

} catch(PDOException $e) {
    error_log("Assignment error: " . $e->getMessage());
    echo "error";
}
