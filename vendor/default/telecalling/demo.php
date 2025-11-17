<?php
session_start();
require 'db_config.php'; // this file defines both $pdo (staff DB) and $pdo_orders (orders DB)

// ------------------- AUTH CHECK -------------------
if (!isset($_SESSION['manager_id'])) {
    header("Location: manager_login.php");
    exit;
}

$manager_id = $_SESSION['manager_id'];
$manager_email = $_SESSION['manager_email'] ?? '';

// ------------------- HELPER: SAFE QUERY -------------------
function safeQuery($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Query failed: " . $e->getMessage());
        return [];
    }
}

// ------------------- SEARCH HANDLING -------------------
$search = trim($_GET['search'] ?? '');
$search_sql = '';
$params = [];

if ($search !== '') {
    $search_sql = " AND (order_number LIKE ? OR customer_first_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// ------------------- STATUS GROUPS -------------------
$statuses = ['Assigned', 'Progress', 'Completed'];
$orders_by_status = [];

// ------------------- FETCH ORDERS (SAFE) -------------------
foreach ($statuses as $status) {
    $sql = "SELECT * FROM assign_work WHERE status = ? $search_sql ORDER BY assigned_at DESC";
    $orders_by_status[$status] = safeQuery($pdo_orders, $sql, array_merge([$status], $params));
}

// ------------------- HELPER: FORMAT CUSTOMIZATION -------------------
function formatCustomization($jsonCustom) {
    if (empty($jsonCustom)) return "No customizations";
    $data = json_decode($jsonCustom, true);
    if (!$data || !is_array($data)) return nl2br(htmlspecialchars($jsonCustom));

    $output = '<div class="space-y-2">';
    foreach ($data as $item) {
        $name = htmlspecialchars($item['name'] ?? '');
        $value = $item['value'] ?? '';

        // skip GPO metadata
        if (in_array(strtolower($name), ['_has_gpo', '_gpo_product_group', '_gpo_parent_product_group', '_gpo_field_name'])) continue;

        if (preg_match('/^https?:\/\/.*\.(jpg|jpeg|png|gif|pdf|txt|docx?)$/i', $value)) {
            $output .= "<div class='p-2 rounded bg-yellow-50 border-l-4 border-yellow-400'>
                          <strong>{$name}</strong><br>
                          <a href='" . htmlspecialchars($value) . "' target='_blank' class='text-orange-600 font-semibold'>📷 View Pic</a>
                          | <a href='download.php?file=" . urlencode($value) . "' class='text-blue-600 font-semibold'>⬇ Download</a>
                        </div>";
        } else {
            $output .= "<div><strong>{$name}:</strong> <span class='text-gray-700'>{$value}</span></div>";
        }
    }
    $output .= '</div>';
    return $output;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manager Dashboard - Telecalling</title>
    <meta http-equiv="refresh" content="30">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-purple-50">

<div class="flex">
    <!-- Sidebar -->
    <div class="w-64 h-screen bg-white shadow-lg flex flex-col">
        <div class="p-6 text-center border-b">
            <h1 class="text-xl font-bold text-purple-600">Manager Panel</h1>
            <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($manager_email) ?></p>
        </div>
        <nav class="flex-1 p-4 space-y-2">
            <a href="dashboard.php" class="block px-4 py-2 rounded-lg bg-purple-600 text-white">🏠 Dashboard</a>
            <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">👤 Profile</a>
            <a href="/saas/logout.php" class="block px-4 py-2 rounded-lg hover:bg-red-100 text-red-600">Logout</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="flex-1 p-8">
        <h2 class="text-2xl font-bold mb-6 text-purple-700">📋 Telecalling Orders</h2>

        <!-- Search -->
        <form method="get" class="mb-6 flex gap-2">
            <input type="text" name="search" placeholder="Search Order / Customer"
                   value="<?= htmlspecialchars($search) ?>" class="rounded-lg p-2 border">
            <button type="submit"
                    class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">Search</button>
            <a href="dashboard.php"
               class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">Reset</a>
        </form>

        <!-- Kanban Columns -->
        <div class="flex gap-4">
            <?php foreach ($statuses as $status): ?>
                <div class="flex-1 bg-gray-100 p-4 rounded-lg shadow-inner">
                    <h3 class="text-lg font-semibold mb-4"><?= htmlspecialchars($status) ?></h3>

                    <?php if (!empty($orders_by_status[$status])): ?>
                        <?php foreach ($orders_by_status[$status] as $order): ?>
                            <div class="bg-white shadow rounded-lg p-4 mb-4">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="font-bold">Order #<?= htmlspecialchars($order['order_number']) ?></span>
                                    <span class="text-xs px-2 py-1 rounded-full 
                                        <?= $status == 'Completed' ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700' ?>">
                                        <?= htmlspecialchars($order['status']) ?>
                                    </span>
                                </div>
                                <div class="mb-2">
                                    <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_first_name']) ?></p>
                                    <p><strong>Products:</strong> <?= htmlspecialchars($order['product_name']) ?></p>
                                    <p><strong>Quantity:</strong> <?= htmlspecialchars($order['total_quantity']) ?></p>
                                </div>
                                <div class="flex gap-2 mb-2">
                                    <?php if ($status != 'Completed'): ?>
                                        <?php if (empty($order['start_time'])): ?>
                                            <button onclick="updateStatus(<?= $order['id'] ?>,'StartTimer')"
                                                    class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600">▶ Start</button>
                                        <?php elseif (!empty($order['start_time']) && empty($order['end_time'])): ?>
                                            <button onclick="updateStatus(<?= $order['id'] ?>,'StopTimer')"
                                                    class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">⏸ Stop</button>
                                        <?php endif; ?>
                                        <button onclick="updateStatus(<?= $order['id'] ?>,'Completed')"
                                                class="bg-purple-500 text-white px-3 py-1 rounded hover:bg-purple-600">✅ Complete</button>
                                    <?php endif; ?>
                                </div>
                                <button onclick="toggleCustom(<?= $order['id'] ?>)"
                                        class="bg-indigo-500 text-white px-3 py-1 rounded hover:bg-indigo-600 w-full">🎨 View Details</button>
                                <div id="custom-<?= $order['id'] ?>" class="hidden mt-2 p-3 bg-gray-50 rounded border">
                                    <?= formatCustomization($order['customization'] ?? '') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-gray-500">No orders here.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function updateStatus(id, status) {
    fetch("update_order_status.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: `order_id=${id}&status=${status}`
    }).then(() => location.reload());
}

function toggleCustom(id) {
    document.getElementById("custom-" + id).classList.toggle("hidden");
}
</script>

</body>
</html>
