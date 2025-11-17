<?php
session_start();
require_once __DIR__ . '/vendor/FPDF-master/fpdf.php';

// Check if order exists and get PDF path
if (!isset($_SESSION['pdf_file']) || !file_exists($_SESSION['pdf_file'])) {
    die("Tickets not found. Please contact support.");
}

// Output the PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="biryani_tickets.pdf"');
readfile($_SESSION['pdf_file']);

// Optional: Clear the session after viewing
unset($_SESSION['pdf_file']);
unset($_SESSION['order_id']);
?>