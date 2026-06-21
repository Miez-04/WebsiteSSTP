<?php
    session_start(); // Start the session

    include('db_connect.php'); 

    // Check if the form is submitted
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Retrieve the form data
        $GR_IC = mysqli_real_escape_string($conn, $_POST['GR_IC']);
        $GR_Nama = strtoupper(mysqli_real_escape_string($conn, $_POST['GR_Nama']));
        $GR_No_Tel = mysqli_real_escape_string($conn, $_POST['GR_No_Tel']);
        $GR_Email = mysqli_real_escape_string($conn, $_POST['GR_Email']);
        $GR_Password = mysqli_real_escape_string($conn, $_POST['GR_Password']);
        $SK_Kod_Sek = strtoupper(mysqli_real_escape_string($conn, $_POST['SK_Kod_Sek']));

        // Automatically set the role to 'guru' for new signups
        $GR_Jenis = 'guru';

        // Validate email format
        if (!filter_var($GR_Email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['status'] = "Format emel tidak sah.";
            $_SESSION['status_type'] = "error";
            header("Location: sign-up.php");
            exit();
        }

        // Check if IC already exists
        $sql_check_GR_IC = "SELECT * FROM guru WHERE GR_IC = '$GR_IC'";
        $result_check_ic = mysqli_query($conn, $sql_check_GR_IC);

        if (mysqli_num_rows($result_check_ic) > 0) {
            // IC already exists, redirect back with an error message
            $_SESSION['status'] = "No. k/p telah wujud! Sila guna no. k/p yang lain.";
            $_SESSION['status_type'] = "error";
            header("Location: sign-up.php");
            exit();
        }

        // Verify if the school code exists
        $sql_check_SK_Kod_Sek = "SELECT * FROM sekolah WHERE SK_Kod_Sek = '$SK_Kod_Sek'";
        $result_check_sekolah = mysqli_query($conn, $sql_check_SK_Kod_Sek);

        if (mysqli_num_rows($result_check_sekolah) == 0) {
            $_SESSION['status'] = "Kod sekolah tidak sah.";
            $_SESSION['status_type'] = "error";
            header("Location: sign-up.php");
            exit();
        }

        // Hash the password
        $hashed_password = password_hash($GR_Password, PASSWORD_DEFAULT);

        // Insert new user into the database
        $sql = "INSERT INTO guru (GR_IC, GR_Nama, GR_No_Tel, GR_Email, GR_Password, GR_Jenis, SK_Kod_Sek)
                VALUES ('$GR_IC', '$GR_Nama', '$GR_No_Tel', '$GR_Email', '$hashed_password', '$GR_Jenis', '$SK_Kod_Sek')";

        if (mysqli_query($conn, $sql)) {
            // Successful registration, redirect to login page
            $_SESSION['status'] = "Pengguna berjaya disimpan.";
            $_SESSION['status_type'] = "success";
            header("Location: sign-in.php");
            exit();
        } else {
            // Error inserting data
            $_SESSION['status'] = "Pengguna gagal disimpan: " . mysqli_error($conn);
            $_SESSION['status_type'] = "error";
            header("Location: sign-up.php");
        }
    }

    mysqli_close($conn);
?>
