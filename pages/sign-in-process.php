<?php
    session_start();
    include 'db_connect.php';

    // Check if the form is submitted
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Get form data
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role_type = $_POST['role_type'];  // 'guru' or 'admin'
        $admin_role = isset($_POST['admin_role']) ? $_POST['admin_role'] : '';  // For admin roles (Negeri, PPD, Sekolah)

        // Validate and sanitize email input
        $email = mysqli_real_escape_string($conn, $email);

        // Check the role type
        if ($role_type == 'guru') {
            // Query for Guru
            $query = "SELECT * FROM Guru WHERE GR_Email = '$email'";
            $result = mysqli_query($conn, $query);

            if (mysqli_num_rows($result) > 0) {
                // Fetch user data
                $user = mysqli_fetch_assoc($result);

                // Verify password
                if (password_verify($password, $user['GR_Password'])) {
                    // Check if password is the default password
                    if ($password === 'Abcd1234') {
                        $_SESSION['role'] = 'guru';
                        $_SESSION['GR_Email'] = $user['GR_Email'];
                        $_SESSION['name'] = $user['GR_Nama'];
                        $_SESSION['SK_Kod_Sek'] = $user['SK_Kod_Sek'];  // Store School code for admin
                        $_SESSION['PPD_ID'] = $user['PPD_ID'];  // Store PPD code for admin
                        
                        // Redirect to edit profile page
                        header("Location: edit-profile.php?update-password=true");
                        exit();
                    }

                    // Password is correct, store user info in session
                    $_SESSION['role'] = 'guru';
                    $_SESSION['GR_Email'] = $user['GR_Email'];  // Store Guru Email
                    $_SESSION['GR_IC'] = $user['GR_IC'];  // Store Guru IC
                    $_SESSION['SK_Kod_Sek'] = $user['SK_Kod_Sek'];  // Store School code for admin
                    $_SESSION['PPD_ID'] = $user['PPD_ID'];  // Store PPD code for admin
                    $_SESSION['name'] = $user['GR_Nama'];  // Store Guru Name
                    
                    header("Location: dashboard.php");  // Redirect to dashboard
                    exit();
                } else {
                    $_SESSION['status'] = "Maklumat guru tidak sah. Sila pastikan maklumat diisi dengan betul.";
                    $_SESSION['status_type'] = "error";
                    header("location: sign-in.php");
                }
            } else {
                $_SESSION['status'] = "Guru tidak dijumpai! Sila pastikan maklumat diisi dengan betul.";
                $_SESSION['status_type'] = "warning";
                header("location: sign-in.php");
            }

        } elseif ($role_type == 'admin') {
            // Query for Admin, check admin role type (Negeri, PPD, Sekolah)
            $query = "SELECT * FROM Admin WHERE AD_Email = '$email' AND AD_Jenis = '$admin_role'";
            $result = mysqli_query($conn, $query);

            if (mysqli_num_rows($result) > 0) {
                // Fetch admin data
                $user = mysqli_fetch_assoc($result);

                // Verify password
                if (password_verify($password, $user['AD_Password'])) {
                    // Check if password is the default password
                    if ($password === 'Abcd1234') {
                        $_SESSION['role'] = 'admin';
                        $_SESSION['AD_Email'] = $user['AD_Email'];
                        $_SESSION['admin_role'] = $admin_role;
                        $_SESSION['name'] = $user['AD_Nama'];
                        $_SESSION['SK_Kod_Sek'] = $user['SK_Kod_Sek'];  // Add this line to store SK_Kod_Sek
                        $_SESSION['PPD_ID'] = $user['PPD_ID'];  // Add this line to store PPD_ID
                        
                        // Redirect to edit profile page
                        $_SESSION['status'] = "Sila kemas kini kata laluan anda.";
                        $_SESSION['status_type'] = "info";
                        header("Location: edit_profile.php?update-password=true");
                        exit();
                    }

                    // Password is correct, store admin info in session
                    $_SESSION['role'] = 'admin';
                    $_SESSION['AD_Email'] = $user['AD_Email'];  // Store Admin Email
                    $_SESSION['admin_role'] = $admin_role;  // Store admin role
                    $_SESSION['SK_Kod_Sek'] = $user['SK_Kod_Sek'];  // Store School code for admin
                    $_SESSION['PPD_ID'] = $user['PPD_ID'];  // Store PPD code for admin
                    $_SESSION['name'] = $user['AD_Nama'];  // Store Admin Name

                    // Redirect based on admin role
                    if ($admin_role == 'Negeri') {
                        header("Location: dashboard.php?role=negeri");
                    } elseif ($admin_role == 'PPD') {
                        header("Location: dashboard.php?role=ppd");
                    } else {
                        header("Location: dashboard.php?role=sekolah");
                    }
                    exit();
                } else {
                    $_SESSION['status'] = "Maklumat admin tidak sah. Sila pastikan maklumat diisi dengan betul.";
                    $_SESSION['status_type'] = "error";
                    header("location: sign-in.php");
                }
            } else {
                $_SESSION['status'] = "Admin tidak dijumpai dengan emel ini! Sila pastikan maklumat diisi dengan betul.";
                $_SESSION['status_type'] = "warning";
                header("location: sign-in.php");
            }

        }
    }
?>
