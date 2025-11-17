<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Designer Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root {
      --primary: #9370db;   /* lavender purple */
      --secondary: #7a5dbb; 
      --success: #81c784;
      --info: #4fc3f7;
      --warning: #ffb74d;
      --danger: #e57373;
      --light: #ffffff;
      --dark: #212529;
      --gray: #6c757d;
      --light-gray: #f3f3f3;
    }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
    body { background:#f9f6ff; color:var(--dark); display:flex; min-height:100vh; }

    /* Sidebar */
    .sidebar { width:250px; background:var(--primary); color:#fff; position:fixed; height:100vh; transition:0.3s; }
    .sidebar-header { padding:20px; background:var(--secondary); text-align:center; font-size:20px; font-weight:bold; }
    .sidebar-menu { padding:10px 0; }
    .sidebar-menu a { display:block; padding:12px 20px; color:#fff; text-decoration:none; transition:0.3s; }
    .sidebar-menu a:hover, .sidebar-menu a.active { background:var(--secondary); border-left:4px solid var(--light); }
    .sidebar-menu i { margin-right:10px; }

    /* Main */
    .main-content { flex:1; margin-left:250px; padding:20px; }
    .header { display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--light-gray); padding-bottom:15px; margin-bottom:20px; }
    .header h1 { color:var(--primary); }
    .user-info { display:flex; align-items:center; }
    .user-info img { width:40px; height:40px; border-radius:50%; margin-right:10px; }

    /* Cards */
    .dashboard-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px; margin-bottom:30px; }
    .card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.08); transition:0.3s; }
    .card:hover { transform:translateY(-5px); }
    .card-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; }
    .card-title { font-size:16px; color:var(--gray); }
    .card-icon { width:50px; height:50px; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:20px; }
    .card-content { font-size:28px; font-weight:bold; color:var(--dark); }
    .card-footer { margin-top:10px; font-size:14px; color:var(--gray); }

    /* Chart */
    .chart-container { background:#fff; border-radius:10px; padding:20px; box-shadow:0 4px 10px rgba(0,0,0,0.08); margin-bottom:30px; }
    .chart-title { font-size:18px; color:var(--primary); margin-bottom:15px; }

    /* Table */
    .recent-orders { background:#fff; border-radius:10px; padding:20px; box-shadow:0 4px 10px rgba(0,0,0,0.08); }
    table { width:100%; border-collapse:collapse; }
    th,td { padding:12px 15px; text-align:left; border-bottom:1px solid var(--light-gray); }
    th { background:#f5f0ff; color:var(--dark); }
    tr:hover { background:#faf7ff; }

    .badge { padding:5px 10px; border-radius:20px; font-size:12px; font-weight:bold; }
    .badge-success { background:#e6f9f0; color:#2e7d32; }
    .badge-warning { background:#fff8e6; color:#f57c00; }
    .badge-danger { background:#fdeaea; color:#c62828; }
    .badge-info { background:#e6f4ff; color:#1565c0; }

    @media(max-width:992px){ .sidebar{width:70px;} .main-content{margin-left:70px;} }
    @media(max-width:768px){ .sidebar{display:none;} .main-content{margin-left:0;} }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header"><i class="fas fa-paint-brush"></i> Designer</div>
    <div class="sidebar-menu">
      <a href="example.php"><i class="fas fa-home"></i> Home</a>
      <a href="assigned.php"><i class="fas fa-tasks"></i> Assigned</a>
      <a href="ongoing.php" class="active"><i class="fas fa-clock"></i> Ongoing</a>
      <a href="completed.php"><i class="fas fa-check-circle"></i> Completed</a>
      <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
      <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <div class="header">
      <h1>Designer Dashboard</h1>
      <div class="user-info">
        <img src="https://ui-avatars.com/api/?name=Designer&background=9370db&color=fff" alt="User">
        <div><h4>Designer 1</h4><p>UI/UX</p></div>
      </div>
    </div>

    <!-- Cards -->
    <div class="dashboard-cards">
      <div class="card"><div class="card-header"><div class="card-title">Total Orders</div><div class="card-icon" style="background:var(--primary);"><i class="fas fa-shopping-cart"></i></div></div><div class="card-content">142</div><div class="card-footer">+12% from last week</div></div>
      <div class="card"><div class="card-header"><div class="card-title">Ongoing Work</div><div class="card-icon" style="background:var(--warning);"><i class="fas fa-clock"></i></div></div><div class="card-content">28</div><div class="card-footer">5 orders waiting</div></div>
      <div class="card"><div class="card-header"><div class="card-title">Completed Today</div><div class="card-icon" style="background:var(--success);"><i class="fas fa-check-circle"></i></div></div><div class="card-content">16</div><div class="card-footer">+3 from yesterday</div></div>
      <div class="card"><div class="card-header"><div class="card-title">Assigned Work</div><div class="card-icon" style="background:var(--danger);"><i class="fas fa-exclamation-circle"></i></div></div><div class="card-content">7</div><div class="card-footer">2 high priority</div></div>
    </div>

    <!-- Chart -->
    <div class="chart-container">
      <h3 class="chart-title">Work Flow</h3>
      <canvas id="workflowChart"></canvas>
    </div>

    <!-- Orders -->
    <div class="recent-orders">
      <h3>Recent Orders</h3>
      <table>
        <thead><tr><th>Order</th><th>Customer</th><th>Product</th><th>Qty</th><th>Status</th></tr></thead>
        <tbody>
          <tr><td>#ORD-7842</td><td>CUST-29841</td><td>Wireless Headphones</td><td>2</td><td><span class="badge badge-warning">Assigned</span></td></tr>
          <tr><td>#ORD-7841</td><td>CUST-29812</td><td>Smart Watch</td><td>1</td><td><span class="badge badge-success">Completed</span></td></tr>
          <tr><td>#ORD-7839</td><td>CUST-29765</td><td>Bluetooth Speaker</td><td>3</td><td><span class="badge badge-warning">Assigned</span></td></tr>
          <tr><td>#ORD-7837</td><td>CUST-29732</td><td>USB-C Charger</td><td>5</td><td><span class="badge badge-info">Ongoing</span></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    function getWorkflowData(){
      let assigned=0,ongoing=0,completed=0;
      document.querySelectorAll("table tbody tr").forEach(row=>{
        let status=row.cells[4].innerText.toLowerCase();
        if(status.includes("assigned")) assigned++;
        else if(status.includes("ongoing")) ongoing++;
        else if(status.includes("completed")) completed++;
      });
      return [assigned,ongoing,completed];
    }
    function renderWorkflowChart(){
      const ctx=document.getElementById('workflowChart').getContext('2d');
      const data=getWorkflowData();
      new Chart(ctx,{
        type:'bar',
        data:{labels:['Assigned','Ongoing','Completed'],datasets:[{label:'Orders',data:data,backgroundColor:['#e57373','#ffb74d','#81c784']}]},
        options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}
      });
    }
    window.onload=renderWorkflowChart;
  </script>
</body>
</html>
