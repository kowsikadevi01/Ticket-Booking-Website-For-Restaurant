<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['member_id'])) { 
    header("Location: staff_login.php"); 
    exit; 
}

$member_id = $_SESSION['member_id'];

// Staff email
$email = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$email->execute([$member_id]);
$user_email = $email->fetchColumn();

// Filters
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// Pagination
$limit = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Base query: only Assigned
$query = "FROM assign_work WHERE assignee_email = ? AND status = 'Assigned'";
$params = [$user_email];

// Status filter override
if ($status_filter && in_array($status_filter, ['Assigned','Progress','Dispatched','Completed'])) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

// Search filter: order number OR customer first name
if ($search !== '') {
    $query .= " AND (order_number LIKE ? OR customer_first_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Count total rows
$countStmt = $pdo->prepare("SELECT COUNT(*) ".$query);
$countStmt->execute($params);
$total_rows = $countStmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch orders
$sql = "SELECT * ".$query." ORDER BY assigned_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Assigned Work</title>
<meta http-equiv="refresh" content="30"> <!-- Auto-refresh every 30 seconds -->
<script src="https://cdn.tailwindcss.com"></script>
<style>
.toggle-btn{cursor:pointer;color:#4f46e5;}
.order-details-row{display:none;background:#f9f9ff;}
.order-details-content{padding:10px;}
table {table-layout: fixed;width: 100%;border-collapse: collapse;}
th, td {text-align: center;padding: 10px;border: 1px solid #eee;white-space: nowrap;}
th:nth-child(1), td:nth-child(1) { width: 5%; }
th:nth-child(2), td:nth-child(2) { width: 5%; }
th:nth-child(3), td:nth-child(3) { width: 15%; }
th:nth-child(4), td:nth-child(4) { width: 20%; }
th:nth-child(5), td:nth-child(5) { width: 20%; }
th:nth-child(6), td:nth-child(6) { width: 10%; }
th:nth-child(7), td:nth-child(7) { width: 10%; }
th:nth-child(8), td:nth-child(8) { width: 15%; }
</style>
</head>
<body class="bg-purple-50">
<div class="flex">
  <!-- Sidebar -->
  <div class="w-64 h-screen bg-white shadow-lg flex flex-col">
    <div class="p-6 text-center border-b">
      <h1 class="text-xl font-bold text-purple-600">Staff Panel</h1>
      <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($user_email) ?></p>
    </div>
<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<nav class="flex-1 p-4 space-y-2">
  <a href="home.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'home.php' ? 'bg-purple-600 text-white' : '' ?>">🏠 Home</a>
  <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'assigned.php' ? 'bg-purple-600 text-white' : '' ?>">📌 Assigned Work</a>
  <a href="ongoing.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'ongoing.php' ? 'bg-purple-600 text-white' : '' ?>">⚡ Ongoing Work</a>
  <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'completed.php' ? 'bg-purple-600 text-white' : '' ?>">✅ Completed Work</a>
  <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'profile.php' ? 'bg-purple-600 text-white' : '' ?>">👤 Profile</a>
  <a href="notisfy.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'notisfy.php' ? 'bg-purple-600 text-white' : '' ?>">🔔 Notifications</a>
</nav>
    <div class="p-4 border-t">
      <a href="/saas/logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>

<!-- Main -->
<div class="flex-1 p-8">
<h2 class="text-2xl font-bold mb-4 text-purple-700">📌 Assigned Work</h2>

<!-- Filter -->
<form method="get" class="flex flex-wrap gap-2 mb-4">
  <select name="status" class="rounded-lg p-2 border">
    <option value="">All Status</option>
    <option value="Assigned" <?= $status_filter=='Assigned'?'selected':'' ?>>Assigned</option>
  </select>
  <input type="text" name="search" placeholder="Search Order No or Customer" value="<?= htmlspecialchars($search) ?>" class="rounded-lg p-2 border">
  <button class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">Filter</button>
  <a href="assigned.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">Reset</a>
</form>

<form id="bulkForm">
<div class="my-3">
<button type="button" onclick="bulkStart()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">▶ Accept Selected</button>
</div>
<div class="bg-white shadow-md rounded-lg overflow-hidden">
<table class="w-full border-collapse">
<thead class="bg-purple-600 text-white">
<tr>
<th><input type="checkbox" id="selectAll"></th>
<th>ID</th>
<th>Order Number</th>
<th>Customer</th>
<th>Product</th>
<th>Quantity</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach($orders as $row): ?>
<tr class="border-b hover:bg-purple-50">
<td><input type="checkbox" name="order_ids[]" value="<?= $row['id'] ?>"></td>
<td class="toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= $row['id'] ?></td>
<td class="toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= $row['order_number'] ?></td>
<td class="toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= $row['customer_first_name'] ?></td>
<td class="toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= $row['product_name'] ?></td>
<td class="toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= htmlspecialchars($row['total_quantity'] ?? $row['product_quantity']) ?></td>
<td><span class="px-3 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700"><?= $row['status'] ?></span></td>
<td><button type="button" onclick="updateStatus(<?= $row['id'] ?>,'Progress')" class="bg-purple-500 text-white px-4 py-1 rounded-lg hover:bg-purple-600">▶ Accept</button></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</form>

<!-- Pagination -->

  <div class="flex justify-center items-center gap-2 py-3">
    <?php if($page>1): ?>
    <a href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>" 
       class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">⬅ Prev</a>
    <?php endif; ?>
    <span class="px-4 py-2 bg-purple-100 text-purple-700 rounded">
      Page <?= $page ?> of <?= $total_pages ?>
    </span>
    <?php if($page<$total_pages): ?>
    <a href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>" 
       class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Next ➡</a>
    <?php endif; ?>
  </div>


<script>
function updateStatus(id,status){
  fetch("update_order_status.php", {
    method:"POST",
    headers:{"Content-Type":"application/x-www-form-urlencoded"},
    body:`order_id=${id}&status=${status}`
  }).then(r=>r.text()).then(d=>{
    location.reload(); // Instant refresh after update
  })
}

function toggleDetails(rowId){
  const el = document.getElementById(rowId);
  if(el) el.style.display = (el.style.display==='table-row')?'none':'table-row';
}

// Select All
document.getElementById('selectAll').addEventListener('change', function(){
  document.querySelectorAll('input[name="order_ids[]"]').forEach(cb => cb.checked = this.checked);
});

// Bulk Start - FIXED VERSION
function bulkStart(){
  const ids = Array.from(document.querySelectorAll('input[name="order_ids[]"]:checked')).map(cb=>cb.value);
  if(ids.length===0){ 
    alert('Please select at least one order');
    return; 
  }
  
  console.log('Bulk updating IDs:', ids); // Debug log
  
  // Use Promise.all to wait for ALL requests to complete
  Promise.all(
    ids.map(id => 
      fetch("update_order_status.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: `order_id=${id}&status=Progress`
      }).then(response => response.text())
    )
  ).then(results => {
    console.log('All bulk updates completed:', results);
    location.reload(); // Only reload after ALL requests are done
  }).catch(error => {
    console.error('Bulk update error:', error);
    alert('Some updates failed, please check console');
  });
}
</script>
</body>
</html>
