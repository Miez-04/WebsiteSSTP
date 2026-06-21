<?php
  session_start();
  include 'db_connect.php'; // Database connection

    // Check session variables
    if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
      $_SESSION['status'] = "Data untuk sesi anda tidak mencukupi! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
  }

  if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_role'])) {
    $_SESSION['status'] = "Kategori admin tidak diset! Sila log masuk semula";
    $_SESSION['status_type'] = "error";
    header('Location: dashboard.php');
  }

  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role']; 
  }

  $role = $_SESSION['role'];
  $SK_Kod_Sek = isset($_SESSION['SK_Kod_Sek']) ? $_SESSION['SK_Kod_Sek'] : null;
  $PPD_ID = isset($_SESSION['PPD_ID']) ? $_SESSION['PPD_ID'] : null;

  // Get filter values
  $search = isset($_GET['search']) ? $_GET['search'] : '';
  $tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';
  $pencapaian = isset($_GET['pencapaian']) ? $_GET['pencapaian'] : '';
  $peringkat = isset($_GET['peringkat']) ? $_GET['peringkat'] : '';

  // Prepare search term for query
  $search = '%' . $conn->real_escape_string($search) . '%';
  $tahun = $tahun ? (int) $tahun : null;
  $pencapaian = $pencapaian ? $conn->real_escape_string($pencapaian) : null;
  $peringkat = $peringkat ? $conn->real_escape_string($peringkat) : null;

  // Pagination setup
  $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
  $rows_per_page = 15;
  $offset = ($page - 1) * $rows_per_page;

  // Start SQL query for fetching aktiviti
  $sql = "SELECT 
      ak.AK_ID, ak.PT_ID, ak.SK_Kod_Sek, ak.PT_Nama_AK, ak.PT_Peringkat_AK,
      ak.PT_Tarikh_Mula_AK, ak.PT_Tarikh_Tamat_AK, ak.PT_Anjuran_AK,
      ak.PT_Tempat_AK, ak.SK_Nama_AK, ak.AK_Tarikh_Disediakan, YEAR(ak.AK_Tarikh_Disediakan) AS tahun
    FROM aktiviti ak
    WHERE ak.PT_Nama_AK LIKE ?";

  $params = [$search];
  $types = 's';

  if ($tahun) {
      $sql .= " AND YEAR(ak.AK_Tarikh_Disediakan) = ?";
      $params[] = $tahun;
      $types .= 'i';
  }

  if ($pencapaian) {
      $sql .= " AND EXISTS (
          SELECT 1
          FROM peserta ps
          JOIN pencapaian pn ON ps.PN_ID = pn.PN_ID
          WHERE pn.PN_Nama = ?
          AND ps.AK_ID = ak.AK_ID
      )";
      $params[] = $pencapaian;
      $types .= 's';
  }

  if ($peringkat) {
      $sql .= " AND ak.PT_Peringkat_AK LIKE ?";
      $params[] = $peringkat;
      $types .= 's';
  }

  // Role-based filtering
  if ($role == 'guru') {
      // Guru role: filter based on SK_Kod_Sek
      if ($SK_Kod_Sek) {
          $sql .= " AND ak.SK_Kod_Sek = ?";
          $params[] = $SK_Kod_Sek;
          $types .= 's';
      }
  } elseif ($role == 'admin') {
      // Admin role: check for admin_role (PPD, Sekolah, Negeri)
      if ($admin_role == 'PPD' && $PPD_ID) {
          // PPD admin role: filter based on PPD_ID
          $sql .= " AND ak.SK_Kod_Sek IN (
              SELECT SK_Kod_Sek FROM sekolah WHERE PPD_ID = ?
          )";
          $params[] = $PPD_ID;
          $types .= 's';
      } elseif ($admin_role == 'Sekolah' && $SK_Kod_Sek) {
          // Sekolah admin role: filter based on SK_Kod_Sek
          $sql .= " AND ak.SK_Kod_Sek = ?";
          $params[] = $SK_Kod_Sek;
          $types .= 's';
      } elseif ($admin_role == 'Negeri') {
          // Negeri admin role: no filtering, fetch all data
          // No additional condition
      }
  }

  // Order by AK_Tarikh_Disediakan DESC
  $sql .= " ORDER BY ak.AK_Tarikh_Disediakan DESC";

  // Add LIMIT and pagination
  $sql .= " LIMIT ?, ?";
  $params[] = $offset;
  $params[] = $rows_per_page;
  $types .= 'ii';

  // Prepare statement
  $stmt = $conn->prepare($sql);
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $result = $stmt->get_result();

  // Fetch data
  $aktiviti_data = [];
  while ($row = $result->fetch_assoc()) {
      $AK_ID = $row['AK_ID'];

      // Fetch peserta
      $peserta_sql = "SELECT ps.PS_Nama, pn.PN_Nama, kt.KT_Nama, ps.PN_Nama_PS, ps.KT_Nama_PS
                      FROM peserta ps
                      LEFT JOIN pencapaian pn ON ps.PN_ID = pn.PN_ID
                      LEFT JOIN kategori kt ON ps.KT_ID = kt.KT_ID
                      WHERE ps.AK_ID = ?";
      $peserta_stmt = $conn->prepare($peserta_sql);
      $peserta_stmt->bind_param("i", $AK_ID);
      $peserta_stmt->execute();
      $peserta_result = $peserta_stmt->get_result();

      $peserta_names = [];
      $pencapaian_names = [];
      $kategori_names = [];

      while ($peserta = $peserta_result->fetch_assoc()) {
          $peserta_names[] = $peserta['PS_Nama'];
          $pencapaian_names[] = $peserta['PN_Nama_PS'];
          $kategori_names[] = $peserta['KT_Nama_PS'];
      }

      // Fetch pembimbing
      $pembimbing_sql = "SELECT gr.GR_Nama
                        FROM pembimbing pm
                        LEFT JOIN guru gr ON pm.GR_IC = gr.GR_IC
                        WHERE pm.AK_ID = ?";
      $pembimbing_stmt = $conn->prepare($pembimbing_sql);
      $pembimbing_stmt->bind_param("i", $AK_ID);
      $pembimbing_stmt->execute();
      $pembimbing_result = $pembimbing_stmt->get_result();

      $pembimbing_names = [];
      while ($pembimbing = $pembimbing_result->fetch_assoc()) {
          $pembimbing_names[] = $pembimbing['GR_Nama'];
      }

      $row['peserta_names'] = implode("\n", $peserta_names);
      $row['pencapaian_names'] = implode("\n", $pencapaian_names);
      $row['kategori_names'] = implode("\n", $kategori_names);
      $row['pembimbing_names'] = implode("\n", $pembimbing_names);

      $aktiviti_data[] = $row;
  }

  // Count total rows for pagination
  $count_sql = "SELECT COUNT(*) AS total FROM aktiviti ak WHERE ak.PT_Nama_AK LIKE ?";
  $params = [$search];
  $types = 's';

  if ($tahun) {
      $count_sql .= " AND YEAR(ak.AK_Tarikh_Disediakan) = ?";
      $params[] = $tahun;
      $types .= 'i';
  }

  if ($pencapaian) {
      $count_sql .= " AND EXISTS (
          SELECT 1
          FROM peserta ps
          WHERE ps.PN_Nama_PS = ?
          AND ps.AK_ID = ak.AK_ID
      )";
      $params[] = $pencapaian;
      $types .= 's';
  }

  if ($peringkat) {
      $count_sql .= " AND ak.PT_Peringkat_AK LIKE ?";
      $params[] = $peringkat;
      $types .= 's';
  }

  // Role-based filtering for counting
  if ($role == 'guru') {
      if ($SK_Kod_Sek) {
          $count_sql .= " AND ak.SK_Kod_Sek = ?";
          $params[] = $SK_Kod_Sek;
          $types .= 's';
      }
  } elseif ($role == 'admin') {
      if ($admin_role == 'PPD' && $PPD_ID) {
          $count_sql .= " AND ak.SK_Kod_Sek IN (
              SELECT SK_Kod_Sek FROM sekolah WHERE PPD_ID = ?
          )";
          $params[] = $PPD_ID;
          $types .= 's';
      } elseif ($admin_role == 'Sekolah' && $SK_Kod_Sek) {
          $count_sql .= " AND ak.SK_Kod_Sek = ?";
          $params[] = $SK_Kod_Sek;
          $types .= 's';
      } elseif ($admin_role == 'Negeri') {
          // No additional condition for Negeri admin role
      }
  }

  $count_stmt = $conn->prepare($count_sql);
  $count_stmt->bind_param($types, ...$params);
  $count_stmt->execute();
  $count_result = $count_stmt->get_result();
  $total_rows = $count_result->fetch_assoc()['total'];
  $total_pages = ceil($total_rows / $rows_per_page);

  $stmt->close();
  $count_stmt->close();
  $conn->close();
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
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2 bg-white my-2" id="sidenav-main" style="overflow: hidden; height: 120vh;">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Senarai Rekod Aktiviti</li>
          </ol>
        </nav>
          <ul class="navbar-nav d-flex align-items-center justify-content-end">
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
                <h6 class="text-white text-capitalize ps-3">Rekod Aktiviti</h6>
              </div>
              <br>
              <div class="total-records-label">
                <span class="text-muted text-md">Jumlah Rekod: <?= $total_rows; ?></span>
              </div>
              <br>
              <form method="get" action="rekod_aktiviti.php">
                <input type="text" style="border-radius: 5px;" name="search" id="search" value="<?php echo isset($_GET['search']) ? htmlspecialchars(stripslashes(str_replace('%', '', $_GET['search']))) : ''; ?>" placeholder="Carian nama aktiviti">
                <input type="text" style="border-radius: 5px;" name="tahun" id="tahun" value="<?php echo htmlspecialchars($tahun); ?>" placeholder="Tapis mengikut tahun">
                <input type="text" style="border-radius: 5px;" name="pencapaian" id="pencapaian" value="<?php echo htmlspecialchars($pencapaian); ?>" placeholder="Tapis mengikut pencapaian">             
                <input type="text" style="border-radius: 5px;" name="peringkat" id="peringkat" value="<?php echo htmlspecialchars($peringkat); ?>" placeholder="Tapis mengikut peringkat">               
                <button type="submit" style="margin-top: 11px; padding-left:13px;" class="btn btn-info ms-2 text-align-center">Cari dan tapis</button>
            </form>
              <br>
              <div class="card-body px-0 pt-0 pb-2">
              <div class="table-responsive p-0">
              <table class="table table-info table-hover align-items-center text-align-center" style="border:4px solid black;">
                <thead>
                    <tr>
                        <th class="text-uppercase text-center text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Bil</th>
                        <th class="text-uppercase text-center text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Pertandingan</th>
                        <th class="text-uppercase text-center text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Tahun</th>
                        <th class="text-uppercase text-center text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Peringkat</th>
                        <th class="text-uppercase text-center text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Guru Pembimbing</th>
                        <th class="text-center text-uppercase text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Peserta</th>
                        <th class="text-center text-uppercase text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Pencapaian</th>
                        <th class="text-center text-uppercase text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Kategori</th>
                        <th class="text-center text-uppercase text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Sekolah</th>
                        <th class="text-center text-uppercase text-secondary text-sm bg-gradient-dark text-white" style="border-bottom:3px solid black;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($aktiviti_data)): ?>
                        <?php $bil = ($page - 1) * $rows_per_page + 1; ?> <!-- Initialize the counter variable -->
                        <?php foreach ($aktiviti_data as $aktiviti): ?>
                            <!-- For each activity -->
                            <tr style="border-bottom:1px solid white;">
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-secondary text-white" style="border-bottom:1px solid black;">
                                    <?= $bil++ ?> <!-- Display and increment the counter -->
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                  <a href="detail_rekod.php?AK_ID=<?= htmlspecialchars($aktiviti['AK_ID']) ?>" class="text-decoration">
                                    <?= htmlspecialchars($aktiviti['PT_Nama_AK']) ?>
                                  </a>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= htmlspecialchars($aktiviti['tahun']) ?>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= htmlspecialchars($aktiviti['PT_Peringkat_AK']) ?>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= nl2br(htmlspecialchars($aktiviti['pembimbing_names'])) ?>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= nl2br(htmlspecialchars($aktiviti['peserta_names'])) ?>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= nl2br(htmlspecialchars($aktiviti['pencapaian_names'])) ?>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= nl2br(htmlspecialchars($aktiviti['kategori_names'])) ?>
                                </td>
                                <td class="text-uppercase text-center text-secondary text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <?= htmlspecialchars($aktiviti['SK_Nama_AK']) ?>
                                </td>
                                <td class="text-center text-uppercase text-sm bg-gradient-light text-dark" style="border-bottom:1px solid black;">
                                    <a href="detail_rekod.php?AK_ID=<?= htmlspecialchars($aktiviti['AK_ID']) ?>" class="btn btn-info btn-sm">Lihat Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr style="border:1px solid black;">
                            <td colspan="10" class="text-center" style="border:1px solid black;">Tiada aktiviti dijumpai.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
          </div>

             <!-- Pagination -->
             <div class="d-flex justify-content-center mt-3">
             <nav aria-label="Page navigation example">
              <ul class="pagination justify-content-center">
                <!-- First Button -->
                <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=1&<?= !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>tahun=<?= urlencode($tahun); ?>&pencapaian=<?= urlencode($pencapaian); ?>&peringkat=<?= urlencode($peringkat); ?>" aria-label="First">
                    <span aria-hidden="true">&laquo;</span>
                  </a>
                </li>

                <!-- Previous Button -->
                <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=<?= $page - 1; ?>&<?= !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>tahun=<?= urlencode($tahun); ?>&pencapaian=<?= urlencode($pencapaian); ?>&peringkat=<?= urlencode($peringkat); ?>" aria-label="Previous">
                    <span aria-hidden="true"><</span>
                  </a>
                </li>

                <?php
                // Define the range of pages to show
                $start_page = max(1, $page - 1); // At least 1, one before current
                $end_page = min($total_pages, $page + 1); // At most the total, one after current

                // Ensure exactly 3 pages are shown when possible
                if ($start_page === 1) {
                  $end_page = min(3, $total_pages); // Expand to three pages from the beginning
                } elseif ($end_page === $total_pages) {
                  $start_page = max(1, $total_pages - 2); // Expand to three pages near the end
                }

                // Generate page links
                for ($i = $start_page; $i <= $end_page; $i++): ?>
                  <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?= $i; ?>&<?= !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>tahun=<?= urlencode($tahun); ?>&pencapaian=<?= urlencode($pencapaian); ?>&peringkat=<?= urlencode($peringkat); ?>"><?= $i; ?></a>
                  </li>
                <?php endfor; ?>

                <!-- Next Button -->
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=<?= $page + 1; ?>&<?= !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>tahun=<?= urlencode($tahun); ?>&pencapaian=<?= urlencode($pencapaian); ?>&peringkat=<?= urlencode($peringkat); ?>" aria-label="Next">
                    <span aria-hidden="true">></span>
                  </a>
                </li>

                <!-- Last Button -->
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : ''; ?>">
                  <a class="page-link" href="?page=<?= $total_pages; ?>&<?= !empty($search) ? 'search=' . urlencode($search) . '&' : ''; ?>tahun=<?= urlencode($tahun); ?>&pencapaian=<?= urlencode($pencapaian); ?>&peringkat=<?= urlencode($peringkat); ?>" aria-label="Last">
                    <span aria-hidden="true">&raquo;</span>
                  </a>
                </li>
              </ul>
            </nav>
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