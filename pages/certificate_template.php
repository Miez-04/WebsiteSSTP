<?php
  session_start();
  include 'db_connect.php';

  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }
  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? '';
  $GR_IC = $_SESSION['GR_IC'] ?? '';
  $email = '';
  $query = '';
  $selectedYear = '';

  // Process form when year is selected
  if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['year'])) {
      // Get the selected year from the form
      $selectedYear = $_POST['year'];

      // Retrieve existing templates for the selected year
      $sql = "SELECT * FROM sijil WHERE SJ_Tahun = ?";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param("s", $selectedYear);
      $stmt->execute();
      $result = $stmt->get_result();
  }

  // Process file uploads if the year is set
  if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES) && $selectedYear) {
      // Array of certificate types
      $certTypes = ['pencapaian_template', 'penyertaan_template', 'pembimbing_template'];

      // Loop through each certificate type
      foreach ($certTypes as $certType) {
          if (isset($_FILES[$certType]) && $_FILES[$certType]['error'] == 0) {
              // Validate file type (only allow specific formats like PDF, DOCX, etc.)
              $allowedExtensions = ['pdf', 'docx', 'jpg', 'jpeg', 'png'];
              $fileExtension = pathinfo($_FILES[$certType]['name'], PATHINFO_EXTENSION);
              if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
                  $_SESSION['status'] = "Jenis fail tidak sah untuk $certType. Jenis fail yang dibenarkan : PDF, DOCX, JPG, JPEG, PNG.";
                  $_SESSION['status_type'] = "error";
                  continue;
              }

              // Generate file path and move the uploaded file to the server
              $path = '../certificate/' . basename($_FILES[$certType]['name']);

              // Prevent overwriting of existing files (optional)
              $newPath = $path;
              $counter = 1;
              while (file_exists($newPath)) {
                  $newPath = '../certificate/' . pathinfo($_FILES[$certType]['name'], PATHINFO_FILENAME) . "_$counter.$fileExtension";
                  $counter++;
              }
              $path = $newPath; // Use new path if there was a conflict

              // Modify SJ_Jenis to include the year (e.g., "pencapaian_template_2025")
              $SJ_Jenis = $certType . "_" . $selectedYear;
              $SJ_Tahun = $selectedYear;  // Store selected year

              // Check if the template for this year or type already exists
              $sql = "SELECT * FROM sijil WHERE SJ_Jenis = ? AND SJ_Tahun = ?";
              $stmt = $conn->prepare($sql);
              $stmt->bind_param("ss", $SJ_Jenis, $SJ_Tahun);  // Bind both template type and year
              $stmt->execute();
              $result = $stmt->get_result();

              // If the template already exists for the same type and year, overwrite it
              if ($result->num_rows > 0) {
                  // Get the existing file path
                  $existingTemplate = $result->fetch_assoc();
                  $existingPath = $existingTemplate['SJ_Path'];

                  // Delete the existing file from the server
                  if (file_exists($existingPath)) {
                      unlink($existingPath);
                  }

                  // Update the template in the database
                  if (move_uploaded_file($_FILES[$certType]['tmp_name'], $path)) {
                      $sql = "UPDATE sijil SET SJ_Path = ?, SJ_Jenis = ?, SJ_Tahun = ? WHERE SJ_Jenis = ? AND SJ_Tahun = ?";
                      $stmt = $conn->prepare($sql);
                      $stmt->bind_param("sssss", $path, $SJ_Jenis, $SJ_Tahun, $SJ_Jenis, $SJ_Tahun);
                      $stmt->execute();

                      $_SESSION['status'] = "Templat berjaya disimpan.";
                      $_SESSION['status_type'] = "success";
                  } else {
                      $_SESSION['status'] = "Ralat menyimpan templat";
                      $_SESSION['status_type'] = "error";
                  }
              } else {
                  // If the template doesn't exist, upload the new template
                  if (move_uploaded_file($_FILES[$certType]['tmp_name'], $path)) {
                      // Insert the new template into the database
                      $sql = "INSERT INTO sijil (SJ_Jenis, SJ_Tahun, SJ_Path) VALUES (?, ?, ?)";
                      $stmt = $conn->prepare($sql);
                      $stmt->bind_param("sss", $SJ_Jenis, $SJ_Tahun, $path);
                      $stmt->execute();

                      $_SESSION['status'] = "Templat berjaya disimpan.";
                      $_SESSION['status_type'] = "success";
                  } else {
                      $_SESSION['status'] = "Ralat menyimpan templat.";
                      $_SESSION['status_type'] = "error";
                  }
              }
          }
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
  <style>
        /* Flexbox layout for side-by-side preview */
        .template-preview-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .template-preview {
            flex: 1 1 30%;
            box-sizing: border-box;
            text-align: center;
        }
        .template-preview img {
            max-width: 100%;
            height: auto;
            border: 1px solid #ccc;
            padding: 5px;
        }
    </style>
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
            <?php if ($role === 'admin' && ($admin_role === 'Negeri')) {?>
            <li class="nav-item">
              <a class="nav-link bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa fa-certificate opacity-5"></i>
                <span class="nav-link-text ms-1">Sijil</span>
              </a>
              <ul class="dropdown-menu" aria-labelledby="dropdownMenuLink" style=" margin: 0;">
                <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/certificate_template.php">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Muat Naik Templat Sijil</li>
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

    <div class="mt-3" style="background-color: white; padding-left: 10px; padding-right: 10px; padding-top: 25px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%; height:auto;"> 
        <h3>Muat Naik Templat Sijil</h3>
        <br>
        <!-- Year Selection Form -->
        <form id="yearForm" method="POST" action="certificate_template.php">
          <div class="mb-0">
              <label for="year">Pilih Tahun:</label>
              <select name="year" id="year" class="form-select" style="border:1px solid black; width:50%; padding-left:5px;" required>
                  <?php
                      $currentYear = date("Y");
                      $selectedYear = isset($_POST['year']) ? $_POST['year'] : $currentYear; // Keep selected year

                      // Generate year options
                      echo "<option value='$currentYear' " . ($selectedYear == $currentYear ? "selected" : "") . ">$currentYear</option>";
                      echo "<option value='" . ($currentYear - 1) . "' " . ($selectedYear == ($currentYear - 1) ? "selected" : "") . ">" . ($currentYear - 1) . "</option>";
                  ?>
              </select>
              <br>
          </div>
          <button type="submit" class="btn btn-primary">Set Tahun</button>
        </form>


        <!-- Upload Form and Template Preview - Display After Year is Set -->
        <?php 
        if ($selectedYear) {
            // Fetch templates for the selected year
            $sql = "SELECT * FROM sijil WHERE SJ_Tahun = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $selectedYear);
            $stmt->execute();
            $result = $stmt->get_result();
        ?>
            <div id="uploadFormContainer">
                <br>
                <h3>Muat Naik Templat Sijil - Tahun <span id="selectedYear"><?= htmlspecialchars($selectedYear) ?></span></h3>
                <form action="certificate_template.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="year" value="<?= htmlspecialchars($selectedYear) ?>">

                    <div class="mb-0">    
                        <label for="pencapaian_template">Templat untuk Pencapaian (Johan hingga Tempat Kelima) :</label>
                        <input class="form-control" style="border:1px solid black; width:70%;" type="file" name="pencapaian_template" id="pencapaian_template"><br><br>
                    </div>
                    <div class="mb-0">
                        <label for="penyertaan_template">Templat untuk Penyertaan (Selain Johan hingga Tempat Kelima) :</label>
                        <input class="form-control" style="border:1px solid black; width:70%;" type="file" name="penyertaan_template" id="penyertaan_template"><br><br>
                    </div>
                    <div class="mb-0">
                        <label for="pembimbing_template">Templat Guru Pembimbing :</label>
                        <input class="form-control" style="border:1px solid black; width:70%;" type="file" name="pembimbing_template" id="pembimbing_template"><br><br>
                    </div>
                    <button class="btn btn-primary" type="submit">Muat Naik Templat</button>
                </form>

                <br>
                <h3>Templat Sedia Ada</h3><br>
                <div class="template-preview-container" style="background-color: #ccc; border-radius: 5px; padding: 20px; width: 100%;">
                  <?php
                    if ($result->num_rows > 0) {
                        echo "<div class='template-preview-wrapper' style='display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; width: 100%;'>";

                        while ($row = $result->fetch_assoc()) {
                            echo "<div class='template-preview' style='text-align: center; background: white; padding: 15px; border: 1px solid #aaa; border-radius: 5px; width: 48%;'>";

                            // Extract the year from SJ_Jenis (assuming it's the last part of the string)
                            $sjJenis = $row['SJ_Jenis'];
                            $yearFromJenis = substr($sjJenis, strrpos($sjJenis, '_') + 1); // Extract the year after the last underscore

                            // Display the template name
                            switch (true) {
                                case strpos($sjJenis, 'pencapaian_template') !== false:
                                    $templateName = "Templat Pencapaian";
                                    break;
                                case strpos($sjJenis, 'penyertaan_template') !== false:
                                    $templateName = "Templat Penyertaan";
                                    break;
                                case strpos($sjJenis, 'pembimbing_template') !== false:
                                    $templateName = "Templat Guru Pembimbing";
                                    break;
                                default:
                                    $templateName = "Templat Tidak Diketahui";
                            }

                            // Display the template name with the extracted year
                            echo "<h5 style='margin-bottom: 10px;'>" . htmlspecialchars($templateName) . " " . htmlspecialchars($yearFromJenis) . "</h5>";

                            // Get the file extension
                            $filePath = $row['SJ_Path'];
                            $fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

                            // **Show template preview**
                            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) { 
                                // 🖼️ Image preview
                                echo "<img src='" . htmlspecialchars($filePath) . "' alt='" . htmlspecialchars($sjJenis) . " template' 
                                      style='width: 100%; height: auto; border: 2px solid #ccc; border-radius: 5px;'>";
                            } elseif ($fileExt == 'pdf') { 
                                // 📄 PDF preview
                                echo "<iframe src='" . htmlspecialchars($filePath) . "' 
                                      style='width: 100%; height: 600px; border: 1px solid #ccc; border-radius: 5px;'></iframe>";
                            } else { 
                                // ❌ No preview available
                                echo "<p>Tiada pratonton templat tersedia. Anda masih boleh lihat template dengan klik 'Lihat Template'.</p>";
                            }

                            // **Link to open the template**
                            echo "<div style='margin-top: 10px;'>
                                    <a href='" . htmlspecialchars($filePath) . "' target='_blank' 
                                      style='color: blue; text-decoration: underline;'>Lihat Templat</a>
                                  </div>";

                            echo "</div>"; // Close template-preview
                        }

                        echo "</div>"; // Close template-preview-wrapper
                    } else {
                        echo "<p style='text-align: center;'>Tiada templat untuk tahun ini.</p>";
                    }
                  ?>
                </div>
            </div>
        <?php } ?>
    </div>


<script>
    // JavaScript to handle showing the upload form and preview after setting the year
    document.getElementById('setYearButton').addEventListener('click', function() {
        var selectedYear = document.getElementById('year').value;

        // Show the upload form and preview container
        document.getElementById('uploadFormContainer').style.display = 'block';

        // Set the selected year in the upload form and preview header
        document.getElementById('selectedYear').textContent = selectedYear;
        document.getElementById('hiddenYear').value = selectedYear;

        // Optionally, you can store the selected year in session storage or a database if needed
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

  <!-- Include jQuery for AJAX -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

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