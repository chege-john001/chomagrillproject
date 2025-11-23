<?php
session_start();

// Clear all session variables
$_SESSION = [];

// Unset session
session_unset();

// Destroy the session completely
session_destroy();

// Redirect to login page
header("Location: login.php");
exit;
