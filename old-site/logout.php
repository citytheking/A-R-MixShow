<?php
require_once __DIR__ . '/../php/functions/public-errors.php';
require_once __DIR__ . '/../php/functions/public-csrf.php';
requirePublicCsrf();

// Destroy the session
session_destroy();

// Clear session variables
$_SESSION = array();

// Redirect to login page
header("Location: radio.php");
exit;
?>