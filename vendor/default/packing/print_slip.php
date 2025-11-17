<?php
// ---------------- ENABLE DEBUG ----------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ---------------- DOMPDF AUTOLOAD ----------------
require_once 'vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// ---------------- DB CONNECTION ----------------
$host = "localhost";
$db   = "hotelpavieshpark_modern";
$user = "hotelpavieshpark_gifts";
$pass = "Developer@2025";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("DB Error: " . $e->getMessage());
}

// ---------------- PRINTER SETTINGS ----------------
define('DEFAULT_PRINTER_TYPE', 'thermal');
define('PRINTER_SETTINGS', [
    'thermal' => [
        'width' => '80mm',
        'font_size' => '10px',
        'table_font_size' => '9px',
        'margin' => '2mm 1mm',
        'padding' => '1mm',
        'line_height' => '1.2'
    ],
    'laser' => [
        'width' => '210mm',
        'font_size' => '11px',
        'table_font_size' => '10px',
        'margin' => '10mm',
        'padding' => '2mm',
        'line_height' => '1.3'
    ],
    'inkjet' => [
        'width' => '210mm',
        'font_size' => '12px',
        'table_font_size' => '11px',
        'margin' => '10mm',
        'padding' => '3mm',
        'line_height' => '1.4'
    ]
]);

// ---------------- CHECK FOR PDF DOWNLOAD REQUEST ----------------
if (isset($_GET['download']) && $_GET['download'] === 'pdf') {
    handlePdfDownload($pdo);
    exit;
}

// ---------------- BULK PRINTING LOGIC ----------------
if (isset($_GET['orders'])) {
    // BULK PRINTING - Multiple orders
    $orderNumbers = explode(',', $_GET['orders']);
    $printerType = strtolower($_GET['printer'] ?? DEFAULT_PRINTER_TYPE);
    $printer = PRINTER_SETTINGS[$printerType] ?? PRINTER_SETTINGS[DEFAULT_PRINTER_TYPE];
    
    // Fetch all orders data at once for efficiency
    $placeholders = str_repeat('?,', count($orderNumbers) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE order_number IN ($placeholders) ORDER BY created_at DESC");
    $stmt->execute($orderNumbers);
    $allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group orders by order_number
    $groupedOrders = [];
    foreach ($allOrders as $order) {
        $orderNumber = $order['order_number'];
        if (!isset($groupedOrders[$orderNumber])) {
            $groupedOrders[$orderNumber] = [];
        }
        $groupedOrders[$orderNumber][] = $order;
    }
    
    // Generate slips for all orders
    generateBulkSlips($groupedOrders, $printer);
    
} else {
    // SINGLE ORDER PRINTING (Original functionality)
    $orderId     = $_GET['id'] ?? $_GET['order_id'] ?? $_GET['order_number'] ?? null;
    $printerType = strtolower($_GET['printer'] ?? DEFAULT_PRINTER_TYPE);
    $printer     = PRINTER_SETTINGS[$printerType] ?? PRINTER_SETTINGS[DEFAULT_PRINTER_TYPE];

    // ---------------- FETCH LATEST ORDER IF NO ID ----------------
    $latestOrderNumber = null;
    if (!$orderId) {
        $stmt = $pdo->query("SELECT id, order_number FROM custom_orders ORDER BY created_at DESC LIMIT 1");
        $latestOrder = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($latestOrder) {
            $orderId = $latestOrder['order_number'];
            $latestOrderNumber = $latestOrder['order_number'] ?? null;
        } else {
            die("No orders found in database!");
        }
    }

    // ---------------- FETCH ALL ROWS FOR ORDER ----------------
    if (ctype_digit((string)$orderId)) {
        $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE id = ?");
        $stmt->execute([$orderId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE order_number = ?");
        $stmt->execute([$orderId]);
    }
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$orders) {
        die("Order not found for ID/Order Number: " . htmlspecialchars($orderId));
    }

    $orderNumber = $orders[0]['order_number'] ?? $latestOrderNumber ?? 'Missing';
    $groupedOrders = [$orderNumber => $orders];
    
    generateBulkSlips($groupedOrders, $printer);
}

// ---------------- PDF DOWNLOAD HANDLER ----------------
function handlePdfDownload($pdo) {
    // Check if it's bulk download
    if (isset($_GET['orders'])) {
        $orderNumbers = explode(',', $_GET['orders']);
        
        // Fetch all orders data
        $placeholders = str_repeat('?,', count($orderNumbers) - 1) . '?';
        $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE order_number IN ($placeholders) ORDER BY created_at DESC");
        $stmt->execute($orderNumbers);
        $allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group orders by order_number
        $groupedOrders = [];
        foreach ($allOrders as $order) {
            $orderNumber = $order['order_number'];
            if (!isset($groupedOrders[$orderNumber])) {
                $groupedOrders[$orderNumber] = [];
            }
            $groupedOrders[$orderNumber][] = $order;
        }
        
        generateBulkPdf($groupedOrders);
    } else {
        // Single order download
        $orderId = $_GET['id'] ?? $_GET['order_id'] ?? $_GET['order_number'] ?? null;
        
        if (!$orderId) {
            die("Order ID required for PDF download");
        }

        // Fetch order data
        if (ctype_digit((string)$orderId)) {
            $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE id = ?");
            $stmt->execute([$orderId]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM custom_orders WHERE order_number = ?");
            $stmt->execute([$orderId]);
        }
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$orders) {
            die("Order not found for PDF download: " . htmlspecialchars($orderId));
        }

        $orderNumber = $orders[0]['order_number'] ?? 'Missing';
        $groupedOrders = [$orderNumber => $orders];
        
        generatePdf($groupedOrders);
    }
}

// ---------------- SINGLE PDF GENERATION FUNCTION ----------------
function generatePdf($groupedOrders) {
    // Start output buffering to capture HTML
    ob_start();
    generateBulkSlips($groupedOrders, PRINTER_SETTINGS['laser'], true, false);
    $html = ob_get_clean();
    
    // Configure Dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    // Generate filename
    $orderNumber = key($groupedOrders);
    $filename = "packing-slip-" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $orderNumber) . ".pdf";
    
    // Output PDF for download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    header('Accept-Ranges: bytes');
    
    echo $dompdf->output();
    exit;
}

// ---------------- BULK PDF GENERATION FUNCTION (One PDF per order) ----------------
function generateBulkPdf($groupedOrders) {
    // Start output buffering to capture HTML
    ob_start();
    generateBulkSlips($groupedOrders, PRINTER_SETTINGS['laser'], true, true);
    $html = ob_get_clean();
    
    // Configure Dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    // Generate filename for bulk download
    $filename = "bulk-packing-slips-" . date('Y-m-d-H-i-s') . ".pdf";
    
    // Output PDF for download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    header('Accept-Ranges: bytes');
    
    echo $dompdf->output();
    exit;
}

// ---------------- BULK SLIP GENERATION FUNCTION ----------------
function generateBulkSlips($groupedOrders, $printer, $forPdf = false, $isBulkDownload = false) {
    $isBulk = count($groupedOrders) > 1;
    
    // Adjust settings for PDF
    if ($forPdf) {
        $printer = array_merge($printer, [
            'margin' => '15mm',
            'padding' => '5mm',
            'width' => '100%'
        ]);
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
    <meta charset="utf-8">
    <title><?= $isBulk ? 'Bulk Packing Slips' : 'Packing Slip' ?></title>
    <style>
    body {
        font-family: DejaVu Sans, sans-serif;
        margin: <?= $printer['margin'] ?>;
        padding: <?= $printer['padding'] ?>;
        font-size: <?= $printer['font_size'] ?>;
        line-height: <?= $printer['line_height'] ?>;
    }
    .slip-container {
        width: 100%;
    }
    .slip {
        width: <?= $printer['width'] ?>;
        padding: <?= $printer['padding'] ?>;
        margin: 0 auto 20px auto;
        <?= ($isBulk || $forPdf) ? 'page-break-after: always;' : '' ?>
    }
    .title {
        font-size:calc(<?= $printer['font_size'] ?> * 1.5);
        font-weight:bold;
        text-align:center;
        margin-bottom:10px;
    }
    table { width:100%; border-collapse:collapse; }
    .table-fixed th, .table-fixed td {
        padding:4px;
        font-size: <?= $printer['table_font_size'] ?>;
        word-wrap:break-word;
    }
    .table-bordered th, .table-bordered td { border:1px solid #000; }
    hr { border:1px solid #000; margin:5px 0; }
    .text-center { text-align:center; }
    .mt-3 { margin-top:10px; }
    .mt-4 { margin-top:15px; }
    .bulk-header {
        text-align: center;
        margin-bottom: 20px;
        padding: 10px;
        background: #f0f0f0;
        border-radius: 5px;
    }
    .bulk-actions {
        text-align: center;
        margin: 20px 0;
    }
    .btn {
        display: inline-block;
        padding: 10px 20px;
        margin: 0 10px;
        background: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 5px;
        border: none;
        cursor: pointer;
    }
    .btn:hover {
        background: #0056b3;
    }
    .btn-print {
        background: #28a745;
    }
    .btn-print:hover {
        background: #1e7e34;
    }
    @media print {
        .bulk-actions { display:none; }
        .slip { margin-bottom: 0; }
    }
    </style>
    </head>
    <body>
    <div class="slip-container">
    
    <?php if ($isBulk && !$forPdf && !$isBulkDownload): ?>
    <div class="bulk-header">
        <h2>Bulk Packing Slips</h2>
        <p>Total Orders: <?= count($groupedOrders) ?> | Printed: <?= date("Y-m-d H:i:s") ?></p>
        <div class="bulk-actions">
            <button onclick="window.location.href='?orders=<?= implode(',', array_keys($groupedOrders)) ?>&download=pdf'" 
                    class="btn">
                📄 Download All as PDF
            </button>
            <button onclick="window.print()" 
                    class="btn btn-print">
                🖨️ Print All
            </button>
        </div>
    </div>
    <?php endif; ?>

    <?php
    $slipCount = 0;
    foreach ($groupedOrders as $orderNumber => $orders):
        $slipCount++;
        $order = $orders[0];
        $billing = json_decode($order['billing_address'] ?? "{}", true);
        $shipping = json_decode($order['shipping_address'] ?? "{}", true);
        $total = $order['total_price'] ?? 0;
        $shippingPrice = $order['shipping_price'] ?? 0;
        $date = $order['created_at'] ?? date("Y-m-d H:i:s");
        $printedAt = date("Y-m-d H:i:s");
    ?>
    
    <div class="slip">
        <?php if ($isBulk && !$forPdf && !$isBulkDownload): ?>
        <div style="text-align: right; font-size: 10px; margin-bottom: 5px;">
            Slip <?= $slipCount ?> of <?= count($groupedOrders) ?>
        </div>
        <?php endif; ?>

        <div class="title">Packing Slip<br>V-Fran</div>

        <table class="table-fixed">
        <tr>
        <td width="50%">
        <strong>Ship From</strong><br>
        V-Fran<br>
        23 Business Street, City, State 2345
        </td>
        <td width="50%">
        <strong>Order Information</strong><br>
        Order Number: <?= htmlspecialchars($orderNumber) ?><br>
        Date: <?= htmlspecialchars($date) ?>
        </td>
        </tr>
        </table>

        <hr>

        <table class="table-fixed">
        <tr>
        <td width="50%">
        <strong>Bill To:</strong><br>
        <?= formatAddress($billing) ?><br>
        <?php if (!empty($billing['phone'])): ?>Phone: <?= htmlspecialchars($billing['phone']) ?><br><?php endif; ?>
        <?php if (!empty($billing['email'])): ?>Email: <?= htmlspecialchars($billing['email']) ?><?php endif; ?>
        </td>
        <td width="50%">
        <strong>Ship To:</strong><br>
        <?= formatAddress($shipping) ?><br>
        <?php if (!empty($shipping['phone'])): ?>Phone: <?= htmlspecialchars($shipping['phone']) ?><br><?php endif; ?>
        <?php if (!empty($shipping['email'])): ?>Email: <?= htmlspecialchars($shipping['email']) ?><?php endif; ?>
        </td>
        </tr>
        </table>

        <p><strong>Shipping Carrier:</strong> N/A<br>
        <strong>Shipping Method:</strong> Standard</p>

        <p style="font-size: 14px; font-weight: bold; margin-top:15px; margin-bottom:5px;">Products</p>

        <table class="table-fixed table-bordered">
        <thead>
        <tr>
        <th style="width:15%;">PID</th>
        <th style="width:15%;">VID</th>
        <th style="width:30%;">Product</th>
        <th style="width:10%;">Qty</th>
        <th style="width:15%;">Price</th>
        <th style="width:15%;">Total</th>
        </tr>
        </thead>
        <tbody>
        <?php 
        $grandTotal = 0;
        foreach ($orders as $row):
            $pid   = $row['product_id'] ?? '-';
            $vid   = $row['variant_id'] ?? '-';
            $name  = $row['product_name'] ?? '-';
            $qty   = $row['product_quantity'] ?? 1;
            $price = $row['product_price'] ?? 0;

            $lineTotal = $qty * $price;
            $grandTotal += $lineTotal;
        ?>
        <tr>
        <td><?= htmlspecialchars($pid) ?></td>
        <td><?= htmlspecialchars($vid) ?></td>
        <td><?= htmlspecialchars($name) ?></td>
        <td><?= $qty ?></td>
        <td>₹<?= number_format($price,2) ?></td>
        <td>₹<?= number_format($lineTotal,2) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
        <td colspan="5" style="text-align:right; font-weight:bold;">Shipping Price:</td>
        <td>₹<?= number_format($shippingPrice,2) ?></td>
        </tr>
        <tr>
        <td colspan="5" style="text-align:right; font-weight:bold;">Order Total:</td>
        <td style="font-weight:bold;">₹<?= number_format($total ?: ($grandTotal + $shippingPrice),2) ?></td>
        </tr>
        </tbody>
        </table>

        <div class="text-center mt-4"><strong>Thank You!</strong></div>
        <div class="section"><small>Printed: <?= $printedAt ?></small></div>
    </div>
    
    <?php endforeach; ?>
    
    <?php if (!$isBulk && !$forPdf && !$isBulkDownload): ?>
    <div class="bulk-actions">
        <button onclick="window.location.href='?id=<?= key($groupedOrders) ?>&download=pdf'" 
                class="btn">
            📄 Download PDF
        </button>
        <button onclick="window.print()" 
                class="btn btn-print">
            🖨️ Print
        </button>
    </div>
    <?php endif; ?>
    
    </div>

    <script>
    <?php if (!$isBulk && !$forPdf && !$isBulkDownload): ?>
    // Add keyboard shortcut for PDF download
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            window.location.href='?id=<?= key($groupedOrders) ?>&download=pdf';
        }
    });
    <?php elseif ($isBulk && !$forPdf && !$isBulkDownload): ?>
    // Auto-print for bulk orders
    window.onload = function() {
        setTimeout(() => {
            window.print();
        }, 500);
    };
    <?php endif; ?>
    </script>
    </body>
    </html>
    <?php
}

// ---------------- HELPER FUNCTION ----------------
function formatAddress($addr) {
    if (!$addr || !is_array($addr)) return "N/A";
    $out = [];
    foreach (['name','first_name','last_name','address1','address2','city','state','zip','country'] as $k) {
        if (!empty($addr[$k])) $out[] = $addr[$k];
    }
    return implode(", ", $out);
}
?>