<?php
// Database connection
$host = 'localhost';
$dbname = 'hotelpavieshpark_customer';
$username = 'hotelpavieshpark_data';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch orders
    $query = "SELECT id, order_id, customer_first_name, customer_last_name, customer_email, phone_number,
                     product_name, product_quantity, product_price, total_price, created_at, updated_at
              FROM shopify_webhook_data
              ORDER BY created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate statistics
    $total_orders = count($orders);
    $total_revenue = 0;
    $completed_orders = 0;
    $pending_orders = 0;
    $cancelled_orders = 0;
    
    foreach ($orders as $order) {
        $total_revenue += floatval($order['total_price']);
        if (!empty($order['updated_at'])) {
            $completed_orders++;
        } else {
            $pending_orders++;
        }
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order History Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #4361ee;
      --primary-light: #eef2ff;
      --secondary: #3f37c9;
      --success: #10b981;
      --success-light: #d1fae5;
      --danger: #ef4444;
      --danger-light: #fee2e2;
      --warning: #f59e0b;
      --warning-light: #fef3c7;
      --info: #3b82f6;
      --info-light: #dbeafe;
      --dark: #1f2937;
      --darker: #111827;
      --light: #f8fafc;
      --gray: #94a3b8;
      --gray-light: #f1f5f9;
      --card-border-radius: 16px;
      --card-shadow: 0 10px 30px rgba(0,0,0,0.08);
      --card-shadow-hover: 0 20px 40px rgba(0,0,0,0.12);
      --transition: all 0.3s ease;
      --sidebar-width: 280px;
    }

    *{margin:0;padding:0;box-sizing:border-box;font-family:'Inter', 'Segoe UI', sans-serif;}
    body{background:var(--gray-light);color:var(--dark);line-height:1.6;}
    .container{display:flex;min-height:100vh;}

    /* Sidebar */
    .sidebar{width:var(--sidebar-width);background:linear-gradient(to bottom, var(--darker), var(--dark));color:#fff; position:fixed; height:100vh; overflow-y:auto; transition:var(--transition); z-index: 1000; box-shadow: 2px 0 10px rgba(0,0,0,0.1);}
    .sidebar-header{padding:1.5rem 1.5rem;border-bottom:1px solid rgba(255,255,255,0.1); display:flex; align-items:center;}
    .sidebar-header h2{margin-left:10px;font-weight:600; font-size: 1.4rem;}
    .sidebar-menu{padding:1rem 0;}
    .menu-item{display:flex;align-items:center;padding:1rem 1.5rem;color:rgba(255,255,255,0.85);text-decoration:none;position:relative;transition:var(--transition); font-size: 1rem; border-left: 3px solid transparent;}
    .menu-item:hover, .menu-item.active{background: rgba(255,255,255,0.08); color:white; padding-left:2rem; border-left-color: var(--primary);}
    .menu-item i{margin-right:12px;font-size:1.1rem;width:24px;text-align:center;}
    .menu-item.active::before{content:'';position:absolute;left:0;top:0;height:100%;width:4px;background:var(--primary);}
    .menu-badge {margin-left: auto; background: var(--primary); color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem;}

    /* Main Content */
    .main-content{flex:1;margin-left:var(--sidebar-width);padding:2rem; transition: var(--transition);}
    .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;padding-bottom:1.5rem;border-bottom:1px solid rgba(0,0,0,0.05);}
    .page-title{font-size:2rem;font-weight:800;color:var(--dark); position: relative;}
    .page-title::after {content: ''; position: absolute; bottom: -10px; left: 0; width: 60px; height: 4px; background: var(--primary); border-radius: 2px;}
    .user-info{display:flex;align-items:center; gap: 1rem;}
    .user-info .notifications {position: relative; cursor: pointer; background: var(--light); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: var(--transition);}
    .user-info .notifications:hover {background: var(--primary-light);}
    .user-info .notifications .badge {position: absolute; top: -5px; right: -5px; background: var(--danger); color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center;}
    .user-avatar{width:50px;height:50px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:bold;cursor:pointer; font-size: 1.1rem; transition: var(--transition); box-shadow: 0 4px 6px rgba(67, 97, 238, 0.3);}
    .user-avatar:hover {transform: translateY(-2px); box-shadow: 0 6px 10px rgba(67, 97, 238, 0.4);}

    /* Stats Cards */
    .stats-container {display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;}
    .stat-card {background: white; border-radius: var(--card-border-radius); padding: 1.5rem; box-shadow: var(--card-shadow); display: flex; align-items: center; gap: 1rem; transition: var(--transition); cursor: pointer; border: 1px solid transparent;}
    .stat-card:hover {transform: translateY(-5px); box-shadow: var(--card-shadow-hover); border-color: var(--primary-light);}
    .stat-icon {width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;}
    .stat-icon.blue {background: rgba(67, 97, 238, 0.1); color: var(--primary);}
    .stat-icon.green {background: rgba(16, 185, 129, 0.1); color: var(--success);}
    .stat-icon.orange {background: rgba(245, 158, 11, 0.1); color: var(--warning);}
    .stat-icon.red {background: rgba(239, 68, 68, 0.1); color: var(--danger);}
    .stat-content h3 {font-size: 1.8rem; font-weight: 700; margin-bottom: 0.2rem;}
    .stat-content p {color: var(--gray); font-size: 0.9rem;}

    /* Filter Bar */
    .filter-bar {display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap; padding: 1rem; background: white; border-radius: var(--card-border-radius); box-shadow: var(--card-shadow);}
    .filter-btn {background: white; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 8px; cursor: pointer; transition: var(--transition); display: flex; align-items: center; gap: 8px; font-size: 0.9rem;}
    .filter-btn:hover {background: var(--primary-light);}
    .filter-btn.active {background: var(--primary); color: white; border-color: var(--primary);}
    .filter-btn .count {background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 12px; font-size: 0.8rem;}

    /* Search box */
    .search-box {position: relative; flex: 1; max-width: 400px;}
    .search-box input {width: 100%; padding: 12px 16px 12px 40px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; transition: var(--transition);}
    .search-box input:focus {outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);}
    .search-box i {position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--gray);}

    /* Cards */
    .card{background:white;border-radius:var(--card-border-radius);padding:1.8rem;margin-bottom:2rem;box-shadow:var(--card-shadow); transition: var(--transition); border: 1px solid transparent;}
    .card:hover {box-shadow: var(--card-shadow-hover); border-color: var(--primary-light);}
    .card-header {display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;}
    .card h2{margin-bottom:0; font-weight: 700; color: var(--dark); display: flex; align-items: center; gap: 10px;}
    .card h2 i {color: var(--primary);}
    .card-actions {display: flex; gap: 0.5rem;}
    table{width:100%;border-collapse:separate;border-spacing:0;margin-top:10px;}
    th,td{padding:12px 15px;text-align:left;border-bottom:1px solid #e2e8f0;}
    th{background:var(--primary-light);color:var(--dark);font-weight:600; position: sticky; top: 0;}
    tr {transition: var(--transition);}
    tr:hover {background: var(--primary-light);}
    .scrollable{max-height:400px;overflow-y:auto; border-radius: var(--card-border-radius); border: 1px solid #e2e8f0;}

    /* Status badges */
    .status-badge {padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;}
    .status-pending {background: var(--warning-light); color: var(--warning);}
    .status-processing {background: var(--info-light); color: var(--info);}
    .status-completed {background: var(--success-light); color: var(--success);}
    .status-cancelled {background: var(--danger-light); color: var(--danger);}

    /* Action buttons */
    .action-buttons {display: flex; gap: 8px;}
    .action-btn {padding: 8px 12px; border-radius: 8px; border: none; cursor: pointer; transition: var(--transition); display: flex; align-items: center; gap: 6px; font-size: 0.85rem; font-weight: 500;}
    .action-view {background: rgba(67, 97, 238, 0.15); color: var(--primary);}
    .action-view:hover {background: var(--primary); color: white;}
    .action-download {background: rgba(16, 185, 129, 0.15); color: var(--success);}
    .action-download:hover {background: var(--success); color: white;}

    /* Empty state */
    .empty-state {text-align: center; padding: 3rem; color: var(--gray);}
    .empty-state i {font-size: 3rem; margin-bottom: 1rem; color: #cbd5e1;}
    .empty-state p {margin-top: 0.5rem;}

    /* Pagination */
    .pagination {display: flex; justify-content: center; margin-top: 2rem; gap: 0.5rem;}
    .page-item {display: inline-block;}
    .page-link {padding: 8px 16px; border-radius: 8px; border: 1px solid #cbd5e1; color: var(--dark); text-decoration: none; transition: var(--transition);}
    .page-link:hover {background: var(--primary-light); border-color: var(--primary);}
    .page-item.active .page-link {background: var(--primary); color: white; border-color: var(--primary);}
    .page-item.disabled .page-link {background: #f1f5f9; color: var(--gray); cursor: not-allowed;}

    /* Responsive */
    @media(max-width:1200px){
      .main-content{padding:1.5rem;}
      .stats-container {grid-template-columns: 1fr 1fr;}
    }
    @media(max-width:992px){
      .main-content{margin-left:0;}
      .sidebar{transform:translateX(-100%);}
      .sidebar.active{transform:translateX(0);}
      .stats-container {grid-template-columns: 1fr;}
    }
    @media(max-width:768px){
      .header {flex-direction: column; align-items: flex-start; gap: 1rem;}
      .user-info {align-self: flex-end;}
      table {display: block; overflow-x: auto;}
      .filter-bar {flex-direction: column;}
      .action-buttons {flex-direction: column;}
      .card-header {flex-direction: column; align-items: flex-start; gap: 1rem;}
    }

    /* Custom scrollbar */
    .scrollable::-webkit-scrollbar {width: 6px;}
    .scrollable::-webkit-scrollbar-track {background: #f1f1f1; border-radius: 10px;}
    .scrollable::-webkit-scrollbar-thumb {background: #c5c5c5; border-radius: 10px;}
    .scrollable::-webkit-scrollbar-thumb:hover {background: #a8a8a8;}
  </style>
</head>
<body>
<div class="container">
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header"><i class="fas fa-chart-line fa-2x"></i><h2>Manager Dashboard</h2></div>
    <div class="sidebar-menu">
      <a href="demo.php" class="menu-item"><i class="fas fa-home"></i><span>Dashboard</span></a>
      <a href="assign_work.php" class="menu-item"><i class="fas fa-tasks"></i><span>Assign Work</span></a>
      <a href="new_orders.php" class="menu-item"><i class="fas fa-cart-plus"></i><span>New Orders</span></a>
      <a href="order_history.php" class="menu-item active"><i class="fas fa-history"></i><span>Order History</span></a>
      <a href="notifications.php" class="menu-item"><i class="fas fa-bell"></i><span>Notifications</span><span class="menu-badge">3</span></a>
      <a href="team.php" class="menu-item"><i class="fas fa-plus"></i><span>Team</span><span class="menu-badge">12</span></a>
      <a href="profile.php" class="menu-item"><i class="fas fa-user-cog"></i><span>Profile</span></a>
      <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="header">
      <h1 class="page-title">Order History</h1>
      <div class="user-info">
        <div class="notifications">
          <i class="fas fa-bell fa-lg"></i>
          <span class="badge">3</span>
        </div>
        <div class="user-avatar">JD</div>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-container">
      <div class="stat-card">
        <div class="stat-icon blue">
          <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-content">
          <h3><?= $total_orders ?></h3>
          <p>Total Orders</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">
          <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
          <h3><?= $completed_orders ?></h3>
          <p>Completed Orders</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange">
          <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
          <h3><?= $pending_orders ?></h3>
          <p>Pending Orders</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red">
          <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-content">
          <h3><?= $cancelled_orders ?></h3>
          <p>Cancelled Orders</p>
        </div>
      </div>
    </div>

    <!-- Filter and Search Bar -->
    <div class="filter-bar">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Search orders by ID, customer, or product...">
      </div>
      <button class="filter-btn active">
        <i class="fas fa-list"></i> All Orders
        <span class="count"><?= $total_orders ?></span>
      </button>
      <button class="filter-btn">
        <i class="fas fa-check-circle"></i> Completed
        <span class="count"><?= $completed_orders ?></span>
      </button>
      <button class="filter-btn">
        <i class="fas fa-clock"></i> Pending
        <span class="count"><?= $pending_orders ?></span>
      </button>
      <button class="filter-btn">
        <i class="fas fa-times-circle"></i> Cancelled
        <span class="count"><?= $cancelled_orders ?></span>
      </button>
    </div>

    <!-- Orders Table -->
    <div class="card">
      <div class="card-header">
        <h2><i class="fas fa-history"></i> Order History</h2>
        <div class="card-actions">
          <button class="action-btn action-download">
            <i class="fas fa-file-export"></i> Export
          </button>
        </div>
      </div>
      <div class="scrollable">
        <table id="ordersTable">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Product</th>
              <th>Date</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($orders): ?>
              <?php foreach ($orders as $order): 
                $status = "pending";
                $status_class = "status-pending";
                if (!empty($order['updated_at'])) {
                  $status = "completed";
                  $status_class = "status-completed";
                }
              ?>
              <tr>
                <td><strong>#<?= htmlspecialchars($order['order_id']) ?></strong></td>
                <td><?= htmlspecialchars($order['customer_first_name'] . " " . $order['customer_last_name']) ?></td>
                <td><?= htmlspecialchars($order['product_name']) ?> (x<?= htmlspecialchars($order['product_quantity']) ?>)</td>
                <td><?= date("M d, Y", strtotime($order['created_at'])) ?></td>
                <td><strong>$<?= number_format($order['total_price'], 2) ?></strong></td>
                <td>
                  <span class="status-badge <?= $status_class ?>">
                    <i class="fas fa-circle"></i>
                    <?= ucfirst($status) ?>
                  </span>
                </td>
                <td>
                  <div class="action-buttons">
                    <button class="action-btn action-view">
                      <i class="fas fa-eye"></i> View
                    </button>
                    <button class="action-btn action-download">
                      <i class="fas fa-download"></i> Invoice
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="7">
                  <div class="empty-state">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>No orders found</h3>
                    <p>New orders will appear here</p>
                  </div>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      
      <!-- Pagination -->
      <div class="pagination">
        <div class="page-item disabled">
          <a class="page-link" href="#"><i class="fas fa-chevron-left"></i></a>
        </div>
        <div class="page-item active">
          <a class="page-link" href="#">1</a>
        </div>
        <div class="page-item">
          <a class="page-link" href="#">2</a>
        </div>
        <div class="page-item">
          <a class="page-link" href="#">3</a>
        </div>
        <div class="page-item">
          <a class="page-link" href="#"><i class="fas fa-chevron-right"></i></a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Search functionality
  const searchInput = document.getElementById('searchInput');
  const table = document.getElementById('ordersTable');
  const rows = table.getElementsByTagName('tr');
  
  searchInput.addEventListener('keyup', function() {
    const searchText = this.value.toLowerCase();
    
    for (let i = 1; i < rows.length; i++) {
      const rowText = rows[i].textContent.toLowerCase();
      rows[i].style.display = rowText.includes(searchText) ? '' : 'none';
    }
  });
  
  // Filter buttons
  const filterButtons = document.querySelectorAll('.filter-btn');
  
  filterButtons.forEach(button => {
    button.addEventListener('click', function() {
      filterButtons.forEach(btn => btn.classList.remove('active'));
      this.classList.add('active');
      
      // In a real app, this would filter the orders
      const filterType = this.textContent.toLowerCase().trim();
      console.log('Filtering by:', filterType);
      
      for (let i = 1; i < rows.length; i++) {
        if (rows[i].cells[5]) {
          const status = rows[i].cells[5].textContent.toLowerCase().trim();
          if (filterType === 'all orders' || status.includes(filterType)) {
            rows[i].style.display = '';
          } else {
            rows[i].style.display = 'none';
          }
        }
      }
    });
  });
});
</script>
</body>
</html>