<?php
  session_start();
  require_once __DIR__ . '/db_connect.php';

  if ($conn->connect_error) {
      die("Connection failed: " . $conn->connect_error);
  }

  // Session validation
  if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
      header('Location: sign-in.php');
  }

  $role = $_SESSION['role'];
  if ($role === 'admin' && !isset($_SESSION['admin_role'])) {
      $_SESSION['status'] = "Kategori admin tidak dijumpai!";
      $_SESSION['status_type'] = "warning";
      header('Location: sign-in.php');
  }

  $admin_role = $_SESSION['admin_role'] ?? null;
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? null;
  $PPD_ID = $_SESSION['PPD_ID'] ?? null;

  
  $admin_role = $_SESSION['admin_role'] ?? null;
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? null;
  $PPD_ID = $_SESSION['PPD_ID'] ?? null;
  
  $currentYear = date("Y");

  // Construct the role-based filter
  $filter = '';
  if ($admin_role === 'PPD' && !empty($PPD_ID)) {
      // For PPD role, filter by PPD_ID
      $filter = " AND sk.PPD_ID = '$PPD_ID' ";
  } elseif ($role === 'guru' || ($admin_role === 'Sekolah' && !empty($SK_Kod_Sek))) {
      // For Sekolah or Guru role, filter by SK_Kod_Sek
      $filter = " AND sk.SK_Kod_Sek = '$SK_Kod_Sek' ";
  } elseif ($admin_role === 'Negeri') {
      // For Negeri role, no filter (fetch all data)
      $filter = "";
  }

    // Total Aktiviti for the current year
    $totalAktivitiQuery = "
        SELECT COUNT(*) AS total_aktiviti 
        FROM aktiviti ak
        JOIN sekolah sk ON ak.SK_Kod_Sek = sk.SK_Kod_Sek
        WHERE YEAR(ak.PT_Tarikh_Mula_AK) = '$currentYear' $filter
    ";

    $totalAktivitiResult = mysqli_query($conn, $totalAktivitiQuery);
    $totalAktiviti = mysqli_fetch_assoc($totalAktivitiResult)['total_aktiviti'] ?? 0;

    // Query to count aktiviti by peringkat
    $peringkatCountsQuery = "
        SELECT UPPER(ak.PT_Peringkat_AK) AS peringkat, COUNT(ps.PS_ID) AS aktiviti_count
        FROM aktiviti ak
        JOIN peserta ps ON ak.AK_ID = ps.AK_ID
        JOIN sekolah sk ON ak.SK_Kod_Sek = sk.SK_Kod_Sek
        WHERE YEAR(ak.PT_Tarikh_Mula_AK) = '$currentYear' $filter
        GROUP BY UPPER(ak.PT_Peringkat_AK)
    ";

    $peringkatCountsResult = mysqli_query($conn, $peringkatCountsQuery);

    // Initialize peringkat counts
    $peringkatCounts = [
        'ANTARABANGSA' => 0,
        'KEBANGSAAN' => 0,
        'NEGERI' => 0,
        'DAERAH' => 0,
    ];

    // Populate counts
    if ($peringkatCountsResult) {
        while ($row = mysqli_fetch_assoc($peringkatCountsResult)) {
            $peringkat = strtoupper($row['peringkat']);
            $count = $row['aktiviti_count'];
            if (array_key_exists($peringkat, $peringkatCounts)) {
                $peringkatCounts[$peringkat] = $count;
            }
        }
    }

    // Access counts for each peringkat
    $antarabangsaCount = $peringkatCounts['ANTARABANGSA'];
    $kebangsaanCount = $peringkatCounts['KEBANGSAAN'];
    $negeriCount = $peringkatCounts['NEGERI'];
    $daerahCount = $peringkatCounts['DAERAH'];

    // Latest Activities (filtered)
    $latestActivityQuery = "
        SELECT PT_Nama_AK, PT_Tarikh_Mula_AK, PT_Tarikh_Tamat_AK, PT_Anjuran_AK, PT_Tempat_AK, PT_Peringkat_AK, AK_Tarikh_Disediakan, SK_Nama_AK, AK_ID
        FROM aktiviti ak
        JOIN sekolah sk ON ak.SK_Kod_Sek = sk.SK_Kod_Sek
        WHERE YEAR(ak.PT_Tarikh_Mula_AK) = '$currentYear' $filter
        ORDER BY ak.AK_Tarikh_Disediakan DESC
        LIMIT 10
    ";

    $latestActivityResult = mysqli_query($conn, $latestActivityQuery);

    // School with the Highest Number of Activities
    $highestActivitySchoolQuery = "
        SELECT sk.SK_Nama, COUNT(a.AK_ID) AS activity_count
        FROM aktiviti a
        JOIN sekolah sk ON a.SK_Kod_Sek = sk.SK_Kod_Sek
        WHERE 1 $filter
        GROUP BY sk.SK_Kod_Sek
        ORDER BY activity_count DESC
        LIMIT 10
    ";

    $highestActivitySchoolResult = mysqli_query($conn, $highestActivitySchoolQuery);

    // Top 10 Participants
    $topPesertaQuery = "
        SELECT ps.PS_Nama, COUNT(ps.PS_ID) AS participation_count, sk.SK_Nama
        FROM peserta ps
        JOIN aktiviti ak ON ps.AK_ID = ak.AK_ID
        JOIN sekolah sk ON ak.SK_Kod_Sek = sk.SK_Kod_Sek
        WHERE 1 $filter
        GROUP BY ps.PS_Nama, sk.SK_Nama
        ORDER BY participation_count DESC
        LIMIT 10
    ";

    $topPesertaResult = mysqli_query($conn, $topPesertaQuery);

    // Top 10 Mentors
    $topPembimbingQuery = "
        SELECT pm.PM_Nama, COUNT(pm.PM_ID) AS participation_count, sk.SK_Nama
        FROM pembimbing pm
        JOIN aktiviti ak ON pm.AK_ID = ak.AK_ID
        JOIN sekolah sk ON ak.SK_Kod_Sek = sk.SK_Kod_Sek
        WHERE 1 $filter
        GROUP BY pm.PM_Nama, sk.SK_Nama
        ORDER BY participation_count DESC
        LIMIT 10
    ";

    $topPembimbingResult = mysqli_query($conn, $topPembimbingQuery);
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
          <a class="nav-link active bg-gradient-dark text-white" href="../pages/dashboard.php">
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
        <?php  if ($role === 'admin' && ($admin_role === 'Negeri')){ ?>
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
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg">
    <!-- Navbar -->
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Halaman</a></li>
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Dashboard</li>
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
     
    <div class="col-xl-12 col-md-12 mb-md-0 mb-6 mt-4 container-fluid">
      <div class="card mb-4" style="position: relative; overflow: hidden; border-color:lightgray;"> 
        <div class="card-header pb-12" style="position: relative;">
          <img src="..\assets\img\banner sstp 4.png" alt="Backdrop" style="position:absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0;">
        </div>
      </div>
    </div>
    
    <div class="row mt-3">
    <!-- Total Aktiviti Card -->
    <div class="row items-start">
    <!-- Aktiviti Card -->
    <div class="col-xl-3 col-lg-5 col-md-4 mb-3 container-fluid">
        <div class="card" style="border-color:lightgrey;">
            <div class="card-header p-2 ps-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="text-sm mb-4 text-capitalize">Jumlah aktiviti tahun <?php echo $currentYear; ?></h5>
                        <h4 class="mb-0 text-center"><?php echo $totalAktiviti; ?></h4>
                    </div>
                    <div class="icon icon-md icon-shape icon-dark bg-gradient-secondary shadow-dark text-center border-radius-lg">
                        <i class="material-symbols-rounded opacity-10">event_note</i>
                    </div>
                </div>
            </div>
            <hr class="dark horizontal my-0">
            <div class="card-footer p-2 ps-3">
                <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"> </span></p>
            </div>
        </div>
    </div>

    <!-- Penyertaan Cards -->
    <div class="col-xl-8 col-lg-7 col-md-12 mb-3">
        <div class="row">
            <!-- Antarabangsa Card -->
            <div class="col-md-3 col-sm-6 mb-4">
                <div class="card" style="border-color:lightgrey;">
                    <div class="card-header p-2 ps-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="text-sm mb-1 text-capitalize">Penyertaan Antarabangsa</h5>
                                <h4 class="mb-0 text-center"><?php echo $antarabangsaCount; ?></h4> 
                            </div>
                            <div class="icon icon-md icon-shape bg-gradient-primary shadow-primary text-center border-radius-lg">
                                <i class="material-symbols-rounded opacity-10">public</i>
                            </div>
                        </div>
                    </div>
                    <hr class="dark horizontal my-0">
                    <div class="card-footer p-2 ps-3">
                        <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"></span></p>
                    </div>
                </div>
            </div>

            <!-- Kebangsaan Card -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card" style="border-color:lightgrey;">
                    <div class="card-header p-2 ps-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="text-sm mb-1 text-capitalize">Penyertaan Kebangsaan</h5>
                                <h4 class="mb-0 text-center"><?php echo $kebangsaanCount; ?></h4>
                            </div>
                            <div class="icon icon-md icon-shape bg-gradient-info shadow-info text-center border-radius-lg">
                                <i class="material-symbols-rounded opacity-10">flag</i>
                            </div>
                        </div>
                    </div>
                    <hr class="dark horizontal my-0">
                    <div class="card-footer p-2 ps-3">
                        <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"> </span></p>
                    </div>
                </div>
            </div>

            <!-- Negeri Card -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card" style="border-color:lightgrey;">
                    <div class="card-header p-2 ps-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="text-sm mb-1 text-capitalize">Penyertaan Negeri</h5>
                                <h4 class="mb-0 text-center"><?php echo $negeriCount; ?></h4>
                            </div>
                            <div class="icon icon-md icon-shape bg-gradient-success shadow-success text-center border-radius-lg">
                                <i class="material-symbols-rounded opacity-10">map</i>
                            </div>
                        </div>
                    </div>
                    <hr class="dark horizontal my-0">
                    <div class="card-footer p-2 ps-3">
                        <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"></span></p>
                    </div>
                </div>
            </div>

            <!-- Daerah Card -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card" style="border-color:lightgrey;">
                    <div class="card-header p-2 ps-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="text-sm mb-1 text-capitalize">Penyertaan Daerah</h5>
                                <h4 class="mb-0 text-center"><?php echo $daerahCount; ?></h4>
                            </div>
                            <div class="icon icon-md icon-shape bg-gradient-warning shadow-warning text-center border-radius-lg">
                                <i class="material-symbols-rounded opacity-10">location_on</i>
                            </div>
                        </div>
                    </div>
                    <hr class="dark horizontal my-0">
                    <div class="card-footer p-2 ps-3">
                        <p class="mb-0 text-sm"><span class="text-success font-weight-bolder"> </span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
  </div>

  </div>

  <div class="row">
    <!-- First Card: Latest Aktiviti -->
    <div class="col-lg-12 col-lg-6 col-md-12 mb-4">
        <div class="card" style="border-color:lightgrey; width:99%;">
            <div class="card-header p-2 ps-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="text-md mt-3 mb-0">Rekod Aktiviti Terkini</h5>
                    </div>
                    <div class="icon icon-md icon-shape bg-gradient-info shadow-info text-center border-radius-lg">
                        <i class="material-symbols-rounded opacity-10">assignment</i>
                    </div>
                </div>
            </div>
            <hr class="dark horizontal my-0">
            <div class="table-responsive p-3">
                <!-- Scrollable Table -->
                <table class="table table-info table-hover table-striped table-bordered table-info text-sm" style="border: 4px solid black;">
                  <thead style="border: 1px solid black;">
                    <tr class="text-uppercase">
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Nama Pertandingan</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Tarikh Mula</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Tarikh Tamat</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Penganjur</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Peringkat</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Penyertaan Sekolah</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    // Check if the query returned results
                    if ($latestActivityResult && mysqli_num_rows($latestActivityResult) > 0) {
                        while ($row = mysqli_fetch_assoc($latestActivityResult)) {
                          echo "<tr>
                                  <td class='text-center text-uppercase' style='border: 1px solid black;'>
                                      <a href='detail_rekod.php?AK_ID=" . $row['AK_ID'] . "' class='text-decoration'>" . $row['PT_Nama_AK'] . "</a>
                                  </td>
                                  <td class='text-center' style='border: 1px solid black;'>" . date('d-m-Y', strtotime($row['PT_Tarikh_Mula_AK'])) . "</td>
                                  <td class='text-center' style='border: 1px solid black;'>" . date('d-m-Y', strtotime($row['PT_Tarikh_Tamat_AK'])) . "</td>
                                  <td class='text-center text-uppercase' style='border: 1px solid black;'>" . $row['PT_Anjuran_AK'] . "</td>
                                  <td class='text-center text-uppercase' style='border: 1px solid black;'>" . strtoupper($row['PT_Peringkat_AK']) . "</td>
                                  <td class='text-center text-uppercase' style='border: 1px solid black;'>" . $row['SK_Nama_AK'] . "</td>
                                </tr>";
                        }
                    } else {
                        // If no results found
                        echo "<tr><td colspan='6' class='text-center'>Tiada aktiviti tersedia.</td></tr>";
                    }
                    ?>
                  </tbody>
                </table>
            </div>
        </div>
  </div>

  <div class="row">
  <!-- Guru Pembimbing Section -->
  <div class="col-md-12 mb-4">
    <div class="card" style="border-color: lightgrey;">
      <div class="card-header p-2 ps-3" style="border-radius: 10px;">
        <div class="d-flex justify-content-between">
          <div>
            <h5 class="text-md mt-3 mb-0">Guru Pembimbing dengan Aktiviti Tertinggi</h5>
          </div>
          <div class="icon icon-md icon-shape bg-gradient-success shadow-info text-center border-radius-lg">
            <i class="material-symbols-rounded opacity-10">handshake</i>
          </div>
        </div>
        <hr class="dark horizontal my-0">
        <div class="table-responsive p-3">
          <table class="table table-bordered table-success table-hover table-striped text-sm" style="border: 4px solid black;"> 
              <thead>
                  <tr>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Kedudukan</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Pembimbing</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Sekolah</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Bimbingan</th>
                  </tr>
              </thead>
              <tbody>
                  <?php
                  if (mysqli_num_rows($topPembimbingResult) > 0) {
                      $rank = 0;
                      $prevParticipationCount = null;
                      $displayRank = 0;

                      while ($row = mysqli_fetch_assoc($topPembimbingResult)) {
                          $pembimbingName = $row['PM_Nama'];
                          $participationCount = $row['participation_count'];
                          $schoolName = $row['SK_Nama'];

                          // Update rank only if the participation count is different
                          if ($participationCount !== $prevParticipationCount) {
                              $displayRank = $rank + 1;
                          }

                          $rank++;
                          $prevParticipationCount = $participationCount;
                  ?>
                          <tr>
                              <td class="text-center" style="border: 1px solid black;"><?php echo $displayRank; ?></td>
                              <td class="text-center" style="border: 1px solid black;"><?php echo $pembimbingName; ?></td>
                              <td class="text-center" style="border: 1px solid black;"><?php echo $schoolName; ?></td>
                              <td class="text-center" style="border: 1px solid black;"><?php echo $participationCount; ?></td>
                          </tr>
                  <?php
                      }
                  } else {
                      echo "<tr><td colspan='4' class='text-center' style='border: 1px solid black;'>Tiada pembimbing tersedia.</td></tr>";
                  }
                  ?>
              </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Pelajar Section -->
  <div class="col-md-12 mb-4">
    <div class="card" style="border-color: lightgrey;">
      <div class="card-header p-2 ps-3" style="border-radius: 10px;">
        <div class="d-flex justify-content-between">
          <div>
            <h5 class="text-md mt-3 mb-0 text-capitalize">Pelajar dengan Aktiviti Tertinggi</h5>
          </div>
          <div class="icon icon-md icon-shape bg-gradient-warning shadow-success text-center border-radius-lg">
            <i class="material-symbols-rounded opacity-10">badge</i>
          </div>
        </div>
        <hr class="dark horizontal my-0">
        <div class="table-responsive p-3">
          <table class="table table-bordered table-warning table-hover table-striped text-sm" style="border: 4px solid black;"> 
              <thead>
                  <tr>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Kedudukan</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Peserta</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Sekolah</th>
                      <th class="text-center text-uppercase" style="border: 1px solid black;">Penyertaan</th>
                  </tr>
              </thead>
              <tbody>
                  <?php
                  if (mysqli_num_rows($topPesertaResult) > 0) {
                      $rank = 0;
                      $prevParticipationCount = null;
                      $displayRank = 0;

                      while ($row = mysqli_fetch_assoc($topPesertaResult)) {
                          $pesertaName = $row['PS_Nama'];
                          $participationCount = $row['participation_count'];
                          $schoolName = $row['SK_Nama'];

                          // If the participation count is different from the previous one, update the rank
                          if ($participationCount !== $prevParticipationCount) {
                              $displayRank = $rank + 1;
                          }

                          $rank++;
                          $prevParticipationCount = $participationCount;
                  ?>
                          <tr>
                              <td class="text-center" style="border: 1px solid black;"><?php echo $displayRank; ?></td>
                              <td class="text-center text-uppercase" style="border: 1px solid black;"><?php echo $pesertaName; ?></td>
                              <td class="text-center text-uppercase" style="border: 1px solid black;"><?php echo $schoolName; ?></td>
                              <td class="text-center" style="border: 1px solid black;"><?php echo $participationCount; ?></td>
                          </tr>
                  <?php
                      }
                  } else {
                      echo "<tr><td colspan='4' class='text-center' style='border: 1px solid black;'>Tiada peserta tersedia.</td></tr>";
                  }
                  ?>
              </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>


<!-- Sekolah dengan Aktiviti Tertinggi -->
<?php if ($role === 'admin' && ($admin_role === 'Negeri' || $admin_role === 'PPD')){?>
<div class="col-xl-12 col-xl-12">
        <div class="card" style="border-color:lightgrey; width:99%;">
            <div class="card-header p-2 ps-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5 class="text-md mt-3 mb-0 text-capitalize">Sekolah dengan Aktiviti Tertinggi</h5>
                    </div>
                    <div class="icon icon-md icon-shape bg-gradient-primary shadow-success text-center border-radius-lg">
                        <i class="material-symbols-rounded opacity-10">school</i>
                    </div>
                </div>
            </div>
            <hr class="dark horizontal my-0">
            <div class="table-responsive p-3">
                <!-- Scrollable Table -->
                <table class="table table-bordered table-primary table-hover table-striped text-sm" style="border: 4px solid black;">
                  <thead>
                      <tr class="text-center">
                          <th class="text-center text-uppercase" style="border: 1px solid black;">Kedudukan</th>
                          <th class="text-center text-uppercase" style="border: 1px solid black;">Sekolah</th>
                          <th class="text-center text-uppercase" style="border: 1px solid black;">Jumlah Aktiviti</th>
                      </tr>
                  </thead>
                  <tbody>
                      <?php
                      if (mysqli_num_rows($highestActivitySchoolResult) > 0) {
                          $rank = 0;
                          $prevActivityCount = null;
                          $displayRank = 0;

                          while ($row = mysqli_fetch_assoc($highestActivitySchoolResult)) {
                              $schoolName = $row['SK_Nama'];
                              $activityCount = $row['activity_count'];

                              // Update rank only if the activity count is different
                              if ($activityCount !== $prevActivityCount) {
                                  $displayRank = $rank + 1;
                              }

                              $rank++;
                              $prevActivityCount = $activityCount;
                      ?>
                              <tr>
                                  <td class="text-center" style="border: 1px solid black;"><?php echo $displayRank; ?></td>
                                  <td class="text-uppercase text-center" style="border: 1px solid black;"><?php echo $schoolName; ?></td>
                                  <td class="text-center" style="border: 1px solid black;"><?php echo $activityCount; ?></td>
                              </tr>
                      <?php
                          }
                      } else {
                          echo "<tr><td colspan='3' class='text-center' style='border: 1px solid black;'>Tiada sekolah tersedia.</td></tr>";
                      }
                      ?>
                  </tbody>
              </table>
            </div>
        </div>
    </div>
<?php }?>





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
