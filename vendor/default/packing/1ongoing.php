<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['member_id'])) { 
    header("Location: staff_login.php"); 
    exit; 
}

$member_id = $_SESSION['member_id'];

// fetch staff email
$email = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$email->execute([$member_id]);
$user_email = $email->fetchColumn();

// fetch only progress orders
$sql = "SELECT * FROM assign_work WHERE assignee_email = ? AND status = 'Progress'";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_email]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Ongoing Work</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-purple-50">

<div class="flex">
  <!-- Sidebar -->
  <div class="w-64 h-screen bg-white shadow-lg flex flex-col">
    <div class="p-6 text-center border-b">
      <h1 class="text-xl font-bold text-purple-600">Staff Panel</h1>
      <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($user_email) ?></p>
    </div>
    <nav class="flex-1 p-4 space-y-2">
      <a href="dashboard.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">🏠 Home</a>
      <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">📌 Assigned Work</a>
      <a href="ongoing.php" class="block px-4 py-2 rounded-lg bg-purple-600 text-white">⚡ Ongoing Work</a>
      <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">✅ Completed Work</a>
      <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">👤 Profile</a>
      <a href="performance.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">📊 Performance</a>
      <a href="notisfy.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">🔔 Notifications</a>
    </nav>
    <div class="p-4 border-t">
      <a href="logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-2xl font-bold mb-6 text-purple-700">⚡ Ongoing Work</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full border-collapse shadow-md rounded-lg overflow-hidden">
        <thead class="bg-purple-600 text-white">
          <tr>
            <th class="py-3 px-4 text-left">ID</th>
            <th class="py-3 px-4 text-left">Order</th>
            <th class="py-3 px-4 text-left">Product</th>
            <th class="py-3 px-4 text-left">Status</th>
            <th class="py-3 px-4 text-left">Timer</th>
            <th class="py-3 px-4 text-left">Action</th>
            <th class="py-3 px-4 text-left">Print / Invoice</th>
          </tr>
        </thead>
        <tbody class="bg-white">
        <?php foreach($orders as $row): ?>
          <tr class="border-b hover:bg-purple-50">
            <td class="py-2 px-4"><?= $row['id'] ?></td>
            <td class="py-2 px-4"><?= $row['order_id'] ?></td>
            <td class="py-2 px-4"><?= $row['product_name'] ?></td>
            <td class="py-2 px-4">
              <span class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700">
                <?= $row['status'] ?>
              </span>
            </td>
            <td class="py-2 px-4">
              <?php if(empty($row['start_time'])): ?>
                <button onclick="timerAction(<?= $row['id'] ?>,'StartTimer')" 
                  class="bg-green-500 text-white px-3 py-1 rounded-lg hover:bg-green-600">
                  ▶ Start
                </button>
              <?php elseif(!empty($row['start_time']) && empty($row['end_time'])): ?>
                <div class="flex flex-col gap-1">
                  <button onclick="timerAction(<?= $row['id'] ?>,'StopTimer')" 
                    class="bg-yellow-500 text-white px-3 py-1 rounded-lg hover:bg-yellow-600">
                    ⏸ Stop
                  </button>
                  <small class="text-gray-500">Started: <?= $row['start_time'] ?></small>
                  <?php
                    $start = strtotime($row['start_time']);
                    $now = time();
                    $elapsed = $now - $start;
                    $percent = min(100, round($elapsed / 3600 * 100));
                  ?>
                  <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                    <div class="bg-green-500 h-2 rounded-full" style="width:<?= $percent ?>%"></div>
                  </div>
                </div>
              <?php else: ?>
                <small class="text-gray-600 font-semibold">⏱ Total: <?= gmdate("H:i:s", $row['total_time']) ?></small>
              <?php endif; ?>
            </td>
            <td class="py-2 px-4">
              <button onclick="updateStatus(<?= $row['id'] ?>,'Completed')" 
                class="bg-purple-500 text-white px-4 py-1 rounded-lg hover:bg-purple-600">
                ✅ Complete
              </button>
            </td>
            <td class="py-2 px-4 flex flex-col md:flex-row gap-2">
              <!-- Updated Print button URL -->
              <button onclick="window.open('https://vcodes.hotelpavieshpark.in/whatsapp_api/print_slip.php?order_id=<?= $row['id'] ?>', '_blank')" 
                class="bg-indigo-500 text-white px-3 py-1 rounded-lg hover:bg-indigo-600 flex-1">
                🖨 Print
              </button>

              <button onclick="generateInvoice(<?= $row['id'] ?>)" 
                class="bg-teal-500 text-white px-3 py-1 rounded-lg hover:bg-teal-600 flex-1">
                📄 Invoice
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function updateStatus(id,status){
  if(!confirm("Change to "+status+"?")) return;
  fetch("update_order_status.php", {
    method:"POST",
    headers:{"Content-Type":"application/x-www-form-urlencoded"},
    body:`order_id=${id}&status=${status}`
  }).then(r=>r.text()).then(d=>{
    alert(d);
    location.reload();
  })
}

function timerAction(id,action){
  fetch("update_order_status.php", {
    method:"POST",
    headers:{"Content-Type":"application/x-www-form-urlencoded"},
    body:`order_id=${id}&status=${action}`
  }).then(r=>r.text()).then(d=>{
    alert(d);
    location.reload();
  })
}

function generateInvoice(id){
  window.open('invoice.php?order_id=' + id, '_blank');
}
</script>
</body>
</html>
