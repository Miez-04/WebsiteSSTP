<?php
    session_start();
    include 'db_connect.php';

    // Check if the session variables are set properly
    if (!isset($_SESSION['role'], $_SESSION['SK_Kod_Sek'])) {
      $_SESSION['status'] = "Data untuk sesi anda tidak mencukupi! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
    }

    // Additional check: If role is 'admin', ensure admin_role is set
    if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_role'])) {
      $_SESSION['status'] = "Kategori admin tidak diset! Sila log masuk semula";
      $_SESSION['status_type'] = "error";
      header('Location: dashboard.php');
    }

    $role = $_SESSION['role'];
    if ($role == 'admin') {
        $admin_role = $_SESSION['admin_role'];
    }
    $SK_Kod_Sek = $_SESSION['SK_Kod_Sek'] ?? '';
    $GR_IC = $_SESSION['GR_IC'] ?? '';
    $email = '';
    $query = '';
    $PT_ID = intval($_GET['PT_ID']); // Ensure PT_ID is valid

    // Form submission handling
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $uploads_dir = 'uploads/templates/';
        if (!is_dir($uploads_dir)) {
            mkdir($uploads_dir, 0777, true);
        }

        // Template types
        $template_types = ['penyertaan', 'pencapaian', 'pembimbing'];

        // Loop through each template type and handle the upload or update
        foreach ($template_types as $type) {
            $template_path = null;

            // Check if the template type is selected in the form
            if (isset($_POST["{$type}_template"])) {
                if ($_POST["{$type}_template"] === 'upload' && isset($_FILES["{$type}_template_file"])) {
                    // Upload a new file for the template
                    $file = $_FILES["{$type}_template_file"];
                    $template_path = $uploads_dir . basename($file['name']);
                    move_uploaded_file($file['tmp_name'], $template_path);
                } elseif ($_POST["{$type}_template"] === 'existing' && isset($_POST["{$type}_existing_template"])) {
                    // Use an existing template
                    $selected_sj_id = intval($_POST["{$type}_existing_template"]);
                    $sql_get_path = "SELECT SJ_Path FROM sijil WHERE SJ_ID = $selected_sj_id";
                    $result = $conn->query($sql_get_path);
                    if ($result && $result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $template_path = $row['SJ_Path']; // Retrieve the SJ_Path value
                    }
                }
            }

            // If template path is set, insert or update the database
            if ($template_path) {
                // Check if the template already exists for the PT_ID and the template type
                $check_sql = "SELECT * FROM pt_sijil WHERE PT_ID = $PT_ID AND PJ_Jenis = UPPER('$type')";
                $check_result = $conn->query($check_sql);

                if ($check_result && $check_result->num_rows > 0) {
                    // Update the existing template record
                    $update_sql = "UPDATE pt_sijil SET PJ_Path = '$template_path' WHERE PT_ID = $PT_ID AND PJ_Jenis = UPPER('$type')";
                    if ($conn->query($update_sql)) {
                        $_SESSION['status'] = "Templat berjaya dikemas kini.";
                        $_SESSION['status_type'] = "success";
                    } else {
                        echo "Error updating $type template: " . $conn->error . "<br>";
                    }
                } else {
                    // If no existing record, insert a new template record
                    $insert_sql = "INSERT INTO pt_sijil (PT_ID, PJ_Jenis, PJ_Path) VALUES ($PT_ID, UPPER('$type'), '$template_path')";
                    if ($conn->query($insert_sql)) {
                        $_SESSION['status'] = "Templat berjaya dikemas kini.";
                        $_SESSION['status_type'] = "success";
                    } else {
                        $_SESSION['status'] = "Ralat mengemas kini templat!" . $conn->error;
                        $_SESSION['status_type'] = "error";
                    }
                }
            }
        }

        /*$_SESSION['status'] = "Sila buat pilihan terlebih dahulu sebelum kemas kini. Templat tidak akan dikemas kini jika tiada pilihan dilakukan.";
        $_SESSION['status_type'] = "info";*/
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
              <a class="nav-link active bg-gradient-dark text-white dropdown-toggle" href="#" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Edit Templat Sijil</li>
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

    <div class="mt-1" style="background-color: white; padding-left: 10px; padding-right: 10px; padding-top: 25px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%;"> 
        <h3>Kemas Kini Templat Sijil</h3>
        <br>
        <div id="uploadFormContainer">

        <form action="edit_template_pt.php?PT_ID=<?php echo $PT_ID; ?>" method="POST" enctype="multipart/form-data">
          
          <!-- Template Option for Penyertaan -->
          
          <div class="mb-3" style="border: 3px dashed lightblue; border-radius:10px; padding-left: 5px; width:70%;">
            <div>
              <label class="form-label">Kemas kini Templat Penyertaan <br>(sila pilih dahulu sebelum kemas kini)</label><br>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="upload_penyertaan" name="penyertaan_template" value="upload">
                <label class="form-check-label" for="upload_penyertaan">Muat naik templat penyertaan:</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="existing_penyertaan" name="penyertaan_template" value="existing">
                <label class="form-check-label" for="existing_penyertaan">Guna templat sedia ada:</label>
              </div>
            </div>

            <!-- Upload or Existing for Penyertaan -->
            <div id="upload_template_section_penyertaan" class="mb-3">
              <label for="penyertaan_template_file" class="form-label">Muat naik templat pencapaian:</label>
              <input type="file" name="penyertaan_template_file" style="border:1px solid black; padding-left:5px; width:auto;" id="penyertaan_template_file" class="form-control" accept=".pdf, .docx, .png, .jpg, .jpeg">
            </div>

            <div id="existing_template_section_penyertaan" class="mb-3" style="display: none;">
              <label for="penyertaan_existing_template" class="form-label">Pilih templat tersedia:</label>
              <select name="penyertaan_existing_template" id="penyertaan_existing_template" style="border:1px solid black; padding-left:5px; width:auto;" class="form-select">
                <?php
                  // Ensure that $conn is a valid MySQLi connection
                  if ($conn) {
                    $sql = "SELECT SJ_ID, SJ_Jenis FROM sijil WHERE SJ_Jenis LIKE '%penyertaan_template%'"; // Your query to fetch template data
                    $result = $conn->query($sql);
                    if ($result && $result->num_rows > 0) {
                      // Loop through the result set and generate options
                      while ($row = $result->fetch_assoc()) {
                        echo "<option value='" . $row['SJ_ID'] . "'>" . $row['SJ_Jenis'] . "</option>";
                      }
                    } else {
                      echo "<option>Tiada templat tersedia</option>";
                    }
                  } else {
                    echo "<option>Ralat : Sambungan ke pangkalan data gagal!</option>";
                  }
                ?>
              </select>
            </div>
          </div>

          <!-- Template Option for Pencapaian -->
          <div class="mb-3" style="border: 3px dashed gold; border-radius:10px; padding-left: 5px; width:70%;"> 
            <div class="mb-3">
              <label class="form-label">Kemas kini Templat Pencapaian<br>(sila pilih dahulu sebelum kemas kini)</label><br>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="upload_pencapaian" name="pencapaian_template" value="upload">
                <label class="form-check-label" for="upload_pencapaian">Muat naik templat pencapaian</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="existing_pencapaian" name="pencapaian_template" value="existing">
                <label class="form-check-label" for="existing_pencapaian">Guna templat sedia ada:</label>
              </div>
            </div>

            <!-- Upload or Existing for Pencapaian -->
            <div id="upload_template_section_pencapaian" class="mb-3">
              <label for="pencapaian_template_file" class="form-label">Muat naik templat pencapaian</label>
              <input type="file" name="pencapaian_template_file" style="border:1px solid black; padding-left:5px; width:auto;" id="pencapaian_template_file" class="form-control" accept=".pdf, .docx, .png, .jpg, .jpeg">
            </div>

            <div id="existing_template_section_pencapaian" class="mb-3" style="display: none;">
              <label for="pencapaian_existing_template" class="form-label">Pilih templat tersedia:</label>
              <select name="pencapaian_existing_template" style="border:1px solid black; padding-left:5px; width:auto;" id="pencapaian_existing_template" class="form-select">
                <?php
                  if ($conn) {
                    $sql = "SELECT SJ_ID, SJ_Jenis FROM sijil WHERE SJ_Jenis LIKE '%pencapaian_template%'"; // Your query to fetch template data
                    $result = $conn->query($sql);
                    if ($result && $result->num_rows > 0) {
                      while ($row = $result->fetch_assoc()) {
                        echo "<option value='" . $row['SJ_ID'] . "'>" . $row['SJ_Jenis'] . "</option>";
                      }
                    } else {
                      echo "<option>Tiada templat tersedia</option>";
                    }
                  } else {
                    echo "<option>Ralat : Sambungan ke pangkalan data gagal!</option>";
                  }
                ?>
              </select>
            </div>
          </div>

          <!-- Template Option for Pembimbing -->
          <div class="mb-3" style="border: 3px dashed pink; border-radius:10px; padding-left: 5px; width:70%;"> 
            <div class="mb-3">
              <label class="form-label">Kemas kini Templat Guru Pembimbing <br>(sila pilih dahulu sebelum kemas kini)</label><br>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="upload_pembimbing" name="pembimbing_template" value="upload">
                <label class="form-check-label" for="upload_pembimbing">Muat naik templat pembimbing</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="existing_pembimbing" name="pembimbing_template" value="existing">
                <label class="form-check-label" for="existing_pembimbing">Guna templat sedia ada:</label>
              </div>
            </div>

            <!-- Upload or Existing for Pembimbing -->
            <div id="upload_template_section_pembimbing" class="mb-3">
              <label for="pembimbing_template_file" class="form-label">Muat naik templat pembimbing</label>
              <input type="file" name="pembimbing_template_file" style="border:1px solid black; padding-left:5px; width:auto;" id="pembimbing_template_file" class="form-control" accept=".pdf, .docx, .png, .jpg, .jpeg">
            </div>

            <div id="existing_template_section_pembimbing" class="mb-3" style="display: none;">
              <label for="pembimbing_existing_template" class="form-label">Pilih templat tersedia:</label>
              <select name="pembimbing_existing_template" style="border:1px solid black; padding-left:5px; width:auto;" id="pembimbing_existing_template" class="form-select">
                <?php
                  if ($conn) {
                      // Fetch only templates where SJ_Jenis contains 'pembimbing_template'
                      $sql = "SELECT SJ_ID, SJ_Jenis FROM sijil WHERE SJ_Jenis LIKE '%pembimbing_template%'";
                      $result = $conn->query($sql);

                      if ($result && $result->num_rows > 0) {
                          while ($row = $result->fetch_assoc()) {
                              echo "<option value='" . $row['SJ_ID'] . "'>" . $row['SJ_Jenis'] . "</option>";
                          }
                      } else {
                          echo "<option>Tiada templat tersedia untuk pembimbing</option>";
                      }
                  } else {
                      echo "<option>Ralat: Sambungan ke pangkalan data gagal!</option>";
                  }
                ?>

              </select>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="text-start">
            <button type="submit" class="btn btn-primary">Kemas Kini</button>
          </div>
        </form>
        <br>

        <h3>Templat Sedia Ada</h3><br>
        <div class="template-preview-container" style="background-color: #ccc; border-radius: 5px; padding: 20px; width: 100%;">
          <?php
            // SQL query to fetch available templates
            $sql = "SELECT PJ_Jenis, PJ_Path, PT_ID FROM pt_sijil WHERE PT_ID = $PT_ID";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                echo "<div class='template-preview-wrapper' style='display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; width: 100%;'>";

                // Loop through each template row
                while ($row = $result->fetch_assoc()) {
                    // Extract SJ_Jenis and path for preview
                    $sjJenis = $row['PJ_Jenis'];
                    $sjPath = $row['PJ_Path'];

                    // Determine the template name based on SJ_Jenis
                    switch (true) {
                        case strpos($sjJenis, 'PENYERTAAN') !== false:
                            $templateName = "Templat Penyertaan";
                            break;
                        case strpos($sjJenis, 'PENCAPAIAN') !== false:
                            $templateName = "Templat Pencapaian";
                            break;
                        case strpos($sjJenis, 'PEMBIMBING') !== false:
                            $templateName = "Templat Guru Pembimbing";
                            break;
                        default:
                            $templateName = "Templat Tidak Diketahui";
                    }

                    // **Start template preview box**
                    echo "<div class='template-preview' style='text-align: center; background: white; padding: 15px; border: 1px solid #aaa; border-radius: 5px; width: 100%;'>";

                    // **Display template name**
                    echo "<h5 style='margin-bottom: 10px;'>" . htmlspecialchars($templateName) . "</h5>";

                    // **Get file extension**
                    $fileExt = strtolower(pathinfo($sjPath, PATHINFO_EXTENSION));

                    // **Show template preview**
                    if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) { 
                        // 🖼️ Image preview
                        echo "<img src='" . htmlspecialchars($sjPath) . "' alt='" . htmlspecialchars($sjJenis) . " template' 
                              style='width: 100%; height: auto; border: 2px solid #ccc; border-radius: 5px;'>";
                    } elseif ($fileExt == 'pdf') { 
                        echo "<iframe src='" . htmlspecialchars($sjPath) . "' 
                              style='width: 100%; height: 600px; border: 1px solid #ccc; border-radius: 5px;'></iframe>";
                    } else { 
                        echo "<p>Tiada pratonton templat tersedia.</p>";
                    }

                    // **Link to open the template**
                    echo "<div style='margin-top: 10px;'>
                            <a href='" . htmlspecialchars($sjPath) . "' target='_blank' 
                              style='color: blue; text-decoration: underline;'>Lihat Templat</a>
                          </div>";

                    echo "</div>"; // Close template-preview
                }

                echo "</div>"; // Close template-preview-wrapper
            } else {
                // No templates found
                echo "<p style='text-align: center;'>Tiada templat untuk tahun ini.</p>";
            }
          ?>
        </div>
      </div>
    </div>

      <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to handle showing and hiding sections
            function toggleTemplateSections(uploadRadio, existingRadio, uploadSection, existingSection) {
                document.getElementById(uploadRadio).addEventListener('change', function() {
                    document.getElementById(uploadSection).style.display = 'block';
                    document.getElementById(existingSection).style.display = 'none';
                });

                document.getElementById(existingRadio).addEventListener('change', function() {
                    document.getElementById(uploadSection).style.display = 'none';
                    document.getElementById(existingSection).style.display = 'block';
                });
            }

            // Call the function for each category
            toggleTemplateSections('upload_penyertaan', 'existing_penyertaan', 'upload_template_section_penyertaan', 'existing_template_section_penyertaan');
            toggleTemplateSections('upload_pencapaian', 'existing_pencapaian', 'upload_template_section_pencapaian', 'existing_template_section_pencapaian');
            toggleTemplateSections('upload_pembimbing', 'existing_pembimbing', 'upload_template_section_pembimbing', 'existing_template_section_pembimbing');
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