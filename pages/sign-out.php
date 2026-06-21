<?php
session_start(); // Start the session

// Destroy all session data
session_unset(); 
session_destroy();

// Redirect to login or home page
$_SESSION['status'] = "Berjaya log keluar.";
$_SESSION['status_type'] = "success";
header("Location: sign-in.php");
exit();
?>
