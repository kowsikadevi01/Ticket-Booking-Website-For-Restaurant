<?php
session_start();

// Redirect if not authenticated
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

// ================== DATABASE CONNECTIONS ==================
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

// ================== LOAD WORKFLOW DYNAMICALLY ==================
$workflowName = 'Default Workflow'; // could be made dynamic later

try {
    $stmtWF = $pdo2->prepare("SELECT stage_name FROM workflow_stages WHERE workflow_name = :name ORDER BY stage_number ASC");
    $stmtWF->execute([':name' => $workflowName]);
    $workflow_sequence = $stmtWF->fetchAll(PDO::FETCH_COLUMN);

    if (empty($workflow_sequence)) {
        // fallback if not configured
        $workflow_sequence = ['Stage 1', 'Stage 2', 'Stage 3'];
    }

    $workflow_stages = implode(',', $workflow_sequence);
} catch (PDOException $e) {
    die("Workflow load error: " . $e->getMessage());
}

// ================== PAGINATION ==================
$limit = 26;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// ================== COUNT ORDERS ==================
try {
    $stmt = $pdo->query("SELECT COUNT(DISTINCT order_number) AS total FROM custom_orders");
    $total_orders = $stmt->fetchColumn();
    $total_pages = ceil($total_orders / $limit);
} catch (PDOException $e) {
    $total_orders = 0;
    $total_pages = 1;
}

// ================== FETCH WORKFLOW STATUS ==================
try {
    $stmt = $pdo2->query("SELECT order_number, current_stage, completed_stages, status, team, member_id FROM assign_work");
    $orderWorkflowStatus = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $orderWorkflowStatus[$row['order_number']] = $row;
    }
} catch (PDOException $e) {
    $orderWorkflowStatus = [];
}

// ================== FETCH ORDERS ==================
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

    $orders = [];
    foreach ($allOrders as $order) {
        $orderNumber = $order['order_number'];
        if (!isset($orderWorkflowStatus[$orderNumber])) {
            $orders[] = $order; // not started
        } else {
            $currentStage = $orderWorkflowStatus[$orderNumber]['current_stage'];
            $status = $orderWorkflowStatus[$orderNumber]['status'];
            $finalStage = end($workflow_sequence);

            $isFinalCompleted = ($currentStage === $finalStage && ($status === 'Completed'));
            if (!$isFinalCompleted) $orders[] = $order;
        }
    }
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}

// ================== DETERMINE NEXT TEAM/STAGE ==================
$orderNextStage = [];
foreach ($orders as $order) {
    $orderNumber = $order['order_number'];
    if (isset($orderWorkflowStatus[$orderNumber])) {
        $currentStage = $orderWorkflowStatus[$orderNumber]['current_stage'];
        $status = $orderWorkflowStatus[$orderNumber]['status'];

        if ($status === 'Completed') {
            $currentIndex = array_search($currentStage, $workflow_sequence);
            if ($currentIndex !== false && isset($workflow_sequence[$currentIndex + 1])) {
                $orderNextStage[$orderNumber] = $workflow_sequence[$currentIndex + 1];
            } else {
                $orderNextStage[$orderNumber] = 'Completed';
            }
        } else {
            $orderNextStage[$orderNumber] = $currentStage;
        }
    } else {
        $orderNextStage[$orderNumber] = $workflow_sequence[0];
    }
}

// ================== FETCH ASSIGNED ORDERS ==================
try {
    $stmt = $pdo2->query("
        SELECT aw.order_number, aw.current_stage, s.name AS member_name, s.role AS team, s.email
        FROM assign_work aw
        JOIN staff_users s ON aw.member_id = s.id
        WHERE aw.status != 'Completed'
    ");
    $assignedOrders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $assignedOrders[$row['order_number']] = [
            'team' => $row['team'],
            'member' => $row['member_name'],
            'email' => $row['email'],
            'current_stage' => $row['current_stage']
        ];
    }
} catch (PDOException $e) {
    $assignedOrders = [];
}

// ================== FETCH STAFF USERS ==================
try {
    $stmt2 = $pdo2->query("SELECT id, name, role AS team, email FROM staff_users");
    $staff = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    $teams = [];
    foreach ($staff as $s) {
        $teams[$s['team']][] = $s['name'];
    }
} catch (PDOException $e) {
    $staff = [];
    $teams = [];
}

// ================== AJAX ASSIGN / UNASSIGN ==================
if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    try {
        $orderId = $_POST['order_number'] ?? null;

        if ($_POST['action'] === 'assign') {
            $team = $_POST['team'];
            $member_name = $_POST['member'];

            $stmt = $pdo2->prepare("SELECT id, email FROM staff_users WHERE name = :name AND role = :team LIMIT 1");
            $stmt->execute([':name' => $member_name, ':team' => $team]);
            $designer = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$designer) throw new Exception("Staff member not found.");

            $member_id = $designer['id'];
            $member_email = $designer['email'];

            $stmtOrder = $pdo->prepare("SELECT * FROM custom_orders WHERE order_number = :order_number LIMIT 1");
            $stmtOrder->execute([':order_number' => $orderId]);
            $orderDetails = $stmtOrder->fetch(PDO::FETCH_ASSOC);
            if (!$orderDetails) throw new Exception("Order not found.");

            $stmt = $pdo2->prepare("SELECT id, current_stage, completed_stages, status FROM assign_work WHERE order_number = :order_number");
            $stmt->execute([':order_number' => $orderId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $completedStages = json_decode($existing['completed_stages'] ?? '[]', true);
                if ($existing['status'] === 'Completed' && !in_array($existing['current_stage'], $completedStages)) {
                    $completedStages[] = $existing['current_stage'];
                }

                $stmt = $pdo2->prepare("UPDATE assign_work 
                    SET member_id=:mid, team=:team, current_stage=:stage, completed_stages=:done, 
                        status='Assigned', assignee_email=:email 
                    WHERE order_number=:oid");
                $stmt->execute([
                    ':mid' => $member_id,
                    ':team' => $team,
                    ':stage' => $team,
                    ':done' => json_encode($completedStages),
                    ':email' => $member_email,
                    ':oid' => $orderId
                ]);
            } else {
                $stmt = $pdo2->prepare("INSERT INTO assign_work 
                    (order_number, customer_first_name, customer_email, phone_number, billing_address, 
                    shipping_address, member_id, team, assignee_email, current_stage, completed_stages, 
                    workflow_sequence, status, assigned_at)
                    VALUES (:oid, :name, :email, :phone, :bill, :ship, :mid, :team, :aemail, :stage, '[]', :seq, 'Assigned', NOW())");
                $stmt->execute([
                    ':oid' => $orderId,
                    ':name' => $orderDetails['customer_first_name'],
                    ':email' => $orderDetails['customer_email'],
                    ':phone' => $orderDetails['phone_number'],
                    ':bill' => $orderDetails['billing_address'],
                    ':ship' => $orderDetails['shipping_address'],
                    ':mid' => $member_id,
                    ':team' => $team,
                    ':aemail' => $member_email,
                    ':stage' => $team,
                    ':seq' => $workflow_stages
                ]);
            }

            echo json_encode(["status" => "success", "message" => "Order assigned successfully."]);
        }

        elseif ($_POST['action'] === 'unassign') {
            $stmt = $pdo2->prepare("SELECT current_stage FROM assign_work WHERE order_number=:oid LIMIT 1");
            $stmt->execute([':oid' => $orderId]);
            $stage = $stmt->fetchColumn();

            $stmt = $pdo2->prepare("UPDATE assign_work SET member_id=NULL, assignee_email='', status='Pending' WHERE order_number=:oid");
            $stmt->execute([':oid' => $orderId]);
            echo json_encode(["status" => "success", "message" => "Order unassigned (Stage: $stage)"]);
        }

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

// ================== HELPER FUNCTIONS ==================
function formatAddress($json) {
    $data = json_decode($json, true);
    if (!$data) return htmlspecialchars($json);
    return implode(', ', array_filter([
        $data['first_name'] ?? '', $data['last_name'] ?? '',
        $data['address1'] ?? '', $data['city'] ?? '',
        $data['province_code'] ?? '', $data['zip'] ?? '', $data['country_code'] ?? ''
    ]));
}
?>
