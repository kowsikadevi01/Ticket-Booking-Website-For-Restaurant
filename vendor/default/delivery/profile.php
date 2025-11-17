<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['member_id'])) { 
    header("Location: staff_login.php"); 
    exit; 
}

$member_id = $_SESSION['member_id'];

// fetch staff details
$stmt = $pdo->prepare("SELECT name, email, role FROM staff_users WHERE id = ?");
$stmt->execute([$member_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user_email = $user['email'];

// counts
$totalAssigned = $pdo->prepare("SELECT COUNT(*) FROM assign_work WHERE assignee_email = ?");
$totalAssigned->execute([$user_email]);
$totalAssigned = $totalAssigned->fetchColumn();

$totalOngoing = $pdo->prepare("SELECT COUNT(*) FROM assign_work WHERE assignee_email = ? AND status='Progress'");
$totalOngoing->execute([$user_email]);
$totalOngoing = $totalOngoing->fetchColumn();

$totalCompleted = $pdo->prepare("SELECT COUNT(*) FROM assign_work WHERE assignee_email = ? AND status='Completed'");
$totalCompleted->execute([$user_email]);
$totalCompleted = $totalCompleted->fetchColumn();

// last 7 days work hours (completed + ongoing)
$workQuery = $pdo->prepare("
    SELECT DATE(start_time) as work_date, 
           SUM(COALESCE(total_time, TIMESTAMPDIFF(SECOND,start_time,NOW()))) as total_seconds
    FROM assign_work
    WHERE assignee_email = ?
    GROUP BY DATE(start_time)
    ORDER BY work_date DESC
    LIMIT 7
");
$workQuery->execute([$user_email]);
$workLogs = $workQuery->fetchAll(PDO::FETCH_ASSOC);

// fetch ongoing tasks
$ongoingTasksQuery = $pdo->prepare("SELECT * FROM assign_work WHERE assignee_email = ? AND status='Progress'");
$ongoingTasksQuery->execute([$user_email]);
$ongoingTasks = $ongoingTasksQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Profile</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-purple-50">
<div class="flex">
  <!-- Sidebar -->
  <div class="w-64 h-screen bg-white shadow-lg flex flex-col">
    <div class="p-6 text-center border-b">
      <h1 class="text-xl font-bold text-purple-600">Staff Panel</h1>
      <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($user_email) ?></p>
    </div>
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="flex-1 p-4 space-y-2">
  <a href="home.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'home.php' ? 'bg-purple-600 text-white' : '' ?>">
    🏠 Home
  </a>
  <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'assigned.php' ? 'bg-purple-600 text-white' : '' ?>">
    📌 Assigned Work
  </a>
  <a href="ongoing.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'ongoing.php' ? 'bg-purple-600 text-white' : '' ?>">
    ⚡ Ongoing Work
  </a>
  <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'completed.php' ? 'bg-purple-600 text-white' : '' ?>">
    ✅ Completed Work
  </a>
  <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'profile.php' ? 'bg-purple-600 text-white' : '' ?>">
    👤 Profile
  </a>
  <a href="notisfy.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'notisfy.php' ? 'bg-purple-600 text-white' : '' ?>">
    🔔 Notifications
  </a>
</nav>
    <div class="p-4 border-t">
      <a href="/saas/logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>
  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-2xl font-bold mb-6 text-purple-700">👤 My Profile</h2>

    <!-- Profile Info -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-6">
      <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
      <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
      <p><strong>Role:</strong> <?= htmlspecialchars($user['role']) ?></p>
    </div>

    <!-- Work Summary -->
    <h3 class="text-lg font-bold mb-3 text-purple-700">📊 Work Summary</h3>
    <div class="grid grid-cols-3 gap-4 mb-6">
      <div class="bg-purple-100 p-4 rounded-lg text-center">
        <p class="text-2xl font-bold text-purple-700"><?= $totalAssigned ?></p>
        <p class="text-gray-600">Assigned</p>
      </div>
      <div class="bg-yellow-100 p-4 rounded-lg text-center">
        <p class="text-2xl font-bold text-yellow-700"><?= $totalOngoing ?></p>
        <p class="text-gray-600">Ongoing</p>
      </div>
      <div class="bg-green-100 p-4 rounded-lg text-center">
        <p class="text-2xl font-bold text-green-700"><?= $totalCompleted ?></p>
        <p class="text-gray-600">Completed</p>
      </div>
    </div>


    <!-- Work Hours Table -->
    <h3 class="text-lg font-bold mt-6 mb-3 text-purple-700">⏱ Work Hours (Last 7 days)</h3>
    <div class="bg-white shadow rounded-lg p-4 mb-6">
      <table class="w-full text-sm">
        <thead class="bg-purple-100">
          <tr>
            <th class="py-2 px-3">Date</th>
            <th class="py-2 px-3">Total Hours</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($workLogs as $log): ?>
          <tr class="border-b">
            <td class="py-2 px-3"><?= $log['work_date'] ?></td>
            <td class="py-2 px-3 font-semibold text-purple-600"><?= round($log['total_seconds']/3600,2) ?> hrs</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Chart -->
    <h3 class="text-lg font-bold mb-3 text-purple-700">📈 Work Hours Chart</h3>
    <div class="bg-white shadow rounded-lg p-6">
      <canvas id="workChart" height="120"></canvas>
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

const labels = <?= json_encode(array_column($workLogs,'work_date')) ?>;
const data = <?= json_encode(array_map(fn($x)=>round($x['total_seconds']/3600,2),$workLogs)) ?>;

new Chart(document.getElementById('workChart'), {
  type: 'bar',
  data: {
    labels: labels.reverse(),
    datasets: [{
      label: 'Work Hours',
      data: data.reverse(),
      backgroundColor: '#8b5cf6'
    }]
  }
});
</script>
</body>
</html>
