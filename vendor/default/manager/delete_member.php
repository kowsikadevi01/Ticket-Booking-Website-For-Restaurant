<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['manager_logged_in']) || $_SESSION['manager_logged_in'] !== true) {
    header('Location: manager_login.php');
    exit;
}

require 'db_config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $delete = $pdo->prepare("DELETE FROM staff_users WHERE id = ?");
    $delete->execute([$id]);
}

header("Location: team.php");
exit;
?>
