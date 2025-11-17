<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$dbHost = "localhost";
$dbUser = "hotelpavieshpark_gifts";
$dbPass = "Developer@2025";
$dbName = "hotelpavieshpark_modern";

try {
    $db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    if ($db->connect_error) {
        throw new Exception("Connection failed: " . $db->connect_error);
    }
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Company information
define('COMPANY_NAME', 'V-Fran');
define('COMPANY_ADDRESS', '23 Business Street, City, State 2345');

// Universal Printer Configuration
define('DEFAULT_PRINTER_TYPE', 'thermal');
define('PRINTER_SETTINGS', [
    'thermal' => [
        'width' => '80mm',
        'font_size' => '8px',
        'margin' => '2mm 1mm',
        'table_font_size' => '7px',
        'line_height' => '1.1',
        'max_chars' => 42,
        'page_size' => 'custom',
        'padding' => '1mm',
        'paper_width' => '80mm',
        'paper_height' => 'auto'
    ],
    'inkjet' => [
        'width' => '210mm',
        'font_size' => '12px',
        'margin' => '10mm',
        'table_font_size' => '10px',
        'line_height' => '1.4',
        'max_chars' => 100,
        'page_size' => 'A4',
        'padding' => '3mm',
        'paper_width' => '210mm',
        'paper_height' => '297mm'
    ],
    'laser' => [
        'width' => '210mm',
        'font_size' => '11px',
        'margin' => '10mm',
        'table_font_size' => '9px',
        'line_height' => '1.3',
        'max_chars' => 100,
        'page_size' => 'A4',
        'padding' => '2mm',
        'paper_width' => '210mm',
        'paper_height' => '297mm'
    ]
]);

// Security functions
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Get printer settings based on type
function getPrinterSettings($printerType = null) {
    if (!$printerType) {
        $printerType = DEFAULT_PRINTER_TYPE;
    }
    
    if (!isset(PRINTER_SETTINGS[$printerType])) {
        $printerType = DEFAULT_PRINTER_TYPE;
    }
    
    return PRINTER_SETTINGS[$printerType];
}

// Initialize database tables
function initDatabase($db) {
    $queries = [
        "CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(50) UNIQUE,
            order_number VARCHAR(50),
            customer_first_name VARCHAR(100),
            customer_last_name VARCHAR(100),
            customer_email VARCHAR(100),
            phone_number VARCHAR(20),
            shipping_address TEXT,
            billing_address TEXT,
            product_id VARCHAR(50),
            variant_id VARCHAR(50),
            product_name VARCHAR(255),
            product_quantity INT,
            product_price DECIMAL(10,2),
            total_price DECIMAL(10,2),
            order_date DATETIME,
            order_notes TEXT,
            printed BOOLEAN DEFAULT FALSE,
            printer_type VARCHAR(20) DEFAULT 'thermal',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    
    foreach ($queries as $query) {
        if (!$db->query($query)) {
            error_log("Database error: " . $db->error);
        }
    }
}

// Initialize database
initDatabase($db);

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['fetch_shopify_data'])) {
        handleShopifyImport($db);
    }
} else {
    if (isset($_GET['action'])) {
        handleAction($db);
    } else {
        showMainInterface($db);
    }
}

function handleAction($db) {
    $action = sanitizeInput($_GET['action']);
    $id = isset($_GET['id']) ? sanitizeInput($_GET['id']) : null;
    $printerType = isset($_GET['printer']) ? sanitizeInput($_GET['printer']) : DEFAULT_PRINTER_TYPE;
    
    switch ($action) {
        case 'view_shopify_data':
            showShopifyData($db);
            break;
            
        case 'test_shopify_data':
            header('Content-Type: application/json');
            echo json_encode(getShopifyData($db), JSON_PRETTY_PRINT);
            exit;
            
        case 'print':
            if ($id) {
                printOrder($db, $id, $printerType);
            }
            break;

        case 'download_pdf':
            if ($id) {
                downloadOrderPDF($db, $id, $printerType);
            }
            break;
            
        case 'mark_printed':
            if ($id) {
                $stmt = $db->prepare("UPDATE orders SET printed = 1 WHERE order_id = ?");
                $stmt->bind_param('s', $id);
                $stmt->execute();
                $stmt->close();
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            }
            break;
            
        case 'delete':
            if ($id) {
                $stmt = $db->prepare("DELETE FROM orders WHERE order_id = ?");
                $stmt->bind_param('s', $id);
                $stmt->execute();
                $stmt->close();
                header("Location: " . $_SERVER['PHP_SELF']);
                exit;
            }
            break;
            
        default:
            showMainInterface($db);
            break;
    }
}

function handleShopifyImport($db) {
    $shopifyData = getShopifyData($db);
    $importCount = 0;
    
    foreach ($shopifyData as $row) {
        $orderId = uniqid();
        $orderNumber = isset($row['order_number']) ? substr($row['order_number'], 0, 50) : 'SHOP-' . substr(uniqid(), -6);
        
        // Truncate data to fit database column sizes
        $firstName = isset($row['customer_first_name']) ? substr($row['customer_first_name'], 0, 100) : '';
        $lastName = isset($row['customer_last_name']) ? substr($row['customer_last_name'], 0, 100) : '';
        $email = isset($row['customer_email']) ? substr($row['customer_email'], 0, 100) : '';
        $phone = isset($row['phone_number']) ? substr($row['phone_number'], 0, 20) : '';
        
        $shippingAddr = isset($row['shipping_address']) ? $row['shipping_address'] : '';
        $billingAddr = isset($row['billing_address']) ? $row['billing_address'] : '';
        $totalPrice = isset($row['total_price']) ? floatval($row['total_price']) : 0;
        $orderDate = isset($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s');
        
        // Use prepared statements to prevent SQL injection
        $stmt = $db->prepare("INSERT INTO orders (
            order_id, order_number, customer_first_name, customer_last_name, 
            customer_email, phone_number, shipping_address, billing_address,
            total_price, order_date, order_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $orderNotes = 'Imported from Shopify';
            $stmt->bind_param('ssssssssdss', 
                $orderId, $orderNumber, $firstName, $lastName,
                $email, $phone, $shippingAddr, $billingAddr,
                $totalPrice, $orderDate, $orderNotes
            );
            
            if ($stmt->execute()) {
                $importCount++;
            } else {
                error_log("Failed to insert order: " . $stmt->error);
            }
            $stmt->close();
        } else {
            error_log("Failed to prepare statement: " . $db->error);
        }
    }
    
    $_SESSION['success'] = "Imported $importCount orders from Shopify";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

function getShopifyData($db) {
    $data = [];
    $query = "SELECT * FROM custom_orders ORDER BY created_at DESC LIMIT 50";
    $result = $db->query($query);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    
    return $data;
}

function showMainInterface($db) {
    $orders = [];
    $query = "SELECT * FROM orders ORDER BY printed ASC, order_date DESC LIMIT 50";
    $result = $db->query($query);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title><?php echo COMPANY_NAME; ?> - Order Management</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            .table-container { overflow-x: auto; }
            .action-btn { margin-right: 5px; }
            .actions-cell {
                text-align: center;
                white-space: nowrap;
            }
            .action-buttons {
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 5px;
            }
            .printer-dropdown {
                min-width: 120px;
            }
        </style>
    </head>
    <body>
        <div class="container-fluid">
            <header class="py-4 mb-4 border-bottom">
                <div class="d-flex justify-content-between align-items-center">
                    <h1><?php echo COMPANY_NAME; ?> Order Management</h1>
                    <div class="d-flex">
                        <a href="?action=view_shopify_data" class="btn btn-info me-2">
                            <i class="fas fa-database"></i> View Shopify Data
                        </a>
                        <a href="?action=test_shopify_data" class="btn btn-secondary me-2" target="_blank">
                            <i class="fas fa-code"></i> Test Data
                        </a>
                        <form method="post" class="d-inline">
                            <button type="submit" name="fetch_shopify_data" class="btn btn-warning">
                                <i class="fas fa-download"></i> Import from Shopify
                            </button>
                        </form>
                    </div>
                </div>
            </header>
            
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="table-container">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Order Number</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="7" class="text-center">No orders found</td></tr>
                        <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_first_name'] . ' ' . $order['customer_last_name']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_email']); ?></td>
                            <td>₹<?php echo number_format($order['total_price'], 2); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($order['order_date'])); ?></td>
                            <td>
                                <?php if ($order['printed']): ?>
                                    <span class="badge bg-success">Printed</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <div class="action-buttons">
                                    <!-- Print Dropdown -->
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" 
                                                data-bs-toggle="dropdown" aria-expanded="false" title="Print Options">
                                            <i class="fas fa-print"></i>
                                        </button>
                                        <ul class="dropdown-menu printer-dropdown">
                                            <li><h6 class="dropdown-header">Select Printer Type</h6></li>
                                            <li><a class="dropdown-item" href="?action=print&id=<?php echo urlencode($order['order_id']); ?>&printer=thermal" target="_blank">
                                                <i class="fas fa-receipt"></i> Thermal Printer
                                            </a></li>
                                            <li><a class="dropdown-item" href="?action=print&id=<?php echo urlencode($order['order_id']); ?>&printer=inkjet" target="_blank">
                                                <i class="fas fa-print"></i> Inkjet Printer
                                            </a></li>
                                            <li><a class="dropdown-item" href="?action=print&id=<?php echo urlencode($order['order_id']); ?>&printer=laser" target="_blank">
                                                <i class="fas fa-print"></i> Laser Printer
                                            </a></li>
                                        </ul>
                                    </div>
                                    
                                    <!-- Download PDF Dropdown -->
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-success dropdown-toggle" type="button" 
                                                data-bs-toggle="dropdown" aria-expanded="false" title="Download Options">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <ul class="dropdown-menu printer-dropdown">
                                            <li><h6 class="dropdown-header">Download Format</h6></li>
                                            <li><a class="dropdown-item" href="?action=download_pdf&id=<?php echo urlencode($order['order_id']); ?>&printer=thermal">
                                                <i class="fas fa-file-pdf"></i> Thermal Format
                                            </a></li>
                                            <li><a class="dropdown-item" href="?action=download_pdf&id=<?php echo urlencode($order['order_id']); ?>&printer=inkjet">
                                                <i class="fas fa-file-pdf"></i> Inkjet Format
                                            </a></li>
                                            <li><a class="dropdown-item" href="?action=download_pdf&id=<?php echo urlencode($order['order_id']); ?>&printer=laser">
                                                <i class="fas fa-file-pdf"></i> Laser Format
                                            </a></li>
                                        </ul>
                                    </div>
                                    
                                    <?php if (!$order['printed']): ?>
                                    <a href="?action=mark_printed&id=<?php echo urlencode($order['order_id']); ?>" 
                                       class="btn btn-sm btn-outline-info" title="Mark Printed">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="?action=delete&id=<?php echo urlencode($order['order_id']); ?>" 
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirm('Delete this order?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}

function showShopifyData($db) {
    $data = getShopifyData($db);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Shopify Data</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-4">
            <div class="d-flex justify-content-between mb-4">
                <h1>Shopify Webhook Data</h1>
                <a href="?" class="btn btn-secondary">Back to Orders</a>
            </div>
            
            <?php if (empty($data)): ?>
            <div class="alert alert-warning">No Shopify data found</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order Number</th>
                            <th>Customer Name</th>
                            <th>Email</th>
                            <th>Total Price</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['id'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['order_number'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars(($row['customer_first_name'] ?? '') . ' ' . ($row['customer_last_name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars($row['customer_email'] ?? ''); ?></td>
                            <td>₹<?php echo number_format($row['total_price'] ?? 0, 2); ?></td>
                            <td><?php echo htmlspecialchars($row['created_at'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
}

// Universal Print Function with Printer Type Support
function printOrder($db, $orderId, $printerType = 'thermal') {
    // Use prepared statement for security
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->bind_param('s', $orderId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if (!$result || $result->num_rows === 0) {
        die("Order not found");
    }
    
    $order = $result->fetch_assoc();
    $stmt->close();
    
    // Update with prepared statement
    $updateStmt = $db->prepare("UPDATE orders SET printed = 1, printer_type = ? WHERE order_id = ?");
    $updateStmt->bind_param('ss', $printerType, $orderId);
    $updateStmt->execute();
    $updateStmt->close();

    // Get printer settings - FIX: This was missing
    $settings = getPrinterSettings($printerType);

    // Function to parse address data (handles both JSON and plain text)
    function parseAddress($addressData) {
        if (empty($addressData)) return '';
        
        $decoded = json_decode($addressData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $address = '';
            if (isset($decoded['address1'])) $address .= $decoded['address1'] . "\n";
            if (isset($decoded['address2']) && !empty($decoded['address2'])) $address .= $decoded['address2'] . "\n";
            if (isset($decoded['city'])) $address .= $decoded['city'];
            if (isset($decoded['province']) && !empty($decoded['province'])) $address .= ', ' . $decoded['province'];
            if (isset($decoded['zip'])) $address .= ' - ' . $decoded['zip'] . "\n";
            if (isset($decoded['country'])) $address .= $decoded['country'];
            return trim($address);
        }
        
        return $addressData;
    }

    // Function to truncate text for thermal printers
    function truncateText($text, $maxLength) {
        return (strlen($text) > $maxLength) ? substr($text, 0, $maxLength - 3) . '...' : $text;
    }

    // Parse addresses
    $shippingAddress = parseAddress($order['shipping_address']);
    $billingAddress = parseAddress($order['billing_address']) ?: $shippingAddress;

    // Get product data
    $items = [];
    
    if (!empty($order['product_name'])) {
        $items[] = [
            'product_id'       => $order['product_id'] ?: 'N/A',
            'variant_id'       => $order['variant_id'] ?: 'N/A',
            'product_name'     => $order['product_name'],
            'product_quantity' => $order['product_quantity'] ?: 1,
            'product_price'    => $order['product_price'] ?: 0
        ];
    } else {
        // FIX: Use prepared statement here too
        $shopifyStmt = $db->prepare("SELECT * FROM custom_orders WHERE order_number = ? LIMIT 1");
        $shopifyStmt->bind_param('s', $order['order_number']);
        $shopifyStmt->execute();
        $shopifyResult = $shopifyStmt->get_result();
        
        if ($shopifyResult && $shopifyResult->num_rows > 0) {
            $shopifyOrder = $shopifyResult->fetch_assoc();
            
            $items[] = [
                'product_id'       => $shopifyOrder['product_id'] ?? 'N/A',
                'variant_id'       => $shopifyOrder['variant_id'] ?? 'N/A', 
                'product_name'     => $shopifyOrder['product_name'] ?? $shopifyOrder['line_items'] ?? 'Product',
                'product_quantity' => $shopifyOrder['product_quantity'] ?? 1,
                'product_price'    => $shopifyOrder['product_price'] ?? $order['total_price']
            ];
        }
        $shopifyStmt->close();
    }

    if (empty($items)) {
        $items[] = [
            'product_id'       => 'N/A',
            'variant_id'       => 'N/A',
            'product_name'     => 'Order Item',
            'product_quantity' => 1,
            'product_price'    => $order['total_price']
        ];
    }

    // Generate CSS based on printer type
    $css = generatePrinterCSS($printerType, $settings);
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Packing Slip #<?php echo htmlspecialchars($order['order_number']); ?></title>
        <style><?php echo $css; ?></style>
    </head>
    <body>
        <div class="slip-container">
            <div class="header">
                <div class="company-name"><?php echo COMPANY_NAME; ?></div>
                <div class="document-title">PACKING SLIP</div>
                <?php if ($printerType !== 'thermal'): ?>
                <div class="company-address"><?php echo COMPANY_ADDRESS; ?></div>
                <?php endif; ?>
            </div>

            <div class="order-info">
                <div class="info-row">
                    <span class="label">Order:</span>
                    <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Date:</span>
                    <span class="value"><?php echo date('Y-m-d H:i', strtotime($order['order_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Printer:</span>
                    <span class="value"><?php echo ucfirst($printerType); ?></span>
                </div>
            </div>

            <div class="customer-section">
                <div class="section-title">Customer Information</div>
                <div class="customer-name">
                    <?php echo htmlspecialchars($order['customer_first_name'] . ' ' . $order['customer_last_name']); ?>
                </div>
                <div class="customer-contact">
                    <?php if ($printerType === 'thermal'): ?>
                        <div><?php echo truncateText($order['customer_email'], $settings['max_chars']); ?></div>
                        <div><?php echo htmlspecialchars($order['phone_number']); ?></div>
                    <?php else: ?>
                        <div>Email: <?php echo htmlspecialchars($order['customer_email']); ?></div>
                        <div>Phone: <?php echo htmlspecialchars($order['phone_number']); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($printerType !== 'thermal' || !empty($shippingAddress)): ?>
            <div class="address-section">
                <?php if ($printerType === 'thermal'): ?>
                    <div class="section-title">Ship To</div>
                    <div class="address-text">
                        <?php 
                        $lines = explode("\n", $shippingAddress);
                        foreach ($lines as $line) {
                            echo truncateText(trim($line), $settings['max_chars']) . "\n";
                        }
                        ?>
                    </div>
                <?php else: ?>
                    <div class="address-columns">
                        <div class="column">
                            <div class="section-title">Ship To</div>
                            <div class="address-text"><?php echo htmlspecialchars($shippingAddress); ?></div>
                        </div>
                        <div class="column">
                            <div class="section-title">Bill To</div>
                            <div class="address-text"><?php echo htmlspecialchars($billingAddress); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="products-section">
                <div class="section-title">Products</div>
                <?php if ($printerType === 'thermal'): ?>
                    <?php foreach ($items as $item): ?>
                    <div class="thermal-product">
                        <div class="product-name"><?php echo truncateText(htmlspecialchars($item['product_name']), $settings['max_chars'] - 8); ?></div>
                        <div class="product-details">
                            Qty: <?php echo $item['product_quantity']; ?> × ₹<?php echo number_format($item['product_price'], 2); ?> = ₹<?php echo number_format($item['product_price'] * $item['product_quantity'], 2); ?>
                        </div>
                        <?php if ($item['product_id'] !== 'N/A'): ?>
                        <div class="product-ids">ID: <?php echo htmlspecialchars($item['product_id']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>ID</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['product_id']); ?></td>
                                <td><?php echo $item['product_quantity']; ?></td>
                                <td>₹<?php echo number_format($item['product_price'], 2); ?></td>
                                <td>₹<?php echo number_format($item['product_price'] * $item['product_quantity'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="total-section">
                <div class="total-line">
                    <span class="total-label">TOTAL:</span>
                    <span class="total-amount">₹<?php echo number_format($order['total_price'], 2); ?></span>
                </div>
            </div>

            <div class="footer">
                <div class="thank-you">Thank You!</div>
                <?php if ($printerType === 'thermal'): ?>
                <div class="print-info">Printed: <?php echo date('Y-m-d H:i:s'); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="no-print controls">
            <button onclick="window.print()" class="print-btn">Print Now</button>
            <button onclick="window.close()" class="close-btn">Close</button>
        </div>

        <script>
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            };
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Generate CSS based on printer type
function generatePrinterCSS($printerType, $settings) {
    $baseCSS = "
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Courier New', monospace; 
            font-size: {$settings['font_size']}; 
            line-height: {$settings['line_height']};
            margin: {$settings['margin']};
            width: {$settings['width']};
            max-width: {$settings['width']};
        }
        
        @page { 
            size: {$settings['page_size']}; 
            margin: {$settings['margin']};
        }
        
        .slip-container { 
            width: 100%; 
            padding: {$settings['padding']};
        }
        
        .header { 
            text-align: center; 
            margin-bottom: 15px; 
            border-bottom: 2px solid #000; 
            padding-bottom: 10px; 
        }
        
        .company-name { 
            font-weight: bold; 
            font-size: 1.2em; 
        }
        
        .document-title { 
            font-weight: bold; 
            margin: 5px 0; 
        }
        
        .section-title { 
            font-weight: bold; 
            margin: 10px 0 5px 0; 
            border-bottom: 1px solid #333; 
        }
        
        .order-info { 
            margin: 10px 0; 
        }
        
        .info-row { 
            margin: 3px 0; 
        }
        
        .label { 
            font-weight: bold; 
        }
        
        .customer-section { 
            margin: 15px 0; 
        }
        
        .customer-name { 
            font-weight: bold; 
            margin: 5px 0; 
        }
        
        .products-section { 
            margin: 15px 0; 
        }
        
        .total-section { 
            margin: 15px 0; 
            border-top: 2px solid #000; 
            padding-top: 10px; 
        }
        
        .total-line { 
            display: flex; 
            justify-content: space-between; 
            font-weight: bold; 
            font-size: 1.1em; 
        }
        
        .footer { 
            text-align: center; 
            margin-top: 20px; 
        }
        
        .thank-you { 
            font-weight: bold; 
            font-size: 1.1em; 
        }
        
        .no-print { 
            display: block; 
            text-align: center; 
            margin: 20px 0; 
        }
        
        .controls button { 
            padding: 10px 20px; 
            margin: 0 10px; 
            border: 1px solid #ccc; 
            background: #f8f9fa; 
            cursor: pointer; 
            border-radius: 4px; 
        }
        
        @media print { 
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    ";

    // Printer-specific styles
    if ($printerType === 'thermal') {
        $baseCSS .= "
            body { 
                font-family: 'Courier New', monospace; 
                background: white;
                color: black;
            }
            
            .header { 
                border-bottom: 1px solid #000; 
            }
            
            .thermal-product { 
                margin: 8px 0; 
                padding: 5px 0; 
                border-bottom: 1px dashed #666; 
            }
            
            .product-name { 
                font-weight: bold; 
            }
            
            .product-details, .product-ids { 
                font-size: 0.9em; 
                margin: 2px 0; 
            }
            
            .address-text { 
                white-space: pre-line; 
                font-size: 0.9em; 
            }
            
            .print-info { 
                font-size: 0.8em; 
                margin-top: 10px; 
            }
            
            @page { 
                size: 80mm auto; 
                margin: 2mm; 
            }
        ";
    } elseif ($printerType === 'inkjet') {
        $baseCSS .= "
            body { 
                font-family: Arial, sans-serif; 
                color: #000; 
            }
            
            .address-columns { 
                display: flex; 
                justify-content: space-between; 
                margin: 15px 0; 
            }
            
            .column { 
                width: 48%; 
            }
            
            .products-table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 10px 0; 
            }
            
            .products-table th, .products-table td { 
                border: 1px solid #ccc; 
                padding: 8px; 
                text-align: left; 
                font-size: {$settings['table_font_size']}; 
            }
            
            .products-table th { 
                background-color: #f0f0f0; 
                font-weight: bold; 
            }
            
            .address-text { 
                white-space: pre-line; 
                line-height: 1.3; 
            }
            
            .company-address { 
                margin: 5px 0; 
                font-size: 0.9em; 
            }
        ";
    } elseif ($printerType === 'laser') {
        $baseCSS .= "
            body { 
                font-family: 'Times New Roman', serif; 
                color: #000; 
            }
            
            .header { 
                border-bottom: 3px solid #000; 
            }
            
            .company-name { 
                font-size: 1.4em; 
            }
            
            .address-columns { 
                display: flex; 
                justify-content: space-between; 
                margin: 15px 0; 
            }
            
            .column { 
                width: 48%; 
            }
            
            .products-table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 10px 0; 
            }
            
            .products-table th, .products-table td { 
                border: 1px solid #000; 
                padding: 6px; 
                text-align: left; 
                font-size: {$settings['table_font_size']}; 
            }
            
            .products-table th { 
                background-color: #e8e8e8; 
                font-weight: bold; 
            }
            
            .address-text { 
                white-space: pre-line; 
                line-height: 1.2; 
            }
            
            .company-address { 
                margin: 8px 0; 
            }
            
            .section-title { 
                border-bottom: 2px solid #000; 
                font-size: 1.1em; 
            }
        ";
    }

    return $baseCSS;
}

// Enhanced PDF Download Function
function downloadOrderPDF($db, $orderId, $printerType = 'thermal') {
    // Use prepared statement for security
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->bind_param('s', $orderId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if (!$result || $result->num_rows === 0) {
        die("Order not found");
    }
    
    $order = $result->fetch_assoc();
    $stmt->close();
    
    // Update with prepared statement
    $updateStmt = $db->prepare("UPDATE orders SET printed = 1, printer_type = ? WHERE order_id = ?");
    $updateStmt->bind_param('ss', $printerType, $orderId);
    $updateStmt->execute();
    $updateStmt->close();

    // Get printer settings - FIX: This was missing
    $settings = getPrinterSettings($printerType);

    // Function to parse address data
    function parseAddress($addressData) {
        if (empty($addressData)) return '';
        
        $decoded = json_decode($addressData, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $address = '';
            if (isset($decoded['address1'])) $address .= $decoded['address1'] . "\n";
            if (isset($decoded['address2']) && !empty($decoded['address2'])) $address .= $decoded['address2'] . "\n";
            if (isset($decoded['city'])) $address .= $decoded['city'];
            if (isset($decoded['province']) && !empty($decoded['province'])) $address .= ', ' . $decoded['province'];
            if (isset($decoded['zip'])) $address .= ' - ' . $decoded['zip'] . "\n";
            if (isset($decoded['country'])) $address .= $decoded['country'];
            return trim($address);
        }
        
        return $addressData;
    }

    // Parse addresses
    $shippingAddress = parseAddress($order['shipping_address']);
    $billingAddress = parseAddress($order['billing_address']) ?: $shippingAddress;

    // Get product data - same logic as print function
    $items = [];
    
    if (!empty($order['product_name'])) {
        $items[] = [
            'product_id'       => $order['product_id'] ?: 'N/A',
            'variant_id'       => $order['variant_id'] ?: 'N/A',
            'product_name'     => $order['product_name'],
            'product_quantity' => $order['product_quantity'] ?: 1,
            'product_price'    => $order['product_price'] ?: 0
        ];
    } else {
        // FIX: Use prepared statement here too
        $shopifyStmt = $db->prepare("SELECT * FROM custom_orders WHERE order_number = ? LIMIT 1");
        $shopifyStmt->bind_param('s', $order['order_number']);
        $shopifyStmt->execute();
        $shopifyResult = $shopifyStmt->get_result();
        
        if ($shopifyResult && $shopifyResult->num_rows > 0) {
            $shopifyOrder = $shopifyResult->fetch_assoc();
            
            $items[] = [
                'product_id'       => $shopifyOrder['product_id'] ?? 'N/A',
                'variant_id'       => $shopifyOrder['variant_id'] ?? 'N/A', 
                'product_name'     => $shopifyOrder['product_name'] ?? $shopifyOrder['line_items'] ?? 'Product',
                'product_quantity' => $shopifyOrder['product_quantity'] ?? 1,
                'product_price'    => $shopifyOrder['product_price'] ?? $order['total_price']
            ];
        }
        $shopifyStmt->close();
    }

    if (empty($items)) {
        $items[] = [
            'product_id'       => 'N/A',
            'variant_id'       => 'N/A',
            'product_name'     => 'Order Item',
            'product_quantity' => 1,
            'product_price'    => $order['total_price']
        ];
    }

    // Generate HTML content for PDF
    $html = generatePDFContent($order, $items, $printerType, $settings, $shippingAddress, $billingAddress);
    
    // Set headers for HTML download (can be converted to PDF later)
    $filename = "packing-slip-" . $order['order_number'] . "-" . $printerType . ".html";
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    
    echo $html;
    exit;
}

// Enhanced PDF Content Generator
function generatePDFContent($order, $items, $printerType, $settings, $shippingAddress, $billingAddress) {
    // Function to truncate text for thermal printers
    function truncateText($text, $maxLength) {
        return (strlen($text) > $maxLength) ? substr($text, 0, $maxLength - 3) . '...' : $text;
    }

    // Generate CSS
    $css = generatePrinterCSS($printerType, $settings);

    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Packing Slip #<?php echo htmlspecialchars($order['order_number']); ?> - <?php echo ucfirst($printerType); ?> Format</title>
        <style><?php echo $css; ?></style>
    </head>
    <body>
        <div class="slip-container">
            <div class="header">
                <div class="company-name"><?php echo COMPANY_NAME; ?></div>
                <div class="document-title">PACKING SLIP</div>
                <?php if ($printerType !== 'thermal'): ?>
                <div class="company-address"><?php echo COMPANY_ADDRESS; ?></div>
                <?php endif; ?>
            </div>

            <div class="order-info">
                <div class="info-row">
                    <span class="label">Order:</span>
                    <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Date:</span>
                    <span class="value"><?php echo date('Y-m-d H:i', strtotime($order['order_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Format:</span>
                    <span class="value"><?php echo ucfirst($printerType); ?> Printer</span>
                </div>
            </div>

            <div class="customer-section">
                <div class="section-title">Customer Information</div>
                <div class="customer-name">
                    <?php echo htmlspecialchars($order['customer_first_name'] . ' ' . $order['customer_last_name']); ?>
                </div>
                <div class="customer-contact">
                    <?php if ($printerType === 'thermal'): ?>
                        <div><?php echo truncateText($order['customer_email'], $settings['max_chars']); ?></div>
                        <div><?php echo htmlspecialchars($order['phone_number']); ?></div>
                    <?php else: ?>
                        <div>Email: <?php echo htmlspecialchars($order['customer_email']); ?></div>
                        <div>Phone: <?php echo htmlspecialchars($order['phone_number']); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($printerType !== 'thermal' || !empty($shippingAddress)): ?>
            <div class="address-section">
                <?php if ($printerType === 'thermal'): ?>
                    <div class="section-title">Ship To</div>
                    <div class="address-text">
                        <?php 
                        $lines = explode("\n", $shippingAddress);
                        foreach ($lines as $line) {
                            echo truncateText(trim($line), $settings['max_chars']) . "\n";
                        }
                        ?>
                    </div>
                <?php else: ?>
                    <div class="address-columns">
                        <div class="column">
                            <div class="section-title">Ship To</div>
                            <div class="address-text"><?php echo htmlspecialchars($shippingAddress); ?></div>
                        </div>
                        <div class="column">
                            <div class="section-title">Bill To</div>
                            <div class="address-text"><?php echo htmlspecialchars($billingAddress); ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="products-section">
                <div class="section-title">Products</div>
                <?php if ($printerType === 'thermal'): ?>
                    <?php foreach ($items as $item): ?>
                    <div class="thermal-product">
                        <div class="product-name"><?php echo truncateText(htmlspecialchars($item['product_name']), $settings['max_chars'] - 8); ?></div>
                        <div class="product-details">
                            Qty: <?php echo $item['product_quantity']; ?> × ₹<?php echo number_format($item['product_price'], 2); ?> = ₹<?php echo number_format($item['product_price'] * $item['product_quantity'], 2); ?>
                        </div>
                        <?php if ($item['product_id'] !== 'N/A'): ?>
                        <div class="product-ids">ID: <?php echo htmlspecialchars($item['product_id']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>ID</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['product_id']); ?></td>
                                <td><?php echo $item['product_quantity']; ?></td>
                                <td>₹<?php echo number_format($item['product_price'], 2); ?></td>
                                <td>₹<?php echo number_format($item['product_price'] * $item['product_quantity'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="total-section">
                <div class="total-line">
                    <span class="total-label">TOTAL:</span>
                    <span class="total-amount">₹<?php echo number_format($order['total_price'], 2); ?></span>
                </div>
            </div>

            <div class="footer">
                <div class="thank-you">Thank You for Your Order!</div>
                <div class="print-info">
                    Generated: <?php echo date('Y-m-d H:i:s'); ?> | 
                    Format: <?php echo ucfirst($printerType); ?> Printer |
                    Order: <?php echo htmlspecialchars($order['order_number']); ?>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    return ob_get_clean();
}
?>