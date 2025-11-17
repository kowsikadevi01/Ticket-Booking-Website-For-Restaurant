<?php
// assign_work.php - Assign Work Page
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

// ================== WORKFLOW CONFIGURATION ==================
$workflow_sequence = ['Designer', 'Packing', 'Dispatch','Tracking', 'Delivery'];
$workflow_stages = implode(',', $workflow_sequence);

// ================== DATABASE CONNECTIONS ==================
// Database 1: For custom orders
$host = 'localhost';
$dbname = 'hotelpavieshpark_modern';
$username = 'hotelpavieshpark_gifts';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the custom orders database: " . $e->getMessage());
}

// Database 2: For staff users and assigned work
$host2 = 'localhost';
$dbname2 = 'hotelpavieshpark_saas_app';
$username2 = 'hotelpavieshpark_admin';
$password2 = 'Developer@2025';

// ================== PAGINATION SETUP ==================
$limit = 26;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

try {
    $pdo2 = new PDO("mysql:host=$host2;dbname=$dbname2;charset=utf8", $username2, $password2);
    $pdo2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the staff database: " . $e->getMessage());
}

// ================== COUNT CALCULATIONS ==================
try {
    $stmt = $pdo->query("SELECT COUNT(DISTINCT order_number) AS total FROM custom_orders");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_orders = $result['total'] ?? 0;
    $total_pages = ceil($total_orders / $limit);
} catch (PDOException $e) {
    error_log("Database error fetching total orders: " . $e->getMessage());
    $total_orders = 0;
    $total_pages = 1;
}

// ================== GET WORKFLOW STATUS FOR EACH ORDER ==================
try {
    $stmt = $pdo2->query("
        SELECT 
            order_number, 
            current_stage,
            completed_stages,
            status,
            team,
            member_id
        FROM assign_work 
    ");
    
    $orderWorkflowStatus = [];
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        $orderWorkflowStatus[$row['order_number']] = $row;
    }
} catch (PDOException $e) {
    error_log("Error fetching workflow status: " . $e->getMessage());
    $orderWorkflowStatus = [];
}

// ================== FETCH ORDERS WITH WORKFLOW FILTERING ==================
try {
    $stmt = $pdo->prepare("
        SELECT 
            order_number,
            GROUP_CONCAT(product_name SEPARATOR ' | ') AS products,
            customer_first_name,
            customer_last_name,
            customer_email,
            phone_number,
            billing_address,
            shipping_address,
            GROUP_CONCAT(customization SEPARATOR '---') AS customizations,
            SUM(product_quantity) AS total_quantity,
            created_at
        FROM custom_orders
        GROUP BY order_number
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ FIXED: Show ALL orders that are not completed in the FINAL stage
    $orders = [];
    foreach($allOrders as $order) {
        $orderNumber = $order['order_number'];
        
        if(!isset($orderWorkflowStatus[$orderNumber])) {
            // New order - not started in workflow (show to Designer)
            $orders[] = $order;
        } else {
            $currentStage = $orderWorkflowStatus[$orderNumber]['current_stage'];
            $status = $orderWorkflowStatus[$orderNumber]['status'];
            
            // ✅ ONLY hide if order is completed in the FINAL stage (Delivery)
            // ✅ Otherwise, always show to the next appropriate team
         $isDeliveryCompleted = ($currentStage === 'Delivery' && 
                       ($status === 'Delivery' || $status === 'Completed'));

if(!$isDeliveryCompleted) {
                $orders[] = $order;
            }
        }
    }
    
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}

// ================== DETERMINE NEXT TEAM FOR EACH ORDER ==================
$orderNextTeam = [];
foreach($orders as $order) {
    $orderNumber = $order['order_number'];
    
    if(isset($orderWorkflowStatus[$orderNumber])) {
        $currentStage = $orderWorkflowStatus[$orderNumber]['current_stage'];
        $status = $orderWorkflowStatus[$orderNumber]['status'];
        
        // ✅ If current stage is completed, move to next stage
        if($status === 'Completed') {
            $currentIndex = array_search($currentStage, $workflow_sequence);
            if($currentIndex !== false && isset($workflow_sequence[$currentIndex + 1])) {
                $orderNextTeam[$orderNumber] = $workflow_sequence[$currentIndex + 1];
            } else {
                $orderNextTeam[$orderNumber] = 'Completed'; // Final stage done
            }
        } else {
            // ✅ Still working on current stage
            $orderNextTeam[$orderNumber] = $currentStage;
        }
    } else {
        // New order - start with Designer
        $orderNextTeam[$orderNumber] = 'Designer';
    }
}
// ================== FETCH ASSIGNED ORDERS WITH WORKFLOW INFO ==================
try {
    $stmt = $pdo2->query("
        SELECT aw.order_number, aw.current_stage, s.name AS member_name, s.role AS team, s.email
        FROM assign_work aw
        JOIN staff_users s ON aw.member_id = s.id
        WHERE aw.status != 'Completed'
    ");
    
    $assignedOrders = [];
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        $assignedOrders[$row['order_number']] = [
            'team' => $row['team'], 
            'member' => $row['member_name'],
            'email' => $row['email'],
            'current_stage' => $row['current_stage']
        ];
    }
} catch (PDOException $e) {
    error_log("Database error fetching assigned orders: " . $e->getMessage());
    $assignedOrders = [];
}

// ================== FETCH STAFF USERS AND TEAMS ==================
try {
    $stmt2 = $pdo2->query("SELECT id, name, role AS team, email FROM staff_users");
    $designers = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    $teams = [];
    foreach($designers as $d){
        $teams[$d['team']][] = $d['name'];
    }
} catch(PDOException $e) {
    error_log("Staff Users DB error: " . $e->getMessage());
    $designers = [];
    $teams = [];
}

// ================== AJAX REQUEST HANDLING ==================
if(isset($_POST['action'])){
    header('Content-Type: application/json');
    
    try {
        $orderId = filter_input(INPUT_POST, 'order_number', FILTER_VALIDATE_INT);
        
        if(!$orderId && in_array($_POST['action'], ['assign', 'unassign'])) {
            throw new Exception("Invalid order ID");
        }
        
        if ($_POST['action'] === 'assign') {
            $team = filter_input(INPUT_POST, 'team', FILTER_SANITIZE_STRING);
            $member_name = filter_input(INPUT_POST, 'member', FILTER_SANITIZE_STRING);

            if (empty($team) || empty($member_name)) {
                throw new Exception("Team and member are required");
            }

            // Get staff user
            $stmt = $pdo2->prepare("SELECT id, email FROM staff_users WHERE name = :name AND role = :team LIMIT 1");
            $stmt->execute([':name' => $member_name, ':team' => $team]);
            $designer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($designer) {
                $member_id = $designer['id'];
                $member_email = $designer['email'];

                // Fetch order details with ALL required fields
                $stmtOrder = $pdo->prepare("SELECT * FROM custom_orders WHERE order_number = :order_number LIMIT 1");
                $stmtOrder->execute([':order_number' => $orderId]);
                $orderDetails = $stmtOrder->fetch(PDO::FETCH_ASSOC);

                if (!$orderDetails) {
                    throw new Exception("Order details not found for order #$orderId");
                }

                // Check if order already exists in workflow
                $stmt = $pdo2->prepare("SELECT id, current_stage, completed_stages, status FROM assign_work WHERE order_number = :order_number");
                $stmt->execute([':order_number' => $orderId]);
                $existingAssignment = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existingAssignment) {
                    // UPDATE EXISTING: Move to next team when assigning
                    $currentStage = $existingAssignment['current_stage'];
                    $currentStatus = $existingAssignment['status'];
                    $completedStages = json_decode($existingAssignment['completed_stages'] ?? '[]', true) ?: [];
                    
                    // If current stage was completed, mark it as done and move to next
                    if ($currentStatus === 'Completed' && !in_array($currentStage, $completedStages)) {
                        $completedStages[] = $currentStage;
                    }
                    
                    // Always update to the new team being assigned
                    $stmt = $pdo2->prepare("UPDATE assign_work 
                                            SET member_id = :member_id, team = :team, 
                                                current_stage = :current_stage, 
                                                completed_stages = :completed_stages,
                                                status = 'Assigned',
                                                assignee_email = :assignee_email
                                            WHERE order_number = :order_number");
                    $stmt->execute([
                        ':order_number' => $orderId,
                        ':member_id' => $member_id,
                        ':team' => $team,
                        ':current_stage' => $team,
                        ':completed_stages' => json_encode($completedStages),
                        ':assignee_email' => $member_email
                    ]);

                    $message = "Order moved to $team team";
                } else {
                    // NEW ASSIGNMENT: Start workflow
                    $completedStages = [];
                    
                    $stmt = $pdo2->prepare("INSERT INTO assign_work 
                        (order_id, order_number, product_id, variant_id, 
                         product_name, product_quantity, product_price, total_price, shipping_price, 
                         billing_address, shipping_address, 
                         customer_first_name, phone_number, customer_email, 
                         customization, member_id, team, assignee_email, 
                         current_stage, completed_stages, workflow_sequence, status, assigned_at) 
                        VALUES (
                            :order_id, :order_number, :product_id, :variant_id, 
                            :product_name, :product_quantity, :product_price, :total_price, :shipping_price, 
                            :billing_address, :shipping_address, 
                            :customer_first_name, :phone_number, :customer_email, 
                            :customization, :member_id, :team, :assignee_email, 
                            :current_stage, :completed_stages, :workflow_sequence, 'Assigned', NOW()
                        )");

                    $stmt->execute([
                        ':order_id' => $orderDetails['order_id'] ?? $orderId,
                        ':order_number' => $orderDetails['order_number'],
                        ':product_id' => $orderDetails['product_id'] ?? NULL,
                        ':variant_id' => $orderDetails['variant_id'] ?? NULL,
                        ':product_name' => $orderDetails['product_name'] ?? 'Unknown Product',
                        ':product_quantity' => $orderDetails['product_quantity'] ?? 1,
                        ':product_price' => $orderDetails['product_price'] ?? 0,
                        ':total_price' => $orderDetails['total_price'] ?? 0,
                        ':shipping_price' => $orderDetails['shipping_price'] ?? 0,
                        ':billing_address' => $orderDetails['billing_address'] ?? '',
                        ':shipping_address' => $orderDetails['shipping_address'] ?? '',
                        ':customer_first_name' => $orderDetails['customer_first_name'] ?? 'Unknown',
                        ':phone_number' => $orderDetails['phone_number'] ?? '',
                        ':customer_email' => $orderDetails['customer_email'] ?? '',
                        ':customization' => $orderDetails['customization'] ?? '',
                        ':member_id' => $member_id,
                        ':team' => $team,
                        ':assignee_email' => $member_email,
                        ':current_stage' => $team,
                        ':completed_stages' => json_encode($completedStages),
                        ':workflow_sequence' => $workflow_stages
                    ]);

                    $message = "Order assigned to $team team";
                }

                // Notifications
                $msgStaff = "You have been assigned Order #$orderId ($team stage) by Manager.";
                $stmt = $pdo2->prepare("INSERT INTO notifications (member_id, email, message, created_at) 
                                        VALUES (:uid, :email, :msg, NOW())");
                $stmt->execute([':uid' => $member_id, ':email' => $member_email, ':msg' => $msgStaff]);

                $managerId = $_SESSION['manager_id'] ?? 0;
                $managerEmail = $_SESSION['manager_email'] ?? '';
                $msgManager = "You have assigned Order #$orderId to $member_name of $team team.";
                $stmt = $pdo2->prepare("INSERT INTO notifications (member_id, email, message, created_at) 
                                        VALUES (:uid, :email, :msg, NOW())");
                $stmt->execute([':uid' => $managerId, ':email' => $managerEmail, ':msg' => $msgManager]);

                echo json_encode([
                    "status" => "success",
                    "message" => $message,
                    "order_number" => $orderId,
                    "team" => $team,
                    "member" => $member_name
                ]);
            } else {
                throw new Exception("Staff member not found in the specified team");
            }

       // ... in your existing AJAX handler section ...

} elseif ($_POST['action'] === 'unassign') {
    // Get current workflow status before unassigning
    $stmt = $pdo2->prepare("SELECT current_stage, completed_stages, member_id, assignee_email, status FROM assign_work WHERE order_number = :order_number LIMIT 1");
    $stmt->execute([':order_number' => $orderId]);
    $currentWorkflow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentWorkflow) {
        throw new Exception("Order workflow not found for order #$orderId");
    }
    
    $currentStage = $currentWorkflow['current_stage'];
    
    // ✅ NEW LOGIC: Only unassign the member, DON'T change the stage
    if ($currentStage === 'Designer') {
        // If at first stage (Designer), delete the record (start over)
        $stmt = $pdo2->prepare("DELETE FROM assign_work WHERE order_number = :order_number");
        $stmt->execute([':order_number' => $orderId]);
        $message = "Order reset to beginning";
        $msg = "Order #$orderId has been unassigned from you by Manager.";
        $newStage = 'Designer';
    } else {
        // ✅ For all other stages: Keep the SAME stage
        $newStage = $currentStage; // Stay in current stage!
        
        // Reset to Pending for reassignment
        $stmt = $pdo2->prepare("UPDATE assign_work 
                                SET member_id = NULL,
                                    assignee_email = '',
                                    status = 'Pending'
                                WHERE order_number = :order_number");
        $stmt->execute([':order_number' => $orderId]);
        
        $message = "Order unassigned from $currentStage team - ready for reassignment";
        $msg = "Order #$orderId has been unassigned from you by Manager. It remains in $currentStage stage for reassignment.";
    }
    
    // Notifications
    if ($currentWorkflow['member_id']) {
        $stmt = $pdo2->prepare("INSERT INTO notifications (member_id, email, message, created_at) 
                                VALUES (:uid, :email, :msg, NOW())");
        $stmt->execute([
            ':uid' => $currentWorkflow['member_id'], 
            ':email' => $currentWorkflow['assignee_email'], 
            ':msg' => $msg
        ]);
    }
    
    $managerId = $_SESSION['manager_id'] ?? 0;
    $managerEmail = $_SESSION['manager_email'] ?? '';
    $msgManager = "You have unassigned Order #$orderId. It remains in $newStage stage for reassignment.";
    $stmt = $pdo2->prepare("INSERT INTO notifications (member_id, email, message, created_at) 
                            VALUES (:uid, :email, :msg, NOW())");
    $stmt->execute([':uid' => $managerId, ':email' => $managerEmail, ':msg' => $msgManager]);
    
    echo json_encode([
        "status" => "success",
        "message" => $message,
        "order_number" => $orderId,
        "current_stage" => $newStage
    ]);
}
    } catch (Exception $e) {
        echo json_encode([
            "status" => "error",
            "message" => $e->getMessage()
        ]);
    }
    exit;
}
// ← END OF AJAX HANDLING - NO EXTRA BRACES!

//----------------------------------------------------------------------------
function formatCustomization($jsonCustom) {
    if (empty($jsonCustom)) return "No customizations";

    $data = json_decode($jsonCustom, true);
    if (!$data || !is_array($data)) {
        return nl2br(htmlspecialchars($jsonCustom)); 
    }

    $lines = [];
    foreach ($data as $item) {  
        $name = htmlspecialchars($item['name'] ?? '');
        $value = $item['value'] ?? '';

        // Skip internal GPO fields
        if (in_array(strtolower($name), [
            '_has_gpo', 
            '_gpo_product_group', 
            '_gpo_parent_product_group', 
            '_gpo_field_name'
        ])) {
            continue;
        }

        // If the value is a file URL
        if (preg_match('/^https?:\/\/.*\.(jpg|jpeg|png|gif|pdf|txt|docx?)$/i', $value)) {
            $lines[] = "<strong>{$name}:</strong> 
                        <a href=\"" . htmlspecialchars($value) . "\" target=\"_blank\">View File</a> 
                        | <a href=\"download.php?file=" . urlencode($value) . "\">Download</a>";
        } else {
            $lines[] = "<strong>{$name}:</strong> " . htmlspecialchars($value);
        }
    }

    return implode("<br>", $lines);
}


// ------------------

function formatAddress($jsonAddress) {
    if (empty($jsonAddress)) return "N/A";

    // Decode JSON into array
    $data = json_decode($jsonAddress, true);

    // If decoding fails, just return the original string
    if (!$data) {
        return nl2br(htmlspecialchars($jsonAddress));
    }

    $lines = [];

    // Full name
    if (!empty($data['first_name']) || !empty($data['last_name'])) {
        $lines[] = trim(($data['first_name'] ?? '') . " " . ($data['last_name'] ?? ''));
    }

    // Address lines
    if (!empty($data['address1'])) $lines[] = $data['address1'];
    if (!empty($data['address2'])) $lines[] = $data['address2'];

    // City, Province, Zip
    $cityLine = [];
    if (!empty($data['city'])) $cityLine[] = $data['city'];
    if (!empty($data['province_code'])) $cityLine[] = $data['province_code'];
    if (!empty($data['zip'])) $cityLine[] = $data['zip'];
    if (!empty($cityLine)) $lines[] = implode(", ", $cityLine);

    // Country
    if (!empty($data['country_code'])) $lines[] = $data['country_code'];

    // Phone
    if (!empty($data['phone'])) $lines[] = "Phone: " . $data['phone'];

    // Return formatted block
    return implode("<br>", $lines);
}





// ------------------ Team Availability ------------------
function getTeamAvailability($teams, $assignedOrders){
    $teamAvailability = [];
    foreach($teams as $team => $members){
        $total = count($members);
        $assignedDesigners = [];
        foreach($assignedOrders as $assignment) {
            if($assignment['team'] === $team) {
                $assignedDesigners[$assignment['member']] = true;
            }
        }
        $busyCount = count($assignedDesigners);
        $teamAvailability[$team] = ['available' => $total - $busyCount, 'total' => $total];
    }
    return $teamAvailability;
}
$teamAvailability = getTeamAvailability($teams, $assignedOrders);

// ... your existing PHP code remains the same until the HTML section ...

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manager Dashboard - Assign Work</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assign_work.css">
<style>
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

/* Bulk Selection Header Styles */
.bulk-selection-header {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    border: 1px solid #dee2e6;
}

.bulk-controls {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: center;
}

.bulk-select-info {
    font-weight: 600;
    color: #495057;
    margin-right: 10px;
}

.bulk-dropdown {
    display: flex;
    gap: 10px;
    align-items: center;
}

.bulk-dropdown select {
    padding: 8px 12px;
    border: 1px solid #ced4da;
    border-radius: 4px;
    background: white;
    min-width: 150px;
}

.bulk-actions {
    display: flex;
    gap: 10px;
}

.btn-bulk {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 5px;
}

.btn-bulk-assign {
    background: #28a745;
    color: white;
}

.btn-bulk-assign:hover {
    background: #218838;
}

.btn-bulk-unassign {
    background: #dc3545;
    color: white;
}

.btn-bulk-unassign:hover {
    background: #c82333;
}

.btn-bulk-clear {
    background: #6c757d;
    color: white;
}

.btn-bulk-clear:hover {
    background: #545b62;
}

/* Selected row highlighting */
.order-row.selected {
    background-color: #e3f2fd !important;
}

.order-row.selected td {
    border-color: #bbdefb;
}
</style>
</head>
<body>
<div class="sidebar">
   <div class="sidebar-header">
      <i class="fas fa-chart-line fa-2x"></i><h2>Manager Panel</h2>
    </div>
    <div class="sidebar-menu">
      <a href="demo.php" class="menu-item"><i class="fas fa-home"></i><span>Dashboard</span></a>
      <a href="assign_work.php" class="menu-item active"><i class="fas fa-tasks"></i><span>Assign Work</span></a>
      <a href="new_orders.php" class="menu-item"><i class="fas fa-plus-circle"></i><span>New Orders</span></a>
      <a href="order_history.php" class="menu-item"><i class="fas fa-history"></i><span>Order History</span></a>
      <a href="notification.php" class="menu-item"><i class="fas fa-bell"></i><span>Notifications</span></a>
      <a href="team.php" class="menu-item"><i class="fas fa-users"></i><span>Team</span></a>
      <a href="profile.php" class="menu-item"><i class="fas fa-user-cog"></i><span>Profile</span></a>
      <a href="manager_logout.php" class="menu-item"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
</div>

  <div class="main-content">
    <div class="header">
      <h1 class="page-title">Assign Work </h1>
      <div class="user-info">
        <div class="notifications">
          
          
        </div>
       
      </div>
    </div>

<!-- Bulk Selection Header -->
<div class="bulk-selection-header" id="bulkSelectionHeader" style="display: none;">
    <div class="bulk-controls">
        <span class="bulk-select-info" id="selectedCount">0 orders selected</span>
        
        <div class="bulk-dropdown">
            <label>Team:</label>
            <select id="bulkTeamSelect" onchange="updateBulkMembers()">
                <option value="">Select Team</option>
                <?php foreach($workflow_sequence as $team): ?>
                    <option value="<?= htmlspecialchars($team) ?>"><?= htmlspecialchars($team) ?></option>
                <?php endforeach; ?>
            </select>
            
            <label>Member:</label>
            <select id="bulkMemberSelect">
                <option value="">Select Member</option>
            </select>
        </div>
        
        <div class="bulk-actions">
            <button class="btn-bulk btn-bulk-assign" onclick="bulkAssignOrders()">
                <i class="fas fa-user-check"></i> Assign Selected
            </button>
            <button class="btn-bulk btn-bulk-unassign" onclick="bulkUnassignOrders()">
                <i class="fas fa-times"></i> Unassign Selected
            </button>
            <button class="btn-bulk btn-bulk-clear" onclick="clearBulkSelection()">
                <i class="fas fa-times-circle"></i> Clear Selection
            </button>
        </div>
    </div>
</div>

    <!-- Assign Work Table -->
    <div class="card">
        <h2><i class="fas fa-tasks"></i> Assign Orders - Sequential Workflow</h2>
        
        <div class="scrollable">
            <table id="ordersTable">
                <thead>
                    <tr>
                        <th width="50">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                        </th>
                        <th>Order No</th>
                        <th>Product</th>
                        <th>Customer</th>
                        <th>Qty</th>
                        <th>Current Stage</th>
                        <th>Next Team</th>
                        <th>Member</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): ?>
                            <?php 
                                $orderNumber = $order['order_number'];
                                $assigned = $assignedOrders[$orderNumber] ?? null;
                                $currentStage = $orderWorkflowStatus[$orderNumber]['current_stage'] ?? 'Not Started';
                                $currentStatus = $orderWorkflowStatus[$orderNumber]['status'] ?? 'Not Started';
                                $nextTeam = $orderNextTeam[$orderNumber] ?? 'Designer';
                                $products = explode(' | ', $order['products'] ?? '');
                                
                                $isReadyForNextTeam = (!$assigned) || 
                                                     ($assigned && $currentStatus === 'Completed') ||
                                                     ($assigned && $assigned['current_stage'] !== $nextTeam);
                            ?>
                            <tr class="order-row">
                                <td>
                                    <input type="checkbox" class="order-checkbox" value="<?= $orderNumber ?>" onchange="updateBulkSelection()">
                                </td>
                                <td>
                                    <div class="order-toggle" onclick="toggleOrderDetails(this)">
                                        <i class="fas fa-chevron-down"></i>
                                        <?= htmlspecialchars($orderNumber) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (count($products) > 1): ?>
                                        <span class="multi-product">Multiple (<?= count($products) ?>)</span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($order['products'] ?? '—') ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($order['customer_first_name'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($order['total_quantity'] ?? '0') ?></td>
                                
                                <td>
                                    <span class="current-stage"><?= htmlspecialchars($currentStage) ?></span>
                                    <?php if($assigned && $currentStatus !== 'Completed'): ?>
                                        <br><small>Working: <?= htmlspecialchars($assigned['member']) ?></small>
                                    <?php elseif($assigned && $currentStatus === 'Completed'): ?>
                                        <br><small>✅ Ready for next team</small>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <select id="team-<?= $orderNumber ?>" onchange="updateMembers(this,'member-<?= $orderNumber ?>')">
                                        <option value="">Select Team</option>
                                        <option value="<?= $nextTeam ?>" selected><?= $nextTeam ?></option>
                                    </select>
                                </td>
                                
                                <td>
                                    <select id="member-<?= $orderNumber ?>">
                                        <option value="">Select Member</option>
                                        <?php if(isset($teams[$nextTeam])): ?>
                                            <?php foreach($teams[$nextTeam] as $member): ?>
                                                <option value="<?= htmlspecialchars($member) ?>"><?= htmlspecialchars($member) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </td>
                                
                                <td>
                                    <?php if($isReadyForNextTeam): ?>
                                        <button class="assign-btn" onclick="assignOrder('<?= $orderNumber ?>')">
                                            <i class="fas fa-user-check"></i> Assign to <?= $nextTeam ?>
                                        </button>
                                    <?php else: ?>
                                        <button class="unassign-btn" onclick="unassignOrder('<?= $orderNumber ?>')">
                                            <i class="fas fa-times"></i> Unassign
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            
                            <!-- Order Details Row -->
                            <tr class="order-details" style="display: none;">
                                <td colspan="9">
                                    <div class="order-details-content">
                                        <!-- ... your existing order details content ... -->
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9">No orders requiring assignment</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
const designers = <?php echo json_encode($designers); ?>;
const teams = <?php echo json_encode($teams); ?>;
const assignedOrders = <?php echo json_encode($assignedOrders); ?>;

// Bulk Selection Functions
function toggleSelectAll(selectAllCheckbox) {
    const checkboxes = document.querySelectorAll('.order-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
        toggleRowHighlight(checkbox);
    });
    updateBulkSelection();
}

function updateBulkSelection() {
    const selectedCheckboxes = document.querySelectorAll('.order-checkbox:checked');
    const bulkHeader = document.getElementById('bulkSelectionHeader');
    const selectedCount = document.getElementById('selectedCount');
    const selectAllCheckbox = document.getElementById('selectAll');
    
    // Update selected count
    selectedCount.textContent = `${selectedCheckboxes.length} orders selected`;
    
    // Show/hide bulk selection header
    if (selectedCheckboxes.length > 0) {
        bulkHeader.style.display = 'block';
    } else {
        bulkHeader.style.display = 'none';
    }
    
    // Update "Select All" checkbox state
    const totalCheckboxes = document.querySelectorAll('.order-checkbox').length;
    selectAllCheckbox.checked = selectedCheckboxes.length === totalCheckboxes && totalCheckboxes > 0;
    selectAllCheckbox.indeterminate = selectedCheckboxes.length > 0 && selectedCheckboxes.length < totalCheckboxes;
}

function toggleRowHighlight(checkbox) {
    const row = checkbox.closest('tr');
    if (checkbox.checked) {
        row.classList.add('selected');
    } else {
        row.classList.remove('selected');
    }
}

function clearBulkSelection() {
    const checkboxes = document.querySelectorAll('.order-checkbox:checked');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
        toggleRowHighlight(checkbox);
    });
    updateBulkSelection();
}

// Bulk Dropdown Functions
function updateBulkMembers() {
    const teamSelect = document.getElementById('bulkTeamSelect');
    const memberSelect = document.getElementById('bulkMemberSelect');
    const team = teamSelect.value;
    
    memberSelect.innerHTML = '<option value="">Select Member</option>';
    
    if (team && teams[team]) {
        teams[team].forEach(member => {
            const option = document.createElement('option');
            option.value = member;
            option.text = member;
            memberSelect.add(option);
        });
    }
}

// Bulk Assignment Functions
function bulkAssignOrders() {
    const selectedOrders = getSelectedOrders();
    if (selectedOrders.length === 0) {
        alert('Please select at least one order');
        return;
    }
    
    const teamSelect = document.getElementById('bulkTeamSelect');
    const memberSelect = document.getElementById('bulkMemberSelect');
    const team = teamSelect.value;
    const member = memberSelect.value;
    
    if (!team || !member) {
        alert('Please select both a team and a member for bulk assignment');
        return;
    }
    
    if (!confirm(`Assign ${selectedOrders.length} orders to ${member} (${team})?`)) return;
    
    let successCount = 0;
    let errorCount = 0;
    let completed = 0;
    
    selectedOrders.forEach(orderId => {
        assignSingleOrder(orderId, team, member)
            .then(() => successCount++)
            .catch((error) => {
                console.error(`Error assigning order ${orderId}:`, error);
                errorCount++;
            })
            .finally(() => {
                completed++;
                if (completed === selectedOrders.length) {
                    showBulkResult(successCount, errorCount, 'assign');
                }
            });
    });
}

function bulkUnassignOrders() {
    const selectedOrders = getSelectedOrders();
    if (selectedOrders.length === 0) {
        alert('Please select at least one order');
        return;
    }
    
    if (!confirm(`Unassign ${selectedOrders.length} orders? They will become available for reassignment.`)) return;
    
    let successCount = 0;
    let errorCount = 0;
    let completed = 0;
    
    selectedOrders.forEach(orderId => {
        unassignSingleOrder(orderId)
            .then((data) => {
                successCount++;
                // Update UI immediately for this order
                updateOrderUIAfterUnassign(orderId, data.current_stage);
            })
            .catch((error) => {
                console.error(`Error unassigning order ${orderId}:`, error);
                errorCount++;
            })
            .finally(() => {
                completed++;
                if (completed === selectedOrders.length) {
                    showBulkResult(successCount, errorCount, 'unassign');
                }
            });
    });
}

function updateOrderUIAfterUnassign(orderId, currentStage) {
    const row = document.querySelector(`.order-checkbox[value="${orderId}"]`).closest('tr');
    
    // Update the action button to show "Assign" instead of "Unassign"
    const actionCell = row.cells[8]; // Action column
    const nextTeam = currentStage === 'Designer' ? 'Designer' : currentStage;
    
    actionCell.innerHTML = `
        <button class="assign-btn" onclick="assignOrder('${orderId}')">
            <i class="fas fa-user-check"></i> Assign to ${nextTeam}
        </button>
    `;
    
    // Update current stage display
    const stageCell = row.cells[5]; // Current Stage column
    stageCell.innerHTML = `
        <span class="current-stage">${currentStage}</span>
        <br><small class="status-ready">✅ Ready for assignment</small>
    `;
    
    // Clear the member selection dropdown for this order
    const memberSelect = document.getElementById(`member-${orderId}`);
    if (memberSelect) {
        memberSelect.selectedIndex = 0;
    }
    
    // Remove from assignedOrders object
    if (assignedOrders[orderId]) {
        delete assignedOrders[orderId];
    }
}

function getSelectedOrders() {
    const selectedCheckboxes = document.querySelectorAll('.order-checkbox:checked');
    return Array.from(selectedCheckboxes).map(checkbox => checkbox.value);
}

function assignSingleOrder(orderId, team, member) {
    return new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('action', 'assign');
        formData.append('order_number', orderId);
        formData.append('team', team);
        formData.append('member', member);
        
        fetch('assign_work.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                resolve(data);
            } else {
                reject(data.message);
            }
        })
        .catch(error => reject(error));
    });
}

function unassignSingleOrder(orderId) {
    return new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('action', 'unassign');
        formData.append('order_number', orderId);
        
        fetch('assign_work.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                resolve(data);
            } else {
                reject(data.message);
            }
        })
        .catch(error => reject(error));
    });
}

function showBulkResult(successCount, errorCount, action) {
    let message = '';
    if (successCount > 0 && errorCount === 0) {
        if (action === 'assign') {
            message = `Successfully assigned ${successCount} orders`;
        } else {
            message = `Successfully unassigned ${successCount} orders. They are now ready for reassignment.`;
        }
    } else if (successCount > 0 && errorCount > 0) {
        message = `Successfully processed ${successCount} orders, ${errorCount} failed`;
    } else {
        message = `Failed to process ${errorCount} orders`;
    }
    
    alert(message);
    
    // Only reload for assignments, not for unassigns (since we update UI dynamically)
    if (successCount > 0 && action === 'assign') {
        setTimeout(() => {
            location.reload();
        }, 1000);
    }
}

// Enhanced individual functions
function assignOrder(orderId) {
    const teamSelect = document.getElementById('team-' + orderId);
    const memberSelect = document.getElementById('member-' + orderId);
    const team = teamSelect.value;
    const member = memberSelect.value;
    
    if(!team || !member) { 
        alert('Please select a team member'); 
        return; 
    }
    
    const formData = new FormData();
    formData.append('action', 'assign');
    formData.append('order_number', orderId);
    formData.append('team', team);
    formData.append('member', member);
    
    fetch('assign_work.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert(data.message);
            // Reload only for assignments to show updated workflow status
            setTimeout(() => {
                location.reload();
            }, 500);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while assigning the order');
    });
}

function unassignOrder(orderId) {
    if(!confirm('Are you sure you want to unassign this order? It will become available for reassignment.')) return;
    
    const formData = new FormData();
    formData.append('action', 'unassign');
    formData.append('order_number', orderId);
    
    fetch('assign_work.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            // Update UI immediately without reloading
            updateOrderUIAfterUnassign(orderId, data.current_stage);
            alert(data.message);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while unassigning the order');
    });
}

// Your existing functions
function updateMembers(teamSelect, memberSelectId) {
    const orderId = memberSelectId.split('-')[1];
    const team = teamSelect.value;
    const memberSelect = document.getElementById(memberSelectId);
    memberSelect.innerHTML = '<option value="">Select Member</option>';

    if(!team) return;

    if(teams[team]) {
        teams[team].forEach(member => {
            if(assignedOrders[orderId] && assignedOrders[orderId].member === member) return;

            const option = document.createElement('option');
            option.value = member;
            option.text = member;
            memberSelect.add(option);
        });
    }
}

function toggleOrderDetails(element) {
    const row = element.closest('tr');
    const detailsRow = row.nextElementSibling;
    
    if (detailsRow.style.display === 'none') {
        detailsRow.style.display = 'table-row';
        element.classList.add('expanded');
    } else {
        detailsRow.style.display = 'none';
        element.classList.remove('expanded');
    }
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.order-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            toggleRowHighlight(this);
            updateBulkSelection();
        });
    });
    
    console.log('Bulk Selection System Loaded');
});
</script>
</body>
</html>