<?php
// test_connection.php
session_start();

// Database connection (SAME AS demo.php)
$host = 'localhost';
$dbname = 'hotelpavieshpark_saas_app';
$username = 'hotelpavieshpark_admin';
$password = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection SUCCESSFUL!<br><br>";
} catch (PDOException $e) {
    die("❌ Database connection FAILED: " . $e->getMessage());
}

// Test query 1: Count orders
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📦 Total Orders: " . $result['total'] . "<br>";
} catch (PDOException $e) {
    echo "❌ Orders query failed: " . $e->getMessage() . "<br>";
}

// Test query 2: Count designers
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM designers_team");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "👥 Total Designers: " . $result['total'] . "<br>";
} catch (PDOException $e) {
    echo "❌ Designers query failed: " . $e->getMessage() . "<br>";
}

// Test query 3: Count assigned work
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM assign_work");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📋 Assigned Work: " . $result['total'] . "<br>";
} catch (PDOException $e) {
    echo "❌ Assign work query failed: " . $e->getMessage() . "<br>";
}

// Show all tables in database
try {
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<br>📊 Database Tables: " . implode(", ", $tables) . "<br>";
} catch (PDOException $e) {
    echo "❌ Tables query failed: " . $e->getMessage() . "<br>";
}
?>