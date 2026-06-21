<?php
session_start();
include 'db_connect.php';

// Ensure the user is logged in and has the correct role (admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php"); // Redirect to login page if not an admin
    exit();
}

// Check if the AD_Email is passed in the query string
if (isset($_GET['AD_Email'])) {
    $AD_Email = $_GET['AD_Email'];  // Directly using AD_Email from the query string

    // Prepare the DELETE SQL query
    $sql = "DELETE FROM admin WHERE AD_Email = ?";
    $stmt = $conn->prepare($sql);
    
    // Bind the parameter (only one - AD_Email)
    $stmt->bind_param("s", $AD_Email);  // Use only 's' for a single string parameter

    // Execute the query and check if successful
    if ($stmt->execute()) {
        // If the delete is successful, redirect to admin page with success message
        $_SESSION['status'] =  "Admin berjaya dipadam.";
        $_SESSION['status_type'] = "success";
        header("Location: admin.php");
        exit();
    } else {
        // If there is an error in deleting, show error message
        $_SESSION['status'] =  "Ralat berlaku ketika memadam admin.";
        $_SESSION['status_type'] = "error";
        header("Location: admin.php");
        exit();
    }
} else {
    // If no AD_Email is provided in the query string, show an error message
    $_SESSION['status'] =  "Permintaan tidak sah";
    $_SESSION['status_type'] = "success";
    header("Location: admin.php");
    exit();
}
?>
