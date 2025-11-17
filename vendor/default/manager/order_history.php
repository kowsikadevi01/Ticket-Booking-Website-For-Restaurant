<?php
// order_history.php - Manager Order History (with sidebar + new theme)
session_start();

if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

// ================== DATABASE CONNECTION ==================
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// ================== PAGINATION + FILTERS ==================
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

$filter_status = $_GET['status'] ?? 'all';
$filter_stage = $_GET['stage'] ?? 'all';
$search_term = $_GET['search'] ?? '';

$workflow_stages = ['Designer', 'Packing', 'Dispatch', 'Tracking', 'Delivery'];

// ================== COUNT TOTAL RECORDS ==================
$count_sql = "SELECT COUNT(DISTINCT order_number) FROM assign_work WHERE 1=1";
$count_params = [];

if ($filter_status === 'completed') $count_sql .= " AND status='Completed'";
elseif ($filter_status === 'in_progress') $count_sql .= " AND status='Progress'";
elseif ($filter_status === 'pending') $count_sql .= " AND status='Pending'";

if ($filter_stage !== 'all') {
    $count_sql .= " AND current_stage = :stage";
    $count_params[':stage'] = $filter_stage;
}
if (!empty($search_term)) {
    $count_sql .= " AND (order_number LIKE :search OR customer_first_name LIKE :search OR customer_email LIKE :search)";
    $count_params[':search'] = "%$search_term%";
}

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_orders = $count_stmt->fetchColumn();
$total_pages = ceil($total_orders / $limit);

// ================== FETCH PAGINATED ORDERS ==================
$sql = "SELECT 
            order_number, current_stage, status as workflow_status, assigned_at,
            completed_stages, team, assignee_email as assigned_member,
            customer_first_name, customer_email, phone_number, product_name,
            product_quantity, total_price
        FROM assign_work WHERE 1=1";
$params = [];

if ($filter_status === 'completed') $sql .= " AND status='Completed'";
elseif ($filter_status === 'in_progress') $sql .= " AND status='Progress'";
elseif ($filter_status === 'pending') $sql .= " AND status='Pending'";

if ($filter_stage !== 'all') {
    $sql .= " AND current_stage = :stage";
    $params[':stage'] = $filter_stage;
}
if (!empty($search_term)) {
    $sql .= " AND (order_number LIKE :search OR customer_first_name LIKE :search OR customer_email LIKE :search)";
    $params[':search'] = "%$search_term%";
}

$sql .= " GROUP BY order_number ORDER BY assigned_at DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) $stmt->bindValue($key, $value);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Dashboard - Order History</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
:root {
    --primary: #2d3748;
    --primary-light: #4a5568;
    --accent: #38bdf8;
    --bg: #f8fafc;
    --text: #1e293b;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
}

body {
    margin: 0;
    font-family: "Segoe UI", "Inter", sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    height: 100vh;
}

.sidebar {
    width: 260px;
    background: var(--primary);
    color: #fff;
    display: flex;
    flex-direction: column;
    box-shadow: 3px 0 10px rgba(0, 0, 0, 0.2);
}

.sidebar-header {
    text-align: center;
    padding: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar-header h2 {
    margin-top: 8px;
    font-size: 1.2rem;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #e2e8f0;
    padding: 12px 18px;
    text-decoration: none;
    transition: background 0.2s;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: var(--primary-light);
    color: #fff;
}

.container {
    flex: 1;
    padding: 25px;
    overflow-y: auto;
}

h1 {
    margin-top: 0;
    font-size: 1.8rem;
    color: var(--primary);
}

.filters form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.filters select,
.filters input {
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
}

.filters button,
.filters a {
    padding: 8px 12px;
    border: none;
    background: var(--primary);
    color: white;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
}

.filters a {
    background: var(--danger);
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

table th, table td {
    padding: 10px 12px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

table th {
    background: var(--primary);
    color: white;
}

.badge-completed { background: var(--success); color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
.badge-in-progress { background: var(--warning); color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
.badge-pending { background: #94a3b8; color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 11px; }

.stage-progress { display: flex; gap: 3px; }
.stage-badge { padding: 2px 6px; border-radius: 4px; font-size: 10px; }
.stage-badge.completed { background: #d1fae5; color: #065f46; }
.stage-badge.current { background: #fef3c7; color: #92400e; }
.stage-badge.pending { background: #f1f5f9; color: #475569; }

.pagination-footer {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin: 20px 0;
    font-family: 'Segoe UI', sans-serif;
    font-size: 16px;
}

.pagination-btn {
    padding: 8px 16px;
    background-color: var(--accent);
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    transition: background 0.3s, transform 0.2s;
}

.pagination-btn:hover {
    background-color: #0284c7;
    transform: scale(1.05);
}

.pagination-info {
    font-weight: bold;
    color: #2f3542;
}

button.view-btn {
    background: var(--accent);
    border: none;
    color: white;
    padding: 6px 10px;
    border-radius: 6px;
    cursor: pointer;
}
button.view-btn:hover { background: #0ea5e9; }
</style>
</head>

<body>
<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-chart-line fa-2x"></i>
        <h2>Manager Dashboard</h2>
    </div>
    <div class="sidebar-menu">
        <a href="demo.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="assign_work.php"><i class="fas fa-tasks"></i> Assign Work</a>
        <a href="new_orders.php"><i class="fas fa-plus-circle"></i> New Orders</a>
        <a href="order_history.php" class="active"><i class="fas fa-history"></i> Order History</a>
        <a href="notification.php"><i class="fas fa-bell"></i> Notifications</a>
        <a href="team.php"><i class="fas fa-users"></i> Team</a>
        <a href="profile.php"><i class="fas fa-user-cog"></i> Profile</a>
        <a href="manager_logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<!-- Main Content -->
<div class="container">
    <h1><i class="fas fa-history"></i> Order History</h1>

    <div class="filters">
        <form method="GET">
            <select name="status">
                <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="in_progress" <?= $filter_status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
            </select>

            <select name="stage">
                <option value="all" <?= $filter_stage === 'all' ? 'selected' : '' ?>>All Stages</option>
                <?php foreach ($workflow_stages as $stage): ?>
                    <option value="<?= $stage ?>" <?= $filter_stage === $stage ? 'selected' : '' ?>><?= $stage ?></option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search_term) ?>">
            <button type="submit"><i class="fas fa-filter"></i> Filter</button>
            <a href="order_history.php"><i class="fas fa-undo"></i> Reset</a>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Order No</th>
                <th>Customer</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Amount</th>
                <th>Stage</th>
                <th>Status</th>
                <th>Assigned</th>
                <th>Progress</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $order): 
                $completedStages = json_decode($order['completed_stages'] ?? '[]', true);
                $currentStage = $order['current_stage'];
                $status_class = 'badge-pending';
                $status_text = ucfirst($order['workflow_status']);
                if ($order['workflow_status'] === 'Completed') $status_class = 'badge-completed';
                elseif ($order['workflow_status'] === 'Progress') $status_class = 'badge-in-progress';
            ?>
            <tr>
                <td><?= htmlspecialchars($order['order_number']) ?></td>
                <td><?= htmlspecialchars($order['customer_first_name']) ?><br><small><?= htmlspecialchars($order['customer_email']) ?></small></td>
                <td><?= htmlspecialchars($order['product_name']) ?></td>
                <td><?= htmlspecialchars($order['product_quantity']) ?></td>
                <td>₹<?= number_format($order['total_price'], 2) ?></td>
                <td><?= htmlspecialchars($currentStage) ?></td>
                <td><span class="<?= $status_class ?>"><?= $status_text ?></span></td>
                <td><?= htmlspecialchars($order['assigned_member'] ?? 'Not Assigned') ?><br><small><?= htmlspecialchars($order['team'] ?? '') ?></small></td>
                <td>
                    <div class="stage-progress">
                        <?php foreach ($workflow_stages as $stage):
                            $isCompleted = in_array($stage, $completedStages);
                            $isCurrent = $stage === $currentStage && $order['workflow_status'] === 'Progress';
                            $class = $isCompleted ? 'completed' : ($isCurrent ? 'current' : 'pending'); ?>
                            <span class="stage-badge <?= $class ?>"><?= substr($stage, 0, 1) ?></span>
                        <?php endforeach; ?>
                    </div>
                </td>
                <td><button class="view-btn" onclick="viewOrderDetails('<?= $order['order_number'] ?>')"><i class="fas fa-eye"></i> View</button></td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="10" style="text-align:center;">No orders found</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <div class="pagination-footer">
        <?php if ($page > 1): ?>
            <a class="pagination-btn" href="?status=<?= urlencode($filter_status) ?>&stage=<?= urlencode($filter_stage) ?>&search=<?= urlencode($search_term) ?>&page=<?= $page-1 ?>">Prev</a>
        <?php endif; ?>

        <span class="pagination-info">Page <?= $page ?> of <?= $total_pages ?></span>

        <?php if ($page < $total_pages): ?>
            <a class="pagination-btn" href="?status=<?= urlencode($filter_status) ?>&stage=<?= urlencode($filter_stage) ?>&search=<?= urlencode($search_term) ?>&page=<?= $page+1 ?>">Next</a>
        <?php endif; ?>
    </div>
</div>

<script>
function viewOrderDetails(orderNumber) {
    window.location.href = 'order_details.php?order_number=' + orderNumber;
}
</script>
</body>
</html>
