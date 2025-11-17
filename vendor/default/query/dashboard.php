<?php
session_start();
require '../db_config.php';

// --------------------- SESSION SETUP (DEMO) ---------------------
$_SESSION['staff_id'] = $_SESSION['staff_id'] ?? 1;
$_SESSION['role'] = $_SESSION['role'] ?? 'manager'; // or 'team_member'

// --------------------- SEARCH ---------------------
$search = $_GET['search'] ?? '';
$orders = [];
if ($search != '') {
    $stmt = $pdo->prepare("
        SELECT * FROM assign_work
        WHERE order_number = :s OR phone_number = :s
    ");
    $stmt->execute(['s' => $search]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --------------------- FETCH ALL QUERIES ---------------------
$stmt2 = $pdo->query("
    SELECT q.*, aw.order_number, aw.customer_first_name, su.name AS staff_name
    FROM queries q
    JOIN assign_work aw ON q.assign_work_id = aw.id
    LEFT JOIN staff_users su ON q.assigned_to = su.id
    ORDER BY q.created_at DESC
");
$queries = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CRM Query Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">

<h2 class="mb-4">CRM Query Dashboard</h2>

<!-- Search Form -->
<form method="GET" class="mb-3 d-flex">
  <input type="text" name="search" class="form-control me-2" placeholder="Order Number / Phone" value="<?= htmlspecialchars($search) ?>">
  <button class="btn btn-primary">Search</button>
</form>

<!-- Orders Table -->
<h4>Orders (assign_work)</h4>
<table class="table table-bordered table-sm align-middle">
<thead class="table-light">
<tr>
<th>Order Number</th>
<th>Customer</th>
<th>Phone</th>
<th>Product</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php if(count($orders) > 0): ?>
  <?php foreach($orders as $o): ?>
  <tr>
    <td><?= htmlspecialchars($o['order_number']) ?></td>
    <td><?= htmlspecialchars($o['customer_first_name']) ?></td>
    <td><?= htmlspecialchars($o['phone_number']) ?></td>
    <td><?= htmlspecialchars($o['product_name']) ?></td>
    <td>
      <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createQueryModal"
        data-orderid="<?= $o['id'] ?>" data-altphone="<?= $o['phone_number'] ?>">Create Query</button>
    </td>
  </tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr><td colspan="5" class="text-center text-muted">No orders found</td></tr>
<?php endif; ?>
</tbody>
</table>

<!-- All Queries -->
<h4 class="mt-5">All Queries</h4>
<table class="table table-striped table-bordered table-sm align-middle">
<thead class="table-light">
<tr>
<th>Query Number</th>
<th>Order Number</th>
<th>Customer</th>
<th>Issue Type</th>
<th>Status</th>
<th>Assigned To</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php if(count($queries) > 0): ?>
  <?php foreach($queries as $q): ?>
  <tr>
    <td><?= $q['query_number'] ?></td>
    <td><?= $q['order_number'] ?></td>
    <td><?= $q['customer_first_name'] ?></td>
    <td><?= $q['issue_type'] ?></td>
    <td><?= ucfirst($q['status']) ?></td>
    <td><?= $q['staff_name'] ?? '-' ?></td>
    <td>
      <?php if($_SESSION['role'] == 'manager' && $q['status'] == 'open'): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assignModal"
                data-queryid="<?= $q['id'] ?>">Assign</button>
      <?php elseif($_SESSION['role'] == 'team_member' && $q['status'] == 'assigned' && $q['assigned_to'] == $_SESSION['staff_id']): ?>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#staffActionModal"
                data-queryid="<?= $q['id'] ?>">Action</button>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr><td colspan="7" class="text-center text-muted">No queries found</td></tr>
<?php endif; ?>
</tbody>
</table>

<!-- ===================== Create Query Modal ===================== -->
<div class="modal fade" id="createQueryModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="create_query.php">
        <div class="modal-header"><h5 class="modal-title">Create Query</h5></div>
        <div class="modal-body">
          <input type="hidden" name="order_id" id="modal_order_id">
          <label>Alternate Phone</label>
          <input type="text" name="alt_phone" id="modal_alt_phone" class="form-control mb-3">
          <label>Issue Type</label>
          <input type="text" name="issue_type" class="form-control mb-3" required>
          <label>Description</label>
          <textarea name="description" class="form-control" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Submit</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ===================== Assign Modal ===================== -->
<div class="modal fade" id="assignModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="assign_query.php">
        <div class="modal-header"><h5 class="modal-title">Assign Query</h5></div>
        <div class="modal-body">
          <input type="hidden" name="query_id" id="assign_query_id">
          <label>Select Staff</label>
          <select name="assigned_to" class="form-control" required>
            <?php
            $staff_stmt = $pdo->query("SELECT * FROM staff_users WHERE role='team_member'");
            $staffs = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach($staffs as $s){
                echo "<option value='{$s['id']}'>{$s['name']}</option>";
            }
            ?>
          </select>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Assign</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ===================== Staff Action Modal ===================== -->
<div class="modal fade" id="staffActionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="staff_action.php">
        <div class="modal-header"><h5 class="modal-title">Query Action</h5></div>
        <div class="modal-body">
          <input type="hidden" name="query_id" id="staff_query_id">
          <label>Action</label>
          <select name="action" class="form-control" required>
            <option value="accept">Accept</option>
            <option value="reject">Reject</option>
          </select>
          <br>
          <label>Reason (if reject)</label>
          <textarea name="reason" class="form-control"></textarea>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Submit</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Modal Handlers
var createQueryModal = document.getElementById('createQueryModal');
createQueryModal.addEventListener('show.bs.modal', function(event){
  var button = event.relatedTarget;
  document.getElementById('modal_order_id').value = button.getAttribute('data-orderid');
  document.getElementById('modal_alt_phone').value = button.getAttribute('data-altphone');
});

var assignModal = document.getElementById('assignModal');
assignModal.addEventListener('show.bs.modal', function(event){
  document.getElementById('assign_query_id').value = event.relatedTarget.getAttribute('data-queryid');
});

var staffActionModal = document.getElementById('staffActionModal');
staffActionModal.addEventListener('show.bs.modal', function(event){
  document.getElementById('staff_query_id').value = event.relatedTarget.getAttribute('data-queryid');
});
</script>

</body>
</html>
