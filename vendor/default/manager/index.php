
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="index.css">
</head>
<body>
  <div class="container">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
      <div class="sidebar-header">
        <img src="https://ui-avatars.com/api/?name=Manager&background=random" alt="Manager">
        <h2>Manager Dashboard</h2>
      </div>
      
      <ul class="sidebar-menu">
        <li class="menu-item">
          <a href="index.php?page=home" class="active">
            <i class="fas fa-home"></i>
            <span>Home</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=assign_work">
            <i class="fas fa-clipboard-list"></i>
            <span>Assign Work</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=new_orders">
            <i class="fas fa-cart-plus"></i>
            <span>New Orders</span>
            <span class="badge">5</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=order_status">
            <i class="fas fa-tasks"></i>
            <span>Order Status</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=team">
            <i class="fas fa-users"></i>
            <span>Team</span>
          </a>
        </li>
        
        <li class="divider"></li>
        
        <li class="menu-item">
          <a href="index.php?page=notifications">
            <i class="fas fa-bell"></i>
            <span>Notifications</span>
            <span class="badge">3</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=messages">
            <i class="fas fa-envelope"></i>
            <span>Messages</span>
            <span class="badge">12</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=reports">
            <i class="fas fa-chart-line"></i>
            <span>Reports</span>
          </a>
        </li>
        <li class="menu-item">
          <a href="index.php?page=profile">
            <i class="fas fa-user"></i>
            <span>Profile</span>
          </a>
        </li>
      </ul>
      
      <div class="divider"></div>
      
      <ul class="sidebar-menu">
        <li class="menu-item">
          <a href="index.php?page=logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
          </a>
        </li>
      </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
      <!-- Header -->
      <div class="header">
        <div class="search-bar">
          <i class="fas fa-search"></i>
          <input type="text" placeholder="Search...">
        </div>
        
        <div class="header-right">
          <div class="header-action">
            <i class="far fa-bell"></i>
            <span class="badge">3</span>
          </div>
          <div class="header-action">
            <i class="far fa-envelope"></i>
            <span class="badge">12</span>
          </div>
          <div class="user-profile">
            <img src="https://ui-avatars.com/api/?name=John+Doe&background=random" alt="User">
            <span>John Doe</span>
          </div>
        </div>
      </div>
      
      <!-- Content -->
      <div class="content">
        <div class="page-header">
          <h1 class="page-title">Dashboard</h1>
          <ul class="breadcrumb">
            <li><a href="#">Home</a></li>
            <li>Dashboard</li>
          </ul>
        </div>
        
        <!-- Dashboard Stats -->
        <div class="dashboard-cards">
          <div class="card stat-card">
            <div class="stat-icon orders-icon">
              <i class="fas fa-cart-plus"></i>
            </div>
            <div class="stat-info">
              <h4>24</h4>
              <p>New Orders</p>
            </div>
          </div>
          
          <div class="card stat-card">
            <div class="stat-icon team-icon">
              <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
              <h4>8</h4>
              <p>Team Members</p>
            </div>
          </div>
          
          <div class="card stat-card">
            <div class="stat-icon messages-icon">
              <i class="fas fa-envelope"></i>
            </div>
            <div class="stat-info">
              <h4>12</h4>
              <p>Unread Messages</p>
            </div>
          </div>
          
          <div class="card stat-card">
            <div class="stat-icon tasks-icon">
              <i class="fas fa-tasks"></i>
            </div>
            <div class="stat-info">
              <h4>45</h4>
              <p>Pending Tasks</p>
            </div>
          </div>
        </div>
        
        <!-- Main content from PHP -->
        <div class="card">
          <?php
            $page = $_GET['page'] ?? 'home';
            $file = "pages/$page.php";
            if(file_exists($file)){
                include $file;
            } else {
                echo "<h1>Page not found</h1>";
            }
          ?>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Menu Toggle for Mobile -->
  <div class="menu-toggle" id="menu-toggle">
    <i class="fas fa-bars"></i>
  </div>
  
  <script>
    // Toggle sidebar on mobile
    document.getElementById('menu-toggle').addEventListener('click', function() {
      document.getElementById('sidebar').classList.toggle('menu-open');
    });
    
    // Simulate page content for demonstration
    document.addEventListener('DOMContentLoaded', function() {
      const mainContent = document.querySelector('.content .card');
      if (mainContent.innerHTML.trim() === '') {
        mainContent.innerHTML = `
          <h2>Welcome to Manager Dashboard</h2>
          <p>This is a modernized manager dashboard with improved UI/UX. Select a menu item to view different sections.</p>
          <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
            <h3>Quick Actions</h3>
            <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
              <button style="padding: 8px 15px; background: var(--primary); color: white; border: none; border-radius: 6px; cursor: pointer;">New Order</button>
              <button style="padding: 8px 15px; background: var(--success); color: white; border: none; border-radius: 6px; cursor: pointer;">Assign Task</button>
              <button style="padding: 8px 15px; background: var(--warning); color: white; border: none; border-radius: 6px; cursor: pointer;">Send Message</button>
            </div>
          </div>
        `;
      }
    });
  </script>
</body>
</html>