<?php
  session_start();

  // Database connection
  include('db_connect.php');

  if ($conn->connect_error) {
      die("Connection failed: " . $conn->connect_error);
  }

  // Session validation
  if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
    $_SESSION['status'] = "Data untuk sesi anda tidak mencukupi! Sila log masuk semula";
    $_SESSION['status_type'] = "error";
    header('Location: dashboard.php');
  }

  $role = $_SESSION['role'];
  if ($role === 'admin' && !isset($_SESSION['admin_role'])) {
    $_SESSION['status'] = "Kategori admin tidak diset! Sila log masuk semula";
    $_SESSION['status_type'] = "error";
    header('Location: dashboard.php');
  }

  $admin_role = $_SESSION['admin_role'] ?? null;
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? null;
  $PPD_ID = $_SESSION['PPD_ID'] ?? null;

  // Get the year filter from GET or POST
  $year = isset($_GET['year']) ? $_GET['year'] : date('Y') ;
  $ppd = isset($_GET['ppd_id']) ? $_GET['ppd_id'] : null;
  $peringkat = isset($_GET['peringkat']) ? $_GET['peringkat'] : null;  // Peringkat filter

  // Start building the where condition for filtering
  $whereClauses = [];
  if (!empty($_GET['year'])) {
    $year = mysqli_real_escape_string($conn, $_GET['year']); // Prevent SQL injection
    $whereClauses[] = "YEAR(aktiviti.PT_Tarikh_Mula_AK) = '$year'";
  }
  if (!empty($_GET['ppd'])) {
      $ppd = mysqli_real_escape_string($conn, $_GET['ppd']);
      $whereClauses[] = "sekolah.PPD_ID = '$ppd'";
  }
  if (!empty($peringkat)) {
      $peringkat = mysqli_real_escape_string($conn, $peringkat); // Prevent SQL injection
      $whereClauses[] = "aktiviti.PT_Peringkat_AK = '$peringkat'";
  }

  // Modify query based on the user's role
  if ($role == 'guru') {
      // For guru, filter by SK_Kod_Sek
      $whereClauses[] = "aktiviti.SK_Kod_Sek = '$SK_Kod_Sek'"; // Prefixed column name
  } elseif ($admin_role == 'PPD') {
      // For PPD admin, filter by PPD_ID
      $whereClauses[] = "sekolah.PPD_ID = '$PPD_ID'"; // Prefixed column name
  } elseif ($admin_role == 'Sekolah') {
      // For sekolah admin, filter by SK_Kod_Sek
      $whereClauses[] = "aktiviti.SK_Kod_Sek = '$SK_Kod_Sek'"; // Prefixed column name
  }

  // Prepare base query for participations (penyertaan) based on peserta
  $penyertaanQuery = "
  SELECT aktiviti.PT_Peringkat_AK AS peringkat, COUNT(DISTINCT peserta.PS_ID) AS count
  FROM peserta
  INNER JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
  INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
  ";

  if (count($whereClauses) > 0) {
    $penyertaanQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  $penyertaanQuery .= " GROUP BY aktiviti.PT_Peringkat_AK";
  $penyertaanResult = mysqli_query($conn, $penyertaanQuery);

  $penyertaanData = [];
  while ($row = mysqli_fetch_assoc($penyertaanResult)) {
      $penyertaanData[] = $row;
  }

  $pencapaiansQuery = "
  SELECT 
      aktiviti.PT_Peringkat_AK AS peringkat,
      pencapaian.PN_Kedudukan AS pencapaian,
      COUNT(peserta.PS_ID) AS count
  FROM peserta
  INNER JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
  INNER JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
  INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
      ";

  if (count($whereClauses) > 0) {
      $pencapaiansQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  $pencapaiansQuery .= " GROUP BY aktiviti.PT_Peringkat_AK, pencapaian.PN_Kedudukan";
  $pencapaiansResult = mysqli_query($conn, $pencapaiansQuery);

  $pencapaianData = [];

  // List of all possible categories
  $categories = ["JOHAN", "NAIB JOHAN", "TEMPAT KETIGA", "TEMPAT KEEMPAT", "TEMPAT KELIMA"];

  while ($row = mysqli_fetch_assoc($pencapaiansResult)) {
      $peringkat = $row['peringkat'];
      $pencapaian = $row['pencapaian'];
      $count = $row['count'];

      if (!isset($pencapaianData[$peringkat])) {
          $pencapaianData[$peringkat] = [];
          
          // Initialize the categories with 0 count if they are missing
          foreach ($categories as $category) {
              $pencapaianData[$peringkat][$category] = 0; // Default to 0
          }
      }

      // Set the actual count for the relevant category
      $pencapaianData[$peringkat][$pencapaian] = $count;
  }

  // Calculate the total for each peringkat
  foreach ($pencapaianData as $peringkat => $data) {
      $total = 0;

      // Sum up the counts of each category for the current peringkat
      foreach ($categories as $category) {
          $total += $data[$category]; // Add the count to the total for this peringkat
      }

      // Add the total to the peringkat data
      $pencapaianData[$peringkat]['total'] = $total;
  }


  // Calculate the total for each peringkat
  foreach ($pencapaianData as $peringkat => $data) {
      $total = 0;

      // Sum up the counts of each category for the current peringkat
      foreach ($categories as $category) {
          $total += $data[$category]; // Add the count to the total for this peringkat
      }

      // Add the total to the peringkat data
      $pencapaianData[$peringkat]['total'] = $total;
  }

  // Query to get sum of activities (aktiviti) for each PPD
  $ppdActivityQuery = "
  SELECT p.PPD_ID, p.PPD_Nama, COUNT(a.AK_ID) AS AktivitiCount
  FROM aktiviti a
  JOIN sekolah s ON a.SK_Kod_Sek = s.SK_Kod_Sek
  JOIN ppd p ON s.PPD_ID = p.PPD_ID
  GROUP BY p.PPD_ID, p.PPD_Nama
  ORDER BY AktivitiCount DESC
  ";

  // Execute the query
  $result = mysqli_query($conn, $ppdActivityQuery);

  // Handle query errors
  if (!$result) {
  die("Error executing query: " . mysqli_error($conn));
  }

  // Arrays to store chart data
  $ppdNames = [];
  $aktivitiCounts = [];

  // Process query results
  while ($row = mysqli_fetch_assoc($result)) {
  $ppdNames[] = $row['PPD_Nama'];
  $aktivitiCounts[] = $row['AktivitiCount'];
  }

  // Prepare the list query for penyertaan
  $listPenyertaanQuery = "SELECT aktiviti.PT_Nama_AK, aktiviti.PT_Peringkat_AK, aktiviti.SK_Nama_AK, peserta.PS_Nama 
                          FROM aktiviti
                          INNER JOIN peserta ON aktiviti.AK_ID = peserta.AK_ID
                          INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek";

  // If we have filters, apply them to the query
  if (count($whereClauses) > 0) {
      $listPenyertaanQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  $listPenyertaanQuery .= " LIMIT 50";

  $listPenyertaanResult = mysqli_query($conn, $listPenyertaanQuery);

  // Prepare the list query for pencapaian
  $listpencapaiansQuery = "
      SELECT peserta.PS_Nama AS peserta_nama, aktiviti.PT_Nama_AK, aktiviti.PT_Peringkat_AK AS peringkat, peserta.PN_Nama_PS AS pencapaian, peserta.KT_Nama_PS
      FROM peserta
      INNER JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
      INNER JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
      INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
  ";

  // If we have filters, apply them to the query
  if (count($whereClauses) > 0) {
      $listpencapaiansQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  $listpencapaiansQuery .= " LIMIT 50";

  $listpencapaiansResult = mysqli_query($conn, $listpencapaiansQuery);

  // Fetch highest participation data (sekolah)
  $highestParticipationQuery = "
  SELECT sekolah.SK_Nama, COUNT(aktiviti.AK_ID) AS total_aktiviti
  FROM aktiviti
  INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
  ";

  if (count($whereClauses) > 0) {
    $highestParticipationQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  $highestParticipationQuery .= " GROUP BY sekolah.SK_Nama ORDER BY total_aktiviti DESC  LIMIT 50";
  $highestParticipationResult = mysqli_query($conn, $highestParticipationQuery);

  // Fetch peserta with highest participation
  $pesertaHighestAktivitiQuery = "
  SELECT peserta.PS_Nama, aktiviti.SK_Nama_AK, COUNT(aktiviti.AK_ID) AS total_aktiviti
  FROM peserta
  INNER JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
  INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
  ";

  if (count($whereClauses) > 0) {
    $pesertaHighestAktivitiQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  $pesertaHighestAktivitiQuery .= " GROUP BY peserta.PS_Nama, aktiviti.SK_Nama_AK ORDER BY total_aktiviti DESC  LIMIT 50";
  $pesertaHighestAktivitiResult = mysqli_query($conn, $pesertaHighestAktivitiQuery);

  // Fetch pembimbing with highest participation
  $pembimbingHighestAktivitiQuery = "
    SELECT guru.GR_Nama, aktiviti.SK_Nama_AK, COUNT(aktiviti.AK_ID) AS total_aktiviti
    FROM pembimbing
    INNER JOIN guru ON pembimbing.GR_IC = guru.GR_IC
    INNER JOIN aktiviti ON pembimbing.AK_ID = aktiviti.AK_ID
    INNER JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
    ";

    if (count($whereClauses) > 0) {
        $pembimbingHighestAktivitiQuery .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $pembimbingHighestAktivitiQuery .= " GROUP BY guru.GR_Nama, aktiviti.SK_Nama_AK ORDER BY total_aktiviti DESC  LIMIT 50";
    $pembimbingHighestAktivitiResult = mysqli_query($conn, $pembimbingHighestAktivitiQuery);

   // Query to fetch student performance with total pencapaian based on PN_Kedudukan
  $studentPerformanceQuery = "
  SELECT peserta.PS_Nama, aktiviti.SK_Nama_AK, pencapaian.PN_Kedudukan,
        COUNT(CASE 
                  WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                  THEN 1 
                  ELSE NULL 
              END) AS Bilangan_Pencapaian,   -- Counting total pencapaian for the student based on Kedudukan
        SUM(CASE 
                  WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                  AND pertandingan.PT_Peringkat = 'Antarabangsa' 
                  THEN 1 
                  ELSE 0 
              END) AS Antarabangsa,
        SUM(CASE 
                  WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                  AND pertandingan.PT_Peringkat = 'Kebangsaan' 
                  THEN 1 
                  ELSE 0 
              END) AS Kebangsaan,
        SUM(CASE 
                  WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                  AND pertandingan.PT_Peringkat = 'Negeri' 
                  THEN 1 
                  ELSE 0 
              END) AS Negeri,
        SUM(CASE 
                  WHEN pencapaian.PN_Kedudukan IN ('JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA') 
                  AND pertandingan.PT_Peringkat = 'Daerah' 
                  THEN 1 
                  ELSE 0 
              END) AS Daerah
  FROM peserta
  LEFT JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
  LEFT JOIN pertandingan ON pencapaian.PT_ID = pertandingan.PT_ID
  LEFT JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
  LEFT JOIN sekolah ON aktiviti.SK_Kod_Sek = sekolah.SK_Kod_Sek
  ";

  // Apply the whereClauses for filtering
  if (count($whereClauses) > 0) {
  $studentPerformanceQuery .= " WHERE " . implode(" AND ", $whereClauses);
  }

  // Group by student name and order by total achievements
  $studentPerformanceQuery .= " GROUP BY peserta.PS_Nama, aktiviti.SK_Nama_AK, pencapaian.PN_Kedudukan
                            ORDER BY Bilangan_Pencapaian DESC LIMIT 50";

  // Run the query and fetch the result
  $studentPerformanceResult = mysqli_query($conn, $studentPerformanceQuery);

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
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- Chart.js library -->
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
            <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/rekod_aktiviti.php">
                <i class="fa fa-list-alt opacity-5"></i>
                <span class="nav-link-text ms-2">Senarai Rekod Aktiviti</span>
              </a>
            </li>
            <li class="dropdown-item"><a class="nav-link text-dark" style="background-color:#d4d4d4;" href="../pages/statistik.php">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page"><a href="statistik.php">Statistik Aktiviti</a></li>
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
    <body>
      <h3 style="margin-left:25px; margin-top:5px;">Statistik Aktiviti</h3>
    <!-- Filter Form -->
    <div class="container my-3" style="background-color: white; border-radius: 10px; box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.1); width:98%;">
      <div class="row justify-content-start">
        <div class="col-md-12">
          <form method="GET" action="statistik.php" class="mt-4 mb-4">
            <div class="row g-3 align-items-center justify-content-start">
              <!-- Year Filter -->
              <div class="col-md-3">
                <label for="tahun" class="form-label">Tahun:</label>
                <select class="form-select" id="yearFilter" name="year" style="border: 1px solid black; padding-left:5px;">
                    <?php
                    // Generate year options dynamically
                    for ($y = 2024; $y <= date('Y'); $y++) {
                        // Check if the current year matches the selected year
                        $selected = ($y == $year) ? 'selected' : '';
                        echo "<option value=\"$y\" $selected>$y</option>";
                    }
                    ?>
                </select>
              </div>

              <!-- Peringkat Filter -->
              <div class="col-md-3">
                <label for="peringkat" class="form-label">Peringkat:</label>
                <select class="form-select" id="peringkatFilter" name="peringkat" style="border: 1px solid black; padding-left:5px;">
                  <option value="">Pilih Peringkat untuk Tapisan</option>
                  <option value="Daerah" <?= (isset($_GET['peringkat']) && $_GET['peringkat'] === 'Daerah') ? 'selected' : '' ?>>Daerah</option>
                  <option value="Negeri" <?= (isset($_GET['peringkat']) && $_GET['peringkat'] === 'Negeri') ? 'selected' : '' ?>>Negeri</option>
                  <option value="Kebangsaan" <?= (isset($_GET['peringkat']) && $_GET['peringkat'] === 'Kebangsaan') ? 'selected' : '' ?>>Kebangsaan</option>
                  <option value="Antarabangsa" <?= (isset($_GET['peringkat']) && $_GET['peringkat'] === 'Antarabangsa') ? 'selected' : '' ?>>Antarabangsa</option>
                </select>
              </div>

              <!-- PPD Filter (Only if admin role is Negeri) -->
              <?php if ($admin_role === 'Negeri') { ?>
              <div class="col-md-3">
                <label for="ppd" class="form-label">PPD:</label>
                <select class="form-select" id="ppdFilter" name="ppd" style="border: 1px solid black; padding-left:5px;">
                  <option value="">Pilih PPD untuk Tapisan</option>
                  <?php
                  // Fetch all PPDs for the dropdown
                  $ppdQuery = "SELECT PPD_ID, PPD_Nama FROM ppd";
                  $ppdResult = mysqli_query($conn, $ppdQuery);
                  while ($ppd = mysqli_fetch_assoc($ppdResult)) {
                    $selected = (isset($_GET['ppd']) && $_GET['ppd'] === $ppd['PPD_ID']) ? 'selected' : '';
                    echo "<option value='{$ppd['PPD_ID']}' $selected>{$ppd['PPD_Nama']}</option>";
                  }
                  ?>
                </select>
              </div>
              <?php } ?>

              <!-- Submit Button -->
              <div class="d-flex align-items-center">
                <button type="submit" class="btn btn-primary w-20">Tapis</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>


  <div class="container my-5" style="background-color: white; border-radius: 10px; width:98%;"> 
    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs" id="statistikTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="visual-tab" data-bs-toggle="tab" data-bs-target="#visual" type="button" role="tab" aria-controls="visual" aria-selected="true">Carta Statistik</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="list-tab" data-bs-toggle="tab" data-bs-target="#list" type="button" role="tab" aria-controls="list" aria-selected="false">Senarai Penyertaan dan Pencapaian</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="user-tab" data-bs-toggle="tab" data-bs-target="#user" type="button" role="tab" aria-controls="user" aria-selected="false">Senarai Peserta dan Pembimbing</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="performance-tab" data-bs-toggle="tab" data-bs-target="#performance" type="button" role="tab" aria-controls="performance" aria-selected="false">Prestasi Pelajar</button>
        </li>
    </ul>

    <div class="tab-content" id="statistikTabsContent">
      <!-- Visual Data Tab -->
      <div class="tab-pane fade show active" id="visual" role="tabpanel" aria-labelledby="visual-tab">
        <div class="container-fluid">
          <!-- Charts Row -->
          <div class="row g-4 mt-4 d-flex justify-content-center">
            <!-- Penyertaan Chart -->
            <div class="row g-4 mt-4 d-flex justify-content-center">
            <!-- Penyertaan Chart -->
            <div class="col-lg-5">
              <div class="card h-100" style="border-color:rgb(216, 86, 86);">
                <div class="card-header bg-primary text-white">
                  <h5 class="card-title mb-0">Penyertaan Mengikut Peringkat</h5>
                </div>
                <div class="card-body d-flex justify-content-center align-items-center">
                  <canvas id="penyertaanChart" style="height: 90%; width: 100%;"></canvas>
                </div>
              </div>
            </div>

            <!-- Pencapaian Chart -->
            <div class="col-lg-7">
              <div class="card h-100" style="border-color:rgb(55, 234, 76);">
                <div class="card-header bg-success text-white">
                  <h5 class="card-title mb-0">Pencapaian Mengikut Peringkat</h5>
                </div>
                <div class="card-body d-flex justify-content-center align-items-center">
                  <canvas id="pencapaianChart" style="height: 90%; width: 100%;"></canvas>
                </div>
              </div>
            </div>
          </div>

          <style>
            .card {
              height: 100%; /* Ensures cards scale evenly */
            }
            .card-body canvas {
              max-height: 100%;
              max-width: 100%;
            }
          </style>

          <!-- Centered Card for Aktiviti Mengikut PPD -->
          <?php if ($role === 'admin' && ($admin_role === 'Negeri')) { ?>
          <div class="row d-flex justify-content-center mt-4">
            <div class="col-md-8">
              <div class="card" style="border-color: rgb(55, 58, 234);">
                <div class="card-header bg-info text-white text-center">
                  <h5 class="card-title mb-0">Aktiviti Mengikut PPD</h5>
                </div>
                <div class="card-body d-flex justify-content-center align-items-center" style="height: 400px;">
                  <canvas id="aktivitiPieChart" style="max-width: 350px; max-height: 350px;"></canvas>
                </div>
              </div>
            </div>
          </div>
          <?php } ?>
        </div>
      </div>
      </div>

<style>
  /* Ensure each tab adjusts its height based on its content */
  .tab-content {
    overflow: hidden;
    height: auto; /* Dynamically adjusts to the height of the active tab */
  }

  .tab-pane {
    display: none; /* Hide all tabs by default */
    visibility: hidden; /* Prevent any height interference */
  }

  .tab-pane.show.active {
    display: block; /* Show only the active tab */
    visibility: visible; /* Make it visible */
  }
</style>

  <!-- List Data Tab -->
  <div class="tab-pane fade" id="list" role="tabpanel" aria-labelledby="list-tab">
    <div class="mt-4">
      <div class="card" style="border-color: red; width:99%;">
      <div class="card-header bg-danger text-white">
            <h6 class="card-title mb-0">Penyertaan dalam Pertandingan</h6>
        </div>
        <div class="card-body" style="max-height: 300px; overflow-y: auto;">
          <?php if (mysqli_num_rows($listPenyertaanResult) > 0): ?>
            <table class="table table-bordered table-primary table-striped table-hover text-sm" style="border: 4px solid rgb(216, 86, 86);">
              <thead>
                <tr class="text-center text-uppercase">
                  <th class="text-center text-uppercase" style="border: 1px solid red;">Nama Pertandingan</th>
                  <th class="text-center text-uppercase" style="border: 1px solid red;">Peringkat</th>
                  <th class="text-center text-uppercase" style="border: 1px solid red;">Peserta</th>
                  <th class="text-center text-uppercase" style="border: 1px solid red;">Sekolah</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = mysqli_fetch_assoc($listPenyertaanResult)) : ?>
                  <tr class="text-center">
                    <td class="text-uppercase" style="border: 1px solid red;"><?= $row['PT_Nama_AK'] ?></td>
                    <td class="text-uppercase text-center" style="border: 1px solid red;"><?= $row['PT_Peringkat_AK'] ?></td>
                    <td style="border: 1px solid red;"><?= $row['PS_Nama'] ?></td>
                    <td style="border: 1px solid red;"><?= $row['SK_Nama_AK'] ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php else: ?>
            <p>Tiada rekod dijumpai</p>
          <?php endif; ?>
        </div>
      </div>

    <div class="card mt-5" style="border-color: grey; width:99%;">
    <div class="card-header bg-secondary text-white">
          <h6 class="card-title mb-0">Pencapaian dalam Pertandingan</h6>
      </div>
      <div class="card-body" style="max-height: 300px; overflow-y: auto;">
        <?php if (mysqli_num_rows($listpencapaiansResult) > 0): ?>
          <table class="table table-bordered table-secondary table-striped table-hover" style="border: 4px solid gray;">
            <thead>
              <tr class="text-center">
                <th class="text-center text-uppercase" style="border: 1px solid gray;">Peserta</th>
                <th class="text-center text-uppercase" style="border: 1px solid gray;">Pertandingan</th>
                <th class="text-center text-uppercase" style="border: 1px solid gray;">Peringkat</th>
                <th class="text-center text-uppercase" style="border: 1px solid gray;">Kategori</th>
                <th class="text-center text-uppercase" style="border: 1px solid gray;">Pencapaian</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($listpencapaiansResult)) : ?>
                <tr class="text-center text-sm">
                  <td style="border: 1px solid gray;"><?= $row['peserta_nama'] ?></td>
                  <td style="border: 1px solid gray;"><?= $row['PT_Nama_AK'] ?></td>
                  <td class="text-center" style="border: 1px solid gray;"><?= $row['peringkat'] ?></td>
                  <td style="border: 1px solid gray;"><?= $row['KT_Nama_PS'] ?></td>
                  <td style="border: 1px solid gray;"><?= $row['pencapaian'] ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p>Tiada rekod dijumpai</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="card mt-5" style="width:99%;">
    <div class="card-header bg-info text-white">
          <h6 class="card-title mb-0">Sekolah dengan Penyertaan Tertinggi</h6>
      </div>
      <div class="card-body" style="max-height: 300px; overflow-y: auto;">
        <?php if (mysqli_num_rows($highestParticipationResult) > 0): ?>
          <table class="table table-bordered table-info table-striped table-hover" style="border: 4px solid rgb(34, 138, 213);">
            <thead>
              <tr class="text-center">
                <th class="text-center text-uppercase" style="border: 1px solid rgb(34, 138, 213);">Sekolah</th>
                <th class="text-center text-uppercase" style="border: 1px solid rgb(34, 138, 213);">Jumlah Penyertaan</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($highestParticipationResult)) : ?>
                <tr class="text-center">
                  <td class="text-center text-uppercase" style="border: 1px solid rgb(34, 138, 213);"><?= $row['SK_Nama'] ?></td>
                  <td style="border: 1px solid rgb(34, 138, 213);"><?= $row['total_aktiviti'] ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p>Tiada rekod dijumpai</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>


<!-- User Data Tab -->
  <div class="tab-pane fade" id="user" role="tabpanel" aria-labelledby="user-tab">
    <div class="mt-4">
        <!-- Peserta dengan Aktiviti Tertinggi Table -->
        <div class="card mb-4" style="border-color: orange; width:99%;">
            <div class="card-header bg-warning text-white">
                <h5 class="card-title mb-0">Peserta dengan Penglibatan Tertinggi</h5>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                <?php if (mysqli_num_rows($pesertaHighestAktivitiResult) > 0): ?>
                    <table class="table table-responsive table-warning table-bordered table-striped table-hover" style="border: 4px solid orange;">
                        <thead>
                            <tr class="text-center">
                                <th class="text-center text-uppercase" style="border: 1px solid orange;">Peserta</th>
                                <th class="text-center text-uppercase" style="border: 1px solid orange;">Sekolah</th>
                                <th class="text-center text-uppercase" style="border: 1px solid orange;">Jumlah Aktiviti</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($pesertaHighestAktivitiResult)) : ?>
                                <tr class="text-center">
                                    <td style="border: 1px solid orange;"><?= $row['PS_Nama'] ?></td>
                                    <td style="border: 1px solid orange;"><?= $row['SK_Nama_AK'] ?></td>
                                    <td style="border: 1px solid orange;"><?= $row['total_aktiviti'] ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Tiada rekod dijumpai</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pembimbing dengan Aktiviti Tertinggi Table -->
        <div class="card mb-4" style="border-color: green; width:99%;">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">Guru Pembimbing dengan Bimbingan Tertinggi</h5>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                <?php if (mysqli_num_rows($pembimbingHighestAktivitiResult) > 0): ?>
                    <table class="table table-responsive table-success table-bordered table-striped table-hover" style="border: 4px solid green;">
                        <thead>
                            <tr class="text-center">
                                <th class="text-center text-uppercase" style="border: 1px solid green;">Guru Pembimbing</th>
                                <th class="text-center text-uppercase" style="border: 1px solid green;">Sekolah</th>
                                <th class="text-center text-uppercase" style="border: 1px solid green;">Jumlah Aktiviti</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($pembimbingHighestAktivitiResult)) : ?>
                                <tr class="text-center">
                                    <td style="border: 1px solid green;"><?= $row['GR_Nama'] ?></td>
                                    <td style="border: 1px solid green;"><?= $row['SK_Nama_AK'] ?></td>
                                    <td style="border: 1px solid green;"><?= $row['total_aktiviti'] ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Tiada rekod dijumpai</p>
                <?php endif; ?>
            </div>
        </div>
        </div>
        </div>

        <!-- Student Performance Table (Moved to this tab) -->
      <div class="tab-pane fade" id="performance" role="tabpanel" aria-labelledby="performance-tab">
        <div class="card mb-4 mt-5" style="border-color: grey; width:99%;">
            <div class="card-header bg-light text-dark">
                <h5 class="card-title mb-0">Prestasi Pelajar Berdasarkan Penyertaan</h5>
            </div>
            <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                <?php if (mysqli_num_rows($studentPerformanceResult) > 0): ?>
                    <table class="table table-responsive table-light table-bordered table-striped table-hover" style="border: 4px solid black;">
                        <thead>
                            <tr class="text-center">
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Nama Pelajar</th>
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Nama Sekolah</th>
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Bilangan Pencapaian</th>
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Antarabangsa</th>
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Kebangsaan</th>
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Negeri</th>
                                <th class="text-center text-uppercase" style="border: 1px solid black;">Daerah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($studentPerformanceResult)) : ?>
                                <tr class="text-center">
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['PS_Nama']) ?></td>
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['Bilangan_Pencapaian']) ?></td>
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['Antarabangsa']) ?></td>
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['Kebangsaan']) ?></td>
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['Negeri']) ?></td>
                                    <td style="border: 1px solid black;"><?= htmlspecialchars($row['Daerah']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-center text-danger">Tiada rekod dijumpai</p>
                <?php endif; ?>
            </div>
        </div>   
  </div>
  </div>
  </div>


  <script>
    // Prepare data for charts
    const penyertaanData = <?php echo json_encode($penyertaanData); ?>;
    const pencapaianData = <?php echo json_encode($pencapaianData); ?>;
    const ppdNames = <?php echo json_encode($ppdNames); ?>;
    const aktivitiCounts = <?php echo json_encode($aktivitiCounts); ?>;

    // Define all possible pencapaian categories
    const categories = ["JOHAN", "NAIB JOHAN", "TEMPAT KETIGA", "TEMPAT KEEMPAT", "TEMPAT KELIMA"];

    // Penyertaan Chart
    const penyertaanLabels = penyertaanData.map(item => item.peringkat);
    const penyertaanCounts = penyertaanData.map(item => item.count);

    const ctxPenyertaan = document.getElementById('penyertaanChart').getContext('2d');
    new Chart(ctxPenyertaan, {
        type: 'doughnut',
        data: {
            labels: penyertaanLabels,
            datasets: [{
                label: 'Jumlah Penyertaan',
                data: penyertaanCounts,
                backgroundColor: ['rgba(62, 198, 146, 0.2)', 'rgba(255, 99, 132, 0.2)', 'rgba(54, 162, 235, 0.2)', 'rgba(255, 159, 64, 0.2)'],
                borderColor: ['rgb(64, 187, 103)', 'rgba(255, 99, 132, 1)', 'rgba(54, 162, 235, 1)', 'rgba(255, 159, 64, 1)'],
                borderWidth: 2
            }]
        }
    });

    // Pencapaian Chart
    const pencapaianLabels = Object.keys(pencapaianData);
    const pencapaianCounts = pencapaianLabels.map(peringkat => pencapaianData[peringkat]['total'] || 0);

    const ctxPencapaian = document.getElementById('pencapaianChart').getContext('2d');
    new Chart(ctxPencapaian, {
        type: 'bar',
        data: {
            labels: pencapaianLabels,
            datasets: [{
                label: 'Jumlah Pencapaian',
                data: pencapaianCounts,
                backgroundColor: ['rgba(62, 198, 146, 0.2)', 'rgba(255, 99, 132, 0.2)', 'rgba(54, 162, 235, 0.2)', 'rgba(255, 159, 64, 0.2)'],
                borderColor: ['rgb(64, 187, 103)', 'rgba(255, 99, 132, 1)', 'rgba(54, 162, 235, 1)', 'rgba(255, 159, 64, 1)'],
                borderWidth: 2
            }]
        },
        options: {
            plugins: {
                tooltip: {
                    enabled: true,
                    mode: 'index',
                    position: 'nearest',
                    callbacks: {
                        label: function(tooltipItem) {
                            const peringkat = tooltipItem.label;
                            const details = pencapaianData[peringkat];
                            let tooltipText = `Jumlah Pencapaian: ${details['total']}.`;
                            categories.forEach(category => {
                                const count = details[category] || 0;
                                tooltipText += `,\n${category}: ${count}`;
                            });
                            return tooltipText;
                        }
                    }
                }
            }
        }
    });
        // Data for the chart


        // Create the pie chart
        const ctx = document.getElementById('aktivitiPieChart').getContext('2d');
        const aktivitiPieChart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ppdNames,
                datasets: [{
                    label: 'Jumlah Aktiviti',
                    data: aktivitiCounts, // Aktiviti counts
                    backgroundColor: [
                        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', 
                        '#FF9F40', '#FF6384', '#4BC0C0', '#36A2EB', '#FFCE56'
                    ], // Example colors
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Jumlah Aktiviti Mengikut PPD'
                    }
                }
            }
        });

    </script>

</body>
</html>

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
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.0/chart.min.js"></script>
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