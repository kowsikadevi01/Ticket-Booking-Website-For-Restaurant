<?php
session_start();
require 'db_config.php';
require 'vendor/autoload.php'; // Composer autoload

use Dompdf\Dompdf;
use Dompdf\Options;

// Company details (copy from your existing files)
define('COMPANY_NAME', 'V-Fran');
define('COMPANY_ADDRESS', 'Karuveppampatti,Tiruchengode,<br>Namakkal-637201');
define('COMPANY_GST', '29AAAAA0000A1Z5');
define('COMPANY_STATE', 'Tamil Nadu');
define('COMPANY_STATE_CODE', '33');
define('COMPANY_PHONE', '+91 9876543210');
define('COMPANY_PAN', 'AAAAA0000A');

// Handle requests
if (isset($_GET['orders'])) {
    $orderNumbers = explode(',', $_GET['orders']);
    $printerType = $_GET['printer'] ?? 'thermal';
    generateBulkPDF($orderNumbers, $printerType);
} elseif (isset($_GET['order_number'])) {
    $order_number = $_GET['order_number'];
    $printerType = $_GET['printer'] ?? 'thermal';
    generateSinglePDF($order_number, $printerType);
} else {
    die("No orders specified.");
}

function generateSinglePDF($order_number, $printerType) {
    global $pdo;
    
    // Fetch order data
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$order_number]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        die("Order not found: " . htmlspecialchars($order_number));
    }
    
    // Configure DOMpdf
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isHtml5ParserEnabled', true);
    
    $dompdf = new Dompdf($options);
    
    // Set paper size based on printer type
    if ($printerType === 'thermal') {
        $dompdf->setPaper(array(0, 0, 226, 841), 'portrait'); // 80mm thermal (226px width)
    } else {
        $dompdf->setPaper('A4', 'portrait'); // A4 for laser/inkjet
    }
    
    // Generate HTML content
    $html = generateInvoiceHTML($order, $printerType);
    
    // Load HTML and render PDF
    $dompdf->loadHtml($html);
    $dompdf->render();
    
    // Output PDF
    $filename = "invoice-" . $order_number . "-" . $printerType . ".pdf";
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $dompdf->output();
    exit;
}

function generateBulkPDF($orderNumbers, $printerType) {
    global $pdo;
    
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isHtml5ParserEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->setPaper('A4', 'portrait');
    
    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Bulk Invoices</title>';
    $html .= '<style>' . getInvoiceCSS($printerType) . '</style></head><body>';
    
    foreach ($orderNumbers as $index => $order_number) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
        $stmt->execute([$order_number]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            if ($index > 0) {
                $html .= '<div style="page-break-before: always;"></div>';
            }
            $html .= generateInvoiceHTML($order, $printerType);
        }
    }
    
    $html .= '</body></html>';
    
    $dompdf->loadHtml($html);
    $dompdf->render();
    
    $filename = "bulk-invoices-" . date('Y-m-d-H-i-s') . ".pdf";
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $dompdf->output();
    exit;
}

function generateInvoiceHTML($order, $printerType) {
    // Use your existing HTML generation logic from download.php
    // This should return the complete HTML for one invoice
    
    ob_start();
    ?>
    <div class="invoice-container" style="<?= $printerType === 'thermal' ? 'width: 226px; font-size: 9px;' : 'width: 100%; font-size: 12px;' ?>">
        <h1 class="document-title" style="text-align: center; background: #000; color: #fff; padding: 8px; margin-bottom: 15px;">
            INVOICE
        </h1>
        
        <!-- Company Details -->
        <div class="company-header" style="text-align: center; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px;">
            <div class="company-name" style="font-weight: bold; font-size: 1.3em; margin-bottom: 5px;">
                <?= COMPANY_NAME ?>
            </div>
            <div class="company-details" style="font-size: 0.9em; line-height: 1.3;">
                <?= COMPANY_ADDRESS ?><br>
                GSTIN: <?= COMPANY_GST ?> | PAN: <?= COMPANY_PAN ?><br>
                Phone: <?= COMPANY_PHONE ?>
            </div>
        </div>
        
        <!-- Invoice Info -->
        <div class="invoice-info" style="margin: 15px 0; border-bottom: 1px solid #000; padding-bottom: 10px;">
            <div class="info-row" style="display: flex; justify-content: space-between; margin: 3px 0;">
                <span class="label" style="font-weight: bold;">Invoice No:</span>
                <span class="value"><?= htmlspecialchars($order['order_number']) ?></span>
            </div>
            <div class="info-row" style="display: flex; justify-content: space-between; margin: 3px 0;">
                <span class="label" style="font-weight: bold;">Date:</span>
                <span class="value"><?= date('d-M-Y', strtotime($order['order_date'])) ?></span>
            </div>
            <?php if ($printerType !== 'thermal'): ?>
            <div class="info-row" style="display: flex; justify-content: space-between; margin: 3px 0;">
                <span class="label" style="font-weight: bold;">Due Date:</span>
                <span class="value"><?= date('d-M-Y', strtotime('+30 days', strtotime($order['order_date']))) ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Add your complete invoice HTML here -->
        <!-- Copy the rest of your invoice content from download.php -->
        
    </div>
    <?php
    return ob_get_clean();
}

function getInvoiceCSS($printerType) {
    // Copy your CSS from download.php and adjust for PDF
    if ($printerType === 'thermal') {
        return "
            body { font-family: DejaVu Sans, sans-serif; font-size: 9px; margin: 0; padding: 0; }
            .invoice-container { width: 226px; margin: 0 auto; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000; padding: 3px; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
        ";
    } else {
        return "
            body { font-family: DejaVu Sans, sans-serif; font-size: 12px; margin: 0; padding: 10px; }
            .invoice-container { width: 100%; max-width: 800px; margin: 0 auto; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000; padding: 6px; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .page-break { page-break-after: always; }
        ";
    }
}
?>