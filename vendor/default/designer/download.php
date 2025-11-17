<?php
// download.php

if (!isset($_GET['file'])) {
    die("No file specified");
}

$url = $_GET['file'];

// Validate URL (allow only your domain)
$allowed_domain = 'option.nyc3.digitaloceanspaces.com';
$parsed = parse_url($url);
if (!isset($parsed['host']) || $parsed['host'] !== $allowed_domain) {
    die("Invalid file URL");
}

// Extract filename
$filename = basename($parsed['path']);

// Initialize cURL
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_FAILONERROR, true);

$data = curl_exec($ch);

if ($data === false) {
    die("Error fetching file: " . curl_error($ch));
}

$mimeType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

// Send headers to force download
header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($data));

echo $data;
exit;
