<?php
session_start();
require 'db_config.php'; // PDO connection

// Debug mode (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ===================== LOGIN CHECK =====================
if (!isset($_SESSION['member_id'])) {
    header("Location: staff_login.php");
    exit;
}

$member_id = $_SESSION['member_id'];

// ===================== FETCH USER EMAIL =====================
$stmt = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$stmt->execute([$member_id]);
$user_email = $stmt->fetchColumn();

// ===================== SUMMARY COUNTS =====================
$counts = [
    'Assigned'   => 0,
    'Progress'   => 0,
    'Dispatched' => 0,
    'Completed'  => 0,
];

$sql = "SELECT status, COUNT(*) as total FROM assign_work WHERE assignee_email = ? GROUP BY status";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_email]);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $counts[$row['status']] = $row['total'];
}

// ===================== FILTERS =====================
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// ===================== PAGINATION =====================
$limit = 9; // rows per page
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// ===================== BASE QUERY =====================
$query = "FROM assign_work WHERE assignee_email = ?";
$params = [$user_email];

// ----- Status filter -----
if ($status_filter && in_array($status_filter, ['Assigned', 'Progress', 'Dispatched', 'Completed'])) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

// ----- Search filter (order number / customer name / phone) -----
if ($search !== '') {
    $query .= " AND (order_number LIKE ? OR customer_first_name LIKE ? OR phone_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// ===================== COUNT TOTAL ROWS =====================
$countStmt = $pdo->prepare("SELECT COUNT(*) " . $query);
$countStmt->execute($params);
$total_rows = $countStmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// ===================== FETCH DATA WITH PAGINATION =====================
$dataStmt = $pdo->prepare("SELECT * " . $query . " ORDER BY id DESC LIMIT $limit OFFSET $offset");
$dataStmt->execute($params);
$recent_works = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Staff Dashboard - Home</title>
  <meta http-equiv="refresh" content="30"> <!-- Auto-refresh every 30 seconds -->
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-purple-50 font-sans">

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
    <h2 class="text-3xl font-bold mb-6 text-purple-700">🏠 Dashboard - Home</h2>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
      <div class="bg-white shadow-lg p-6 rounded-2xl text-center hover:shadow-xl transition">
        <h3 class="text-lg font-medium text-gray-600">📌 Assigned</h3>
        <p class="text-3xl font-bold text-purple-600"><?= $counts['Assigned'] ?? 0 ?></p>
      </div>
      <div class="bg-white shadow-lg p-6 rounded-2xl text-center hover:shadow-xl transition">
        <h3 class="text-lg font-medium text-gray-600">⚡ Ongoing</h3>
        <p class="text-3xl font-bold text-blue-600"><?= $counts['Progress'] ?? 0 ?></p>
      </div>
      <div class="bg-white shadow-lg p-6 rounded-2xl text-center hover:shadow-xl transition">
        <h3 class="text-lg font-medium text-gray-600">Priority</h3>
        <p class="text-3xl font-bold text-green-600"><?= $counts['Dispatched'] ?? 0 ?></p>
      </div>
      <div class="bg-white shadow-lg p-6 rounded-2xl text-center hover:shadow-xl transition">
        <h3 class="text-lg font-medium text-gray-600">✅ Completed</h3>
        <p class="text-3xl font-bold text-gray-800"><?= $counts['Completed'] ?? 0 ?></p>
      </div>
    </div>

    <!-- Recent Work Table -->
    <div class="bg-white shadow-lg rounded-xl overflow-hidden">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-purple-600 text-white px-4 py-3 space-y-2 md:space-y-0">
        <h3 class="text-lg font-semibold">📋 Recent Works</h3>
        <form method="get" class="flex flex-col md:flex-row md:items-center md:space-x-2 space-y-2 md:space-y-0 w-full md:w-auto">
          <select name="status" class="rounded-lg text-gray-700 p-2 focus:ring-2 focus:ring-purple-400">
            <option value="">All</option>
            <option value="Assigned" <?= $status_filter=='Assigned'?'selected':'' ?>>Assigned</option>
            <option value="Progress" <?= $status_filter=='Progress'?'selected':'' ?>>Progress</option>
            <option value="Dispatched" <?= $status_filter=='Dispatched'?'selected':'' ?>>Priority</option>
            <option value="Completed" <?= $status_filter=='Completed'?'selected':'' ?>>Completed</option>
          </select>

          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                 placeholder="Search order / customer / phone" 
                 class="rounded-lg p-2 text-gray-700 focus:ring-2 focus:ring-purple-400 w-full md:w-48">

          <div class="flex space-x-2">
            <button class="bg-white text-purple-600 px-4 py-2 rounded-lg hover:bg-purple-100">Filter</button>
            <a href="home.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">Reset</a>
          </div>
        </form>
      </div>

      <table class="w-full text-lg border-collapse">
        <thead class="bg-purple-100">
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
        <?php if($recent_works): ?>
          <?php foreach($recent_works as $work): ?>
            <?php
              $status_text = $work['status'];
              if($status_text == 'Dispatched') $status_text = 'Priority';
            ?>
            <tr class="border-b hover:bg-purple-50 transition">
              <td class="py-3 px-4"><?= $work['id'] ?></td>
              <td class="py-3 px-4"><?= htmlspecialchars($work['order_number'] ?? '-') ?></td>
              <td class="py-3 px-4"><?= htmlspecialchars($work['customer_first_name'] ?? '-') ?></td>
              <td class="py-3 px-4"><?= htmlspecialchars($work['product_name'] ?? '-') ?></td>
              <td class="py-3 px-4"><?= htmlspecialchars($work['product_quantity'] ?? '-') ?></td>
              <td class="py-3 px-4">
                <span class="px-4 py-1 text-sm font-medium rounded-full 
                  <?= $work['status']=='Progress' ? 'bg-blue-100 text-blue-700' : 
                      ($work['status']=='Dispatched' ? 'bg-green-100 text-green-700' : 
                      ($work['status']=='Completed' ? 'bg-gray-200 text-gray-700' : 'bg-yellow-100 text-yellow-700')) ?>">
                  <?= htmlspecialchars($status_text) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7" class="py-6 text-center text-gray-500 text-lg">No work found.</td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>

<!-- Footer Pagination -->
<?php if ($total_pages > 1): ?>
<footer class="w-full flex justify-center items-center mt-10 mb-6">
  <div class="flex items-center space-x-6 bg-white border border-gray-200 shadow-lg rounded-2xl px-8 py-4">

    <!-- Prev Button -->
    <?php if ($page > 1): ?>
      <a href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>"
         class="px-6 py-2 text-sm md:text-base font-semibold text-white bg-gradient-to-r from-purple-500 to-indigo-500 
                rounded-full shadow-md hover:scale-105 transition-all duration-200">
        ⬅ Prev
      </a>
    <?php else: ?>
      <span class="px-6 py-2 text-sm md:text-base font-semibold bg-gray-200 text-gray-400 
                   rounded-full shadow-inner cursor-not-allowed">
        ⬅ Prev
      </span>
    <?php endif; ?>

    <!-- Page Info -->
    <span class="px-6 py-2 text-lg font-bold text-purple-700 bg-purple-100 rounded-full shadow-inner">
      Page <?= $page ?> / <?= $total_pages ?>
    </span>

    <!-- Next Button -->
    <?php if ($page < $total_pages): ?>
      <a href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>"
         class="px-6 py-2 text-sm md:text-base font-semibold text-white bg-gradient-to-r from-purple-500 to-indigo-500 
                rounded-full shadow-md hover:scale-105 transition-all duration-200">
        Next ➡
      </a>
    <?php else: ?>
      <span class="px-6 py-2 text-sm md:text-base font-semibold bg-gray-200 text-gray-400 
                   rounded-full shadow-inner cursor-not-allowed">
        Next ➡
      </span>
    <?php endif; ?>

  </div>
</footer>
<?php endif; ?>


    </div>
  </div>
</div>

</body>
</html>
