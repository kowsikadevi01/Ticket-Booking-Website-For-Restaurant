<?php
// logout.php (centralized for all roles)
session_start();

// Unset all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to the main staff login page
header("Location: staff_login.php");
exit;
