<?php
  session_start();
  include 'db_connect.php';

  if (!isset($_SESSION['role'])) {
      header('Location: sign-in.php');
      exit();
  }

    $role = $_SESSION['role'];

    $role = $_SESSION['role'];
      if($role == 'admin'){
        $admin_role = $_SESSION['admin_role']; 
    }

    $email = '';
    $query = '';

  if ($role === 'guru') {
      $email = $_SESSION['GR_Email'] ?? '';
      $query = "SELECT guru.GR_Nama, guru.GR_IC, guru.GR_No_Tel, guru.GR_Email, 
                sekolah.SK_Nama, sekolah.SK_Kod_Sek, sekolah.SK_Emel1, sekolah.SK_Emel2, PPD.PPD_Nama
                FROM guru
                JOIN sekolah ON guru.SK_Kod_Sek = sekolah.SK_Kod_Sek
                JOIN PPD ON sekolah.PPD_ID = PPD.PPD_ID
                WHERE guru.GR_Email = ?";
  } elseif ($role === 'admin') {
      $email = $_SESSION['AD_Email'] ?? '';
      $query = "SELECT admin.AD_Nama, admin.AD_Email, admin.AD_Jenis, admin.SK_Kod_Sek, admin.PPD_ID,
                sekolah.SK_Nama, sekolah.SK_Emel1, sekolah.SK_Emel2, ppd.PPD_Nama
                FROM admin
                LEFT JOIN sekolah AS sekolah ON admin.SK_Kod_Sek = sekolah.SK_Kod_Sek
                LEFT JOIN PPD AS ppd ON admin.PPD_ID = PPD.PPD_ID
                WHERE admin.AD_Email = ?";


  } else {
      header('Location: sign-in.php');
      exit();
  }

  
  
  
  if ($stmt = $conn->prepare($query)) {
    $stmt->bind_param("s", $email);
      $stmt->execute();
      $result = $stmt->get_result();
      $user = $result->fetch_assoc();
      
      if (!$user) {
        echo "No user found.";
        exit();
      }
      $stmt->close();
    } else {
      echo "Database error.";
      exit();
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

<body class="g-sidenav-show bg-light">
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
              <i class="fa fa-address-book  opacity-5"></i>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Profil Pengguna</li>
          </ol>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4 justify-content-end" id="navbar">
          <ul class="navbar-nav d-flex justify-content-end">
            <li class="nav-item d-flex align-items-center justify-content-end">
              <nav>
                <ul class="nav justify-content-end">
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
    
    <div class="container-fluid px-2 px-sm-4">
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
      <div class="page-header min-height-300 border-radius-xl mt-2" style="background-image: url('https://images.unsplash.com/photo-1531512073830-ba890ca4eba2?ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80');">
        <span class="mask bg-gradient-dark opacity-6"></span>
      </div>
      <div class="card card-body mx-2 mx-md-2 mt-n6" style="border-color:lightgrey;">
        <div class="row gx-4 mb-2">
          <div class="col-auto my-auto" style="padding:12px">
            <div class="h-100">
              <h5 class="mb-1 text-uppercase"><?php echo ($_SESSION['role'] == 'guru') ? $user['GR_Nama'] : $user['AD_Nama']; ?></h5>
              <p class="mb-0 font-weight-bold text-sm text-start text-uppercase"><?php echo ($_SESSION['role'] == 'guru') ? "Guru" : "Admin"; ?></p>
            </div>
          </div>
          <div class="col-auto my-auto ms-auto text-end">
            <a href="edit_profile.php" class="btn btn-warning btn-sm mb-0">KEMAS KINI</a>
          </div>
        </div>

        <hr class="horizontal-dark mt-0 mb-4">
        <?php
        if($role === 'guru'){
        ?>
        <div class="row text-uppercase">
          <div class="col-md-6 text-start">
            <h6 class="text-dark text-sm font-weight-bolder">Maklumat Pengguna</h6>
            <ul class="list-group text-start">
              <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Nama:</strong> &nbsp;<?php echo $user['GR_Nama']; ?> </li>
              <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">No. Kad Pengenalan:</strong> &nbsp;<?php echo $user['GR_IC']; ?> </li>
              <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">No. Telefon:</strong> &nbsp;<?php echo $user['GR_No_Tel']; ?> </li>
              <li class="list-group-item border-0 ps-0 text-sm text-lowercase"><strong class="text-dark  text-uppercase">Emel:</strong> &nbsp;<?php echo $user['GR_Email']; ?> </li>
            </ul>
          </div>
          <div class="col-md-6 text-start">
            <h6 class="text-dark text-sm font-weight-bolder">Maklumat Sekolah</h6>
            <ul class="list-group text-start">
              <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Kod Sekolah:</strong> &nbsp;<?php echo $user['SK_Kod_Sek'];?> </li>
              <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Nama Sekolah:</strong> &nbsp;<?php echo $user['SK_Nama']; ?> </li>
              <li class="list-group-item border-0 ps-0 text-sm text-lowercase"><strong class="text-dark text-uppercase">Emel DELIMa:</strong> &nbsp;<?php echo $user['SK_Emel1']; ?> </li>
              <li class="list-group-item border-0 ps-0 text-sm text-lowercase"><strong class="text-dark text-uppercase">Emel Rasmi:</strong> &nbsp;<?php echo $user['SK_Emel2']; ?> </li>
              <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Daerah:</strong> &nbsp;<?php echo $user['PPD_Nama']; ?> </li>
            </ul>
          </div>
        </div>
        <?php
        }
        ?>
        <?php
          if ($role === 'admin') {
          ?>
          <div class="row text-uppercase">
            <div class="col-md-6 text-start">
              <h6 class="text-dark text-sm font-weight-bolder">Maklumat Pengguna</h6>
              <ul class="list-group text-start">
                <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Nama:</strong> &nbsp;<?php echo $user['AD_Nama']; ?> </li>
                <li class="list-group-item border-0 ps-0 text-sm text-lowercase"><strong class="text-dark text-uppercase">Emel:</strong> &nbsp;<?php echo $user['AD_Email']; ?> </li>
              </ul>
            </div>
            <div class="col-md-6 text-start">
              <h6 class="text-dark text-sm font-weight-bolder">Maklumat Institusi</h6>
              <ul class="list-group text-start">
                <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Kod Sekolah:</strong> &nbsp;<?php echo ($user['SK_Kod_Sek'] ?? '-'); ?> </li>
                <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Nama Sekolah:</strong> &nbsp;<?php echo ($user['SK_Nama'] ?? '-'); ?> </li>
                <li class="list-group-item border-0 ps-0 text-sm text-lowercase"><strong class="text-dark text-uppercase">Emel DELIMa:</strong> &nbsp;<?php echo ($user['SK_Emel1'] ?? '-'); ?> </li>
                <li class="list-group-item border-0 ps-0 text-sm text-lowercase"><strong class="text-dark text-uppercase">Emel Rasmi:</strong> &nbsp;<?php echo ($user['SK_Emel2'] ?? '-'); ?> </li>
                <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Daerah:</strong> &nbsp;<?php echo ($user['PPD_Nama'] ?? '-'); ?> </li>
              </ul>
            </div>
          </div>
          <?php
          }
          ?>
      </div>
    </div>
  </main>
  
  <footer class="footer py-4  ">
        <div class="container-fluid">
          <div class="row align-items-center" style="padding-left:18%;">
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