<?php
session_start();

// Demo Orders and Customers (in real use, fetch from DB)
$orders = [
    "ORD001" => ["product"=>"T-Shirt","product_id"=>"P001","quantity"=>2,"customization"=>"Red Large","cart_id"=>"CART001","created_at"=>"2025-08-28 11:00","customer_id"=>"CUST001", "status" => "Processing"],
    "ORD002" => ["product"=>"Mug Printing","product_id"=>"P002","quantity"=>1,"customization"=>"Blue text","cart_id"=>"CART002","created_at"=>"2025-08-28 11:05","customer_id"=>"CUST002", "status" => "Shipped"],
    "ORD003" => ["product"=>"Notebook","product_id"=>"P003","quantity"=>5,"customization"=>"Cover logo","cart_id"=>"CART003","created_at"=>"2025-08-28 11:10","customer_id"=>"CUST003", "status" => "Delivered"],
    "ORD004" => ["product"=>"Cap Embroidery","product_id"=>"P004","quantity"=>3,"customization"=>"Black","cart_id"=>"CART004","created_at"=>"2025-08-28 11:15","customer_id"=>"CUST004", "status" => "Processing"],
];

$customers = [
    "CUST001"=>["name"=>"John Doe","email"=>"john@example.com","phone"=>"1234567890","shipping_address"=>"123 Main St, City, Country","billing_address"=>"123 Main St, City, Country"],
    "CUST002"=>["name"=>"Jane Smith","email"=>"jane@example.com","phone"=>"9876543210","shipping_address"=>"456 Elm St, City, Country","billing_address"=>"456 Elm St, City, Country"],
    "CUST003"=>["name"=>"Bob Brown","email"=>"bob@example.com","phone"=>"5556667777","shipping_address"=>"789 Pine St, City, Country","billing_address"=>"789 Pine St, City, Country"],
    "CUST004"=>["name"=>"Alice Green","email"=>"alice@example.com","phone"=>"1112223333","shipping_address"=>"321 Oak St, City, Country","billing_address"=>"321 Oak St, City, Country"],
];

if(!isset($_GET['order_id']) || !isset($orders[$_GET['order_id']])){
    echo "Invalid Order ID"; exit;
}

$order_id = $_GET['order_id'];
$order = $orders[$order_id];
$customer = $customers[$order['customer_id']];

// Status color mapping
$statusColors = [
    'Processing' => '#ff9800',
    'Shipped' => '#2196f3',
    'Delivered' => '#4caf50',
    'Cancelled' => '#f44336'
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
}

.status-badge {
    padding: 8px 16px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 14px;
    background-color: <?php echo $statusColors[$order['status']]; ?>;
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
                <span>Created on <?php echo $order['created_at']; ?></span>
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
                <i class="fas fa-box-open" style="color: #4361ee;"></i>
                <h2>Order Information</h2>
            </div>
            <div class="card-body">
                <table class="info-table">
                    <tr>
                        <th>Product Name</th>
                        <td><?php echo $order['product']; ?></td>
                    </tr>
                    <tr>
                        <th>Product ID</th>
                        <td><?php echo $order['product_id']; ?></td>
                    </tr>
                    <tr>
                        <th>Customization</th>
                        <td><?php echo $order['customization']; ?></td>
                    </tr>
                    <tr>
                        <th>Quantity</th>
                        <td><?php echo $order['quantity']; ?></td>
                    </tr>
                    <tr>
                        <th>Cart ID</th>
                        <td><?php echo $order['cart_id']; ?></td>
                    </tr>
                    <tr>
                        <th>Created At</th>
                        <td><?php echo $order['created_at']; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="fas fa-user" style="color: #4361ee;"></i>
                <h2>Customer Details</h2>
            </div>
            <div class="card-body">
                <table class="info-table">
                    <tr>
                        <th>Name</th>
                        <td><?php echo $customer['name']; ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?php echo $customer['email']; ?></td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td><?php echo $customer['phone']; ?></td>
                    </tr>
                    <tr>
                        <th>Customer ID</th>
                        <td><?php echo $order['customer_id']; ?></td>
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
                        <th>Shipping Address</th>
                        <td><?php echo $customer['shipping_address']; ?></td>
                    </tr>
                    <tr>
                        <th>Billing Address</th>
                        <td><?php echo $customer['billing_address']; ?></td>
                    </tr>
                    <tr>
                        <th>Shipping Method</th>
                        <td>Standard Delivery</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card full-width">
            <div class="card-header">
                <i class="fas fa-history" style="color: #4361ee;"></i>
                <h2>Order Timeline</h2>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-date">2025-08-28 11:00</div>
                        <div class="timeline-content">Order placed</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">2025-08-28 11:15</div>
                        <div class="timeline-content">Order confirmed</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">2025-08-28 14:30</div>
                        <div class="timeline-content">Order is being processed</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">2025-08-29 09:45</div>
                        <div class="timeline-content">Order shipped</div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-date">2025-08-30 15:20</div>
                        <div class="timeline-content">Out for delivery</div>
                    </div>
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