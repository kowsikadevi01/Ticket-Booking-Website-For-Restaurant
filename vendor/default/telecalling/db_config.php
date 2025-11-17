<?php
// ---------------- Staff DB ----------------
$host1 = 'localhost';
$dbname1 = 'hotelpavieshpark_saas_app';
$username1 = 'hotelpavieshpark_admin';
$password1 = 'Developer@2025';

try {
    $pdo = new PDO("mysql:host=$host1;dbname=$dbname1;charset=utf8", $username1, $password1);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Staff DB Connection failed: " . $e->getMessage());
}

// ---------------- Orders DB ----------------
// ⚠️ Change these values to your second database (where custom_orders table is located)
$host2 = 'localhost';
$dbname2 = 'hotelpavieshpark_modern';   // put your orders DB name here
$username2 = 'hotelpavieshpark_gifts';          // put your orders DB username here
$password2 = 'Developer@2025';      // put your orders DB password here

try {
    $pdo_orders = new PDO("mysql:host=$host2;dbname=$dbname2;charset=utf8", $username2, $password2);
    $pdo_orders->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Orders DB Connection failed: " . $e->getMessage());
}
?>
