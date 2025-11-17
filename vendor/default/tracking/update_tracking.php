<?php
session_start();
require 'db_config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['member_id'])) {
    echo json_encode(["success"=>false,"message"=>"Login required"]);
    exit;
}

if (!isset($_POST['order_id'], $_POST['courier'], $_POST['tracking_id'])) {
    echo json_encode(["success"=>false,"message"=>"Missing data"]);
    exit;
}

$orderId  = (int)$_POST['order_id'];
$courier  = strtolower(trim($_POST['courier']));
$tracking = trim($_POST['tracking_id']);

// courier URL map
$courierTrackUrl = [
    "tpc"                  => "https://www.tpcindia.com/Tracking2015.aspx?cnno=",
    "professional courier" => "https://trackcourier.io/track-and-trace/professional-courier/",
    "st courier"           => "https://www.stcourier.com/track/shipment?cnno=",
    "st"                   => "https://www.stcourier.com/track/shipment?cnno=",
    "dtdc"                 => "https://www.dtdc.in/tracking.asp?cnno=",
    "delhivery"            => "https://www.delhivery.com/track/package/",
    "bluedart"             => "https://www.bluedart.com/trackdetails?trackno=",
];

if (!isset($courierTrackUrl[$courier])) {
    echo json_encode(["success"=>false,"message"=>"Invalid courier"]);
    exit;
}

$trackUrl = $courierTrackUrl[$courier] . urlencode($tracking);

// update DB
$stmt = $pdo->prepare("UPDATE assign_work SET courier=?, tracking_id=?, track_url=? WHERE id=?");
$ok = $stmt->execute([$courier, $tracking, $trackUrl, $orderId]);

if($ok){
    echo json_encode([
        "success"   => true,
        "message"   => "✅ Tracking updated",
        "track_url" => $trackUrl
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "❌ Database update failed"
    ]);
}
?>