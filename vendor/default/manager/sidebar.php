<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: {
              50: '#eff6ff',
              100: '#dbeafe',
              200: '#bfdbfe',
              300: '#93c5fd',
              400: '#60a5fa',
              500: '#3b82f6',
              600: '#2563eb',
              700: '#1d4ed8',
              800: '#1e40af',
              900: '#1e3a8a',
            }
          },
          animation: {
            'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
            'bounce-slow': 'bounce 2s infinite',
          }
        }
      }
    }
  </script>
  <style type="text/css">
    @layer utilities {
      .sidebar-transition {
        transition: all 0.3s ease;
      }
      .card-hover {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
      }
      .card-hover:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
      }
      .progress-bar {
        transition: width 1s ease-in-out;
      }
      .notification-dot {
        position: absolute;
        top: -5px;
        right: -5px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background-color: #ef4444;
        animation: pulse 1.5s infinite;
      }
      .nav-item-active {
        position: relative;
      }
      .nav-item-active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        height: 60%;
        width: 4px;
        background: linear-gradient(to bottom, #3b82f6, #1d4ed8);
        border-radius: 0 4px 4px 0;
      }
    }
  </style>
</head>
<body class="bg-gray-50 font-sans antialiased">

<div class="flex min-h-screen">

  <!-- Sidebar -->
  <?php
  $current_page = "demo.php"; // This would be set dynamically based on the current page
  $menu_items = [
      ["title"=>"Dashboard", "icon"=>"fas fa-home", "link"=>"demo.php"],
      ["title"=>"Assign Work", "icon"=>"fas fa-tasks", "link"=>"assign_work.php"],
      ["title"=>"New Orders", "icon"=>"fas fa-plus-circle", "link"=>"new_orders.php", "badge"=>5],
      ["title"=>"Order Status", "icon"=>"fas fa-chart-line", "link"=>"order_status.php"],
      ["title"=>"Team", "icon"=>"fas fa-users", "link"=>"team.php"],
      ["title"=>"Notifications", "icon"=>"fas fa-bell", "link"=>"notifications.php", "badge"=>12],
      ["title"=>"Messages", "icon"=>"fas fa-envelope", "link"=>"messages.php", "badge"=>3],
      ["title"=>"Profile", "icon"=>"fas fa-user-cog", "link"=>"profile.php"],
      ["title"=>"Settings", "icon"=>"fas fa-cog", "link"=>"settings.php"],
      ["title"=>"Logout", "icon"=>"fas fa-sign-out-alt", "link"=>"login.php"],
  ];
  ?>
  <aside class="w-64 bg-gradient-to-b from-gray-900 to-gray-800 text-white fixed h-full shadow-xl z-50 sidebar-transition">
    <div class="flex items-center p-5 border-b border-gray-700">
      <div class="relative flex items-center justify-center w-10 h-10 rounded-lg bg-gradient-to-r from-blue-500 to-indigo-600 shadow-md">
        <i class="fas fa-chart-pie text-xl text-white"></i>
        <span class="absolute -top-1 -right-1 w-3 h-3 bg-green-400 rounded-full animate-pulse"></span>
      </div>
      <div class="ml-3">
        <h2 class="text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-blue-300 to-indigo-200">Manager Pro</h2>
        <p class="text-xs text-gray-400">Dashboard v2.1</p>
      </div>
    </div>
    
    <nav class="mt-6 px-3">
      <p class="px-3 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Navigation</p>
      <?php foreach($menu_items as $item):
        $active = ($current_page == $item['link']) ? "bg-gradient-to-r from-blue-600/30 to-indigo-500/30 border-l-4 border-blue-400 text-white" : "text-gray-300 hover:bg-gray-700/50 hover:text-white";
        $has_badge = isset($item['badge']) ? true : false;
      ?>
      <a href="<?php echo $item['link']; ?>" class="relative flex items-center px-4 py-3 my-1 rounded-lg transition-all duration-300 <?php echo $active; ?> group">
        <i class="<?php echo $item['icon']; ?> w-5 text-center <?php echo ($current_page == $item['link']) ? "text-blue-300" : "text-gray-400 group-hover:text-blue-300"; ?>"></i>
        <span class="ml-3 font-medium"><?php echo $item['title']; ?></span>
        <?php if ($has_badge): ?>
          <span class="absolute right-4 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full animate-pulse"><?php echo $item['badge']; ?></span>
        <?php endif; ?>
        <?php if ($current_page != $item['link']): ?>
          <span class="absolute left-0 w-1 h-0 bg-blue-400 rounded-r-full transition-all duration-300 group-hover:h-5"></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </nav>
    
    <div class="absolute bottom-0 w-full p-4 border-t border-gray-700 bg-gray-800/50">
      <div class="flex items-center">
        <div class="relative">
          <div class="w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold shadow-lg">JD</div>
          <span class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 rounded-full border-2 border-gray-800"></span>
        </div>
        <div class="ml-3">
          <p class="text-sm font-semibold">John Doe</p>
          <p class="text-xs text-gray-400">Manager</p>
        </div>
        <button class="ml-auto text-gray-400 hover:text-white transition-colors">
          <i class="fas fa-cog"></i>
        </button>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="ml-64 flex-1 p-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">Dashboard Overview</h1>
        <p class="text-gray-500">Welcome back, John. Here's what's happening today.</p>
      </div>
      <div class="flex items-center space-x-4">
        <div class="relative">
          <button class="p-2 bg-white rounded-lg shadow-sm hover:shadow-md transition-shadow">
            <i class="fas fa-bell text-gray-600"></i>
          </button>
          <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center">3</span>
        </div>
        <div class="relative">
          <button class="p-2 bg-white rounded-lg shadow-sm hover:shadow-md transition-shadow">
            <i class="fas fa-envelope text-gray-600"></i>
          </button>
          <span class="absolute -top-1 -right-1 w-4 h-4 bg-blue-500 text-white text-xs rounded-full flex items-center justify-center">7</span>
        </div>
        <button class="px-4 py-2 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-lg shadow-md hover:shadow-lg transition-all flex items-center">
          <i class="fas fa-plus-circle mr-2"></i> New Task
        </button>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      <div class="bg-white rounded-xl shadow-md overflow-hidden card-hover">
        <div class="p-5 flex items-center">
          <div class="p-3 rounded-lg bg-blue-100 text-blue-600">
            <i class="fas fa-shopping-cart text-lg"></i>
          </div>
          <div class="ml-4">
            <h2 class="text-2xl font-bold text-gray-800">128</h2>
            <p class="text-gray-500">New Orders</p>
          </div>
        </div>
        <div class="px-5 pb-3">
          <div class="text-xs text-green-500 font-semibold">
            <i class="fas fa-arrow-up mr-1"></i> 12% since yesterday
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-md overflow-hidden card-hover">
        <div class="p-5 flex items-center">
          <div class="p-3 rounded-lg bg-green-100 text-green-600">
            <i class="fas fa-check-circle text-lg"></i>
          </div>
          <div class="ml-4">
            <h2 class="text-2xl font-bold text-gray-800">84%</h2>
            <p class="text-gray-500">Tasks Completed</p>
          </div>
        </div>
        <div class="px-5 pb-3">
          <div class="text-xs text-green-500 font-semibold">
            <i class="fas fa-arrow-up mr-1"></i> 5% this week
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-md overflow-hidden card-hover">
        <div class="p-5 flex items-center">
          <div class="p-3 rounded-lg bg-orange-100 text-orange-600">
            <i class="fas fa-users text-lg"></i>
          </div>
          <div class="ml-4">
            <h2 class="text-2xl font-bold text-gray-800">24</h2>
            <p class="text-gray-500">Team Online</p>
          </div>
        </div>
        <div class="px-5 pb-3">
          <div class="text-xs text-green-500 font-semibold">
            <i class="fas fa-arrow-up mr-1"></i> 3 today
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-md overflow-hidden card-hover">
        <div class="p-5 flex items-center">
          <div class="p-3 rounded-lg bg-red-100 text-red-600">
            <i class="fas fa-clock text-lg"></i>
          </div>
          <div class="ml-4">
            <h2 class="text-2xl font-bold text-gray-800">7</h2>
            <p class="text-gray-500">Pending Issues</p>
          </div>
        </div>
        <div class="px-5 pb-3">
          <div class="text-xs text-red-500 font-semibold">
            <i class="fas fa-arrow-down mr-1"></i> 2 urgent
          </div>
        </div>
      </div>
    </div>

    <!-- Charts & Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="lg:col-span-2 bg-white rounded-xl shadow-md p-6 card-hover">
        <div class="flex justify-between items-center mb-6">
          <h2 class="text-lg font-semibold text-gray-800">Order Statistics</h2>
          <div class="flex space-x-2">
            <button class="px-3 py-1 text-xs bg-blue-100 text-blue-600 rounded-full">Week</button>
            <button class="px-3 py-1 text-xs bg-gray-100 text-gray-600 rounded-full">Month</button>
            <button class="px-3 py-1 text-xs bg-gray-100 text-gray-600 rounded-full">Year</button>
          </div>
        </div>
        <div class="h-64 bg-gray-100 rounded-lg flex items-center justify-center">
          <p class="text-gray-500">Order chart visualization would appear here</p>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-md p-6 card-hover">
        <h2 class="text-lg font-semibold text-gray-800 mb-6">Recent Activity</h2>
        <div class="space-y-4">
          <div class="flex">
            <div class="flex-shrink-0 mr-4">
              <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                <i class="fas fa-tasks"></i>
              </div>
            </div>
            <div>
              <p class="text-sm font-medium text-gray-800">New task assigned</p>
              <p class="text-xs text-gray-500">You have a new design task</p>
              <p class="text-xs text-gray-400">2 minutes ago</p>
            </div>
          </div>
          <div class="flex">
            <div class="flex-shrink-0 mr-4">
              <div class="w-10 h-10 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                <i class="fas fa-check-circle"></i>
              </div>
            </div>
            <div>
              <p class="text-sm font-medium text-gray-800">Task completed</p>
              <p class="text-xs text-gray-500">Order #3245 has been completed</p>
              <p class="text-xs text-gray-400">45 minutes ago</p>
            </div>
          </div>
          <div class="flex">
            <div class="flex-shrink-0 mr-4">
              <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                <i class="fas fa-exclamation-circle"></i>
              </div>
            </div>
            <div>
              <p class="text-sm font-medium text-gray-800">Urgent issue</p>
              <p class="text-xs text-gray-500">Server downtime reported</p>
              <p class="text-xs text-gray-400">1 hour ago</p>
            </div>
          </div>
          <div class="flex">
            <div class="flex-shrink-0 mr-4">
              <div class="w-10 h-10 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center">
                <i class="fas fa-user-plus"></i>
              </div>
            </div>
            <div>
              <p class="text-sm font-medium text-gray-800">New team member</p>
              <p class="text-xs text-gray-500">Sarah Johnson joined the team</p>
              <p class="text-xs text-gray-400">3 hours ago</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
  // Simple script to handle active states
  document.addEventListener('DOMContentLoaded', function() {
    const navItems = document.querySelectorAll('nav a');
    
    navItems.forEach(item => {
      item.addEventListener('click', function() {
        navItems.forEach(nav => nav.classList.remove('bg-gradient-to-r', 'from-blue-600/30', 'to-indigo-500/30', 'border-l-4', 'border-blue-400'));
        this.classList.add('bg-gradient-to-r', 'from-blue-600/30', 'to-indigo-500/30', 'border-l-4', 'border-blue-400');
      });
    });
  });
</script>
</body>
</html>