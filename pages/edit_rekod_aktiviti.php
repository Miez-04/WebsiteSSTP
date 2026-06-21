<?php
  session_start();
  include 'db_connect.php';

  // Check user role and fetch necessary session data
  $role = $_SESSION['role'];
  if ($role == 'admin') {
      $admin_role = $_SESSION['admin_role'];
  }

  // Get AK_ID from URL
  $AK_ID = isset($_GET['AK_ID']) ? $_GET['AK_ID'] : null;

  if (!$AK_ID) {
      die("AK_ID is missing from the request.");
  }

  // Fetch existing details for the selected AK_ID
  $sql = "SELECT * FROM aktiviti WHERE AK_ID = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $AK_ID);
  $stmt->execute();
  $result = $stmt->get_result();
  $aktiviti = $result->fetch_assoc();

  if (!$aktiviti) {
      die("Aktiviti dengan AK_ID $AK_ID tidak dijumpai.");
  }

  $SK_Kod_Sek = $_SESSION['SK_Kod_Sek']; // School Code from session

  // Handle POST request to update aktiviti
  if ($_SERVER['REQUEST_METHOD'] == 'POST') {
      // Get form data
      $PT_ID = $_POST['PT_ID']; // New Competition ID

      // Validate required fields
      if (empty($PT_ID) || empty($SK_Kod_Sek)) {
          die("Sila pastikan semua maklumat diisi dengan betul.");
      }

      try {
          // Begin MySQL transaction
          $conn->begin_transaction();

          // Fetch details of the selected competition (pertandingan)
          $sql = "SELECT * FROM pertandingan WHERE PT_ID = ?";
          $stmt = $conn->prepare($sql);
          $stmt->bind_param("i", $PT_ID);
          $stmt->execute();
          $result = $stmt->get_result();
          $pertandingan = $result->fetch_assoc();

          if (!$pertandingan) {
              throw new Exception("");
              $_SESSION['status'] = "Pertandingan dengan PT_ID $PT_ID tidak dijumpai.";
              $_SESSION['status_type'] = "warning";
              header("Location: edit_rekod_aktiviti.php");
          }

          // Update the aktiviti table with new competition details
          $sql = "UPDATE aktiviti 
                  SET PT_ID = ?, 
                      PT_Nama_AK = ?, 
                      PT_Peringkat_AK = ?, 
                      PT_Tarikh_Mula_AK = ?, 
                      PT_Tarikh_Tamat_AK = ?, 
                      PT_Anjuran_AK = ?, 
                      PT_Tempat_AK = ?, 
                      SK_Nama_AK = ?, 
                      AK_Tarikh_Disediakan = ?, 
                      SK_Kod_Sek = ? 
                  WHERE AK_ID = ?";
          $stmt = $conn->prepare($sql);
          $stmt->bind_param(
              "isssssssssi",
              $PT_ID,
              $pertandingan['PT_Nama'],
              $pertandingan['PT_Peringkat'],
              $pertandingan['PT_Tarikh_Mula'],
              $pertandingan['PT_Tarikh_Tamat'],
              $pertandingan['PT_Anjuran'],
              $pertandingan['PT_Tempat'],
              $aktiviti['SK_Nama_AK'], // Keep the current school name
              date('Y-m-d'), // Update date to today's date
              $SK_Kod_Sek,
              $AK_ID
          );

          if (!$stmt->execute()) {
              $_SESSION['status'] = "Gagal mengemaskini maklumat pertandingan.";
              $_SESSION['status_type'] = "error";
              header("Location: edit_rekod_aktiviti.php");
          }

          // Commit the transaction
          $conn->commit();
          $_SESSION['status'] = "Data pertandingan berjaya dikemas kini. Pastikan anda turut kemas kini kategori dan pencapaian peserta.";
          $_SESSION['status_type'] = "success";
          header('Location: detail_rekod.php?AK_ID=' . htmlspecialchars($AK_ID));
          exit();


      } catch (Exception $e) {
          // Rollback on error
          $conn->rollback();
          echo "Ralat: " . $e->getMessage();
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
            <li class="dropdown-item"><a class="nav-link text-dark" style="background-color: #d4d4d4;" href="../pages/daftar_rekod_aktiviti.php">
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
          <?php if ($role === 'admin' && $admin_role === 'Negeri') { ?>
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
            <li class="breadcrumb-item text-sm text-dark active" aria-current="page">Edit Rekod Aktiviti</li>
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

    <div style="background-color: white; padding-left: 20px; padding-top: 25px; padding-bottom: 35px; border: 3px solid lightgray; border-radius: 10px; margin: 100 auto; width: 99%;">
        <h3>Edit Rekod Aktiviti</h3>
        <br>

        <form action="edit_rekod_aktiviti.php?AK_ID=<?php echo htmlspecialchars($AK_ID); ?>" method="POST">
              <!-- Pertandingan Selection -->
              <div class="mb-3">
                  <div class="container p-3" style="background-color: #f1eeee; border-radius: 10px; max-width: 100%; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                      <h6 class="text-center" style="font-weight: bold;">Maklumat Pertandingan</h6>
                      <label for="PT_ID" style="font-weight: 600;">Pilih Pertandingan</label>
                      <select name="PT_ID" id="PT_ID" required
                          style="padding: 10px; border: 1px solid #ced4da; border-radius: 8px; background-color: #ffffff; font-size: 16px;">
                          <option value="">Pilih Pertandingan</option>
                          <?php
                          // Fetch all available competitions
                          $sql = "SELECT PT_ID, PT_Nama FROM pertandingan";
                          $result = $conn->query($sql);

                          if ($result->num_rows > 0) {
                              while ($row = $result->fetch_assoc()) {
                                  // Pre-select the PT_ID if it matches the existing competition ID
                                  $selected = ($row['PT_ID'] == $aktiviti['PT_ID']) ? "selected" : "";
                                  echo "<option value='" . $row['PT_ID'] . "' $selected>" . $row['PT_Nama'] . "</option>";
                              }
                          } else {
                              echo "<option value=''>Tiada Pertandingan Tersedia</option>";
                          }
                          ?>
                      </select>
                      
                      <!-- Display Pertandingan Details -->
                      <div id="pertandingan-details" style="margin-top: 15px;"></div>
                  </div>
              </div>
              <strong>Pastikan anda turut kemas kini kategori dan pencapaian peserta setelah penukaran pertandingan dilakukan.</strong>
              <!-- Submit Button -->
              <div class="text-center mt-3">
                  <button type="submit" style="padding: 10px 20px; font-size: 16px; border-radius: 5px; background-color: #28a745; border: none; color: white;">
                      Simpan
                  </button>
              </div>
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

  <!-- Include jQuery for AJAX -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <script>
    // AJAX to fetch Pertandingan details
    document.getElementById('PT_ID').addEventListener('change', function () {
        var PT_ID = this.value;

        if (PT_ID) {
            fetch(`get_pt_detail.php?PT_ID=${PT_ID}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('pertandingan-details').innerHTML = data;
                })
                .catch(error => {
                    console.error('Error fetching Pertandingan details:', error);
                });
        } else {
            document.getElementById('pertandingan-details').innerHTML = '';
        }
    });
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

</html>