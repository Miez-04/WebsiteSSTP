<?php
  session_start();
  ob_start();
  include('db_connect.php');
  require('../fpdf/fpdf.php'); // Include the FPDF library
  require '../vendor/autoload.php';
  use setasign\Fpdi\Fpdi;

  // Step 1: Initialize variables
  $MD_IC = "";
  $activities = [];

  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    // Get the MD_IC from the form submission
    $MD_IC = $_POST['MD_IC'];

    // Query to get the name of the participant
    $sql_name = "SELECT PS_Nama FROM peserta WHERE MD_IC = ?";
    $stmt_name = $conn->prepare($sql_name);
    $stmt_name->bind_param("s", $MD_IC);
    $stmt_name->execute();
    $result_name = $stmt_name->get_result();

    // Fetch the participant's name (PS_Nama) from the peserta table
    $participant_name = '';
    if ($result_name->num_rows > 0) {
        $row_name = $result_name->fetch_assoc();
        $participant_name = $row_name['PS_Nama'];
    }

    // Query to get the activities related to this MD_IC
    $sql_activities = "SELECT 
                            ak.PT_Nama_AK, ak.PT_Peringkat_AK, ps.PS_ID, ak.PT_ID,
                            YEAR(ak.PT_Tarikh_Mula_AK) AS StartYear, 
                            YEAR(ak.PT_Tarikh_Tamat_AK) AS EndYear, 
                            ak.SK_Nama_AK
                        FROM aktiviti ak
                        JOIN peserta ps ON ak.AK_ID = ps.AK_ID
                        WHERE ps.MD_IC = ?";
    $stmt_activities = $conn->prepare($sql_activities);
    $stmt_activities->bind_param("s", $MD_IC);
    $stmt_activities->execute();
    $result_activities = $stmt_activities->get_result();

    // Fetch the activities into the $activities array
    $activities = [];
    if ($result_activities->num_rows > 0) {
        while ($row = $result_activities->fetch_assoc()) {
            $activities[] = $row;
        }
    }
    elseif ($result_activities->num_rows > 0){
      echo "<p style='color: red;'>Tiada aktiviti dijumpai untuk peserta ini.</p>";
    }
  }


  function fetchCertificateTemplates($conn,$PT_ID)
  {
      $templates = [];

      // Disable query cache for fresh results
      mysqli_query($conn, "SET SESSION query_cache_type = OFF");

      // Fetch the latest templates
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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_certificate'])) {
    if (!isset($_POST['ps_ids']) || empty($_POST['ps_ids'])) {
        $_SESSION['status'] = "Tiada pilihan dilakukan. Sila pilih sekurang-kurangnya satu aktiviti.";
        $_SESSION['status_type'] = "warning";
        header("Location: penyertaan.php");
        exit();
    }

    $ps_ids = $_POST['ps_ids']; // Array of selected participant IDs
    $MD_IC = $_POST['MD_IC'];   // Participant's MD_IC

    // Retrieve PT_IDs for selected PS_IDs
    $PT_IDs = [];
    foreach ($ps_ids as $PS_ID) {
      $sql = "SELECT ak.PT_ID 
              FROM peserta ps
              JOIN aktiviti ak ON ps.AK_ID = ak.AK_ID
              WHERE ps.PS_ID = ?";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("i", $PS_ID);
      $stmt->execute();
      $result = $stmt->get_result();
  
      while ($row = $result->fetch_assoc()) {
          $PT_IDs[$PS_ID] = $row['PT_ID']; // Store PT_ID for each PS_ID
      }
  }

    if (empty($PT_IDs)) {
        die("Error: PT_ID not found for selected participants.");
    }

    // Fetch certificate templates for each PT_ID
    $templatePaths = [];
    foreach ($PT_IDs as $PS_ID => $PT_ID) {
        $templatePaths[$PS_ID] = fetchCertificateTemplates($conn, $PT_ID);
    }

    // Validate if certificate templates exist
    foreach ($templatePaths as $PS_ID => $templates) {
        if (empty($templates['PENCAPAIAN']) || empty($templates['PENYERTAAN'])) {
            die("Error: Missing certificate template paths in the database for PT_ID: $PT_ID");
        }
    }

    // Create an instance of FPDF
    $pdf = new Fpdi();

    foreach ($ps_ids as $PS_ID) {
        $PT_ID = $PT_IDs[$PS_ID]; // Get PT_ID for this PS_ID
        $templates = $templatePaths[$PS_ID]; // Get templates for this PT_ID

        // Query to fetch participant and activity details
        $sql = "SELECT 
                    ak.PT_Nama_AK, ak.PT_Peringkat_AK, ak.PT_Tarikh_Mula_AK, 
                    ak.PT_Tarikh_Tamat_AK, ak.SK_Nama_AK, ak.PT_Anjuran_AK, 
                    ps.PS_Nama, pn.PN_Kedudukan, ps.KT_Nama_PS, ps.PN_Nama_PS
                FROM aktiviti ak
                JOIN peserta ps ON ak.AK_ID = ps.AK_ID
                JOIN pencapaian pn ON pn.PN_ID = ps.PN_ID
                WHERE ps.PS_ID = ? AND ps.MD_IC = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $PS_ID, $MD_IC);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Determine certificate type
                $certificate_type = isset($row['PN_Kedudukan']) &&
                    in_array($row['PN_Kedudukan'], ['JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELIMA'])
                    ? 'PENCAPAIAN'
                    : 'PENYERTAAN';

                $templatePath = $templates[$certificate_type];

                // **Check file type (PDF or Image)**
                $fileExtension = strtolower(pathinfo($templatePath, PATHINFO_EXTENSION));

                $pdf->AddPage();

                if ($fileExtension === 'pdf' && file_exists($templatePath)) {
                    // **Use FPDI if template is a PDF**
                    $pdf->setSourceFile($templatePath);
                    $tplIdx = $pdf->importPage(1);
                    $pdf->useTemplate($tplIdx, 0, 0, 210, 297);
                } elseif (in_array($fileExtension, ['jpg', 'jpeg', 'png']) && file_exists($templatePath)) {
                    // **Use FPDF if template is an image**
                    $pdf->Image($templatePath, 0, 0, 210, 297);
                } else {
                    die("Error: Template file not found or unsupported format for PT_ID: $PT_ID.");
                }

              // Set font
              $pdf->SetFont('Arial', 'B', 16);
              $year = date('Y', strtotime($row['PT_Tarikh_Mula_AK']));

              if (in_array($row['PN_Kedudukan'], ['JOHAN', 'NAIB JOHAN', 'TEMPAT KETIGA', 'TEMPAT KEEMPAT', 'TEMPAT KELEMAH'])) {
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
      }
  // Output the PDF to force download
}
  ob_end_clean();
  $pdf->Output('D', 'Sijil Peserta.pdf');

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
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <!-- Navbar -->
    <nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
      <div class="container-fluid py-1 px-3">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
            <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Halaman</a></li>
              <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Muat Turun Sijil</a></li>
          </ol>
        </nav>
          <ul class="navbar-nav d-flex align-items-center  justify-content-end">
            <li class="nav-item d-flex align-items-center">
              <nav>
                <ul class="nav">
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
              <div class="card my-4" style="border-color: lightgrey;">
                  <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                      <div class="bg-gradient-dark shadow-dark border-radius-lg pt-4 pb-3">
                          <h6 class="text-white text-capitalize ps-3">Muat Turun Sijil</h6>
                      </div>
                      <br>

                      <form action="" method="POST">
                          <div class="row mb-3">
                              <div class="col-auto">
                                  <label for="MD_IC">Masukkan no. k/p:</label>
                              </div>
                              <div class="col-auto">
                                  <input class="form-control border-dark" style="border: 1px solid black; padding-left:5px;" type="text" name="MD_IC" id="MD_IC" value="<?= isset($_POST['MD_IC']) ? htmlspecialchars($_POST['MD_IC']) : '' ?>" required>
                              </div>
                              <div class="col-auto">
                                  <button class="btn btn-primary" type="submit" name="submit">Cari</button>
                              </div>
                          </div>
                      </form>

                      <?php if (isset($_POST['submit'])): ?>
                          <?php if (!empty($participant_name)): ?>
                              <div class="mt-3">
                                  <h5>Nama : <?= htmlspecialchars($participant_name) ?></h5>
                              </div>

                              <?php if (!empty($activities)): ?>
                                  <form action="" method="POST">
                                      <input type="hidden" name="MD_IC" value="<?= htmlspecialchars($MD_IC) ?>">
                                      <div class="table-responsive p-0">
                                          <table class="table table-light table-hover text-center" style="border: 4px solid black;">
                                              <thead class="text-center text-sm">
                                                  <tr>
                                                      <th style="border: 1px solid black; vertical-align:top;">Pilih Semua<br><input type="checkbox" id="select_all"></th>
                                                      <th style="border: 1px solid black; vertical-align:top;">Aktiviti</th>
                                                      <th style="border: 1px solid black; vertical-align:top;">Peringkat</th>
                                                      <th style="border: 1px solid black; vertical-align:top;">Tahun</th>
                                                      <th style="border: 1px solid black; vertical-align:top;">Sekolah</th>
                                                  </tr>
                                              </thead>
                                              <tbody class="text-uppercase text-center text-sm">
                                                  <?php foreach ($activities as $activity): ?>
                                                      <tr>
                                                          <td style="border: 1px solid black;">
                                                              <input type="checkbox" name="ps_ids[]" value="<?= isset($activity['PS_ID']) ? $activity['PS_ID'] : '' ?>">
                                                          </td>
                                                          <td style="border: 1px solid black;"><?= htmlspecialchars($activity['PT_Nama_AK']) ?></td>
                                                          <td style="border: 1px solid black;"><?= htmlspecialchars($activity['PT_Peringkat_AK']) ?></td>
                                                          <td style="border: 1px solid black;"><?= htmlspecialchars($activity['StartYear']) ?></td>
                                                          <td style="border: 1px solid black;"><?= htmlspecialchars($activity['SK_Nama_AK']) ?></td>
                                                      </tr>
                                                  <?php endforeach; ?>
                                              </tbody>
                                          </table>
                                      </div>
                                      <button class="btn btn-info" type="submit" name="generate_certificate">Muat Turun Sijil</button>
                                  </form>
                              <?php else: ?>
                                  <p class="text-danger mt-3">Tiada aktiviti dijumpai untuk peserta ini.</p>
                              <?php endif; ?>

                          <?php else: ?>
                              <p class="text-danger mt-3">Tiada peserta dijumpai dengan nombor k/p tersebut.</p>
                          <?php endif; ?>
                      <?php endif; ?>
                  </div>
              </div>
          </div>
        </div>
    </div>

    <script>
        document.getElementById("select_all").addEventListener("click", function() {
            let checkboxes = document.querySelectorAll('input[name="ps_ids[]"]');  // Ensure you're selecting PS_ID checkboxes
            checkboxes.forEach(checkbox => checkbox.checked = this.checked);
        });
    </script>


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
  <!-- Github buttons -->
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <!-- Control Center for Material Dashboard: parallax effects, scripts for the example pages etc -->
  <script src="../assets/js/material-dashboard.min.js?v=3.2.0"></script>
</body>

</html>