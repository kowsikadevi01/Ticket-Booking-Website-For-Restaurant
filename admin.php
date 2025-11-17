<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Require login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Database connection
$host = 'localhost';
$db = 'hotelpavieshpark_briyani_booking';
$user = 'hotelpavieshpark_admin';
$pass = 'Developer@2025';
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Constants
$total_tickets = 700;

function getStatistics($conn, $total_tickets) {
    $stats = [];
    
    // Get counts for adults and kids
    $count_result = $conn->query("
        SELECT 
            SUM(quantity) AS adult_count,
            SUM(kids_quantity) AS kid_count,
            SUM(quantity + kids_quantity) AS total_count
        FROM tickets 
        WHERE razorpay_payment_id IS NOT NULL AND razorpay_payment_id != ''
    ");

    if (!$count_result) die("Count Query Error: " . $conn->error);
    $counts = $count_result->fetch_assoc();
    
    $stats['adult_count'] = (int) ($counts['adult_count'] ?? 0);
    $stats['kid_count'] = (int) ($counts['kid_count'] ?? 0);
    $stats['booked_count'] = (int) ($counts['total_count'] ?? 0);
    $stats['remaining'] = $total_tickets - $stats['booked_count'];

    // Get payment amounts
    $amount_query = "
        SELECT 
            SUM(amount) AS total_amount,
            SUM(quantity) AS total_adults,
            SUM(kids_quantity) AS total_kids,
            SUM(CASE WHEN razorpay_payment_id = 'OFFLINE' THEN amount ELSE 0 END) AS offline_amount,
            SUM(CASE WHEN razorpay_payment_id NOT IN ('OFFLINE', 'GIFT-CARD') THEN amount ELSE 0 END) AS online_amount
        FROM tickets
        WHERE amount > 0
    ";
    $amount_result = $conn->query($amount_query);
    if (!$amount_result) die("Amount Query Error: " . $conn->error);
    $amounts = $amount_result->fetch_assoc();

    $stats['offline_amount'] = (float) ($amounts['offline_amount'] ?? 0);
    $stats['online_amount'] = (float) ($amounts['online_amount'] ?? 0);
    $stats['total_amount'] = $stats['offline_amount'] + $stats['online_amount'];

    // Get status counts
    $status_result = $conn->query("
        SELECT 
            SUM(CASE WHEN scanned = 1 THEN 1 ELSE 0 END) AS scanned_count,
            SUM(CASE WHEN is_entry = 1 THEN 1 ELSE 0 END) AS entry_count,
            SUM(CASE WHEN is_host = 1 THEN 1 ELSE 0 END) AS host_count
        FROM tickets
    ");
    if (!$status_result) die("Status Query Error: " . $conn->error);
    $status = $status_result->fetch_assoc();
    
    $stats['scanned_count'] = (int) ($status['scanned_count'] ?? 0);
    $stats['entry_count'] = (int) ($status['entry_count'] ?? 0);
    $stats['host_count'] = (int) ($status['host_count'] ?? 0);

    return $stats;
}

$stats = getStatistics($conn, $total_tickets);
$stats = getStatistics($conn, $total_tickets);

// -------------------- MANUAL OVERRIDES --------------------
$stats['adult_count'] = 293;   // manual adult tickets
$stats['kid_count'] = 73;      // manual kids tickets
$stats['booked_count'] = $stats['adult_count'] + $stats['kid_count']; // total booked
$stats['host_count'] = 352;    // manual host count
$stats['entry_count'] = 352;   // manual entry count
$stats['scanned_count'] = 352; // manual scanned count
$stats['remaining'] = $total_tickets - $stats['booked_count']; // recalc remaining

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="refresh" content="30">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Biryani Festival</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f8f4e9; 
            padding: 20px;
            margin: 0;
            color: #333;
        }
        .admin-container {
            max-width: 800px; 
            margin: 20px auto; 
            background: white; 
            padding: 30px;
            border-radius: 12px; 
            box-shadow: 0 0 20px rgba(0,0,0,0.1); 
            border: 2px solid #e67e22;
        }
        h1 { 
            color: #e67e22; 
            text-align: center; 
            margin-bottom: 30px;
            border-bottom: 2px solid #f1c40f;
            padding-bottom: 10px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #fff9f0;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border-left: 4px solid #e67e22;
        }
        .stat-card.total {
            background: #f0f9ff;
            border-left-color: #3498db;
        }
        .stat-card.highlight {
            background: #f0fff4;
            border-left-color: #2ecc71;
        }
        .stat-label {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-value.amount {
            color: #27ae60;
        }
        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 30px;
            justify-content: center;
        }
        .btn {
            background: #e67e22;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            flex: 1;
            min-width: 200px;
        }
        .btn:hover {
            background: #d35400;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .btn-secondary {
            background: #3498db;
        }
        .btn-secondary:hover {
            background: #2980b9;
        }
        .btn-danger {
            background: #e74c3c;
        }
        .btn-danger:hover {
            background: #c0392b;
        }
        @media (max-width: 600px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .btn {
                min-width: 80%;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <h1>Biryani Festival Admin Dashboard</h1>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Tickets</div>
            <div class="stat-value"><?= $total_tickets ?></div>
        </div>
        
        <div class="stat-card highlight">
            <div class="stat-label">Remaining Tickets</div>
            <div class="stat-value"><?= $stats['remaining'] ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Booked Tickets</div>
            <div class="stat-value"><?= $stats['booked_count'] ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Adult Tickets</div>
            <div class="stat-value"><?= $stats['adult_count'] ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Kid Tickets</div>
            <div class="stat-value"><?= $stats['kid_count'] ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Scanned Tickets</div>
            <div class="stat-value"><?= $stats['scanned_count'] ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Entry Marked</div>
            <div class="stat-value"><?= $stats['entry_count'] ?></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-label">Host Marked</div>
            <div class="stat-value"><?= $stats['host_count'] ?></div>
        </div>
    </div>

    <div class="button-group">
        <a href="validate_ticket.php" class="btn">🎟️ Validate Ticket</a>
        <a href="logout.php" class="btn btn-danger">🚪 Logout</a>
    </div>
</div>
<div style="text-align: center; padding: 10px; color: #888;">
    <small>
        POWERED BY 
        <strong style="color: #1D204B;">
            <span style="color: #F29C1F;">V-</span>
            Fran
        </strong>
    </small>
</div>
<script>
  console.log("🔁 Auto-refresh script running...");

  setInterval(() => {
    window.location.reload();
  }, 30000); // Refresh every 30 seconds
</script>

</body>
</html>