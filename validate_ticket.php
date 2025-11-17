<?php
// ✅ STEP 1: LOGIN SYSTEM AT THE TOP
session_start();
$valid_users = [
    'pavieshpark' => 'Pavieshpark@2025',
    'staff1' => 'Staff@123',
    'manager' => 'Manager@2025',
];
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
if (isset($valid_users[$username]) && $valid_users[$username] === $password) {
      $_SESSION['logged_in'] = true;
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $login_error = "Invalid username or password.";
    }
}

if (!isset($_SESSION['logged_in'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>🔒 Login</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f5f7fa;
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
            }
            .login-box {
                background: white;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                width: 300px;
            }
            h2 {
                text-align: center;
                margin-bottom: 20px;
                color: #4a6fa5;
            }
            input[type="text"],
            input[type="password"] {
                width: 100%;
                padding: 10px;
                margin-bottom: 15px;
                border: 1px solid #ccc;
                border-radius: 4px;
                font-size: 14px;
            }
            button {
                width: 100%;
                padding: 10px;
                background: #4a6fa5;
                color: white;
                border: none;
                border-radius: 4px;
                font-size: 16px;
                cursor: pointer;
            }
            .error {
                color: red;
                text-align: center;
                margin-bottom: 10px;
            }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>Admin Login</h2>
            <?php if (!empty($login_error)): ?>
                <div class="error"><?= htmlspecialchars($login_error) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}
// 🌐 DB Connection
error_reporting(E_ALL);
ini_set('display_errors', 1);
$host = 'localhost';
$db = 'hotelpavieshpark_briyani_booking';
$user = 'hotelpavieshpark_admin';
$pass = 'Developer@2025';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log("DB connect error: " . $e->getMessage());
    die("Database error. Try again later.");
}

// 🧠 Process Host Mark
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_host'])) {
    $host_ticket = $_POST['mark_host'];
    $current_tickets = $_POST['current_tickets'] ?? '';
    $stmt = $pdo->prepare("UPDATE tickets SET is_host = 1 WHERE ticket_number = ?");
    $stmt->execute([$host_ticket]);
    header("Location: " . $_SERVER['PHP_SELF'] . "?ticket_number=" . urlencode($current_tickets));
    exit;
}

// 🧠 Process Entry Mark
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_entry'])) {
    $entry_ticket = $_POST['mark_entry'];
    $current_tickets = $_POST['current_tickets'] ?? '';
    $stmt = $pdo->prepare("UPDATE tickets SET is_entry = 1 WHERE ticket_number = ?");
    $stmt->execute([$entry_ticket]);
    header("Location: " . $_SERVER['PHP_SELF'] . "?ticket_number=" . urlencode($current_tickets));
    exit;
}

$message = '';
$tickets = [];
$debug_info = [];
$current_ticket_input = '';

if (isset($_GET['ticket_number'])) {
    $raw_input = $_GET['ticket_number'];
    $current_ticket_input = $raw_input;
    $debug_info['raw_input'] = $raw_input;

    $lines = preg_split('/\r\n|\r|\n/', $raw_input);
    $ticket_number_list = [];

foreach ($lines as $line) {
    if (preg_match('/BIRY-\d{4}\*?/i', $line, $match)) {
        $ticket_number_list[] = strtoupper($match[0]); // no trim, preserves star
    }
}

$ticket_number_list = array_unique($ticket_number_list);
$debug_info['extracted_ticket_numbers'] = $ticket_number_list;


    if (empty($ticket_number_list)) {
        $message = "<div class='alert alert-error'>❌ No valid ticket numbers found!</div>";
    } else {
        try {
            $pdo->beginTransaction();

            $placeholders = implode(',', array_fill(0, count($ticket_number_list), '?'));
            $stmt = $pdo->prepare("SELECT id, name, mobile, email, scanned, ticket_number, is_host, is_entry 
                                   FROM tickets 
                                   WHERE ticket_number IN ($placeholders)
                                   FOR UPDATE");
            $stmt->execute($ticket_number_list);
            $tickets = $stmt->fetchAll();

            if (empty($tickets)) {
                $message = "<div class='alert alert-error'>❌ Tickets not found in database!</div>";
                $pdo->rollBack();
            } else {
                $scanned_ids = [];
                foreach ($tickets as $t) {
                    if ($t['scanned'] == 0) {
                        $scanned_ids[] = $t['id'];
                    }
                }

                if (!empty($scanned_ids)) {
                    $in = implode(',', array_fill(0, count($scanned_ids), '?'));
                    $update = $pdo->prepare("UPDATE tickets SET scanned = 1, scanned_at = NOW() WHERE id IN ($in)");
                    $update->execute($scanned_ids);
                }

                $pdo->commit();
                $message = "<div class='alert alert-success'>✅ Successfully scanned ".count($tickets)." tickets!</div>";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Scan error: " . $e->getMessage());
            $message = "<div class='alert alert-error'>⚠️ System Error - Please try again.</div>";
            $debug_info['error'] = $e->getMessage();
        }
    }
}
$show_debug = isset($_GET['debug']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎟️ Ticket Scanner</title>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #4a6fa5;
            --secondary: #166088;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --light: #f8f9fa;
            --dark: #343a40;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f7fa;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        h1 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 2.2rem;
        }
        
        .subtitle {
            color: #666;
            font-size: 1.1rem;
        }
        
        .scanner-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        @media (min-width: 768px) {
            .scanner-container {
                flex-direction: row;
            }
            
            .scanner-section {
                flex: 1;
            }
            
            .results-section {
                flex: 1;
            }
        }
        
        #reader {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            border: 2px dashed #ccc;
            border-radius: 8px;
            overflow: hidden;
            position: relative;
        }
        
        #reader::after {
            content: 'Scan QR Code';
            position: absolute;
            top: 10px;
            left: 0;
            right: 0;
            text-align: center;
            color: var(--primary);
            font-weight: bold;
            background: rgba(255, 255, 255, 0.7);
            padding: 5px;
            border-radius: 4px;
            margin: 0 20px;
        }
        
        .manual-input {
            margin-top: 20px;
        }
        
        .input-group {
            display: flex;
            margin-bottom: 10px;
        }
        
        .input-group input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px 0 0 4px;
            font-size: 16px;
        }
        
        .input-group button {
            padding: 10px 15px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .input-group button:hover {
            background: var(--secondary);
        }
        
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .ticket-list {
            margin-top: 20px;
        }
        
        .ticket-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary);
            transition: transform 0.2s;
        }
        
        .ticket-card:hover {
            transform: translateY(-2px);
        }
        
        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .ticket-number {
            font-weight: bold;
            font-size: 1.1rem;
            color: var(--primary);
        }
        
        .ticket-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-host {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-entry {
            background: #d4edda;
            color: #155724;
        }
        
        .ticket-details {
            margin-top: 10px;
            font-size: 0.9rem;
            color: #555;
        }
        
        .ticket-details p {
            margin-bottom: 5px;
        }
        
        .ticket-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .btn i {
            margin-right: 5px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary);
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-warning {
            background: var(--warning);
            color: #212529;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .btn-back {
            display: inline-flex;
            align-items: center;
            margin-top: 20px;
            padding: 10px 20px;
            background: var(--dark);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .btn-back:hover {
            background: #23272b;
        }
        
        .debug-toggle {
            margin-top: 30px;
            text-align: center;
        }
        
        .debug-info {
            background: #f8f9fa;
            padding: 15px;
            margin-top: 20px;
            border-radius: 4px;
            border: 1px solid #ddd;
            font-family: monospace;
            font-size: 0.9rem;
            overflow-x: auto;
        }
        
        .stats-bar {
            display: flex;
            justify-content: space-around;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .stat-item {
            text-align: center;
            padding: 0 15px;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
            text-transform: uppercase;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
   <div class="container">
        <header>
            <h1><i class="fas fa-ticket-alt"></i>Ticket Scanner</h1>
            <p class="subtitle">Scan QR codes or manually enter ticket numbers</p>
        </header>
        
        <div class="scanner-container">
            <div class="scanner-section">
                                <div id="reader"></div>
                
                <div class="manual-input">
                    <h3><i class="fas fa-keyboard"></i> Manual Entry</h3>
                    <form method="get" class="input-group">
                        <input type="text" name="ticket_number" placeholder="Enter ticket number(s) or scan data" 
                               value="<?= htmlspecialchars($current_ticket_input) ?>">
                        <button type="submit"><i class="fas fa-search"></i> Check</button>
                    </form>
                </div>
                
                <div id="scan-result">
                    <?= $message ?>
                </div>
            </div>
            
            <div class="results-section">
                <?php if (!empty($tickets)): ?>
                    <div class="stats-bar">
                        <div class="stat-item">
                            <div class="stat-number"><?= count($tickets) ?></div>
                            <div class="stat-label">Tickets</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= count(array_filter($tickets, fn($t) => $t['is_host'])) ?></div>
                            <div class="stat-label">Hosts</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= count(array_filter($tickets, fn($t) => $t['is_entry'])) ?></div>
                            <div class="stat-label">Entries</div>
                        </div>
                    </div>
                    
                    <div class="ticket-list">
                        <h3><i class="fas fa-list"></i> Scanned Tickets</h3>
                        <?php foreach ($tickets as $ticket): ?>
                            <div class="ticket-card">
                                <div class="ticket-header">
                                    <span class="ticket-number"><?= htmlspecialchars($ticket['ticket_number']) ?></span>
                                    <div>
                                        <?php if ($ticket['is_host']): ?>
                                            <span class="ticket-status status-host"><i class="fas fa-crown"></i> Host</span>
                                        <?php endif; ?>
                                        <?php if ($ticket['is_entry']): ?>
                                            <span class="ticket-status status-entry"><i class="fas fa-check-circle"></i> Entry</span>
                                        <?php endif; ?>
                                        <?php if (!$ticket['is_host'] && !$ticket['is_entry']): ?>
                                            <span class="ticket-status status-pending"><i class="fas fa-clock"></i> Pending</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                           
                                
                                <div class="ticket-actions">
                                    <?php if ($ticket['is_entry'] != 1): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="mark_entry" value="<?= htmlspecialchars($ticket['ticket_number']) ?>">
                                            <input type="hidden" name="current_tickets" value="<?= htmlspecialchars($current_ticket_input) ?>">
                                            <button type="submit" class="btn btn-success"><i class="fas fa-door-open"></i> Mark Entry</button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($ticket['is_host'] != 1): ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="mark_host" value="<?= htmlspecialchars($ticket['ticket_number']) ?>">
                                            <input type="hidden" name="current_tickets" value="<?= htmlspecialchars($current_ticket_input) ?>">
                                            <button type="submit" class="btn btn-primary"><i class="fas fa-user-tie"></i> Mark Host</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-qrcode"></i>
                        <h3>No tickets scanned yet</h3>
                        <p>Scan a QR code or manually enter ticket numbers to begin</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div style="text-align: center; margin-top: 40px;">
    <button onclick="location.reload();" class="btn btn-warning">
        <i class="fas fa-sync-alt"></i> Refresh Page
    </button>
</div>
  <div style="text-align: center; padding: 10px; color: #888;">
  <small>
    POWERED BY 
    <strong style="color: #1D204B;"> <!-- Dark Navy -->
      <span style="color: #F29C1F;">V-</span><!-- Orange -->
      Fran
    </strong>
  </small>
</div>
<script>
    // Initialize the scanner
    const html5QrCode = new Html5Qrcode("reader");
    let isScanning = false;
    let hasScanned = false;

    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 }
    };

    // Function to start the scanner
    async function startScanner() {
        try {
            const cameras = await Html5Qrcode.getCameras();
            if (cameras && cameras.length) {
                // Try to find the back camera
                let backCamera = cameras.find(camera => 
                    camera.label.toLowerCase().includes('back') || 
                    camera.label.toLowerCase().includes('environment')
                );

                // Fallback to the first camera if no match
                let selectedCameraId = backCamera ? backCamera.id : cameras[0].id;

                if (!isScanning && !hasScanned) {
                    await html5QrCode.start(
                        selectedCameraId,
                        config,
                        async (decodedText) => {
                            // Stop further scanning after first successful scan
                            hasScanned = true;
                            await stopScanner();
                            
                            // Show loading indicator
                            Swal.fire({
                                title: 'Processing Ticket...',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            try {
                                // Process the scan
                                const response = await fetch("<?= $_SERVER['PHP_SELF'] ?>?ticket_number=" + encodeURIComponent(decodedText));
                                const html = await response.text();
                                
                                const parser = new DOMParser();
                                const doc = parser.parseFromString(html, 'text/html');
                                const result = doc.querySelector('#scan-result');
                                const ticketList = doc.querySelector('.results-section');

                                // Update the UI
                                if (result) {
                                    document.querySelector('#scan-result').innerHTML = result.innerHTML;
                                }
                                if (ticketList) {
                                    document.querySelector('.results-section').innerHTML = ticketList.innerHTML;
                                }
                                
                                // Show success message
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Ticket Scanned!',
                                    text: 'Scanner is now paused until page refresh',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } catch (error) {
                                console.error('Error:', error);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Scan Error',
                                    text: 'Could not process the ticket',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                // Allow scanning again if error occurs
                                hasScanned = false;
                                startScanner();
                            }
                        },
                        (error) => {
                            console.log("QR scan error", error);
                        }
                    );
                    isScanning = true;
                }
            } else {
                Swal.fire("Camera Error", "No cameras found", "error");
            }
        } catch (err) {
            console.error("Camera error:", err);
            Swal.fire("Camera Error", "Could not access camera", "error");
        }
    }

    // Function to stop the scanner
    async function stopScanner() {
        if (isScanning) {
            try {
                await html5QrCode.stop();
                isScanning = false;
            } catch (err) {
                console.error("Failed to stop scanner:", err);
            }
        }
    }

    // Start scanner when page loads
    document.addEventListener('DOMContentLoaded', () => {
        startScanner();
    });

    // Refresh button will restart everything
    document.querySelector('.btn-warning').addEventListener('click', function() {
        location.reload();
    });

    // Manual form submission
    document.querySelector('form.input-group')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const input = this.querySelector('input[name="ticket_number"]');
        const ticketNumber = input.value.trim();
        
        if (ticketNumber) {
            try {
                // Show loading indicator
                Swal.fire({
                    title: 'Processing Ticket...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const response = await fetch("<?= $_SERVER['PHP_SELF'] ?>?ticket_number=" + encodeURIComponent(ticketNumber));
                const html = await response.text();
                
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const result = doc.querySelector('#scan-result');
                const ticketList = doc.querySelector('.results-section');

                // Update the UI
                if (result) {
                    document.querySelector('#scan-result').innerHTML = result.innerHTML;
                }
                if (ticketList) {
                    document.querySelector('.results-section').innerHTML = ticketList.innerHTML;
                }
                
                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Ticket Processed!',
                    timer: 1500,
                    showConfirmButton: false
                });
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not process the ticket',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        }
    });
</script>
<script>
// Add this script at the bottom of your page, before the closing </body> tag
document.addEventListener('DOMContentLoaded', function() {
    // Handle all form submissions with AJAX
    document.querySelectorAll('form[method="post"]').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Show loading indicator
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            try {
                const formData = new FormData(this);
                const response = await fetch(this.action || window.location.href, {
                    method: 'POST',
                    body: formData
                });
                
                const html = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                // Update the results section
                const ticketList = doc.querySelector('.results-section');
                if (ticketList) {
                    document.querySelector('.results-section').innerHTML = ticketList.innerHTML;
                }
                
                // Update the scan result message if exists
                const scanResult = doc.querySelector('#scan-result');
                if (scanResult) {
                    document.querySelector('#scan-result').innerHTML = scanResult.innerHTML;
                }
                
                // Reattach event listeners to the new buttons
                attachFormHandlers();
                
                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    timer: 1000,
                    showConfirmButton: false
                });
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Could not update ticket',
                    timer: 1500,
                    showConfirmButton: false
                });
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    });
    
    // Function to reattach event handlers after DOM updates
    function attachFormHandlers() {
        document.querySelectorAll('form[method="post"]').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                submitBtn.disabled = true;
                
                try {
                    const formData = new FormData(this);
                    const response = await fetch(this.action || window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    // Update the results section
                    const ticketList = doc.querySelector('.results-section');
                    if (ticketList) {
                        document.querySelector('.results-section').innerHTML = ticketList.innerHTML;
                    }
                    
                    // Update the scan result message if exists
                    const scanResult = doc.querySelector('#scan-result');
                    if (scanResult) {
                        document.querySelector('#scan-result').innerHTML = scanResult.innerHTML;
                    }
                    
                    // Reattach event listeners to the new buttons
                    attachFormHandlers();
                    
                    // Show success message
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        timer: 1000,
                        showConfirmButton: false
                    });
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Could not update ticket',
                        timer: 1500,
                        showConfirmButton: false
                    });
                } finally {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            });
        });
    }
});
</script>
</body>
</html>