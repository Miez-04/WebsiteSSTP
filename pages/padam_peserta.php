<?php
session_start();
include 'db_connect.php';

// Check if the user is logged in and has the necessary role
if (!isset($_SESSION['role'])) {
    header('Location: sign-in.php');
    exit();
}

// Check if PS_ID is passed in the URL
if (isset($_GET['PS_ID'])) {
    $PS_ID = $_GET['PS_ID'];

    // Prepare the delete query to remove the peserta
    $delete_sql = "DELETE FROM peserta WHERE PS_ID = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $PS_ID);
    $stmt->execute();

    // Check if AK_ID is present, then redirect back with it
    if (isset($_GET['AK_ID'])) {
        header('Location: edit_peserta.php?AK_ID=' . $_GET['AK_ID']);
    } else {
        header('Location: edit_peserta.php');
    }
    exit();
} else {
    // If PS_ID is not set, redirect back to the previous page
    header('Location: edit_peserta.php');
    exit();
}
?>
