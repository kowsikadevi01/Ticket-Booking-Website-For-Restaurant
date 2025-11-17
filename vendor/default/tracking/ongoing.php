<?php
session_start();
require 'db_config.php';

// -------------------- ERROR SETTINGS --------------------
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

// -------------------- PDO ERROR MODE --------------------
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// -------------------- LOGIN CHECK --------------------
if (!isset($_SESSION['member_id'])) { 
    header("Location: staff_login.php"); 
    exit; 
}
$member_id = $_SESSION['member_id'];

// -------------------- STAFF EMAIL --------------------
$emailStmt = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$emailStmt->execute([$member_id]);
$user_email = $emailStmt->fetchColumn() ?? '';

// -------------------- COURIER LIST --------------------
$directCouriers = ['dtdc','delhivery','bluedart','st','st courier','professional courier','tpc'];

// ==================== FUNCTIONS ====================
function generateTrackUrl($courier, $tracking){
    $courier = strtolower(trim($courier));
    $tracking = trim($tracking);
    if(empty($courier) || empty($tracking)) return null;

    switch($courier){
        case 'professional courier':
        case 'tpc':
            return "https://trackcourier.io/track-and-trace/professional-courier/".$tracking;
        case 'st':
        case 'st courier':
            return "https://www.stcourier.com/track/shipment?cnno=".$tracking;
        case 'dtdc':
            return "https://www.dtdc.in/tracking.asp?cnno=".$tracking;
        case 'delhivery':
            return "https://www.delhivery.com/track/package/".$tracking;
        case 'bluedart':
            return "https://www.bluedart.com/trackdetails?trackno=".$tracking;
        default:
            return null;
    }
}

// ==================== AJAX HANDLER ====================
if(isset($_POST['action'])){
    $response = ['status'=>0,'msg'=>'Something went wrong'];
    $action = $_POST['action'];

    // ---------------- UPDATE SINGLE TRACKING ----------------
    if($action==='update_tracking'){
        $id = intval($_POST['id']);
        $courier = strtolower(trim($_POST['courier'] ?? ''));
        $tracking = trim($_POST['tracking'] ?? '');

        if(empty($courier) || empty($tracking)){
            $response = ['status'=>0,'msg'=>'Courier or Tracking cannot be empty'];
        } else {
            $trackUrl = generateTrackUrl($courier,$tracking) ?? '';
            $stmt = $pdo->prepare("UPDATE assign_work SET courier=?, tracking_id=?, track_url=?, updated_at=NOW() WHERE id=? AND assignee_email=?");
            $stmt->execute([$courier,$tracking,$trackUrl,$id,$user_email]);
            $response = ['status'=>1,'msg'=>'✅ Saved','track_url'=>$trackUrl];
        }
        echo json_encode($response);
        exit;
    }

    // ---------------- BULK COMPLETE ----------------
    if($action==='complete_orders'){
        if(!isset($_POST['ids']) || !is_array($_POST['ids'])){
            echo json_encode(['status'=>0,'message'=>'No orders selected']);
            exit;
        }
        $ids = array_map('intval', $_POST['ids']);
        $placeholders = implode(',', array_fill(0,count($ids),'?'));
        $ids[] = $user_email;
        $stmt = $pdo->prepare("UPDATE assign_work SET status='Completed', updated_at=NOW() WHERE id IN ($placeholders) AND assignee_email=?");
        $stmt->execute($ids);
        echo json_encode(['status'=>1,'message'=>'✅ Selected orders marked as Completed']);
        exit;
    }

    // ---------------- SAVE CSV ----------------
    if($action==='save_csv'){
        $rows = json_decode($_POST['rows'], true);
        if(!is_array($rows) || empty($rows)){
            echo json_encode(['status'=>0,'message'=>'No data to save']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO assign_work 
            (order_id, courier, tracking_id, track_url, assignee_email, status, created_at) 
            VALUES (?, ?, ?, ?, ?, 'Progress', NOW())
        ");

        $savedCount = 0;
        foreach($rows as $r){
            $order = trim($r['order_id'] ?? '');
            $courier = strtolower(trim($r['courier'] ?? ''));
            $tracking = trim($r['tracking'] ?? '');
            if(empty($order) || empty($courier) || empty($tracking)) continue;
            $trackUrl = generateTrackUrl($courier,$tracking);
            $stmt->execute([$order, $courier, $tracking, $trackUrl, $user_email]);
            $savedCount++;
        }
        echo json_encode(['status'=>1,'message'=>"✅ $savedCount orders saved successfully"]);
        exit;
    }
}

// ==================== FETCH ONGOING ORDERS ====================
$stmt = $pdo->prepare("SELECT * FROM assign_work WHERE assignee_email=? AND status='Progress'");
$stmt->execute([$user_email]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==================== CSV UPLOAD & PREVIEW ====================
$previewData = [];
if(isset($_POST['upload_file'])){
    if(isset($_FILES['data_file']['tmp_name']) && $_FILES['data_file']['error']==0){
        $file = fopen($_FILES['data_file']['tmp_name'], "r");
        $rowCount = 0;
        $ordersPreview = [];
        while(($row = fgetcsv($file))!==FALSE){
            $rowCount++;
            if($rowCount==1) continue; // skip header
            if(count($row)<3) continue;

            $courierName = strtolower(trim($row[0]));
            $orderId     = trim($row[1]);
            $trackingId  = trim($row[2]);
            if(empty($orderId) || empty($trackingId)) continue;

            $trackUrl = generateTrackUrl($courierName, $trackingId);

            $ordersPreview[] = [
                'order_id'=>$orderId,
                'courier'=>$courierName,
                'tracking'=>$trackingId,
                'track_url'=>$trackUrl
            ];
        }
        fclose($file);
        $previewData = $ordersPreview;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Ongoing Work</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<style>
.bulk-actions { position: fixed; bottom:0; left:0; right:0; background:white; padding:15px; border-top:2px solid #8b5cf6; box-shadow:0 -2px 10px rgba(0,0,0,0.1); z-index:1000; }
</style>
</head>
<body class="bg-purple-50">
<div class="flex h-screen">
  <!-- Sidebar -->
  <div class="w-64 bg-white shadow-lg flex flex-col">
    <div class="p-6 text-center border-b">
      <h1 class="text-xl font-bold text-purple-600">Staff Panel</h1>
      <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($user_email) ?></p>
    </div>
<?php $current_page=basename($_SERVER['PHP_SELF']); ?>
<nav class="flex-1 p-4 space-y-2">
  <a href="home.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page=='home.php'?'bg-purple-600 text-white':'' ?>">🏠 Home</a>
  <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page=='assigned.php'?'bg-purple-600 text-white':'' ?>">📌 Assigned Work</a>
  <a href="ongoing.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page=='ongoing.php'?'bg-purple-600 text-white':'' ?>">⚡ Ongoing Work</a>
  <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page=='completed.php'?'bg-purple-600 text-white':'' ?>">✅ Completed Work</a>
  <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page=='profile.php'?'bg-purple-600 text-white':'' ?>">👤 Profile</a>
  <a href="notisfy.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page=='notisfy.php'?'bg-purple-600 text-white':'' ?>">🔔 Notifications</a>
</nav>
    <div class="p-4 border-t">
      <a href="/saas/logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>

  <!-- Main -->
  <div class="flex-1 p-8 overflow-auto pb-32">
    <h2 class="text-2xl font-bold mb-6 text-purple-700">⚡ Ongoing Work</h2>

    <!-- CSV Upload -->
    <div class="bg-white p-4 mb-4 rounded shadow">
        <h3 class="font-semibold mb-2">📤 Upload CSV</h3>
        <form method="POST" enctype="multipart/form-data" class="flex space-x-2">
            <input type="file" name="data_file" accept=".csv" required class="border p-2 rounded">
            <button type="submit" name="upload_file" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">Upload</button>
        </form>
        <p class="text-xs text-gray-500 mt-1">Format: <strong>Courier, OrderID, TrackingID</strong></p>
    </div>

    <!-- CSV Preview -->
    <?php if(!empty($previewData)): ?>
    <div class="bg-white p-4 mb-4 rounded shadow">
        <h3 class="font-semibold mb-2">📝 New Tracking to be Updated</h3>
        <button id="saveCsvBtn" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700 mb-3">💾 Save CSV to DB</button>
        <table class="w-full border-collapse">
            <thead class="bg-green-600 text-white">
                <tr>
                    <th class="py-2 px-3 w-12"><input type="checkbox" id="csvSelectAll"></th>
                    <th class="py-2 px-3">Order ID</th>
                    <th class="py-2 px-3">Courier</th>
                    <th class="py-2 px-3">Tracking ID</th>
                    <th class="py-2 px-3">Track URL</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($previewData as $index=>$p): ?>
                <tr class="border-b">
                    <td class="px-3 py-2 text-center"><input type="checkbox" name="orders[<?= $index ?>][selected]" class="csvCheckbox" checked></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($p['order_id']) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($p['courier']) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($p['tracking']) ?></td>
                    <td class="px-3 py-2 text-xs text-purple-600">
                        <?= $p['track_url']?'<a href="'.$p['track_url'].'" target="_blank" class="underline">Track</a>':'No URL' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Bulk Actions -->
    <div class="bg-white p-4 mb-4 rounded shadow flex justify-between items-center">
        <div><strong>Bulk Actions:</strong> <span id="selectedCount" class="bg-purple-600 text-white px-2 py-1 rounded-full text-sm ml-2">0 selected</span></div>
        <button onclick="bulkComplete()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700" id="bulkCompleteBtn" disabled>✅ Complete Selected</button>
    </div>

    <!-- Orders Table -->
    <div class="bg-white shadow-md rounded-lg overflow-hidden">
        <table class="w-full border-collapse">
            <thead class="bg-purple-600 text-white">
                <tr>
                    <th class="py-3 px-4 text-left w-12"><input type="checkbox" id="selectAll"></th>
                    <th class="py-3 px-4 text-left">ID</th>
                    <th class="py-3 px-4 text-left">Order Number</th>
                    <th class="py-3 px-4 text-left">Product</th>
                    <th class="py-3 px-4 text-left">Courier</th>
                    <th class="py-3 px-4 text-left">Tracking ID</th>
                    <th class="py-3 px-4 text-left">Track URL</th>
                    <th class="py-3 px-4 text-left">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($orders as $row): ?>
                <tr class="border-b hover:bg-purple-50">
                    <td class="py-2 px-4"><input type="checkbox" name="order_ids[]" value="<?= $row['id'] ?>" class="orderCheckbox"></td>
                    <td class="py-2 px-4"><?= $row['id'] ?></td>
                    <td class="py-2 px-4"><?= $row['order_number'] ?></td>
                    <td class="py-2 px-4"><?= $row['product_name'] ?></td>
                    <td class="py-2 px-4">
                        <select class="courier border rounded p-1 w-full" data-id="<?= $row['id'] ?>">
                            <option value="">--Select--</option>
                            <?php foreach($directCouriers as $c): ?>
                                <option value="<?= $c ?>" <?= ($row['courier']==$c?'selected':'') ?>><?= ucfirst($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="py-2 px-4"><input type="text" class="tracking border rounded p-1 w-full" data-id="<?= $row['id'] ?>" value="<?= $row['tracking_id'] ?? '' ?>"></td>
                    <td class="py-2 px-4 track_cell" data-id="<?= $row['id'] ?>">
                        <?php
                            $trackUrl = generateTrackUrl($row['courier'] ?? '', $row['tracking_id'] ?? '');
                            echo $trackUrl ? '<a href="'.$trackUrl.'" target="_blank" class="text-green-600 underline text-xs">Track</a>' : '<span class="text-gray-400 text-xs">No URL</span>';
                        ?>
                    </td>
                    <td class="py-2 px-4"><button type="button" onclick="completeOrder(<?= $row['id'] ?>)" class="bg-purple-500 text-white px-3 py-1 rounded-lg hover:bg-purple-600">✅ Complete</button></td>
                </tr>
            <?php endforeach; ?>
            <?php if(empty($orders)): ?>
                <tr><td colspan="8" class="py-4 px-4 text-center text-gray-500">No ongoing orders found</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
  </div>
</div>

<script>
// ---------------- CSV Select All ----------------
$('#csvSelectAll').change(function(){
    $('.csvCheckbox').prop('checked',this.checked);
});

// ---------------- Bulk Select ----------------
function updateSelectionCount(){
    const selected = $('.orderCheckbox:checked').length;
    $('#selectedCount').text(selected+' selected');
    $('#bulkCompleteBtn').prop('disabled', selected===0);
}
$('#selectAll').change(function(){
    $('.orderCheckbox').prop('checked',this.checked);
    updateSelectionCount();
});
$('.orderCheckbox').change(updateSelectionCount);

// ---------------- Bulk Complete ----------------
function bulkComplete(){
    const selected = $('.orderCheckbox:checked').map(function(){return $(this).val();}).get();
    if(selected.length===0){ alert('Select at least one order.'); return; }
    if(!confirm('Mark selected orders as completed?')) return;

    $.post('', {action:'complete_orders', ids:selected}, function(resp){
        alert(resp.message);
        location.reload();
    },'json');
}

// ---------------- Single Complete ----------------
function completeOrder(id){
    if(!confirm('Mark this order as completed?')) return;
    $.post('', {action:'complete_orders', ids:[id]}, function(resp){
        alert(resp.message);
        location.reload();
    },'json');
}

// ---------------- Update Courier/Tracking ----------------
$('.courier, .tracking').change(function(){
    const rowId = $(this).data('id');
    const courier = $('.courier[data-id="'+rowId+'"]').val();
    const tracking = $('.tracking[data-id="'+rowId+'"]').val();
    $.post('', {action:'update_tracking', id:rowId, courier:courier, tracking:tracking}, function(resp){
        if(resp.status==1 && resp.track_url){
            $('.track_cell[data-id="'+rowId+'"]').html('<a href="'+resp.track_url+'" target="_blank" class="text-green-600 underline text-xs">Track</a>');
        }
    },'json');
});

// ---------------- Save CSV ----------------
$('#saveCsvBtn').click(function(){
    const csvRows = [];
    $('.csvCheckbox:checked').each(function(){
        const tr = $(this).closest('tr');
        const orderId = tr.find('td').eq(1).text().trim();
        const courier = tr.find('td').eq(2).text().trim();
        const tracking = tr.find('td').eq(3).text().trim();
        if(orderId && courier && tracking){
            csvRows.push({order_id:orderId, courier:courier, tracking:tracking});
        }
    });

    if(csvRows.length===0){ 
        alert('No rows selected or data missing.'); 
        return; 
    }

    $.post('', {action:'save_csv', rows:JSON.stringify(csvRows)}, function(resp){
        if(resp.status==1){
            alert(resp.message);
            location.reload();
        }else{
            alert('Error saving CSV: '+resp.message);
        }
    },'json');
});
</script>
</body>
</html>
