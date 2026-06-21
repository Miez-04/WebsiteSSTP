<?php
    session_start();
    include('db_connect.php');

    if (isset($_GET['token'])) {
        $token = $_GET['token'];

        // Check if the token exists in the reset_password table
        $query = "SELECT * FROM reset_password WHERE RP_Token = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $email = $row['RP_Email'];
            $jenis = $row['RP_Jenis']; // Get the RP_Jenis value to determine the table
            $expiration = $row['RP_Expiration'];

            // Check if the token has expired
            $currentTime = date('Y-m-d H:i:s');
            if ($currentTime < $expiration) {
                // Token is valid, allow user to reset password
                if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                    // Get the new password
                    $newPassword = $_POST['new_password'];
                    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

                    // Update the password based on RP_Jenis (guru or admin)
                    if ($jenis == 'guru') {
                        // Update the password in the 'guru' table
                        $updateQuery = "UPDATE guru SET GR_Password = ? WHERE GR_Email = ?";
                    } else if ($jenis == 'admin') {
                        // Update the password in the 'admin' table
                        $updateQuery = "UPDATE admin SET AD_Password = ? WHERE AD_Email = ?";
                    } else {
                        // If RP_Jenis is neither 'guru' nor 'admin', we can handle this case accordingly
                        $_SESSION['status'] = "Jenis pengguna tidak sah!";
                        $_SESSION['status_type'] = "error";
                        header("Location: reset_password.php"); // Redirect to a page with an error message
                        exit();
                    }

                    // Prepare and execute the update statement
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bind_param('ss', $hashedPassword, $email);

                    if ($updateStmt->execute()) {
                        // Delete the token from the reset_password table
                        $deleteTokenQuery = "DELETE FROM reset_password WHERE RP_Token = ?";
                        $deleteStmt = $conn->prepare($deleteTokenQuery);
                        $deleteStmt->bind_param('s', $token);
                        $deleteStmt->execute();

                        $_SESSION['status'] = "Kata laluan berjaya dikemas kini. Sila log ke log masuk.";
                        $_SESSION['status_type'] = "success";
                    } else {
                        $_SESSION['status'] = "Ralat mengemas kini kata laluan!";
                        $_SESSION['status_type'] = "error";
                    }
                }
            } else {
                $_SESSION['status'] = "Pautan telah tamat tempoh. Sila minta pautan sekali lagi";
                $_SESSION['status_type'] = "warning";
            }
        } else {
            $_SESSION['status'] = "Token tidak sah atau tamat tempoh!";
            $_SESSION['status_type'] = "error";
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/logo sstp.jpg">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <title>
    SSTP JPNK
  </title>
  <!--     Fonts and icons     -->
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <!-- Nucleo Icons -->
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <!-- Font Awesome Icons -->
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <!-- Material Icons -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <!-- CSS Files -->
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
  <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: #fff;
            padding: 20px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 100%;
            max-width: 400px;
        }
        h2 {
            margin-bottom: 20px;
            font-size: 1.5em;
        }
        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        label {
            font-weight: bold;
            text-align: left;
        }
        input[type="password"] {
            padding: 10px;
            font-size: 1em;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 100%;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 15px;
            font-size: 1em;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .message {
            padding: 10px;
            background: #ffeeba;
            color: #856404;
            border: 1px solid #ffeeba;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body style="background-color: #856404;">
        
    <div class="container">
        <?php
          if (isset($_SESSION['status']) && isset($_SESSION['status_type'])) {
            // Assign the status type to a Bootstrap alert class
            $statusType = '';
            switch ($_SESSION['status_type']) {
                case 'success':
                    $statusType = 'success'; // Green
                    break;
                case 'error':
                    $statusType = 'danger'; // Red
                    break;
                case 'info':
                    $statusType = 'info'; // Blue
                    break;
                case 'warning':
                default:
                    $statusType = 'warning'; // Yellow (default)
                    break;
            }
            ?>
            <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" style="width: 98%;" role="alert">
                <strong>Notifikasi : </strong> <?php echo $_SESSION['status']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">X</button>
            </div>
            <br>
            <?php
            unset($_SESSION['status']);       // Clear the status message
            unset($_SESSION['status_type']); // Clear the status type
              }
        ?>
        <?php if (isset($token) && $result->num_rows > 0 && $currentTime < $expiration): ?>
            <h2>Set Semula Kata Laluan</h2>
            <form method="POST" action="">
                <label for="new_password">Kata laluan baharu:</label>
                <input type="password" id="new_password" name="new_password" required>
                <button type="submit">Kemas kini</button>
            </form><br>
            <?php else: ?>
                <?php endif; ?><br>
                <a href="sign-in.php" class="btn btn-warning btn-sm mb-0">Ke Log Masuk</a>
    </div>
</body>
</html>
