<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: staff_login.php");
    exit;
}

$member_id   = $_SESSION['member_id'];
$member_name = $_SESSION['member_name'] ?? 'Manager';

// Fetch user email
$stmt = $pdo->prepare("SELECT email FROM staff_users WHERE id=?");
$stmt->execute([$member_id]);
$user_email = $stmt->fetchColumn() ?: '';

// Pagination
$limit  = 20;
$page   = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page-1)*$limit;

// Count total notifications
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE email=?");
$count_stmt->execute([$user_email]);
$total_notifications = (int)$count_stmt->fetchColumn();
$total_pages = ceil($total_notifications/$limit);

// Fetch notifications
$sql = "SELECT * FROM notifications WHERE email=? ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(1,$user_email,PDO::PARAM_STR);
$stmt->bindParam(2,$limit,PDO::PARAM_INT);
$stmt->bindParam(3,$offset,PDO::PARAM_INT);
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
body { margin:0; font-family: 'Segoe UI', sans-serif; display:flex; background:#f2f2f2; }
.sidebar { width:240px; background:#fff; border-right:1px solid #ddd; height:100vh; position:fixed; display:flex; flex-direction:column; justify-content:space-between; }
.sidebar h2 { color:#6a1b9a; text-align:center; margin:20px 0 10px; }
.sidebar nav a { display:block; padding:12px 20px; margin:4px 12px; border-radius:8px; color:#333; text-decoration:none; transition:0.3s; }
.sidebar nav a:hover { background:#ede7f6; color:#6a1b9a; }
.sidebar nav a.active { background:#6a1b9a; color:#fff; }
.logout a { display:block; text-align:center; background:#e53935; color:#fff; padding:10px; border-radius:8px; margin:20px; text-decoration:none; }
.main { margin-left:240px; flex:1; padding:20px; }
.container { background:#fff; padding:20px; border-radius:12px; box-shadow:0 6px 14px rgba(0,0,0,0.05); }
h1 { color:#4b0082; text-align:center; margin-bottom:20px; }
table { width:100%; border-collapse: collapse; margin-top:20px; }
th,td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
th { background:#6a1b9a; color:#fff; position:sticky; top:0; }
tr:hover { background:#f3f0ff; }
.badge { padding:4px 8px; border-radius:6px; font-size:12px; color:#fff; }
.badge-unread { background:#ffa502; }
.badge-read { background:#2ed573; }
.badge-important { background:#ff6b6b; }
button.action-btn { background:none; border:none; cursor:pointer; font-size:14px; margin-right:5px; }
button.action-btn:hover { color:#000; }
.no-data { text-align:center; padding:40px; color:#666; font-style:italic; }
.pagination { margin-top:20px; text-align:center; }
.pagination a { display:inline-block; margin:0 5px; padding:8px 12px; text-decoration:none; background:#6a1b9a; color:#fff; border-radius:6px; }
.pagination a.active { background:#4b0082; }
.pagination a:hover { background:#4b0082; }
</style>
</head>
<body>

<div class="sidebar">
    <div>
        <h2>Manager Panel</h2>
        <nav>
            <a href="demo.php">🏠 Home</a>
            <a href="assign_work.php">📌 Assigned Work</a>
            <a href="new_orders.php">⚡ New Orders </a>
            <a href="order_history.php">✅ Order Status</a>
            <a href="notisfy.php"> Notifications</a>
            <a href="team.php" class="active">Team</a>
            <a href="profile.php" class ="active">👤 Profile</a>
            <a href="logout.php" class="active">Logout</a>
        </nav>
    </div>
    <div class="logout">
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="main">
    <div class="container">
        <h1>Notifications for <?= htmlspecialchars($member_name) ?></h1>
        <?php if(count($notifications)>0): ?>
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
                $is_read = (int)($note['is_read'] ?? 0);
                $is_important = (int)($note['is_important'] ?? 0);
                if($is_important){$status_class='badge-important';$status_text='Important';}
                elseif($is_read){$status_class='badge-read';$status_text='Read';}
                else{$status_class='badge-unread';$status_text='Unread';}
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
        <div class="pagination">
            <?php if($page>1): ?><a href="?page=<?= $page-1 ?>">&laquo; Prev</a><?php endif; ?>
            <?php for($p=1;$p<=$total_pages;$p++): ?>
                <a href="?page=<?= $p ?>" class="<?= $p==$page?'active':'' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if($page<$total_pages): ?><a href="?page=<?= $page+1 ?>">Next &raquo;</a><?php endif; ?>
        </div>
        <?php else: ?>
            <div class="no-data">No notifications found.</div>
        <?php endif; ?>
    </div>
</div>

<script>
// AJAX mark actions
function updateStatus(row,text,className){
    const span=row.querySelector('span.badge');
    span.textContent=text;
    span.className='badge '+className;
}
['read','unread','important'].forEach(action=>{
    document.querySelectorAll('.mark-'+action).forEach(btn=>{
        btn.addEventListener('click',function(){
            const row=this.closest('tr');
            const id=row.getAttribute('data-id');
            fetch('mark_notification.php',{
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action='+action+'&id='+id
            }).then(()=> {
                if(action==='read') updateStatus(row,'Read','badge-read');
                if(action==='unread') updateStatus(row,'Unread','badge-unread');
                if(action==='important') updateStatus(row,'Important','badge-important');
            });
        });
    });
});
</script>

</body>
</html>
