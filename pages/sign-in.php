<?php
  session_start();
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
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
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

<body class="bg-gray-200">
<main class="main-content mt-0">
  <div class="page-header align-items-start align-items-center min-vh-100" style="background-image: url('https://images.unsplash.com/photo-1497294815431-9365093b7331?ixlib=rb-1.2.1&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1950&q=80');">
    <span class="mask bg-gradient-dark opacity-5"></span>
      <div class="container my-auto mx-auto align-items-center">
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
            <div class="alert alert-<?php echo $statusType; ?> alert-dismissible fade show" style="width: 99%;" role="alert">
                <strong>Notifikasi : </strong> <?php echo $_SESSION['status']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">X</button>
            </div>
            <br>
            <?php
            unset($_SESSION['status']);       // Clear the status message
            unset($_SESSION['status_type']); // Clear the status type
              }
        ?>  
      <div class="row">
        <div class="col-lg-4 col-md-8 col-12 mx-auto">
          <div class="card z-index-0 fadeIn3 fadeInBottom" style="border-color:black">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg py-3 pe-1" style="border:1px solid black">
                <h4 class="text-white font-weight-bolder text-center mt-2 mb-0">Log Masuk</h4>
                <div class="row mt-3">
                </div>
              </div>
            </div>
            <div class="card-body">
              <form role="form" class="text-start" method="POST" action="sign-in-process.php">
                  <!-- Email for Admin and Guru -->
                  <div class="input-group input-group-outline my-3">
                      <label class="form-label"></label>
                      <input type="email" class="form-control" name="email" placeholder="Emel" required>
                  </div>

                  <!-- Password input -->
                  <div class="input-group input-group-outline mb-3">
                      <label class="form-label"></label>
                      <input type="password" class="form-control" name="password" placeholder="Kata laluan" required>
                  </div>

                  <!-- Role selection (Radio buttons for Admin or Guru) -->
                  <div class="mb-3">
                      <label class="form-label">Log masuk sebagai:</label>
                      <div class="form-check">
                          <input class="form-check-input" type="radio" name="role_type" value="guru" id="guruRadio" checked>
                          <label class="form-check-label" for="guruRadio">Guru</label>
                      </div>
                      <div class="form-check">
                          <input class="form-check-input" type="radio" name="role_type" value="admin" id="adminRadio">
                          <label class="form-check-label" for="adminRadio">Admin</label>
                      </div>

                      <!-- Admin role selection (Dropdown, only shown if Admin is selected) -->
                      <div id="adminRoleSection" style="display:none;">
                          <label class="form-label">Pilih kategori admin:</label>
                          <select class="form-select" name="admin_role" aria-label="Pilih jenis admin" style="border:1px solid lightgray; padding-left:5px;">
                              <option value="Negeri">Negeri</option>
                              <option value="PPD">PPD</option>
                              <option value="Sekolah">Sekolah</option>
                          </select>
                      </div>
                  </div>

                  <!-- Submit button -->
                  <div class="text-center">
                      <button type="submit" class="btn bg-gradient-dark w-100 my-4 mb-2">Log Masuk</button>
                  </div>

                  <p class="mt-2 text-sm text-center">
                      <a href="../pages/sign-up.php" class="text-danger text-gradient font-weight-bold me-4">
                          <i class="fas fa-user-plus"></i> Daftar Pengguna 
                      </a>
                      <a href="../pages/forgot-password.php" class="text-info text-gradient font-weight-bold">
                          <i class="fas fa-key"></i> Set semula kata laluan
                      </a><br><br>              
                      <a href="../pages/penyertaan.php" class="text-success text-gradient font-weight-bold">
                          <i class="fas fa-graduation-cap"></i> Halaman Pelajar
                      </a>
                  </p>

              </form>
            </div>
          </div>
        </div>
      </div>
    </div>

  <!--   Core JS Files   -->
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>

  <script>
        // Event listener for Guru radio button
        document.getElementById('guruRadio').addEventListener('change', function() {
            document.getElementById('adminRoleSection').style.display = 'none';  // Hide admin role dropdown
        });

        // Event listener for Admin radio button
        document.getElementById('adminRadio').addEventListener('change', function() {
            document.getElementById('adminRoleSection').style.display = 'block';  // Show admin role dropdown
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
