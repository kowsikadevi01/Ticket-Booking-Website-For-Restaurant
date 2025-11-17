<?php
session_start();
require 'db_config.php'; // your PDO connection

if (!isset($_SESSION['member_id'])) {
    header("Location: staff_login.php");
    exit;
}

$member_id = $_SESSION['member_id'];

// fetch staff email
$stmt = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$stmt->execute([$member_id]);
$user_email = $stmt->fetchColumn();

// fetch progress orders
$sql = "SELECT * FROM assign_work WHERE assignee_email = ? AND status='Progress'";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_email]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatCustomization($jsonCustom) {
    if (empty($jsonCustom)) return "No customizations";

    $data = json_decode($jsonCustom, true);
    if (!$data || !is_array($data)) {
        return nl2br(htmlspecialchars($jsonCustom)); 
    }

    $output = '<div class="customization-box" style="border:1px solid #ddd; padding:8px; margin:6px 0; border-radius:6px;">';

    foreach ($data as $item) {  
        $name = htmlspecialchars($item['name'] ?? '');
        $value = $item['value'] ?? '';

        if (in_array(strtolower($name), [
            '_has_gpo', 
            '_gpo_product_group', 
            '_gpo_parent_product_group', 
            '_gpo_field_name'
        ])) {
            continue;
        }

        if (preg_match('/^https?:\/\/.*\.(jpg|jpeg|png|gif|pdf|txt|docx?)$/i', $value)) {
            $output .= "<div style='margin-bottom:6px; padding:6px; border-radius:4px; background:#fff7e6; border-left:4px solid #ff9800;'>
                            <strong>{$name}</strong><br>
                            <a href=\"" . htmlspecialchars($value) . "\" target=\"_blank\" style='color:#d35400; font-weight:bold;'>📷 View Pic</a> 
                            | <a href=\"download.php?file=" . urlencode($value) . "\" style='color:#0073e6; font-weight:bold;'>⬇ Download</a>
                        </div>";
        } else {
            $output .= "<div style='margin-bottom:6px;'>
                            <strong>{$name}</strong><br>
                            <span style='color:#444;'>" . htmlspecialchars($value) . "</span>
                        </div>";
        }
    }

    $output .= '</div>';
    return $output;
}

function formatAddress($jsonAddress) {
    if (empty($jsonAddress)) return "N/A";
    $data = json_decode($jsonAddress, true);
    if (!$data) {
        return nl2br(htmlspecialchars($jsonAddress));
    }

    $lines = [];
    if (!empty($data['first_name']) || !empty($data['last_name'])) {
        $lines[] = trim(($data['first_name'] ?? '') . " " . ($data['last_name'] ?? ''));
    }
    if (!empty($data['address1'])) $lines[] = $data['address1'];
    if (!empty($data['address2'])) $lines[] = $data['address2'];

    $cityLine = [];
    if (!empty($data['city'])) $cityLine[] = $data['city'];
    if (!empty($data['province_code'])) $cityLine[] = $data['province_code'];
    if (!empty($data['zip'])) $cityLine[] = $data['zip'];
    if (!empty($cityLine)) $lines[] = implode(", ", $cityLine);

    if (!empty($data['country_code'])) $lines[] = $data['country_code'];
    if (!empty($data['phone'])) $lines[] = "Phone: " . $data['phone'];

    return implode("<br>", $lines);
}

// Count orders by timer status for bulk actions
$orders_without_timer = 0;
$orders_with_running_timer = 0;

foreach ($orders as $row) {
    if (empty($row['start_time'])) {
        $orders_without_timer++;
    } elseif (!empty($row['start_time']) && empty($row['end_time'])) {
        $orders_with_running_timer++;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Ongoing Work</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-purple-50">

<div class="flex">
  <!-- Sidebar -->
  <div class="w-64 h-screen bg-white shadow-lg flex flex-col">
    <div class="p-6 text-center border-b">
      <h1 class="text-xl font-bold text-purple-600">Staff Panel</h1>
      <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($user_email) ?></p>
    </div>
<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="flex-1 p-4 space-y-2">
  <a href="home.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'home.php' ? 'bg-purple-600 text-white' : '' ?>">🏠 Home</a>
  <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'assigned.php' ? 'bg-purple-600 text-white' : '' ?>">📌 Assigned Work</a>
  <a href="ongoing.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'ongoing.php' ? 'bg-purple-600 text-white' : '' ?>">⚡ Ongoing Work</a>
  <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'completed.php' ? 'bg-purple-600 text-white' : '' ?>">✅ Completed Work</a>
  <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'profile.php' ? 'bg-purple-600 text-white' : '' ?>">👤 Profile</a>
  <a href="notisfy.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100 <?= $current_page == 'notisfy.php' ? 'bg-purple-600 text-white' : '' ?>">🔔 Notifications</a>
</nav>
<div class="p-4 border-t">
      <a href="/saas/logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-2xl font-bold mb-6 text-purple-700">⚡ Ongoing Work</h2>
    
<!-- Bulk Actions Section -->
<div class="mb-4 flex flex-wrap gap-2 items-center">
  <label for="bulkPrinter" class="text-gray-700 font-semibold">Printer:</label>
  <select id="bulkPrinter" class="border rounded px-2 py-1">
    <option value="thermal">Thermal</option>
    <option value="inkjet">Inkjet</option>
    <option value="laser">Laser</option>
  </select>

  <button type="button" onclick="bulkComplete()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 flex items-center gap-2">
    <span>✅</span> Complete Selected
  </button>

  <button type="button" onclick="bulkPrint()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center gap-2">
    <span>🖨</span> Bulk Print
  </button>
  <button type="button" onclick="bulkInvoice()" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 flex items-center gap-2">
    <span>💳</span> Bulk Invoice
  </button>
  <button type="button" onclick="bulkDownload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 flex items-center gap-2">
    <span>📥</span> Bulk Invoice Download
  </button>

  <span id="selectedCount" class="ml-auto px-3 py-2 bg-gray-200 rounded-lg text-gray-700 font-semibold">Selected: 0</span>
</div>

<div class="bg-white shadow-md rounded-lg overflow-hidden">
  <table class="w-full border-collapse">
    <thead class="bg-purple-600 text-white">
      <tr>
        <th class="py-3 px-4 text-left w-12"><input type="checkbox" id="selectAll" class="w-4 h-4"></th>
        <th class="py-3 px-4 text-left">ID</th>
        <th class="py-3 px-4 text-left">Order</th>
        <th class="py-3 px-4 text-left">Product</th>
        <th class="py-3 px-4 text-left">Status</th>
        <th class="py-3 px-4 text-left">Printer</th>
        <th class="py-3 px-4 text-left">Action</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($orders)): ?>
      <tr>
        <td colspan="8" class="py-8 text-center text-gray-500">No ongoing orders found.</td>
      </tr>
    <?php else: ?>
      <?php foreach($orders as $row): 
        $has_timer_started = !empty($row['start_time']);
        $is_timer_running = $has_timer_started && empty($row['end_time']);
        $is_timer_stopped = $has_timer_started && !empty($row['end_time']);
      ?>
      <tr class="border-b hover:bg-purple-50">
        <td class="py-2 px-4"><input type="checkbox" name="order_ids[]" value="<?= $row['id'] ?>" class="order-checkbox w-4 h-4" data-timer-status="<?= $is_timer_running ? 'running' : ($has_timer_started ? 'stopped' : 'not-started') ?>"></td>
        <td class="py-2 px-4 toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= $row['id'] ?></td>
        <td class="py-2 px-4 toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')"><?= $row['order_number'] ?></td>
        <td class="py-2 px-4 toggle-btn" onclick="toggleDetails('details-<?= $row['id'] ?>')">
        <?php 
          $combined_text = $row['product_name'] . ' ' . ($row['customization'] ?? '');
          if (stripos($combined_text, 'gift message') !== false || stripos($combined_text, 'gift wrap') !== false || stripos($combined_text, 'gift pack') !== false): ?>
            <span style="background:#fff7e6; color:#d35400; font-weight:bold; padding:2px 6px; border-radius:4px;">🎁 <?= htmlspecialchars($row['product_name']) ?></span>
          <?php else: ?>
            <?= htmlspecialchars($row['product_name']) ?>
          <?php endif; ?>
        </td>
        <td class="py-2 px-4"><span class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700"><?= $row['status'] ?></span></td>
        <td class="py-2 px-4">
          <select class="printer-select border rounded px-2 py-1" data-order="<?= $row['order_number'] ?>">
            <option value="thermal">Thermal</option>
            <option value="inkjet">Inkjet</option>
            <option value="laser">Laser</option>
          </select>
        </td>
        <td class="py-2 px-4 space-x-2">
          <button onclick="completeOrder(<?= $row['id'] ?>)" class="bg-purple-500 text-white px-3 py-1 rounded-lg hover:bg-purple-600">✅ Complete</button>
          <button class="bg-green-500 text-white px-3 py-1 rounded-lg hover:bg-green-600 print-btn" data-order="<?= $row['order_number'] ?>">🖨 Print</button>
          <button class="bg-blue-500 text-white px-3 py-1 rounded-lg hover:bg-blue-600 invoice-btn" data-order="<?= $row['order_number'] ?>">💳 Invoice</button>
          <button class="bg-indigo-500 text-white px-3 py-1 rounded-lg hover:bg-indigo-600 download-btn" data-order="<?= $row['order_number'] ?>">📥 Invoice Download</button>
        </td>
      </tr>

      <!-- DETAILS ROW -->
      <tr id="details-<?= $row['id'] ?>" class="order-details-row" style="display:none; background:#f9f9ff;">
        <td colspan="8" class="p-4">
          <div class="space-y-3">
            <div class="bg-gray-50 p-3 rounded">
              <h3 class="font-semibold text-purple-600 mb-2">👤 Customer</h3>
              <p><strong>Name:</strong> <?= htmlspecialchars($row['customer_first_name'] ?? '') ?></p>
              <p><strong>Email:</strong> <?= htmlspecialchars($row['customer_email'] ?? '') ?></p>
              <p><strong>Phone:</strong> <?= htmlspecialchars($row['phone_number'] ?? '') ?></p>
              <p><strong>Billing Address:</strong> <?= nl2br(formatAddress($row['billing_address'] ?? '')) ?></p>
              <p><strong>Shipping Address:</strong> <?= nl2br(formatAddress($row['shipping_address'] ?? '')) ?></p>
            </div>  

            <div class="bg-gray-50 p-3 rounded">
              <h3 class="font-semibold text-purple-600 mb-2">📦 Product</h3>
              <p><strong>Product:</strong> <?= htmlspecialchars($row['product_name'] ?? '') ?></p>
              <p><strong>Product ID:</strong> <?= htmlspecialchars($row['product_id'] ?? '') ?></p>
              <p><strong>Variant ID:</strong> <?= htmlspecialchars($row['variant_id'] ?? '') ?></p>
              <p><strong>Quantity:</strong> <?= htmlspecialchars($row['product_quantity'] ?? 0) ?></p>
              <p><strong>Price:</strong> ₹<?= htmlspecialchars($row['product_price'] ?? '0.00') ?></p>
              <p><strong>Shipping:</strong> ₹<?= htmlspecialchars($row['shipping_price'] ?? '0.00') ?></p>
              <p><strong>Total:</strong> ₹<?= htmlspecialchars($row['total_price'] ?? '0.00') ?></p>
            </div>

            <?php if (!empty($row['customization'])): ?>
            <div class="bg-gray-50 p-3 rounded">
              <h3 class="font-semibold text-purple-600 mb-2">🎨 Customization</h3>
              <?= formatCustomization($row['customization']) ?>
            </div>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
// Auto-refresh every 15 seconds
setInterval(() => location.reload(), 15000);

// Update selected count
function updateSelectedCount() {
    const selected = document.querySelectorAll('.order-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = `Selected: ${selected}`;
}

// Select All functionality
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.order-checkbox').forEach(cb => cb.checked = this.checked);
    updateSelectedCount();
});

document.querySelectorAll('.order-checkbox').forEach(cb => cb.addEventListener('change', updateSelectedCount));

// SINGLE ORDER ACTION
function completeOrder(orderId) {
    fetch("update_order_status.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "order_id=" + orderId + "&status=Completed"
    }).finally(() => location.reload());
}

// BULK ACTIONS
function bulkComplete() {
    const ids = Array.from(document.querySelectorAll('.order-checkbox:checked')).map(cb => cb.value);
    if (!ids.length) return;
    fetch("update_order_status.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "order_ids=" + ids.join(',') + "&status=Completed"
    }).finally(() => location.reload());
}

function bulkDownload() {
    const orders = Array.from(document.querySelectorAll('.order-checkbox:checked'))
        .map(cb => cb.closest('tr').querySelector('td:nth-child(3)').textContent.trim());
    if (!orders.length) return;
    const printerType = document.getElementById('bulkPrinter').value;
    window.open('download.php?orders=' + orders.join(',') + '&printer=' + printerType, '_blank');
}

function bulkPrint() {
    const orders = Array.from(document.querySelectorAll('.order-checkbox:checked'))
        .map(cb => cb.closest('tr').querySelector('td:nth-child(3)').textContent.trim());
    if (!orders.length) return;
    const printerType = document.getElementById('bulkPrinter').value;
    window.open('print_slip.php?orders=' + orders.join(',') + '&printer=' + printerType, '_blank');
}

function bulkInvoice() {
    const orders = Array.from(document.querySelectorAll('.order-checkbox:checked'))
        .map(cb => cb.closest('tr').querySelector('td:nth-child(3)').textContent.trim());
    if (!orders.length) return;
    const printerType = document.getElementById('bulkPrinter').value;
    window.open('invoice.php?orders=' + orders.join(',') + '&printer=' + printerType, '_blank');
}

// Individual buttons
document.querySelectorAll('.print-btn').forEach(btn => btn.addEventListener('click', function() {
    const orderNumber = this.getAttribute('data-order');
    const printerType = this.closest('tr').querySelector('.printer-select').value;
    window.open('print_slip.php?order_number=' + orderNumber + '&printer=' + printerType, '_blank');
}));

document.querySelectorAll('.invoice-btn').forEach(btn => btn.addEventListener('click', function() {
    const orderNumber = this.getAttribute('data-order');
    const printerType = this.closest('tr').querySelector('.printer-select').value;
    window.open('invoice.php?order_number=' + orderNumber + '&printer=' + printerType, '_blank');
}));

document.querySelectorAll('.download-btn').forEach(btn => btn.addEventListener('click', function() {
    const orderNumber = this.getAttribute('data-order');
    const printerType = this.closest('tr').querySelector('.printer-select').value;
    window.open('download.php?order_number=' + orderNumber + '&printer=' + printerType, '_blank');
}));

// Toggle details
function toggleDetails(rowId) {
    const el = document.getElementById(rowId);
    el.style.display = (el.style.display === 'table-row') ? 'none' : 'table-row';
}

// Initialize
updateSelectedCount();
</script>
</body>
</html>
