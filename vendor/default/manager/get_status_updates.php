<?php
session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('HTTP/1.0 403 Forbidden');
    exit;
}

// Database connection (same as your main file)
$host2 = 'localhost';
$dbname2 = 'hotelpavieshpark_saas_app';
$username2 = 'hotelpavieshpark_admin';
$password2 = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host2;dbname=$dbname2;charset=utf8", $username2, $password2);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get the latest status changes since last check
    $lastCheck = $_SESSION['last_status_check'] ?? 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) as change_count FROM assign_work WHERE updated_at > FROM_UNIXTIME(?)");
    $stmt->execute([$lastCheck]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $_SESSION['last_status_check'] = time();
    
    header('Content-Type: application/json');
    echo json_encode(['needsRefresh' => ($result['change_count'] > 0)]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['needsRefresh' => false, 'error' => $e->getMessage()]);
}