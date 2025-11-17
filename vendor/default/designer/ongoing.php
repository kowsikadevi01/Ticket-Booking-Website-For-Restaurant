<?php
session_start();
require 'db_config.php';

if (!isset($_SESSION['member_id'])) { 
    header("Location: staff_login.php"); 
    exit; 
}

$member_id = $_SESSION['member_id'];

// fetch staff email
$email = $pdo->prepare("SELECT email FROM staff_users WHERE id = ?");
$email->execute([$member_id]);
$user_email = $email->fetchColumn();

// ---------------- Pagination ----------------
$limit = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// count total progress orders
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM assign_work WHERE assignee_email = ? AND status = 'Progress'");
$countStmt->execute([$user_email]);
$total_rows = $countStmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// fetch progress orders with pagination
$sql = "SELECT * FROM assign_work WHERE assignee_email = ? AND status = 'Progress' ORDER BY assigned_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_email]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ---------------- Helpers ----------------
function formatCustomization($jsonCustom) {
    if (empty($jsonCustom)) return "No customizations";
    $data = json_decode($jsonCustom, true);
    if (!$data || !is_array($data)) return nl2br(htmlspecialchars($jsonCustom));

    $output = '<div class="space-y-2">';
    foreach ($data as $item) {
        $name = htmlspecialchars($item['name'] ?? '');
        $value = $item['value'] ?? '';
        if (in_array(strtolower($name), ['_has_gpo','_gpo_product_group','_gpo_parent_product_group','_gpo_field_name'])) continue;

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
    <nav class="flex-1 p-4 space-y-2">
      <a href="home.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">🏠 Home</a>
      <a href="assigned.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">📌 Assigned Work</a>
      <a href="ongoing.php" class="block px-4 py-2 rounded-lg bg-purple-600 text-white">⚡ Ongoing Work</a>
      <a href="completed.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">✅ Completed Work</a>
      <a href="profile.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">👤 Profile</a>
      <a href="notify.php" class="block px-4 py-2 rounded-lg hover:bg-purple-100">🔔 Notifications</a>
    </nav>
    <div class="p-4 border-t">
      <a href="logout.php" class="block w-full text-center bg-red-500 text-white py-2 rounded-lg hover:bg-red-600">Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-8">
    <h2 class="text-2xl font-bold mb-6 text-purple-700">⚡ Ongoing Work</h2>

    <div class="bg-white shadow-md rounded-lg overflow-x-auto">
      <table class="w-full border-collapse">
        <thead class="bg-purple-600 text-white">
          <tr>
            <th class="py-3 px-4 text-left">ID</th>
            <th class="py-3 px-4 text-left">Order Number</th>
            <th class="py-3 px-4 text-left">Customer</th>
            <th class="py-3 px-4 text-left">Product</th>
            <th class="py-3 px-4 text-left">Quantity</th>
            <th class="py-3 px-4 text-left">Status</th>
            <th class="py-3 px-4 text-left">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($orders as $row): ?>
          <tr class="border-b hover:bg-purple-50">
            <td class="py-2 px-4"><?= $row['id'] ?></td>
            <td class="py-2 px-4"><?= $row['order_number'] ?></td>
            <td class="py-2 px-4"><?= $row['customer_first_name'] ?></td>
            <td class="py-2 px-4"><?= $row['product_name'] ?></td>
            <td class="py-2 px-4"><?= $row['total_quantity'] ?></td>
            <td class="py-2 px-4">
              <span class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700"><?= $row['status'] ?></span>
            </td>
            <td class="py-2 px-4">
              <button onclick="updateStatus(<?= $row['id'] ?>,'Completed')" class="bg-purple-500 text-white px-4 py-1 rounded-lg hover:bg-purple-600">✅ Complete</button>
            </td>
          </tr>

          <tr>
            <td colspan="7" class="p-2">
              <!-- Customization Button -->
              <button onclick="toggleCustom(<?= $row['id'] ?>)" class="bg-indigo-500 text-white px-3 py-1 rounded-lg hover:bg-indigo-600 mb-1">🎨 Customization</button>
              
              <!-- Upload Button -->
              <button onclick="toggleUpload(<?= $row['id'] ?>)" class="bg-green-600 text-white px-3 py-1 rounded-lg hover:bg-green-700 mb-1">📤 Upload Design</button>

              <!-- Customization Section -->
              <div id="custom-<?= $row['id'] ?>" class="hidden mt-2 p-3 bg-gray-50 rounded border">
                <?= formatCustomization($row['customization'] ?? '') ?>
              </div>

              <!-- Upload Section -->
              <div id="upload-<?= $row['id'] ?>" class="hidden mt-2 p-3 bg-green-50 rounded border">
                <form action="upload_design.php" method="POST" enctype="multipart/form-data">
                  <input type="hidden" name="order_id" value="<?= $row['id'] ?>">

                  <label class="block mb-1 font-semibold">Upload Design File:</label>
                  <input type="file" name="design_file" class="mb-2 block border rounded p-1">

                  <label class="block mb-1 font-semibold">or Paste Google Drive Link:</label>
                  <input type="url" name="drive_link" placeholder="https://drive.google.com/..." class="w-full border rounded p-1 mb-2">

                  <button type="submit" class="bg-green-700 text-white px-4 py-1 rounded-lg hover:bg-green-800">🚀 Submit</button>
                </form>

                <?php if(!empty($row['design_link'])): ?>
                  <div class="mt-2 text-sm text-blue-600">
                    ✅ Uploaded: <a href="<?= htmlspecialchars($row['design_link']) ?>" target="_blank" class="underline">View File</a>
                  </div>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function updateStatus(id,status){
  if(!confirm("Change to "+status+"?")) return;
  fetch("update_order_status.php", {
    method:"POST",
    headers:{"Content-Type":"application/x-www-form-urlencoded"},
    body:`order_id=${id}&status=${status}`
  }).then(r=>r.text()).then(d=>{
    alert(d);
    location.reload();
  })
}

function toggleCustom(id){
  document.getElementById("custom-"+id).classList.toggle("hidden");
}

function toggleUpload(id){
  document.getElementById("upload-"+id).classList.toggle("hidden");
}
</script>

</body>
</html>
