<?php
session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['MD_IC'])) {
    $MD_IC = $conn->real_escape_string($_GET['MD_IC']);

    // Validate MD_IC format
    if (!preg_match('/^\d{12}$/', $MD_IC)) { // Example: 12-digit format
        $_SESSION['status'] = "Invalid IC format.";
        $_SESSION['status_type'] = "error";
        header("Location: pelajar.php");
        exit();
    }

    // Fetch student details from murid table
    $sql_fetch = "SELECT MD_Nama, MD_Email, MD_No_Tel, MD_Jenis FROM murid WHERE MD_IC = ?";
    $stmt_fetch = $conn->prepare($sql_fetch);
    $stmt_fetch->bind_param("s", $MD_IC);
    $stmt_fetch->execute();
    $result = $stmt_fetch->get_result();

    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();

        // Insert the student into the transfer table
        $sql_transfer = "INSERT INTO transfer (TF_Nama, TF_Email, TF_No_Tel, TF_Jenis, MD_IC) VALUES (?, ?, ?, ?, ?)";
        $stmt_transfer = $conn->prepare($sql_transfer);
        $stmt_transfer->bind_param(
            "sssss",
            $student['MD_Nama'],
            $student['MD_Email'],
            $student['MD_No_Tel'],
            $student['MD_Jenis'],
            $MD_IC
        );

        if ($stmt_transfer->execute()) {
            // Optional: Delete the student from murid table
            $sql_delete = "DELETE FROM murid WHERE MD_IC = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("s", $MD_IC);
            $stmt_delete->execute();

            // Redirect to confirmation or success page
            $_SESSION['status'] = "Pelajar berjaya dipindah keluar";
            $_SESSION['status_type'] = "success";
            header("Location: pelajar.php");
        } else {
            $_SESSION['status'] = "Ralat memindah keluar pelajar! " . $stmt_transfer->error;
            $_SESSION['status_type'] = "error";
            header("Location: pelajar.php");
        }
    } else {
        $_SESSION['status'] = "Pelajar tidak ditemui";
        $_SESSION['status_type'] = "warning";
        header("Location: pelajar.php");
    }
} else {
    $_SESSION['status'] = "Permintaan tidak sah!";
    $_SESSION['status_type'] = "error";
    header("Location: pelajar.php");
}
?>
