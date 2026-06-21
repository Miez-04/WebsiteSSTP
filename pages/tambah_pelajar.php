<?php
  session_start(); // Start the session
  include('db_connect.php'); // Include your database connection

  // Check if the user is logged in
  if (!isset($_SESSION['role'])) {
      header('Location: sign-in.php');
      exit();
  }

  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  // Retrieve user role and school code
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? '';

  // Handle the form submission to add a new student
  if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit'])) {
    // Sanitize and fetch form data
    $md_nama = strtoupper(mysqli_real_escape_string($conn, $_POST['MD_Nama']));
    $md_ic = str_replace("-", "", mysqli_real_escape_string($conn, $_POST['MD_IC'])); // Remove dashes
    $md_no_tel = mysqli_real_escape_string($conn, $_POST['MD_No_Tel']);
    $md_email = mysqli_real_escape_string($conn, $_POST['MD_Email']);
    $md_jenis = mysqli_real_escape_string($conn, $_POST['MD_Jenis']);
    $sk_kod_sek = strtoupper(mysqli_real_escape_string($conn, $_POST['SK_Kod_Sek']));

    // Check if the IC already exists
    $check_ic_sql = "SELECT MD_IC FROM murid WHERE MD_IC = '$md_ic'";
    $check_ic_result = mysqli_query($conn, $check_ic_sql);

    if (mysqli_num_rows($check_ic_result) > 0) {
        $_SESSION['status'] = "No. K/P telah wujud di dalam pangkalan data. Sila guna no. K/P lain.";
        $_SESSION['status_type'] = "warning";
        header("Location: tambah_pelajar.php");
        exit();
    }

    // Verify if the school code exists
    $check_sekolah_sql = "SELECT SK_Kod_Sek FROM sekolah WHERE SK_Kod_Sek = '$sk_kod_sek'";
    $check_sekolah_result = mysqli_query($conn, $check_sekolah_sql);

    if (mysqli_num_rows($check_sekolah_result) == 0) {
        $_SESSION['status'] = "Kod sekolah tidak sah. Sila masukkan kod sekolah yang betul.";
        $_SESSION['status_type'] = "error";
        header("Location: tambah_pelajar.php");
        exit();
    }

    // Insert new student into the database
    $insert_sql = "
        INSERT INTO murid (MD_Nama, MD_IC, MD_No_Tel, MD_Email, MD_Jenis, SK_Kod_Sek)
        VALUES ('$md_nama', '$md_ic', '$md_no_tel', '$md_email', '$md_jenis', '$sk_kod_sek')";

    if (mysqli_query($conn, $insert_sql)) {
        $_SESSION['status'] = "Pelajar berjaya disimpan.";
        $_SESSION['status_type'] = "success";
        header("Location: pelajar.php");
        exit();
    } else {
        $_SESSION['status'] = "Pelajar gagal disimpan. " . mysqli_error($conn);
        $_SESSION['status_type'] = "error";
        header("Location: tambah_pelajar.php");
        exit();
    }
  }


  // Handle CSV file upload
  if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload'])) {
      if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
          $file_tmp = $_FILES['csv_file']['tmp_name'];
          $current_school = $_SESSION['SK_Kod_Sek'];

          if (!$current_school) {
              $_SESSION['status'] = "Kod sekolah tidak tersedia. Sila log masuk sekali lagi.";
              $_SESSION['status_type'] = "error";
              header("Location: tambah_pelajar.php");
              exit();
          }

          // Delete existing students for the current school
          $delete_sql = "DELETE FROM murid WHERE SK_Kod_Sek = '$current_school'";
          mysqli_query($conn, $delete_sql);

          // Process the CSV file
          if (($handle = fopen($file_tmp, "r")) !== false) {
              fgetcsv($handle); // Skip the header row

              while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                  // Sanitize and clean data
                  $md_nama = strtoupper(mysqli_real_escape_string($conn, $data[0]));
                  $md_ic = str_replace("-", "", mysqli_real_escape_string($conn, $data[1])); // Remove dashes
                  $md_no_tel = mysqli_real_escape_string($conn, $data[2]);
                  $md_email = mysqli_real_escape_string($conn, $data[3]);
                  $md_jenis = isset($data[4]) ? mysqli_real_escape_string($conn, $data[4]) : 'Default Value';

                  $insert_sql = "
                      INSERT INTO murid (MD_Nama, MD_IC, MD_No_Tel, MD_Email, MD_Jenis, SK_Kod_Sek)
                      VALUES ('$md_nama', '$md_ic', '$md_no_tel', '$md_email', '$md_jenis', '$current_school')";
                  mysqli_query($conn, $insert_sql);
              }

              fclose($handle);
              $_SESSION['status'] = "Pelajar berjaya ditambah.";
              $_SESSION['status_type'] = "success";
              header("Location: pelajar.php");
              exit();
          } else {
              $_SESSION['status'] = "Gagal membaca fail CSV.";
              $_SESSION['status_type'] = "error";
              header("Location: tambah_pelajar.php");
              exit();
          }
      } else {
          $_SESSION['status'] = "Gagal muat naik fail CSV.";
          $_SESSION['status_type'] = "error";
          header("Location: tambah_pelajar.php");
          exit();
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
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2  bg-white my-2" id="sidenav-main">
    <div class="sidenav-header text-center">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav" style="overflow: hidden; height: 120vh;"></i>
      <a class="navbar-brand d-flex flex-column align-items-center px-4 py-3 m-0" href="../pages/dashboard.php" target="_blank">
      <img src="../assets/img/jata kpm jpnk.png" class="navbar-brand-img" width="165px" height="79px" alt="main_logo">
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
                    <a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/tambah_pelajar.php">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Daftar Pelajar</li>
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

    <div class="mt-4" style="background-color: white; padding: 25px 35px; border: 3px solid lightgray; border-radius: 10px; width: 99%;">
    <h3>Daftar Pelajar</h3>
    <form action="tambah_pelajar.php" method="POST">

        <div class="mb-3">
            <label for="MD_Nama" class="form-label">Nama</label>
            <input type="text" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="MD_Nama" id="MD_Nama" required>
        </div>

        <div class="mb-3">
            <label for="MD_IC" class="form-label">No. K/P</label>
            <input type="text" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="MD_IC" id="MD_IC" required>
        </div>

        <div class="mb-3">
            <label for="MD_No_Tel" class="form-label">No. Telefon Penjaga</label>
            <input type="text" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="MD_No_Tel" id="MD_No_Tel" required>
        </div>

        <div class="mb-3">
            <label for="MD_Email" class="form-label">Email</label>
            <input type="email" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="MD_Email" id="MD_Email" required>
        </div>

        <div class="mb-3">
            <label for="MD_Jenis" class="form-label">Kategori Pelajar</label>
            <select name="MD_Jenis" id="MD_Jenis" style="border:1px solid black; padding:5px; width:100%;" class="form-select" required>
                <option value="" disabled selected>Sila pilih</option>
                <option value="SR">SR</option>
                <option value="SR (PK)">SR (PPKI)</option>
                <option value="SM">SM</option>
                <option value="SM (PK)">SM (PPKI)</option>
            </select>
        </div>

        <div class="mb-3">
            <label for="SK_Kod_Sek" class="form-label">Kod Sekolah</label>
            <input type="text" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="SK_Kod_Sek" id="SK_Kod_Sek" required>
        </div>

        <button type="submit" class="btn btn-success" name="submit">Daftar</button>
    </form>
</div>



    <!-- File Upload Form -->
    <div class="mt-5" style="background-color: white; padding: 15px 15px; border: 3px solid lightgray; border-radius: 10px; width: 99%;">
        <h3>Muat Naik Fail CSV</h3>
        <form action="tambah_pelajar.php" method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label for="csv_file" class="form-label">Pilih Fail CSV</label>
            <input type="file" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="csv_file" id="csv_file" accept=".csv" required>
          </div>
          <button type="submit" class="btn btn-primary" name="upload">Muat Naik</button>
        </form>

        <!-- Template Download Link -->
        <div style="margin-top: 20px;">
            <p>Perlu template? Muat turun di sini:</p>
            <a href="../assets/template/pelajar/Template daftar murid.csv" download class="btn btn-info">Muat Turun Template CSV</a>
        </div>

        <div style="margin-top: 20px;">
          <h4>Kriteria Fail:</h4>
          <p>Pastikan fail anda memenuhi kriteria ini. Jika tidak, data pelajar mungkin tidak dapat disimpan.</p>
          <table class="table table-light table-responsive" cellpadding="10" style="border-collapse: collapse; width: 100%; text-align: left;">
              <thead style="background-color: #f0f0f0;">
                  <tr class="text-center">
                      <th style="border:1px solid black;">Ruangan</th>
                      <th style="border:1px solid black;">Keterangan</th>
                      <th style="border:1px solid black;">Contoh</th>
                  </tr>
              </thead>
              <tbody>
                  <tr>
                      <td style="border:1px solid black;">MD_Nama</td>
                      <td style="border:1px solid black;">Masukkan nama penuh pelajar.</td>
                      <td style="border:1px solid black;">Ali Bin Abu</td>
                  </tr>
                  <tr>
                      <td style="border:1px solid black;">MD_IC</td>
                      <td style="border:1px solid black;">Masukkan no. k/p pelajar.</td>
                      <td style="border:1px solid black;">110515030013</td>
                  </tr>
                  <tr>
                      <td style="border:1px solid black;">MD_No_Tel</td>
                      <td style="border:1px solid black;">Nombor telefon penjaga</td>
                      <td style="border:1px solid black;">0123456789</td>
                  </tr>
                  <tr>
                      <td style="border:1px solid black;">MD_Email</td>
                      <td style="border:1px solid black;">Masukkan email akaun DELIMa pelajar</td>
                      <td style="border:1px solid black;">m-123456@moe-dl.edu.my</td>
                  </tr>
                  <tr>
                      <td style="border:1px solid black;">MD_Jenis</td>
                      <td style="border:1px solid black;">Masukkan kategori pelajar: <br>
                        SR - SEKOLAH RENDAH <br>
                        SR (PPKI) - SEKOLAH RENDAH PROGRAM PENDIDIKAN KHAS INTEGRASI <br>
                        SM - SEKOLAH MENENGAH <br>
                        SM (PPKI) - SEKOLAH MENENGAH PROGRAM PENDIDIKAN KHAS INTEGRASI
                      </td>
                      <td style="border:1px solid black;">SR / SM / SR (PPKI) / SM (PPKI)</td>
                  </tr>
              </tbody>
          </table>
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