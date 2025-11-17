<?php
session_start();
header('Content-Type: application/json');
if(!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in']!==true){
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}
if(!isset($_POST['order_number']) || !isset($_POST['stage'])){
    echo json_encode(['success'=>false,'message'=>'Missing parameters']);
    exit;
}

$order = $_POST['order_number'];
$stage = $_POST['stage'];

try {
    $pdo = new PDO("mysql:host=localhost;dbname=hotelpavieshpark_saas_app;charset=utf8",'hotelpavieshpark_admin','Developer@2025');
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("SELECT aw.*, su.name as assignee_name 
        FROM assign_work aw 
        LEFT JOIN staff_users su ON su.email = aw.assignee_email 
        WHERE aw.order_number=:onum AND aw.workflow_stage=:stage
        ORDER BY aw.assigned_at ASC");
    $stmt->execute([':onum'=>$order, ':stage'=>$stage]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success'=>true, 'assignments'=>$assignments]);

} catch(Exception $e){
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
