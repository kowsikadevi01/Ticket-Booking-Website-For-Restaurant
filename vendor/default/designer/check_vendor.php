<?php
echo "<h3>Checking Vendor Structure:</h3>";

$paths_to_check = [
    'vendor/fpdf/fpdf.php',
    'vendor/fpdf/fpdf/fpdf.php', 
    'fpdf/fpdf.php',
    '../vendor/fpdf/fpdf.php',
    './vendor/fpdf/fpdf.php',
    'vendor/autoload.php'
];

foreach ($paths_to_check as $path) {
    if (file_exists($path)) {
        echo "<p style='color: green;'>✅ Found: $path</p>";
    } else {
        echo "<p style='color: red;'>❌ Not found: $path</p>";
    }
}

echo "<h3>Current Directory: " . __DIR__ . "</h3>";
?>