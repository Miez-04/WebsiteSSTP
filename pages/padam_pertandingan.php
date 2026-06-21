<?php
session_start();
include 'db_connect.php';

// Ensure the user is logged in and has the correct role (admin)
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php"); // Redirect to login page if not an admin
    exit();
}

// Check if the AD_Email is passed in the query string
if (isset($_GET['PT_ID'])) {
    $PT_ID = $_GET['PT_ID'];  // Directly using AD_Email from the query string

    // Prepare the DELETE SQL query
    $sql = "DELETE FROM pertandingan WHERE PT_ID = ?";
    $stmt = $conn->prepare($sql);
    
    // Bind the parameter (only one - PT_ID)
    $stmt->bind_param("s", $PT_ID);  // Use only 's' for a single string parameter

    // Execute the query and check if successful
    if ($stmt->execute()) {
        // If the delete is successful, redirect to admin page with success message
        $_SESSION['status'] = "Pertandingan berjaya dipadam.";
        $_SESSION['status_type'] = "success";
        header("Location: senarai_pertandingan.php");
        exit();
    } else {
        // If there is an error in deleting, show error message
        $_SESSION['status'] = "Ralat memadam pertandingan.";
        $_SESSION['status_type'] = "error";
        header("Location: senarai_pertandingan.php");
        exit();
    }
} else {
    // If no PT_ID is provided in the query string, show an error message
    $_SESSION['status'] = "Permintaan memadam pertandingan tidak sah!";
    $_SESSION['status_type'] = "error";
    header("Location: senarai_pertandingan.php");
    exit();
}
?>
