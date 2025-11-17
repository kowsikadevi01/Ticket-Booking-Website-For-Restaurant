<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

if(!isset($_POST['order_number']) || !isset($_POST['stage'])){
    echo json_encode(['success'=>false,'message'=>'Missing parameters']);
    exit;
}

$order_number = $_POST['order_number'];
$stage = $_POST['stage'];

try {
    $pdoAssign = new PDO("mysql:host=localhost;dbname=hotelpavieshpark_saas_app;charset=utf8", 'hotelpavieshpark_admin', 'Developer@2025');
    $pdoAssign->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $workflow = ['Designer','Packing','Dispatch','Tracking','Delivery'];

    // 1. Mark current stage as completed
    $stmt = $pdoAssign->prepare("UPDATE assign_work SET status='COMPLETED', end_time=NOW() WHERE order_number=:onum AND workflow_stage=:stage");
    $stmt->execute([':onum'=>$order_number, ':stage'=>$stage]);

    // 2. Find next stage
    $nextStage = null;
    $currentIndex = array_search($stage, $workflow);
    if($currentIndex!==false && isset($workflow[$currentIndex+1])) $nextStage=$workflow[$currentIndex+1];

    if($nextStage){
        // Check if next stage exists
        $stmtCheck = $pdoAssign->prepare("SELECT * FROM assign_work WHERE order_number=:onum AND workflow_stage=:stage");
        $stmtCheck->execute([':onum'=>$order_number, ':stage'=>$nextStage]);
        $exists = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if(!$exists){
            // Create next stage entry as UNASSIGNED
            $stmtInsert = $pdoAssign->prepare("INSERT INTO assign_work (order_number, workflow_stage, team, status, assigned_at) VALUES (:onum,:stage,:team,'ASSIGNED',NOW())");
            $stmtInsert->execute([':onum'=>$order_number, ':stage'=>$nextStage, ':team'=>$nextStage]);
        } else {
            // If exists but not started, mark as PROGRESS
            if(strtoupper($exists['status'])=='UNASSIGNED') {
                $stmtUpdate = $pdoAssign->prepare("UPDATE assign_work SET status='PROGRESS', assigned_at=NOW() WHERE order_number=:onum AND workflow_stage=:stage");
                $stmtUpdate->execute([':onum'=>$order_number, ':stage'=>$nextStage]);
            }
        }
    }

    echo json_encode(['success'=>true, 'nextStage'=>$nextStage ?? 'Completed']);
} catch(Exception $e){
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
