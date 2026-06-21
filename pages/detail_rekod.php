<?php
  session_start();
  include 'db_connect.php'; // Include your database connection

  // Ensure the user is logged in
  if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
      $_SESSION['status'] = "Data untuk sesi anda tidak mencukupi! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
      exit;
  }

  // Additional check: If role is 'admin', ensure admin_role is set
  if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_role'])) {
      $_SESSION['status'] = "Kategori admin tidak diset! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
      exit;
  }

  // Role and session variables
  $role = $_SESSION['role'];
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'];
  $logged_in_user_ic = $_SESSION['GR_IC'] ?? null; // Get the user's IC if they are a guru

  // Admin role check
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  // Check if AK_ID is passed
  if (!isset($_GET['AK_ID'])) {
      die("No activity selected.");
  }
  $AK_ID = $_GET['AK_ID'];

  // Initialize the SQL query for fetching activity details
  $sql = "SELECT 
              ak.AK_ID, ak.PT_Nama_AK, ak.PT_Peringkat_AK, ak.PT_Tarikh_Mula_AK, 
              ak.PT_Tarikh_Tamat_AK, ak.PT_Anjuran_AK, ak.PT_Tempat_AK, ak.SK_Nama_AK, 
              ak.AK_Tarikh_Disediakan
          FROM aktiviti ak
          WHERE ak.AK_ID = ?";

  // Modify conditions for different roles
  if ($role == 'guru') {
      $sql .= " AND (
                      ak.SK_Kod_Sek = ? 
                      OR EXISTS (SELECT 1 FROM pembimbing WHERE AK_ID = ak.AK_ID AND GR_IC = ?) 
                      OR EXISTS (SELECT 1 FROM peserta WHERE AK_ID = ak.AK_ID AND MD_IC = ?)
                  )";
  } elseif ($role == 'admin') {
      if ($admin_role == 'Sekolah') {
          $sql .= " AND ak.SK_Kod_Sek = ?";
      } elseif ($admin_role == 'PPD') {
          $sql .= " AND ak.SK_Kod_Sek IN (SELECT SK_Kod_Sek FROM sekolah WHERE PPD_ID = ?)";
      }
  }

  // Prepare the statement
  if ($stmt = $conn->prepare($sql)) {
      if ($role == 'guru') {
          $stmt->bind_param("isss", $AK_ID, $SK_Kod_Sek, $logged_in_user_ic, $logged_in_user_ic);
      } elseif ($role == 'admin' && $admin_role == 'Sekolah') {
          $stmt->bind_param("is", $AK_ID, $SK_Kod_Sek);
      } elseif ($role == 'admin' && $admin_role == 'PPD') {
          $stmt->bind_param("is", $AK_ID, $_SESSION['PPD_ID']);
      } else {
          $stmt->bind_param("i", $AK_ID);
      }

      // Execute query
      $stmt->execute();
      $result = $stmt->get_result();

      // Check if the activity exists
      if ($result->num_rows === 0) {
          die("Anda tidak mempunyai akses untuk melihat aktiviti ini.");
      }

      // Fetch activity details
      $activity = $result->fetch_assoc();
  } else {
      die("Query failed: " . $conn->error);
  }

  // Fetch participants (peserta) for this activity
  $peserta_sql = "SELECT ps.PS_Nama, ps.PN_Nama_PS, ps.KT_Nama_PS
                  FROM peserta ps
                  LEFT JOIN pencapaian pn ON ps.PN_ID = pn.PN_ID
                  LEFT JOIN kategori kt ON ps.KT_ID = kt.KT_ID
                  WHERE ps.AK_ID = ?";
  $peserta_stmt = $conn->prepare($peserta_sql);
  $peserta_stmt->bind_param("i", $AK_ID);
  $peserta_stmt->execute();
  $peserta_result = $peserta_stmt->get_result();

  // Prepare arrays for participants' data
  $peserta_data = [];
  while ($peserta = $peserta_result->fetch_assoc()) {
      $peserta_data[] = $peserta;
  }

  // Fetch pembimbing (mentor) names associated with this activity
  $pembimbing_sql = "SELECT pm.PM_Nama, pm.GR_IC
                    FROM pembimbing pm
                    WHERE pm.AK_ID = ?";
  $pembimbing_stmt = $conn->prepare($pembimbing_sql);
  $pembimbing_stmt->bind_param("i", $AK_ID);
  $pembimbing_stmt->execute();
  $pembimbing_result = $pembimbing_stmt->get_result();

  $pembimbing_ids = [];
  $pembimbing_names = [];
  while ($pembimbing = $pembimbing_result->fetch_assoc()) {
      $pembimbing_names[] = $pembimbing['PM_Nama'];
      $pembimbing_ids[] = $pembimbing['GR_IC'];
  }

  // Check if the user can access the buttons
  $can_access_buttons = false;
  if ($role == 'guru' && in_array($logged_in_user_ic, $pembimbing_ids)) {
      $can_access_buttons = true;
  } elseif ($role == 'admin' && $admin_role == 'Sekolah') {
      $can_access_buttons = true;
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
          <a class="nav-link active bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa fa-briefcase opacity-5"></i>
            <span class="nav-link-text ms-1">Aktiviti</span>
          </a>
          <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="padding: 5px; margin: 0;">
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/daftar_rekod_aktiviti.php">
                <i class="fa fa-pencil-square opacity-5"></i>
                <span class="nav-link-text ms-1">Rekod Aktiviti Baharu</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/rekod_aktiviti.php">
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
          <?php if ($role === 'admin' && ($admin_role === 'Negeri')) {?>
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
          <?php if ($role === 'guru' || $role === 'admin' && ($admin_role === 'Sekolah')) {?>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Detail Rekod Aktiviti</li>
          </ol>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4 justify-content-end" id="navbar">
          <ul class="navbar-nav d-flex align-items-center justify-content-end">
            <li class="nav-item d-flex align-items-center justify-content-end">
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
    <div class="container-fluid py-2">
      <div class="row">
        <div class="col-12">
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
                  <div class="card my-4" style="border-color: lightgrey;">
                    <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                      <h6 class="text-white text-capitalize ps-2">Maklumat Aktiviti</h6>
                    </div>
                  </div>
                  <div class="container mt-5">
                    <h3><?php echo htmlspecialchars($activity['PT_Nama_AK']); ?></h3>
                    <br>
                    <table class="table table-bordered table-secondary" style="border: 3px solid black; width:70%;">
                      <tr >
                        <th class="bg-gradient-dark text-white text-uppercase">PERINGKAT</th>
                        <td class="text-uppercase"><?php echo htmlspecialchars($activity['PT_Peringkat_AK']); ?></td>
                      </tr>
                      <tr>
                        <th class="bg-gradient-dark text-white">TARIKH MULA</th>
                        <td><?php echo date("d/m/Y", strtotime($activity['PT_Tarikh_Mula_AK'])); ?></td>
                      </tr>
                      <tr>
                        <th class="bg-gradient-dark text-white">TARIKH TAMAT</th>
                        <td><?php echo date("d/m/Y", strtotime($activity['PT_Tarikh_Tamat_AK'])); ?></td>
                      </tr>
                      <tr>
                        <th class="bg-gradient-dark text-white text-uppercase">ANJURAN</th>
                        <td class="text-uppercase"><?php echo htmlspecialchars($activity['PT_Anjuran_AK']); ?></td>
                      </tr>
                      <tr>
                        <th class="bg-gradient-dark text-white text-uppercase">TEMPAT</th>
                        <td class="text-uppercase"><?php echo htmlspecialchars($activity['PT_Tempat_AK']); ?></td>
                      </tr>
                      <tr>
                        <th class="bg-gradient-dark text-white text-uppercase">SEKOLAH</th>
                        <td class="text-uppercase"><?php echo htmlspecialchars($activity['SK_Nama_AK']); ?></td>
                      </tr>
                    </table>

                    <h6>PESERTA</h6>
                    <table class="table table-bordered table-secondary" style="border: 3px solid black; width:65%;">
                      <thead>
                        <tr>
                          <th class="text-uppercase text-center bg-gradient-dark text-white" style="border: 1px solid black;">Peserta</th>
                          <th class="text-uppercase text-center bg-gradient-dark text-white" style="border: 1px solid black;">Pencapaian</th>
                          <th class="text-uppercase text-center bg-gradient-dark text-white" style="border: 1px solid black;">Kategori</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          if (!empty($peserta_data)) {
                              foreach ($peserta_data as $peserta) {
                                  echo "<tr style='border: 1px solid black;'>";
                                  echo "<td class='text-uppercase text-center' style='border: 1px solid black;'>" . htmlspecialchars($peserta['PS_Nama']) . "</td>";
                                  echo "<td class='text-uppercase text-center' style='border: 1px solid black;'>" . htmlspecialchars($peserta['PN_Nama_PS']) . "</td>";
                                  echo "<td class='text-uppercase text-center' style='border: 1px solid black;'>" . htmlspecialchars($peserta['KT_Nama_PS']) . "</td>";
                                  echo "</tr>";
                              }
                          } else {
                              echo "<tr><td colspan='3'>No peserta available.</td></tr>";
                          }
                        ?>
                      </tbody>
                    </table>

                    <h6>GURU PEMBIMBING</h6>
                    <table class="table table-bordered table-secondary" style="border: 3px solid black; width:65%;">
                      <thead>
                        <tr>
                          <th class="text-uppercase text-center text-white bg-gradient-dark" style="border: 1px solid black;">Guru Pembimbing</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          if (!empty($pembimbing_names)) {
                              foreach ($pembimbing_names as $pembimbing) {
                                  echo "<tr>";
                                  echo "<td class='text-uppercase text-center' style='border: 1px solid black;'>" . htmlspecialchars($pembimbing) . "</td>";
                                  echo "</tr>";
                              }
                          } else {
                              echo "<tr><td>No pembimbing available.</td></tr>";
                          }
                        ?>
                      </tbody>
                    </table>

                    <div class="row">
                      <div class="col-2">
                        <a href="rekod_aktiviti.php" class="btn btn-secondary">Kembali ke Senarai</a>
                      </div>
                      <?php if ($can_access_buttons): ?>
                          <div class="col-10">
                              <a href="edit_rekod_aktiviti.php?AK_ID=<?php echo $AK_ID; ?>" class="btn btn-info">Tukar Pertandingan</a>
                              <a href="edit_peserta.php?AK_ID=<?php echo $AK_ID; ?>" class="btn btn-primary">Edit Peserta</a>
                              <a href="edit_pembimbing.php?AK_ID=<?php echo $AK_ID; ?>" class="btn btn-warning">Edit Guru Pembimbing</a>
                              <a href="padam_rekod_aktiviti.php?AK_ID=<?php echo $AK_ID; ?>" class="btn btn-danger" onclick="return confirm('Adakah anda pasti ingin memadam pertandingan ini?');">Padam</a>
                          </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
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