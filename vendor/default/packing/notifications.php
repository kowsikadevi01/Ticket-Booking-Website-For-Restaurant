<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --secondary: #1f2937;
            --success: #16a34a;
            --warning: #f59e0b;
            --danger: #dc2626;
            --light: #f8fafc;
            --gray: #6b7280;
            --light-gray: #e5e7eb;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #f0f2f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: var(--secondary);
            color: #fff;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
        }
        
        .sidebar-header h2 {
            margin-left: 10px;
            font-size: 1.3rem;
        }
        
        .sidebar-menu {
            padding: 15px 0;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #fff;
            text-decoration: none;
            transition: all 0.2s;
        }
        
        .menu-item:hover, .menu-item.active {
            background: rgba(255,255,255,0.1);
            border-left: 4px solid var(--primary);
        }
        
        .menu-item i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            padding: 20px;
            overflow-x: auto;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .page-title {
            font-size: 1.8rem;
            color: var(--secondary);
            display: flex;
            align-items: center;
        }
        
        .page-title i {
            margin-right: 12px;
            color: var(--primary);
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.5rem;
        }
        
        .stat-info h3 {
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 5px;
        }
        
        .stat-info .value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--secondary);
        }
        
        /* Controls */
        .controls {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .search-box {
            position: relative;
            min-width: 250px;
        }
        
        .search-box input {
            padding: 10px 15px 10px 40px;
            border: 1px solid var(--light-gray);
            border-radius: 6px;
            width: 100%;
            font-size: 0.9rem;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .filter-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 16px;
            background: white;
            border: 1px solid var(--light-gray);
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }
        
        .filter-btn:hover {
            border-color: var(--primary);
        }
        
        .filter-btn i {
            margin-right: 6px;
        }
        
        /* Notifications List */
        .notifications-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .notification-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            align-items: flex-start;
            border-left: 4px solid var(--primary);
        }
        
        .notification-icon {
            margin-right: 15px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #dbeafe;
            color: var(--primary);
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-message {
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .notification-time {
            font-size: 0.8rem;
            color: var(--gray);
        }
        
        .notification-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Buttons */
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            transition: all 0.2s;
        }
        
        .btn i {
            margin-right: 5px;
        }
        
        .btn-sm {
            padding: 6px 10px;
            font-size: 0.8rem;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #b91c1c;
        }
        
        .btn-outline {
            background: transparent;
            border: 1px solid var(--light-gray);
            color: var(--gray);
        }
        
        .btn-outline:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        /* Test Notification Panel */
        .test-panel {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-top: 30px;
        }
        
        .test-panel h2 {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: var(--secondary);
            display: flex;
            align-items: center;
        }
        
        .test-panel h2 i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--light-gray);
            border-radius: 6px;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--light-gray);
        }
        
        /* Toast Notification */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 8px;
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            z-index: 1000;
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .toast.success {
            border-left: 4px solid var(--success);
        }
        
        .toast.success i {
            color: var(--success);
        }
        
        .toast.error {
            border-left: 4px solid var(--danger);
        }
        
        .toast.error i {
            color: var(--danger);
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .controls {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
            }
            
            .notification-item {
                flex-direction: column;
            }
            
            .notification-actions {
                margin-top: 15px;
                width: 100%;
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Sidebar -->
   <div class="sidebar-menu">
          <a href="home.php" class="menu-item"><i class="fas fa-home"></i> <span>Home</span></a>
          <a href="assigned.php" class="menu-item"><i class="fas fa-tasks"></i> <span>Assigned Work</span></a>
           <a href="assigned.php" class="menu-item active"><i class="fas fa-tasks"></i> <span>Ongoing Work</span></a>
          <a href="completed.php" class="menu-item active"><i class="fas fa-check-circle"></i> <span>Completed Work</span></a>
          <a href="notifications.php" class="menu-item"><i class="fas fa-bell"></i> <span>Notifications</span></a>
          <a href="profile.php" class="menu-item"><i class="fas fa-user"></i> <span>Profile</span></a>
          <a href="logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a>
      </div>
    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-bell"></i>
                Notifications
            </h1>
            <button class="btn btn-danger" id="clearAllBtn">
                <i class="fas fa-trash"></i>
                Clear All
            </button>
        </div>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon" style="background: #dbeafe; color: var(--primary);">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Notifications</h3>
                    <div class="value" id="totalNotifications">0</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #fef3c7; color: var(--warning);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3>Unread</h3>
                    <div class="value" id="unreadNotifications">0</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: #dcfce7; color: var(--success);">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Today</h3>
                    <div class="value" id="todayNotifications">0</div>
                </div>
            </div>
        </div>

        <!-- Controls -->
        <div class="controls">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search notifications..." id="searchInput">
            </div>
            <div class="filter-group">
                <button class="filter-btn">
                    <i class="fas fa-filter"></i>
                    Filter: All
                </button>
                <button class="filter-btn">
                    <i class="fas fa-sort"></i>
                    Sort: Newest
                </button>
                <button class="btn btn-outline" id="refreshBtn">
                    <i class="fas fa-sync-alt"></i>
                    Refresh
                </button>
            </div>
        </div>

        <!-- Notifications List -->
        <div class="notifications-list" id="notificationsList">
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <p>No notifications yet. Notifications will appear here.</p>
            </div>
        </div>

        <!-- Test Notification Panel -->
        <div class="test-panel">
            <h2><i class="fas fa-paper-plane"></i> Test Notification</h2>
            <div class="form-group">
                <label for="testMessage">Notification Message</label>
                <textarea id="testMessage" placeholder="Enter your test notification message here...">This is a test notification message</textarea>
            </div>
            <button class="btn btn-primary" id="sendTestBtn">
                <i class="fas fa-paper-plane"></i>
                Send Test Notification
            </button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div class="toast" id="toast">
    <i class="fas fa-check-circle"></i>
    <div class="toast-message">Notification sent successfully!</div>
</div>

<script>
// DOM elements
const notificationsList = document.getElementById('notificationsList');
const totalNotifications = document.getElementById('totalNotifications');
const unreadNotifications = document.getElementById('unreadNotifications');
const todayNotifications = document.getElementById('todayNotifications');
const searchInput = document.getElementById('searchInput');
const refreshBtn = document.getElementById('refreshBtn');
const clearAllBtn = document.getElementById('clearAllBtn');
const sendTestBtn = document.getElementById('sendTestBtn');
const testMessage = document.getElementById('testMessage');
const toast = document.getElementById('toast');

// Demo notifications data
let notifications = [
    {
        id: 1,
        message: "Order ORD001 has been completed successfully",
        time: "2025-08-30 10:30:45",
        read: false
    },
    {
        id: 2,
        message: "New order ORD004 has been assigned to you",
        time: "2025-08-30 09:15:22",
        read: false
    },
    {
        id: 3,
        message: "Inventory for T-Shirts is running low",
        time: "2025-08-29 16:45:10",
        read: true
    }
];

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    
    // Set up event listeners
    searchInput.addEventListener('input', filterNotifications);
    refreshBtn.addEventListener('click', loadNotifications);
    clearAllBtn.addEventListener('click', clearAllNotifications);
    sendTestBtn.addEventListener('click', sendTestNotification);
});

// Load notifications from server
function loadNotifications() {
    // In a real application, you would fetch from your PHP endpoint
    // For demo purposes, we're using the local notifications array
    
    updateStats();
    renderNotifications(notifications);
}

// Render notifications to the UI
function renderNotifications(notificationsToRender) {
    if (notificationsToRender.length === 0) {
        notificationsList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <p>No notifications found.</p>
            </div>
        `;
        return;
    }
    
    notificationsList.innerHTML = '';
    
    notificationsToRender.forEach(notification => {
        const notificationElement = document.createElement('div');
        notificationElement.className = `notification-item ${notification.read ? '' : 'unread'}`;
        notificationElement.innerHTML = `
            <div class="notification-icon">
                <i class="fas fa-bell"></i>
            </div>
            <div class="notification-content">
                <div class="notification-message">${notification.message}</div>
                <div class="notification-time">${formatDate(notification.time)}</div>
            </div>
            <div class="notification-actions">
                <button class="btn btn-sm ${notification.read ? 'btn-outline' : 'btn-primary'}" 
                    onclick="markAsRead(${notification.id})">
                    <i class="fas ${notification.read ? 'fa-envelope' : 'fa-envelope-open'}"></i>
                    ${notification.read ? 'Mark Unread' : 'Mark Read'}
                </button>
                <button class="btn btn-sm btn-outline" onclick="deleteNotification(${notification.id})">
                    <i class="fas fa-trash"></i>
                    Delete
                </button>
            </div>
        `;
        
        notificationsList.appendChild(notificationElement);
    });
}

// Update statistics
function updateStats() {
    totalNotifications.textContent = notifications.length;
    
    const unreadCount = notifications.filter(n => !n.read).length;
    unreadNotifications.textContent = unreadCount;
    
    const today = new Date().toISOString().split('T')[0];
    const todayCount = notifications.filter(n => n.time.startsWith(today)).length;
    todayNotifications.textContent = todayCount;
}

// Filter notifications based on search input
function filterNotifications() {
    const searchTerm = searchInput.value.toLowerCase();
    
    if (searchTerm === '') {
        renderNotifications(notifications);
        return;
    }
    
    const filtered = notifications.filter(notification => 
        notification.message.toLowerCase().includes(searchTerm)
    );
    
    renderNotifications(filtered);
}

// Mark notification as read/unread
function markAsRead(id) {
    const notification = notifications.find(n => n.id === id);
    if (notification) {
        notification.read = !notification.read;
        updateStats();
        renderNotifications(notifications);
        showToast('Notification updated successfully', 'success');
    }
}

// Delete a notification
function deleteNotification(id) {
    notifications = notifications.filter(n => n.id !== id);
    updateStats();
    renderNotifications(notifications);
    showToast('Notification deleted successfully', 'success');
}

// Clear all notifications
function clearAllNotifications() {
    if (confirm('Are you sure you want to clear all notifications?')) {
        notifications = [];
        updateStats();
        renderNotifications(notifications);
        showToast('All notifications cleared', 'success');
    }
}

// Send test notification
function sendTestNotification() {
    const message = testMessage.value.trim();
    
    if (message === '') {
        showToast('Please enter a message', 'error');
        return;
    }
    
    // In a real application, you would send this to your PHP backend
    const formData = new FormData();
    formData.append('message', message);
    
    // Simulate AJAX request to your PHP endpoint
    setTimeout(() => {
        // Add to local notifications for demo purposes
        const newNotification = {
            id: Date.now(),
            message: message,
            time: new Date().toISOString().replace('T', ' ').substring(0, 19),
            read: false
        };
        
        notifications.unshift(newNotification);
        updateStats();
        renderNotifications(notifications);
        
        showToast('Test notification sent successfully', 'success');
        testMessage.value = '';
    }, 500);
}

// Show toast notification
function showToast(message, type) {
    const toastIcon = toast.querySelector('i');
    const toastMessage = toast.querySelector('.toast-message');
    
    toast.className = `toast ${type}`;
    toastMessage.textContent = message;
    
    if (type === 'success') {
        toastIcon.className = 'fas fa-check-circle';
    } else {
        toastIcon.className = 'fas fa-exclamation-circle';
    }
    
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Format date for display
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString();
}
</script>

</body>
</html>