<?php
  session_start();
  include 'db_connect.php';
  require('../fpdf/fpdf.php');
  require '../vendor/autoload.php';
  use setasign\Fpdi\Fpdi;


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

  function fetchCertificateTemplates($conn,$PT_ID)
  {
      $templates = [];
      $query = mysqli_query($conn, "SELECT PJ_Jenis, PJ_Path FROM pt_sijil WHERE PT_ID = '$PT_ID'");

      if ($query) {
          while ($row = mysqli_fetch_assoc($query)) {
              $templates[$row['PJ_Jenis']] = $row['PJ_Path'];
          }
      } else {
          echo "Error fetching templates: " . mysqli_error($conn);
      }

      return $templates;
  }

  $year = isset($_GET['year']) ? $_GET['year'] : '';
  $PT_ID = isset($_GET['PT_ID']) ? $_GET['PT_ID'] : '';
  $entityType = isset($_GET['entity_type']) ? $_GET['entity_type'] : ''; // Peserta or Pembimbing
  
  // Get the available Pertandingan (Competitions) based on the year
  $pertandinganResult = $conn->query("SELECT PT_ID, PT_Nama FROM pertandingan WHERE YEAR(PT_Tarikh_Mula) = '$year'");

  if (isset($_POST['generate_certificate'])) {
      if (!empty($_POST['entity_ids'])) {
          $entity_ids = $_POST['entity_ids'];
          $entity_type = $_POST['entity_type'];

          $entities = [];
          $data = [];
          $certificate_type = '';

          // Fetch certificate templates dynamically
          $templatePaths = fetchCertificateTemplates($conn, $PT_ID);

          foreach ($entity_ids as $id) {
              $id = mysqli_real_escape_string($conn, $id);

              if ($entity_type == 'peserta') {
                  // Fetch data for Peserta
                  $query = mysqli_query($conn, "
                      SELECT 
                          peserta.PS_Nama, peserta.AK_ID, pencapaian.PN_Nama AS PN_Kedudukan, peserta.KT_Nama_PS, peserta.PN_Nama_PS,
                          aktiviti.SK_Nama_AK, aktiviti.PT_Nama_AK, aktiviti.PT_Tarikh_Mula_AK, aktiviti.PT_Tarikh_Tamat_AK, 
                          aktiviti.PT_Anjuran_AK, aktiviti.PT_Peringkat_AK
                      FROM peserta
                      JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
                      JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
                      JOIN murid ON peserta.MD_IC = murid.MD_IC
                      JOIN sekolah ON murid.SK_Kod_Sek = sekolah.SK_Kod_Sek
                      WHERE peserta.PS_ID = '$id'
                  ");

                  if ($row = mysqli_fetch_assoc($query)) {
                      $pn_kedudukan = $row['PN_Kedudukan'];

                      // Determine the certificate type for Peserta
                      if (in_array($pn_kedudukan, ['JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA'])) {
                          $certificate_type = 'PENCAPAIAN';
                      } else {
                          $certificate_type = 'PENYERTAAN';
                      }

                      // Get the template path from the fetched templates
                      $row['template_path'] = $templatePaths[$certificate_type] ?? null;

                      $entities[] = $row;
                  }
              } elseif ($entity_type == 'pembimbing') {
                  // Fetch data for Pembimbing
                  $query = mysqli_query($conn, "
                      SELECT 
                          pembimbing.PM_Nama, pembimbing.AK_ID,
                          aktiviti.SK_Nama_AK, aktiviti.PT_Nama_AK, aktiviti.PT_Tarikh_Mula_AK, aktiviti.PT_Tarikh_Tamat_AK, 
                          aktiviti.PT_Anjuran_AK, aktiviti.PT_Peringkat_AK
                      FROM pembimbing
                      JOIN guru ON pembimbing.GR_IC = guru.GR_IC
                      JOIN sekolah ON guru.SK_Kod_Sek = sekolah.SK_Kod_Sek
                      JOIN aktiviti ON pembimbing.AK_ID = aktiviti.AK_ID
                      WHERE pembimbing.PM_ID = '$id'
                  ");

                  if ($row = mysqli_fetch_assoc($query)) {
                      $certificate_type = 'PEMBIMBING';

                      // Get the template path from the fetched templates
                      $row['template_path'] = $templatePaths[$certificate_type] ?? null;

                      $entities[] = $row;
                  }
              }
          }

          // Call the certificate generation functions
          if ($entity_type == 'peserta') {
              generateCertificatePeserta($entities);
          } elseif ($entity_type == 'pembimbing') {
              generateCertificatePembimbing($entities);
          }
      } else {
          $_SESSION['status'] = "Tiada pilihan dilakukan";
          $_SESSION['status_type'] = "warning";
      }
  }

  function generateCertificatePeserta($data)
  {
      // Create a new PDF instance
      $pdf = new Fpdi();

      foreach ($data as $row) {
          $certificate_type = isset($row['PN_Kedudukan']) && 
          in_array($row['PN_Kedudukan'], ['JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA'])
          ? 'pencapaian_template'  // If the participant has an achievement, use the 'pencapaian_template'
          : 'penyertaan_template';  // Otherwise, use the 'penyertaan_template'

          // Assign the template path from the $templatePaths array
          $templatePath = $row['template_path'] ?? null;

          // Ensure template path is set
          if (!$templatePath) {
          echo "Error: Template path not found for certificate type '$certificate_type'.";
          return;
          }

          // Check if the template file exists
          if (!file_exists($templatePath)) {
          echo "Error: Template file not found at $templatePath";
          return;
          }

          // Detect file type (PDF or Image)
          $ext = strtolower(pathinfo($templatePath, PATHINFO_EXTENSION));

          // Add a page to the PDF
          $pdf->AddPage();

          if ($ext == 'pdf') {
            // 📌 **Use FPDI for PDF Template**
            $pdf->setSourceFile($templatePath);
            $tplIdx = $pdf->importPage(1);
            $pdf->useTemplate($tplIdx, 0, 0, 210, 297); // Fit A4 size
          } else {
            // 📌 **Use FPDF for Image Template**
            $pdf->Image($templatePath, 0, 0, 210, 297);
         }

          // Add participant details
          $pdf->SetFont('Arial', 'B', 16);

          $year = date('Y', strtotime($row['PT_Tarikh_Mula_AK']));

          if (in_array($row['PN_Kedudukan'], ['JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA'])) {
              // Details for participants with award positions
              $pdf->SetTextColor(0, 0, 0);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PS_Nama'])) / 2, 80); 
              $pdf->Cell(0, 10, $row['PS_Nama'], 0, 1);

              // School name
              $pdf->SetFont('Arial', 'B', 13);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['SK_Nama_AK'])) / 2, 93);
              $pdf->Cell(0, 10, $row['SK_Nama_AK'], 0, 1);

              // Position
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PN_Nama_PS'])) / 2, 112); 
              $pdf->Cell(0, 10, $row['PN_Nama_PS'], 0, 1);

              // Activity Name
              $textWidth = $pdf->GetStringWidth($row['PT_Nama_AK']);
              $x = (210 - 192) / 2;
              $pdf->SetXY($x, 133);
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->MultiCell(190, 10, $row['PT_Nama_AK'], 0, 'C');

              // Peringkat
              $pdf->SetFont('Arial', 'B', 15);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PT_Peringkat_AK'])) / 2, 155);
              $pdf->Cell(0, 10, $row['PT_Peringkat_AK'], 0, 1);

              // Year
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->SetXY((210 - $pdf->GetStringWidth($year)) / 2, 173);
              $pdf->Cell(0, 10, $year, 0, 1);

              // Category
              $pdf->SetFont('Arial', 'B', 15);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['KT_Nama_PS'])) / 2, 190);
              $pdf->Cell(0, 10, $row['KT_Nama_PS'], 0, 1);

              // Dates
              $startDate = date('d-m-Y', strtotime($row['PT_Tarikh_Mula_AK']));
              $endDate = date('d-m-Y', strtotime($row['PT_Tarikh_Tamat_AK']));
              $pdf->SetXY(72, 206);
              $pdf->Cell(0, 10, $startDate, 0, 1);
              $pdf->SetXY(108, 206);
              $pdf->Cell(0, 10, $endDate, 0, 1);

              // Organizer
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PT_Anjuran_AK'])) / 2, 222);
              $pdf->Cell(0, 10, $row['PT_Anjuran_AK'], 0, 1);
          } else {
              // Details for other participants
              $pdf->SetTextColor(0, 0, 0);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PS_Nama'])) / 2, 94);
              $pdf->Cell(0, 10, $row['PS_Nama'], 0, 1);

              // School name
              $pdf->SetFont('Arial', 'B', 13);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['SK_Nama_AK'])) / 2, 107);
              $pdf->Cell(0, 10, $row['SK_Nama_AK'], 0, 1);

              // Activity Name
              $textWidth = $pdf->GetStringWidth($row['PT_Nama_AK']);
              $x = (210 - 192) / 2;
              $pdf->SetXY($x, 125);
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->MultiCell(190, 10, $row['PT_Nama_AK'], 0, 'C');

              // Peringkat
              $pdf->SetFont('Arial', 'B', 15);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PT_Peringkat_AK'])) / 2, 145);
              $pdf->Cell(0, 10, $row['PT_Peringkat_AK'], 0, 1);

              // Year
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->SetXY((210 - $pdf->GetStringWidth($year)) / 2, 166);
              $pdf->Cell(0, 10, $year, 0, 1);

              // Dates
              $startDate = date('d-m-Y', strtotime($row['PT_Tarikh_Mula_AK']));
              $endDate = date('d-m-Y', strtotime($row['PT_Tarikh_Tamat_AK']));
              $pdf->SetXY(72, 190);
              $pdf->Cell(0, 10, $startDate, 0, 1);
              $pdf->SetXY(107, 190);
              $pdf->Cell(0, 10, $endDate, 0, 1);

              // Organizer
              $pdf->SetFont('Arial', 'B', 16);
              $pdf->SetXY((210 - $pdf->GetStringWidth($row['PT_Anjuran_AK'])) / 2, 210);
              $pdf->Cell(0, 10, $row['PT_Anjuran_AK'], 0, 1);
          }
      }

      // Output the PDF
      $pdf->Output('D', 'Sijil Peserta.pdf');
  }

  function generateCertificatePembimbing($data)
  {
      $pdf = new FPDI();

      foreach ($data as $row) {
          // Assign the template path from the row
          $templatePath = $row['template_path'] ?? null; 

          // Ensure the template path is set
          if (!$templatePath) {
              echo "Error: Template path not found.";
              return;
          }

          // Check if the template file exists
          if (!file_exists($templatePath)) {
              echo "Error: Template file not found at $templatePath";
              return;
          }

          // Detect file type (PDF or image)
          $ext = strtolower(pathinfo($templatePath, PATHINFO_EXTENSION));

          $pdf->AddPage();

          if ($ext == 'pdf') {
              // 📌 **Use FPDI for PDF Template**
              $pdf->setSourceFile($templatePath);
              $tplIdx = $pdf->importPage(1);
              $pdf->useTemplate($tplIdx, 0, 0, 210, 297); // Fit A4 size
          } else {
              // 📌 **Use FPDF for Image Template**
              $pdf->Image($templatePath, 0, 0, 210, 297);
          }

          // Extract the year from PT_Tarikh_Mula_AK
          $year = date('Y', strtotime($row['PT_Tarikh_Mula_AK']));

          // Common details
          $pdf->SetFont('Arial', 'B', 16);
          $pdf->SetTextColor(0, 0, 0);

          // Participant name
          $pdf->SetXY((210 - $pdf->GetStringWidth($row['PM_Nama'])) / 2, 82);
          $pdf->Cell(0, 10, $row['PM_Nama'], 0, 1);

          // School name
          $pdf->SetFont('Arial', 'B', 12);
          $pdf->SetXY((210 - $pdf->GetStringWidth($row['SK_Nama_AK'])) / 2, 92);
          $pdf->Cell(0, 10, $row['SK_Nama_AK'], 0, 1);

          // Activity name
          $pdf->SetFont('Arial', 'B', 16);
          $pdf->SetXY((210 - 190) / 2, 130);
          $pdf->MultiCell(190, 10, $row['PT_Nama_AK'], 0, 'C');

          // Peringkat
          $pdf->SetFont('Arial', 'B', 14);
          $pdf->SetXY((210 - $pdf->GetStringWidth($row['PT_Peringkat_AK'])) / 2, 158);
          $pdf->Cell(0, 10, $row['PT_Peringkat_AK'], 0, 1);

          // Year
          $pdf->SetFont('Arial', 'B', 13);
          $pdf->SetXY((210 - $pdf->GetStringWidth($year)) / 2, 177);
          $pdf->Cell(0, 10, $year, 0, 1);

          // Dates
          $startDate = date('d-m-Y', strtotime($row['PT_Tarikh_Mula_AK']));
          $endDate = date('d-m-Y', strtotime($row['PT_Tarikh_Tamat_AK']));
          $pdf->SetXY(77, 198);
          $pdf->Cell(0, 10, $startDate, 0, 1);
          $pdf->SetXY(108, 198);
          $pdf->Cell(0, 10, $endDate, 0, 1);

          // Organizer
          $pdf->SetFont('Arial', 'B', 16);
          $pdf->SetXY((210 - $pdf->GetStringWidth($row['PT_Anjuran_AK'])) / 2, 215);
          $pdf->Cell(0, 10, $row['PT_Anjuran_AK'], 0, 1);
      }

      // Output PDF
      $pdf->Output('D', 'Sijil Guru Pembimbing.pdf');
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
            <a class="nav-link bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa fa-certificate opacity-5"></i>
              <span class="nav-link-text ms-1">Sijil</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
              <li class="dropdown-item"><a class="nav-link text-dark" href="../pages/certificate_template.php">
                  <i class="fa fa-upload opacity-5"></i>
                  <span class="nav-link-text ms-2">Muat Naik Templat Sijil</span>
                </a>
              </li>
              <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/generate_certificate.php">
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
              <li class="breadcrumb-item text-sm text-dark active" aria-current="page"><a href="generate_certificate.php">Muat Turun Sijil</a></li>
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
    <div class="container-fluid py-2">
      <div class="row">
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
        <div class="col-12">
          <br>
          <div class="card my-4" style="border-color: lightgrey;">
            <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
              <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                <h6 class="text-white text-capitalize ps-3">Muat Turun Sijil</h6>
              </div>
              <br>

              <form action="" method="GET" class="d-flex align-items-center">
                <label for="year" class="mr-2">Pilih Tahun:</label>
                <select class="form-select" style="padding-left:5px; margin-left:5px; width:auto;" name="year" required>
                    <?php
                    $currentYear = date("Y");
                    $startYear = 2024; // Adjust as needed
                    for ($y = $currentYear; $y >= $startYear; $y--): ?>
                        <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button class="btn btn-primary mt-2" style="margin-left:7px; width:auto;" type="submit" name="search_aktiviti">Tetapkan Tahun</button>
              </form>

              <?php if (!empty($year)): ?>
                <form action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" method="GET">
                    <input type="hidden" name="year" value="<?= htmlspecialchars($year) ?>">

                    <!-- Pertandingan Selection -->
                    <label for="PT_ID" class="mr-2">Pilih Pertandingan:</label>
                    <select class="form-select" name="PT_ID" style="padding-left:5px; width:auto;" required>
                        <?php if ($pertandinganResult && $pertandinganResult->num_rows > 0): ?>
                            <?php while ($row = $pertandinganResult->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($row['PT_ID']) ?>" 
                                    <?= $row['PT_ID'] == $PT_ID ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['PT_Nama']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled selected>Tiada pertandingan dijumpai untuk tahun ini</option>
                        <?php endif; ?>
                    </select>

                    <!-- Entity Type Selection -->
                    <label for="entity_type" class="mr-2 mt-2">Kategori:</label>
                    <select class="form-select" name="entity_type" style="padding-left:5px; width:auto;" required>
                        <option value="peserta" <?= $entityType == 'peserta' ? 'selected' : '' ?>>Peserta</option>
                        <option value="pembimbing" <?= $entityType == 'pembimbing' ? 'selected' : '' ?>>Pembimbing</option>
                    </select>

                    <!-- Submit Button -->
                    <button class="btn btn-danger mt-2" type="submit" name="proceed">Cari</button>
                </form>
              <?php endif; ?>


                    <?php
                      // Check if the form has been submitted
                      if (isset($_GET['proceed']) || isset($_GET['search_query'])):
                          // Retrieve the search query and other parameters
                          $PT_ID = isset($_GET['PT_ID']) ? intval($_GET['PT_ID']) : null;
                          $year = isset($_GET['year']) ? intval($_GET['year']) : null;
                          $entityType = $_GET['entity_type'] ?? null;
                          $searchQuery = $_GET['search_query'] ?? ''; // Search query
                          
                          // Simulate session values
                          $role = $_SESSION['role'] ?? null;
                          $admin_role = $_SESSION['admin_role'] ?? null;
                          $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? null;
                          $PPD_ID = $_SESSION['PPD_ID'] ?? null;

                          if (!$role || !$PT_ID || !$year || !$entityType) {
                              echo "Missing parameters!";
                              exit;
                          }

                          // Base query initialization
                          $query = null;

                          if ($entityType === 'peserta') {
                              $query = "
                                  SELECT 
                                      peserta.PS_Nama, peserta.PS_ID, pencapaian.PN_Nama AS PN_Nama_PS,
                                      sekolah.SK_Nama AS SK_Nama_AK 
                                  FROM peserta
                                  JOIN murid ON peserta.MD_IC = murid.MD_IC
                                  JOIN sekolah ON murid.SK_Kod_Sek = sekolah.SK_Kod_Sek
                                  JOIN pencapaian ON peserta.PN_ID = pencapaian.PN_ID
                                  JOIN aktiviti ON peserta.AK_ID = aktiviti.AK_ID
                                  JOIN pertandingan ON aktiviti.PT_ID = pertandingan.PT_ID
                                  WHERE pertandingan.PT_ID = ? AND YEAR(aktiviti.PT_Tarikh_Mula_AK) = ?";

                              if (!empty($searchQuery)) {
                                  $query .= " AND peserta.PS_Nama LIKE ?";
                              }
                          } elseif ($entityType === 'pembimbing') {
                              $query = "
                                  SELECT 
                                      pembimbing.PM_Nama, pembimbing.PM_ID,
                                      sekolah.SK_Nama AS SK_Nama_AK
                                  FROM pembimbing
                                  JOIN guru ON pembimbing.GR_IC = guru.GR_IC
                                  JOIN sekolah ON guru.SK_Kod_Sek = sekolah.SK_Kod_Sek
                                  JOIN aktiviti ON pembimbing.AK_ID = aktiviti.AK_ID
                                  JOIN pertandingan ON pertandingan.PT_ID = aktiviti.PT_ID
                                  WHERE pertandingan.PT_ID = ? AND YEAR(aktiviti.PT_Tarikh_Mula_AK) = ?";

                              if (!empty($searchQuery)) {
                                  $query .= " AND pembimbing.PM_Nama LIKE ?";
                              }
                          }

                          // Add role-based conditions
                          if ($role === 'guru') {
                              $query .= " AND sekolah.SK_Kod_Sek = ?";
                          } elseif ($role === 'admin') {
                              if ($admin_role === 'Sekolah') {
                                  $query .= " AND sekolah.SK_Kod_Sek = ?";
                              } elseif ($admin_role === 'PPD') {
                                  $query .= " AND sekolah.PPD_ID = ?";
                              }
                          }

                          // Prepare the statement
                          $stmt = $conn->prepare($query);
                          if (!$stmt) {
                              echo "Error preparing query!";
                              exit;
                          }

                          // Bind parameters dynamically
                          if (!empty($searchQuery)) {
                              $searchQuery = "%" . $searchQuery . "%"; // Prepare search term with wildcards
                          }

                          if ($role === 'guru' || ($role === 'admin' && $admin_role === 'Sekolah')) {
                              if (!empty($searchQuery)) {
                                  $stmt->bind_param("iiss", $PT_ID, $year, $searchQuery, $SK_Kod_Sek);
                              } else {
                                  $stmt->bind_param("iis", $PT_ID, $year, $SK_Kod_Sek);
                              }
                          } elseif ($role === 'admin' && $admin_role === 'PPD') {
                              if (!empty($searchQuery)) {
                                  $stmt->bind_param("iiss", $PT_ID, $year, $searchQuery, $PPD_ID);
                              } else {
                                  $stmt->bind_param("iis", $PT_ID, $year, $PPD_ID);
                              }
                          } elseif ($role === 'admin' && $admin_role === 'Negeri') {
                              if (!empty($searchQuery)) {
                                  $stmt->bind_param("iis", $PT_ID, $year, $searchQuery);
                              } else {
                                  $stmt->bind_param("ii", $PT_ID, $year);
                              }
                          }

                          // Execute the query
                          if (!$stmt->execute()) {
                              echo "Error executing query!";
                              exit;
                          }

                          // Fetch results
                          $result = $stmt->get_result();
                      ?>
                          <!-- Search Box and Form -->
                          <form action="" method="GET">
                              <input type="hidden" name="entity_type" value="<?= htmlspecialchars($entityType) ?>">
                              <input type="hidden" name="PT_ID" value="<?= htmlspecialchars($PT_ID) ?>">
                              <input type="hidden" name="year" value="<?= htmlspecialchars($year) ?>">
                              <input type="text" id="search_query" name="search_query" style="border-radius: 5px; height:38px; width: 40%;" value="<?= htmlspecialchars(stripslashes(str_replace('%', '', $searchQuery))) ?: ''; ?>" placeholder="Carian Nama">

                              <button type="submit" class="btn btn-warning mt-2">Cari Nama</button>
                          </form>

                          <!-- Table to Display Results -->
                          <form action="" method="POST">
                              <input type="hidden" name="entity_type" value="<?= htmlspecialchars($entityType) ?>">
                              <input type="hidden" name="PT_ID" value="<?= htmlspecialchars($PT_ID) ?>">
                              <input type="hidden" name="year" value="<?= htmlspecialchars($year) ?>">

                              <div class="table-responsive">
                                  <table class="table table-light table-striped table-hover text-center" border="1" style="border:4px solid grey;">
                                      <thead class="text-center">
                                          <tr>
                                              <th style="border:1px solid grey; vertical-align:top;">
                                                  Pilih Semua<br>
                                                  <input type="checkbox" id="select_all">
                                              </th>
                                              <th style="border:1px solid grey; vertical-align:top;">Nama</th>
                                              <?php if ($entityType === 'peserta'): ?>
                                                  <th style="border:1px solid grey; vertical-align:top;">Pencapaian</th>
                                              <?php endif; ?>
                                              <th style="border:1px solid grey; vertical-align:top;">Sekolah</th>
                                          </tr>
                                      </thead>
                                      <tbody>
                                      <?php if ($result->num_rows > 0): ?>
                                          <?php while ($row = $result->fetch_assoc()): ?>
                                              <tr>
                                                  <td style="border:1px solid grey;">
                                                      <input type="checkbox" name="entity_ids[]" value="<?= htmlspecialchars($entityType === 'peserta' ? $row['PS_ID'] : $row['PM_ID']) ?>" class="entity-checkbox">
                                                  </td>
                                                  <td style="border:1px solid grey;"><?= htmlspecialchars($entityType === 'peserta' ? $row['PS_Nama'] : $row['PM_Nama']) ?></td>
                                                  <?php if ($entityType === 'peserta'): ?>
                                                      <td style="border:1px solid grey;"><?= htmlspecialchars($row['PN_Nama_PS']) ?></td>
                                                  <?php endif; ?>
                                                  <td style="border:1px solid grey;"><?= htmlspecialchars($row['SK_Nama_AK']) ?></td>
                                              </tr>
                                          <?php endwhile; ?>
                                      <?php else: ?>
                                          <tr>
                                              <td colspan="4">Tiada data dijumpai</td>
                                          </tr>
                                      <?php endif; ?>
                                      </tbody>
                                  </table>
                              </div>

                              <button class="btn btn-info mt-3" type="submit" name="generate_certificate">Muat Turun Sijil</button>
                          </form>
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
  <script>
    document.getElementById("select_all").addEventListener("click", function() {
        let checkboxes = document.querySelectorAll('input[name="entity_ids[]"]');
        checkboxes.forEach(checkbox => checkbox.checked = this.checked);
    });
  </script>
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>

</html>