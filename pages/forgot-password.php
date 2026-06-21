<?php
    session_start();
    include('db_connect.php');
    require __DIR__ . '/../vendor/autoload.php';

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Get user input
        $userEmail = $_POST['email'];
        $userType = $_POST['user_type']; // Represents RP_Jenis
        $userTimezone = $_POST['timezone'];

        // Check if timezone is empty
        if (empty($userTimezone)) {
            $_SESSION['status'] = "Zon masa tidak diset.";
            $_SESSION['status_type'] = "warning";
        } else {
            // Set user's timezone
            date_default_timezone_set($userTimezone);

            // Check if email exists in the database
            if ($userType == 'guru') {
                $query = "SELECT * FROM guru WHERE GR_Email = '$userEmail'";
            } elseif ($userType == 'admin') {
                $query = "SELECT * FROM admin WHERE AD_Email = '$userEmail'";
            } else {
                $_SESSION['status'] = "Sila pilih jenis pengguna.";
                $_SESSION['status_type'] = "warning";
                exit();
            }

            $result = $conn->query($query);

            if ($result->num_rows > 0) {
                // Email exists, generate reset token
                $token = bin2hex(random_bytes(50)); 
                $expiration = date('Y-m-d H:i:s', strtotime('+10 minutes')); 

                // Insert token into the reset_password table
                $tokenQuery = "INSERT INTO reset_password (RP_Email, RP_Token, RP_Expiration, RP_Jenis) 
                               VALUES ('$userEmail', '$token', '$expiration', '$userType')";
                $conn->query($tokenQuery);

                // **🔹 Set Password Reset Link**
                // 🚀 Localhost version (current)
                $resetLink = "http://localhost/websiteSSTP/pages/reset_password.php?token=" . $token;

                // 🌍 Domain version (future) - Uncomment this when you get your domain
                // $resetLink = "https://yourdomain.com/pages/reset_password.php?token=" . $token;

                // **🔹 Send Email Using PHPMailer**
                $mail = new PHPMailer\PHPMailer\PHPMailer;

                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com'; // SMTP Host
                $mail->SMTPAuth = true;
                $mail->Username = ''; // Your Gmail
                $mail->Password = ''; // Your Gmail App Password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('noreply@yourdomain.com', 'Your Website'); 
                $mail->addAddress($userEmail);
                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Request';
                $mail->Body = 'Klik pautan ini untuk set semula kata laluan: <a href="' . $resetLink . '">Set Semula Kata Laluan</a>';

                // Send email and check for errors
                if ($mail->send()) {
                    $_SESSION['status'] = "Pautan telah dihantar ke emel anda.";
                    $_SESSION['status_type'] = "info";
                } else {
                    $_SESSION['status'] = 'Ralat: ' . $mail->ErrorInfo;
                    $_SESSION['status_type'] = "error";
                }
            } else {
                $_SESSION['status'] = "Emel tidak wujud";
                $_SESSION['status_type'] = "error";
            }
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
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700,900" />
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
</head>

<body style="background-color: #ccc;">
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
        input[type="email"], select {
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
    </style>
    <script>
        function getUserTimezone() {
            var timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            document.getElementById('userTimezone').value = timezone;
        }
    </script>

    <div class="container">
        <?php
          if (isset($_SESSION['status']) && isset($_SESSION['status_type'])) {
            $statusType = '';
            switch ($_SESSION['status_type']) {
                case 'success':
                    $statusType = 'success';
                    break;
                case 'error':
                    $statusType = 'danger';
                    break;
                case 'info':
                    $statusType = 'info';
                    break;
                case 'warning':
                default:
                    $statusType = 'warning';
                    break;
            }
            ?>
            <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" style="width: 98%;" role="alert">
                <strong>Notifikasi : </strong> <?php echo $_SESSION['status']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">X</button>
            </div>
            <br>
            <?php
            unset($_SESSION['status']);
            unset($_SESSION['status_type']);
            }
        ?>
        <h2>Set Semula Kata Laluan</h2>
        <form method="POST" action="" onsubmit="getUserTimezone()">
            <label for="user_type">Pilih Jenis Pengguna:</label>
            <select name="user_type" id="user_type" required>
                <option value="guru">Guru</option>
                <option value="admin">Admin</option>
            </select>
            <label for="email">Masukkan Emel:</label>
            <input type="email" name="email" id="email" required>
            <input type="hidden" id="userTimezone" name="timezone">
            <button type="submit">Hantar pautan kemas kini kata laluan</button>
        </form>
    </div>

    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
    <script async defer src="https://buttons.github.io/buttons.js"></script>
    <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>
</html>
