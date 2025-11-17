<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect if manager not logged in
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header("Location: manager_login.php");
    exit;
}

// Database
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Pagination setup
    $limit = 10;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $offset = ($page - 1) * $limit;

    // Search / filter
    $search = $_GET['search'] ?? '';
    $status_filter = $_GET['status'] ?? ''; // safe default
    $params = [];
    $where = "1=1";
    if ($search) {
        $where .= " AND (email LIKE :search OR message LIKE :search)";
        $params[':search'] = "%$search%";
    }

    // Count total notifications
    $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE $where");
    $totalStmt->execute($params);
    $total = $totalStmt->fetchColumn();
    $totalPages = ceil($total / $limit);

    // Fetch notifications
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE $where ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Notifications</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { font-family: 'Inter', sans-serif; margin:0; display:flex; background: #f1f5f9; color: #1e293b; }
.sidebar { width: 280px; background: linear-gradient(180deg,#1e293b,#334155); color:#fff; min-height:100vh; display:flex; flex-direction:column; }
.sidebar-header { padding: 24px 20px; display:flex; align-items:center; gap:12px; border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar-header i { font-size:1.6rem; color:#38bdf8; }
.sidebar-menu { flex:1; display:flex; flex-direction:column; padding-top:10px; }
.sidebar-menu a { padding:12px 22px; color:#e2e8f0; text-decoration:none; display:flex; align-items:center; gap:10px; border-left:3px solid transparent; transition: all 0.2s; }
.sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(148,163,184,0.2); color:#fff; border-left:3px solid #38bdf8; }

.main-content { flex:1; padding:30px; overflow-y:auto; max-height:100vh; }
h2 { font-size:1.6rem; margin-bottom:20px; color:#0f172a; }

.search-box { display:flex; align-items:center; gap:10px; margin-bottom:25px; }
.search-box input { padding:10px 14px; width:320px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; }
.search-box input:focus { outline:none; border-color:#38bdf8; box-shadow:0 0 0 2px rgba(56,189,248,0.2);}
.search-box button { padding:10px 14px; border-radius:8px; border:none; background:#38bdf8; color:#fff; cursor:pointer; transition:background 0.3s;}
.search-box button:hover { background:#0ea5e9; }

.notif { border-radius:10px; padding:16px; margin-bottom:15px; background:#fff; box-shadow:0 2px 10px rgba(0,0,0,0.06); transition: transform 0.2s, box-shadow 0.2s;}
.notif:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.1);}
.unread { border-left:5px solid #38bdf8; }
.read { border-left:5px solid #94a3b8; opacity:0.9; }
.title { font-size:15px; font-weight:600; margin-bottom:6px; }
.date { font-size:12px; color:#64748b; margin-top:6px; }

.pagination-footer { display:flex; justify-content:center; align-items:center; gap:15px; margin:20px 0; font-family:'Segoe UI',sans-serif; font-size:16px; }
.pagination-btn { padding:8px 16px; background-color:#00bfff ; color:#fff; text-decoration:none; border-radius:5px; transition:background 0.3s, transform 0.2s; }
.pagination-btn:hover { background-color:#57606f; transform:scale(1.05);}
.pagination-info { font-weight:bold; color:#2f3542;}

@media (max-width:768px) { .sidebar { display:none; } .main-content { padding:15px;} .search-box input { width:100%; } }
</style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-chart-line"></i>
        <h2>Manager Panel</h2>
    </div>
    <div class="sidebar-menu">
        <a href="demo.php"><i class="fas fa-home"></i><span>Dashboard</span></a>
        <a href="assign_work.php"><i class="fas fa-tasks"></i><span>Assign Work</span></a>
        <a href="new_orders.php"><i class="fas fa-plus-circle"></i><span>New Orders</span></a>
        <a href="order_history.php"><i class="fas fa-history"></i><span>Order History</span></a>
        <a href="manager_notifications.php" class="active"><i class="fas fa-bell"></i><span>Notifications</span></a>
        <a href="team.php"><i class="fas fa-users"></i><span>Team</span></a>
        <a href="profile.php"><i class="fas fa-user-cog"></i><span>Profile</span></a>
        <a href="manager_logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
</div>

<div class="main-content">
    <h2>📨 Manager Notifications</h2>

    <form class="search-box" method="GET">
        <input type="text" name="search" placeholder="Search email or message..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit"><i class="fas fa-search"></i> Search</button>
    </form>

    <?php if(count($notifications) > 0): ?>
        <?php foreach($notifications as $notif): ?>
            <div class="notif <?= $notif['status'] ?? 'unread' ?>">
                <div class="title"><strong>Email:</strong> <?= htmlspecialchars($notif['email'] ?? '-') ?></div>
                <div><strong>Message:</strong> <?= htmlspecialchars($notif['message']) ?></div>
                <div class="date"><i class="far fa-clock"></i> <?= $notif['created_at'] ?></div>
            </div>
        <?php endforeach; ?>

        <!-- Pagination -->
        <div class="pagination-footer">
            <?php if($page > 1): ?>
                <a class="pagination-btn" href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>">Prev</a>
            <?php endif; ?>

            <span class="pagination-info">Page <?= $page ?> of <?= $totalPages ?></span>

            <?php if($page < $totalPages): ?>
                <a class="pagination-btn" href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>">Next</a>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <p>No notifications found.</p>
    <?php endif; ?>
</div>
</body>
</html>
