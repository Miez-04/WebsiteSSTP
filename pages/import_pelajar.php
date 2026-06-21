<?php
  session_start();
  include 'db_connect.php';

  // Check if the session variables are set properly
  if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
    $_SESSION['status'] = "Data untuk sesi anda tidak mencukupi! Sila log masuk semula";
    $_SESSION['status_type'] = "error";
    header('Location: dashboard.php');
  }

  // Additional check: If role is 'admin', ensure admin_role is set
  if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_role'])) {
    $_SESSION['status'] = "Kategori admin tidak diset! Sila log masuk semula";
    $_SESSION['status_type'] = "error";
    header('Location: dashboard.php');
  }

  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  // Ensure SK_Kod_Sek is in session
  if (!isset($_SESSION['SK_Kod_Sek'])) {
      die("School code (SK_Kod_Sek) not found in session.");
  }

  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek']; // Retrieve SK_Kod_Sek from session

  // Check if the search query has been made
  $searchQuery = "";
  $result = null;
  $showTable = false;  // This variable controls whether the table should be displayed

  if (isset($_GET['search']) && !empty($_GET['search'])) {
      $searchQuery = $conn->real_escape_string($_GET['search']);
      
      // Query the transfer table with the search input for TF_Nama and MD_IC
      $sql = "SELECT TF_ID, TF_Nama, TF_Email, TF_No_Tel, TF_Jenis, MD_IC 
              FROM transfer 
              WHERE TF_Nama LIKE ? OR MD_IC LIKE ?";
      $stmt = $conn->prepare($sql);

      if ($stmt) {
          $searchTerm = "%" . $searchQuery . "%";  // Prepare the search query to look for both Name and IC
          $stmt->bind_param("ss", $searchTerm, $searchTerm);
          $stmt->execute();
          $result = $stmt->get_result();
          $showTable = true;  // Set this to true to show the table after the search is made
      } else {
          die("Error preparing search query: " . $conn->error);
      }
  } 

  // Handle the import process
  if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['TF_ID'])) {
      $TF_ID = $conn->real_escape_string($_GET['TF_ID']);

      // Fetch student data from the transfer table
      $sql_fetch = "SELECT TF_Nama, TF_Email, TF_No_Tel, TF_Jenis, MD_IC FROM transfer WHERE TF_ID = ?";
      $stmt_fetch = $conn->prepare($sql_fetch);

      if ($stmt_fetch) {
          $stmt_fetch->bind_param("i", $TF_ID);

          if ($stmt_fetch->execute()) {
              $result_fetch = $stmt_fetch->get_result();

              if ($result_fetch->num_rows > 0) {
                  $student = $result_fetch->fetch_assoc();

                  // Insert student data into the murid table
                  $sql_insert = "INSERT INTO murid (MD_IC, MD_Nama, MD_Email, MD_No_Tel, MD_Jenis, SK_Kod_Sek) 
                                VALUES (?, ?, ?, ?, ?, ?)";
                  $stmt_insert = $conn->prepare($sql_insert);

                  if ($stmt_insert) {
                      $stmt_insert->bind_param(
                          "ssssss",
                          $student['MD_IC'],
                          $student['TF_Nama'],
                          $student['TF_Email'],
                          $student['TF_No_Tel'],
                          $student['TF_Jenis'],
                          $SK_Kod_Sek
                      );

                      if ($stmt_insert->execute()) {
                          // Delete student from the transfer table after successful import
                          $sql_delete = "DELETE FROM transfer WHERE TF_ID = ?";
                          $stmt_delete = $conn->prepare($sql_delete);

                          if ($stmt_delete) {
                              $stmt_delete->bind_param("i", $TF_ID);
                              $stmt_delete->execute();
                          }

                          // Redirect back to the page with a success message
                          $_SESSION['status'] = "Pelajar berjaya diimport";
                          $_SESSION['status_type'] = "success";
                          header("Location: import_pelajar.php?status=success");
                          exit();
                      } else {
                          $_SESSION['status'] = "Ralat menyimpan data pelajar: " . $stmt_insert->error;
                          $_SESSION['status_type'] = "error";
                          header('location:import_pelajar.php');
                      }
                  } else {
                      $_SESSION['status'] = "Ralat berlaku: " . $conn->error;
                      $_SESSION['status_type'] = "error";
                      header('location:import_pelajar.php');
                  }
              } else {
                  $_SESSION['status'] = "Pelajar tidak ditemui!";
                  $_SESSION['status_type'] = "warning";
                  header('location:import_pelajar.php');
              }
          } else {
              $_SESSION['status'] = "Ralat berlaku: " . $stmt_fetch->error;
              $_SESSION['status_type'] = "error";
              header('location:import_pelajar.php');
          }
      } else {
          $_SESSION['status'] = "Error preparing fetch statement: " . $conn->error;
          $_SESSION['status_type'] = "error";
          header('location:import_pelajar.php');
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
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2 " id="sidenav-main" style="overflow: hidden; height: 120vh;">
    <div class="sidenav-header text-center">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand d-flex flex-column align-items-center px-4 py-3 m-0" href="../pages/dashboard.php" target="_blank">
        <img src="../assets/img/jata kpm jpnk.png" class="navbar-brand-img img-fluid" width="165px" height="79px" alt="main_logo">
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
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/profile.php">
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
                <a class="nav-link active bg-gradient-dark text-white dropdown-toggle" href="#" id="pelajarDropdown" data-bs-toggle="dropdown" aria-expanded="false">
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
                    <a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/import_pelajar.php">
                      <i class="fa fa-id-badge opacity-5"></i>
                      <span class="nav-link-text ms-1">import Pelajar</span>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page"><a href="import_pelajar.php"> Import Pelajar</a></li>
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
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
          <div class="card my-4" style="border-color: lightgrey;">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Import Pelajar</h6>
              </div><br>
              <div class="ms-md-auto pe-md-3 d-flex">
                <form action="import_pelajar.php" method="GET" class="d-flex">
                    <div class="input-group" style="border: 1px solid black; border-radius:5px; padding-left:5px; height:40px">
                        <label class="form-label"></label>
                        <input type="text" class="form-control" name="search" placeholder="Masukkan no. k/p pelajar">
                    </div>
                    <button type="submit" class="btn btn-primary ms-2" style="padding-left: 13px; width:30%; height:40px;">Cari</button>
                </form>
              </div>
            <?php if ($showTable): ?>
                <div class="card-body px-0 pb-2">
                    <div class="table-responsive p-0">
                        <table class="table table-info table-hover align-items-center mb-0" style="border: 4px solid black; padding:5px;">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-center text-secondary text-sm text-white bg-gradient-dark" style="border-bottom:3px solid black;">Bil</th>
                                    <th class="text-uppercase text-center text-secondary text-sm text-white bg-gradient-dark" style="border-bottom:3px solid black;">Nama</th>
                                    <th class="text-center text-uppercase text-secondary text-sm text-white bg-gradient-dark" style="border-bottom:3px solid black;">Nombor k/p</th>
                                    <th class="text-center text-uppercase text-secondary text-sm text-white bg-gradient-dark" style="border-bottom:3px solid black;">Email</th>
                                    <th class="text-center text-uppercase text-secondary text-sm text-white bg-gradient-dark" style="border-bottom:3px solid black;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($result->num_rows > 0) {
                                    $bil = 1;
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>
                                                <td class='text-center text-uppercase text-dark text-sm bg-gradient-light' style='border-bottom:1px solid black;'>{$bil}</td>
                                                <td class='text-center text-uppercase text-dark text-sm bg-gradient-light' style='border-bottom:1px solid black;'>{$row['TF_Nama']}</td>
                                                <td class='text-center text-uppercase text-dark text-sm bg-gradient-light' style='border-bottom:1px solid black;'>{$row['MD_IC']}</td>
                                                <td class='text-center text-dark text-sm bg-gradient-light' style='border-bottom:1px solid black;'>{$row['TF_Email']}</td>
                                                <td class='text-center text-uppercase text-dark text-sm bg-gradient-light' style='border-bottom:1px solid black;'>
                                                    <a href='import_pelajar.php?TF_ID={$row['TF_ID']}' class='btn btn-info btn-sm'>Import</a>
                                                </td>
                                            </tr>";
                                        $bil++;
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center bg-gradient-light' style='border-bottom:3px solid lightgray;'>No records found for the search query.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
          </div>
        </div>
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