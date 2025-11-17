<?php
$host = 'localhost';
$user = 'hotelpavieshpark_admin';
$pass = 'Developer@2025';
$db   = 'hotelpavieshpark_briyani_booking';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>






