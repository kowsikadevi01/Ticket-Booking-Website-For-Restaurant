<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ------------------ LOGIN CHECK ------------------
if (!isset($_SESSION['member_id'])) {
    header("Location: staff_login.php");
    exit();
}

// ------------------ DATABASE CONNECTION ------------------
require 'db_config.php';

$member_id = $_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Staff';

// ------------------ GET USER EMAIL ------------------
$email_sql = "SELECT email FROM staff_users WHERE id = ?";
$email_stmt = $pdo->prepare($email_sql);
$email_stmt->execute([$member_id]);
$user_email = $email_stmt->fetchColumn();

if (!$user_email) {
    die("Error: Could not find user email");
}

// ------------------ SEARCH ------------------
$search = trim($_GET['search'] ?? '');
$where = "email = ?";
$params = [$user_email];
if ($search !== '') {
    $where .= " AND message LIKE ?";
    $params[] = "%$search%";
}

// ------------------ PAGINATION ------------------
$limit = 20; // notifications per page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Count total notifications
$count_sql = "SELECT COUNT(*) FROM notifications WHERE $where";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_notifications = (int)$count_stmt->fetchColumn();
$total_pages = ceil($total_notifications / $limit);

// ------------------ FETCH NOTIFICATIONS ------------------
$sql = "SELECT * FROM notifications 
        WHERE $where 
        ORDER BY created_at DESC
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
foreach ($params as $i => $param) {
    $stmt->bindValue($i+1, $param, PDO::PARAM_STR);
}
$stmt->bindValue(count($params)+1, $limit, PDO::PARAM_INT);
$stmt->bindValue(count($params)+2, $offset, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { font-family: 'Segoe UI', sans-serif; margin:0; background:#f2f2f2; display:flex; }
.sidebar { width: 240px; background:#fff; border-right:1px solid #ddd; height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; justify-content:space-between; }
.sidebar h1 { color:#6a1b9a; font-size:20px; font-weight:700; text-align:center; margin:20px 0 10px 0; }
.sidebar p { text-align:center; font-size:13px; color:#666; margin-bottom:20px; }
.sidebar nav a { display:block; padding:12px 20px; margin:4px 12px; border-radius:8px; color:#333; text-decoration:none; transition:0.3s; }
.sidebar nav a:hover { background:#ede7f6; color:#6a1b9a; }
.sidebar nav a.active { background:#6a1b9a; color:#fff; }
.sidebar .logout { margin:20px; }
.sidebar .logout a { display:block; text-align:center; background:#e53935; color:#fff; padding:10px; border-radius:8px; text-decoration:none; }
.sidebar .logout a:hover { background:#c62828; }

.main-content { margin-left:240px; padding:20px; flex:1; }
.container { max-width:1000px; margin:0 auto; background:#fff; padding:20px; border-radius:12px; box-shadow:0 6px 14px rgba(0,0,0,0.05); }

h1 { color:#4b0082; text-align:center; margin-bottom:20px; }

table { width:100%; border-collapse: collapse; margin-top:20px; }
th, td { padding:12px; text-align:left; border-bottom:1px solid #ddd; }
th { background:#6a1b9a; color:#fff; position: sticky; top:0; }
tr:hover { background:#f3f0ff; }

.badge { padding:4px 8px; border-radius:6px; font-size:12px; color:#fff; }
.badge-unread { background:#ffa502; }
.badge-read { background:#2ed573; }
.badge-important { background:#ff6b6b; }

button.action-btn { background:none; border:none; cursor:pointer; font-size:14px; margin-right:5px; }
button.action-btn:hover { color:#000; }

.no-data { text-align:center; padding:40px; color:#666; font-style:italic; }

.pagination { margin-top:20px; text-align:center; }
.pagination a {
    display:inline-block; margin:0 5px; padding:8px 12px; text-decoration:none;
    background:#6a1b9a; color:#fff; border-radius:6px;
}
.pagination a.active { background:#4b0082; }
.pagination a:hover { background:#4b0082; }

.search-bar { margin-bottom:10px; display:flex; gap:10px; }
.search-bar input[type=text] { flex:1; padding:8px; border-radius:6px; border:1px solid #ccc; }
.search-bar button { padding:8px 12px; border:none; background:#6a1b9a; color:#fff; border-radius:6px; cursor:pointer; }
.search-bar button:hover { background:#4b0082; }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div>
        <h1>Staff Panel</h1>
        <p><?= htmlspecialchars($user_email) ?></p>
        <nav>
            <a href="home.php">🏠 Home</a>
            <a href="assigned.php">📌 Assigned Work</a>
            <a href="ongoing.php">⚡ Ongoing Work</a>
            <a href="completed.php">✅ Completed Work</a>
            <a href="profile.php">👤 Profile</a>
            <a href="notisfy.php" class="active">🔔 Notifications</a>
        </nav>
    </div>
    <div class="logout">
        <a href="/saas/logout.php">Logout</a>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="container">
        <h1>Notifications for <?= htmlspecialchars($member_name) ?></h1>

        <!-- Search Form -->
        <form method="get" class="search-bar">
            <input type="text" name="search" placeholder="Search notifications..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit">Search</button>
            <?php if($search!==''): ?>
                <a href="notisfy.php" style="background:#ccc; padding:8px 12px; border-radius:6px; text-decoration:none;">Reset</a>
            <?php endif; ?>
        </form>

        <?php if(count($notifications) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($notifications as $note):
                $is_read = isset($note['is_read']) ? (int)$note['is_read'] : 0;
                $is_important = isset($note['is_important']) ? (int)$note['is_important'] : 0;
                if($is_important) $status_class = 'badge-important';
                elseif($is_read) $status_class = 'badge-read';
                else $status_class = 'badge-unread';
                $status_text = $is_important ? 'Important' : ($is_read ? 'Read' : 'Unread');
            ?>
                <tr data-id="<?= $note['id'] ?>">
                    <td><?= $note['id'] ?></td>
                    <td><?= nl2br(htmlspecialchars($note['message'])) ?></td>
                    <td><span class="badge <?= $status_class ?>"><?= $status_text ?></span></td>
                    <td><?= $note['created_at'] ?></td>
                    <td>
                        <button class="action-btn mark-read" title="Mark as Read"><i class="fa-solid fa-check"></i></button>
                        <button class="action-btn mark-unread" title="Mark as Unread"><i class="fa-solid fa-envelope"></i></button>
                        <button class="action-btn mark-important" title="Mark as Important"><i class="fa-solid fa-star"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="pagination">
            <?php
            $query_params = $_GET;
            if($page > 1){
                $query_params['page'] = $page-1;
                echo '<a href="?'.http_build_query($query_params).'">&laquo; Prev</a>';
            }
            for($p=1;$p<=$total_pages;$p++){
                $query_params['page'] = $p;
                echo '<a href="?'.http_build_query($query_params).'"'.($p==$page?' class="active"':'').'>'.$p.'</a>';
            }
            if($page < $total_pages){
                $query_params['page'] = $page+1;
                echo '<a href="?'.http_build_query($query_params).'">Next &raquo;</a>';
            }
            ?>
        </div>

        <?php else: ?>
            <div class="no-data">No notifications found.</div>
        <?php endif; ?>
    </div>
</div>

<script>
// AJAX actions
document.querySelectorAll('.mark-read').forEach(btn=>{
    btn.addEventListener('click', function(){
        const row = this.closest('tr');
        const id = row.getAttribute('data-id');
        fetch('mark_notification.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'action=read&id='+id
        }).then(()=>updateStatus(row,'Read','badge-read'));
    });
});
document.querySelectorAll('.mark-unread').forEach(btn=>{
    btn.addEventListener('click', function(){
        const row = this.closest('tr');
        const id = row.getAttribute('data-id');
        fetch('mark_notification.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'action=unread&id='+id
        }).then(()=>updateStatus(row,'Unread','badge-unread'));
    });
});
document.querySelectorAll('.mark-important').forEach(btn=>{
    btn.addEventListener('click', function(){
        const row = this.closest('tr');
        const id = row.getAttribute('data-id');
        fetch('mark_notification.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'action=important&id='+id
        }).then(()=>updateStatus(row,'Important','badge-important'));
    });
});
function updateStatus(row,text,className){
    const span = row.querySelector('span.badge');
    span.textContent = text;
    span.className = 'badge '+className;
}
</script>
</body>
</html>
