<?php
// order_details.php - Order Details Page
session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

// ================== DATABASE CONNECTION ==================
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025'; // Use your actual password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get order number from URL
$order_number = $_GET['order_number'] ?? '';

if (empty($order_number)) {
    die("Order number is required");
}

// Fetch order details
try {
    $stmt = $pdo->prepare("
        SELECT * FROM assign_work 
        WHERE order_number = :order_number 
        ORDER BY assigned_at DESC
    ");
    $stmt->execute([':order_number' => $order_number]);
    $order_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($order_details)) {
        die("Order not found");
    }
    
    $first_order = $order_details[0];

    // Define workflow stages with their timestamp columns
    $workflow_stages = [
        'Designer' => 'designer_completed_at',
        'Packing' => 'packing_completed_at', 
        'Dispatch' => 'dispatch_completed_at',
        'Tracking' => 'tracking_completed_at',
        'Delivery' => 'delivery_completed_at'
    ];

    // Decode stage_history JSON
    $stage_history = json_decode($first_order['stage_history'] ?? '{}', true);

} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}

// Function to format customization data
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
        
        if (in_array(strtolower($name), ['_has_gpo', '_gpo_product_group', '_gpo_parent_product_group', '_gpo_field_name'])) {
            continue;
        }
        
        if (preg_match('/^https?:\/\/.*\.(jpg|jpeg|png|gif|pdf|txt|docx?)$/i', $value)) {
            $lines[] = "<strong>{$name}:</strong> <a href=\"" . htmlspecialchars($value) . "\" target=\"_blank\">View File</a>";
        } else {
            $lines[] = "<strong>{$name}:</strong> " . htmlspecialchars($value);
        }
    }
    
    return implode("<br>", $lines);
}

// Function to format timestamp nicely
function formatTimestamp($timestamp) {
    if (empty($timestamp) || $timestamp === '0000-00-00 00:00:00') {
        return '';
    }
    return date('M j, Y g:i A', strtotime($timestamp));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - <?= htmlspecialchars($order_number) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; color: #1e293b; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h1 { color: #1e40af; margin-bottom: 10px; }
        a { text-decoration: none; color: #2563eb; }
        a:hover { text-decoration: underline; }
        .detail-section { margin-bottom: 25px; padding: 15px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f9fafb; }
        .detail-section h3 { margin-top: 0; color: #334155; }
        .timeline-item { padding: 10px; border-left: 4px solid #94a3b8; margin-bottom: 10px; border-radius: 4px; background: #fff; }
        .timeline-item.completed { border-color: #16a34a; background: #f0fdf4; }
        .timeline-item.current { border-color: #f59e0b; background: #fff7ed; }
        .timeline-item.pending { border-color: #94a3b8; background: #f8fafc; }
        .timeline-item p { margin: 0; }
        .timeline-info { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .timeline-stage { font-weight: bold; font-size: 16px; }
        .timeline-details { text-align: right; font-size: 14px; color: #64748b; }
        .completed-by { color: #059669; }
        .completed-time { color: #7c3aed; font-style: italic; }
        .delivery-completed { border-color: #10b981 !important; background: #ecfdf5 !important; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Order Details - <?= htmlspecialchars($order_number) ?></h1>
        <a href="order_history.php">← Back to Order History</a>
        
        <!-- Customer Information -->
        <div class="detail-section">
            <h3>Customer Information</h3>
            <p><strong>Name:</strong> <?= htmlspecialchars($first_order['customer_first_name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($first_order['customer_email']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($first_order['phone_number'] ?? 'N/A') ?></p>
        </div>
        
        <!-- Order Information -->
        <div class="detail-section">
            <h3>Order Information</h3>
            <p><strong>Product:</strong> <?= htmlspecialchars($first_order['product_name']) ?></p>
            <p><strong>Quantity:</strong> <?= htmlspecialchars($first_order['product_quantity']) ?></p>
            <p><strong>Total Amount:</strong> ₹<?= number_format($first_order['total_price'] ?? 0, 2) ?></p>
            <p><strong>Current Stage:</strong> <?= htmlspecialchars($first_order['current_stage']) ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($first_order['status']) ?></p>
        </div>
        
        <!-- Customizations -->
        <?php if (!empty($first_order['customization'])): ?>
        <div class="detail-section">
            <h3>Customizations</h3>
            <?= formatCustomization($first_order['customization']) ?>
        </div>
        <?php endif; ?>
        
        <!-- Workflow History with Timestamps - ALL 5 STAGES INCLUDING DELIVERY -->
        <div class="detail-section">
            <h3>Workflow Progress</h3>
            <?php 
            foreach ($workflow_stages as $stage => $timestamp_column): 
                $stageData = $stage_history[$stage] ?? null;
                $completedBy = is_array($stageData) ? ($stageData['completed_by'] ?? $stageData) : $stageData;
                $completedAt = $first_order[$timestamp_column] ?? '';
                
                // Determine status and styling
                if (!empty($completedAt) && $completedAt !== '0000-00-00 00:00:00') {
                    $class = 'completed';
                    // Special styling for Delivery completion
                    if ($stage === 'Delivery') {
                        $class .= ' delivery-completed';
                    }
                    $statusText = "<span class='completed-by'>Completed by " . htmlspecialchars($completedBy) . "</span>";
                    $timeText = "<span class='completed-time'>" . formatTimestamp($completedAt) . "</span>";
                } elseif ($stage === $first_order['current_stage']) {
                    $class = 'current';
                    $statusText = "In Progress";
                    $timeText = "";
                } else {
                    $class = 'pending';
                    $statusText = "Pending";
                    $timeText = "";
                }
            ?>
                <div class="timeline-item <?= $class ?>">
                    <div class="timeline-info">
                        <div class="timeline-stage">
                            <?= htmlspecialchars($stage) ?>
                            <?php if ($stage === 'Delivery'): ?>
                                
                            <?php endif; ?>
                        </div>
                        <div class="timeline-details">
                            <?= $statusText ?>
                            <?php if (!empty($timeText)): ?>
                                <br><?= $timeText ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Overall Timing Information -->

    </div>
</body>
</html>