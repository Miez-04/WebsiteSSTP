<?php
  require ("db_connect.php");

  // Check if the 'error' query parameter is set in the URL
  $error_message = '';
  if (isset($_GET['error']) && $_GET['error'] == 'ic_exists') {
      $error_message = 'No. K/P sudah wujud. Sila ke log masuk atau gunakan no. K/P.';
  }
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/logo sstp.jpg">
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
</head>

<body class="">
  <div class="container position-sticky z-index-sticky top-0">
    <div class="row">
      <div class="col-12">
      </div>
    </div>
  </div>

  <style>
    .input-container {
      display: flex;
      width: 100%;
    }
    .disabled-part {
      background-color: #f1f1f1;
      border: 1px solid #ccc;
      border-radius: 0 8px 8px 0;
      border-left: 0px;
      padding: 8px;
      width: 50%;
      text-align: center;
      color: #888;
      font-weight: bold;
    }
    .editable-part {
      width: 50%;
      padding: 8px;
      border: 1px solid #ccc;  
      border-radius: 8px 0 0 8px;
    }
  </style>

  <main class="main-content  mt-0">
    <section>
      <div class="page-header min-vh-100" style="background-color: #e5e7e9;">
        <div class="container">
          <div class="row">
            <div class="col-6 d-lg-flex d-none h-100 my-auto pe-0 position-absolute top-0 start-0 text-center justify-content-center flex-column">
              <div class="position-relative bg-gradient-primary h-100 m-3 px-7 border-radius-lg d-flex flex-column justify-content-center" style="background-image: url('../assets/img/sign-up\ bg.jpeg'); background-size: cover;">
              </div>
            </div>
            <div class="col-xl-4 col-lg-5 col-md-7 d-flex flex-column ms-auto me-auto ms-lg-auto me-lg-5">
              <!-- White container starts here -->
              <div class="card card-plain" style="background-color: white; padding: 30px; border-radius: 10px;">
                <div class="card-header">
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
                    <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" style="width: auto;" role="alert">
                        <strong>Notifikasi : </strong> <?php echo $_SESSION['status']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">X</button>
                    </div>
                    <br>
                    <?php
                    unset($_SESSION['status']);       // Clear the status message
                    unset($_SESSION['status_type']); // Clear the status type
                      }
                  ?>
                  <h4 class="font-weight-bolder">Daftar Pengguna</h4>
                  <p class="mb-0">Masukkan email dan password untuk mendaftar</p>
                </div>
                <div class="card-body">
                <form role="form" action="sign-up-process.php" method="post">
                  <div class="input-group input-group-outline mb-4">
                    <label class="form-label"></label>
                    <input type="text" name="GR_IC" class="form-control custom-input" placeholder="No. K/P (111087030123)" required>
                  </div>
                  <div class="input-group input-group-outline mb-4">
                    <label class="form-label"></label>
                    <input type="text" name="GR_Nama" class="form-control custom-input" placeholder="Nama" required>
                  </div>
                  <div class="input-group input-group-outline mb-4">
                    <label class="form-label"></label>
                    <input type="text" name="GR_No_Tel" class="form-control custom-input" placeholder="No. Telefon (01234567890)" required>
                  </div>
                  <div class="input-container mb-4">
                    <!-- Editable Part -->
                    <input type="text" id="editable-part" name="GR_Email_Prefix" class="editable-part custom-input" placeholder="g-123456" required>
                    <!-- Disabled Part -->
                    <div class="disabled-part" id="disabled-part">@moe-dl.edu.my</div>
                  </div>
                  <div class="input-group input-group-outline mb-4">
                    <label class="form-label"></label>
                    <input type="password" name="GR_Password" class="form-control custom-input" placeholder="Password" required>
                  </div>
                  <div class="input-group input-group-outline">
                    <label class="form-label"></label>
                    <input type="text" name="SK_Kod_Sek" id="SK_Kod_Sek" style="margin-bottom: 1px;" class="form-control custom-input text-uppercase" placeholder="Kod Sekolah" required>
                  </div>
                  <div class="">
                    <label class="form-label mt-0"></label>
                    <input type="text" id="school_name" style="border:1px solid lightgray; padding: 7px;" class="form-control custom-input" placeholder="Masukkan kod sekolah" readonly>
                  </div>
                  <div class="text-center">
                    <button type="submit" class="btn btn-lg bg-gradient-dark btn-lg w-100 mt-4 mb-0">Daftar</button>
                  </div>
                </form>
                </div>

                <div class="card-footer text-center pt-0 px-lg-2 px-1">
                  <p class="mb-2 text-sm mx-auto">
                    Sudah mempunyai akaun?
                    <a href="../pages/sign-in.php" class="text-primary text-gradient font-weight-bold">Log Masuk</a>
                  </p>
                </div>
              </div>
              <!-- White container ends here -->
            </div>
          </div>
        </div>
      </div>      
      
    </section>
    
  </main>
  <!--   Core JS Files   -->
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>

  <script>
    // JavaScript to combine the static part with the user input
    document.getElementById("editable-part").addEventListener("input", function() {
      var staticPart = document.getElementById("disabled-part").textContent;
      var userInput = document.getElementById("editable-part").value;
      var fullEmail = userInput + staticPart;

      // Set the full email into the hidden input field
      var hiddenEmailField = document.createElement("input");
      hiddenEmailField.type = "hidden";
      hiddenEmailField.name = "GR_Email";  // Ensure this matches the name in the form
      hiddenEmailField.value = fullEmail;

      // Append the hidden field to the form
      var form = document.querySelector("form");
      form.appendChild(hiddenEmailField);
    });
  </script>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    $(document).ready(function () {
        $('#SK_Kod_Sek').on('input', function () {
            var schoolCode = $(this).val();

            // Check if the input is not empty
            if (schoolCode.trim() !== '') {
                $.ajax({
                    url: 'get_sk.php', // PHP script to fetch school name
                    type: 'POST',
                    data: { SK_Kod_Sek: schoolCode },
                    success: function (response) {
                        // Update the school name field with the fetched name
                        $('#school_name').val(response);
                    },
                    error: function () {
                        // Clear the school name field if an error occurs
                        $('#school_name').val('Kod sekolah tidak dijumpai');
                    }
                });
            } else {
                // Clear the school name field if input is empty
                $('#school_name').val('Masukkan kod sekolah');
            }
        });
    });
  </script>

  <script>
    var win = navigator.platform.indexOf('Win') > -1;
    if (win && document.querySelector('#sidenav-scrollbar')) {
      var options = {
        damping: '0.5'
      }
      Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
    }
  </script>
  <!-- Github buttons -->
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <!-- Control Center for Material Dashboard: parallax effects, scripts for the example pages etc -->
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>

</html>