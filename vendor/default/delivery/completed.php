<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['member_id'])) { header("Location: staff_login.php"); exit; }

$member_id = $_SESSION['member_id'];

$email = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$email->execute([$member_id]);
$user_email = $email->fetchColumn();

// --- Search filter ---
$search = trim($_GET['search'] ?? '');

// Fetch completed orders with optional search - CHANGED TO 'Delivery'
$sql = "SELECT * FROM assign_work WHERE assignee_email = ? AND status = 'Delivery'";
$params = [$user_email];

if($search !== ''){
    $sql .= " AND (order_number LIKE ? OR customer_first_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<title>Completed Work</title>
<meta http-equiv="refresh" content="30"> <!-- Auto-refresh every 30 sec -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
// Extra JS auto-refresh if needed
function autoRefresh() {
    setTimeout(function(){
        location.reload();
    }, 30000); // 30 seconds
}
window.onload = autoRefresh;
</script>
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

  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-2xl font-bold mb-4 text-purple-700">✅ Completed Work</h2>

    <!-- Search Filter -->
    <form method="get" class="flex gap-2 mb-4">
        <input type="text" name="search" placeholder="Search Order No or Customer" value="<?= htmlspecialchars($search) ?>" class="rounded-lg p-2 border">
        <button class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">Search</button>
        <a href="completed.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">Reset</a>
    </form>

    <div class="bg-white shadow-md rounded-lg overflow-hidden">
      <table class="w-full border-collapse">
        <thead class="bg-purple-600 text-white">
          <tr>
            <th class="py-3 px-4 text-left">ID</th>
            <th class="py-3 px-4 text-left">Order Number</th>
            <th class="py-3 px-4 text-left">Customer</th>
            <th class="py-3 px-4 text-left">Product</th>
            <th class="py-3 px-4 text-left">Quantity</th>
            <th class="py-3 px-4 text-left">Status</th>
          </tr>
        </thead>
        <tbody>
        <?php if(count($orders) === 0): ?>
          <tr><td colspan="6" class="py-4 text-center text-gray-500">No completed orders found.</td></tr>
        <?php else: ?>
        <?php foreach($orders as $row): ?>
          <tr class="border-b hover:bg-purple-50">
            <td class="py-2 px-4"><?= $row['id'] ?></td>
            <td class="py-2 px-4"><?= $row['order_number'] ?></td>
            <td class="py-2 px-4"><?= $row['customer_first_name'] ?></td>
            <td class="py-2 px-4"><?= $row['product_name'] ?></td>
            <td class="py-2 px-4"><?= htmlspecialchars($row['product_quantity']) ?><?php if(isset($row['total_quantity'])): ?> / <?= htmlspecialchars($row['total_quantity']) ?><?php endif; ?></td>
            <td class="py-2 px-4">
              <span class="px-3 py-1 text-xs rounded-full bg-green-100 text-green-700"><?= $row['status'] ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</body>
</html>