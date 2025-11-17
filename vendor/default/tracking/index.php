<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Initialize user session if not set
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'John Doe';
    $_SESSION['user_role'] = 'Manager';
}

// Make sure session variables are set with default values if not exists
if (!isset($_SESSION['user_name'])) {
    $_SESSION['user_name'] = 'Guest User';
}

if (!isset($_SESSION['user_role'])) {
    $_SESSION['user_role'] = 'User';
}

// -------- DEMO DATA: ORDERS --------
$orders = [
    ["id"=>"ORD101", "customer"=>"Radha", "start"=>"2025-08-25", "due"=>"2025-08-30", "status"=>"Ongoing", 
     "tracking_id" => "TRK738291", "carrier" => "FedEx", "customer_id" => "CUST1001", "assigned_to" => "John Doe"],
    ["id"=>"ORD102", "customer"=>"Amit", "start"=>"2025-08-26", "due"=>"2025-08-31", "status"=>"In Progress", 
     "tracking_id" => "TRK738292", "carrier" => "UPS", "customer_id" => "CUST1002", "assigned_to" => "Sarah Wilson"],
    ["id"=>"ORD103", "customer"=>"Priya", "start"=>"2025-08-27", "due"=>"2025-08-29", "status"=>"Completed", 
     "tracking_id" => "TRK738293", "carrier" => "DHL", "customer_id" => "CUST1003", "assigned_to" => "Mike Chen"],
    ["id"=>"ORD104", "customer"=>"John", "start"=>"2025-08-28", "due"=>"2025-09-02", "status"=>"Ongoing", 
     "tracking_id" => "TRK738294", "carrier" => "USPS", "customer_id" => "CUST1004", "assigned_to" => "John Doe"],
    ["id"=>"ORD105", "customer"=>"Sara", "start"=>"2025-08-29", "due"=>"2025-09-03", "status"=>"In Progress", 
     "tracking_id" => "TRK738295", "carrier" => "FedEx", "customer_id" => "CUST1005", "assigned_to" => "John Doe"],
];

// Demo notifications
$notifications = [
    ["id" => 1, "message" => "Order ORD101 has been started", "time" => "2025-08-25 10:30", "read" => false],
    ["id" => 2, "message" => "Order ORD103 has been completed", "time" => "2025-08-29 14:15", "read" => false],
    ["id" => 3, "message" => "New order ORD105 has been assigned to you", "time" => "2025-08-29 09:45", "read" => true],
];

// Demo messages
$messages = [
    ["id" => 1, "sender" => "Radha (CUST1001)", "message" => "When will my order be shipped?", "time" => "2025-08-26 11:23"],
    ["id" => 2, "sender" => "Logistics Team", "message" => "Your package has been picked up by FedEx", "time" => "2025-08-27 15:41"],
    ["id" => 3, "sender" => "Amit (CUST1002)", "message" => "Can I change the delivery address?", "time" => "2025-08-28 09:12"],
];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['start_order'])) {
        $order_id = $_POST['order_id'];
        // In a real application, update database and send notifications
        $notifications[] = [
            "id" => count($notifications) + 1,
            "message" => "Order $order_id has been started",
            "time" => date("Y-m-d H:i"),
            "read" => false
        ];
        
        // Send message to customer
        $messages[] = [
            "id" => count($messages) + 1,
            "sender" => "System Notification",
            "message" => "Your order $order_id has been started and is being processed",
            "time" => date("Y-m-d H:i")
        ];
    }
    
    if (isset($_POST['complete_order'])) {
        $order_id = $_POST['order_id'];
        // In a real application, update database and send notifications
        $notifications[] = [
            "id" => count($notifications) + 1,
            "message" => "Order $order_id has been completed",
            "time" => date("Y-m-d H:i"),
            "read" => false
        ];
        
        // Send message to customer and delivery team
        $messages[] = [
            "id" => count($messages) + 1,
            "sender" => "System Notification",
            "message" => "Your order $order_id has been completed and is ready for delivery",
            "time" => date("Y-m-d H:i")
        ];
    }
    
    if (isset($_POST['send_message'])) {
        $new_message = $_POST['message'];
        $messages[] = [
            "id" => count($messages) + 1,
            "sender" => $_SESSION['user_name'] . " (" . $_SESSION['user_role'] . ")",
            "message" => $new_message,
            "time" => date("Y-m-d H:i")
        ];
    }
}

// -------- CALCULATIONS --------
$totalOrders = count($orders);
$ongoing = count(array_filter($orders, fn($o) => $o['status'] == "Ongoing"));
$inProgress = count(array_filter($orders, fn($o) => $o['status'] == "In Progress"));
$completed = count(array_filter($orders, fn($o) => $o['status'] == "Completed"));

// Filter orders for current user if not manager
$userOrders = array_filter($orders, function($order) {
    if ($_SESSION['user_role'] === 'Manager') return true;
    return $order['assigned_to'] === $_SESSION['user_name'];
});

// group by start date (for chart)
$orderTrends = [];
foreach ($orders as $o) {
    $date = $o['start'];
    if (!isset($orderTrends[$date])) $orderTrends[$date] = 0;
    $orderTrends[$date]++;
}
ksort($orderTrends);

// Get unread notification count
$unreadNotifications = count(array_filter($notifications, fn($n) => !$n['read']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tracking Team Dashboard</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #4f46e5;
      --primary-light: #6366f1;
      --primary-dark: #4338ca;
      --secondary: #10b981;
      --danger: #ef4444;
      --warning: #f59e0b;
      --info: #3b82f6;
      --dark: #1f2937;
      --light: #f9fafb;
      --gray-100: #f3f4f6;
      --gray-200: #e5e7eb;
      --gray-300: #d1d5db;
      --gray-400: #9ca3af;
      --gray-500: #6b7280;
      --gray-600: #4b5563;
      --gray-700: #374151;
      --gray-800: #1f2937;
      --gray-900: #111827;
      --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
      --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
      --radius: 12px;
      --radius-sm: 8px;
      --transition: all 0.3s ease;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Inter', 'Segoe UI', Tahoma, sans-serif;
      background: var(--light);
      color: var(--gray-800);
      display: flex;
      min-height: 100vh;
      line-height: 1.6;
    }

    /* Sidebar */
    .sidebar {
      width: 280px;
      background: var(--dark);
      color: #fff;
      height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      padding: 1.5rem 1rem;
      box-shadow: var(--shadow-md);
      transition: var(--transition);
      z-index: 1000;
      overflow-y: auto;
    }

    .sidebar-header {
      display: flex;
      align-items: center;
      padding: 0 0.5rem 1.5rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      margin-bottom: 1.5rem;
    }

    .sidebar-header h2 {
      color: #fff;
      font-size: 1.4rem;
      font-weight: 600;
      margin-left: 12px;
    }

    .logo {
      width: 36px;
      height: 36px;
      background: var(--primary);
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
    }

    .nav-item {
      display: flex;
      align-items: center;
      color: var(--gray-300);
      padding: 0.85rem 1rem;
      text-decoration: none;
      border-radius: var(--radius-sm);
      margin-bottom: 0.5rem;
      transition: var(--transition);
      font-size: 1rem;
      font-weight: 500;
      position: relative;
    }

    .nav-item:hover, .nav-item.active {
      background: rgba(255, 255, 255, 0.1);
      color: #fff;
    }

    .nav-item i {
      margin-right: 12px;
      width: 20px;
      text-align: center;
    }

    /* Main content */
    .main {
      margin-left: 280px;
      padding: 2rem;
      width: calc(100% - 280px);
      transition: var(--transition);
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
    }

    h1 {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--gray-900);
    }

    .user-menu {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .notification-bell {
      position: relative;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--gray-100);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition);
    }

    .notification-bell:hover {
      background: var(--gray-200);
    }

    .badge {
      position: absolute;
      top: -2px;
      right: -2px;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      background: var(--primary);
      color: white;
      font-size: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .user-profile {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.5rem;
      border-radius: var(--radius);
      cursor: pointer;
      transition: var(--transition);
    }

    .user-profile:hover {
      background: var(--gray-100);
    }

    .avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--primary);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
    }

    .user-info {
      display: flex;
      flex-direction: column;
    }

    .user-name {
      font-weight: 600;
      font-size: 0.95rem;
    }

    .user-role {
      font-size: 0.8rem;
      color: var(--gray-500);
    }

    /* Metrics cards */
    .metrics {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }

    .card {
      background: #fff;
      padding: 1.5rem;
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      transition: var(--transition);
      border-left: 4px solid var(--primary);
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-lg);
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
    }

    .card-title {
      font-size: 0.95rem;
      color: var(--gray-500);
      font-weight: 500;
    }

    .card-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: rgba(79, 70, 229, 0.1);
      color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
    }

    .card-value {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--gray-900);
      margin-bottom: 0.5rem;
    }

    .card-growth {
      display: flex;
      align-items: center;
      font-size: 0.85rem;
      color: var(--secondary);
      font-weight: 500;
    }

    .card-growth i {
      margin-right: 0.25rem;
    }

    .chart-card {
      grid-column: span 2;
      background: #fff;
      padding: 1.5rem;
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      margin-bottom: 2rem;
    }

    .chart-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }

    .chart-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gray-800);
    }

    .chart-actions {
      display: flex;
      gap: 0.5rem;
    }

    .chart-btn {
      padding: 0.5rem 1rem;
      border-radius: var(--radius-sm);
      font-size: 0.85rem;
      font-weight: 500;
      background: var(--gray-100);
      border: none;
      cursor: pointer;
      transition: var(--transition);
    }

    .chart-btn.active {
      background: var(--primary);
      color: white;
    }

    .chart-container {
      height: 300px;
      position: relative;
    }

    /* Table */
    .table-container {
      background: #fff;
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .table-header {
      padding: 1.25rem 1.5rem;
      border-bottom: 1px solid var(--gray-200);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .table-title {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gray-800);
    }

    .table-actions {
      display: flex;
      gap: 0.75rem;
    }

    .search-box {
      position: relative;
    }

    .search-input {
      padding: 0.5rem 1rem 0.5rem 2.5rem;
      border-radius: var(--radius-sm);
      border: 1px solid var(--gray-300);
      font-size: 0.9rem;
      width: 220px;
      transition: var(--transition);
    }

    .search-input:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .search-icon {
      position: absolute;
      left: 0.75rem;
      top: 50%;
      transform: translateY(-50%);
      color: var(--gray-400);
    }

    .filter-btn, .export-btn {
      padding: 0.5rem 1rem;
      border-radius: var(--radius-sm);
      font-size: 0.85rem;
      font-weight: 500;
      background: var(--gray-100);
      border: 1px solid var(--gray-300);
      cursor: pointer;
      transition: var(--transition);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .filter-btn:hover, .export-btn:hover {
      background: var(--gray-200);
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 1rem 1.5rem;
      border-bottom: 1px solid var(--gray-200);
      text-align: left;
      font-size: 0.95rem;
    }

    th {
      background: var(--gray-100);
      color: var(--gray-600);
      font-weight: 600;
      position: sticky;
      top: 0;
    }

    tbody tr {
      transition: var(--transition);
    }

    tbody tr:hover {
      background: var(--gray-50);
    }

    /* Status badges */
    .status {
      padding: 0.35rem 0.75rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
    }

    .status::before {
      content: "";
      width: 8px;
      height: 8px;
      border-radius: 50%;
      display: inline-block;
    }

    .status.Ongoing { 
      background: rgba(245, 158, 11, 0.15); 
      color: #b45309; 
    }
    .status.Ongoing::before {
      background: #f59e0b;
    }

    .status.In-Progress { 
      background: rgba(59, 130, 246, 0.15); 
      color: #1d4ed8; 
    }
    .status.In-Progress::before {
      background: #3b82f6;
    }

    .status.Completed { 
      background: rgba(16, 185, 129, 0.15); 
      color: #047857; 
    }
    .status.Completed::before {
      background: #10b981;
    }

    /* Action buttons */
    .action-btn {
      padding: 0.5rem 1rem;
      border-radius: var(--radius-sm);
      font-size: 0.85rem;
      font-weight: 500;
      border: none;
      cursor: pointer;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }

    .btn-start {
      background: var(--info);
      color: white;
    }

    .btn-start:hover {
      background: #2563eb;
    }

    .btn-complete {
      background: var(--secondary);
      color: white;
    }

    .btn-complete:hover {
      background: #059669;
    }

    /* Message section */
    .message-section {
      background: #fff;
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 1.5rem;
      margin-bottom: 2rem;
    }

    .message-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }

    .message-list {
      max-height: 300px;
      overflow-y: auto;
      margin-bottom: 1.5rem;
    }

    .message-item {
      padding: 1rem;
      border-bottom: 1px solid var(--gray-200);
    }

    .message-item:last-child {
      border-bottom: none;
    }

    .message-sender {
      font-weight: 600;
      color: var(--gray-800);
      margin-bottom: 0.25rem;
    }

    .message-content {
      color: var(--gray-700);
      margin-bottom: 0.5rem;
    }

    .message-time {
      font-size: 0.8rem;
      color: var(--gray-500);
    }

    .message-form {
      display: flex;
      gap: 0.75rem;
    }

    .message-input {
      flex: 1;
      padding: 0.75rem 1rem;
      border-radius: var(--radius-sm);
      border: 1px solid var(--gray-300);
      font-size: 0.9rem;
    }

    .message-input:focus {
      outline: none;
      border-color: var(--primary);
    }

    .btn-send {
      background: var(--primary);
      color: white;
      border: none;
      border-radius: var(--radius-sm);
      padding: 0 1.5rem;
      cursor: pointer;
      transition: var(--transition);
    }

    .btn-send:hover {
      background: var(--primary-dark);
    }

    /* Tracking section */
    .tracking-section {
      background: #fff;
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 1.5rem;
      margin-bottom: 2rem;
    }

    .tracking-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }

    .tracking-info {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
      margin-bottom: 1.5rem;
    }

    .info-item {
      display: flex;
      flex-direction: column;
    }

    .info-label {
      font-size: 0.85rem;
      color: var(--gray-500);
      margin-bottom: 0.5rem;
    }

    .info-value {
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gray-800);
    }

    .tracking-actions {
      display: flex;
      gap: 1rem;
    }

    /* Responsive */
    @media (max-width: 1024px) {
      .sidebar {
        width: 80px;
        padding: 1rem 0.5rem;
      }
      
      .sidebar-header h2, .nav-item span {
        display: none;
      }
      
      .nav-item {
        justify-content: center;
        padding: 0.85rem;
      }
      
      .nav-item i {
        margin-right: 0;
      }
      
      .main {
        margin-left: 80px;
        width: calc(100% - 80px);
      }
      
      .metrics {
        grid-template-columns: 1fr;
      }
      
      .chart-card {
        grid-column: span 1;
      }
    }

    @media (max-width: 768px) {
      .main {
        padding: 1rem;
      }
      
      .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
      }
      
      .user-menu {
        width: 100%;
        justify-content: space-between;
      }
      
      .table-header {
        flex-direction: column;
        gap: 1rem;
        align-items: flex-start;
      }
      
      .table-actions {
        width: 100%;
        flex-wrap: wrap;
      }
      
      .search-input {
        width: 100%;
      }
      
      .tracking-actions {
        flex-direction: column;
      }
    }

    /* Page content sections */
    .page-content {
      display: none;
    }

    .page-content.active {
      display: block;
    }
  </style>
</head>
<body>
<div class="container">
  <!-- Sidebar -->
  <div class="sidebar">
      <div class="sidebar-header">
          <i class="fas fa-box-open fa-2x"></i>
          <h2>Manager Dashboard</h2>
      </div>
      <div class="sidebar-menu">
          <a href="index.php" class="menu-item">
              <i class="fas fa-home"></i>
              <span>Dashboard</span>
          </a>
        
          <a href="assigned_work.php" class="menu-item active">
              <i class="fas fa-tasks"></i>
              <span>Assigned Work</span>
          </a>
          <a href="completed.php" class="menu-item">
              <i class="fas fa-check-circle"></i>
              <span>Completed Orders</span>
          </a>
          <a href="save_notification.php" class="menu-item">
              <i class="fas fa-bell"></i>
              <span>Notifications</span>
              <span class="badge" style="background: var(--danger); color: white; margin-left: 10px;">3</span>
          </a>
          <a href="messages.php" class="menu-item">
              <i class="fas fa-comments"></i>
              <span>Messages</span>
          </a>
          <a href="profile.php" class="menu-item">
              <i class="fas fa-user"></i>
              <span>Profile</span>
          </a>
      </div>
  </div>


  <!-- Main Content -->
  <div class="main">
    <div class="header">
      <h1>Tracking Team Dashboard</h1>
      <div class="user-menu">
        <div class="notification-bell">
          <i class="far fa-bell"></i>
          <?php if ($unreadNotifications > 0): ?>
            <span class="badge"><?= $unreadNotifications ?></span>
          <?php endif; ?>
        </div>
        <div class="user-profile">
          <div class="avatar"><?= substr($_SESSION['user_name'], 0, 1) ?></div>
          <div class="user-info">
            <span class="user-name"><?= $_SESSION['user_name'] ?></span>
            
            <span class="user-role"><?= $_SESSION['user_role'] ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Dashboard Page -->
    <div id="dashboard" class="page-content active">
      <!-- Metrics -->
      <div class="metrics">
        <div class="card">
          <div class="card-header">
            <div class="card-title">Total Orders</div>
            <div class="card-icon">
              <i class="fas fa-shopping-bag"></i>
            </div>
          </div>
          <div class="card-value"><?= $totalOrders ?></div>
          <div class="card-growth">
            <i class="fas fa-arrow-up"></i>
            <span>12% from last week</span>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">
            <div class="card-title">Ongoing</div>
            <div class="card-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
              <i class="fas fa-spinner"></i>
            </div>
          </div>
          <div class="card-value"><?= $ongoing ?></div>
          <div class="card-growth" style="color: #f59e0b;">
            <i class="fas fa-arrow-up"></i>
            <span>5% from last week</span>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">
            <div class="card-title">In Progress</div>
            <div class="card-icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
              <i class="fas fa-cog"></i>
            </div>
          </div>
          <div class="card-value"><?= $inProgress ?></div>
          <div class="card-growth" style="color: #3b82f6;">
            <i class="fas fa-arrow-up"></i>
            <span>8% from last week</span>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">
            <div class="card-title">Completed</div>
            <div class="card-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
              <i class="fas fa-check-circle"></i>
            </div>
          </div>
          <div class="card-value"><?= $completed ?></div>
          <div class="card-growth">
            <i class="fas fa-arrow-up"></i>
            <span>15% from last week</span>
          </div>
        </div>
        
        <div class="chart-card">
          <div class="chart-header">
            <div class="chart-title">Orders Over Time</div>
            <div class="chart-actions">
              <button class="chart-btn active">Week</button>
              <button class="chart-btn">Month</button>
              <button class="chart-btn">Quarter</button>
            </div>
          </div>
          <div class="chart-container">
            <canvas id="orderChart"></canvas>
          </div>
        </div>
      </div>

      <!-- Orders Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Recent Orders</div>
          <div class="table-actions">
            <div class="search-box">
              <i class="fas fa-search search-icon"></i>
              <input type="text" class="search-input" placeholder="Search orders...">
            </div>
            <button class="filter-btn">
              <i class="fas fa-filter"></i>
              <span>Filter</span>
            </button>
            <button class="export-btn">
              <i class="fas fa-download"></i>
              <span>Export</span>
            </button>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Tracking ID</th>
              <th>Start Date</th>
              <th>Due Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($userOrders as $o): ?>
            <tr>
              <td><?= $o['id'] ?></td>
              <td><?= $o['customer'] ?></td>
              <td><?= $o['tracking_id'] ?></td>
              <td><?= $o['start'] ?></td>
              <td><?= $o['due'] ?></td>
              <td><span class="status <?= str_replace(' ', '-', $o['status']) ?>"><?= $o['status'] ?></span></td>
              <td>
                <?php if ($o['status'] != 'Completed'): ?>
                  <form method="POST" style="display: inline;">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <button type="submit" name="start_order" class="action-btn btn-start">
                      <i class="fas fa-play"></i> Start
                    </button>
                  </form>
                  <form method="POST" style="display: inline;">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <button type="submit" name="complete_order" class="action-btn btn-complete">
                      <i class="fas fa-check"></i> Complete
                    </button>
                  </form>
                <?php else: ?>
                  <span>Completed</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>


    <!-- Assigned Work Page -->
    <div id="assigned-work" class="page-content">
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Assigned Work</div>
          <div class="table-actions">
            <div class="search-box">
              <i class="fas fa-search search-icon"></i>
              <input type="text" class="search-input" placeholder="Search assigned work...">
            </div>
            <button class="filter-btn">
              <i class="fas fa-filter"></i>
              <span>Filter</span>
            </button>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer ID</th>
              <th>Customer Name</th>
              <th>Tracking ID</th>
              <th>Shipping Carrier</th>
              <th>Assigned To</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($userOrders as $o): ?>
            <tr>
              <td><?= $o['id'] ?></td>
              <td><?= $o['customer_id'] ?></td>
              <td><?= $o['customer'] ?></td>
              <td><?= $o['tracking_id'] ?></td>
              <td><?= $o['carrier'] ?></td>
              <td><?= $o['assigned_to'] ?></td>
              <td><span class="status <?= str_replace(' ', '-', $o['status']) ?>"><?= $o['status'] ?></span></td>
              <td>
                <?php if ($o['status'] != 'Completed'): ?>
                  <form method="POST" style="display: inline;">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <button type="submit" name="start_order" class="action-btn btn-start">
                      <i class="fas fa-play"></i> Start
                    </button>
                  </form>
                  <form method="POST" style="display: inline;">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <button type="submit" name="complete_order" class="action-btn btn-complete">
                      <i class="fas fa-check"></i> Complete
                    </button>
                  </form>
                <?php else: ?>
                  <span>Completed</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Tracking Information -->
      <div class="tracking-section">
        <div class="tracking-header">
          <h3>Tracking Information</h3>
        </div>
        <div class="tracking-info">
          <div class="info-item">
            <span class="info-label">Order ID</span>
            <span class="info-value">ORD101</span>
          </div>
          <div class="info-item">
            <span class="info-label">Customer</span>
            <span class="info-value">Radha (CUST1001)</span>
          </div>
          <div class="info-item">
            <span class="info-label">Tracking ID</span>
            <span class="info-value">TRK738291</span>
          </div>
          <div class="info-item">
            <span class="info-label">Shipping Carrier</span>
            <span class="info-value">FedEx</span>
          </div>
          <div class="info-item">
            <span class="info-label">Status</span>
            <span class="info-value"><span class="status Ongoing">Ongoing</span></span>
          </div>
          <div class="info-item">
            <span class="info-label">Estimated Delivery</span>
            <span class="info-value">2025-08-30</span>
          </div>
        </div>
        <div class="tracking-actions">
          <form method="POST">
            <input type="hidden" name="order_id" value="ORD101">
            <button type="submit" name="start_order" class="action-btn btn-start">
              <i class="fas fa-play"></i> Mark as Started
            </button>
          </form>
          <form method="POST">
            <input type="hidden" name="order_id" value="ORD101">
            <button type="submit" name="complete_order" class="action-btn btn-complete">
              <i class="fas fa-check"></i> Mark as Completed
            </button>
          </form>
        </div>
      </div>

      <!-- Messages Section -->
      <div class="message-section">
        <div class="message-header">
          <h3>Order Communication</h3>
        </div>
        <div class="message-list">
          <div class="message-item">
            <div class="message-sender">System</div>
            <div class="message-content">Order ORD101 has been assigned to you</div>
            <div class="message-time">2025-08-25 09:30</div>
          </div>
          <div class="message-item">
            <div class="message-sender">Radha (Customer)</div>
            <div class="message-content">When will my order be shipped?</div>
            <div class="message-time">2025-08-26 11:23</div>
          </div>
          <div class="message-item">
            <div class="message-sender">You</div>
            <div class="message-content">Your order will be shipped by tomorrow</div>
            <div class="message-time">2025-08-26 11:45</div>
          </div>
        </div>
        <form class="message-form" method="POST">
          <input type="text" name="message" class="message-input" placeholder="Type your message here...">
          <button type="submit" name="send_message" class="btn-send">Send</button>
        </form>
      </div>
    </div>

    <!-- Completed Work Page -->
    <div id="completed-work" class="page-content">
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Completed Work</div>
          <div class="table-actions">
            <div class="search-box">
              <i class="fas fa-search search-icon"></i>
              <input type="text" class="search-input" placeholder="Search completed work...">
            </div>
            <button class="filter-btn">
              <i class="fas fa-filter"></i>
              <span>Filter</span>
            </button>
            <button class="export-btn">
              <i class="fas fa-download"></i>
              <span>Export</span>
            </button>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer ID</th>
              <th>Customer Name</th>
              <th>Tracking ID</th>
              <th>Shipping Carrier</th>
              <th>Completed On</th>
              <th>Status</th>
              <th>Review</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $completedOrders = array_filter($userOrders, fn($o) => $o['status'] == "Completed");
            foreach($completedOrders as $o): ?>
            <tr>
              <td><?= $o['id'] ?></td>
              <td><?= $o['customer_id'] ?></td>
              <td><?= $o['customer'] ?></td>
              <td><?= $o['tracking_id'] ?></td>
              <td><?= $o['carrier'] ?></td>
              <td><?= $o['due'] ?></td>
              <td><span class="status Completed">Completed</span></td>
              <td>
                <button class="action-btn" style="background: var(--gray-200);">
                  <i class="fas fa-star"></i> Review
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($completedOrders) === 0): ?>
            <tr>
              <td colspan="8" style="text-align: center; padding: 2rem;">
                No completed orders found
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Notifications Page -->
    <div id="notifications" class="page-content">
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Notifications</div>
          <div class="table-actions">
            <button class="filter-btn">
              <i class="fas fa-check"></i>
              <span>Mark All as Read</span>
            </button>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th>Message</th>
              <th>Time</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($notifications as $note): ?>
            <tr>
              <td><?= $note['message'] ?></td>
              <td><?= $note['time'] ?></td>
              <td>
                <?php if (!$note['read']): ?>
                  <span class="status In-Progress">Unread</span>
                <?php else: ?>
                  <span class="status Completed">Read</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Profile Page -->
    <div id="profile" class="page-content">
      <div class="metrics">
        <div class="card">
          <div class="card-header">
            <div class="card-title">Total Assigned</div>
            <div class="card-icon">
              <i class="fas fa-tasks"></i>
            </div>
          </div>
          <div class="card-value"><?= count($userOrders) ?></div>
          <div class="card-growth">
            <i class="fas fa-arrow-up"></i>
            <span>8% from last week</span>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">
            <div class="card-title">In Progress</div>
            <div class="card-icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
              <i class="fas fa-cog"></i>
            </div>
          </div>
          <div class="card-value"><?= count(array_filter($userOrders, fn($o) => $o['status'] == "In Progress")) ?></div>
          <div class="card-growth" style="color: #3b82f6;">
            <i class="fas fa-arrow-up"></i>
            <span>12% from last week</span>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">
            <div class="card-title">Completed</div>
            <div class="card-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
              <i class="fas fa-check-circle"></i>
            </div>
          </div>
          <div class="card-value"><?= count(array_filter($userOrders, fn($o) => $o['status'] == "Completed")) ?></div>
          <div class="card-growth">
            <i class="fas fa-arrow-up"></i>
            <span>20% from last week</span>
          </div>
        </div>
        
        <div class="card">
          <div class="card-header">
            <div class="card-title">Performance</div>
            <div class="card-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
              <i class="fas fa-chart-line"></i>
            </div>
          </div>
          <div class="card-value">92%</div>
          <div class="card-growth" style="color: #f59e0b;">
            <i class="fas fa-arrow-up"></i>
            <span>3% from last week</span>
          </div>
        </div>
      </div>

      <div class="chart-card">
        <div class="chart-header">
          <div class="chart-title">Your Performance</div>
          <div class="chart-actions">
            <button class="chart-btn active">Week</button>
            <button class="chart-btn">Month</button>
            <button class="chart-btn">Quarter</button>
            </div>
        </div>
        <div class="chart-container">
          <canvas id="performanceChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- Chart -->
  <script>
    // Orders chart
    const ctx = document.getElementById('orderChart');
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: <?= json_encode(array_keys($orderTrends)) ?>,
        datasets: [{
          label: 'Orders Created',
          data: <?= json_encode(array_values($orderTrends)) ?>,
          borderColor: '#4f46e5',
          backgroundColor: 'rgba(79, 70, 229, 0.1)',
          fill: true,
          tension: 0.3,
          pointBackgroundColor: '#fff',
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 6
        }]
      },
      options: {
        maintainAspectRatio: false,
        scales: { 
          y: { 
            beginAtZero: true,
            grid: {
              color: 'rgba(0, 0, 0, 0.05)'
            }
          },
          x: {
            grid: {
              display: false
            }
          }
        },
        plugins: { 
          legend: { 
            display: false 
          } 
        },
        interaction: {
          intersect: false,
          mode: 'index'
        }
      }
    });

    // Performance chart
    const perfCtx = document.getElementById('performanceChart');
    new Chart(perfCtx, {
      type: 'bar',
      data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        datasets: [{
          label: 'Completed',
          data: [12, 19, 15, 17, 14, 8, 5],
          backgroundColor: 'rgba(16, 185, 129, 0.5)',
          borderColor: '#10b981',
          borderWidth: 1
        }, {
          label: 'In Progress',
          data: [8, 12, 10, 9, 11, 6, 4],
          backgroundColor: 'rgba(59, 130, 246, 0.5)',
          borderColor: '#3b82f6',
          borderWidth: 1
        }]
      },
      options: {
        maintainAspectRatio: false,
        scales: { 
          y: { 
            beginAtZero: true,
            grid: {
              color: 'rgba(0, 0, 0, 0.05)'
            }
          },
          x: {
            grid: {
              display: false
            }
          }
        },
        plugins: { 
          legend: { 
            position: 'top'
          } 
        }
      }
    });

    // Page navigation
    document.querySelectorAll('.nav-item').forEach(item => {
      item.addEventListener('click', function(e) {
        e.preventDefault();
        const pageId = this.getAttribute('data-page');
        
        // Update active nav item
        document.querySelectorAll('.nav-item').forEach(nav => {
          nav.classList.remove('active');
        });
        this.classList.add('active');
        
        // Show selected page
        document.querySelectorAll('.page-content').forEach(page => {
          page.classList.remove('active');
        });
        document.getElementById(pageId).classList.add('active');
        
        // Update page title
        document.querySelector('h1').textContent = this.querySelector('span').textContent;
      });
    });

    // Action buttons
    document.querySelectorAll('.btn-start').forEach(btn => {
      btn.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order');
        if (confirm(`Mark order ${orderId} as started? This will notify the customer.`)) {
          // In a real app, submit a form or make an API call
          alert(`Order ${orderId} marked as started! Notification sent to customer.`);
        }
      });
    });

    document.querySelectorAll('.btn-complete').forEach(btn => {
      btn.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order');
        if (confirm(`Mark order ${orderId} as completed? This will notify the customer and delivery team.`)) {
          // In a real app, submit a form or make an API call
          alert(`Order ${orderId} marked as completed! Notification sent to customer and delivery team.`);
        }
      });
    });
  </script>
</body>
</html>