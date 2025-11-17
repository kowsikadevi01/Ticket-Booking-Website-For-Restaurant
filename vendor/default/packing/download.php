<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'hotelpavieshpark_gifts');
define('DB_PASS', 'Developer@2025');
define('DB_NAME', 'hotelpavieshpark_modern');

// Company details
define('COMPANY_NAME', 'V-Fran');
define('COMPANY_ADDRESS', 'Karuveppampatti,Tiruchengode,<br>Namakkal-637201');
define('COMPANY_GST', '29AAAAA0000A1Z5');
define('COMPANY_STATE', 'Tamil Nadu');
define('COMPANY_STATE_CODE', '33');
define('COMPANY_PHONE', '+91 9876543210');
define('COMPANY_PAN', 'AAAAA0000A');

// Bank Details
define('BANK_NAME', 'State Bank of India');
define('BANK_ACCOUNT', '1234567890123456');
define('BANK_BRANCH', 'Tiruchengode Branch');
define('BANK_IFSC', 'SBIN0001234');

// Terms & Conditions
define('TERMS_CONDITIONS', 'Payment due within 30 days. Interest @24% p.a. will be charged on overdue amounts. Goods once sold will not be taken back or exchanged. Subject to Tiruchengode Jurisdiction only.');

// Printer Configuration
define('DEFAULT_PRINTER_TYPE', 'thermal');
define('PRINTER_SETTINGS', [
    'thermal' => [
        'width' => '80mm',
        'font_size' => '8px',
        'margin' => '2mm 1mm',
        'table_font_size' => '7px',
        'line_height' => '1.1',
        'max_chars' => 42,
        'page_size' => 'A4',
        'padding' => '1mm'
    ],
    'inkjet' => [
        'width' => '210mm',
        'font_size' => '12px',
        'margin' => '10mm',
        'table_font_size' => '10px',
        'line_height' => '1.4',
        'max_chars' => 100,
        'page_size' => 'A4',
        'padding' => '3mm'
    ],
    'laser' => [
        'width' => '210mm',
        'font_size' => '11px',
        'margin' => '10mm',
        'table_font_size' => '9px',
        'line_height' => '1.3',
        'max_chars' => 100,
        'page_size' => 'A4',
        'padding' => '2mm'
    ]
]);

// Database connection
try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($db->connect_error) {
        throw new Exception("Database connection failed: " . $db->connect_error);
    }
    $db->set_charset("utf8");
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

// Security functions
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Number to words function (Indian format)
function numberToWords($number) {
    // ... (keep your existing numberToWords function) ...
    $hyphen      = '-';
    $hundred     = ' Hundred ';
    $digits     = array('Zero', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine');
    $levels     = array('', 'Thousand', 'Lakh', 'Crore');

    if ($number == 0) {
        return 'Zero';
    }

    $result = '';
    $numStr = (string) $number;
    $numLength = strlen($numStr);

    if ($numLength <= 3) {
        $hundreds = (int) ($number / 100);
        $tens_units = $number % 100;

        if ($hundreds) {
            $result .= $digits[$hundreds] . ' Hundred ';
        }
        if ($tens_units) {
            if ($tens_units < 10) {
                $result .= $digits[$tens_units] . ' ';
            } elseif ($tens_units < 20) {
                $teens = array('Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
                $result .= $teens[$tens_units - 10] . ' ';
            } else {
                $tens = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
                $unit = $tens_units % 10;
                $result .= $tens[(int)($tens_units / 10)] . ' ';
                if ($unit) {
                    $result .= $digits[$unit] . ' ';
                }
            }
        }
    } else {
        $crores = (int) ($number / 10000000);
        $lakhs = (int) (($number % 10000000) / 100000);
        $thousands = (int) (($number % 100000) / 1000);
        $hundreds = (int) (($number % 1000) / 100);
        $tens_units = $number % 100;

        if ($crores) {
            $result .= numberToWords($crores) . ' Crore ';
        }
        if ($lakhs) {
            $result .= numberToWords($lakhs) . ' Lakh ';
        }
        if ($thousands) {
            $result .= numberToWords($thousands) . ' Thousand ';
        }
        if ($hundreds) {
            $result .= $digits[$hundreds] . ' Hundred ';
        }
        if ($tens_units) {
            if ($tens_units < 10) {
                $result .= $digits[$tens_units] . ' ';
            } elseif ($tens_units < 20) {
                $teens = array('Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
                $result .= $teens[$tens_units - 10] . ' ';
            } else {
                $tens = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
                $unit = $tens_units % 10;
                $result .= $tens[(int)($tens_units / 10)] . ' ';
                if ($unit) {
                    $result .= $digits[$unit] . ' ';
                }
            }
        }
    }
    return trim($result);
}

// Address parsing function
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

// Handle download requests
if (isset($_GET['orders'])) {
    // Bulk download - FIXED: Use DEFAULT_PRINTER_TYPE instead of 'laser'
    $orderNumbers = explode(',', sanitizeInput($_GET['orders']));
    $printerType = isset($_GET['printer']) ? sanitizeInput($_GET['printer']) : DEFAULT_PRINTER_TYPE;
    downloadBulkInvoices($db, $orderNumbers, $printerType);
} elseif (isset($_GET['order_number'])) {
    // Single download - FIXED: Use DEFAULT_PRINTER_TYPE instead of 'laser'
    $order_number = sanitizeInput($_GET['order_number']);
    $printerType = isset($_GET['printer']) ? sanitizeInput($_GET['printer']) : DEFAULT_PRINTER_TYPE;
    downloadSingleInvoice($db, $order_number, $printerType);
} else {
    die("No orders specified for download.");
}

// Bulk invoice download
function downloadBulkInvoices($db, $orderNumbers, $printerType = 'thermal') {
    $printer = PRINTER_SETTINGS[$printerType] ?? PRINTER_SETTINGS[DEFAULT_PRINTER_TYPE];
    
    // Fetch all orders data at once for efficiency
    $placeholders = str_repeat('?,', count($orderNumbers) - 1) . '?';
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_number IN ($placeholders) ORDER BY order_date DESC");
    $stmt->bind_param(str_repeat('s', count($orderNumbers)), ...$orderNumbers);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // If orders not found in orders table, try to import from custom_orders
    $foundOrders = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $foundOrders[$row['order_number']] = $row;
        }
    }
    
    // Import missing orders from custom_orders
    $missingOrders = array_diff($orderNumbers, array_keys($foundOrders));
    foreach ($missingOrders as $orderNumber) {
        importSingleOrder($db, $orderNumber);
        
        // Try to fetch again after import
        $stmt2 = $db->prepare("SELECT * FROM orders WHERE order_number = ?");
        $stmt2->bind_param('s', $orderNumber);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        if ($result2 && $result2->num_rows > 0) {
            $foundOrders[$orderNumber] = $result2->fetch_assoc();
        }
        $stmt2->close();
    }
    
    $stmt->close();
    
    if (empty($foundOrders)) {
        die("No orders found for the specified order numbers.");
    }
    
    // Generate bulk invoices for download
    renderBulkInvoicesForDownload($db, $foundOrders, $printer, $printerType);
}

// Single invoice download
function downloadSingleInvoice($db, $order_number, $printerType = 'thermal') {
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->bind_param('s', $order_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // If order not found, try to import it from custom_orders
    if (!$result || $result->num_rows == 0) {
        importSingleOrder($db, $order_number);
        
        // Try again after import
        $stmt->execute();
        $result = $stmt->get_result();
        
        if (!$result || $result->num_rows == 0) {
            die("Order not found: " . htmlspecialchars($order_number));
        }
    }
    
    $order = $result->fetch_assoc();
    $stmt->close();
    
    // Generate single invoice for download
    renderSingleInvoiceForDownload($db, $order, $printerType);
}

// Import single order from custom_orders
function importSingleOrder($db, $order_number) {
    $stmt = $db->prepare("SELECT * FROM custom_orders WHERE order_number = ?");
    $stmt->bind_param('s', $order_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Prepare data for insertion
        $orderId = uniqid();
        $firstName = isset($row['customer_first_name']) ? substr($row['customer_first_name'], 0, 100) : '';
        $lastName = isset($row['customer_last_name']) ? substr($row['customer_last_name'], 0, 100) : '';
        $email = isset($row['customer_email']) ? substr($row['customer_email'], 0, 100) : '';
        $phone = isset($row['phone_number']) ? substr($row['phone_number'], 0, 20) : '';
        
        $shippingAddr = isset($row['shipping_address']) ? $row['shipping_address'] : '';
        $billingAddr = isset($row['billing_address']) ? $row['billing_address'] : $shippingAddr;
        $totalPrice = isset($row['total_price']) ? floatval($row['total_price']) : 0;
        $orderDate = isset($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s');
        
        $productName = isset($row['product_name']) ? $row['product_name'] : 'Imported Product';
        $productPrice = isset($row['product_price']) ? floatval($row['product_price']) : $totalPrice;
        $productQty = isset($row['product_quantity']) ? intval($row['product_quantity']) : 1;
        $productId = isset($row['product_id']) ? $row['product_id'] : '';
        $variantId = isset($row['variant_id']) ? $row['variant_id'] : '';
        
        $orderNotes = 'Auto-imported from Shopify - ' . date('Y-m-d H:i:s');
        
        // Insert into orders table
        $insertStmt = $db->prepare("INSERT INTO orders (
            order_id, order_number, customer_first_name, customer_last_name, 
            customer_email, phone_number, shipping_address, billing_address,
            product_id, variant_id, product_name, product_quantity, product_price,
            total_price, order_date, order_notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($insertStmt) {
            $insertStmt->bind_param('ssssssssssiddsss', 
                $orderId, $order_number, $firstName, $lastName,
                $email, $phone, $shippingAddr, $billingAddr,
                $productId, $variantId, $productName, $productQty, $productPrice,
                $totalPrice, $orderDate, $orderNotes
            );
            
            if ($insertStmt->execute()) {
                error_log("Auto-imported order: " . $order_number);
            } else {
                error_log("Failed to auto-import order: " . $insertStmt->error);
            }
            $insertStmt->close();
        }
    }
    $stmt->close();
}

// Render bulk invoices for download
function renderBulkInvoicesForDownload($db, $orders, $settings, $printerType) {
    $isBulk = count($orders) > 1;
    
    // Set headers for download
    $filename = $isBulk ? 
        "bulk-invoices-" . date('Y-m-d-H-i-s') . ".html" : 
        "invoice-" . htmlspecialchars(array_keys($orders)[0]) . ".html";
    
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8" />
<title><?= $isBulk ? 'Bulk Invoices' : 'Invoice' ?></title>
<style>
<?php echo generateBulkInvoiceCSS($printerType, $settings, $isBulk); ?>
</style>
</head>
<body>
<div class="invoice-container">
    
    <?php if ($isBulk): ?>
    <div class="bulk-header">
        <h2>Bulk Invoices</h2>
        <p>Total Invoices: <?= count($orders) ?> | Generated: <?= date('d-M-Y H:i:s') ?></p>
    </div>
    <?php endif; ?>

    <?php
    $invoiceCount = 0;
    foreach ($orders as $orderNumber => $order):
        $invoiceCount++;
        
        // Prepare items data
        $items = [];
        if (!empty($order['product_name'])) {
            $items[] = [
                'product_id' => $order['product_id'] ?? '',
                'variant_id' => $order['variant_id'] ?? '',
                'product_name' => $order['product_name'],
                'quantity' => $order['product_quantity'] ?? 1,
                'price' => $order['product_price'] ?? 0,
                'hsn_code' => '',
                'gst_rate' => 18
            ];
        }

        if (empty($items)) {
            $items[] = [
                'product_id' => '',
                'variant_id' => '',
                'product_name' => 'Order Item',
                'quantity' => 1,
                'price' => $order['total_price'],
                'hsn_code' => '',
                'gst_rate' => 18
            ];
        }

        $gst_enabled = true;
        $is_india = true;
        $same_state = true;
        $apply_gst = $gst_enabled && $is_india;
        $currency_symbol = '₹';
        $order_in_words = numberToWords(floor($order['total_price'] ?? 0));
        
        // Mark as printed
        $updateStmt = $db->prepare("UPDATE orders SET printed = 1, printer_type = ? WHERE order_id = ?");
        $updateStmt->bind_param('ss', $printerType, $order['order_id']);
        $updateStmt->execute();
        $updateStmt->close();
    ?>
    
    <div class="invoice-page">
        <?php if ($isBulk): ?>
        <div class="invoice-counter">
            Invoice <?= $invoiceCount ?> of <?= count($orders) ?>
        </div>
        <?php endif; ?>

        <h1 class="document-title">INVOICE</h1>
        
        <!-- Company Details -->
        <div class="company-header">
            <div class="company-name"><?= COMPANY_NAME ?></div>
            <div class="company-details">
                <?= COMPANY_ADDRESS ?><br>
                GSTIN: <?= COMPANY_GST ?> | PAN: <?= COMPANY_PAN ?><br>
                Phone: <?= COMPANY_PHONE ?>
            </div>
        </div>
        
        <!-- Invoice Info -->
        <div class="invoice-info">
            <div class="info-row">
                <span class="label">Invoice No:</span>
                <span class="value"><?= htmlspecialchars($orderNumber) ?></span>
            </div>
            <div class="info-row">
                <span class="label">Date:</span>
                <span class="value"><?= date('d-M-Y', strtotime($order['order_date'] ?? 'now')) ?></span>
            </div>
            <?php if ($printerType !== 'thermal'): ?>
            <div class="info-row">
                <span class="label">Due Date:</span>
                <span class="value"><?= date('d-M-Y', strtotime('+30 days', strtotime($order['order_date'] ?? 'now'))) ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Customer Details -->
        <?php
        $customer_name = trim(($order['customer_first_name'] ?? '') . ' ' . ($order['customer_last_name'] ?? ''));
        if (empty($customer_name)) $customer_name = 'Customer';
        
        $shipping_address = parseAddress($order['shipping_address'] ?? '');
        $billing_address = parseAddress($order['billing_address'] ?? '');
        if (empty($billing_address) && !empty($shipping_address)) {
            $billing_address = $shipping_address;
        }
        ?>
        
        <div class="customer-section">
            <div class="bill-to">
                <div class="section-title">BILL TO:</div>
                <div class="customer-details">
                    <div class="customer-name"><?= htmlspecialchars($customer_name) ?></div>
                    <?php if (!empty($billing_address)): ?>
                        <div class="customer-address"><?= nl2br(htmlspecialchars($billing_address)) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($order['customer_email'])): ?>
                        <div class="customer-contact">Email: <?= htmlspecialchars($order['customer_email']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($order['phone_number'])): ?>
                        <div class="customer-contact">Phone: <?= htmlspecialchars($order['phone_number']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($printerType !== 'thermal' || (!empty($shipping_address) && $shipping_address !== $billing_address)): ?>
            <div class="ship-to">
                <div class="section-title">SHIP TO:</div>
                <div class="customer-details">
                    <div class="customer-name"><?= htmlspecialchars($customer_name) ?></div>
                    <?php if (!empty($shipping_address)): ?>
                        <div class="customer-address"><?= nl2br(htmlspecialchars($shipping_address)) ?></div>
                    <?php else: ?>
                        <div class="customer-address">Same as billing address</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Items Table -->
        <?php
        $total_taxable = 0;
        $total_gst = 0;
        
        foreach ($items as $item):
            $qty = $item['quantity'] ?? 1;
            $price = $item['price'] ?? 0;
            $taxable_value = $qty * $price;
            $gst_rate = $apply_gst ? ($item['gst_rate'] ?? 18) : 0;
            $gst_amount = $apply_gst ? round($taxable_value * $gst_rate / 100, 2) : 0;
            
            $total_taxable += $taxable_value;
            $total_gst += $gst_amount;
        endforeach;
        
        $final_total = $order['total_price'] ?? ($total_taxable + $total_gst);
        ?>
        
        <?php if ($printerType === 'thermal'): ?>
            <div class="items-section">
                <div class="section-title">Items:</div>
                <?php $sr_no = 1; foreach ($items as $item): ?>
                <div class="thermal-item">
                    <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                    <div class="item-details">
                        Qty: <?= $item['quantity'] ?> × <?= $currency_symbol ?><?= number_format($item['price'], 2) ?>
                        <?php if ($apply_gst && $item['gst_rate'] > 0): ?>
                            <br>GST (<?= $item['gst_rate'] ?>%): <?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * $item['gst_rate'] / 100, 2) ?>
                        <?php endif; ?>
                    </div>
                    <div class="item-total"><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * (1 + ($apply_gst ? $item['gst_rate']/100 : 0)), 2) ?></div>
                </div>
                <?php $sr_no++; endforeach; ?>
            </div>
        <?php else: ?>
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 5%">S.No.</th>
                        <th style="width: 35%">Description</th>
                        <th style="width: 10%">HSN/SAC</th>
                        <th style="width: 8%">Qty</th>
                        <th style="width: 12%">Rate</th>
                        <th style="width: 12%">Amount</th>
                        <?php if ($apply_gst): ?>
                            <th style="width: 8%">GST%</th>
                            <th style="width: 12%">GST Amt</th>
                        <?php endif; ?>
                        <th style="width: 12%">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sr_no = 1; foreach ($items as $item): ?>
                    <tr>
                        <td class="text-center"><?= $sr_no++ ?></td>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($item['hsn_code'] ?: 'N/A') ?></td>
                        <td class="text-center"><?= number_format($item['quantity'], 0) ?></td>
                        <td class="text-right"><?= $currency_symbol ?><?= number_format($item['price'], 2) ?></td>
                        <td class="text-right"><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'], 2) ?></td>
                        <?php if ($apply_gst): ?>
                            <td class="text-center"><?= number_format($item['gst_rate'], 0) ?>%</td>
                            <td class="text-right"><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * $item['gst_rate'] / 100, 2) ?></td>
                        <?php endif; ?>
                        <td class="text-right"><strong><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * (1 + ($apply_gst ? $item['gst_rate']/100 : 0)), 2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <!-- Totals Section -->
        <div class="totals-section">
            <?php if ($printerType !== 'thermal'): ?>
            <div class="terms-section">
                <div class="section-title">Terms & Conditions:</div>
                <div class="terms-content"><?= TERMS_CONDITIONS ?></div>
            </div>
            <?php endif; ?>
            
            <div class="totals-table-section">
                <table class="totals-table">
                    <tr>
                        <td class="total-label">Subtotal</td>
                        <td class="text-right"><?= $currency_symbol ?><?= number_format($total_taxable, 2) ?></td>
                    </tr>
                    <?php if ($apply_gst && $total_gst > 0): ?>
                    <tr>
                        <td class="total-label">GST</td>
                        <td class="text-right"><?= $currency_symbol ?><?= number_format($total_gst, 2) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td class="total-label"><strong>TOTAL</strong></td>
                        <td class="text-right"><strong><?= $currency_symbol ?><?= number_format($final_total, 2) ?></strong></td>
                    </tr>
                </table>

                <?php if ($printerType !== 'thermal'): ?>
                <div class="amount-words">
                    <strong>Amount in Words:</strong><br>
                    <?= $order_in_words ?> Rupees Only
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($printerType !== 'thermal'): ?>
        <!-- Bank Details and Signature -->
        <div class="footer-section">
            <div class="bank-section">
                <div class="section-title">Bank Details:</div>
                <div class="bank-content">
                    <strong>Account Name:</strong> <?= COMPANY_NAME ?><br>
                    <strong>Bank:</strong> <?= BANK_NAME ?><br>
                    <strong>Account No:</strong> <?= BANK_ACCOUNT ?><br>
                    <strong>Branch:</strong> <?= BANK_BRANCH ?><br>
                    <strong>IFSC Code:</strong> <?= BANK_IFSC ?>
                </div>
            </div>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div>For <?= COMPANY_NAME ?></div>
                    <div class="signature-line">Authorized Signatory</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="thank-you">Thank You for Your Business!</div>
    </div>
    
    <?php endforeach; ?>
</div>

<div class="no-print controls">
    <button onclick="window.print()" class="print-btn">
        <i class="fas fa-print"></i> Print All Invoices
    </button>
    <button onclick="window.close()" class="close-btn">
        <i class="fas fa-times"></i> Close
    </button>
</div>

<script>
window.onload = function() {
    setTimeout(function() {
        window.print();
    }, 1000);
};
</script>
</body>
</html>
<?php
    exit;
}

// Render single invoice for download
function renderSingleInvoiceForDownload($db, $order, $printerType = 'thermal') {
    $settings = PRINTER_SETTINGS[$printerType] ?? PRINTER_SETTINGS[DEFAULT_PRINTER_TYPE];
    
    // Prepare items data
    $items = [];
    if (!empty($order['product_name'])) {
        $items[] = [
            'product_id' => $order['product_id'] ?? '',
            'variant_id' => $order['variant_id'] ?? '',
            'product_name' => $order['product_name'],
            'quantity' => $order['product_quantity'] ?? 1,
            'price' => $order['product_price'] ?? 0,
            'hsn_code' => '',
            'gst_rate' => 18
        ];
    }

    if (empty($items)) {
        $items[] = [
            'product_id' => '',
            'variant_id' => '',
            'product_name' => 'Order Item',
            'quantity' => 1,
            'price' => $order['total_price'],
            'hsn_code' => '',
            'gst_rate' => 18
        ];
    }

    $gst_enabled = true;
    $is_india = true;
    $same_state = true;
    $apply_gst = $gst_enabled && $is_india;
    $currency_symbol = '₹';
    $order_in_words = numberToWords(floor($order['total_price'] ?? 0));

    // Set headers for download
    $filename = "invoice-" . htmlspecialchars($order['order_number']) . ".html";
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    // Mark as printed
    $updateStmt = $db->prepare("UPDATE orders SET printed = 1, printer_type = ? WHERE order_id = ?");
    $updateStmt->bind_param('ss', $printerType, $order['order_id']);
    $updateStmt->execute();
    $updateStmt->close();
    
    // Render the invoice
    renderInvoiceForDownload($order, $items, $settings, $apply_gst, $same_state, $order_in_words, $currency_symbol, $printerType);
}



// Render single invoice HTML for download
function renderInvoiceForDownload($order, $items, $settings, $apply_gst, $same_state, $order_in_words, $currency_symbol, $printerType) {
    $customer_name = trim(($order['customer_first_name'] ?? '') . ' ' . ($order['customer_last_name'] ?? ''));
    if (empty($customer_name)) {
        $customer_name = 'Customer';
    }

    // Parse addresses
    $shipping_address = parseAddress($order['shipping_address'] ?? '');
    $billing_address = parseAddress($order['billing_address'] ?? '');
    
    // If billing address is empty, use shipping address
    if (empty($billing_address) && !empty($shipping_address)) {
        $billing_address = $shipping_address;
    }

    ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8" />
<title>Invoice <?= htmlspecialchars($order['order_number'] ?? $order['order_id'] ?? 'N/A') ?></title>
<style>
<?php echo generateInvoiceCSS($printerType, $settings); ?>
</style>
</head>
<body>
<div class="invoice-container">
    <h1 class="document-title">INVOICE</h1>
    
    <!-- Company Details -->
    <div class="company-header">
        <div class="company-name"><?= COMPANY_NAME ?></div>
        <div class="company-details">
            <?= COMPANY_ADDRESS ?><br>
            GSTIN: <?= COMPANY_GST ?> | PAN: <?= COMPANY_PAN ?><br>
            Phone: <?= COMPANY_PHONE ?>
        </div>
    </div>
    
    <!-- Invoice Info -->
    <div class="invoice-info">
        <div class="info-row">
            <span class="label">Invoice No:</span>
            <span class="value"><?= htmlspecialchars($order['order_number'] ?? $order['order_id'] ?? 'N/A') ?></span>
        </div>
        <div class="info-row">
            <span class="label">Date:</span>
            <span class="value"><?= date('d-M-Y', strtotime($order['order_date'] ?? 'now')) ?></span>
        </div>
        <?php if ($printerType !== 'thermal'): ?>
        <div class="info-row">
            <span class="label">Due Date:</span>
            <span class="value"><?= date('d-M-Y', strtotime('+30 days', strtotime($order['order_date'] ?? 'now'))) ?></span>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Customer Details -->
    <div class="customer-section">
        <div class="bill-to">
            <div class="section-title">BILL TO:</div>
            <div class="customer-details">
                <div class="customer-name"><?= htmlspecialchars($customer_name) ?></div>
                <?php if (!empty($billing_address)): ?>
                    <div class="customer-address"><?= nl2br(htmlspecialchars($billing_address)) ?></div>
                <?php endif; ?>
                <?php if (!empty($order['customer_email'])): ?>
                    <div class="customer-contact">Email: <?= htmlspecialchars($order['customer_email']) ?></div>
                <?php endif; ?>
                <?php if (!empty($order['phone_number'])): ?>
                    <div class="customer-contact">Phone: <?= htmlspecialchars($order['phone_number']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($printerType !== 'thermal' || (!empty($shipping_address) && $shipping_address !== $billing_address)): ?>
        <div class="ship-to">
            <div class="section-title">SHIP TO:</div>
            <div class="customer-details">
                <div class="customer-name"><?= htmlspecialchars($customer_name) ?></div>
                <?php if (!empty($shipping_address)): ?>
                    <div class="customer-address"><?= nl2br(htmlspecialchars($shipping_address)) ?></div>
                <?php else: ?>
                    <div class="customer-address">Same as billing address</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Items Table -->
    <?php
    $total_taxable = 0;
    $total_gst = 0;
    
    foreach ($items as $item):
        $qty = $item['quantity'] ?? 1;
        $price = $item['price'] ?? 0;
        $taxable_value = $qty * $price;
        $gst_rate = $apply_gst ? ($item['gst_rate'] ?? 18) : 0;
        $gst_amount = $apply_gst ? round($taxable_value * $gst_rate / 100, 2) : 0;
        
        $total_taxable += $taxable_value;
        $total_gst += $gst_amount;
    endforeach;
    
    $final_total = $order['total_price'] ?? ($total_taxable + $total_gst);
    ?>
    
    <?php if ($printerType === 'thermal'): ?>
        <div class="items-section">
            <div class="section-title">Items:</div>
            <?php $sr_no = 1; foreach ($items as $item): ?>
            <div class="thermal-item">
                <div class="item-name"><?= htmlspecialchars($item['product_name']) ?></div>
                <div class="item-details">
                    Qty: <?= $item['quantity'] ?> × <?= $currency_symbol ?><?= number_format($item['price'], 2) ?>
                    <?php if ($apply_gst && $item['gst_rate'] > 0): ?>
                        <br>GST (<?= $item['gst_rate'] ?>%): <?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * $item['gst_rate'] / 100, 2) ?>
                    <?php endif; ?>
                </div>
                <div class="item-total"><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * (1 + ($apply_gst ? $item['gst_rate']/100 : 0)), 2) ?></div>
            </div>
            <?php $sr_no++; endforeach; ?>
        </div>
    <?php else: ?>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%">S.No.</th>
                    <th style="width: 35%">Description</th>
                    <th style="width: 10%">HSN/SAC</th>
                    <th style="width: 8%">Qty</th>
                    <th style="width: 12%">Rate</th>
                    <th style="width: 12%">Amount</th>
                    <?php if ($apply_gst): ?>
                        <th style="width: 8%">GST%</th>
                        <th style="width: 12%">GST Amt</th>
                    <?php endif; ?>
                    <th style="width: 12%">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $sr_no = 1; foreach ($items as $item): ?>
                <tr>
                    <td class="text-center"><?= $sr_no++ ?></td>
                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($item['hsn_code'] ?: 'N/A') ?></td>
                    <td class="text-center"><?= number_format($item['quantity'], 0) ?></td>
                    <td class="text-right"><?= $currency_symbol ?><?= number_format($item['price'], 2) ?></td>
                    <td class="text-right"><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'], 2) ?></td>
                    <?php if ($apply_gst): ?>
                        <td class="text-center"><?= number_format($item['gst_rate'], 0) ?>%</td>
                        <td class="text-right"><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * $item['gst_rate'] / 100, 2) ?></td>
                    <?php endif; ?>
                    <td class="text-right"><strong><?= $currency_symbol ?><?= number_format($item['quantity'] * $item['price'] * (1 + ($apply_gst ? $item['gst_rate']/100 : 0)), 2) ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Totals Section -->
    <div class="totals-section">
        <?php if ($printerType !== 'thermal'): ?>
        <div class="terms-section">
            <div class="section-title">Terms & Conditions:</div>
            <div class="terms-content"><?= TERMS_CONDITIONS ?></div>
        </div>
        <?php endif; ?>
        
        <div class="totals-table-section">
            <table class="totals-table">
                <tr>
                    <td class="total-label">Subtotal</td>
                    <td class="text-right"><?= $currency_symbol ?><?= number_format($total_taxable, 2) ?></td>
                </tr>
                <?php if ($apply_gst && $total_gst > 0): ?>
                <tr>
                    <td class="total-label">GST</td>
                    <td class="text-right"><?= $currency_symbol ?><?= number_format($total_gst, 2) ?></td>
                </tr>
                <?php endif; ?>
                <tr class="total-row">
                    <td class="total-label"><strong>TOTAL</strong></td>
                    <td class="text-right"><strong><?= $currency_symbol ?><?= number_format($final_total, 2) ?></strong></td>
                </tr>
            </table>

            <?php if ($printerType !== 'thermal'): ?>
            <div class="amount-words">
                <strong>Amount in Words:</strong><br>
                <?= $order_in_words ?> Rupees Only
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($printerType !== 'thermal'): ?>
    <!-- Bank Details and Signature -->
    <div class="footer-section">
        <div class="bank-section">
            <div class="section-title">Bank Details:</div>
            <div class="bank-content">
                <strong>Account Name:</strong> <?= COMPANY_NAME ?><br>
                <strong>Bank:</strong> <?= BANK_NAME ?><br>
                <strong>Account No:</strong> <?= BANK_ACCOUNT ?><br>
                <strong>Branch:</strong> <?= BANK_BRANCH ?><br>
                <strong>IFSC Code:</strong> <?= BANK_IFSC ?>
            </div>
        </div>
        
        <div class="signature-section">
            <div class="signature-box">
                <div>For <?= COMPANY_NAME ?></div>
                <div class="signature-line">Authorized Signatory</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="thank-you">Thank You for Your Business!</div>
</div>

<div class="no-print controls">
    <button onclick="window.print()" class="print-btn">
        <i class="fas fa-print"></i> Print Invoice
    </button>
    <button onclick="window.close()" class="close-btn">
        <i class="fas fa-times"></i> Close
    </button>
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
}

// Generate CSS for bulk invoices
function generateBulkInvoiceCSS($printerType, $settings, $isBulk = false) {
    $baseCSS = generateInvoiceCSS($printerType, $settings);
    
    if ($isBulk) {
        $baseCSS .= "
            .bulk-header {
                text-align: center;
                margin-bottom: 20px;
                padding: 15px;
                background: #f0f0f0;
                border-radius: 5px;
                border: 2px solid #333;
            }
            
            .bulk-header h2 {
                color: #333;
                margin-bottom: 10px;
            }
            
            .bulk-header p {
                color: #666;
                font-size: 0.9em;
            }
            
            .invoice-page {
                margin-bottom: 30px;
                padding: 20px;
                border: 2px solid #ccc;
                border-radius: 5px;
                page-break-after: always;
            }
            
            .invoice-counter {
                text-align: right;
                font-size: 0.8em;
                color: #666;
                margin-bottom: 10px;
                padding: 5px;
                background: #f9f9f9;
                border-radius: 3px;
            }
            
            @media print {
                .bulk-header {
                    display: none;
                }
                .invoice-page {
                    border: none;
                    margin-bottom: 0;
                    page-break-after: always;
                }
                .invoice-page:last-child {
                    page-break-after: auto;
                }
            }
        ";
    }
    
    return $baseCSS;
}

// Generate CSS based on printer type
function generateInvoiceCSS($printerType, $settings) {
    $baseCSS = "
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            font-size: {$settings['font_size']}; 
            line-height: {$settings['line_height']};
            margin: {$settings['margin']};
            width: {$settings['width']};
            max-width: {$settings['width']};
            color: #000;
            background: #fff;
        }
        
        @page { 
            size: {$settings['page_size']}; 
            margin: {$settings['margin']};
        }
        
        .invoice-container { 
            width: 100%; 
            padding: {$settings['padding']};
            border: 2px solid #000;
        }
        
        .document-title {
            text-align: center;
            font-size: 1.5em;
            font-weight: bold;
            background: #000;
            color: #fff;
            padding: 8px;
            margin-bottom: 15px;
        }
        
        .company-header { 
            text-align: center; 
            margin-bottom: 15px; 
            border-bottom: 2px solid #000; 
            padding-bottom: 10px; 
        }
        
        .company-name { 
            font-weight: bold; 
            font-size: 1.3em;
            margin-bottom: 5px;
        }
        
        .company-details {
            font-size: 0.9em;
            line-height: 1.3;
        }
        
        .invoice-info {
            margin: 15px 0;
            border-bottom: 1px solid #000;
            padding-bottom: 10px;
        }
        
        .info-row { 
            display: flex;
            justify-content: space-between;
            margin: 3px 0; 
        }
        
        .label { 
            font-weight: bold; 
        }
        
        .section-title { 
            font-weight: bold; 
            margin: 15px 0 8px 0; 
            border-bottom: 1px solid #333; 
            padding-bottom: 3px;
        }
        
        .customer-section { 
            margin: 15px 0; 
            border-bottom: 1px solid #000;
            padding-bottom: 15px;
        }
        
        .customer-name { 
            font-weight: bold; 
            margin: 5px 0; 
        }
        
        .customer-address, .customer-contact {
            font-size: 0.9em;
            margin: 3px 0;
        }
        
        .totals-section { 
            margin: 15px 0; 
        }
        
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        
        .totals-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 0.95em;
        }
        
        .totals-table .total-label {
            background: #f0f0f0;
            font-weight: bold;
            width: 60%;
        }
        
        .totals-table .total-row {
            background: #e0e0e0;
            font-weight: bold;
        }
        
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .thank-you { 
            text-align: center; 
            font-weight: bold; 
            font-size: 1.1em;
            margin-top: 20px;
            padding: 10px;
            background: #f9f9f9;
            border: 1px solid #000;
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
        
        .controls button:hover {
            background: #e9ecef;
        }
        
        @media print { 
            .no-print { display: none !important; }
            body { margin: 0; }
            .invoice-container { border: none; }
        }
    ";

    // Printer-specific styles
    if ($printerType === 'thermal') {
        $baseCSS .= "
            body { 
                font-family: 'Courier New', monospace; 
                font-size: 9px;
            }
            
            .document-title { font-size: 1.2em; }
            .company-name { font-size: 1.1em; }
            
            .customer-section {
                display: block;
            }
            
            .bill-to, .ship-to {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .items-section {
                margin: 15px 0;
            }
            
            .thermal-item {
                margin: 8px 0;
                padding: 5px 0;
                border-bottom: 1px dashed #666;
            }
            
            .item-name {
                font-weight: bold;
                margin-bottom: 3px;
            }
            
            .item-details {
                font-size: 0.9em;
                margin: 2px 0;
            }
            
            .item-total {
                text-align: right;
                font-weight: bold;
                margin-top: 3px;
            }
            
            .totals-table-section {
                width: 100%;
            }
            
            @page { 
                size: 80mm auto; 
                margin: 2mm; 
            }
        ";
    } else {
        $baseCSS .= "
            .customer-section { 
                display: flex; 
                justify-content: space-between;
            }
            
            .bill-to, .ship-to {
                width: 48%;
            }
            
            .items-table { 
                width: 100%; 
                border-collapse: collapse; 
                margin: 10px 0; 
            }
            
            .items-table th, .items-table td { 
                border: 1px solid #000; 
                padding: 6px 4px; 
                text-align: left; 
                font-size: {$settings['table_font_size']}; 
                vertical-align: middle;
            }
            
            .items-table th { 
                background: #f0f0f0; 
                font-weight: bold; 
                text-align: center;
            }
            
            .totals-section {
                display: flex;
                justify-content: space-between;
            }
            
            .terms-section {
                width: 50%;
                padding-right: 20px;
            }
            
            .totals-table-section {
                width: 45%;
            }
            
            .terms-content {
                font-size: 0.85em;
                line-height: 1.3;
            }
            
            .amount-words {
                font-size: 0.9em;
                font-weight: bold;
                margin-top: 10px;
                padding: 8px;
                border: 1px solid #000;
                background: #f9f9f9;
            }
            
            .footer-section {
                display: flex;
                justify-content: space-between;
                margin-top: 20px;
                border-top: 1px solid #000;
                padding-top: 15px;
            }
            
            .bank-section {
                width: 60%;
            }
            
            .signature-section {
                width: 35%;
                text-align: center;
            }
            
            .bank-content {
                font-size: 0.9em;
                line-height: 1.4;
            }
            
            .signature-box {
                margin-top: 30px;
            }
            
            .signature-line {
                border-top: 1px solid #000;
                margin-top: 50px;
                padding-top: 5px;
                font-size: 0.9em;
            }
        ";
    }

    return $baseCSS;
}

// Close database connection
if (isset($db)) {
    $db->close();
}
?>