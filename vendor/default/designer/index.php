<?php
session_start();


// Optional: fetch designer info
$designerName = $_SESSION['designer_name'];
$designerEmail = $_SESSION['designer_email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Designer Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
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
            <a href="index.php" class="active"><i class="fas fa-home"></i> <span>Home</span></a>
            <a href="ongoing.php"><i class="fas fa-pen-fancy"></i> <span>Ongoing Work</span></a>
            <a href="history.php"><i class="fas fa-history"></i> <span>Work History</span></a>
            <a href="profile.php"><i class="fas fa-user"></i> <span>Profile</span></a>
            <a href="notisfy.php"><i class="fas fa-bell"></i> <span>Notifications</span> <span class="notification-badge">3</span></a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
        </div>
    </div>

    <div class="main">
        <div class="header">
            <h2>Dashboard Overview</h2>
            <div class="user-profile">
                <div class="user-avatar">D001</div>
                <div class="user-info">
                    <div class="user-name">designer001</div>
                    <div class="user-role">Senior Designer</div>
                </div>
            </div>
        </div>

        <div class="cards-container">
            <div class="card card-ongoing">
                <div class="card-icon">
                    <i class="fas fa-pen-fancy"></i>
                </div>
                <div class="card-content">
                    <h3>Ongoing Designs</h3>
                    <p>3</p>
                    <span>+1 from yesterday</span>
                </div>
            </div>
            <div class="card card-completed">
                <div class="card-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="card-content">
                    <h3>Completed Designs</h3>
                    <p>5</p>
                    <span>+2 this week</span>
                </div>
            </div>
            <div class="card card-pending">
                <div class="card-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="card-content">
                    <h3>Pending Review</h3>
                    <p>2</p>
                    <span>Awaiting feedback</span>
                </div>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-card">
                <div class="chart-header">
                    <h3 class="chart-title">Design Progress</h3>
                    <div class="chart-actions">
                        <button>Week</button>
                        <button class="active">Month</button>
                        <button>Quarter</button>
                    </div>
                </div>
                <div class="chart-wrapper">
                    <canvas id="progressChart"></canvas>
                </div>
            </div>

            <div class="activity-card">
                <div class="chart-header">
                    <h3 class="chart-title">Recent Activity</h3>
                    <div class="chart-actions">
                        <button>View All</button>
                    </div>
                </div>
                <ul class="activity-list">
                    <li class="activity-item">
                        <div class="activity-icon completed">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="activity-content">
                            <h4>customation completed</h4>
                            <p>You've marked the customation as completed</p>
                            <div class="activity-time">2 hours ago</div>
                        </div>
                    </li>
                    <li class="activity-item">
                        <div class="activity-icon review">
                            <i class="fas fa-comment"></i>
                        </div>
                        <div class="activity-content">
                            <h4>New feedback received</h4>
                            <p>Client provided feedback on the Aurora project</p>
                            <div class="activity-time">Yesterday at 4:30 PM</div>
                        </div>
                    </li>
                    <li class="activity-item">
                        <div class="activity-icon ongoing">
                            <i class="fas fa-pen"></i>
                        </div>
                        <div class="activity-content">
                            <h4>Started new design</h4>
                            <p>You began work</p>
                            <div class="activity-time">September 12</div>
                        </div>
                    </li>
                </ul>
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

        // Initialize chart
        const ctx = document.getElementById('progressChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'Ongoing', 'Pending'],
                datasets: [{
                    data: [5, 3, 2],
                    backgroundColor: ['#4cc9a4', '#4895ef', '#f72585'],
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

        // Add active class to chart period buttons
        document.querySelectorAll('.chart-actions button').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('.chart-actions button').forEach(btn => {
                    btn.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
    </script>
</body>
</html>