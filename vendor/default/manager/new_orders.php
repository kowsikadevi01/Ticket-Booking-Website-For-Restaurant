<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// -------------------- DB CONNECTION --------------------
$host = "localhost";
$db   = "hotelpavieshpark_modern";
$user = "hotelpavieshpark_gifts";
$pass = "Developer@2025";

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// -------------------- FILTER & SEARCH --------------------
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// -------------------- PAGINATION SETUP --------------------
$limit = 12;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build WHERE conditions
$where = [];
$params = [];

if($status_filter) {
    $where[] = "status = :status";
    $params[':status'] = $status_filter;
}
if($search) {
    $where[] = "(order_number LIKE :search OR customer_first_name LIKE :search OR customer_last_name LIKE :search)";
    $params[':search'] = "%$search%";
}

$where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

// Get total orders for pagination
$totalStmt = $pdo->prepare("SELECT COUNT(DISTINCT order_number) as total_orders FROM custom_orders $where_sql");
$totalStmt->execute($params);
$total_orders = $totalStmt->fetchColumn();
$total_pages = ceil($total_orders / $limit);

// Fetch paginated orders with full details
$sql = "
    SELECT 
        order_number,
        CONCAT(customer_first_name, ' ', customer_last_name) AS customer_name,
        customer_email,
        phone_number,
        billing_address,
        shipping_address,
        total_price,
        shipping_price,
        status,
        created_at,
        GROUP_CONCAT(
            CONCAT(
                product_name, '||', product_quantity, '||', product_price, '||', customization
            ) SEPARATOR ';;'
        ) AS products_json
    FROM custom_orders
    $where_sql
    GROUP BY order_number, customer_name, customer_email, phone_number, billing_address, shipping_address, total_price, shipping_price, status, created_at
    ORDER BY created_at DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
foreach($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Dashboard - New Orders</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { margin:0; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f4f6f9; color:#111827; }
.dashboard-container { display:flex; height:100vh; }

/* Sidebar */
.sidebar { width:280px; background:#1e293b; color:#fff; display:flex; flex-direction:column; }
.sidebar-header { padding:25px 20px; text-align:center; border-bottom:1px solid rgba(255,255,255,0.1); }
.sidebar-header h2 { font-size:22px; margin-top:10px; }
.sidebar-menu { flex:1; display:flex; flex-direction:column; }
.menu-item { padding:18px 24px; color:#cbd5e1; text-decoration:none; display:flex; align-items:center; transition: background 0.2s; font-size:16px; }
.menu-item i { margin-right:12px; font-size:18px; }
.menu-item:hover, .menu-item.active { background:#334155; color:#fff; }

/* Main content */
.main-content { flex:1; padding:32px; overflow-y:auto; }
h2 { margin-bottom:25px; font-size:28px; color:#111827; }

/* Table */
table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 3px 12px rgba(0,0,0,0.12); font-size:16px; }
th, td { padding:16px 18px; border-bottom:1px solid #e5e7eb; text-align:left; vertical-align:top; }
th { background:#f9fafb; font-weight:700; color:#374151; }
tr:nth-child(even) td { background:#f9fafb; }
tr:hover td { background:#f1f5f9; }

/* Clickable row */
.clickable-row { cursor:pointer; transition: background 0.2s; }
.clickable-row:hover { background:#e0f2fe; }

/* Details row */
.details-row td { background:#f9fafb; padding:20px; font-size:16px; line-height:1.6; }
.details-section {
    margin-bottom:18px;
    padding:12px 16px;
    background:#ffffff;
    border:1px solid #e2e8f0;
    border-radius:8px;
    box-shadow:0 2px 6px rgba(0,0,0,0.05);
}
.details-section strong { font-size:17px; color:#1f2937; }

.pagination-footer {
    display: flex;
    justify-content: center; /* centers the pagination */
    align-items: center;
    gap: 15px; /* space between buttons */
    margin: 20px 0;
    font-family: 'Segoe UI', sans-serif;
    font-size: 16px;
}

.pagination-btn {
    padding: 8px 16px;
    background-color: #00bfff ;
    color: #fff;
    text-decoration: none;
    border-radius: 5px;
    transition: background 0.3s, transform 0.2s;
}

.pagination-btn:hover {
    background-color: #57606f;
    transform: scale(1.05);
}

.pagination-info {
    font-weight: bold;
    color: #2f3542;
}

</style>
</head>
<body>

<div class="dashboard-container">
  <!-- Sidebar -->
  <div class="sidebar">
 <div class="sidebar-header">
      <i class="fas fa-chart-line fa-2x"></i><h2>Manager Panel</h2>
    </div>
    <div class="sidebar-menu">
      <a href="demo.php" class="menu-item"><i class="fas fa-home"></i> Dashboard</a>
      <a href="assign_work.php" class="menu-item"><i class="fas fa-tasks"></i> Assign Work</a>
      <a href="new_orders.php" class="menu-item active"><i class="fas fa-plus-circle"></i> New Orders</a>
      <a href="order_history.php" class="menu-item"><i class="fas fa-history"></i> Order Status</a>
      <a href="notification.php" class="menu-item"><i class="fas fa-bell"></i> Notifications</a>
      <a href="team.php" class="menu-item"><i class="fas fa-users"></i> Team</a>
      <a href="profile.php" class="menu-item"><i class="fas fa-user-cog"></i> Profile</a>
      <a href="manager_logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main-content">
    <h2>New Orders</h2>

    <div class="pb-28">
        <table>
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Quantity</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php if($orders): ?>
                    <?php foreach($orders as $index => $row): ?>
                        <?php 
                            $total_quantity = 0;
                            $prods = [];
                            if(!empty($row['products_json'])){
                                $prods = explode(';;', $row['products_json']);
                                foreach($prods as $p){
                                    $parts = explode('||', $p);
                                    $total_quantity += $parts[1] ?? 0;
                                }
                            }
                        ?>
                        <tr class="clickable-row" data-index="<?= $index ?>">
                            <td><?= htmlspecialchars($row['order_number'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['customer_name'] ?? '') ?></td>
                            <td><?= htmlspecialchars($row['total_price'] ?? '') ?></td>
                            <td><?= $total_quantity ?></td>
                            <td><?= htmlspecialchars($row['created_at'] ?? '') ?></td>
                        </tr>

                        <!-- Details row -->
                        <tr class="details-row" id="details-<?= $index ?>" style="display:none;">
                            <td colspan="5">

                                <div class="details-section">
                                    <strong>Customer Info:</strong><br>
                                    Name: <?= htmlspecialchars($row['customer_name'] ?? '') ?><br>
                                    Email: <?= htmlspecialchars($row['customer_email'] ?? '') ?><br>
                                    Phone: <?= htmlspecialchars($row['phone_number'] ?? '') ?>
                                </div>

                                <div class="details-section">
                                    <strong>Billing Address:</strong><br>
                                    <?php
                                    $billing = !empty($row['billing_address']) ? json_decode($row['billing_address'], true) : [];
                                    if($billing):
                                        echo htmlspecialchars(($billing['first_name'] ?? '') . ' ' . ($billing['last_name'] ?? ''))."<br>";
                                        echo htmlspecialchars($billing['address1'] ?? '');
                                        if(!empty($billing['address2'])) echo ", ".htmlspecialchars($billing['address2']);
                                        echo "<br>";
                                        echo "City: ".htmlspecialchars($billing['city'] ?? '')."<br>";
                                        echo "State: ".htmlspecialchars($billing['province'] ?? '')."<br>";
                                        echo "ZIP: ".htmlspecialchars($billing['zip'] ?? '')."<br>";
                                        echo "Country: ".htmlspecialchars($billing['country'] ?? '')."<br>";
                                        echo "Phone: ".htmlspecialchars($billing['phone'] ?? '')."<br>";
                                    endif;
                                    ?>
                                </div>

                                <div class="details-section">
                                    <strong>Shipping Address:</strong><br>
                                    <?php
                                    $shipping = !empty($row['shipping_address']) ? json_decode($row['shipping_address'], true) : [];
                                    if($shipping):
                                        echo htmlspecialchars(($shipping['first_name'] ?? '') . ' ' . ($shipping['last_name'] ?? ''))."<br>";
                                        echo htmlspecialchars($shipping['address1'] ?? '');
                                        if(!empty($shipping['address2'])) echo ", ".htmlspecialchars($shipping['address2']);
                                        echo "<br>";
                                        echo "City: ".htmlspecialchars($shipping['city'] ?? '')."<br>";
                                        echo "State: ".htmlspecialchars($shipping['province'] ?? '')."<br>";
                                        echo "ZIP: ".htmlspecialchars($shipping['zip'] ?? '')."<br>";
                                        echo "Country: ".htmlspecialchars($shipping['country'] ?? '')."<br>";
                                        echo "Phone: ".htmlspecialchars($shipping['phone'] ?? '')."<br>";
                                    endif;
                                    ?>
                                </div>

                                <div class="details-section">
                                    <strong>Products:</strong><br>
                                    <?php
                                    if($prods){
                                        foreach($prods as $p){
                                            $parts = explode('||', $p);
                                            $name = $parts[0] ?? '';
                                            $qty = $parts[1] ?? 0;
                                            $price = $parts[2] ?? 0;
                                            $custom_json = $parts[3] ?? '';

                                            echo htmlspecialchars("$name - $qty x $price = " . ($qty * $price)) . "<br>";

                                            if(!empty($custom_json)){
                                                $customs = json_decode($custom_json, true);
                                                if($customs && is_array($customs)){
                                                    foreach($customs as $c){
                                                        $key = $c['name'] ?? '';
                                                        $val = $c['value'] ?? '';
                                                        echo "&nbsp;&nbsp;• " . htmlspecialchars("$key: $val") . "<br>";
                                                    }
                                                }
                                            }
                                        }
                                    } else { echo "No products found.<br>"; }
                                    ?>
                                </div>

                                <div class="details-section">
                                    <strong>Total Price:</strong> <?= htmlspecialchars($row['total_price'] ?? '') ?><br>
                                    <strong>Shipping Price:</strong> <?= htmlspecialchars($row['shipping_price'] ?? '') ?><br>
                                    <strong>Status:</strong> <?= htmlspecialchars($row['status'] ?? '') ?><br>
                                    <strong>Created At:</strong> <?= htmlspecialchars($row['created_at'] ?? '') ?>
                                </div>

                            </td>
                        </tr>

                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center py-8 text-gray-500">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
<div class="pagination-footer">
    <?php if($page>1): ?>
    <a class="pagination-btn" href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page-1 ?>">Prev</a>
    <?php endif; ?>

    <span class="pagination-info">Page <?= $page ?> of <?= $total_pages ?></span>

    <?php if($page<$total_pages): ?>
    <a class="pagination-btn" href="?status=<?= urlencode($status_filter) ?>&search=<?= urlencode($search) ?>&page=<?= $page+1 ?>">Next</a>
    <?php endif; ?>
</div>

  </div>
</div>

<script>
// Make entire row clickable
const rows = document.querySelectorAll('.clickable-row');
rows.forEach(row => {
    row.addEventListener('click', function(){
        const index = this.dataset.index;
        const detailsRow = document.getElementById('details-' + index);
        if(detailsRow.style.display === 'none'){
            detailsRow.style.display = 'table-row';
        } else {
            detailsRow.style.display = 'none';
        }
    });
});
</script>

</body>
</html>
