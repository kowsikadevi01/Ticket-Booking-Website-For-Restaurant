<?php
session_start();
require 'db_config.php';

if(!isset($_SESSION['member_id'])) exit('Not logged in');

$id = $_POST['id'] ?? null;
$action = $_POST['action'] ?? null;

if(!$id || !$action) exit('Invalid request');

switch($action){
    case 'read':
        $stmt = $pdo->prepare("UPDATE notifications SET is_read=1, is_important=0 WHERE id=?");
        $stmt->execute([$id]);
        break;
    case 'unread':
        $stmt = $pdo->prepare("UPDATE notifications SET is_read=0, is_important=0 WHERE id=?");
        $stmt->execute([$id]);
        break;
    case 'important':
        $stmt = $pdo->prepare("UPDATE notifications SET is_important=1, is_read=0 WHERE id=?");
        $stmt->execute([$id]);
        break;
}

echo 'success';
