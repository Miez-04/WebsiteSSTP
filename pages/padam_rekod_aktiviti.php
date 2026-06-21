<?php
session_start();
include 'db_connect.php';

// Ensure the user is logged in
if (!isset($_SESSION['role'])) {
    header("Location: sign-in.php");
    exit();
}

// Get user details from session
$role = $_SESSION['role'];
$SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? '';
$GR_IC = $_SESSION['GR_IC'] ?? ''; // Guru IC from session

if (!isset($_GET['AK_ID'])) {
    $_SESSION['status'] = "Permintaan memadam aktiviti tidak sah!";
    $_SESSION['status_type'] = "error";
    header("Location: rekod_aktiviti.php");
    exit();
}

$AK_ID = $_GET['AK_ID'];

// **Step 1: Check User Role**
if ($role === 'guru') {
    // Check if this guru is listed as pembimbing for this activity
    $checkGuruSQL = "SELECT * FROM pembimbing WHERE AK_ID = ? AND GR_IC = ?";
    $stmtGuru = $conn->prepare($checkGuruSQL);
    $stmtGuru->bind_param("is", $AK_ID, $GR_IC);
    $stmtGuru->execute();
    $resultGuru = $stmtGuru->get_result();

    if ($resultGuru->num_rows === 0) {
        $_SESSION['status'] = "Anda tidak mempunyai kebenaran untuk memadam aktiviti ini.";
        $_SESSION['status_type'] = "error";
        header("Location: rekod_aktiviti.php");
        exit();
    }
} elseif ($role === 'admin') {
    $admin_role = $_SESSION['admin_role'] ?? '';

    if ($admin_role === 'sekolah' || $admin_role === 'PPD') {
        // Ensure this admin can only delete activities related to their school
        $checkSekolahSQL = "SELECT * FROM aktiviti WHERE AK_ID = ? AND SK_Kod_Sek = ?";
        $stmtSekolah = $conn->prepare($checkSekolahSQL);
        $stmtSekolah->bind_param("is", $AK_ID, $SK_Kod_Sek);
        $stmtSekolah->execute();
        $resultSekolah = $stmtSekolah->get_result();

        if ($resultSekolah->num_rows === 0) {
            $_SESSION['status'] = "Anda tidak mempunyai kebenaran untuk memadam aktiviti ini.";
            $_SESSION['status_type'] = "error";
            header("Location: rekod_aktiviti.php");
            exit();
        }
    } elseif ($admin_role !== 'negeri') {
        $_SESSION['status'] = "Unauthorized admin role.";
        $_SESSION['status_type'] = "error";
        header("Location: rekod_aktiviti.php");
        exit();
    }
} else {
    $_SESSION['status'] = "Unauthorized role.";
    $_SESSION['status_type'] = "error";
    header("Location: rekod_aktiviti.php");
    exit();
}

// **Step 2: Proceed to Delete**
$conn->begin_transaction();

try {
    // Delete peserta records related to this activity
    $deletePesertaSQL = "DELETE FROM peserta WHERE AK_ID = ?";
    $stmtPeserta = $conn->prepare($deletePesertaSQL);
    $stmtPeserta->bind_param("i", $AK_ID);
    $stmtPeserta->execute();

    // Delete pembimbing records related to this activity
    $deletePembimbingSQL = "DELETE FROM pembimbing WHERE AK_ID = ?";
    $stmtPembimbing = $conn->prepare($deletePembimbingSQL);
    $stmtPembimbing->bind_param("i", $AK_ID);
    $stmtPembimbing->execute();

    // Finally, delete the aktiviti record
    $deleteAktivitiSQL = "DELETE FROM aktiviti WHERE AK_ID = ?";
    $stmtAktiviti = $conn->prepare($deleteAktivitiSQL);
    $stmtAktiviti->bind_param("i", $AK_ID);
    $stmtAktiviti->execute();

    // Commit transaction
    $conn->commit();

    $_SESSION['status'] = "Rekod aktiviti berjaya dipadam.";
    $_SESSION['status_type'] = "success";
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['status'] = "Ralat memadam aktiviti: " . $e->getMessage();
    $_SESSION['status_type'] = "error";
}

header("Location: rekod_aktiviti.php");
exit();

$conn->close();
?>
