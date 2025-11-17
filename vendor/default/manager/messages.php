<?php
// Demo data for reports
$orders = [
    ["id" => "ORD001", "customer" => "John Doe", "product" => "T-Shirt", "amount" => 250, "date" => "2025-08-25", "status" => "completed"],
    ["id" => "ORD002", "customer" => "Jane Smith", "product" => "Shoes", "amount" => 180, "date" => "2025-08-26", "status" => "completed"],
    ["id" => "ORD003", "customer" => "Mike Johnson", "product" => "Bag", "amount" => 150, "date" => "2025-08-27", "status" => "completed"],
    ["id" => "ORD004", "customer" => "John Doe", "product" => "Shoes", "amount" => 200, "date" => "2025-08-28", "status" => "completed"],
    ["id" => "ORD005", "customer" => "Jane Smith", "product" => "T-Shirt", "amount" => 300, "date" => "2025-08-29", "status" => "completed"],
    ["id" => "ORD006", "customer" => "Mike Johnson", "product" => "T-Shirt", "amount" => 220, "date" => "2025-08-29", "status" => "processing"],
    ["id" => "ORD007", "customer" => "John Doe", "product" => "Bag", "amount" => 120, "date" => "2025-08-30", "status" => "completed"],
    ["id" => "ORD008", "customer" => "Sarah Wilson", "product" => "Shoes", "amount" => 190, "date" => "2025-08-30", "status" => "completed"],
    ["id" => "ORD009", "customer" => "Jane Smith", "product" => "Bag", "amount" => 170, "date" => "2025-08-31", "status" => "completed"],
    ["id" => "ORD010", "customer" => "Mike Johnson", "product" => "Shoes", "amount" => 210, "date" => "2025-08-31", "status" => "completed"]
];

$products = ["T-Shirt", "Shoes", "Bag"];
$customers = ["John Doe", "Jane Smith", "Mike Johnson", "Sarah Wilson"];
$statuses = ["completed", "processing", "pending"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports - Manager Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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

*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter', 'Segoe UI', sans-serif;}
body{background:#f1f5f9;color:#334155;line-height:1.6;}
.container{display:flex;min-height:100vh;}

/* Sidebar */
.sidebar{width:var(--sidebar-width);background:linear-gradient(to bottom, var(--dark), #2d3748);color:#fff; position:fixed; height:100vh; overflow-y:auto; transition:var(--transition); z-index: 1000;}
.sidebar-header{padding:1.5rem 1.5rem;border-bottom:1px solid rgba(255,255,255,0.1); display:flex; align-items:center;}
.sidebar-header h2{margin-left:10px;font-weight:600; font-size: 1.4rem;}
.sidebar-menu{padding:1rem 0;}
.menu-item{display:flex;align-items:center;padding:1rem 1.5rem;color:rgba(255,255,255,0.85);text-decoration:none;position:relative;transition:var(--transition); font-size: 1rem;}
.menu-item:hover, .menu-item.active{background: rgba(255,255,255,0.1); color:white; padding-left:2rem;}
.menu-item i{margin-right:12px;font-size:1.1rem;width:24px;text-align:center;}
.menu-item.active::before{content:'';position:absolute;left:0;top:0;height:100%;width:4px;background:var(--primary);}

/* Main Content */
.main-content{flex:1;margin-left:var(--sidebar-width);padding:2rem;}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;padding-bottom:1.5rem;border-bottom:1px solid rgba(0,0,0,0.05);}
.page-title{font-size:2rem;font-weight:800;color:var(--dark); position: relative;}
.page-title::after {content: ''; position: absolute; bottom: -10px; left: 0; width: 60px; height: 4px; background: var(--primary); border-radius: 2px;}
.user-info{display:flex;align-items:center; gap: 1rem;}
.user-info .notifications {position: relative; cursor: pointer;}
.user-info .notifications .badge {position: absolute; top: -5px; right: -5px; background: var(--danger); color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 0.7rem; display: flex; align-items: center; justify-content: center;}
.user-avatar{width:50px;height:50px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:bold;cursor:pointer; font-size: 1.1rem;}

/* Cards */
.card{background:white;border-radius:var(--card-border-radius);padding:1.8rem;margin-bottom:2rem;box-shadow:var(--card-shadow); transition: var(--transition);}
.card:hover {box-shadow: 0 15px 40px rgba(0,0,0,0.12);}
.card h2{margin-bottom:1.5rem; font-weight: 700; color: var(--dark); display: flex; align-items: center; gap: 10px;}
.card h2 i {color: var(--primary);}
table{width:100%;border-collapse:separate;border-spacing:0;margin-top:10px;}
th,td{padding:12px 15px;text-align:left;border-bottom:1px solid #e2e8f0;}
th{background:var(--primary-light);color:var(--dark);font-weight:600; position: sticky; top: 0;}
tr {transition: var(--transition);}
tr:hover {background: var(--primary-light);}
button,select{border-radius:8px;border:1px solid #cbd5e1;padding:8px 16px;cursor:pointer; transition: var(--transition); font-size: 0.9rem;}
select {background: white; width: 100%;}
button.assign-btn{background:var(--primary);color:white;border:none; padding: 8px 16px; font-weight: 500;}
button.assign-btn:hover{background:var(--secondary); transform: translateY(-2px);}
button.unassign-btn{background:var(--danger);border:none;color:#fff;padding:8px 16px;border-radius:8px;cursor:pointer; font-weight: 500;}
button.unassign-btn:hover{background:#b91c1c; transform: translateY(-2px);}
.status-assigned{color:var(--success);font-weight:600; display: flex; align-items: center; gap: 8px;}
.badge{padding:6px 12px;border-radius:20px;color:#fff;font-size:0.85em;display:inline-block; font-weight: 500;}
.badge.green{background:var(--success);}
.badge.blue{background:var(--info);}
.badge.orange{background:var(--warning);}
.badge.red{background:var(--danger);}
.scrollable{max-height:400px;overflow-y:auto; border-radius: var(--card-border-radius);}
.order-link {color: var(--primary); text-decoration: none; font-weight: 500; transition: var(--transition); padding: 4px 0; border-bottom: 1px dashed transparent;}
.order-link:hover {color: var(--secondary); border-bottom: 1px dashed var(--secondary);}

/* Modal */
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1001;justify-content:center;align-items:center; padding: 1rem;}
.modal-content{background:#fff;padding:2rem;border-radius:16px;width:700px;max-width:100%;max-height:90%;overflow-y:auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25);}
.modal-header {display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;}
.modal-close{cursor:pointer;color:var(--danger);font-weight:bold; font-size: 1.5rem; transition: var(--transition);}
.modal-close:hover {transform: rotate(90deg);}
.modal-body {display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;}
.modal-section {background: var(--primary-light); padding: 1.2rem; border-radius: 12px;}
.modal-section h3 {margin-bottom: 1rem; color: var(--dark); display: flex; align-items: center; gap: 8px;}
.modal-section h3 i {color: var(--primary);}
.modal-table {width: 100%; border-collapse: collapse;}
.modal-table tr {border-bottom: 1px solid #e2e8f0;}
.modal-table th, .modal-table td {padding: 10px 0; border: none;}

/* Stats */
.stats-container {display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;}
.stat-card {background: white; border-radius: var(--card-border-radius); padding: 1.5rem; box-shadow: var(--card-shadow); display: flex; align-items: center; gap: 1rem;}
.stat-icon {width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;}
.stat-icon.blue {background: rgba(67, 97, 238, 0.1); color: var(--primary);}
.stat-icon.green {background: rgba(16, 185, 129, 0.1); color: var(--success);}
.stat-icon.orange {background: rgba(245, 158, 11, 0.1); color: var(--warning);}
.stat-icon.red {background: rgba(239, 68, 68, 0.1); color: var(--danger);}
.stat-content h3 {font-size: 1.8rem; font-weight: 700; margin-bottom: 0.2rem;}
.stat-content p {color: var(--gray); font-size: 0.9rem;}

/* Filter Bar */
.filter-bar {display: flex; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap;}
.filter-btn {background: white; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 8px; cursor: pointer; transition: var(--transition); display: flex; align-items: center; gap: 8px;}
.filter-btn:hover {background: var(--primary-light);}
.filter-btn.active {background: var(--primary); color: white; border-color: var(--primary);}
.filter-btn .count {background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 12px; font-size: 0.8rem;}

/* Filter group */
.filter-group {display: flex; flex-direction: column; gap: 5px; min-width: 180px;}
.filter-group label {font-weight: 500; font-size: 0.9rem; color: var(--gray);}
.filter-group input, .filter-group select {padding: 10px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: white; font-size: 0.95rem; transition: var(--transition);}
.filter-group input:focus, .filter-group select:focus {outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);}

/* Buttons */
.btn {padding: 10px 18px; border-radius: 8px; border: none; font-weight: 500; cursor: pointer; transition: var(--transition); display: inline-flex; align-items: center; gap: 8px;}
.btn-primary {background: var(--primary); color: white;}
.btn-primary:hover {background: var(--secondary); transform: translateY(-2px);}
.btn-success {background: var(--success); color: white;}
.btn-success:hover {background: #0da271; transform: translateY(-2px);}

/* Chart container */
.chart-container {position: relative; height: 300px; margin-top: 1rem;}

/* Status badges */
.status-badge {padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;}
.status-completed {background: rgba(16, 185, 129, 0.15); color: var(--success);}
.status-processing {background: rgba(245, 158, 11, 0.15); color: var(--warning);}
.status-pending {background: rgba(156, 163, 175, 0.15); color: #6b7280;}

/* Empty state */
.empty-state {text-align: center; padding: 2rem; color: var(--gray);}
.empty-state i {font-size: 3rem; margin-bottom: 1rem; color: #cbd5e1;}
.empty-state p {margin-top: 0.5rem;}

/* Responsive */
@media(max-width:1200px){
  .main-content{padding:1.5rem;}
  .stats-container {grid-template-columns: 1fr 1fr;}
  .modal-body {grid-template-columns: 1fr;}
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
  .filter-group {width: 100%;}
}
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
      <a href="new_orders.php" class="menu-item active"><i class="fas fa-cart-plus"></i><span>New Orders</span></a>
      <a href="order_status.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>Order Status</span></a>
      <a href="order_history.php" class="menu-item"><i class="fas fa-history"></i><span>Order History</span></a>
      <a href="notifications.php" class="menu-item"><i class="fas fa-bell"></i><span>Notifications</span><span class="badge">3</span></a>
      <a href="messages.php" class="menu-item"><i class="fas fa-envelope"></i><span>Messages</span><span class="badge">12</span></a>
      <a href="profile.php" class="menu-item"><i class="fas fa-user-cog"></i><span>Profile</span></a>
      <a href="ogin.php" class="menu-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="header">
      <h1 class="page-title">Reports & Analytics</h1>
      <div class="user-info">
        <div class="notifications">
          <i class="fas fa-bell fa-lg"></i>
          <span class="badge">3</span>
        </div>
        <div class="user-avatar">JD</div>
      </div>
    </div>

    <!-- Stats Overview -->
    <div class="stats-container">
      <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-shopping-bag"></i></div>
        <div class="stat-content">
          <h3 id="totalOrders">0</h3>
          <p>Total Orders</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div>
        <div class="stat-content">
          <h3 id="totalRevenue">$0</h3>
          <p>Total Revenue</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon orange"><i class="fas fa-cube"></i></div>
        <div class="stat-content">
          <h3 id="topProduct">-</h3>
          <p>Top Product</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon red"><i class="fas fa-user"></i></div>
        <div class="stat-content">
          <h3 id="topCustomer">-</h3>
          <p>Top Customer</p>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card">
      <h2><i class="fas fa-filter"></i> Report Filters</h2>
      <div class="filter-bar">
        <div class="filter-group">
          <label for="fromDate">From Date</label>
          <input type="date" id="fromDate">
        </div>
        <div class="filter-group">
          <label for="toDate">To Date</label>
          <input type="date" id="toDate">
        </div>
        <div class="filter-group">
          <label for="productFilter">Product</label>
          <select id="productFilter">
            <option value="all">All Products</option>
            <?php foreach($products as $product): ?>
            <option value="<?php echo $product; ?>"><?php echo $product; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label for="customerFilter">Customer</label>
          <select id="customerFilter">
            <option value="all">All Customers</option>
            <?php foreach($customers as $customer): ?>
            <option value="<?php echo $customer; ?>"><?php echo $customer; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label for="statusFilter">Status</label>
          <select id="statusFilter">
            <option value="all">All Statuses</option>
            <?php foreach($statuses as $status): ?>
            <option value="<?php echo $status; ?>"><?php echo ucfirst($status); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group" style="justify-content: flex-end;">
          <button class="btn btn-primary" onclick="applyFilters()">
            <i class="fas fa-check"></i> Apply Filters
          </button>
        </div>
      </div>
    </div>

    <!-- Orders per Day Chart -->
    <div class="card">
      <h2><i class="fas fa-chart-line"></i> Orders Per Day</h2>
      <div class="chart-container">
        <canvas id="ordersChart"></canvas>
      </div>
    </div>

    <!-- Order Details Table -->
    <div class="card">
      <h2><i class="fas fa-list"></i> Order Details</h2>
      <div class="scrollable">
        <table id="ordersTable">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Product</th>
              <th>Amount</th>
              <th>Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <!-- Table content will be generated by JavaScript -->
          </tbody>
        </table>
      </div>
    </div>

    <!-- Export Data -->
    <div class="card">
      <h2><i class="fas fa-download"></i> Export Data</h2>
      <button class="btn btn-success" onclick="exportToCSV()">
        <i class="fas fa-file-csv"></i> Export to CSV
      </button>
    </div>
  </div>
</div>

<script>
// Order data
const allOrders = <?php echo json_encode($orders); ?>;

// Initialize chart
const ctx = document.getElementById('ordersChart').getContext('2d');
let ordersChart = new Chart(ctx, {
  type: 'line',
  data: { 
    labels: [], 
    datasets: [{ 
      label: 'Orders', 
      data: [], 
      borderColor: '#4361ee', 
      backgroundColor: 'rgba(67, 97, 238, 0.1)', 
      fill: true,
      tension: 0.3,
      pointBackgroundColor: '#4361ee',
      pointRadius: 4,
      pointHoverRadius: 6
    }] 
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        display: false
      }
    },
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
    }
  }
});

// Render table, chart & KPIs
function renderData(orders) {
  // Update Table
  let tableBody = document.querySelector("#ordersTable tbody");
  tableBody.innerHTML = "";
  
  if (orders.length === 0) {
    tableBody.innerHTML = `
      <tr>
        <td colspan="6" class="empty-state">
          <i class="fas fa-inbox"></i>
          <p>No orders found</p>
        </td>
      </tr>`;
  } else {
    orders.forEach(o => {
      tableBody.innerHTML += `
        <tr>
          <td><a href="javascript:void(0)" class="order-link">${o.id}</a></td>
          <td>${o.customer}</td>
          <td>${o.product}</td>
          <td>$${o.amount}</td>
          <td>${o.date}</td>
          <td><span class="status-badge status-${o.status}">${o.status.charAt(0).toUpperCase() + o.status.slice(1)}</span></td>
        </tr>`;
    });
  }

  // Group by date for chart
  let grouped = {};
  orders.forEach(o => {
    grouped[o.date] = (grouped[o.date] || 0) + 1;
  });
  
  ordersChart.data.labels = Object.keys(grouped);
  ordersChart.data.datasets[0].data = Object.values(grouped);
  ordersChart.update();

  // Update KPIs
  document.getElementById("totalOrders").innerText = orders.length;
  document.getElementById("totalRevenue").innerText = "$" + orders.reduce((sum, o) => sum + o.amount, 0);

  let productCount = {};
  let customerCount = {};
  orders.forEach(o => {
    productCount[o.product] = (productCount[o.product] || 0) + 1;
    customerCount[o.customer] = (customerCount[o.customer] || 0) + 1;
  });

  let topProduct = Object.keys(productCount).reduce((a, b) => productCount[a] > productCount[b] ? a : b, null) || "-";
  let topCustomer = Object.keys(customerCount).reduce((a, b) => customerCount[a] > customerCount[b] ? a : b, null) || "-";

  document.getElementById("topProduct").innerText = topProduct;
  document.getElementById("topCustomer").innerText = topCustomer;
}

// Apply filters
function applyFilters() {
  let from = document.getElementById("fromDate").value;
  let to = document.getElementById("toDate").value;
  let product = document.getElementById("productFilter").value;
  let customer = document.getElementById("customerFilter").value;
  let status = document.getElementById("statusFilter").value;

  let filtered = allOrders.filter(o => {
    return (from === "" || o.date >= from) &&
           (to === "" || o.date <= to) &&
           (product === "all" || o.product === product) &&
           (customer === "all" || o.customer === customer) &&
           (status === "all" || o.status === status);
  });

  renderData(filtered);
}

// Export to CSV
function exportToCSV() {
  let table = document.querySelector("#ordersTable");
  let rows = Array.from(table.querySelectorAll("tr"));
  let csv = rows.map(row => 
    Array.from(row.querySelectorAll("th,td"))
      .map(cell => `"${cell.textContent.replace(/"/g, '""')}"`)
      .join(",")
  ).join("\n");
  
  let blob = new Blob([csv], { type: "text/csv" });
  let a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = "orders_report.csv";
  a.click();
}

// Show notification
function showNotification(message, type) {
  // Create notification element
  const notification = document.createElement('div');
  notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 20px;
      border-radius: 10px;
      color: white;
      font-weight: 500;
      z-index: 10000;
      box-shadow: 0 5px 15px rgba(0,0,0,0.15);
      transition: all 0.3s ease;
      transform: translateX(100%);
      opacity: 0;
  `;
  
  if(type === 'success') {
      notification.style.background = 'var(--success)';
  } else if(type === 'error') {
      notification.style.background = 'var(--danger)';
  } else {
      notification.style.background = 'var(--info)';
  }
  
  notification.innerHTML = `
      <div style="display: flex; align-items: center; gap: 10px;">
          <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
          <span>${message}</span>
      </div>
  `;
  
  document.body.appendChild(notification);
  
  // Animate in
  setTimeout(() => {
      notification.style.transform = 'translateX(0)';
      notification.style.opacity = '1';
  }, 100);
  
  // Animate out after 3 seconds
  setTimeout(() => {
      notification.style.transform = 'translateX(100%)';
      notification.style.opacity = '0';
      
      // Remove from DOM after animation
      setTimeout(() => {
          if (notification.parentNode) {
              document.body.removeChild(notification);
          }
      }, 300);
  }, 3000);
}

// Toggle sidebar on mobile
document.addEventListener('DOMContentLoaded', function() {
  const menuToggle = document.createElement('div');
  menuToggle.className = 'menu-toggle';
  menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
  menuToggle.addEventListener('click', function() {
    document.querySelector('.sidebar').classList.toggle('active');
  });
  document.body.appendChild(menuToggle);
});

// Initial load
renderData(allOrders);
</script>
</body>
</html>