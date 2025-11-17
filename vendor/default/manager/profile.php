<?php
session_start();
require 'db_config.php';

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Redirect if not logged in
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    echo "Please login as manager first.";
    exit;
}

$manager_email = $_SESSION['manager_email'] ?? '';

// Get manager details
$stmt = $pdo->prepare("SELECT manager_id, member_id, username, email FROM managers WHERE email = ?");
$stmt->execute([$manager_email]);
$manager = $stmt->fetch(PDO::FETCH_ASSOC);
$manager_id = $manager['manager_id'] ?? 0;

// Fetch staff users
$staff_stmt = $pdo->query("SELECT name, email, role, member_id FROM staff_users");
$staff = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);

// Assigned/unassigned count
$assigned_count = 0;
$unassigned_count = 0;
foreach ($staff as $s) {
    if (!empty($s['member_id'])) $assigned_count++;
    else $unassigned_count++;
}

// Total active hours
$total_hours = '0:00:00';
try {
    $hours_stmt = $pdo->prepare("
        SELECT SEC_TO_TIME(SUM(TIMESTAMPDIFF(SECOND, check_in, check_out))) as total_time 
        FROM attendance 
        WHERE manager_id = ?
    ");
    $hours_stmt->execute([$manager_id]);
    $hours = $hours_stmt->fetch(PDO::FETCH_ASSOC);
    $total_hours = $hours['total_time'] ?? '0:00:00';
} catch (Exception $e) {
    $total_hours = '0:00:00';
}

// Filter + Sort
$filter = $_GET['filter'] ?? 'all';
$sort = $_GET['sort'] ?? 'name';
$filtered_staff = array_filter($staff, function($s) use ($filter) {
    if ($filter === 'assigned') return !empty($s['member_id']);
    if ($filter === 'unassigned') return empty($s['member_id']);
    return true;
});
usort($filtered_staff, fn($a, $b) => strcasecmp($a[$sort] ?? '', $b[$sort] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manager Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
  --primary: #2563eb;
  --dark: #1e293b;
  --light-bg: #f1f5f9;
  --white: #fff;
  --text: #334155;
  --blue: #87cefa;
  --success: #10b981;
  --danger: #ef4444;
  --shadow: 0 8px 20px rgba(0,0,0,0.08);
}

* {
  box-sizing: border-box;
  transition: all 0.2s ease;
}

body {
  margin: 0;
  font-family: 'Segoe UI', sans-serif;
  background: var(--light-bg);
  color: var(--text);
}

/* =============== SIDEBAR =============== */
.dashboard-container {
  display: flex;
  min-height: 100vh;
}

.sidebar {
  width: 280px;
  background: linear-gradient(180deg, var(--dark), #334155);
  color: var(--white);
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow);
  position: fixed;
  height: 100%;
}

.sidebar-header {
  text-align: center;
  padding: 30px 0;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header i {
  font-size: 2.5rem;
}

.sidebar-header h2 {
  margin: 10px 0 0;
  font-size: 22px;
}

.sidebar-menu {
  flex: 1;
  display: flex;
  flex-direction: column;
  margin-top: 15px;
}

.menu-item {
  padding: 15px 25px;
  text-decoration: none;
  color: #cbd5e1;
  display: flex;
  align-items: center;
  border-left: 4px solid transparent;
}

.menu-item i {
  margin-right: 12px;
}

.menu-item:hover {
  background: rgba(255,255,255,0.1);
  border-left: 4px solid var(--primary);
  color: #fff;
}

.menu-item.active {
  background: rgba(255,255,255,0.15);
  border-left: 4px solid var(--primary);
  color: #fff;
  font-weight: 600;
}

/* =============== MAIN CONTENT =============== */
.main-content {
  margin-left: 260px;
  padding: 40px;
  flex: 1;
}

h2 {
  margin: 0 0 25px;
  font-size: 28px;
  font-weight: 700;
  color: var(--dark);
}

/* =============== WIDGETS =============== */
.widgets {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  margin-bottom: 30px;
}

.widget {
  flex: 1;
  min-width: 240px;
  background: var(--white);
  padding: 25px;
  border-radius: 14px;
  box-shadow: var(--shadow);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.widget:hover {
  transform: translateY(-4px);
}

.widget i {
  font-size: 2.5rem;
  color: var(--primary);
}

.widget .info h3 {
  font-size: 28px;
  margin: 0;
}

.widget .info p {
  margin: 5px 0 0;
  font-size: 14px;
  color: var(--blue);
}

/* =============== PROFILE CARD =============== */
.profile-card {
  background: var(--white);
  padding: 30px;
  border-radius: 14px;
  box-shadow: var(--shadow);
  margin-bottom: 40px;
}

.profile-card h3 {
  margin: 0 0 20px;
  font-size: 22px;
  color: var(--dark);
}

.profile-card p {
  margin: 8px 0;
  font-size: 16px;
}

.profile-card strong {
  color: var(--dark);
}

/* =============== TABLE =============== */
table {
  width: 100%;
  border-collapse: collapse;
  background: var(--white);
  border-radius: 14px;
  overflow: hidden;
  box-shadow: var(--shadow);
  font-size: 15px;
}

th, td {
  padding: 14px 20px;
  border-bottom: 1px solid #e2e8f0;
  text-align: left;
}

th {
  background: #e2e8f0;
  color: var(--dark);
  font-weight: 700;
}

tr:nth-child(even) td {
  background: #f9fafb;
}

tr:hover td {
  background: #eff6ff;
}

/* Role badges */
.role-badge {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 20px;
  color: #fff;
  font-weight: 600;
  font-size: 13px;
}

.role-badge.admin { background: var(--danger); }
.role-badge.manager { background: var(--primary); }
.role-badge.staff { background: var(--success); }
.role-badge.default { background: var(--blue); }

@media (max-width: 768px) {
  .dashboard-container {
    flex-direction: column;
  }
  .sidebar {
    width: 100%;
    height: auto;
    position: relative;
  }
  .main-content {
    margin-left: 0;
    padding: 20px;
  }
  .widgets {
    flex-direction: column;
  }
}
</style>
</head>

<body>
<div class="dashboard-container">
  <div class="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-chart-line"></i>
      <h2>Manager Panel</h2>
    </div>
    <div class="sidebar-menu">
      <a href="demo.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
      <a href="assign_work.php" class="menu-item"><i class="fas fa-tasks"></i> Assign Work</a>
      <a href="new_orders.php" class="menu-item"><i class="fas fa-plus-circle"></i> New Orders</a>
      <a href="order_history.php" class="menu-item"><i class="fas fa-history"></i> Order Status</a>
      <a href="notification.php" class="menu-item"><i class="fas fa-bell"></i> Notifications</a>
      <a href="team.php" class="menu-item"><i class="fas fa-users"></i> Team</a>
      <a href="profile.php" class="menu-item active"><i class="fas fa-user-cog"></i> Profile</a>
      <a href="manager_logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>

  <div class="main-content">
    <h2>Manager Dashboard</h2>

    <!-- Widgets -->
    <div class="widgets">
      <div class="widget">
        <i class="fas fa-user-check"></i>
        <div class="info">
          <h3><?= $assigned_count ?></h3>
          <p>Assigned Staff</p>
        </div>
      </div>
      <div class="widget">
        <i class="fas fa-user-times"></i>
        <div class="info">
          <h3><?= $unassigned_count ?></h3>
          <p>Unassigned Staff</p>
        </div>
      </div>
      <div class="widget">
        <i class="fas fa-clock"></i>
        <div class="info">
          <h3><?= $total_hours ?></h3>
          <p>Total Active Hours</p>
        </div>
      </div>
    </div>

    <!-- Profile -->
    <div class="profile-card">
      <h3><i class="fas fa-id-badge"></i> Profile Information</h3>
      <?php if ($manager): ?>
        <p><strong>ID:</strong> <?= htmlspecialchars($manager['manager_id']) ?></p>
        <p><strong>Username:</strong> <?= htmlspecialchars($manager['username']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($manager['email']) ?></p>
      <?php else: ?>
        <p style="color:var(--danger);">Manager not found.</p>
      <?php endif; ?>
    </div>

    <!-- Staff Table -->
    <h2>Staff Users</h2>
    <?php if ($filtered_staff): ?>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($filtered_staff as $i => $s): 
            $roleClass = strtolower($s['role']);
            $roleClass = in_array($roleClass, ['admin','manager','staff']) ? $roleClass : 'default';
          ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($s['name']) ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td><span class="role-badge <?= $roleClass ?>"><?= htmlspecialchars($s['role']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p>No staff users found.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
