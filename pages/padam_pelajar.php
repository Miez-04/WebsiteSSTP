<?php
session_start();
include 'db_connect.php';

// Check if MD_IC is set in the query string
if (isset($_GET['MD_IC'])) {
    $MD_IC = $_GET['MD_IC'];

    // Ensure the MD_IC is safe to use in the query (escaping special characters)
    $MD_IC = $conn->real_escape_string($MD_IC);

    // Prepare the DELETE SQL query
    $sql = "DELETE FROM murid WHERE MD_IC = ? AND SK_Kod_Sek = ?";
    $stmt = $conn->prepare($sql);
    
    // Bind parameters and execute the query
    $stmt->bind_param("ss", $MD_IC, $_SESSION['SK_Kod_Sek']);
    if ($stmt->execute()) {
        // If the delete is successful, redirect back to the student list page
        $_SESSION['status'] = "Pelajar berjaya dipadam.";
        $_SESSION['status_type'] = "success";
        header("Location: pelajar.php");
        exit();
    } else {
        // If something goes wrong, redirect back with an error message
        $_SESSION['status'] = "Ralat memadam pertandingan.";
        $_SESSION['status_type'] = "error";
        header("Location: pelajar.php");
        exit();
    }
} else {
    // If no MD_IC is provided, redirect back with an error message
    $_SESSION['status'] = "Permintaan memadam pertandingan tidak sah!";
    $_SESSION['status_type'] = "error";
    header("Location: pelajar.php");
    exit();
}
?>
