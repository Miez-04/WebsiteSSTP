<?php
  session_start(); // Start the session
  include('db_connect.php'); // Include your database connection

  // Check if the user is logged in and has the necessary role
  if (!isset($_SESSION['role'])) {
      header('Location: sign-in.php'); // Redirect to sign-in if not logged in
      exit();
  }

  $role = $_SESSION['role'];

  // Check for admin role
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  // Get the PT_ID from the URL or default to an empty string
  $PT_ID = $_GET['PT_ID'] ?? '';
  $pencapaians = [];

  // Fetch current pencapaians for the specified PT_ID
  if (!empty($PT_ID)) {
      $query = "SELECT * FROM pencapaian WHERE PT_ID = ?";
      $stmt = $conn->prepare($query);

      if ($stmt) {
          $stmt->bind_param('i', $PT_ID);
          $stmt->execute();
          $result = $stmt->get_result();

          while ($row = $result->fetch_assoc()) {
              $pencapaians[] = $row;
          }

          $stmt->close();
      } else {
          $_SESSION['status'] = "Failed to fetch pencapaian.";
          $_SESSION['status_type'] = "error";
          header("Location: pertandingan_detail.php?PT_ID=$PT_ID");
          exit();
      }
  }

  // Handle form submission to update pencapaians
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $PT_ID = $_POST['PT_ID']; // Get PT_ID from the form
      $pn_ids = $_POST['pn_id'] ?? []; // Get pencapaian IDs to update
      $pn_nama = $_POST['pn_nama'] ?? []; // Get pencapaian names to update
      
      // Update the pencapaian
      foreach ($pn_ids as $index => $pn_id) {
          $new_pn_nama = $pn_nama[$index] ?? '';

          if (!empty($new_pn_nama)) {
              $new_pn_nama = strtoupper($new_pn_nama); // Convert pencapaian name to uppercase (optional)

              $update_sql = "UPDATE pencapaian SET PN_Nama = ? WHERE PN_ID = ?";
              $stmt = $conn->prepare($update_sql);

              if ($stmt) {
                  $stmt->bind_param('si', $new_pn_nama, $pn_id);
                  if ($stmt->execute()) {
                      $stmt->close();
                  } else {
                      $_SESSION['status'] = "Failed to update pencapaian.";
                      $_SESSION['status_type'] = "error";
                      header("Location: pertandingan_detail.php?PT_ID=$PT_ID");
                      exit();
                  }
              }
          }
      }

      // Redirect to pertandingan_detail.php after the update
      $_SESSION['status'] = "Pencapaian berjaya dikemas kini.";
      $_SESSION['status_type'] = "success";
      header("Location: pertandingan_detail.php?PT_ID=$PT_ID");
      exit();
  }

  // Handle pencapaian deletion
  if (isset($_GET['delete_pencapaian'])) {
      $pn_id_to_delete = $_GET['delete_pencapaian'];

      // Prepare and execute the delete query
      $delete_sql = "DELETE FROM pencapaian WHERE PN_ID = ?";
      $stmt = $conn->prepare($delete_sql);

      if ($stmt) {
          $stmt->bind_param('i', $pn_id_to_delete);
          if ($stmt->execute()) {
              $stmt->close();
          } else {
              $_SESSION['status'] = "Failed to delete pencapaian.";
              $_SESSION['status_type'] = "error";
              header("Location: edit_pencapaian.php?PT_ID=$PT_ID");
              exit();
          }
      }

      // Redirect back to the edit page after deletion
      $_SESSION['status'] = "Pencapaian berjaya dipadam.";
      $_SESSION['status_type'] = "success";
      header("Location: edit_pencapaian.php?PT_ID=$PT_ID");
      exit();
  }

  // Handle pencapaian addition by redirecting to pencapaian.php
  if (isset($_GET['add_pencapaian'])) {
      header("Location: pencapaian.php?PT_ID=$PT_ID");
      exit();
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Edit Pencapaian Pertandingan</li>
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

    <main>
      <div style="background-color: white; padding-left: 35px; padding-top: 5px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%;">
        <div class="container mt-5">
          <h3>Edit Pencapaian</h3>

          <form action="edit_pencapaian.php?PT_ID=<?php echo $PT_ID; ?>" method="post">
            <input type="hidden" name="PT_ID" value="<?php echo htmlspecialchars($PT_ID); ?>">

            <!-- Loop through existing categories and display them -->
            <div id="pencapaian-container">
                <?php if (count($pencapaians) > 0) { ?>
                    <h5>Pencapaian Tersedia:</h5>
                    <?php foreach ($pencapaians as $pencapaian) { ?>
                        <div class="mb-3">
                            <input type="text" class="form-control" style="border:1px solid black; padding: 5px; width: 70%" name="pn_nama[]" value="<?php echo htmlspecialchars($pencapaian['PN_Nama']); ?>" required>
                            <input type="hidden" name="pn_id[]" value="<?php echo htmlspecialchars($pencapaian['PN_ID']); ?>">
                            <!-- Delete button for each category -->
                            <a href="edit_pencapaian.php?PT_ID=<?php echo $PT_ID; ?>&delete_pencapaian=<?php echo $pencapaian['PN_ID']; ?>" class="btn btn-danger btn-sm mt-2" onclick="return confirm('Padam pencapaian?');">Padam</a>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="alert alert-warning">Tiada pencapaian tersedia untuk pertandingan ini.</div>
                <?php } ?>
            </div>

            <button type="submit" class="btn btn-success">Simpan Perubahan</button>
            <a href="edit_pencapaian.php?PT_ID=<?php echo $PT_ID; ?>&add_pencapaian=1" class="btn btn-info">Tambah Pencapaian Baru</a>
          </form>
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
        </footer>
        
    <!--   Core JS Files   -->
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugins/perfect-scrollbar.min.js"></script>
    <script src="../assets/js/plugins/smooth-scrollbar.min.js"></script>


  
  <script>
    function addPencapaian() {
        // Get the container for categories
        const container = document.getElementById('pencapaian-container');

        // Create a new div for the category input
        const inputGroup = document.createElement('div');
        inputGroup.className = 'mb-3';

        // Create a new input element for the category
        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'pn_nama[]';
        input.className = 'form-control';
        input.placeholder = 'Masukkan nama pencapaian';
        input.style = 'border:1px solid black; padding-left:5px;';
        input.required = true;

        // Append the new input to the input group
        inputGroup.appendChild(input);

        // Append the input group to the container
        container.appendChild(inputGroup);
    }
  </script>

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
  </main>

</html>