<?php
  session_start();
  include('db_connect.php');

  // Check session
  if (!isset($_SESSION['role'])) {
      header('Location: sign-in.php');
      exit();
  }

  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? '';

  // Handle form submission
  if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit'])) {
    // Get form data and sanitize it
    $ad_email = mysqli_real_escape_string($conn, $_POST['AD_Email']);
    $ad_nama = mysqli_real_escape_string($conn, strtoupper($_POST['AD_Nama']));
    $ad_password = mysqli_real_escape_string($conn, password_hash($_POST['AD_Password'], PASSWORD_BCRYPT));
    $ad_jenis = mysqli_real_escape_string($conn, strtoupper($_POST['AD_Jenis']));
    $sk_kod_sek = mysqli_real_escape_string($conn, strtoupper($_POST['SK_Kod_Sek']));
    $ppd_id = mysqli_real_escape_string($conn, strtoupper($_POST['PPD_ID']));

    // Check if the email already exists in the database
    $check_email_sql = "SELECT AD_Email FROM admin WHERE AD_Email = '$ad_email'";
    $check_email_result = mysqli_query($conn, $check_email_sql);
    if (mysqli_num_rows($check_email_result) > 0) {
        $_SESSION['status'] = "Email telah wujud di dalam database. Sila guna email lain";
        $_SESSION['status_type'] = "warning";
        header("Location:tambah_admin.php");
        exit();
    }

    // Insert the new admin into the database
    $insert_sql = "
        INSERT INTO admin (AD_Email, AD_Nama, AD_Password, AD_Jenis, SK_Kod_Sek, PPD_ID)
        VALUES ('$ad_email', '$ad_nama', '$ad_password', '$ad_jenis', '$sk_kod_sek', '$ppd_id')";

    if (mysqli_query($conn, $insert_sql)) {
        // Redirect to the admin list page after successful addition
        $_SESSION['status'] = "Admin berjaya disimpan.";
        $_SESSION['status_type'] = "success";
        header("Location: admin.php");
        exit();
    } else {
        $_SESSION['status'] = "Admin gagal disimpan.";
        $_SESSION['status_type'] = "error";
        header("Location: tambah_admin.php");
    }
  }

  // Handle CSV file upload
  if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['upload'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['csv_file']['tmp_name'];

        // Open the file and process it line by line
        if (($handle = fopen($file_tmp, "r")) !== false) {
            fgetcsv($handle); // Skip the first row (header)

            while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                $ad_email = mysqli_real_escape_string($conn, $data[0]);
                $ad_nama = mysqli_real_escape_string($conn, $data[1]);
                $ad_password = mysqli_real_escape_string($conn, password_hash($data[2], PASSWORD_BCRYPT));
                $ad_jenis = mysqli_real_escape_string($conn, $data[3]);
                $sk_kod_sek = mysqli_real_escape_string($conn, $data[4]);
                $ppd_id = mysqli_real_escape_string($conn, $data[5]);

                // Check if the email already exists in the database
                $check_email_sql = "SELECT AD_Email FROM admin WHERE AD_Email = '$ad_email'";
                $check_email_result = mysqli_query($conn, $check_email_sql);
                if (mysqli_num_rows($check_email_result) > 0) {
                    continue; // Skip duplicates
                }

                // Insert the new admin into the database
                $insert_sql = "
                    INSERT INTO admin (AD_Email, AD_Nama, AD_Password, AD_Jenis, SK_Kod_Sek, PPD_ID)
                    VALUES ('$ad_email', '$ad_nama', '$ad_password', '$ad_jenis', '$sk_kod_sek', '$ppd_id')";
                mysqli_query($conn, $insert_sql);
            }

            fclose($handle);
            $_SESSION['status'] = "Admin berjaya disimpan.";
            $_SESSION['status_type'] = "success";
            header("Location: admin.php");
            exit();
        } else {
            $_SESSION['status'] = "Gagal membaca fail CSV. Pastikan fail anda memenuhi kriteria yang diperlukan.";
            $_SESSION['status_type'] = "error";
            header("Location: tambah_admin.php");
        }
    } else {
        $_SESSION['status'] = "Gagal muat naik fail CSV.";
        $_SESSION['status_type'] = "error";
        header("Location: tambah_admin.php");
    }
  }
?>


<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/jata kpm jpnk.png">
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
          <a class="nav-link active bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-user opacity-5"></i>
            <span class="nav-link-text ms-1">Admin</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
          <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/admin.php">
                <i class="fa fa-list-alt opacity-5"></i>
                <span class="nav-link-text ms-1">Senarai Admin</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/tambah_admin.php">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Daftar Admin</li>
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

      <div style="background-color: white; padding-left: 35px; padding-top: 30px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width:99%; margin-top: 10px;">
        <h3>Daftar Admin</h3>
        <form action="tambah_admin.php" method="POST">

          <div class="mb-3">
          <label for="AD_Nama" class="form-label">Nama</label>
          <input type="text" style="border:1px solid black; padding:5px; width:65%;" class="form-control" name="AD_Nama" id="AD_Nama" required>
          </div>

          <div class="mb-3">
          <label for="AD_Password" class="form-label">Kata Laluan</label>
          <input type="password" style="border:1px solid black; padding:5px; width:65%;" class="form-control" name="AD_Password" id="AD_Password" required>
          </div>

          <div class="mb-3">
          <label for="AD_Email" class="form-label">Email</label>
          <input type="email" style="border:1px solid black; padding:5px; width:65%;" class="form-control" name="AD_Email" id="AD_Email" required>
          </div>

          <div class="mb-3">
          <label for="AD_Jenis" class="form-label">Kategori Admin (Negeri / PPD / Sekolah)</label>
          <input type="text" style="border:1px solid black; padding:5px; width:65%;" class="form-control" name="AD_Jenis" id="AD_Jenis" required>
          </div>

          <div class="mb-3">
          <label for="SK_Kod_Sek" class="form-label">Kod Sekolah (Jika admin daripada sekolah)</label>
          <input type="text" style="border:1px solid black; padding:5px; width:65%;" class="form-control" name="SK_Kod_Sek" id="SK_Kod_Sek">
          </div>
          
          <div class="mb-3">
          <label for="PPD_ID" class="form-label">Kod PPD (Jika admin daripada ppd / sekolah)</label>
          <input type="text" style="border:1px solid black; padding:5px; width:65%;" class="form-control" name="PPD_ID" id="PPD_ID">
          </div>
          

          <button type="submit" class="btn btn-success" name="submit">Daftar</button>
        </form>
    </div>

        <div style="background-color: white; padding: 15px 15px; border: 3px solid lightgray; border-radius: 10px; width: 99%; margin-top:25px;">
            <h3>Muat Naik Fail CSV</h3>
            <form action="tambah_admin.php" method="post" enctype="multipart/form-data">
              <div class="mb-3">
                <label for="csv_file" class="form-label">Pilih Fail CSV</label>
                <input type="file" style="border:1px solid black; padding:5px; width:100%;" class="form-control" name="csv_file" id="csv_file" accept=".csv" required>
              </div>
              <button type="submit" class="btn btn-primary" name="upload">Muat Naik</button>
            </form>

            <!-- Template Download Link -->
            <div style="margin-top: 20px;">
                <p>Perlu template? Muat turun di sini:</p>
                <a href="../assets/template/admin/Template daftar admin.csv" download class="btn btn-info">Muat Turun Template CSV</a>
            </div>

            <div style="margin-top: 20px;">
              <h4>Kriteria Fail:</h4>
              <p>Pastikan fail anda memenuhi kriteria ini. Jika tidak, data admin mungkin tidak dapat disimpan.</p>
              <table class="table table-light" cellpadding="10" style="border-collapse: collapse; width: 100%; text-align: left;">
                  <thead style="background-color: #f0f0f0;">
                      <tr>
                          <th style="border:1px solid black;">Ruangan</th>
                          <th style="border:1px solid black;">Keterangan</th>
                          <th style="border:1px solid black;">Contoh</th>
                      </tr>
                  </thead>
                  <tbody>
                      <tr>
                          <td style="border:1px solid black;">AD_Email</td>
                          <td style="border:1px solid black;">Masukkan emel admin. Gunakan emel rasmi.</td>
                          <td style="border:1px solid black;">sekolah-123456@moe-dl.edu.my</td>
                      </tr>
                      <tr>
                          <td style="border:1px solid black;">AD_Nama</td>
                          <td style="border:1px solid black;">Masukkan nama admin. Gunakan nama institusi.</td>
                          <td style="border:1px solid black;">SK / SMK / PPD Nama</td>
                      </tr>
                      <tr>
                          <td style="border:1px solid black;">AD_Password</td>
                          <td style="border:1px solid black;">Masukkan kata laluan untuk setiap admin.</td>
                          <td style="border:1px solid black;">Abcd123</td>
                      </tr>
                      <tr>
                          <td style="border:1px solid black;">AD_Jenis</td>
                          <td style="border:1px solid black;">Masukkan jenis / kategori admin.</td>
                          <td style="border:1px solid black;">Negeri / PPD / Sekolah</td>
                      </tr>
                      <tr>
                          <td style="border:1px solid black;">SK_Kod_Sek</td>
                          <td style="border:1px solid black;">Isi kod sekolah admin sekiranya jenis admin ialah sekolah</td>
                          <td style="border:1px solid black;">DAA0123</td>
                      </tr>
                      <tr>
                          <td style="border:1px solid black;">PPD_ID</td>
                          <td style="border:1px solid black;">Isi kod ppd sekiranya jenis admin ialah sekolah / ppd</td>
                          <td style="border:1px solid black;">DA012</td>
                      </tr>
                  </tbody>
              </table>
            </div>
        </div>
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