<?php
$order_id = $_GET['order_id'] ?? 'ORD001';

// Demo detailed data
$orders = [
    "ORD001" => [
        "customer" => "John Doe",
        "customer_id" => "CUST001",
        "order_date" => "2025-08-28 10:30",
        "payment_status" => "Paid",
        "status" => "In Production",
        "products" => [
            ["name"=>"T-Shirt","quantity"=>2,"customization"=>"Red, Large"],
            ["name"=>"Mug","quantity"=>1,"customization"=>"Blue text"]
        ],
        "timeline" => [
            ["time"=>"2025-08-28 10:30","action"=>"Order Received"],
            ["time"=>"2025-08-28 10:40","action"=>"Payment Confirmed"],
            ["time"=>"2025-08-28 11:00","action"=>"Designer Assigned"]
        ],
        "teams" => ["Designer"=>"Alice","Packing"=>"Bob","Dispatch"=>"Charlie","Tracking"=>"Dave"],
        "shipment" => ["courier"=>"FastShip","tracking_number"=>"FS123456789","location"=>"Warehouse","estimated_delivery"=>"2025-09-02"]
    ],
    "ORD002" => [
        "customer" => "Jane Smith",
        "customer_id" => "CUST002",
        "order_date" => "2025-08-28 11:00",
        "payment_status" => "Pending",
        "status" => "Packed",
        "products" => [
            ["name"=>"Notebook","quantity"=>3,"customization"=>"Custom cover"]
        ],
        "timeline" => [
            ["time"=>"2025-08-28 11:00","action"=>"Order Received"],
            ["time"=>"2025-08-28 11:10","action"=>"Payment Confirmed"],
            ["time"=>"2025-08-28 11:30","action"=>"Designer Assigned"],
            ["time"=>"2025-08-28 12:00","action"=>"Packed"]
        ],
        "teams" => ["Designer"=>"Eve","Packing"=>"Frank","Dispatch"=>"Grace","Tracking"=>"Heidi"],
        "shipment" => ["courier"=>"QuickShip","tracking_number"=>"QS987654321","location"=>"Warehouse","estimated_delivery"=>"2025-09-03"]
    ]
];

$order = $orders[$order_id] ?? null;
if(!$order){
    echo "Order not found!";
    exit;
}

// Status color mapping
$statusColors = [
    'In Production' => '#ff9800',
    'Packed' => '#2196f3',
    'Shipped' => '#4caf50',
    'Delivered' => '#4caf50',
    'Pending' => '#f44336',
    'Paid' => '#4caf50'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Details - <?php echo $order_id; ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --primary: #4361ee;
    --secondary: #3f37c9;
    --success: #4cc9f0;
    --light: #f8f9fa;
    --dark: #212529;
    --gray: #6c757d;
    --light-gray: #e9ecef;
    --border-radius: 12px;
    --box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background-color: #f5f7fb;
    color: #333;
    line-height: 1.6;
    padding: 20px;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.header h1 {
    font-weight: 700;
    color: var(--dark);
    font-size: 28px;
}

.order-status {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.status-badge {
    padding: 8px 16px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 14px;
    background-color: <?php echo $statusColors[$order['status']]; ?>;
    color: white;
}

.payment-badge {
    padding: 8px 16px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 14px;
    background-color: <?php echo $statusColors[$order['payment_status']]; ?>;
    color: white;
}

.order-actions {
    display: flex;
    gap: 12px;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    font-size: 14px;
}

.btn-primary {
    background-color: var(--primary);
    color: white;
}

.btn-primary:hover {
    background-color: var(--secondary);
}

.btn-outline {
    background-color: transparent;
    border: 1px solid var(--gray);
    color: var(--gray);
}

.btn-outline:hover {
    background-color: var(--light-gray);
}

.card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 24px;
    margin-bottom: 24px;
}

.card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
}

.card-header {
    padding: 20px;
    border-bottom: 1px solid var(--light-gray);
    display: flex;
    align-items: center;
    gap: 12px;
}

.card-header h2 {
    font-size: 18px;
    font-weight: 600;
    color: var(--dark);
}

.card-body {
    padding: 20px;
}

.info-table {
    width: 100%;
    border-collapse: collapse;
}

.info-table tr {
    border-bottom: 1px solid var(--light-gray);
}

.info-table tr:last-child {
    border-bottom: none;
}

.info-table th, .info-table td {
    padding: 12px 0;
    text-align: left;
}

.info-table th {
    width: 40%;
    color: var(--gray);
    font-weight: 500;
}

.info-table td {
    font-weight: 600;
    color: var(--dark);
}

.full-width {
    grid-column: 1 / -1;
}

.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 24px;
}

.timeline-item:last-child {
    padding-bottom: 0;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -30px;
    top: 5px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--primary);
    z-index: 2;
}

.timeline-item::after {
    content: '';
    position: absolute;
    left: -24px;
    top: 5px;
    width: 2px;
    height: 100%;
    background: var(--light-gray);
}

.timeline-item:last-child::after {
    display: none;
}

.timeline-date {
    font-size: 12px;
    color: var(--gray);
    margin-bottom: 4px;
}

.timeline-content {
    font-weight: 500;
}

.team-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
}

.team-card {
    background: var(--light);
    padding: 16px;
    border-radius: 8px;
    text-align: center;
}

.team-role {
    font-size: 12px;
    color: var(--gray);
    margin-bottom: 4px;
}

.team-name {
    font-weight: 600;
    font-size: 16px;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table th, .product-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid var(--light-gray);
}

.product-table th {
    background-color: var(--light);
    font-weight: 600;
}

.product-table tr:last-child td {
    border-bottom: none;
}

.footer {
    text-align: center;
    margin-top: 40px;
    color: var(--gray);
    font-size: 14px;
}

@media (max-width: 768px) {
    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }
    
    .order-actions {
        width: 100%;
        justify-content: space-between;
    }
    
    .card-grid {
        grid-template-columns: 1fr;
    }
    
    .info-table th {
        width: 35%;
    }
    
    .team-grid {
        grid-template-columns: 1fr 1fr;
    }
}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h1>Order #<?php echo $order_id; ?></h1>
            <div class="order-status">
                <span class="status-badge"><?php echo $order['status']; ?></span>
                <span class="payment-badge"><?php echo $order['payment_status']; ?></span>
                <span>Created on <?php echo $order['order_date']; ?></span>
            </div>
        </div>
        <div class="order-actions">
            <a href="assign_work.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
            <button class="btn btn-primary">
                <i class="fas fa-print"></i> Print Details
            </button>
        </div>
    </div>

    <div class="card-grid">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-user" style="color: #4361ee;"></i>
                <h2>Customer Information</h2>
            </div>
            <div class="card-body">
                <table class="info-table">
                    <tr>
                        <th>Customer Name</th>
                        <td><?php echo $order['customer']; ?></td>
                    </tr>
                    <tr>
                        <th>Customer ID</th>
                        <td><?php echo $order['customer_id']; ?></td>
                    </tr>
                    <tr>
                        <th>Order Date</th>
                        <td><?php echo $order['order_date']; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-file-invoice" style="color: #4361ee;"></i>
                <h2>Payment Information</h2>
            </div>
            <div class="card-body">
                <table class="info-table">
                    <tr>
                        <th>Payment Status</th>
                        <td><?php echo $order['payment_status']; ?></td>
                    </tr>
                    <tr>
                        <th>Order Status</th>
                        <td><?php echo $order['status']; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-truck" style="color: #4361ee;"></i>
                <h2>Shipping Information</h2>
            </div>
            <div class="card-body">
                <table class="info-table">
                    <tr>
                        <th>Courier</th>
                        <td><?php echo $order['shipment']['courier']; ?></td>
                    </tr>
                    <tr>
                        <th>Tracking #</th>
                        <td><?php echo $order['shipment']['tracking_number']; ?></td>
                    </tr>
                    <tr>
                        <th>Current Location</th>
                        <td><?php echo $order['shipment']['location']; ?></td>
                    </tr>
                    <tr>
                        <th>Estimated Delivery</th>
                        <td><?php echo $order['shipment']['estimated_delivery']; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card full-width">
            <div class="card-header">
                <i class="fas fa-box-open" style="color: #4361ee;"></i>
                <h2>Order Items</h2>
            </div>
            <div class="card-body">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Quantity</th>
                            <th>Customization</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($order['products'] as $p): ?>
                        <tr>
                            <td><?php echo $p['name']; ?></td>
                            <td><?php echo $p['quantity']; ?></td>
                            <td><?php echo $p['customization']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-users" style="color: #4361ee;"></i>
                <h2>Team Assignments</h2>
            </div>
            <div class="card-body">
                <div class="team-grid">
                    <?php foreach($order['teams'] as $team=>$person): ?>
                    <div class="team-card">
                        <div class="team-role"><?php echo $team; ?></div>
                        <div class="team-name"><?php echo $person; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-history" style="color: #4361ee;"></i>
                <h2>Order Timeline</h2>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <?php foreach($order['timeline'] as $t): ?>
                    <div class="timeline-item">
                        <div class="timeline-date"><?php echo $t['time']; ?></div>
                        <div class="timeline-content"><?php echo $t['action']; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>© 2025 Your Company Name • Order Management System</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Print functionality
    document.querySelector('.btn-primary').addEventListener('click', function() {
        window.print();
    });
});
</script>
</body>
</html>