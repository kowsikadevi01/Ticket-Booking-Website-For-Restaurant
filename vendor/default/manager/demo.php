<?php
// demo.php - Manager Dashboard Home
session_start();

// Redirect if not authenticated
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

$current_page = basename($_SERVER['PHP_SELF']); // for active sidebar

// ================== DATABASE CONNECTIONS ==================
$host1 = 'localhost';
$dbname1 = 'hotelpavieshpark_modern';
$username1 = 'hotelpavieshpark_gifts';
$password1 = 'Developer@2025';

$host2 = 'localhost';
$dbname2 = 'hotelpavieshpark_saas_app';
$username2 = 'hotelpavieshpark_admin';
$password2 = 'Developer@2025';

try {
    $pdo1 = new PDO("mysql:host=$host1;dbname=$dbname1", $username1, $password1);
    $pdo1->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo2 = new PDO("mysql:host=$host2;dbname=$dbname2", $username2, $password2);
    $pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ================== FETCH DASHBOARD STATS ==================
$stats_data = [
    'total_orders' => 0,
    'designer' => 0,
    'packing' => 0,
    'dispatch' => 0,
    'tracking' => 0,
    'delivered' => 0
];

try {
    $stmt = $pdo1->query("SELECT COUNT(*) as total FROM custom_orders");
    $stats_data['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt = $pdo2->query("
        SELECT LOWER(TRIM(role)) AS role_name, COUNT(*) AS total_count
        FROM staff_users GROUP BY role_name
    ");
    $role_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $role_map = [
        'designer' => 'designer',
        'packing' => 'packing',
        'dispatch' => 'dispatch',
        'tracking' => 'tracking',
        'delivery' => 'delivered'
    ];

    foreach ($role_counts as $row) {
        $role = $row['role_name'];
        if (isset($role_map[$role])) {
            $stats_data[$role_map[$role]] = $row['total_count'];
        }
    }
} catch (PDOException $e) {}

// ================== RECENT ORDERS ==================
$grouped_orders = [];
try {
    $stmt = $pdo1->query("
        SELECT order_number, customer_first_name, customer_last_name, total_price, product_name, created_at
        FROM custom_orders ORDER BY created_at DESC LIMIT 20
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $oid = $row['order_number'];
        if (!isset($grouped_orders[$oid])) {
            $grouped_orders[$oid] = [
                'order_number' => $oid,
                'customer_name' => $row['customer_first_name'] . ' ' . ($row['customer_last_name'] ?? ''),
                'total_price' => $row['total_price'],
                'created_at' => $row['created_at'],
                'products' => []
            ];
        }
        $grouped_orders[$oid]['products'][] = $row['product_name'];
    }
} catch (PDOException $e) {}

// ================== TEAM WORKLOAD ==================
$team_workload = [];
try {
    $stmt = $pdo2->query("SELECT team_name, active_tasks, member_count, icon, color FROM teams");
    $team_workload = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manager Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
  --primary: #4361ee;
  --primary-light: #eef2ff;
  --secondary: #3f37c9;
  --success: #10b981;
  --danger: #ef4444;
  --warning: #f59e0b;
  --info: #3b82f6;
  --dark: #1f2937;
  --light: #f8fafc;
  --gray: #94a3b8;
  --card-border-radius: 16px;
  --card-shadow: 0 10px 30px rgba(0,0,0,0.08);
  --transition: all 0.3s ease;
  --sidebar-width: 280px;
}

*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter','Segoe UI',sans-serif;}
body{background:#f1f5f9;color:#334155;line-height:1.6;}
.dashboard-container{display:flex;min-height:100vh;}

/* Sidebar */
.sidebar{width:var(--sidebar-width);background:linear-gradient(to bottom,var(--dark),#2d3748);color:#fff;position:fixed;height:100vh;overflow-y:auto;transition:var(--transition);z-index:1000;}
.sidebar-header{padding:1.5rem;display:flex;align-items:center;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar-header h2{margin-left:10px;font-weight:600;font-size:1.4rem;}
.sidebar-menu{padding:1rem 0;}
.menu-item{display:flex;align-items:center;padding:1rem 1.5rem;color:rgba(255,255,255,0.85);text-decoration:none;position:relative;transition:var(--transition);font-size:1rem;}
.menu-item:hover,.menu-item.active{background:rgba(255,255,255,0.1);color:white;padding-left:2rem;}
.menu-item i{margin-right:12px;font-size:1.1rem;width:24px;text-align:center;}
.menu-item.active::before{content:'';position:absolute;left:0;top:0;height:100%;width:4px;background:var(--primary);}

/* Main Content */
.main-content{flex:1;margin-left:var(--sidebar-width);padding:2rem;}

/* Cards */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.5rem;margin-bottom:2rem;}
.stat-card{background:white;border-radius:var(--card-border-radius);padding:1.5rem;box-shadow:var(--card-shadow);transition:var(--transition);}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 15px 40px rgba(0,0,0,0.12);}
.stat-header{display:flex;justify-content:space-between;align-items:center;}
.stat-header i{font-size:1.5rem;color:var(--primary);}
.stat-value{font-size:2rem;font-weight:700;color:var(--dark);margin-top:0.5rem;}

/* Table */
.card{background:white;border-radius:var(--card-border-radius);padding:1.8rem;box-shadow:var(--card-shadow);margin-bottom:2rem;}
.card h2{margin-bottom:1.2rem;font-weight:700;color:var(--dark);}
table{width:100%;border-collapse:separate;border-spacing:0;margin-top:10px;}
th,td{padding:12px 15px;text-align:left;border-bottom:1px solid #e2e8f0;}
th{background:var(--primary-light);color:var(--dark);font-weight:600;}
tr:hover{background:var(--primary-light);}

/* Chart */
.team-card{background:white;border-radius:var(--card-border-radius);padding:1.8rem;box-shadow:var(--card-shadow);margin-bottom:2rem;}
canvas{height:350px !important;}
</style>
</head>
<body>
<div class="dashboard-container">
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-chart-line fa-2x"></i><h2>Manager Panel</h2>
    </div>
    <div class="sidebar-menu">
      <a href="demo.php" class="menu-item active"><i class="fas fa-home"></i>Dashboard</a>
      <a href="assign_work.php" class="menu-item"><i class="fas fa-tasks"></i>Assign Work</a>
      <a href="new_orders.php" class="menu-item"><i class="fas fa-plus-circle"></i>New Orders</a>
      <a href="order_history.php" class="menu-item"><i class="fas fa-history"></i>Order History</a>
      <a href="notification.php" class="menu-item"><i class="fas fa-bell"></i>Notifications</a>
      <a href="team.php" class="menu-item"><i class="fas fa-users"></i>Team</a>
      <a href="profile.php" class="menu-item"><i class="fas fa-user-cog"></i>Profile</a>
      <a href="manager_logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i>Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <h1>Dashboard Overview</h1>

    <!-- Stats -->
    <div class="stats-grid">
      <?php foreach($stats_data as $key => $value): ?>
      <div class="stat-card">
        <div class="stat-header">
          <h3><?= ucfirst(str_replace('_',' ',$key)) ?></h3>
          <i class="fas fa-circle"></i>
        </div>
        <div class="stat-value"><?= $value ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Recent Orders -->
    <div class="card">
      <h2><i class="fas fa-receipt"></i> Recent Orders</h2>
      <table>
        <thead><tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach($grouped_orders as $order): ?>
          <tr>
            <td><?= htmlspecialchars($order['order_number']) ?></td>
            <td><?= htmlspecialchars($order['customer_name']) ?></td>
            <td>₹<?= htmlspecialchars($order['total_price']) ?></td>
            <td><?= htmlspecialchars($order['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Team Workload -->
    <div class="team-card">
      <h2><i class="fas fa-users"></i> Team Workload</h2>
      <canvas id="teamWorkloadChart"></canvas>
    </div>
  </div>
</div>

<script>
const ctx = document.getElementById('teamWorkloadChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ['Designer', 'Packing', 'Dispatch', 'Tracking', 'Delivery'],
    datasets: [{
      label: 'Workload (%)',
      data: [40, 65, 80, 50, 30],
      backgroundColor: ['#4361ee','#3b82f6','#f59e0b','#10b981','#ef4444'],
      borderRadius:6
    }]
  },
  options: {
    responsive:true,
    maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{y:{beginAtZero:true,max:100}}
  }
});
</script>
</body>
</html>
