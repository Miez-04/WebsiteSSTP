<?php
  session_start(); // Start the session
  include('db_connect.php'); // Include your database connection

  // Check if session variables are set
  if (!isset($_SESSION['role'])) {
      header('Location: sign-in.php');
      exit();
  }

  $role = $_SESSION['role'];
  if($role == 'admin'){
      $admin_role = $_SESSION['admin_role']; 
  }

  // Handle profile updates for `guru`
  if ($role === 'guru') {
      $email = $_SESSION['GR_Email'] ?? '';
      $sql = "SELECT 
                  GR_Nama, 
                  GR_IC, 
                  GR_No_Tel, 
                  GR_Email,
                  GR_Password,
                  SK_Kod_Sek
              FROM guru
              WHERE GR_Email = '$email'";

      $result = mysqli_query($conn, $sql);
      if (mysqli_num_rows($result) > 0) {
          $data = mysqli_fetch_assoc($result);
      } else {
          $_SESSION['status'] = "Pengguna tidak dijumpai.";
          $_SESSION['status_type'] = "warning";
          header("Location: edit_profile.php");
          exit();
      }

    // Check if the form is submitted for updating the profile
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $updated_name = mysqli_real_escape_string($conn, strtoupper($_POST['GR_Nama']));
        $updated_ic = mysqli_real_escape_string($conn, $_POST['GR_IC']);
        $updated_tel = mysqli_real_escape_string($conn, $_POST['GR_No_Tel']);
        $updated_email = mysqli_real_escape_string($conn, $_POST['GR_Email']);
        $new_password = $_POST['GR_Password'];
        $updated_kod_sek = mysqli_real_escape_string($conn, strtoupper($_POST['SK_Kod_Sek']));

        $check_user_sql = "SELECT SK_Kod_Sek FROM sekolah WHERE SK_Kod_Sek = '$updated_kod_sek'";
        $check_user_result = mysqli_query($conn, $check_user_sql);
        
        if (mysqli_num_rows($check_user_result) == 0) {
            $_SESSION['status'] = "Kod sekolah yang dimasukkan tidak wujud dalam pangkalan data. Sila pastikan kod sekolah dimasukkan dengan betul.";
            $_SESSION['status_type'] = "warning";
            header("Location: edit_profile.php");
            exit();
        }
        
        
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        } else {
            $hashed_password = $data['GR_Password']; // Keep the old password
        }

        // Update the guru's details in the database
        $update_sql = "
            UPDATE guru
            SET 
                GR_Nama = '$updated_name', 
                GR_IC = '$updated_ic', 
                GR_No_Tel = '$updated_tel', 
                GR_Email = '$updated_email', 
                GR_Password = '$hashed_password',
                SK_Kod_Sek = '$updated_kod_sek'
            WHERE GR_Email = '$email'";

        if (mysqli_query($conn, $update_sql)) {
            $_SESSION['status'] = "Profil berjaya dikemas kini.";
            $_SESSION['status_type'] = "success";
            $_SESSION['GR_Email'] = $updated_email;
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['status'] = "Ralat mengemas kini profil. Sila cuba sekali lagi.";
            $_SESSION['status_type'] = "error";
            header("Location: profile.php");
            exit();
        }
    }
  }

  // Handle profile updates for `admin`
  elseif ($role === 'admin') {
      $email = $_SESSION['AD_Email'] ?? '';
      $sql = "SELECT
                  AD_Nama,
                  AD_Email,
                  AD_Password,
                  SK_Kod_Sek,
                  PPD_ID
              FROM admin
              WHERE AD_Email = '$email'";

      $result = mysqli_query($conn, $sql);
      if (mysqli_num_rows($result) > 0) {
          $data = mysqli_fetch_assoc($result);
      } else {
          $_SESSION['status'] = "Tiada pengguna yang ditemui. Sila log masuk semula";
          $_SESSION['status_type'] = "warning";
          header("Location: profile.php");
          exit();
      }

    // Check if the form is submitted for updating the profile
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $updated_name = mysqli_real_escape_string($conn, strtoupper($_POST['AD_Nama']));
        $updated_email = mysqli_real_escape_string($conn, $_POST['AD_Email']);
        $new_password = $_POST['AD_Password'];
        $updated_kod_sek = mysqli_real_escape_string($conn, strtoupper($_POST['SK_Kod_Sek']));
        $updated_ppd_id = mysqli_real_escape_string($conn, strtoupper($_POST['PPD_ID']));

        // Role-based validation
        if ($admin_role == 'Negeri') {
            // No need to check SK_Kod_Sek and PPD_ID for negeri role
            $updated_kod_sek = mysqli_real_escape_string($conn, strtoupper($_POST['SK_Kod_Sek']));
            $updated_ppd_id = mysqli_real_escape_string($conn, strtoupper($_POST['PPD_ID']));            
        } elseif ($admin_role == 'PPD') {
            // Only check PPD_ID for ppd role
            $check_ppd_sql = "SELECT PPD_ID FROM ppd WHERE PPD_ID = '$updated_ppd_id'";
            $check_ppd_result = mysqli_query($conn, $check_ppd_sql);
            if (mysqli_num_rows($check_ppd_result) == 0) {
                $_SESSION['status'] = "Kod PPD yang dimasukkan tidak wujud dalam pangkalan data.";
                $_SESSION['status_type'] = "warning";
                header("Location: edit_profile.php");
                exit();
            }
        } elseif ($admin_role == 'Sekolah') {
            // Validate both SK_Kod_Sek and PPD_ID for school-level admins
            $check_user_sql = "SELECT SK_Kod_Sek FROM sekolah WHERE SK_Kod_Sek = '$updated_kod_sek'";
            $check_user_result = mysqli_query($conn, $check_user_sql);
            
            if (mysqli_num_rows($check_user_result) == 0) {
                $_SESSION['status'] = "Kod sekolah yang dimasukkan tidak wujud dalam pangkalan data. Sila pastikan kod sekolah dimasukkan dengan betul.";
                $_SESSION['status_type'] = "warning";
                header("Location: edit_profile.php");
                exit();
            }

            $check_ppd_sql = "SELECT PPD_ID FROM ppd WHERE PPD_ID = '$updated_ppd_id'";
            $check_ppd_result = mysqli_query($conn, $check_ppd_sql);
            if (mysqli_num_rows($check_ppd_result) == 0) {
                $_SESSION['status'] = "Kod PPD yang dimasukkan tidak wujud dalam pangkalan data.";
                $_SESSION['status_type'] = "warning";
                header("Location: edit_profile.php");
                exit();
            }
        }

        // Handle password update
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        } else {
            $hashed_password = $data['AD_Password']; // Keep the old password
        }

        // Update the admin's details in the database
        $update_sql = "
            UPDATE admin
            SET 
                AD_Nama = '$updated_name',  
                AD_Email = '$updated_email', 
                AD_Password = '$hashed_password',
                SK_Kod_Sek = '$updated_kod_sek',
                PPD_ID = '$updated_ppd_id'
            WHERE AD_Email = '$email'";

        if (mysqli_query($conn, $update_sql)) {
            $_SESSION['AD_Email'] = $updated_email;
            $_SESSION['status'] = "Profil berjaya dikemas kini.";
            $_SESSION['status_type'] = "success";
            header("Location: profile.php?update=success");
            exit();
        } else {
            echo "Ralat mengemaskini profil: " . mysqli_error($conn);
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

<body class="g-sidenav-show  bg-light">
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main" style="overflow: hidden; height: 120vh;">
    <div class="sidenav-header text-center">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand d-flex flex-column align-items-center px-4 py-3 m-0" href="../pages/dashboard.php" target="_blank">
      <img src="../assets/img/jata kpm jpnk.png" class="navbar-brand-img" width="165px" height="79px" alt="main_logo">
      </a>
      <a href="../pages/profile.php">
        <div class="user-details text-uppercase text-md mt-2">
          <strong class="text-sm"><?php echo $_SESSION['name']; ?></strong>
          <p class="text-xs text-muted"><?php echo ucfirst($_SESSION['role']); ?></p> <!-- Role: Guru or Admin -->
        </div>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-2">
    <div class="collapse navbar-collapse  w-auto " id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link text-dark" href="../pages/dashboard.php">
            <i class="fa fa-th opacity-5"></i>
            <span class="nav-link-text ms-1">Dashboard</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-briefcase opacity-5"></i>
            <span class="nav-link-text ms-1">Aktiviti</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/daftar_rekod_aktiviti.php">
                <i class="fa fa-pencil-square opacity-5"></i>
                <span class="nav-link-text ms-1">Rekod Aktiviti Baharu</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/rekod_aktiviti.php">
                <i class="fa fa-list-alt opacity-5"></i>
                <span class="nav-link-text ms-2">Senarai Rekod Aktiviti</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/statistik.php">
                <i class="fa fa-line-chart opacity-5"></i>
                <span class="nav-link-text ms-1">Statistik Aktiviti</span>
              </a>
            </li>
          </ul>
        </li>
        <?php
        if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')){
          ?>
          <li class="nav-item">
            <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-trophy opacity-5"></i>
              <span class="nav-link-text ms-1">Pertandingan</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/daftar_pertandingan.php">
                  <i class="fa fa-pencil-square opacity-5"></i>
                  <span class="nav-link-text ms-1">Daftar Pertandingan Baharu</span>
                </a>
              </li>
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/senarai_pertandingan.php">
                  <i class="fa fa-list-alt opacity-5"></i>
                  <span class="nav-link-text ms-2">Senarai Pertandingan</span>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <li class="nav-item">
            <a class="nav-link text-dark" href="../pages/laporan.php">
              <i class="fa fa-file-text opacity-5"></i>
              <span class="nav-link-text ms-1">Laporan</span>
            </a>
          </li>
          <?php if ($role === 'admin' && ($admin_role === 'Negeri')) { ?>
          <li class="nav-item">
            <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-certificate opacity-5"></i>
              <span class="nav-link-text ms-1">Sijil</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/certificate_template.php">
                  <i class="fa fa-upload opacity-5"></i>
                  <span class="nav-link-text ms-2">Muat Naik Templat Sijil</span>
                </a>
              </li>
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/generate_certificate.php">
                  <i class="fa fa-print opacity-5"></i>
                  <span class="nav-link-text ms-2">Muat Turun Sijil</span>
                </a>
              </li>
            </ul>
          </li>
          <?php } ?>
          <?php if ($role === 'guru' || $role === 'admin' && ($admin_role === 'Sekolah' || $admin_role === 'PPD')) {?>
          <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/generate_certificate.php">
                <i class="fa fa-print opacity-5"></i>
                <span class="nav-link-text ms-2">Muat Turun Sijil</span>
              </a>
            </li>
          <?php }?>
        <li class="nav-item mt-3">
          <h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-5">Ruang Pengguna</h6>
        </li>
        <li class="nav-item"><a class="nav-link active bg-gradient-dark text-white" href="../pages/profile.php">
              <i class="fa fa-user-circle opacity-5"></i>
              <span class="nav-link-text ms-1">Profil</span>
            </a>
          </li>
          <?php if ($role === 'guru') { ?>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/profil_bimbingan.php">
              <i class="fa fa-address-book opacity-5"></i>
              <span class="nav-link-text ms-1">Profil Bimbingan</span>
            </a>
          </li>
        <?php }?>
          <?php
        if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')){
        ?>
        <li class="nav-item">
          <a class="nav-link text-dark dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-user opacity-5"></i>
            <span class="nav-link-text ms-1">Admin</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
          <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/admin.php">
                <i class="fa fa-list-alt opacity-5"></i>
                <span class="nav-link-text ms-1">Senarai Admin</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/tambah_admin.php">
                <i class="fa fa-users opacity-5"></i>
                <span class="nav-link-text ms-1">Daftar Admin</span>
              </a>
            </li>
          </ul>
        </li>
        <?php } ?>
            <?php if ($role === 'admin' && ($admin_role === 'Sekolah')){?>
              <li class="nav-item">
                <a class="nav-link text-dark dropdown-toggle" href="#" id="pelajarDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fa fa-users opacity-5"></i>
                  <span class="nav-link-text ms-1">Pelajar</span>
                </a>
                <ul class="dropdown-menu" aria-labelledby="pelajarDropdown" style="padding: 5px; margin: 0;">
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" href="../pages/pelajar.php">
                      <i class="fa fa-list-alt opacity-5"></i>
                      <span class="nav-link-text ms-1">Senarai Pelajar</span>
                    </a>
                  </li>
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" href="../pages/tambah_pelajar.php">
                      <i class="fa fa-user-plus opacity-5"></i>
                      <span class="nav-link-text ms-1">Daftar Pelajar</span>
                    </a>
                  </li>
                  <li class="dropdown-item">
                    <a class="nav-link text-dark" href="../pages/import_pelajar.php">
                      <i class="fa fa-id-badge opacity-5"></i>
                      <span class="nav-link-text ms-1">Import Pelajar</span>
                    </a>
                  </li>
                </ul>
              </li>
            <?php 
            }
            ?>
        </li>
      </ul>
    </div>
  </aside>
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <!-- Navbar -->
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Halaman</a></li>
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Edit Profil Pengguna</li>
          </ol>
        </nav>
          <ul class="navbar-nav d-flex align-items-center  justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <nav>
                <ul class="nav">
                  <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                    <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
                      <div class="sidenav-toggler-inner">
                        <i class="fa fa-bars fa-lg" data-bs-toggle="tooltip" data-bs-placement="bottom" title="sidebar"></i>
                      </div>
                    </a>
                  </li>
                  <li class="nav-item d-flex align-items-center justify-content-center">
                    <a href="../pages/profile.php" class="nav-link text-body font-weight-bold px-0 d-flex align-items-center">
                      <i class="fa fa-user-circle fa-xl" data-bs-toggle="tooltip" data-bs-placement="bottom" title="profil"></i>
                    </a>
                  </li>
                  <li class="nav-item d-flex align-items-center justify-content-center">
                    <a href="../pages/sign-out.php" class="nav-link text-body font-weight-bold px-2 d-flex align-items-center">
                      <i class="fa fa-sign-out fa-xl" data-bs-toggle="tooltip" data-bs-placement="bottom" title="log keluar"></i>
                    </a>
                  </li>
                </ul>
              </nav>
            </li>
          </ul>
        </div>
      </div>
    </nav>
    <!-- End Navbar -->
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
    <div style="background-color: white; padding-left: 35px; padding-top: 25px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%;">
      <?php
      // Assuming $role is already set based on the user's session or database
      if ($role === 'guru') {
          // Display form for 'guru'
      ?>

      
        <h3>Edit Profil Guru</h3>
        <form action="edit_profile.php" method="post">
          <div class="mb-3">
            <label for="GR_Nama" class="form-label">Nama</label>
              <input type="text" class="form-control" id="GR_Nama" name="GR_Nama" 
                value="<?php echo $data['GR_Nama']; ?>" 
                style="border: 1px solid black; padding: 7px; width: 70%;">
            </div>

            <div class="mb-3">
              <label for="GR_IC" class="form-label">No.K/P</label>
                <input type="text" class="form-control" id="GR_IC" name="GR_IC" 
                  value="<?php echo $data['GR_IC']; ?>" 
                  style="border: 1px solid black; padding: 7px; width: 70%;">
            </div>

          <div class="mb-3">
              <label for="GR_No_Tel" class="form-label">No. Telefon</label>
              <input type="text" class="form-control" id="GR_No_Tel" name="GR_No_Tel" 
                  value="<?php echo $data['GR_No_Tel']; ?>" 
                  style="border: 1px solid black; padding: 7px; width: 70%;">
          </div>

          <div class="mb-3">
              <label for="GR_Email" class="form-label">Emel</label>
              <input type="email" class="form-control" id="GR_Email" name="GR_Email" 
                  value="<?php echo $data['GR_Email']; ?>" 
                  style="border: 1px solid black; padding: 7px; width: 70%;">
          </div>

          <div class="mb-3">
              <label for="GR_Password" class="form-label">Password</label>
              <input type="password" class="form-control" id="GR_Password" name="GR_Password" 
                  placeholder="Masukkan kata laluan baharu" 
                  style="border: 1px solid black; padding: 7px; width: 70%;">
          </div>

          <div class="mb-3">
              <label for="SK_Kod_Sek" class="form-label">Kod Sekolah</label>
              <input type="text" class="form-control" id="SK_Kod_Sek" name="SK_Kod_Sek" 
                  value="<?php echo $data['SK_Kod_Sek']; ?>" 
                  style="border: 1px solid black; padding: 7px; width: 70%;">
          </div>

          <button type="submit" class="btn btn-success">Simpan</button>
        </form>
        <?php
        } elseif ($role === 'admin') {
            // Display form for 'admin'
        ?>
          <h2>Edit Profil Admin</h2>
            <form action="edit_profile.php" method="post">
              <div class="mb-3">
                  <label for="AD_Nama" class="form-label">Nama</label>
                  <input type="text" class="form-control" id="AD_Nama" name="AD_Nama" 
                      value="<?php echo $data['AD_Nama']; ?>" 
                      style="border: 1px solid black; padding: 7px; width: 70%;">
              </div>

              <div class="mb-3">
                  <label for="AD_Email" class="form-label">Emel</label>
                  <input type="email" class="form-control" id="AD_Email" name="AD_Email" 
                      value="<?php echo $data['AD_Email']; ?>" 
                      style="border: 1px solid black; padding: 7px; width: 70%;">
              </div>

              <div class="mb-3">
                  <label for="AD_Password" class="form-label">Password</label>
                  <input type="password" class="form-control" id="AD_Password" name="AD_Password" 
                      placeholder="Masukkan kata laluan baharu" 
                      style="border: 1px solid black; padding: 7px; width: 70%;">
              </div>

              <div class="mb-3">
                  <label for="SK_Kod_Sek" class="form-label">Kod Sekolah</label>
                  <input type="text" class="form-control" id="SK_Kod_Sek" name="SK_Kod_Sek"  
                    value="<?php echo $data['SK_Kod_Sek']; ?>" placeholder="Masukkan kod sekolah jika berkenaan"  
                    style="border: 1px solid black; padding: 7px; width: 70%;">
              </div>

              <div class="mb-3">
                  <label for="PPD_ID" class="form-label">Kod PPD</label>
                  <input type="text" class="form-control" id="PPD_ID" name="PPD_ID"  
                    value="<?php echo $data['PPD_ID']; ?>" placeholder="Masukkan kod ppd jika berkenaan"  
                    style="border: 1px solid black; padding: 7px; width: 70%;">
              </div>
              <button type="submit" class="btn btn-success">Simpan</button>
            </form>
        <?php
        }
        ?>  
    </div>

    <footer class="footer py-4  ">
        <div class="container-fluid">
          <div class="row align-items-center justify-content-lg-between">
            <div class="col-lg-6 mb-lg-0 mb-4">
              <div class="copyright text-center text-sm text-muted text-lg-start">
                © <script>
                  document.write(new Date().getFullYear())
                </script>,
                <a href="../pages/dashboard.php" class="font-weight-bold" target="_blank">Sektor Sumber Dan Teknologi Pendidikan Jabatan Pendidikan Negeri Kelantan</a>
              </div>
            </div>
          </div>
        </div>
    </footer>
  <!--   Core JS Files   -->
  <script src="../assets/js/core/popper.min.js"></script>
  <script src="../assets/js/core/bootstrap.min.js"></script>
  <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>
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