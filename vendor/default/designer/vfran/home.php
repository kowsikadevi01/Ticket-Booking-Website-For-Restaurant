<?php
session_start();
require 'db_config.php'; // PDO connection

// Debug (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check login
if (!isset($_SESSION['member_id'])) {
    header("Location: staff_login.php");
    exit;
}
$member_id = $_SESSION['member_id'];

// Get staff email
$stmt = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$stmt->execute([$member_id]);
$user_email = $stmt->fetchColumn();

// Get counts for summary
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

// Filters
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// Pagination
$limit = 10; // rows per page
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Base query
$query = "FROM assign_work WHERE assignee_email = ?";
$params = [$user_email];

// Status filter
if ($status_filter && in_array($status_filter, ['Assigned','Progress','Dispatched','Completed'])) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

// Search filter (by order number)
if ($search !== '') {
    $query .= " AND order_number LIKE ?";
    $params[] = "%$search%";
}

// Count total rows
$countStmt = $pdo->prepare("SELECT COUNT(*) ".$query);
$countStmt->execute($params);
$total_rows = $countStmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch works with pagination
$dataStmt = $pdo->prepare("SELECT * ".$query." ORDER BY id DESC LIMIT $limit OFFSET $offset");
$dataStmt->execute($params);
$recent_works = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Staff Dashboard - Home</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
    
    body {
      font-family: 'Inter', sans-serif;
    }
    
    .lavender-gradient {
      background: linear-gradient(135deg, #e6e6fa 0%, #f5f5ff 100%);
    }
    
    .card-hover {
      transition: all 0.3s ease;
    }
    
    .card-hover:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px -5px rgba(108, 92, 231, 0.15);
    }
    
    .status-badge {
      border-radius: 20px;
      padding: 0.35rem 1rem;
      font-weight: 500;
      display: inline-block;
    }
  </style>
</head>
<body class="lavender-gradient">

<div class="flex min-h-screen">
  <!-- Sidebar -->
  <div class="w-64 bg-white shadow-lg flex flex-col">
    <div class="p-6 text-center border-b border-lavender-200">
      <h1 class="text-2xl font-bold text-lavender-800">Staff Panel</h1>
      <p class="text-sm text-lavender-600 mt-1"><?= htmlspecialchars($user_email ?? 'Unknown') ?></p>
    </div>
    <nav class="flex-1 p-4 space-y-2 text-lg">
      <a href="home.php" class="block px-4 py-3 rounded-lg bg-lavender-700 text-white shadow-md">
        <span class="mr-3">🏠</span> Home
      </a>
      <a href="assigned.php" class="block px-4 py-3 rounded-lg text-lavender-700 hover:bg-lavender-100 transition-colors">
        <span class="mr-3">📌</span> Assigned
      </a>
      <a href="ongoing.php" class="block px-4 py-3 rounded-lg text-lavender-700 hover:bg-lavender-100 transition-colors">
        <span class="mr-3">⚡</span> Ongoing
      </a>
      <a href="completed.php" class="block px-4 py-3 rounded-lg text-lavender-700 hover:bg-lavender-100 transition-colors">
        <span class="mr-3">✅</span> Completed
      </a>
      <a href="profile.php" class="block px-4 py-3 rounded-lg text-lavender-700 hover:bg-lavender-100 transition-colors">
        <span class="mr-3">👤</span> Profile
      </a>
      <a href="notisfy.php" class="block px-4 py-3 rounded-lg text-lavender-700 hover:bg-lavender-100 transition-colors">
        <span class="mr-3">🔔</span> Notifications
      </a>
    </nav>
    <div class="p-4 border-t border-lavender-200">
      <a href="logout.php" class="block w-full text-center bg-lavender-700 text-white py-2 rounded-lg hover:bg-lavender-800 transition-colors shadow-md">Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-3xl font-bold mb-6 text-lavender-800">🏠 Dashboard - Home</h2>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
      <div class="bg-white shadow-md p-6 rounded-xl text-center card-hover border border-lavender-100">
        <h3 class="text-lg font-medium text-lavender-600">📌 Assigned</h3>
        <p class="text-3xl font-bold text-lavender-800 mt-2"><?= $counts['Assigned'] ?? 0 ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl text-center card-hover border border-lavender-100">
        <h3 class="text-lg font-medium text-lavender-600">⚡ Ongoing</h3>
        <p class="text-3xl font-bold text-lavender-800 mt-2"><?= $counts['Progress'] ?? 0 ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl text-center card-hover border border-lavender-100">
        <h3 class="text-lg font-medium text-lavender-600">Priority</h3>
        <p class="text-3xl font-bold text-lavender-800 mt-2"><?= $counts['Dispatched'] ?? 0 ?></p>
      </div>
      <div class="bg-white shadow-md p-6 rounded-xl text-center card-hover border border-lavender-100">
        <h3 class="text-lg font-medium text-lavender-600">✅ Completed</h3>
        <p class="text-3xl font-bold text-lavender-800 mt-2"><?= $counts['Completed'] ?? 0 ?></p>
      </div>
    </div>

    <!-- Recent Work Table -->
    <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-lavender-100">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-lavender-700 text-white px-6 py-4 space-y-3 md:space-y-0">
        <h3 class="text-xl font-semibold">📋 Recent Works</h3>
        <!-- Responsive Filter Form -->
        <form method="get" class="flex flex-col md:flex-row md:items-center md:space-x-3 space-y-3 md:space-y-0 w-full md:w-auto">
          <select name="status" class="rounded-lg text-lavender-800 p-2 focus:ring-2 focus:ring-lavender-400 border-lavender-200">
            <option value="">All Statuses</option>
            <option value="Assigned"   <?= $status_filter=='Assigned'?'selected':'' ?>>Assigned</option>
            <option value="Progress"   <?= $status_filter=='Progress'?'selected':'' ?>>Ongoing</option>
            <option value="Dispatched" <?= $status_filter=='Dispatched'?'selected':'' ?>>Priority</option>
            <option value="Completed"  <?= $status_filter=='Completed'?'selected':'' ?>>Completed</option>
          </select>

          <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                 placeholder="Search order number" 
                 class="rounded-lg p-2 text-lavender-800 focus:ring-2 focus:ring-lavender-400 w-full md:w-48 border-lavender-200">

          <div class="flex space-x-2">
            <button class="bg-white text-lavender-700 px-4 py-2 rounded-lg hover:bg-lavender-50 transition-colors font-medium">Filter</button>
            <a href="home.php" class="bg-lavender-100 text-lavender-700 px-4 py-2 rounded-lg hover:bg-lavender-200 transition-colors font-medium">Reset</a>
          </div>
        </form>
      </div>

      <table class="w-full text-lg border-collapse">
        <thead class="bg-lavender-100">
          <tr>
            <th class="py-4 px-6 text-left text-lavender-700 font-semibold">ID</th>
            <th class="py-4 px-6 text-left text-lavender-700 font-semibold">Order</th>
            <th class="py-4 px-6 text-left text-lavender-700 font-semibold">Product</th>
            <th class="py-4 px-6 text-left text-lavender-700 font-semibold">Status</th>
          </tr>
        </thead>
        <tbody>
        <?php if($recent_works): ?>
          <?php foreach($recent_works as $work): ?>
            <?php
              // Map Dispatched → Priority for display
              $status_text = $work['status'];
              if($status_text == 'Dispatched') $status_text = 'Priority';
              
              // Status badge colors
              $status_classes = [
                'Assigned' => 'bg-lavender-100 text-lavender-800',
                'Progress' => 'bg-blue-100 text-blue-800',
                'Priority' => 'bg-purple-100 text-purple-800',
                'Dispatched' => 'bg-purple-100 text-purple-800',
                'Completed' => 'bg-gray-100 text-gray-800'
              ];
            ?>
            <tr class="border-b border-lavender-100 hover:bg-lavender-50 transition-colors">
              <td class="py-4 px-6 text-lavender-900"><?= $work['id'] ?></td>
              <td class="py-4 px-6 text-lavender-900"><?= htmlspecialchars($work['order_number'] ?? '-') ?></td>
              <td class="py-4 px-6 text-lavender-900"><?= htmlspecialchars($work['product_name'] ?? '-') ?></td>
              <td class="py-4 px-6">
                <span class="status-badge <?= $status_classes[$work['status']] ?>">
                  <?= htmlspecialchars($status_text) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" class="py-8 text-center text-lavender-600 text-lg">
              No work found. <?= ($status_filter || $search) ? 'Try changing your filters.' : '' ?>
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
      <div class="flex justify-center items-center space-x-3 py-6 bg-lavender-50">
        <?php if ($page > 1): ?>
          <a href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>"
             class="px-4 py-2 bg-white text-lavender-700 rounded-lg hover:bg-lavender-100 transition-colors border border-lavender-200 shadow-sm">
            ⬅ Prev
          </a>
        <?php endif; ?>
        <span class="px-4 py-2 bg-lavender-200 text-lavender-800 rounded-lg font-medium">
          Page <?= $page ?> of <?= $total_pages ?>
        </span>
        <?php if ($page < $total_pages): ?>
          <a href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>"
             class="px-4 py-2 bg-white text-lavender-700 rounded-lg hover:bg-lavender-100 transition-colors border border-lavender-200 shadow-sm">
            Next ➡
          </a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<script>
  // Add custom lavender color palette to Tailwind
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          lavender: {
            50: '#f5f5ff',
            100: '#e6e6fa',
            200: '#d4d4f7',
            300: '#b8b8f0',
            400: '#9e9ee6',
            500: '#8a8ad8',
            600: '#7c7cc7',
            700: '#6c6cb0',
            800: '#5d5d93',
            900: '#4e4e76',
          }
        }
      }
    }
  }
</script>

</body>
</html>