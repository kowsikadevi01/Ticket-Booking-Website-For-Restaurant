<?php
session_start();

// Redirect if not authenticated
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

// ================== DATABASE CONNECTION ==================
$host = 'localhost';
$dbname = 'hotelpavieshpark_modern';
$username = 'hotelpavieshpark_gifts';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to custom orders DB: " . $e->getMessage());
}

$host2 = 'localhost';
$dbname2 = 'hotelpavieshpark_saas_app';
$username2 = 'hotelpavieshpark_admin';
$password2 = 'Developer@2025';

try {
    $pdo2 = new PDO("mysql:host=$host2;dbname=$dbname2;charset=utf8", $username2, $password2);
    $pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to staff DB: " . $e->getMessage());
}

// ================== AJAX CREATE WORKFLOW ==================
if (isset($_POST['action']) && $_POST['action'] === 'create_workflow') {
    header('Content-Type: application/json');
    try {
        $workflowName = $_POST['workflow_name'];
        $stages = array_map('trim', explode(',', $_POST['stages']));

        // Remove old stages
        $stmt = $pdo2->prepare("DELETE FROM workflow_stages WHERE workflow_name = :name");
        $stmt->execute([':name' => $workflowName]);

        // Insert new stages
        $stmt = $pdo2->prepare("INSERT INTO workflow_stages (workflow_name, stage_number, stage_name) VALUES (:name, :num, :stage)");
        foreach ($stages as $index => $stage) {
            $stmt->execute([':name' => $workflowName, ':num' => $index + 1, ':stage' => $stage]);
        }
        echo json_encode(['status' => 'success', 'message' => 'Workflow created successfully.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ================== LOAD WORKFLOW ==================
$workflowName = 'Default Workflow';
try {
    $stmtWF = $pdo2->prepare("SELECT stage_name FROM workflow_stages WHERE workflow_name = :name ORDER BY stage_number ASC");
    $stmtWF->execute([':name' => $workflowName]);
    $workflow_sequence = $stmtWF->fetchAll(PDO::FETCH_COLUMN);
    if (empty($workflow_sequence)) $workflow_sequence = ['Stage 1', 'Stage 2', 'Stage 3'];
    $workflow_stages = implode(',', $workflow_sequence);
} catch (PDOException $e) {
    die("Workflow load error: " . $e->getMessage());
}

// ================== FETCH STAFF ==================
$stmt = $pdo2->query("SELECT id, name, role AS team FROM staff_users");
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
$teams = [];
foreach ($staff as $s) $teams[$s['team']][] = $s['name'];

// ================== FETCH ORDERS ==================
$stmt = $pdo->query("SELECT DISTINCT order_number, customer_first_name, customer_email FROM custom_orders ORDER BY created_at DESC");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================== FETCH ASSIGNMENTS ==================
$stmt = $pdo2->query("SELECT order_number, current_stage, member_id, team, status FROM assign_work");
$assigned = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $assigned[$row['order_number']] = $row;
}

// ================== HELPER ==================
function getStaffSelect($teams, $selectedTeam = '', $selectedMember = '') {
    $html = '<select class="team">';
    $html .= '<option value="">Select Team</option>';
    foreach ($teams as $team => $members) {
        $html .= '<option value="'.$team.'"'.($team==$selectedTeam?' selected':'').'>'.$team.'</option>';
    }
    $html .= '</select>';
    $html .= '<select class="member"><option value="">Select Member</option></select>'; // JS will populate
    return $html;
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Workflow & Assign Work</title>
    <style>
        table {border-collapse: collapse; width: 100%;}
        th, td {border:1px solid #ccc; padding:5px;}
        th {background:#f0f0f0;}
        select {margin:2px;}
        button {padding:5px 10px;}
    </style>
</head>
<body>

<h2>Create / Update Workflow</h2>
<form id="workflowForm">
    Workflow Name: <input type="text" name="workflow_name" value="Default Workflow" required>
    Stages (comma separated): <input type="text" name="stages" value="<?=htmlspecialchars($workflow_stages)?>" required>
    <button type="submit">Save Workflow</button>
</form>
<div id="workflowMsg"></div>

<h2>Orders & Assignment</h2>
<table>
    <tr>
        <th>Order #</th>
        <th>Customer</th>
        <th>Stage</th>
        <th>Assign</th>
        <th>Action</th>
    </tr>
    <?php foreach($orders as $order): 
        $orderNo = $order['order_number'];
        $stage = $assigned[$orderNo]['current_stage'] ?? $workflow_sequence[0];
        $team = $assigned[$orderNo]['team'] ?? '';
        $memberId = $assigned[$orderNo]['member_id'] ?? '';
        ?>
    <tr data-order="<?=$orderNo?>">
        <td><?=$orderNo?></td>
        <td><?=$order['customer_first_name']?> (<?=$order['customer_email']?>)</td>
        <td><?=$stage?></td>
        <td><?=getStaffSelect($teams, $team)?></td>
        <td>
            <button class="assignBtn">Assign</button>
            <button class="unassignBtn">Unassign</button>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<script>
document.getElementById('workflowForm').addEventListener('submit', function(e){
    e.preventDefault();
    let data = new FormData(this);
    data.append('action', 'create_workflow');
    fetch('', {method:'POST', body:data})
        .then(res=>res.json())
        .then(r=>document.getElementById('workflowMsg').innerText=r.message);
});

// Populate members when team is selected
document.querySelectorAll('tr[data-order]').forEach(tr=>{
    let teamSelect = tr.querySelector('.team');
    let memberSelect = tr.querySelector('.member');
    let membersData = <?=json_encode($teams)?>;

    teamSelect.addEventListener('change', ()=>{
        let t = teamSelect.value;
        memberSelect.innerHTML = '<option value="">Select Member</option>';
        if(membersData[t]) {
            membersData[t].forEach(m=>{ 
                let opt = document.createElement('option'); opt.value=m; opt.text=m; 
                memberSelect.appendChild(opt);
            });
        }
    });
});

// Assign / Unassign
document.querySelectorAll('.assignBtn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        let tr = btn.closest('tr');
        let order = tr.dataset.order;
        let team = tr.querySelector('.team').value;
        let member = tr.querySelector('.member').value;
        if(!team || !member) { alert('Select team and member'); return; }
        let data = new FormData();
        data.append('action','assign');
        data.append('order_number',order);
        data.append('team',team);
        data.append('member',member);

        fetch('',{method:'POST', body:data})
        .then(res=>res.json())
        .then(r=>alert(r.message));
    });
});

document.querySelectorAll('.unassignBtn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        let tr = btn.closest('tr');
        let order = tr.dataset.order;
        let data = new FormData();
        data.append('action','unassign');
        data.append('order_number',order);

        fetch('',{method:'POST', body:data})
        .then(res=>res.json())
        .then(r=>alert(r.message));
    });
});
</script>

</body>
</html>
