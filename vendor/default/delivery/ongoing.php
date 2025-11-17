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

// ---------------- Pagination ----------------
$limit = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// ---------------- Search Filter ----------------
$search = trim($_GET['search'] ?? '');
$where = "assignee_email = ? AND status = 'Progress'";
$params = [$user_email];

if($search!==''){
    $where .= " AND (order_number LIKE ? OR customer_first_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// count total progress orders
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM assign_work WHERE $where");
$countStmt->execute($params);
$total_rows = $countStmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// fetch progress orders with completion info
$sql = "SELECT aw.*, 
               completed_staff.email as completed_by_email,
               completed_staff.name as completed_by_name
        FROM assign_work aw 
        LEFT JOIN staff_users completed_staff ON aw.completed_by_member_id = completed_staff.id 
        WHERE $where 
        ORDER BY assigned_at DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---------------- Helpers ----------------
function formatCustomization($jsonCustom) {
    if (empty($jsonCustom)) return "No customizations";
    $data = json_decode($jsonCustom, true);
    if (!$data || !is_array($data)) return nl2br(htmlspecialchars($jsonCustom));

    $output = '<div class="space-y-2">';
    foreach ($data as $item) {
        $name = htmlspecialchars($item['name'] ?? '');
        $value = $item['value'] ?? '';
        if (in_array(strtolower($name), ['_has_gpo','_gpo_product_group','_gpo_parent_product_group','_gpo_field_name'])) continue;

        if (preg_match('/^https?:\/\/.*\.(jpg|jpeg|png|gif|pdf|txt|docx?)$/i', $value)) {
            $output .= "<div class='p-2 rounded bg-yellow-50 border-l-4 border-yellow-400'>
                          <strong>{$name}</strong><br>
                          <a href='" . htmlspecialchars($value) . "' target='_blank' class='text-orange-600 font-semibold'>📷 View Pic</a>
                          | <a href='download.php?file=" . urlencode($value) . "' class='text-blue-600 font-semibold'>⬇ Download</a>
                        </div>";
        } else {
            $output .= "<div>
                          <strong>{$name}:</strong> <span class='text-gray-700'>{$value}</span>
                        </div>";
        }
    }
    $output .= '</div>';
    return $output;
}

function formatStageHistory($history) {
    if (empty($history)) return "No history recorded";
    
    $entries = explode("\n", $history);
    $output = '<div class="space-y-2 max-h-60 overflow-y-auto">';
    
    foreach ($entries as $entry) {
        $entry = trim($entry);
        if (!empty($entry)) {
            if (strpos($entry, 'DELIVERY_COMPLETED') !== false) {
                $output .= "<div class='p-2 bg-green-50 border-l-4 border-green-500 rounded'>";
                $output .= "✅ <strong>" . htmlspecialchars($entry) . "</strong>";
                $output .= "</div>";
            } else {
                $output .= "<div class='p-2 bg-gray-50 border-l-4 border-gray-300 rounded'>";
                $output .= htmlspecialchars($entry);
                $output .= "</div>";
            }
        }
    }
    
    $output .= '</div>';
    return $output;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Ongoing Work</title>
<meta http-equiv="refresh" content="30">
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
    <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
    <nav class="flex-1 p-4 space-y-2">
      <a href="home.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'home.php' ? 'bg-purple-600 text-white' : '' ?>">🏠 Home</a>
      <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'assigned.php' ? 'bg-purple-600 text-white' : '' ?>">📌 Assigned Work</a>
      <a href="ongoing.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'ongoing.php' ? 'bg-purple-600 text-white' : '' ?>">⚡ Ongoing Work</a>
      <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'completed.php' ? 'bg-purple-600 text-white' : '' ?>">✅ Completed Work</a>
      <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'profile.php' ? 'bg-purple-600 text-white' : '' ?>">👤 Profile</a>
      <a href="notify.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'notify.php' ? 'bg-purple-600 text-white' : '' ?>">🔔 Notifications</a>
    </nav>
    <div class="p-4 border-t">
      <a href="/saas/logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-2xl font-bold mb-6 text-purple-700">⚡ Ongoing Work</h2>

    <!-- Search & Bulk Controls -->
    <div class="flex flex-wrap gap-2 mb-4 items-center">
      <form method="get" class="flex gap-2 flex-wrap">
        <input type="text" name="search" placeholder="Search Order / Customer" value="<?= htmlspecialchars($search) ?>" class="rounded-lg p-2 border">
        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">Search</button>
        <a href="ongoing.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">Reset</a>
      </form>

      <div class="flex items-center gap-2 ml-auto">
        <input type="checkbox" id="selectAllOrders">
        <label for="selectAllOrders" class="font-semibold">Select All</label>
        <button type="button" onclick="bulkComplete()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">✅ Delivery Complete Selected</button>
      </div>
    </div>

    <div class="bg-white shadow-md rounded-lg overflow-x-auto">
      <table class="w-full border-collapse">
        <thead class="bg-purple-600 text-white">
          <tr>
            <th><input type="checkbox" id="selectAllOrdersTop"></th>
            <th>ID</th>
            <th>Order Number</th>
            <th>Customer</th>
            <th>Product</th>
            <th>Quantity</th>
            <th>Completed By</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($orders as $row): ?>
          <tr class="border-b hover:bg-purple-50">
            <td><input type="checkbox" name="order_ids[]" value="<?= $row['id'] ?>"></td>
            <td><?= $row['id'] ?></td>
            <td><?= $row['order_number'] ?></td>
            <td><?= $row['customer_first_name'] ?></td>
            <td><?= $row['product_name'] ?></td>
            <td><?= htmlspecialchars($row['product_quantity']) ?></td>
            <td>
              <?php if($row['completed_by_member_id']): ?>
                <div class="text-sm">
                  <div class="font-semibold"><?= htmlspecialchars($row['completed_by_name'] ?? $row['completed_by_email']) ?></div>
                  <?php if($row['delivery_completed_at']): ?>
                    <div class="text-gray-500 text-xs"><?= date('M j, g:i A', strtotime($row['delivery_completed_at'])) ?></div>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <span class="text-gray-400">-</span>
              <?php endif; ?>
            </td>
            <td><span class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700"><?= $row['status'] ?></span></td>
            <td>
              <button onclick="updateStatus(<?= $row['id'] ?>,'Delivery')" class="bg-purple-500 text-white px-4 py-1 rounded-lg hover:bg-purple-600">✅ Delivery Complete</button>
            </td>
          </tr>

          <tr>
            <td colspan="9" class="p-2">
              <div class="flex gap-2 mb-2">
                <button onclick="toggleCustom(<?= $row['id'] ?>)" class="bg-indigo-500 text-white px-3 py-1 rounded-lg hover:bg-indigo-600">🎨 Customization</button>
                <button onclick="toggleHistory(<?= $row['id'] ?>)" class="bg-green-500 text-white px-3 py-1 rounded-lg hover:bg-green-600">📋 Stage History</button>
              </div>
              
              <div id="custom-<?= $row['id'] ?>" class="hidden mt-2 p-3 bg-gray-50 rounded border">
                <?= formatCustomization($row['customization'] ?? '') ?>
              </div>
              
              <div id="history-<?= $row['id'] ?>" class="hidden mt-2 p-3 bg-blue-50 rounded border">
                <?= formatStageHistory($row['stage_history'] ?? '') ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Footer Pagination -->
    
      <div class="flex justify-center items-center gap-2 py-3">
        <?php if($page>1): ?>
        <a href="?search=<?= urlencode($search) ?>&page=<?= $page-1 ?>" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">⬅ Prev</a>
        <?php endif; ?>
        <span class="px-4 py-2 bg-purple-100 text-purple-700 rounded">
          Page <?= $page ?> of <?= $total_pages ?>
        </span>
        <?php if($page<$total_pages): ?>
        <a href="?search=<?= urlencode($search) ?>&page=<?= $page+1 ?>" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Next ➡</a>
        <?php endif; ?>
      </div>


<script>
// Single Status Update
function updateStatus(id,status){
  fetch("update_order_status.php", {
    method:"POST",
    headers:{"Content-Type":"application/x-www-form-urlencoded"},
    body:`order_id=${id}&status=Delivery`
  }).then(()=> location.reload());
}

// Toggle customization
function toggleCustom(id){
  document.getElementById("custom-"+id).classList.toggle("hidden");
}

// Toggle history
function toggleHistory(id){
  document.getElementById("history-"+id).classList.toggle("hidden");
}

// Select All
document.getElementById('selectAllOrders').addEventListener('change', function(){
  document.querySelectorAll('input[name="order_ids[]"]').forEach(cb => cb.checked = this.checked);
});
document.getElementById('selectAllOrdersTop').addEventListener('change', function(){
  document.querySelectorAll('input[name="order_ids[]"]').forEach(cb => cb.checked = this.checked);
});

// ✅ Bulk Complete without alert
function bulkComplete(){
  const ids = Array.from(document.querySelectorAll('input[name="order_ids[]"]:checked')).map(cb => cb.value);
  
  if(ids.length === 0) return;
  
  const bulkBtn = document.querySelector('button[onclick="bulkComplete()"]');
  const originalText = bulkBtn.innerHTML;
  bulkBtn.innerHTML = '⏳ Processing...';
  bulkBtn.disabled = true;

  Promise.all(
    ids.map(id => 
      fetch("update_order_status.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: `order_id=${id}&status=Delivery`
      })
    )
  ).then(() => {
    location.reload(); // reload quietly after updates
  }).catch(() => {
    bulkBtn.innerHTML = originalText;
    bulkBtn.disabled = false;
  });
}
</script>
</body>
</html>