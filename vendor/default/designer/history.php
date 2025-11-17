<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Work History - Designer Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
     <link rel="stylesheet" href="history.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --success: #4cc9a4;
            --warning: #f72585;
            --info: #4895ef;
            --dark: #1f2937;
            --light: #f8f9fa;
            --gray: #6c757d;
            --sidebar-width: 250px;
            --sidebar-collapsed: 70px;
            --card-radius: 16px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: #333;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(to bottom, var(--dark), #111827);
            color: #fff;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-header h2 i {
            color: var(--primary);
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            position: relative;
        }

        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.05);
            color: #fff;
            padding-left: 30px;
        }

        .sidebar-menu a.active {
            background-color: rgba(67, 97, 238, 0.15);
            color: #fff;
            border-left: 4px solid var(--primary);
        }

        .sidebar-menu a i {
            margin-right: 15px;
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .sidebar-menu a .notification-badge {
            position: absolute;
            right: 20px;
            background-color: var(--warning);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        /* MAIN CONTENT */
        .main {
            margin-left: var(--sidebar-width);
            padding: 25px;
            transition: var(--transition);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .header h2 {
            font-size: 1.8rem;
            color: var(--dark);
            font-weight: 700;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
        }

        .user-role {
            font-size: 0.85rem;
            color: var(--gray);
        }

        /* FILTER BAR */
        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            position: relative;
            flex-grow: 1;
            max-width: 400px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border-radius: 50px;
            border: 1px solid #e2e8f0;
            background-color: white;
            font-size: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 2px 12px rgba(67, 97, 238, 0.15);
        }

        .search-box i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        .filter-options {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-options select, .filter-options button {
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background-color: white;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .filter-options select:focus, .filter-options button:focus {
            outline: none;
            border-color: var(--primary);
        }

        .filter-options button {
            background-color: var(--primary);
            color: white;
            border: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-options button:hover {
            background-color: var(--secondary);
        }

        /* STATS SECTION */
        .stats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background-color: #fff;
            border-radius: var(--card-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.06);
            padding: 20px;
            flex: 1 1 200px;
            display: flex;
            align-items: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        .stat-icon {
            font-size: 2rem;
            margin-right: 15px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-projects .stat-icon {
            background-color: rgba(72, 149, 239, 0.15);
            color: var(--info);
        }

        .stat-hours .stat-icon {
            background-color: rgba(247, 37, 133, 0.15);
            color: var(--warning);
        }

        .stat-earnings .stat-icon {
            background-color: rgba(76, 201, 164, 0.15);
            color: var(--success);
        }

        .stat-content h3 {
            margin: 0;
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 600;
        }

        .stat-content p {
            font-size: 1.5rem;
            margin: 5px 0 0 0;
            color: var(--dark);
            font-weight: 700;
        }

        /* HISTORY TABLE */
        .history-container {
            background-color: #fff;
            border-radius: var(--card-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th {
            background-color: #f8f9fa;
            padding: 15px 20px;
            text-align: left;
            font-weight: 600;
            color: var(--dark);
            border-bottom: 1px solid #e9ecef;
        }

        .history-table td {
            padding: 15px 20px;
            border-bottom: 1px solid #f1f5f9;
            color: var(--dark);
        }

        .history-table tr:last-child td {
            border-bottom: none;
        }

        .history-table tr:hover {
            background-color: #f8f9fa;
        }

        .project-name {
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .project-type {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
            background-color: #e9ecef;
            color: var(--gray);
        }

        .type-web {
            background-color: rgba(72, 149, 239, 0.15);
            color: var(--info);
        }

        .type-ui {
            background-color: rgba(247, 37, 133, 0.15);
            color: var(--warning);
        }

        .type-brand {
            background-color: rgba(76, 201, 164, 0.15);
            color: var(--success);
        }

        .type-print {
            background-color: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-completed {
            background-color: rgba(76, 201, 164, 0.15);
            color: var(--success);
        }

        .status-delivered {
            background-color: rgba(72, 149, 239, 0.15);
            color: var(--info);
        }

        .status-approved {
            background-color: rgba(76, 201, 164, 0.15);
            color: var(--success);
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 10px;
            border-radius: 6px;
            border: none;
            background-color: transparent;
            color: var(--gray);
            cursor: pointer;
            transition: var(--transition);
        }

        .action-btn:hover {
            background-color: #f1f5f9;
            color: var(--dark);
        }

        .action-btn.view {
            color: var(--info);
        }

        .action-btn.download {
            color: var(--success);
        }

        /* PAGINATION */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 30px;
            gap: 10px;
        }

        .pagination button {
            padding: 8px 15px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background-color: white;
            color: var(--dark);
            cursor: pointer;
            transition: var(--transition);
        }

        .pagination button:hover {
            background-color: #f1f5f9;
        }

        .pagination button.active {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .pagination button i {
            font-size: 0.9rem;
        }

        /* CHART SECTION */
        .chart-container {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background-color: #fff;
            border-radius: var(--card-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.06);
            padding: 25px;
            flex: 1 1 400px;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
        }

        .chart-actions {
            display: flex;
            gap: 10px;
        }

        .chart-actions button {
            background-color: transparent;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 0.85rem;
            color: var(--gray);
            cursor: pointer;
            transition: var(--transition);
        }

        .chart-actions button:hover {
            background-color: #f1f5f9;
        }

        .chart-wrapper {
            position: relative;
            height: 250px;
            width: 100%;
        }

        /* RESPONSIVE DESIGN */
        @media screen and (max-width: 992px) {
            .sidebar {
                width: var(--sidebar-collapsed);
            }
            
            .sidebar-header h2 span,
            .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-menu a i {
                margin-right: 0;
            }
            
            .sidebar-menu a .notification-badge {
                right: 5px;
                top: 5px;
            }
            
            .main {
                margin-left: var(--sidebar-collapsed);
            }
        }

        @media screen and (max-width: 768px) {
            .main {
                padding: 15px;
            }
            
            .filter-bar {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-box {
                max-width: 100%;
            }
            
            .user-info {
                display: none;
            }
            
            .history-table th:nth-child(4),
            .history-table td:nth-child(4),
            .history-table th:nth-child(5),
            .history-table td:nth-child(5) {
                display: none;
            }
        }

        /* ANIMATIONS */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-card, .history-container, .chart-card {
            animation: fadeIn 0.5s ease-out;
        }

        /* TOGGLE BUTTON */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1100;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            cursor: pointer;
        }

        @media screen and (max-width: 992px) {
            .sidebar-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-palette"></i> <span>Designer Team</span></h2>
        </div>
        <div class="sidebar-menu">
            <a href="index.php"><i class="fas fa-home"></i> <span>Home</span></a>
            <a href="ongoing.php"><i class="fas fa-pen-fancy"></i> <span>Ongoing Work</span></a>
            <a href="history.php" class="active"><i class="fas fa-history"></i> <span>Work History</span></a>
            <a href="profile.php"><i class="fas fa-user"></i> <span>Profile</span></a>
            <a href="notisfy.php"><i class="fas fa-bell"></i> <span>Notifications</span> <span class="notification-badge">3</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>
    </div>

    <div class="main">
        <div class="header">
            <h2>Work History</h2>
            <div class="user-profile">
                <div class="user-avatar">JD</div>
                <div class="user-info">
                    <div class="user-name">John Doe</div>
                    <div class="user-role">Senior Designer</div>
                </div>
            </div>
        </div>

        <div class="stats-container">
            <div class="stat-card stat-projects">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3>Total Projects</h3>
                    <p>42</p>
                </div>
            </div>
            <div class="stat-card stat-hours">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>Total Hours</h3>
                    <p>286</p>
                </div>
            </div>
            <div class="stat-card stat-earnings">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-content">
                    <h3>Total Earnings</h3>
                    <p>$8,540</p>
                </div>
            </div>
        </div>

        <div class="filter-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search history...">
            </div>
            <div class="filter-options">
                <select>
                    <option>All Projects</option>
                    <option>Web Design</option>
                    <option>UI/UX</option>
                    <option>Branding</option>
                    <option>Print</option>
                </select>
                <select>
                    <option>Sort by: Newest</option>
                    <option>Sort by: Oldest</option>
                    <option>Sort by: Project Name</option>
                </select>
                <button>
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>

        <div class="history-container">
            <div class="table-responsive">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Type</th>
                            <th>Date Completed</th>
                            <th>Hours</th>
                            <th>Earnings</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="project-name">
                                    <i class="fas fa-desktop" style="color: #4895ef;"></i>
                                    <span>E-commerce Website</span>
                                </div>
                            </td>
                            <td><span class="project-type type-web">Web Design</span></td>
                            <td>Sep 15, 2023</td>
                            <td>24</td>
                            <td>$1,200</td>
                            <td><span class="status-badge status-completed">Completed</span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view"><i class="fas fa-eye"></i></button>
                                    <button class="action-btn download"><i class="fas fa-download"></i></button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="project-name">
                                    <i class="fas fa-mobile-alt" style="color: #f72585;"></i>
                                    <span>Fitness App UI</span>
                                </div>
                            </td>
                            <td><span class="project-type type-ui">UI/UX</span></td>
                            <td>Sep 10, 2023</td>
                            <td>18</td>
                            <td>$900</td>
                            <td><span class="status-badge status-approved">Approved</span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view"><i class="fas fa-eye"></i></button>
                                    <button class="action-btn download"><i class="fas fa-download"></i></button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="project-name">
                                    <i class="fas fa-paint-brush" style="color: #4cc9a4;"></i>
                                    <span>Nova Brand Identity</span>
                                </div>
                            </td>
                            <td><span class="project-type type-brand">Branding</span></td>
                            <td>Sep 5, 2023</td>
                            <td>32</td>
                            <td>$1,600</td>
                            <td><span class="status-badge status-delivered">Delivered</span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view"><i class="fas fa-eye"></i></button>
                                    <button class="action-btn download"><i class="fas fa-download"></i></button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="project-name">
                                    <i class="fas fa-file-alt" style="color: #ff9e00;"></i>
                                    <span>Product Brochure</span>
                                </div>
                            </td>
                            <td><span class="project-type type-print">Print</span></td>
                            <td>Aug 28, 2023</td>
                            <td>12</td>
                            <td>$600</td>
                            <td><span class="status-badge status-completed">Completed</span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view"><i class="fas fa-eye"></i></button>
                                    <button class="action-btn download"><i class="fas fa-download"></i></button>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <div class="project-name">
                                    <i class="fas fa-desktop" style="color: #4895ef;"></i>
                                    <span>Corporate Website</span>
                                </div>
                            </td>
                            <td><span class="project-type type-web">Web Design</span></td>
                            <td>Aug 20, 2023</td>
                            <td>40</td>
                            <td>$2,000</td>
                            <td><span class="status-badge status-approved">Approved</span></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="action-btn view"><i class="fas fa-eye"></i></button>
                                    <button class="action-btn download"><i class="fas fa-download"></i></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pagination">
            <button><i class="fas fa-chevron-left"></i></button>
            <button class="active">1</button>
            <button>2</button>
            <button>3</button>
            <button><i class="fas fa-chevron-right"></i></button>
        </div>

        <div class="chart-container">
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title">Projects by Type</h3>
                    <div class="chart-actions">
                        <button>Month</button>
                        <button class="active">Year</button>
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="projectsChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title">Earnings Overview</h3>
                    <div class="chart-actions">
                        <button>Month</button>
                        <button class="active">Year</button>
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="earningsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar on mobile
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const main = document.querySelector('.main');
            
            if (sidebar.style.width === 'var(--sidebar-width)') {
                sidebar.style.width = 'var(--sidebar-collapsed)';
                main.style.marginLeft = 'var(--sidebar-collapsed)';
                
                // Hide text spans in sidebar
                document.querySelectorAll('.sidebar-header h2 span, .sidebar-menu a span').forEach(el => {
                    el.style.display = 'none';
                });
            } else {
                sidebar.style.width = 'var(--sidebar-width)';
                main.style.marginLeft = 'var(--sidebar-width)';
                
                // Show text spans in sidebar
                document.querySelectorAll('.sidebar-header h2 span, .sidebar-menu a span').forEach(el => {
                    el.style.display = 'inline';
                });
            }
        });

        // Initialize charts
        const projectsCtx = document.getElementById('projectsChart').getContext('2d');
        new Chart(projectsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Web Design', 'UI/UX', 'Branding', 'Print'],
                datasets: [{
                    data: [12, 8, 5, 3],
                    backgroundColor: ['#4895ef', '#f72585', '#4cc9a4', '#ff9e00'],
                    borderWidth: 0,
                    borderRadius: 5,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    }
                }
            }
        });

        const earningsCtx = document.getElementById('earningsChart').getContext('2d');
        new Chart(earningsCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep'],
                datasets: [{
                    label: 'Earnings ($)',
                    data: [1200, 900, 1400, 1100, 1600, 1300, 1800, 2100, 1900],
                    backgroundColor: '#4361ee',
                    borderRadius: 5,
                    borderSkipped: false,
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
                            drawBorder: false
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

        // Add active class to filter buttons
        document.querySelectorAll('.filter-options button').forEach(button => {
            button.addEventListener('click', function() {
                this.classList.toggle('active');
            });
        });
    </script>
</body>
</html>