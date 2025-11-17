<?php
// ================== DATABASE CONNECTION ==================
$host = 'localhost';
$dbname = 'hotelpavieshpark_customer';
$username = 'hotelpavieshpark_data';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Could not connect to the database: " . $e->getMessage());
}
try {
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM shopify_webhook_data");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_orders = $result['total'] ?? 0;
} catch (PDOException $e) {
    error_log("Database error fetching total orders: " . $e->getMessage());
    $total_orders = 0;
}
?>