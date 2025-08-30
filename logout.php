<?php
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed logout.php");

$_SESSION = array();
session_destroy();
error_log("Session destroyed");

header("Location: login.php");
exit();
?>