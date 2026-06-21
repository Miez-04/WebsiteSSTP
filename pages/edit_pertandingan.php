<?php
  session_start(); // Start the session
  include('db_connect.php'); // Include your database connection

  // Check if session variables are set
  if (!isset($_SESSION['role'])) {
      header('Location: sign-in.php');
      exit();
  }

  $role = $_SESSION['role'];

  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  $email = '';
  $query = '';
  $pt_id = $_GET['PT_ID'] ?? '';

  // Redirect back if no PT_ID is provided
  if (empty($pt_id)) {
      $_SESSION['status'] = "ID Pertandingan tidak dijumpai.";
      $_SESSION['status_type'] = "warning";
      header('Location: senarai_pertandingan.php');
      exit();
  }

  $query = "SELECT 
                PT_ID,
                PT_Nama,
                PT_Anjuran,
                PT_Peringkat,
                PT_Tarikh_Mula,
                PT_Tarikh_Tamat,
                PT_Tempat,
                PT_Catatan
            FROM pertandingan
            WHERE PT_ID = '$pt_id'"; // Fetch the pertandingan details based on ID

  $result = mysqli_query($conn, $query);

  if (mysqli_num_rows($result) > 0) {
      $data = mysqli_fetch_assoc($result);
  } else {
      $_SESSION['status'] = "Pertandingan tidak dijumpai.";
      $_SESSION['status_type'] = "warning";
      header("Location: senarai_pertandingan.php");
      exit();
  }

  // Handle the form submission to update student data
  if ($_SERVER["REQUEST_METHOD"] == "POST") {
      $updated_name = mysqli_real_escape_string($conn, strtoupper($_POST['PT_Nama']));
      $updated_anjuran = mysqli_real_escape_string($conn, strtoupper($_POST['PT_Anjuran']));
      $updated_peringkat = mysqli_real_escape_string($conn, strtoupper($_POST['PT_Peringkat']));
      $updated_tarikh_mula = mysqli_real_escape_string($conn, strtoupper($_POST['PT_Tarikh_Mula']));
      $updated_tarikh_tamat = mysqli_real_escape_string($conn, $_POST['PT_Tarikh_Tamat']);
      $updated_tempat = mysqli_real_escape_string($conn, strtoupper($_POST['PT_Tempat']));
      $updated_catatan = mysqli_real_escape_string($conn, $_POST['PT_Catatan']);

      // Update the pertandingan's details in the database
      $update_sql = "
          UPDATE pertandingan
          SET 
              PT_Nama = '$updated_name', 
              PT_Anjuran = '$updated_anjuran', 
              PT_Peringkat = '$updated_peringkat',
              PT_Tarikh_Mula = '$updated_tarikh_mula', 
              PT_Tarikh_Tamat = '$updated_tarikh_tamat', 
              PT_Tempat = '$updated_tempat',
              PT_Catatan = '$updated_catatan'
          WHERE PT_ID = '$pt_id'";

      if (mysqli_query($conn, $update_sql)) {
          // Redirect to the profile page after successful update
          $_SESSION['status'] = "Pertandingan berjaya dikemas kini.";
          $_SESSION['status_type'] = "success";
          header("Location: pertandingan_detail.php?PT_ID=$pt_id");
          exit();
      } else {
          $_SESSION['status'] = "Ralat mengemas kini maklumat pertandingan.";
          $_SESSION['status_type'] = "error";
          header("Location: pertandingan_detail.php?PT_ID=$pt_id");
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
            <a class="nav-link bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-trophy opacity-5"></i>
              <span class="nav-link-text ms-1">Pertandingan</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/daftar_pertandingan.php">
                  <i class="fa fa-pencil-square opacity-5"></i>
                  <span class="nav-link-text ms-1">Daftar Pertandingan Baharu</span>
                </a>
              </li>
              <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/senarai_pertandingan.php">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Edit Pertandingan</li>
          </ol>
        </nav>
          <ul class="navbar-nav d-flex align-items-center  justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <nav>
                <ul class="nav">
                  <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                    <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav" style="overflow: hidden; height: 120vh;">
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
    <div style="background-color: white; padding-left: 35px; padding-top: 25px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%;">
        <h3>Edit Maklumat Pertandingan</h3>

        <form action="edit_pertandingan.php?PT_ID=<?php echo $pt_id; ?>" method="POST">
          <div class="mb-3">
            <label for="PT_Nama" class="form-label">Nama</label>
            <input type="text" 
                  style="border:1px solid black; padding:5px; width:70%;" 
                  class="form-control text-uppercase" name="PT_Nama" id="PT_Nama" value="<?php echo htmlspecialchars($data['PT_Nama']); ?>" 
                  required>
          </div>

          <div class="mb-3">
            <label for="PT_Anjuran" class="form-label">Anjuran</label>
            <input type="text" style="border:1px solid black; padding:5px; width:70%;" class="form-control" name="PT_Anjuran" id="PT_Anjuran" value="<?php echo htmlspecialchars($data['PT_Anjuran']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="PT_Peringkat" class="form-label">Peringkat</label>
            <select class="form-select" name="PT_Peringkat" id="PT_Peringkat" required style="border:1px solid black; padding:5px; width:70%;">
              <option selected><?php echo htmlspecialchars($data['PT_Peringkat']); ?></option>
              <option value="Antarabangsa">Antarabangsa</option>
              <option value="Kebangsaan">Kebangsaan</option>
              <option value="Negeri">Negeri</option>
              <option value="Daerah">Daerah</option>
              <option value="Sekolah">Sekolah</option>
            </select>
          </div>

          <div class="date-container mb-3">
            <label for="PT_Tarikh_Mula" class="form-label">Tarikh Mula</label>
            <input type="date" class="form-control" style="border:1px solid black; padding:5px; width:70%;" name="PT_Tarikh_Mula" id="PT_Tarikh_Mula" value="<?php echo htmlspecialchars($data['PT_Tarikh_Mula']); ?>" required>

            <label for="PT_Tarikh_Tamat" class="form-label mt-3">Tarikh Tamat</label>
            <input type="date" class="form-control" style="border:1px solid black; padding:5px; width:70%;" name="PT_Tarikh_Tamat" id="PT_Tarikh_Tamat" value="<?php echo htmlspecialchars($data['PT_Tarikh_Tamat']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="PT_Tempat" class="form-label">Tempat</label>
            <input type="text" style="border:1px solid black; padding:5px; width:70%;" class="form-control" name="PT_Tempat" id="PT_Tempat" value="<?php echo htmlspecialchars($data['PT_Tempat']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="PT_Catatan" class="form-label">Catatan</label>
            <textarea class="form-control" style="border:1px solid black; padding:5px; width:70%;" name="PT_Catatan" id="PT_Catatan" rows="3"><?php echo htmlspecialchars($data['PT_Catatan']); ?></textarea>
          </div>

          <button type="submit" class="btn btn-success">Hantar</button>
        </form>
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