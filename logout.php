<?php
// Start the session
session_start();

// Unset all session variables to log out the user
session_unset();

// Destroy the session
session_destroy();

// Redirect to the login page
header("Location: index.php");
exit();
?>