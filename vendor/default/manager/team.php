<?php
// team_dashboard.php
session_start();

// Redirect if manager not logged in
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

require 'db_config.php';

// Team counts
$count_stmt = $pdo->query("SELECT role, COUNT(*) as total FROM staff_users GROUP BY role");
$counts = [];
while ($row = $count_stmt->fetch(PDO::FETCH_ASSOC)) {
    $counts[$row['role']] = $row['total'];
}

// All members
$members_stmt = $pdo->query("SELECT id, name, email, role FROM staff_users ORDER BY role, name");
$members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Team Dashboard</title>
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

        /* Create Member Button */
        .create-member-btn {
            background: var(--success);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);
        }
        .create-member-btn:hover {
            background: #0da271;
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(16, 185, 129, 0.4);
        }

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

        /* Action buttons */
        .action-buttons {display: flex; gap: 8px;}
        .action-btn {padding: 8px 12px; border-radius: 8px; border: none; cursor: pointer; transition: var(--transition); display: flex; align-items: center; gap: 6px; font-size: 0.85rem; font-weight: 500;}
        .btn-edit {background: rgba(67, 97, 238, 0.15); color: var(--primary);}
        .btn-edit:hover {background: var(--primary); color: white;}
        .btn-reset {background: rgba(245, 158, 11, 0.15); color: var(--warning);}
        .btn-reset:hover {background: var(--warning); color: white;}
        .btn-delete {background: rgba(239, 68, 68, 0.15); color: var(--danger);}
        .btn-delete:hover {background: var(--danger); color: white;}

        /* Empty state */
        .empty-state {text-align: center; padding: 3rem; color: var(--gray);}
        .empty-state i {font-size: 3rem; margin-bottom: 1rem; color: #cbd5e1;}
        .empty-state p {margin-top: 0.5rem;}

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
           
            <a href="order_history.php" class="menu-item"><i class="fas fa-history"></i><span>Order History</span></a>
            <a href="notification.php" class="menu-item"><i class="fas fa-bell"></i><span>Notifications</span></a>
            <a href="team.php" class="menu-item active"><i class="fas fa-plus"></i><span>Team</span></a>
            <a href="profile.php" class="menu-item"><i class="fas fa-user-cog"></i><span>Profile</span></a>
            <a href="manager_logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1 class="page-title">Team Management</h1>
            <div class="user-info">
                <button class="create-member-btn" onclick="location.href='create_team.php'">
                    <i class="fas fa-user-plus"></i> Create Member
                </button>
                <div class="notifications">
                   
                   
                </div>
                
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-paint-brush"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['Designer'] ?? 0 ?></h3>
                    <p>Designers</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['Packing'] ?? 0 ?></h3>
                    <p>Packers</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon violet">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['Dispatch'] ?? 0 ?></h3>
                    <p>Dispatch</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['Tracking'] ?? 0 ?></h3>
                    <p>Tracking</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $counts['Delivery'] ?? 0 ?></h3>
                    <p>Delivery</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($members) ?></h3>
                    <p>Total Team Members</p>
                </div>
            </div>
        </div>

        <!-- Team Members Table -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> All Team Members</h2>
                <div class="card-actions">

                </div>
            </div>
            <div class="scrollable">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Role</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($members): ?>
                            <?php foreach ($members as $m): ?>
                            <tr>
                                <td><strong><?= $m['id'] ?></strong></td>
                                <td>
                                    <span class="status-badge <?= 
                                        $m['role'] == 'Designer' ? 'status-pending' : 
                                        ($m['role'] == 'Packing' ? 'status-processing' : 'status-completed')
                                    ?>">
                                        <i class="fas fa-circle"></i>
                                        <?= $m['role'] ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($m['name']) ?></td>
                                <td><?= htmlspecialchars($m['email']) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="action-btn btn-edit" onclick="location.href='edit_member.php?id=<?= $m['id'] ?>'">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="action-btn btn-reset" onclick="location.href='team_reset_password.php?id=<?= $m['id'] ?>'">
                                            <i class="fas fa-key"></i> Reset
                                        </button>
                                        <button class="action-btn btn-delete" onclick="if(confirm('Are you sure you want to delete this member?')) location.href='delete_member.php?id=<?= $m['id'] ?>'">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <i class="fas fa-users"></i>
                                        <h3>No team members found</h3>
                                        <p>Click "Create Member" to add your first team member</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Add status badge styles
document.head.insertAdjacentHTML('beforeend', `
    <style>
        .status-badge {padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;}
        .status-pending {background: var(--warning-light); color: var(--warning);}
        .status-processing {background: var(--info-light); color: var(--info);}
        .status-completed {background: var(--success-light); color: var(--success);}
        .status-cancelled {background: var(--danger-light); color: var(--danger);}
    </style>
`);

// Search functionality
document.addEventListener('DOMContentLoaded', function() {
    // Add search box to card header
    const cardHeader = document.querySelector('.card-header');
    const searchBox = document.createElement('div');
    searchBox.className = 'search-box';
    searchBox.innerHTML = `
        <i class="fas fa-search"></i>
        <input type="text" id="searchInput" placeholder="Search team members...">
    `;
    cardHeader.appendChild(searchBox);
    
    // Search functionality
    const searchInput = document.getElementById('searchInput');
    const table = document.querySelector('table');
    const rows = table.getElementsByTagName('tr');
    
    searchInput.addEventListener('keyup', function() {
        const searchText = this.value.toLowerCase();
        
        for (let i = 1; i < rows.length; i++) {
            const rowText = rows[i].textContent.toLowerCase();
            rows[i].style.display = rowText.includes(searchText) ? '' : 'none';
        }
    });
});
</script>
</body>
</html> 