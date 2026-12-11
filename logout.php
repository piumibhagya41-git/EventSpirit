
<?php

// Start the session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Remove all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect user to login page
header("Location: login.php");
exit;

?>
